<?php
declare(strict_types=1);

// The processes of the suite of the approval: this suite's file once more, in a mode of its own, so that what a lock of the database or of the index of Files keeps for a process is seen by another. Each says it is up with a file, waits for the
// word to go and answers on its output; nothing waits for a length of time that is a guess

if( ( $argv[1] ?? '' ) !== 'worker' )
	return;

$mode = (string) getenv( 'MR_MODE' );
$go = (string) $argv[4];
$worker = cfRequest( (string) $argv[3] );
cfSignIn( $worker, 'admin@example.org' );
$action = (string) getenv( 'MR_ACTION' );
$data = (array) json_decode( (string) getenv( 'MR_DATA' ), true );

/**
 *	A pause inside the transaction of this process: a trigger of its own connection that tells it is held and waits for the file of the release - the write lock of the database, and the lock of the index of Files that an approval holds, are held all the while
 */
$pause = static function( string $when, string $table ) use ( &$worker, $go ): void {

	$connection = \Nino\Modules\Crm\Db::pdo( $worker );
	$hold = static function() use ( $go ): int {

		touch( $go. '-held' );

		while( clearstatcache( true ) === null && is_file( $go. '-release' ) === false )
			usleep( 500 );

		return 0;
	};

	method_exists( $connection, 'createFunction' ) === true ? $connection->createFunction( 'mr_hold', $hold ) : $connection->sqliteCreateFunction( 'mr_hold', $hold );
	$connection->exec( 'CREATE TEMP TRIGGER mr_hold '. $when. ' ON '. $table. ' BEGIN SELECT mr_hold(); END' );
};

/**
 *	An approval of a member of the group of the plan, the way the route of the portal asks for it: the member signs in, the form carries the hash of the version, and the answer is the word of the Location - or the status where there is none
 */
$approve = static function( array &$appData, array $plan ) use ( &$mails ): string {

	cfAs( $appData, (string) ( $plan['who'] ?? 'racer' ) );
	[ $status, $location ] = mrApprove( $appData, mrForm( $appData, (string) $plan['project'], (string) $plan['file'] ) );

	return $status === 303 ? mrApprovalState( $location ) : (string) $status;
};

/**
 *	What the owner does to a file or a client: the action and its answer as a word
 */
$change = static function( array &$appData, array $plan ): string {

	return match( (string) $plan['op'] ) {
		'delete'        => cfCode( cfPost( $appData, 'crm-files/delete', [ 'id' => $plan['file'] ] ) ),
		'move'          => cfCode( cfPost( $appData, 'crm-files/move', [ 'id' => $plan['file'], 'folder' => $plan['to'] ] ) ),
		'rename'        => cfCode( cfPost( $appData, 'crm-files/rename', [ 'id' => $plan['file'], 'name' => 'Renamed.01.mp3' ] ) ),
		'client-delete' => cfCode( cfPost( $appData, 'crm-clients/delete', [ 'id' => (string) $plan['client'], 'confirm' => (string) $plan['number'] ] ) ),
		default         => 'op',
	};
};

$mails = [];
cfTransport( $worker, $mails );

if( in_array( $mode, [ 'approve', 'approve-hold' ], true ) ) {
	$racer = cfMember( $worker, $mails, (string) ( $data['who'] ?? 'racer' ), (string) $data['group'] );
	cfSignIn( $worker, 'admin@example.org' );
}

// The deletion of a project paused after the veto of the core has looked and before its file is written: the window of the class
if( $mode === 'project-hold' ) {

	\Nino\Callbacks::registerCallback( $worker, '/nino/elements/delete/crm-projects', static function( array &$appData, mixed &$typeData ) use ( $go ): mixed {

		touch( $go. '-held' );

		while( clearstatcache( true ) === null && is_file( $go. '-release' ) === false )
			usleep( 500 );

		return $typeData;
	} );
}

// A write lock of the database that is held until the release, with no row written
if( $mode === 'db-hold' ) {

	$holdLock = static function() use ( &$worker, $go ): void {

		\Nino\Modules\Crm\Db::transaction( $worker, static function() use ( $go ): bool {

			touch( $go. '-held' );

			while( clearstatcache( true ) === null && is_file( $go. '-release' ) === false )
				usleep( 500 );

			return true;
		} );
	};
}

if( $mode === 'approve-hold' )
	$pause( 'BEFORE INSERT', 'records' );
elseif( $mode === 'client-hold' )
	$pause( 'BEFORE DELETE', 'clients' );

touch( $go. '-up' );

while( is_file( $go. '-go' ) === false )
	usleep( 200 );

if( in_array( $mode, [ 'approve', 'approve-hold' ], true ) ) {

	echo json_encode( [ 'answer' => $approve( $worker, $data ), 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

// A comment of a member, written the way the route of the portal writes it
if( $mode === 'comment' ) {

	$made = \Nino\Modules\CrmMediareview\Comments::add( $worker, (string) $data['file'], [ 'kind' => 'member', 'id' => (string) $data['member'], 'group' => (string) $data['group'] ], null, 'Raced', '', '/portal/files' );
	echo json_encode( [ 'answer' => is_array( $made ) === true ? 'made' : $made, 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

if( $mode === 'project-hold' ) {

	$result = \Nino\Elements::deleteElement( $worker, '/crm-projects/'. (string) $data['project'], '*' );
	echo json_encode( [ 'answer' => $result === false ? 'refused' : 'deleted', 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

if( $mode === 'db-hold' ) {

	$holdLock();
	echo json_encode( [ 'answer' => 'released', 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

if( in_array( $mode, [ 'change', 'client-hold' ], true ) ) {

	echo json_encode( [ 'answer' => $change( $worker, $data ), 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

// The race: the rounds the suite sets, one after the other - each an operation on the file or the client of the round, at a moment of its own, while the suite approves the version in its own process
if( $mode === 'loop' ) {

	$counts = [];

	for( $round = 1; is_file( $go. '-stop' ) === false; ) {

		if( is_file( $go. '-round-'. $round ) === false ) {
			usleep( 300 );

			continue;
		}

		$plan = (array) json_decode( (string) file_get_contents( $go. '-round-'. $round ), true );
		usleep( random_int( 0, (int) ( $plan['spread'] ?? 30000 ) ) );
		$answer = $change( $worker, $plan );
		$counts[$answer] = ( $counts[$answer] ?? 0 ) + 1;

		// Written whole and put in place in one step, so that the suite never reads half of it
		file_put_contents( $go. '-part-'. $round, json_encode( $answer ) );
		rename( $go. '-part-'. $round, $go. '-done-'. $round );
		$round++;
	}

	echo json_encode( [ 'counts' => $counts, 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

exit( 0 );
