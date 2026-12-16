<?php
declare(strict_types=1);

// An approval against a change of the file and against the deletion of the client, with a second process: the lock of the index of Files and the write lock of the database are what the orders are decided by, and each order has its answer

use Nino\Modules\CrmMediareview\Approval;

echo "The approval and the owner, two processes\n";

$run = static function( string $tag, string $mode, array $args, array $env = [] ) use ( $features, $root, $signals ): array {

	$go = $signals. '/go-'. bin2hex( random_bytes( 5 ) ). '-'. $tag;
	$spawned = cfSpawn( __DIR__. '/crm-mediareview-approval-smoke.php', [ 'worker', $features, (string) $args['where'], $go ], $env + [ 'MR_MODE' => $mode, 'CF_INI' => '', 'NINO_ROOT' => $root, 'MR_DATA' => json_encode( $args['data'] ?? [] ) ] );

	return [ 'go' => $go, 'spawned' => $spawned, 'pid' => (int) ( proc_get_status( $spawned[0] )['pid'] ?? 0 ) ];
};
$start = static function( array $one ): void { cfAwait( $one['go']. '-up' ); touch( $one['go']. '-go' ); };
$answerOf = static fn( array $one ): array => (array) json_decode( cfFinish( $one['spawned'] )[0], true );

/**
 *	A world with a client, a project of it with its folder released for download, a title with one version, and a second project folder to move to
 *
 *	@return 	array											[ web, where, client, project, folder, file, target folder ]
 */
$fresh = static function( string $name ): array {

	[ $project, $where ] = cfWorld( $name, [ 'crm-portal', 'crm-mediareview' ] );
	$world = cfRequest( $where );
	cfSignIn( $world, 'admin@example.org' );
	$client = cfClient( $world, [ 'name' => 'Race '. $name ] );
	$made = cfProject( $world, (int) $client['id'], 'Raced' );
	$id = (string) $made['project']['id'];
	$folder = \Nino\Modules\CrmFiles\Folders::of( $world, $id );
	$second = cfProject( $world, (int) $client['id'], 'Second' );
	cfBody( $world, 'crm-files/download', [ 'id' => $id, 'on' => true ] );
	$file = cfFile( $world, $folder, 'Raced.01.mp3', 'RACED' );

	return [ $world, $where, $client, $id, $folder, $file, \Nino\Modules\CrmFiles\Folders::of( $world, (string) $second['project']['id'] ) ];
};
$records = static fn( array &$world, string $file ): int => (int) cfRows( $world, 'SELECT COUNT(*) AS n FROM records WHERE thing_id = :f', [ 'f' => $file ] )[0]['n'];
$plan = static fn( array $w ): array => [ 'group' => cfGroup( $w[2] ), 'project' => $w[3], 'file' => $w[5]['id'], 'op' => 'delete', 'client' => (int) $w[2]['id'], 'number' => $w[2]['number'], 'to' => $w[6] ];

// 1. The approval is in its transaction - the index of Files is locked, the write lock of the database is held, the record is next - when the owner deletes the file: the deletion waits for the lock of the index, and is refused when it gets it
$w1 = $fresh( 'mr-arace-1' );
$A = $run( 'A', 'approve-hold', [ 'where' => $w1[1], 'data' => $plan( $w1 ) ] );
$start( $A );
cfAwait( $A['go']. '-held' );
$D = $run( 'D', 'change', [ 'where' => $w1[1], 'data' => $plan( $w1 ) ] );
$start( $D );
cfAwaitIdle( $D['pid'] );
$beforeRelease = \Nino\Modules\Files::file( $w1[0], $w1[5]['id'] ) !== null;
touch( $A['go']. '-release' );
$approver = $answerOf( $A );
$deleter = $answerOf( $D );
check( 'an owner who deletes the file while its approval is being written waits for the lock of the index, and is told it is approved: 409 crm_mediareview_approved, and the file and the record are there',
	$approver['answer'] === 'approved' && $deleter['answer'] === '409 crm_mediareview_approved' && $beforeRelease === true && \Nino\Modules\Files::file( $w1[0], $w1[5]['id'] ) !== null && $records( $w1[0], $w1[5]['id'] ) === 1 && $approver['warnings'] === [] && $deleter['warnings'] === [] );

