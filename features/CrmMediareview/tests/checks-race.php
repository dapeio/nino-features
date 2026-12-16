<?php
declare(strict_types=1);

// A comment against the deletion of the client whose file it is on, with a second process: the write lock of the database is what the two orders are decided by, and each order has its answer

echo "The comment and the deletion of a client, two processes\n";

$run = static function( string $tag, string $mode, array $args, array $env = [] ) use ( $features, $root, $signals ): array {

	$go = $signals. '/go-'. bin2hex( random_bytes( 5 ) ). '-'. $tag;
	$spawned = cfSpawn( __DIR__. '/crm-mediareview-smoke.php', [ 'worker', (string) ( $args['features'] ?? $features ), (string) $args['where'], $go ], $env + [ 'MR_MODE' => $mode, 'CF_INI' => '', 'NINO_ROOT' => $root, 'MR_ACTION' => (string) ( $args['action'] ?? '' ), 'MR_DATA' => json_encode( $args['data'] ?? [] ) ] );

	return [ 'go' => $go, 'spawned' => $spawned, 'pid' => (int) ( proc_get_status( $spawned[0] )['pid'] ?? 0 ) ];
};
$start = static function( array $one ): void { cfAwait( $one['go']. '-up' ); touch( $one['go']. '-go' ); };
$answerOf = static fn( array $one ): array => (array) json_decode( cfFinish( $one['spawned'] )[0], true );
$fresh = static function( string $name ): array {

	[ $project, $where ] = cfWorld( $name, [ 'crm-portal', 'crm-mediareview' ] );
	$world = cfRequest( $where );
	cfSignIn( $world, 'admin@example.org' );
	$client = cfClient( $world, [ 'name' => 'Race '. $name ] );
	$made = cfProject( $world, (int) $client['id'], 'Raced' );
	$folder = \Nino\Modules\CrmFiles\Folders::of( $world, (string) $made['project']['id'] );
	$member = \Nino\Modules\Members::add( $world, 'racer@example.org', 'Racer', cfGroup( $client ) );
	$file = cfFile( $world, $folder, 'Raced.mp3', 'RACED' );

	return [ $world, $where, $client, [ 'file' => $file['id'], 'member' => $member['id'], 'group' => cfGroup( $client ), 'folder' => $folder ] ];
};
$left = static fn( array &$world ): int => (int) cfRows( $world, 'SELECT COUNT(*) AS n FROM media_comments' )[0]['n'];

// 1. The deletion is in its transaction - the rows of the client are deleted, the client row is next - when a comment is written: the comment waits for the lock, and finds no client
[ $w1, $where1, $c1, $plan1 ] = $fresh( 'mr-race-1' );
$D = $run( 'D', 'delete-hold', [ 'where' => $where1, 'action' => 'crm-clients/delete', 'data' => [ 'id' => (string) $c1['id'], 'confirm' => $c1['number'] ] ] );
$start( $D );
cfAwait( $D['go']. '-held' );
$W = $run( 'W', 'add', [ 'where' => $where1, 'data' => $plan1 ] );
$start( $W );
cfAwaitIdle( $W['pid'] );
touch( $D['go']. '-release' );
$deleterAnswer = $answerOf( $D );
$writerAnswer = $answerOf( $W );
check( 'a comment that is written while the client is being deleted waits for the lock and finds no client: it is refused as a file that is none, and nothing of it is left', $deleterAnswer['answer'] === '200 -' && $writerAnswer['answer'] === 'file' && $left( $w1 ) === 0 && $writerAnswer['warnings'] === [] );

// 2. The other order: the comment is inserted and the process holds the write lock while it is - the deletion waits for it, and takes the comment with the client
[ $w2, $where2, $c2, $plan2 ] = $fresh( 'mr-race-2' );
$W = $run( 'W', 'add-hold', [ 'where' => $where2, 'data' => $plan2 ] );
$start( $W );
cfAwait( $W['go']. '-held' );
$D = $run( 'D', 'delete', [ 'where' => $where2, 'action' => 'crm-clients/delete', 'data' => [ 'id' => (string) $c2['id'], 'confirm' => $c2['number'] ] ] );
$start( $D );
cfAwaitIdle( $D['pid'] );
touch( $W['go']. '-release' );
$writerAnswer = $answerOf( $W );
$deleterAnswer = $answerOf( $D );
check( 'a comment whose row is written before the deletion of the client commits goes with the client: the writer was answered that it is made - true of the order it had -, and the deletion deletes the comment, and nothing is left', $writerAnswer['answer'] === 'made' && $deleterAnswer['answer'] === '200 -' && $left( $w2 ) === 0 );

// 3. The fix of the status line deletes the comments of the files Files does not have: a comment written on a file that is new, while it runs, is none of them. The fix reads the index of Files inside its transaction, the write asks it inside its own, and
// both orders are whole. The first order needs the fix to stop between its two reads: a copy of the package that is held there by a file is the one the process of the fix runs
$loose = static function( array &$world ): void { \Nino\Modules\Crm\Db::exec( $world, 'INSERT INTO media_comments ( id, file, author, text, created ) VALUES ( \'aaaaaaaaaaaa\', \'bbbbbbbbbbbb\', \'owner\', \'Loose\', \'2026-01-01T00:00:00Z\' )' ); };
$held = $signals. '/features-held';
cfCopy( $features, $held );
$hook = "\$files = Store::read( \$appData )['files'];\n";
$source = (string) file_get_contents( $held. '/CrmMediareview/Status/Status.php' );
$patched = str_replace( $hook, $hook. "\t\t\tif( (string) getenv( 'MR_HOLD' ) !== '' ) { touch( getenv( 'MR_HOLD' ). '-held' ); while( clearstatcache( true ) === null && is_file( getenv( 'MR_HOLD' ). '-release' ) === false ) usleep( 500 ); }\n", $source, $applied );
file_put_contents( $held. '/CrmMediareview/Status/Status.php', $patched );
$fix = [ 'action' => 'crm/setup', 'data' => [ 'key' => 'mediareview-comments' ] ];

