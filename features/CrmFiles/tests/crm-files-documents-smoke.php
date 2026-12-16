<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-files-documents-smoke.php		CrmFiles and CrmDocuments on one site, over real requests of the signed-in customer: the offer of a project that is released and waits for its order holds the files back, so the overview says so in the line Download and in the sentence
 *																		of the hold and has no button of the final files; once the offer is ordered the same overview says that the download is free and has the button to the ZIP.
 *
 *	Usage: php features/CrmFiles/tests/crm-files-documents-smoke.php
 *	       NINO_ROOT=../nino php features/CrmFiles/tests/crm-files-documents-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

if( is_file( $source. '/CrmDocuments/tests/portal-helpers.php' ) === false || is_file( $source. '/Pdf/feature.php' ) === false ) {
	fwrite( STDERR, 'No features/CrmDocuments with its tests and no features/Pdf beside this feature: the offer is made with the helpers of CrmDocuments'. "\n" );
	exit( 2 );
}

require $source. '/CrmDocuments/tests/portal-helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-files-documents-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'Pdf', 'CrmFiles', 'CrmDocuments', 'CrmPortal' ] as $name )
	dpCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-files-documents-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

/**	The words that ship - of the feature, of the features beside it and of the kernel - as the text files have them: what a page says is held against them, and no wording is spelled out in this suite.
	shippedWord() is the text of a key with its placeholders filled - a key without a text ends the run -, shippedPiece() the longest run of it between
	its placeholders and the characters a page writes as entities: what a page shows of it whatever is put in	*/
function shippedWord( string $key, array $with = [], string $locale = 'de_DE' ): string {

	static $words = [];

	if( isset( $words[$locale] ) === false ) {

		// The files of the feature itself first, then those of the features beside it and of the kernel: a key the feature has is never read from another
		$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
		$words[$locale] = [];

		foreach( [ dirname( __DIR__ ). '/', dirname( __DIR__, 2 ). '/*/', $root. '/_admin/', $root. '/_admin/Nino/Modules/*/', $root. '/_nino/Nino/Modules/*/' ] as $base )
			foreach( [ 'install/text', 'text', 'Surface/text' ] as $dir )
				foreach( glob( $base. $dir. '/'. $locale. '.php' ) ?: [] as $file )
					$words[$locale] += (array) include $file;
	}

	$said = $words[$locale]['[['. $key. ']]'] ?? $words[$locale][$key] ?? null;

	if( is_string( $said ) === false || trim( $said ) === '' )
		throw new \RuntimeException( 'no text for '. $key. ' in '. $locale );

	return strtr( $said, $with );
}

function shippedPiece( string $key, string $locale = 'de_DE' ): string {

	// A page writes & < > " and ' as entities: a run of the text ends at them as it ends at a placeholder
	$parts = preg_split( '~\{[a-z-]+\}|%[sdn]|[&<>"\']~', shippedWord( $key, [], $locale ) ) ?: [ '' ];
	usort( $parts, static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a ) );

	if( trim( $parts[0] ) === '' )
		throw new \RuntimeException( 'no run of text in '. $key. ' in '. $locale );

	return trim( $parts[0] );
}

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['dpSandboxes'] ?? [] ) as $folder )
		dpRemove( (string) $folder );

	dpRemove( $features );
} );

use Nino\Modules\CrmDocuments\Orders;

echo "The world\n";

[ $project, $where ] = dpWorld( 'cf-docs', [ 'basis', 'members', 'crm', 'files', 'crm-files', 'pdf', 'crm-documents', 'crm-portal' ] );
$web = dpRequest( $where );
dpSignIn( $web, 'admin@example.org' );
ninoWarnings();
dpSetupSeller( $web );

$ada = dpClient( $web );
$made = \Nino\Modules\Crm\Projects::add( $web, (int) $ada['id'], [ 'title' => 'Mix', 'packages' => [ 'crm-files' => [ 'folder' => true ] ] ], [ 'source' => 'crm-files', 'text' => 'Made by the suite' ] );
$mix = is_array( $made ) === true ? $made['project'] : [];
$folder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $mix['id'] );
$mails = [];
dpTransport( $web, $mails );
$ann = dpMember( $web, $mails, 'ann', dpGroup( $ada ) );
dpSignIn( $web, 'admin@example.org' );
\Nino\Modules\CrmPortal\Accounts::link( $web, (int) $ada['id'], $ann['id'] );
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$annMember = [ 'id' => $ann['id'], 'email' => $ann['email'], 'name' => $ann['name'] ];
$source = [ 'ip' => '127.0.0.1', 'agent' => 'Suite/1.0' ];

