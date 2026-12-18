<?php
declare(strict_types=1);
/**
 *	Nino features
 *	release.php		A release: make the served directory what main carries. It runs
 *								the gate (bin/check.sh) and then bin/build.php in this very
 *								process - every archive, the picture of every theme,
 *								catalogue.json and its signature, an archive or a picture the
 *								catalogue no longer names removed. Nothing is copied anywhere,
 *								and nothing is read from the environment: what a run needs is
 *								where the server keeps it, or named as an option.
 *
 *								The server keeps the repositories beside one another, the keys
 *								beside them and the directory the web server delivers beside
 *								those:
 *
 *									repos/nino/						the Nino checkout to test and build against
 *									repos/nino-features/	this repository
 *									keys/catalogue-key.pem	the private key that signs catalogue.json
 *									public/features/			what https://features.getnino.de delivers
 *
 *								public/ has to be there - the script makes features/ below it
 *								and nothing above. With another layout every place is an option.
 *
 *	Usage: php bin/release.php [--quick] [--nino <dir>] [--out <dir>] [--key <file>] [--base-url <url>]
 *
 *	  --quick      skip bin/check.sh (the tests ran already)
 *	  --nino       the Nino checkout to test and build against (default ../nino)
 *	  --out        the directory the web server delivers (default ../../public/features)
 *	  --key        the private PEM key that signs catalogue.json (default ../../keys/catalogue-key.pem)
 *	  --base-url   where --out is served from (default: the one of bin/build.php)
 *
 *	A rehearsal is bin/build.php with another directory:
 *	  php bin/build.php ../nino /tmp/rehearsal --key key.pem
 *
 *	Exit status 0 when the release was built, 1 on any problem, 2 on a usage
 *	error or when the gate could not run.
 */

/**
 *	What the options of a run come to: the arguments bin/build.php is given
 *
 *	@param		array 		$arguments		the arguments of the script, without its name
 *	@param		string		$here					this repository
 *
 *	@return 	array										the arguments of bin/build.php, its name first
 */
function release( array $arguments, string $here ): array {

	$stop = static function( string $why, int $status ): never {

		fwrite( STDERR, $why. "\n" );
		exit( $status );
	};

	$home			= dirname( $here, 2 );
	$options	= [ 'nino' => $here. '/../nino', 'out' => $home. '/public/features', 'key' => $home. '/keys/catalogue-key.pem', 'base-url' => '' ];
	$quick		= false;

	for( $i = 0; $i < count( $arguments ); $i++ ) {

		$argument = (string) $arguments[$i];

		if( $argument === '--quick' ) {
			$quick = true;
			continue;
		}

		[ $name, $value ] = array_pad( explode( '=', substr( $argument, 2 ), 2 ), 2, null );

		if( str_starts_with( $argument, '--' ) === false || array_key_exists( $name, $options ) === false )
			$stop( 'Unknown option '. $argument. "\n". 'Usage: php bin/release.php [--quick] [--nino <dir>] [--out <dir>] [--key <file>] [--base-url <url>]', 2 );

		if( $value === null ) {
			if( isset( $arguments[ $i + 1 ] ) === false )
				$stop( '--'. $name. ' needs a value', 2 );
			$value = (string) $arguments[ ++$i ];
		}

		$options[$name] = $value;
	}

	$nino	= rtrim( $options['nino'], '/' );
	$out	= rtrim( $options['out'], '/' );

	if( is_file( $nino. '/_nino/Nino.php' ) === false )
		$stop( 'No Nino checkout at '. $nino. ' - clone https://github.com/dapeio/nino beside this repository or name one with --nino', 2 );

	// Before anything runs: a release that cannot sign or has nowhere to build to is told so first
	if( is_file( $options['key'] ) === false )
		$stop( 'No signing key at '. $options['key']. ' - put the private PEM key there or name it with --key', 2 );

	if( $out === '' || ( is_dir( $out ) === false && is_dir( dirname( $out ) ) === false ) )
		$stop( 'The directory '. dirname( $out ). ' the release builds into is not there - make it, the web server delivers it, or name the served directory with --out', 2 );

	// 1. the gate: every manifest, every test. bin/check.sh is told the checkout the way it is told one by hand
	if( $quick === false ) {

		if( function_exists( 'passthru' ) === false )
			$stop( 'This php cannot start bin/check.sh (passthru() is switched off) - run it by hand and release with --quick', 2 );

		putenv( 'NINO_ROOT='. $nino );
		passthru( 'sh '. escapeshellarg( $here. '/bin/check.sh' ), $status );

		if( $status !== 0 )
			$stop( 'The gate is red: nothing was built', $status === 2 ? 2 : 1 );
	}

	// 2. every archive, the catalogue, the signature - into the served directory
	if( is_dir( $out ) === false && @mkdir( $out ) === false )
		$stop( 'The directory '. $out. ' cannot be made', 1 );

	echo 'release: building into ', $out, "\n";

	return array_merge( [ $here. '/bin/build.php', $nino, $out, '--key', $options['key'] ], $options['base-url'] === '' ? [] : [ '--base-url', $options['base-url'] ] );
}

if( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}

// bin/build.php reads its arguments from $argv and ends the process with its own status
$argv = release( array_slice( $argv, 1 ), dirname( __DIR__ ) );

require __DIR__. '/build.php';