[ $w4, $where4, $c4, $plan4 ] = $fresh( 'mr-race-4' );
$loose( $w4 );
$stop = $signals. '/hold-'. bin2hex( random_bytes( 5 ) );
$F = $run( 'F', 'delete', [ 'where' => $where4, 'features' => $held ] + $fix, [ 'MR_HOLD' => $stop ] );
$start( $F );
$stopped = cfAwait( $stop. '-held' );
$W = $run( 'W', 'new-add', [ 'where' => $where4, 'data' => $plan4 ], [ 'MR_HOLD' => '' ] );
$start( $W );
cfAwaitIdle( $W['pid'], $W['go']. '-added' );
touch( $stop. '-release' );
$fixAnswer = $answerOf( $F );
$writeAnswer = $answerOf( $W );
$texts = array_column( cfRows( $w4, 'SELECT text FROM media_comments' ), 'text' );
check( 'a comment written on a new file while the fix of the status line runs is not taken for a loose one: the fix and the write wait for one another, the comment is made and is there afterwards, and the loose comment is gone', $applied === 1 && $stopped === true && $fixAnswer['answer'] === '200 -' && $writeAnswer['answer'] === 'made' && $texts === [ 'Written during the fix' ] && $fixAnswer['warnings'] === [] && $writeAnswer['warnings'] === [] );

[ $w5, $where5, $c5, $plan5 ] = $fresh( 'mr-race-5' );
$loose( $w5 );
$W = $run( 'W', 'add-hold', [ 'where' => $where5, 'data' => $plan5 ] );
$start( $W );
cfAwait( $W['go']. '-held' );
$F = $run( 'F', 'delete', [ 'where' => $where5 ] + $fix );
$start( $F );
cfAwaitIdle( $F['pid'] );
touch( $W['go']. '-release' );
$writeAnswer = $answerOf( $W );
$fixAnswer = $answerOf( $F );
$texts = array_column( cfRows( $w5, 'SELECT text FROM media_comments' ), 'text' );
check( 'the other order: a comment that is being written when the fix is pressed is waited for, and the fix then finds its file in the index: the comment stays, the loose one goes', $writeAnswer['answer'] === 'made' && $fixAnswer['answer'] === '200 -' && $texts === [ 'Raced' ] );

// 4. The loop: rounds of a client with a file that is deleted while a second process writes comments on it, the moment of each chosen by chance
[ $w3, $where3 ] = ( static function(): array { [ $project, $where ] = cfWorld( 'mr-race-3', [ 'crm-portal', 'crm-mediareview' ] ); return [ cfRequest( $where ), $where ]; } )();
cfSignIn( $w3, 'admin@example.org' );
$rounds = ninoRounds( 20, 200 );
$L = $run( 'L', 'loop', [ 'where' => $where3 ] );
$start( $L );
$outcomes = [];
$leftover = 0;
$deletes = [];

for( $round = 1; $round <= $rounds; $round++ ) {

	$client = cfClient( $w3, [ 'name' => 'Loop '. $round ] );
	$made = cfProject( $w3, (int) $client['id'], 'Loop' );
	$folder = \Nino\Modules\CrmFiles\Folders::of( $w3, (string) $made['project']['id'] );
	$member = \Nino\Modules\Members::add( $w3, 'loop'. $round. '@example.org', 'Loop', cfGroup( $client ) );
	$file = cfFile( $w3, $folder, 'Loop.mp3', 'LOOP' );
	// Written whole and put in place in one step, so that the worker never reads half of a plan
	file_put_contents( $L['go']. '-plan-'. $round, json_encode( [ 'file' => $file['id'], 'member' => $member['id'], 'group' => cfGroup( $client ), 'spread' => 20000 ] ) );
	rename( $L['go']. '-plan-'. $round, $L['go']. '-round-'. $round );
	usleep( random_int( 0, 20000 ) );
	$deletes[] = cfCode( cfPost( $w3, 'crm-clients/delete', [ 'id' => (string) $client['id'], 'confirm' => $client['number'] ] ) );
	cfAwait( $L['go']. '-done-'. $round, 60 );

	foreach( (array) json_decode( (string) @file_get_contents( $L['go']. '-done-'. $round ), true ) as $one )
		$outcomes[$one] = ( $outcomes[$one] ?? 0 ) + 1;

	$leftover += (int) cfRows( $w3, 'SELECT COUNT(*) AS n FROM media_comments WHERE file = :f', [ 'f' => $file['id'] ] )[0]['n'];
}

touch( $L['go']. '-stop' );
$loop = $answerOf( $L );
check( 'in '. $rounds. ' rounds of a comment against the deletion of its client, each of the writer\'s comments was either made or refused as a file that is none, the deletion always went through, and no comment was left behind', array_diff( array_keys( $outcomes ), [ 'made', 'file' ] ) === [] && array_sum( $outcomes ) === $rounds * 3 && array_unique( $deletes ) === [ '200 -' ] && $leftover === 0 && ( $loop['warnings'] ?? [ 'x' ] ) === [] );
echo '  rounds: '. json_encode( $outcomes ). ' deletions: '. json_encode( array_count_values( $deletes ) ). ' left: '. $leftover. "\n";

$warned = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP', $warned === [] );