// 2. The deletion of the file is done before the approval looks at it: the file is gone, and the customer is told that it is none
$w2 = $fresh( 'mr-arace-2' );
$D = $run( 'D', 'change', [ 'where' => $w2[1], 'data' => $plan( $w2 ) ] );
$start( $D );
$deleter = $answerOf( $D );
$A = $run( 'A', 'approve', [ 'where' => $w2[1], 'data' => $plan( $w2 ) ] );
$start( $A );
$approver = $answerOf( $A );
check( 'a version that the owner deleted before the approval is a file that is none for the customer: 404, and no record is written', $deleter['answer'] === '200 -' && $approver['answer'] === '404' && $records( $w2[0], $w2[5]['id'] ) === 0 );

// 3. The deletion of the client waits for the approval that is being written, and takes it with the client
$w3 = $fresh( 'mr-arace-3' );
$A = $run( 'A', 'approve-hold', [ 'where' => $w3[1], 'data' => $plan( $w3 ) ] );
$start( $A );
cfAwait( $A['go']. '-held' );
$D = $run( 'D', 'change', [ 'where' => $w3[1], 'data' => [ 'op' => 'client-delete' ] + $plan( $w3 ) ] );
$start( $D );
cfAwaitIdle( $D['pid'] );
touch( $A['go']. '-release' );
$approver = $answerOf( $A );
$deleter = $answerOf( $D );
check( 'a client who is deleted while an approval of its file is being written waits for it, and the approval goes with the client: nothing of it is left, and the file is gone with the client',
	$approver['answer'] === 'approved' && $deleter['answer'] === '200 -' && cfRows( $w3[0], 'SELECT COUNT(*) AS n FROM records' )[0]['n'] === 0 && \Nino\Modules\Files::file( $w3[0], $w3[5]['id'] ) === null && cfRows( $w3[0], 'SELECT COUNT(*) AS n FROM logbook WHERE kind = :k', [ 'k' => 'approved' ] )[0]['n'] === 0 );

// 4. The other order: the deletion of the client is in its transaction when the customer approves: the approval waits and finds nothing
$w4 = $fresh( 'mr-arace-4' );
// The member of the approval is up - signed in and linked to its client, which are writes of the database - before the deletion holds the write lock
$A = $run( 'A', 'approve', [ 'where' => $w4[1], 'data' => $plan( $w4 ) ] );
cfAwait( $A['go']. '-up' );
$D = $run( 'D', 'client-hold', [ 'where' => $w4[1], 'data' => [ 'op' => 'client-delete' ] + $plan( $w4 ) ] );
$start( $D );
cfAwait( $D['go']. '-held' );
$start( $A );
cfAwaitIdle( $A['pid'] );
touch( $D['go']. '-release' );
$deleter = $answerOf( $D );
$approver = $answerOf( $A );
check( 'an approval that is made while the client is being deleted waits, and finds nothing: it is refused as a file that is none (or as one that is not the customer\'s any more), the deletion goes through, and no record is left',
	$deleter['answer'] === '200 -' && in_array( $approver['answer'], [ '404', '503', 'invalid', 'file' ], true ) === true && cfRows( $w4[0], 'SELECT COUNT(*) AS n FROM records' )[0]['n'] === 0 );
echo '  answers: '. $approver['answer']. ' '. $deleter['answer']. "\n";

// 5. A comment that waits for the write lock while the approval is written finds the version approved, and is refused as closed: the comment and the approval meet in one of two orders
$w6 = $fresh( 'mr-arace-6' );
$racer = \Nino\Modules\Members::add( $w6[0], 'late@example.org', 'Late', cfGroup( $w6[2] ) );
$A = $run( 'A', 'approve-hold', [ 'where' => $w6[1], 'data' => $plan( $w6 ) ] );
$start( $A );
cfAwait( $A['go']. '-held' );
$C = $run( 'C', 'comment', [ 'where' => $w6[1], 'data' => [ 'file' => $w6[5]['id'], 'member' => $racer['id'], 'group' => cfGroup( $w6[2] ) ] ] );
$start( $C );
cfAwaitIdle( $C['pid'] );
touch( $A['go']. '-release' );
$approver = $answerOf( $A );
$commenter = $answerOf( $C );
check( 'a customer comment that is written while the approval of the version is being written waits, and is refused as closed: nothing of it is kept', $approver['answer'] === 'approved' && $commenter['answer'] === 'closed' && cfRows( $w6[0], 'SELECT COUNT(*) AS n FROM media_comments' )[0]['n'] === 0 && $commenter['warnings'] === [] );

