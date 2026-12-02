<?php
declare(strict_types=1);

// The processes the suite starts: this file's own, again, in a mode of its own, so that what a lock of the database or an index keeps for a process is seen by another - a lock of SQLite is a lock of a process, and a test that holds both
// ends in one process sees none of it. Each says it is up with a file, waits for the word to go, and answers on its output. Nothing waits for a length of time that is a guess: the processes wait for one another by files

if( in_array( $argv[1] ?? '', [ 'worker', 'locker' ], true ) === false )
	return;

$mode = (string) getenv( 'CF_MODE' );
$go = (string) $argv[4];
$worker = cfRequest( (string) $argv[3] );

if( (string) getenv( 'CF_MODE' ) !== 'pack' )
	cfSignIn( $worker, 'admin@example.org' );

// What the package of the fixtures that holds files does in this process: the suite says it with the environment
if( is_string( getenv( 'CF_HOLD' ) ) === true && getenv( 'CF_HOLD' ) !== '' )
	$worker['./cf/hold'] = (array) json_decode( (string) getenv( 'CF_HOLD' ), true );
$action = (string) getenv( 'CF_ACTION' );
$data = (array) json_decode( (string) getenv( 'CF_DATA' ), true );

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
	method_exists( $connection, 'createFunction' ) === true ? $connection->createFunction( 'cf_hold', $hold ) : $connection->sqliteCreateFunction( 'cf_hold', $hold );
	$connection->exec( 'CREATE TEMP TRIGGER cf_hold '. $when. ' ON '. $table. ' BEGIN SELECT cf_hold(); END' );
};

if( $mode === 'delete-hold' )
	$pause( 'BEFORE DELETE', 'clients' );
elseif( $mode === 'insert-hold' )
	$pause( 'BEFORE INSERT', (string) getenv( 'CF_TABLE' ) );
elseif( $mode === 'wipe-hold' )
	$pause( 'BEFORE DELETE', 'clients' );

touch( $go. '-up' );

while( is_file( $go. '-go' ) === false )
	usleep( 200 );

if( in_array( $mode, [ 'delete-hold', 'insert-hold', 'plain', 'wipe-hold' ], true ) ) {

	$answer = cfPost( $worker, $action, $data );
	echo json_encode( [ 'answer' => cfCode( $answer ), 'body' => $answer[1], 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

// A ZIP of a choice of files, as a request the kernel answers with a file: what the answer says, whether the file was there at the end of the request, and what the process used of its memory
if( $mode === 'zip' ) {

	$answer = cfGet( $worker, $action );
	$file = (string) ( $answer[1]['file'] ?? '' );

	// The shutdown function of the package is what takes the file away: it runs after this, when the process ends - the caller looks after it
	echo json_encode( [ 'status' => $answer[0], 'file' => $file, 'there' => $file !== '' && is_file( $file ), 'size' => $file !== '' && is_file( $file ) ? filesize( $file ) : 0, 'peak' => memory_get_peak_usage( true ), 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

// A ZIP made by the function that makes ZIPs, in a process that has no database open: what it opens, among the descriptors of the process, and what the core holds of connections
if( $mode === 'pack' ) {

	is_dir( $argv[3]. '/private/data/crm-zip' ) === true || mkdir( $argv[3]. '/private/data/crm-zip', 0755, true );
	$target = $argv[3]. '/private/data/crm-zip/files-'. bin2hex( random_bytes( 4 ) ). '.zip';
	$made = \Nino\Modules\CrmFiles\Zip::pack( [ [ 'file' => [ 'id' => 'aaaaaaaaaaaa', 'name' => 'Big.txt', 'ext' => 'txt' ], 'number' => 'K-1', 'path' => $action ] ], $target );
	$zip = new \ZipArchive();
	$entries = [];

	if( $made === true && $zip->open( $target ) === true ) {

		for( $at = 0; $at < $zip->numFiles; $at++ )
			$entries[] = (string) $zip->getNameIndex( $at );

		$zip->close();
	}

	$database = [];

	foreach( glob( '/proc/self/fd/*' ) ?: [] as $descriptor )
		if( str_contains( (string) @readlink( $descriptor ), 'crm.sqlite' ) === true )
			$database[] = $descriptor;

	@unlink( $target );
	echo json_encode( [ 'made' => $made, 'entries' => $entries, 'database' => $database, 'held' => count( \Nino\Modules\Crm\Db::held( $worker ) ), 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

// The race: the rounds the suite sets, one after the other, each a number of the actions of the owner on the folders and files of a client that the suite deletes at the same time
if( $mode === 'loop' ) {

	$mine = (string) getenv( 'CF_PART' );
	$plans = (string) ( getenv( 'CF_PLAN' ) ?: $go );
	$counts = [];

	for( $round = 1; is_file( $plans. '-stop' ) === false; ) {

		if( is_file( $plans. '-round-'. $round ) === false ) {
			usleep( 300 );

			continue;
		}

		$plan = (array) json_decode( (string) file_get_contents( $plans. '-round-'. $round ), true );
		usleep( random_int( 0, (int) ( $plan['spread'] ?? 30000 ) ) );
		$answers = [];

		if( $mine === 'folders' ) {
			$answers[] = cfCode( cfPost( $worker, 'crm-files/folder-make', [ 'id' => $plan['project'] ] ) );
			$answers[] = cfCode( cfPost( $worker, 'crm-files/folder-add', [ 'client' => (string) $plan['client'], 'name' => 'Raced' ] ) );
			$answers[] = cfCode( cfPost( $worker, 'crm-files/upload-folder', [ 'client' => (string) $plan['client'] ] ) );
			$answers[] = cfCode( cfPost( $worker, 'crm-files/download', [ 'id' => $plan['project'], 'on' => true ] ) );
		}
		else {
			$answers[] = cfCode( cfUpload( $worker, (string) $plan['folder'], 'Raced.txt', 'RACED-BYTES' )[0] );
			$answers[] = cfCode( cfPost( $worker, 'crm-files/move', [ 'id' => $plan['file'], 'folder' => $plan['other'] ] ) );
			$answers[] = cfCode( cfPost( $worker, 'crm-files/change', [ 'id' => $plan['file'], 'visible' => false, 'notify' => false ] ) );
			$answers[] = cfCode( cfPost( $worker, 'crm-files/download', [ 'id' => $plan['project'], 'on' => false ] ) );
		}

		foreach( $answers as $one )
			$counts[$one] = ( $counts[$one] ?? 0 ) + 1;

		file_put_contents( $go. '-done-'. $mine. '-'. $round, json_encode( $answers ) );
		$round++;
	}

	echo json_encode( [ 'counts' => $counts, 'warnings' => ninoWarnings() ] );
	exit( 0 );
}

exit( 0 );