// A final file with its bytes in the folder of the project, as the owner puts it there
[ $clean, $ext ] = \Nino\Modules\Files\Store::cleanName( 'Master.mp3' );
$id = bin2hex( random_bytes( 6 ) );
\Nino\Filesystem::forceDir( $web, \Nino\Modules\Files\Store::BYTES );
file_put_contents( (string) \Nino\Modules\Files\Store::bytes( $web, $id, $ext ), 'FINAL-ONE' );
\Nino\Modules\Files\Store::addFile( $web, $id, [ 'folder' => $folder, 'name' => $clean, 'ext' => $ext, 'size' => 9, 'mime' => 'audio/mpeg', 'sha256' => hash( 'sha256', 'FINAL-ONE' ),
	'by' => [ 'kind' => 'owner', 'id' => '' ], 'visible' => true, 'final' => true, 'created' => gmdate( \Nino\Modules\Files\Store::TIME, time() - 5 ) ], 0 );
dpPost( $web, 'crm-files/download', [ 'id' => (string) $mix['id'], 'on' => true ] );

$page = static fn(): array => dpPage( $where, $web, 'ann', '/portal/projekte?project='. $mix['id'] );
$factOf = static fn( array $r ): string => preg_match( '~<div class="crm-overview__fact crm-overview__fact--download">(.*?)</div>~s', (string) $r[2], $found ) === 1 ? trim( (string) preg_replace( '~\s+~', ' ', strip_tags( $found[1] ) ) ) : '';
$buttonOf = static fn( array $r ): string => preg_match( '~<(?:a|button) [^>]*class="crm-fp__final .*?</(?:a|button)>~s', (string) $r[2], $found ) === 1 ? $found[0] : '';

check( 'the world has a customer with an account, a project with a folder and a final file, and the download open', $ann['signed'] === true && $folder !== '' && (string) ( $mix['id'] ?? '' ) !== '' );
check( 'the world is made without a warning', $GLOBALS['dpInitWarnings'] === [] && ninoWarnings() === [] );

$free = $page();

check( 'with no offer the download is free and the button leads to the ZIP', str_starts_with( $factOf( $free ), shippedWord( '/feature/crm-files/fact/download' ). ' '. shippedWord( '/feature/crm-files/fact/download-free' ) ) && str_contains( $buttonOf( $free ), 'final.zip?project='. $mix['id'] ) );

echo "An offer waits for its order\n";

$offer = dpFinal( $web, 'offer', (int) $ada['id'], [ 'project' => (string) $mix['id'] ] );
dpPost( $web, 'crm-documents/release', [ 'id' => $offer['id'] ] );
$held = $page();

check( 'the released offer holds the files: the line Download says that they wait for the answer, and there is no button of the final files, grey or not', $factOf( $held ) === shippedWord( '/feature/crm-files/fact/download' ). ' '. shippedWord( '/feature/crm-files/fact/download-waiting' ) && $buttonOf( $held ) === '' && str_contains( (string) $held[2], 'final.zip' ) === false && str_contains( (string) $held[2], 'crm-fp__final' ) === false );
check( 'the sentence of the hold is on the same page, with the way to the offer', str_contains( (string) $held[2], shippedPiece( '/feature/crm-documents/hold/waiting' ) ) && str_contains( (string) $held[2], '?document='. $offer['id'] ) );

echo "The offer is ordered\n";

$hash = \Nino\Modules\Crm\Records::hash( Orders::shown( $web, (array) \Nino\Modules\CrmDocuments\Documents::get( $web, (int) $offer['id'] ), [ 'sentence' => 'Ordered' ] ) );
$ordered = Orders::order( $web, $ada, $annMember, (int) $offer['id'], 'Ordered', [], [], $source, $hash );
$free = $page();

check( 'the order was made', is_array( $ordered ) === true );
check( 'once it is ordered the line says that the download is free and the button to the ZIP is there, with no sentence of a hold', str_starts_with( $factOf( $free ), shippedWord( '/feature/crm-files/fact/download' ). ' '. shippedWord( '/feature/crm-files/fact/download-free' ) ) && str_contains( $factOf( $free ), shippedPiece( '/feature/crm-files/fact/download-waiting' ) ) === false && str_contains( $factOf( $free ), shippedPiece( '/feature/crm-files/fact/download-waiting-guest' ) ) === false && str_contains( $buttonOf( $free ), 'final.zip?project='. $mix['id'] ) && str_contains( (string) $free[2], shippedPiece( '/feature/crm-documents/hold/waiting' ) ) === false );

check( 'the requests of the suite made no warning', ninoWarnings() === [] );

echo "\n";
ninoDone( $web );