// 5b. Two customers of the client approve the same version at once: the first writes the record under the lock, the second waits for the lock of the index and finds the version approved
$w7 = $fresh( 'mr-arace-7' );
// Both processes are up - the member of each has signed in, which the portal writes down as a visit - before the first holds the write lock: a sign-in that waited for that lock would say so to the log
$A = $run( 'A', 'approve-hold', [ 'where' => $w7[1], 'data' => $plan( $w7 ) ] );
cfAwait( $A['go']. '-up' );
$B = $run( 'B', 'approve', [ 'where' => $w7[1], 'data' => [ 'who' => 'second' ] + $plan( $w7 ) ] );
cfAwait( $B['go']. '-up' );
touch( $A['go']. '-go' );
cfAwait( $A['go']. '-held' );
touch( $B['go']. '-go' );
cfAwaitIdle( $B['pid'] );
touch( $A['go']. '-release' );
$first = $answerOf( $A );
$second = $answerOf( $B );
check( 'two approvals of one version at the same time keep one record: the second waits for the lock of the index and is told that the version is not to be approved (invalid)', $first['answer'] === 'approved' && $second['answer'] === 'invalid' && $records( $w7[0], $w7[5]['id'] ) === 1 && $first['warnings'] === [] && $second['warnings'] === [] );

// 5c. The deletion of the project is past the veto of the core when the customer approves: both go through - the window is the one the class says - and the file of the project that is gone is not held for ever
$w8 = $fresh( 'mr-arace-8' );
$A = $run( 'A', 'approve', [ 'where' => $w8[1], 'data' => $plan( $w8 ) ] );
cfAwait( $A['go']. '-up' );
$P = $run( 'P', 'project-hold', [ 'where' => $w8[1], 'data' => [ 'project' => $w8[3] ] ] );
$start( $P );
cfAwait( $P['go']. '-held' );
$start( $A );
$approver = $answerOf( $A );
touch( $P['go']. '-release' );
$deleter = $answerOf( $P );
$w8b = cfRequest( $w8[1] );
cfSignIn( $w8b, 'admin@example.org' );
check( 'an approval that is written between the veto of the core and the deletion of the project goes through with it, and the file of the project that is gone is not held: the owner deletes it',
	$approver['answer'] === 'approved' && $deleter['answer'] === 'deleted' && $records( $w8b, $w8[5]['id'] ) === 1 && \Nino\Modules\Crm\Projects::exists( $w8b, $w8[3] ) === false && cfAnswer( $w8b, 'crm-files/delete', [ 'id' => $w8[5]['id'] ] ) === '200 -' );

// 5d. The second question inside the write lock: the project is set done between the question under the lock of the index and the write lock of the database
$w9 = $fresh( 'mr-arace-9' );
$A = $run( 'A', 'approve', [ 'where' => $w9[1], 'data' => $plan( $w9 ) ] );
cfAwait( $A['go']. '-up' );
$X = $run( 'X', 'db-hold', [ 'where' => $w9[1], 'data' => [] ] );
$start( $X );
cfAwait( $X['go']. '-held' );
$start( $A );
cfAwaitIdle( $A['pid'] );
\Nino\Elements::updateElement( $w9[0], \Nino\Modules\Crm\Projects::TYPE. '/'. $w9[3], [ 'done' => true ], '*' );
touch( $X['go']. '-release' );
$approver = $answerOf( $A );
$holder = $answerOf( $X );
check( 'a project that is set done while the approval waits for the write lock is asked a second time inside it: invalid, and no record is written', $holder['answer'] === 'released' && $approver['answer'] === 'invalid' && $records( $w9[0], $w9[5]['id'] ) === 0 );

// 6. The loop: rounds of a client with a version that the owner deletes, moves, renames or deletes with the client while the customer approves it, the moment of each chosen by chance
[ $w5, $where5 ] = ( static function(): array { [ $project, $where ] = cfWorld( 'mr-arace-5', [ 'crm-portal', 'crm-mediareview' ] ); return [ cfRequest( $where ), $where ]; } )();
cfSignIn( $w5, 'admin@example.org' );
$mails5 = [];
cfTransport( $w5, $mails5 );
$rounds = ninoRounds( 20, 200 );
$L = $run( 'L', 'loop', [ 'where' => $where5 ] );
$start( $L );
$ops = [ 'delete', 'move', 'rename', 'client-delete' ];
$table = [];
$wrong = [];

