<?php
declare(strict_types=1);

// The helpers of the suites of the package that need nothing of the kernel: copying and removing folders, and the waiting of processes for one another by files

function cfCopy( string $from, string $to, array $skip = [] ): void {

	mkdir( $to, 0755, true );

	foreach( array_diff( (array) scandir( $from ), [ '.', '..' ] ) as $name ) {

		if( in_array( $name, $skip, true ) === true )
			continue;

		if( is_dir( $from. '/'. $name ) === true )
			cfCopy( $from. '/'. $name, $to. '/'. $name, $skip );
		else
			copy( $from. '/'. $name, $to. '/'. $name );
	}
}

function cfRemove( string $folder ): void {

	if( is_dir( $folder ) === false && is_link( $folder ) === false )
		return;

	if( is_link( $folder ) === true ) {
		unlink( $folder );

		return;
	}

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $item )
		$item->isDir() === true && $item->isLink() === false ? @rmdir( (string) $item->getPathname() ) : @unlink( (string) $item->getPathname() );

	@rmdir( $folder );
}

/**
 *	Wait until a file is there, or a number of seconds have gone: signal files are how the processes of the suite wait for one another, never a sleep of a length that is a guess
 */
function cfAwait( string $file, int $seconds = 30 ): bool {

	for( $waited = 0; $waited < $seconds * 1000; $waited++ ) {

		clearstatcache( true, $file );

		if( is_file( $file ) === true )
			return true;

		usleep( 1000 );
	}

	return false;
}

/**
 *	Wait until a process is idle: it sleeps - the state of the process is S, which is what a process that waits for a lock of the database is in between its tries - and has used no time of the processor over some looks one after the other. A process
 *	that is runnable and waits for the processor, or reads from the disk, is not idle. Where /proc is not there it is a short while. A process that has said it is done - the file $until is there - needs no more waiting
 */
function cfAwaitIdle( int $pid, string $until = '' ): void {

	if( is_readable( '/proc/'. $pid. '/stat' ) === false ) {
		usleep( 1500000 );

		return;
	}

	$last = '';
	$same = 0;

	for( $looks = 0; $looks < 1200 && $same < 8; $looks++ ) {

		clearstatcache( true );

		if( $until !== '' && is_file( $until ) === true )
			return;

		$fields = explode( ' ', (string) preg_replace( '/^.*\) /', '', (string) @file_get_contents( '/proc/'. $pid. '/stat' ) ) );
		$used = ( $fields[11] ?? '' ). '/'. ( $fields[12] ?? '' );
		$same = $used === $last && ( $fields[0] ?? '' ) === 'S' ? $same + 1 : 0;
		$last = $used;
		usleep( 25000 );
	}
}

/**
 *	Start a process of the suite: this file once more, in a mode of its own
 *
 *	@return 	array											[ process, pipes ]
 */
function cfSpawn( string $file, array $args, array $env = [] ): array {

	$ini = [];

	foreach( array_filter( explode( ';', (string) ( $env['CF_INI'] ?? '' ) ) ) as $one )
		array_push( $ini, '-d', $one );

	$process = proc_open( array_merge( [ PHP_BINARY, '-d', 'error_reporting=-1' ], $ini, [ $file ], $args ), [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, null, $env + getenv() );

	return [ $process, $pipes ];
}

/**
 *	What a process wrote, and its end: [ output, errors, status ]
 */
function cfFinish( array $spawned ): array {

	[ $process, $pipes ] = $spawned;
	$out = (string) stream_get_contents( $pipes[1] );
	$err = (string) stream_get_contents( $pipes[2] );
	fclose( $pipes[1] );
	fclose( $pipes[2] );

	return [ $out, $err, proc_close( $process ) ];
}
