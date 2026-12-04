<?php
declare(strict_types=1);

// The processes the suite starts: this file's own, once more, in a mode of its own, so that what a lock of the database keeps for a process is seen by another - a lock of SQLite is a lock of a process, and a test that holds both ends in one
// process sees none of it. Each says it is up with a file, waits for the word to go, and answers on its output. Nothing waits for a length of time that is a guess: the processes wait for one another by files

if( ( $argv[1] ?? '' ) !== 'worker' )
	return;

$mode = (string) getenv( 'MR_MODE' );
$go = (string) $argv[4];
$worker = cfRequest( (string) $argv[3] );
cfSignIn( $worker, 'admin@example.org' );
$action = (string) getenv( 'MR_ACTION' );
$data = (array) json_decode( (string) getenv( 'MR_DATA' ), true );

/**
 *	A pause inside the transaction of this process: a trigger of its own connection that tells it is held and waits for the file of the release - the write lock of the database is held all the while
 */
$pause = static function( string $when, string $table ) use ( &$worker, $go ): void {

	$connection = \Nino\Modules\Crm\Db::pdo( $worker );
	$hold = static function() use ( $go ): int {

		touch( $go. '-held' );

		while( clearstatcache( true ) === null && is_file( $go. '-release' ) === false )
			usleep( 500 );

		return 0;
	};

	// PDO::sqliteCreateFunction() is deprecated from PHP 8.5. Db::connect() hands out a Pdo\Sqlite, which has createFunction(), where PDO::connect() exists (8.4); on 8.3 the old method is the only one
	method_exists( $connection, 'createFunction' ) === true ? $connection->createFunction( 'mr_hold', $hold ) : $connection->sqliteCreateFunction( 'mr_hold', $hold );
	$connection->exec( 'CREATE TEMP TRIGGER mr_hold '. $when. ' ON '. $table. ' BEGIN SELECT mr_hold(); END' );
};

/**
 *	A comment of a member, written the way the route of the portal writes it
 */
$write = static function( array &$appData, array $plan ): array|string {

	return \Nino\Modules\CrmMediareview\Comments::add( $appData, (string) $plan['file'], [ 'kind' => 'member', 'id' => (string) $plan['member'], 'group' => (string) $plan['group'] ], null, (string) ( $plan['text'] ?? 'Raced' ), '', '/portal/files' );
};

if( $mode === 'add-hold' )
	$pause( 'BEFORE INSERT', 'media_comments' );
elseif( $mode === 'delete-hold' )
	$pause( 'BEFORE DELETE', 'clients' );

touch( $go. '-up' );

while( is_file( $go. '-go' ) === false )
	usleep( 200 );

if( in_array( $mode, [ 'add-hold', 'add' ], true ) ) {

	$made = $write( $worker, $data );
	echo json_encode( [ 'answer' => is_array( $made ) === true ? 'made' : $made, 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

// A file that is new and a comment on it, the way a member writes on a file that was just put into the folder; the file says when the comment is written, and where the lock keeps it from being, it does not say
if( $mode === 'new-add' ) {

	$new = cfFile( $worker, (string) $data['folder'], 'New.mp3', 'NEW' );
	$made = $write( $worker, [ 'file' => $new['id'], 'text' => 'Written during the fix' ] + $data );
	touch( $go. '-added' );
	echo json_encode( [ 'answer' => is_array( $made ) === true ? 'made' : $made, 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

if( in_array( $mode, [ 'delete-hold', 'delete' ], true ) ) {

	$answer = cfPost( $worker, $action, $data );
	echo json_encode( [ 'answer' => cfCode( $answer ), 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

// The race: the rounds the suite sets, one after the other, each a number of comments on the file of a client that the suite deletes at the same time
if( $mode === 'loop' ) {

	$counts = [];

	for( $round = 1; is_file( $go. '-stop' ) === false; ) {

		if( is_file( $go. '-round-'. $round ) === false ) {
			usleep( 300 );

			continue;
		}

		$plan = (array) json_decode( (string) file_get_contents( $go. '-round-'. $round ), true );
		usleep( random_int( 0, (int) ( $plan['spread'] ?? 30000 ) ) );
		$answers = [];

		for( $each = 0; $each < 3; $each++ ) {
			$made = $write( $worker, $plan + [ 'text' => 'Raced '. $each ] );
			$answers[] = is_array( $made ) === true ? 'made' : $made;
		}

		foreach( $answers as $one )
			$counts[$one] = ( $counts[$one] ?? 0 ) + 1;

		// Written whole and put in place in one step, so that the suite never reads half of it
		file_put_contents( $go. '-part-'. $round, json_encode( $answers ) );
		rename( $go. '-part-'. $round, $go. '-done-'. $round );
		$round++;
	}

	echo json_encode( [ 'counts' => $counts, 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

exit( 0 );