for( $round = 1; $round <= $rounds; $round++ ) {

	$client = cfClient( $w5, [ 'name' => 'Loop '. $round ] );
	$made = cfProject( $w5, (int) $client['id'], 'Loop' );
	$id = (string) $made['project']['id'];
	$folder = \Nino\Modules\CrmFiles\Folders::of( $w5, $id );
	$second = cfProject( $w5, (int) $client['id'], 'Other' );
	cfBody( $w5, 'crm-files/download', [ 'id' => $id, 'on' => true ] );
	$file = cfFile( $w5, $folder, 'Loop.01.mp3', 'LOOP' );
	$op = $ops[$round % 4];
	$member = cfMember( $w5, $mails5, 'loop'. $round, cfGroup( $client ) );
	cfAs( $w5, 'loop'. $round );
	$form = mrForm( $w5, $id, $file['id'] );
	// Written whole and put in place in one step, so that the worker never reads half of a plan
	file_put_contents( $L['go']. '-plan-'. $round, json_encode( [ 'file' => $file['id'], 'op' => $op, 'to' => \Nino\Modules\CrmFiles\Folders::of( $w5, (string) $second['project']['id'] ), 'client' => (int) $client['id'], 'number' => $client['number'], 'spread' => 15000 ] ) );
	rename( $L['go']. '-plan-'. $round, $L['go']. '-round-'. $round );
	usleep( random_int( 0, 15000 ) );
	[ $status, $location ] = mrApprove( $w5, $form );
	$state = $status === 303 ? mrApprovalState( $location ) : (string) $status;
	// The outbox takes a number of mails and no more: the round delivers the one it made
	\Nino\Mail::deliverQueued( $w5, 100 );
	cfAwait( $L['go']. '-done-'. $round, 60 );
	$changed = (string) json_decode( (string) @file_get_contents( $L['go']. '-done-'. $round ), true );
	cfSignIn( $w5, 'admin@example.org' );

	$left = (int) cfRows( $w5, 'SELECT COUNT(*) AS n FROM records WHERE thing_id = :f', [ 'f' => $file['id'] ] )[0]['n'];
	$entry = cfIndex( $w5 )['files'][$file['id']] ?? null;
	$table[$op. ' '. $state. ' '. $changed] = ( $table[$op. ' '. $state. ' '. $changed] ?? 0 ) + 1;

	// What may be: the approval is kept and the change was refused, or the change was done and the approval was not kept - never both, and never a record of a client that is gone
	$good = $op === 'client-delete' ? ( $changed === '200 -' && $left === 0 && $entry === null && in_array( $state, [ 'approved', '404', '409', 'invalid', 'file', 'guest' ], true ) === true )
		: ( $state === 'approved' ? ( $changed === '409 crm_mediareview_approved' && $left === 1 && $entry !== null && $entry['folder'] === $folder && $entry['name'] === 'Loop.01.mp3' )
			: ( $changed === '200 -' && $left === 0 && in_array( $state, [ '404', 'invalid', 'changed', 'guest' ], true ) === true ) );

	if( $good === false )
		$wrong[] = $round. ': '. $op. ' '. $state. ' '. $changed. ' records '. $left;
}

touch( $L['go']. '-stop' );
$loop = $answerOf( $L );
ksort( $table );
check( 'in '. $rounds. ' rounds of an approval against the deletion, the move and the renaming of its file and the deletion of its client, each round is either approved with the change refused - the file as it was, its record there - or changed with no record, and a client that is deleted leaves no record: no round had both', $wrong === [] && array_sum( $table ) === $rounds && ( $loop['warnings'] ?? [ 'x' ] ) === [] );
echo '  rounds: '. json_encode( $table ). "\n";

if( $wrong !== [] )
	echo '  wrong: '. implode( '; ', array_slice( $wrong, 0, 10 ) ). "\n";

$warned = ninoWarnings();
check( 'nothing of this said a thing to the log of PHP', $warned === [] );
