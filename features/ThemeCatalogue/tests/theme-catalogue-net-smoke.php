<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-catalogue-net-smoke.php		Contract test for the part of the feature ThemeCatalogue that works with the catalogue on the net: the offers, the install and the update of a theme with
 *																	the feature it needs, and taking an installed theme away - through the real actions of the panel, over a catalogue of this run's own that is signed with
 *																	a key of this run's own and served by the stub of the client, so that nothing leaves the machine. The features of the project are a copy of the folders
 *																	this suite needs, so that a feature that is installed lands in the copy and never in the features of the checkout.
 *
 *																	A. the feature: the four actions of the catalogue on the net beside the eight of the list, and the right of the Features panel beside the right of the panel
 *																	B. the offers (the pictures are asked for one by one): a theme that asks for a feature of the catalogue, one that asks for one that is not listed, one for another Nino - each with its state, what it
 *																	   comes with and what blocks it, whether it has a picture, the name in the language of the session; looking changes nothing on the disk
 *																	C. the install: the theme is placed below private/packages/themes, the feature it needs is placed and switched on, the list has the theme with the origin
 *																	   installed, the offer is current; the working theme and the website are not touched
 *																	D. the update: a newer version replaces the older one whole, the feature that is there is left as it is and not switched on once more
 *																	E. the catalogue that cannot be had: unreachable, not signed with the key of the project, switched off, a document of another format - each a refusal with its
 *																	   code and its sentence and no list; an install then places nothing; every code the panel sends has its words in both languages
 *																	F. the rights: the right of the panel alone and the right of the Features panel alone are refused with 403 for the offers, the install and the remove, and
 *																	   nothing is placed or taken away; the list says whether the account may place
 *																	G. taking away: an installed theme is taken away with its folder; the working theme is refused with 409 and the words of a working theme and stays; a theme that is
 *																	   not installed is refused with the code of an activation that finds none; a key that is no key is refused
 *																	H. a package that the Features panel takes away between the list and the click: the list loses it and an activation answers with the code source
 *																	H2. a feature that is placed and cannot be switched on: the sentence of the kernel, the theme and the feature placed, the feature off
 *																	H3. another process holds the lock of the features: an install and a removal are refused with 409 and place and take nothing
 *																	I. what the question lists is what the install places - the feature a feature asks for too - and what is installed is the offer that was shown: the version and the features; no install of an offer that is current or incompatible, no downgrade
 *
 *	Usage: php features/ThemeCatalogue/tests/theme-catalogue-net-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeCatalogue/tests/theme-catalogue-net-smoke.php
 */

// The helper process of the lock: it holds the lock of the features until the file named last is there, which the suite makes when it has seen what it wanted to see
if( ( $argv[1] ?? '' ) === '--hold' ) {

	[ , , $lock, $held, $release ] = $argv;
	$handle = fopen( $lock, 'c' );
	flock( $handle, LOCK_EX );
	touch( $held );

	// Never longer than a suite takes, so that a suite that stopped cannot leave the helper behind
	for( $wait = 0; $wait < 300000 && is_file( $release ) === false; $wait++ )
		usleep( 100 );

	exit( 0 );
}

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

// Before the kernel loads: the features of this project are a copy of the folders this suite needs, and an install lands in it
define( 'NINO_FEATURES_DIR', sys_get_temp_dir(). '/theme-catalogue-net-features-'. bin2hex( random_bytes( 6 ) ) );
mkdir( NINO_FEATURES_DIR, 0755, true );

/** A folder with everything below it, copied */
function netCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( array_diff( (array) scandir( $from ), [ '.', '..' ] ) as $entry )
		if( is_dir( $from. '/'. $entry ) === true )
			netCopy( $from. '/'. $entry, $to. '/'. $entry );
		else
			copy( $from. '/'. $entry, $to. '/'. $entry );
}

foreach( [ 'Basis', 'Design', 'Theme', 'ThemeCatalogue' ] as $folder )
	netCopy( dirname( __DIR__, 2 ). '/'. $folder, NINO_FEATURES_DIR. '/'. $folder );

require $root. '/tests/harness.php';

register_shutdown_function( static fn() => \Nino\Filesystem::removeDir( NINO_FEATURES_DIR ) );

use Nino\Modules\Theme;
use Nino\Modules\ThemeCatalogue;

$words = static fn( string $de, string $en ): array => [ 'de_DE' => $de, 'en_US' => $en ];
$json = static fn( array $data ): string => json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";

// The smallest WebP the kernel takes as the picture of a theme
$webp = (string) base64_decode( 'UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==' );

$keypair = openssl_pkey_new( [ 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1' ] );
openssl_pkey_export( $keypair, $privateKey );
$publicKey = openssl_pkey_get_details( $keypair )['key'];

$otherKeypair = openssl_pkey_new( [ 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1' ] );
openssl_pkey_export( $otherKeypair, $otherPrivateKey );

/** Sign the way the build of the catalogue does: ECDSA over SHA-256, DER, base64 */
function netSign( string $data, string $privateKey ): string {
	openssl_sign( $data, $signature, $privateKey, OPENSSL_ALGO_SHA256 );
	return base64_encode( $signature );
}

/** One ustar header: enough tar to build an archive of a feature */
function netHeader( string $name, int $size, string $type ): string {

	$head = str_pad( $name, 100, "\0" ). "0000644\0". "0000000\0". "0000000\0". str_pad( decoct( $size ), 11, '0', STR_PAD_LEFT ). "\0". str_pad( decoct( 1700000000 ), 11, '0', STR_PAD_LEFT ). "\0". '        '. $type. str_pad( '', 100, "\0" ). "ustar\0". '00';
	$head = str_pad( $head, 512, "\0" );
	$sum = 0;

	foreach( str_split( $head ) as $char )
		$sum += ord( $char );

	return substr( $head, 0, 148 ). str_pad( decoct( $sum ), 6, '0', STR_PAD_LEFT ). "\0 ". substr( $head, 156 );
}

/** A .tar.gz of name => bytes, a name that ends in a slash being a folder */
function netTarGz( array $entries ): string {

	$tar = '';

	foreach( $entries as $name => $bytes ) {

		if( str_ends_with( (string) $name, '/' ) === true ) {
			$tar .= netHeader( (string) $name, 0, '5' );
			continue;
		}

		$tar .= netHeader( (string) $name, strlen( (string) $bytes ), '0' ). str_pad( (string) $bytes, (int) ( ceil( strlen( (string) $bytes ) / 512 ) * 512 ), "\0" );
	}

	return (string) gzencode( $tar. str_repeat( "\0", 1024 ), 6 );
}

/** The files of a theme of the smallest form, with a picture, and a file that tells the versions apart */
function netTheme( string $key, string $version ): array {

	global $json, $words, $webp;

	$files = [
		'theme.json'		=> \Nino\Modules\Theme\Store::form( 'theme.json', $json( [ 'key' => $key, 'version' => $version, 'name' => $words( 'Katalog '. $key, 'Catalogue '. $key ), 'description' => $words( 'Ein Theme des Katalogs.', 'A theme of the catalogue.' ), 'license' => 'MIT' ] ) ),
		'preview.webp'	=> $webp,
	];

	if( $version !== '1.0.0' )
		$files['LICENSE.txt'] = 'Version '. $version. "\n";

	ksort( $files, SORT_STRING );

	return $files;
}

/** The archive of a theme: the files below the folder of its key */
function netArchive( string $key, array $files ): string {

	$entries = [ $key. '/' => null ];

	foreach( $files as $path => $bytes )
		$entries[$key. '/'. $path] = (string) $bytes;

	return netTarGz( $entries );
}

/** The entry of a theme as the catalogue lists it, for archive bytes that are put in the remote with the picture */
function netOffer( array &$remote, string $key, string $version, string $bytes, array $more = [] ): array {

	global $webp;

	$entry = $more + [
		'kind'				=> 'theme',
		'key'					=> $key,
		'version'			=> $version,
		'name'				=> [ 'en_US' => 'Catalogue '. $key, 'de_DE' => 'Katalog '. $key ],
		'description'	=> [ 'en_US' => 'A theme of the catalogue.', 'de_DE' => 'Ein Theme des Katalogs.' ],
		'requires'		=> [ 'nino' => '^2.0', 'features' => [] ],
		'blocks'			=> [],
		'preview'			=> [ 'url' => 'https://catalogue.test/previews/'. $key. '-'. $version. '.webp', 'sha256' => hash( 'sha256', $webp ), 'size' => strlen( $webp ) ],
		'archive'			=> 'https://catalogue.test/theme/'. $key. '-'. $version. '.tar.gz',
		'sha256'			=> hash( 'sha256', $bytes ),
		'size'				=> strlen( $bytes ),
		'released'		=> '2026-11-17',
	];

	$remote[$entry['archive']] = $bytes;
	$remote[$entry['preview']['url']] = $webp;

	return $entry;
}

/** The entry of a feature of the catalogue: a feature of the smallest form, a manifest and its class, and what else it holds - the folder of the feature is the key with a capital */
function netFeature( array &$remote, string $version, string $key = 'looks', array $extra = [], string $manifest = '' ): array {

	$folder = ucfirst( $key );
	$entries = [
		$folder. '/'								=> null,
		$folder. '/feature.php'			=> '<?php return [ \'key\' => \''. $key. '\', \'name\' => \''. $folder. '\', \'version\' => \''. $version. '\''. $manifest. ' ];',
		$folder. '/'. $folder. '.php'	=> '<?php namespace Nino\\Modules { class '. $folder. ' { public const string VERSION = \''. $version. '\'; } }',
	];

	foreach( $extra as $path => $bytes )
		$entries[$folder. '/'. $path] = $bytes;

	$bytes = netTarGz( $entries );
	$remote['https://catalogue.test/features/'. $key. '-'. $version. '.tar.gz'] = $bytes;

	return [ 'key' => $key, 'name' => $folder, 'description' => [ 'en_US' => $folder, 'de_DE' => $folder ], 'version' => $version, 'nino' => '^2.0', 'php' => [ 'ext' => [] ], 'requires' => [], 'directory' => $folder,
		'archive' => 'https://catalogue.test/features/'. $key. '-'. $version. '.tar.gz', 'sha256' => hash( 'sha256', $bytes ), 'size' => strlen( $bytes ), 'released' => '2026-11-17' ];
}

/** Publish a catalogue - signed with the key of the run unless told otherwise - under the url of the project, and forget what an earlier request had read */
function netPublish( array &$appData, array &$remote, array $features, array $packages, ?string $signWith = null ): void {

	global $privateKey;

	$document = ninoCatalogue( $features, [], $packages, '2026-11-17T12:00:00Z' );

	$remote[\Nino\Catalogue::DEFAULT_URL] = $document;
	$remote[\Nino\Catalogue::DEFAULT_URL. '.sig'] = netSign( $document, $signWith ?? $privateKey );
	unset( $appData['./nino/catalogue'] );
}

/** The files below a folder, relative path => md5; the hidden entries of the project (locks, logs, the register, what the kernel keeps of the catalogue) are left out */
function netTree( string $base ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && preg_match( '~/\\.|^/private/config\\.php$|^/private/data/catalogue\\.php$~', substr( $file->getPathname(), strlen( $base ) ) ) !== 1 )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

/** The next request: the register is read anew and the modules start; what the last request read of the catalogue is forgotten */
function netRestart( array &$appData ): void {

	$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/catalogue'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of the panel, as the workbench sends it - a request of its own: what the client read of the catalogue is not kept */
function netCall( array &$appData, string $action, array $data = [], string $panel = 'theme-catalogue' ): array {

	unset( $appData['./nino/catalogue'] );

	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $panel. '/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** How many lines of the activity log of the workbench hold a text */
function netLogged( array &$appData, string $text ): int {
	return count( array_filter( array_map( static fn( mixed $line ): string => is_array( $line ) === true ? implode( ' ', array_map( 'strval', $line ) ) : (string) $line, \Nino\Modules\Logs\Admin::recentLines( $appData, 1000 ) ), static fn( string $line ): bool => str_contains( $line, $text ) === true ) );
}

/** The features of the project by key => whether it is switched on */
function netFeatures( array &$appData ): array {

	$found = [];

	foreach( \Nino\Features::all( $appData ) as $feature )
		$found[$feature['key']] = $feature['active'];

	return $found;
}

$remote = [];
$requests = [];

/** A project with the features switched on, the catalogue of this run, and a signed-in account that holds the right of the panel and the right of the Features panel */
$project = static function() use ( &$remote, &$requests, $publicKey ): array {

	$appData = ninoSandbox( 'theme-catalogue-net' );
	$dir = ninoSandboxDir( $appData );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

	foreach( [ 'basis', 'design', 'theme', 'theme-catalogue' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	$appData['/nino/catalogue/key'] = $publicKey;
	$appData['./nino/fetch/stub'] = static function( string $url, array $options ) use ( &$remote, &$requests ): array {

		$requests[] = $url;

		if( isset( $remote[$url] ) === false )
			return [ 'ok' => false, 'status' => 404, 'error' => 'http 404' ];

		if( strlen( $remote[$url] ) > $options['maxBytes'] )
			return [ 'ok' => false, 'status' => 200, 'error' => 'the answer exceeds '. $options['maxBytes']. ' bytes' ];

		return [ 'ok' => true, 'status' => 200, 'body' => $remote[$url] ];
	};

	netRestart( $appData );
	ninoUser( $appData, 'maker@example.com', [ ThemeCatalogue::PERM, \Nino\Modules\Features\Admin::MANAGE_PERM ] );

	return $appData;
};

echo "\nA. The feature\n";

$appData = $project();
$sandbox = ninoSandboxDir( $appData );
check( 'the panel has the four actions of the catalogue on the net beside the eight of the list, the upload, the download and the delete', array_keys( \Nino\Modules\ThemeCatalogue\Admin::actions() ) === [ 'theme-catalogue/list', 'theme-catalogue/picture', 'theme-catalogue/activate',
	'theme-catalogue/upload-check', 'theme-catalogue/upload-drop', 'theme-catalogue/upload', 'theme-catalogue/download', 'theme-catalogue/delete', 'theme-catalogue/offers', 'theme-catalogue/install', 'theme-catalogue/remove', 'theme-catalogue/offer-picture' ] );
check( 'the right to place packages is the one of the Features panel', \Nino\Modules\Features\Admin::MANAGE_PERM === '/_admin/features/manage' );
check( 'the project is a theme website with the delivered theme as its working theme, and the project has no feature "looks" yet', Theme::isTheme( $appData ) === true && ( Theme::current( $appData )['theme']['key'] ?? '' ) === 'nino' && isset( netFeatures( $appData )['looks'] ) === false && ninoWarnings() === [] );

echo "\nB. The offers\n";

$looks = netFeature( $remote, '1.0.0' );
$craft100 = netArchive( 'craft', netTheme( 'craft', '1.0.0' ) );
$craft = netOffer( $remote, 'craft', '1.0.0', $craft100, [ 'requires' => [ 'nino' => '^2.0', 'features' => [ 'looks' ], 'fonts' => [ 'lora' ] ] ] );
$orphan = netOffer( $remote, 'orphan', '1.0.0', 'x', [ 'requires' => [ 'nino' => '^2.0', 'features' => [ 'unlisted' ] ] ] );
$ancient = netOffer( $remote, 'ancient', '1.0.0', 'x', [ 'requires' => [ 'nino' => '^0.9' ] ] );
// The picture of this one is not the one the kernel has kept for the others, and the address of it answers nothing
$odd = 'RIFF'. pack( 'V', 12 ). 'WEBPVP8 ';
$plain = netOffer( $remote, 'plain', '1.0.0', netArchive( 'plain', netTheme( 'plain', '1.0.0' ) ), [ 'preview' => [ 'url' => 'https://catalogue.test/previews/plain.webp', 'sha256' => hash( 'sha256', $odd ), 'size' => strlen( $odd ) ] ] );
unset( $remote['https://catalogue.test/previews/plain.webp'] );
netPublish( $appData, $remote, [ $looks ], [ $craft, $orphan, $ancient, $plain ] );

$before = netTree( $sandbox );
$beforeFeatures = netTree( NINO_FEATURES_DIR );
[ $status, $offers ] = netCall( $appData, 'offers' );
$by = static fn( string $key ): array => array_values( array_filter( (array) ( $offers['offers'] ?? [] ), static fn( array $offer ): bool => $offer['key'] === $key ) )[0] ?? [];

check( 'the offers are the themes of the catalogue, by key: the features of the catalogue are no offer of a theme', $status === 200 && array_column( (array) ( $offers['offers'] ?? [] ), 'key' ) === [ 'ancient', 'craft', 'orphan', 'plain' ] );
check( 'a theme that asks for a feature of the catalogue is available, with the feature it comes with and the font it does not come with, the version, and its name and description in the language of the session',
	( $by( 'craft' )['state'] ?? '' ) === 'available' && ( $by( 'craft' )['features'] ?? [] ) === [ 'looks' ] && ( $by( 'craft' )['fonts'] ?? [] ) === [ 'lora' ] && ( $by( 'craft' )['blocked'] ?? null ) === [] && ( $by( 'craft' )['version'] ?? '' ) === '1.0.0'
	&& ( $by( 'craft' )['local'] ?? null ) === '' && ( $by( 'craft' )['name'] ?? '' ) === 'Katalog craft' && ( $by( 'craft' )['description'] ?? '' ) === 'Ein Theme des Katalogs.' && ( $by( 'craft' )['fits'] ?? null ) === true );
check( 'a theme that asks for a feature that nobody offers is incompatible with the feature that cannot be had; one for another Nino is incompatible and says which Nino, and fits is false',
	( $by( 'orphan' )['state'] ?? '' ) === 'incompatible' && ( $by( 'orphan' )['blocked'] ?? [] ) === [ 'unlisted' ] && ( $by( 'ancient' )['state'] ?? '' ) === 'incompatible' && ( $by( 'ancient' )['nino'] ?? '' ) === '^0.9' && ( $by( 'ancient' )['fits'] ?? null ) === false );
check( 'the offers carry no bytes of a picture: each says only whether it has one, and no data address is in the answer', array_filter( array_column( (array) ( $offers['offers'] ?? [] ), 'picture' ), 'is_bool' ) === array_column( (array) ( $offers['offers'] ?? [] ), 'picture' )
	&& ( $by( 'craft' )['picture'] ?? null ) === true && str_contains( (string) json_encode( $offers ), 'data:image' ) === false );
[ $status, $one ] = netCall( $appData, 'offer-picture', [ 'key' => 'craft' ] );
check( 'the picture of an offer is asked for by its key and is a data address of the preview the catalogue promised', $status === 200 && $one === [ 'picture' => 'data:image/webp;base64,'. base64_encode( $webp ) ] );
check( 'one whose picture cannot be had is none and the offer is listed all the same; so is a key the catalogue does not list and a key that is none',
	netCall( $appData, 'offer-picture', [ 'key' => 'plain' ] ) === [ 200, [ 'picture' => null ] ] && ( $by( 'plain' )['state'] ?? '' ) === 'available' && netCall( $appData, 'offer-picture', [ 'key' => 'nobody' ] ) === [ 200, [ 'picture' => null ] ]
	&& netCall( $appData, 'offer-picture', [ 'key' => '../craft' ] ) === [ 200, [ 'picture' => null ] ] && netCall( $appData, 'offer-picture' ) === [ 200, [ 'picture' => null ] ] );
check( 'looking changed nothing in the project and the features, and raised no warning', netTree( $sandbox ) === $before && netTree( NINO_FEATURES_DIR ) === $beforeFeatures && ninoWarnings() === [] );

echo "\nC. The install\n";

$workingBefore = Theme::current( $appData )['theme'] ?? [];
[ $status, $done ] = netCall( $appData, 'install', [ 'key' => 'craft' ] );
check( 'the install answers the theme, its version, that it was no update, and the feature that was switched on with it', $status === 200 && ( $done['key'] ?? '' ) === 'craft' && ( $done['version'] ?? '' ) === '1.0.0' && ( $done['name'] ?? '' ) === 'Katalog craft'
	&& ( $done['updated'] ?? null ) === false && ( $done['switchedOn'] ?? [] ) === [ [ 'key' => 'looks', 'name' => 'Looks' ] ] );
check( 'the theme is placed below private/packages/themes/craft, with its picture', is_file( $sandbox. '/private/packages/themes/craft/theme.json' ) === true && is_file( $sandbox. '/private/packages/themes/craft/preview.webp' ) === true && \Nino\Packages::installed( $appData, 'theme' ) === [ 'craft' => '1.0.0' ] );
check( 'the feature it asks for is placed in the features of the project and is switched on, and the kernel says so', is_file( NINO_FEATURES_DIR. '/Looks/feature.php' ) === true && ( netFeatures( $appData )['looks'] ?? false ) === true );
check( 'the website is as it was: the working theme is the delivered theme, with the same files', ( Theme::current( $appData )['theme'] ?? [] ) === $workingBefore && count( Theme::states( $appData ) ) === 0 && ninoWarnings() === [] );
check( 'the install wrote one line into the activity log, and the offers and the list that were asked for before it wrote none', netLogged( $appData, 'Install theme' ) === 1 && netLogged( $appData, 'Install theme "craft"' ) === 1 && netLogged( $appData, 'Activate theme' ) === 0 );

[ , $list ] = netCall( $appData, 'list' );
$mine = array_values( array_filter( $list['stock'], static fn( array $theme ): bool => $theme['key'] === 'craft' ) );
check( 'the list has the theme with the origin installed, its name, version and licence, and says that it has a picture', count( $mine ) === 1 && $mine[0]['kind'] === 'installed' && $mine[0]['name'] === 'Katalog craft' && $mine[0]['version'] === '1.0.0'
	&& $mine[0]['license'] === 'MIT' && $mine[0]['picture'] === true && $mine[0]['working'] === false && ( $list['catalogue'] ?? null ) === true );
[ , $second ] = netCall( $appData, 'offers' );
$current = array_values( array_filter( $second['offers'], static fn( array $offer ): bool => $offer['key'] === 'craft' ) )[0] ?? [];
check( 'the offer of it is current with the version that is installed and nothing it still has to bring but the font', ( $current['state'] ?? '' ) === 'current' && ( $current['local'] ?? '' ) === '1.0.0' && ( $current['features'] ?? null ) === [] && ( $current['fonts'] ?? [] ) === [ 'lora' ] );
check( 'a theme of the catalogue is activated from its card like any other: the working theme is the installed one', netCall( $appData, 'activate', [ 'kind' => 'installed', 'key' => 'craft', 'stamp' => $list['stamp'] ] )[0] === 200 && ( Theme::current( $appData )['theme']['key'] ?? '' ) === 'craft' );
check( '...and the activation wrote its line into the activity log', netLogged( $appData, 'Activate theme "craft" (installed)' ) === 1 );

echo "\nD. The update\n";

$craft110 = netArchive( 'craft', netTheme( 'craft', '1.1.0' ) );
$offer110 = netOffer( $remote, 'craft', '1.1.0', $craft110, [ 'requires' => [ 'nino' => '^2.0', 'features' => [ 'looks' ] ] ] );
netPublish( $appData, $remote, [ $looks ], [ $craft, $offer110, $orphan, $ancient, $plain ] );
[ , $offers ] = netCall( $appData, 'offers' );
$next = array_values( array_filter( $offers['offers'], static fn( array $offer ): bool => $offer['key'] === 'craft' ) )[0] ?? [];
check( 'a newer version in the catalogue is an update: the offer is the newest, upgrade, with the installed version', ( $next['state'] ?? '' ) === 'upgrade' && ( $next['version'] ?? '' ) === '1.1.0' && ( $next['local'] ?? '' ) === '1.0.0' && ( $next['features'] ?? null ) === [] );

$loaded = netTree( NINO_FEATURES_DIR. '/Looks' );
[ $status, $done ] = netCall( $appData, 'install', [ 'key' => 'craft' ] );
check( 'the update answers the new version and that it was an update, and switches nothing on: the feature was there', $status === 200 && ( $done['version'] ?? '' ) === '1.1.0' && ( $done['updated'] ?? null ) === true && ( $done['switchedOn'] ?? null ) === [] );
check( 'the folder of the package is the new version whole, and the feature is as it was', \Nino\Packages::installed( $appData, 'theme' ) === [ 'craft' => '1.1.0' ] && is_file( $sandbox. '/private/packages/themes/craft/LICENSE.txt' ) === true
	&& netTree( NINO_FEATURES_DIR. '/Looks' ) === $loaded && ( netFeatures( $appData )['looks'] ?? false ) === true );
check( 'the working theme is a copy: it is the version it was activated in, until the theme is activated anew', ( Theme::current( $appData )['theme']['version'] ?? '' ) === '1.0.0' );

echo "\nE. The catalogue that cannot be had\n";

// Nothing at the address: the stub answers 404
$gone = $remote;
$remote = [];
unset( $appData['./nino/catalogue'] );
$beforeNet = netTree( $sandbox );
[ $status, $body ] = netCall( $appData, 'offers' );
check( 'a catalogue that cannot be fetched is refused with 400 and the code theme-catalogue_catalogue, with the sentence of the kernel as its parameter, and no list', $status === 400 && ( $body['code'] ?? '' ) === 'theme-catalogue_catalogue' && isset( $body['offers'] ) === false
	&& ( $body['params'] ?? [] ) === [ 'the catalogue could not be fetched: http 404' ] );
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'plain' ] );
check( 'an install from it is refused with the code of the Features panel and the kernel\'s sentence, and places nothing', $status === 400 && ( $body['code'] ?? '' ) === 'features_package_failed' && ( $body['params'] ?? [] ) === [ 'the catalogue could not be fetched: http 404' ]
	&& netTree( $sandbox ) === $beforeNet && \Nino\Packages::installed( $appData, 'theme' ) === [ 'craft' => '1.1.0' ] );

// Signed with a key that is not the one of the project
$remote = $gone;
netPublish( $appData, $remote, [ $looks ], [ $craft, $offer110, $plain ], $otherPrivateKey );
[ $status, $body ] = netCall( $appData, 'offers' );
check( 'a catalogue that is not signed with the key of the project is refused with the same code and the sentence of the kernel: the signature does not verify', $status === 400 && ( $body['code'] ?? '' ) === 'theme-catalogue_catalogue'
	&& ( $body['params'] ?? [] ) === [ 'the catalogue signature does not verify' ] && isset( $body['offers'] ) === false );
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'plain' ] );
check( 'and an install from it places nothing', $status === 400 && ( $body['code'] ?? '' ) === 'features_package_failed' && netTree( $sandbox ) === $beforeNet && \Nino\Packages::installed( $appData, 'theme' ) === [ 'craft' => '1.1.0' ] );

// A document that is not a catalogue of this format
$remote[\Nino\Catalogue::DEFAULT_URL] = '{"format":1,"features":[]}';
$remote[\Nino\Catalogue::DEFAULT_URL. '.sig'] = netSign( $remote[\Nino\Catalogue::DEFAULT_URL], $privateKey );
[ $status, $body ] = netCall( $appData, 'offers' );
check( 'a document of another format is refused with the sentence that says which format this kernel reads', $status === 400 && ( $body['code'] ?? '' ) === 'theme-catalogue_catalogue' && ( $body['params'] ?? [] ) === [ 'the catalogue has format 1, this kernel reads format 2' ] );

// Switched off
$appData['/nino/catalogue/url'] = '';
$asked = count( $requests );
[ $status, $body ] = netCall( $appData, 'offers' );
check( 'a catalogue that is switched off is refused with its own code, and no request left the machine for it', $status === 400 && ( $body['code'] ?? '' ) === 'theme-catalogue_catalogue_off' && count( $requests ) === $asked );
unset( $appData['/nino/catalogue/url'] );
netPublish( $appData, $remote, [ $looks ], [ $craft, $offer110, $plain ] );

// Every code the panel sends for the catalogue has words in both languages: the ones of the Features panel and the two of the panel
$wordsOf = static function( string $locale ) use ( $root ): array {
	$all = [];

	foreach( [ $root. '/_admin/text/'. $locale. '.php', $root. '/_admin/Nino/Modules/Features/text/'. $locale. '.php', dirname( __DIR__ ). '/text/'. $locale. '.php', NINO_FEATURES_DIR. '/Theme/text/'. $locale. '.php' ] as $file )
		$all += (array) require $file;

	return $all;
};
$sent = [ 'theme-catalogue_catalogue', 'theme-catalogue_catalogue_off', 'features_package_failed', 'features_install_inactive', 'features_package_remove_failed', 'features_package_invalid', 'features_busy', 'features_lock_failed', 'not_allowed', 'theme-catalogue_offer', 'theme-catalogue_changed', 'theme_working', 'theme_source' ];
$missing = [];

foreach( [ 'en_US', 'de_DE' ] as $locale )
	foreach( $sent as $code )
		if( trim( (string) ( $wordsOf( $locale )['[[/_admin/error/'. $code. ']]'] ?? '' ) ) === '' )
			$missing[] = $code. ' ('. $locale. ')';

check( 'every code the catalogue on the net sends is worded in English and in German'. ( $missing === [] ? '' : ' - missing: '. implode( ', ', $missing ) ), $missing === [] );

echo "\nF. The rights\n";

$treeRights = netTree( $sandbox );
$featuresRights = netTree( NINO_FEATURES_DIR );

foreach( [ 'the right of the panel alone' => [ ThemeCatalogue::PERM ], 'the right of the Features panel alone' => [ \Nino\Modules\Features\Admin::MANAGE_PERM ], 'no right' => [] ] as $label => $perms ) {

	ninoUser( $appData, 'other-'. md5( $label ). '@example.com', $perms );
	$denied = [];

	foreach( [ 'offers' => [], 'install' => [ 'key' => 'plain' ], 'remove' => [ 'key' => 'craft' ], 'offer-picture' => [ 'key' => 'craft' ] ] as $action => $data ) {
		[ $status, $body ] = netCall( $appData, $action, $data );
		$denied[$action] = $status === 403 && ( $body['code'] ?? '' ) === 'not_allowed';
	}

	check( 'with '. $label. ' the offers, their pictures, the install and the remove are refused with 403, and nothing is placed or taken away', count( $denied ) === 4 && array_filter( $denied ) === $denied && netTree( $sandbox ) === $treeRights && netTree( NINO_FEATURES_DIR ) === $featuresRights
		&& \Nino\Packages::installed( $appData, 'theme' ) === [ 'craft' => '1.1.0' ] );
}

ninoUser( $appData, 'panel-only@example.com', [ ThemeCatalogue::PERM ] );
check( 'the list says that the account may not place packages with the right of the panel alone, and has the themes all the same', ( netCall( $appData, 'list' )[1]['catalogue'] ?? null ) === false && count( netCall( $appData, 'list' )[1]['stock'] ?? [] ) === 2 );
ninoUser( $appData, 'both@example.com', [ ThemeCatalogue::PERM, \Nino\Modules\Features\Admin::MANAGE_PERM ] );
check( 'and that it may with both', ( netCall( $appData, 'list' )[1]['catalogue'] ?? null ) === true );

echo "\nG. Taking an installed theme away\n";

// The working theme is the copy of version 1.0.0: the installed version 1.1.0 is not it, and is activated to be it
check( 'the installed theme of the version that was updated to is not the working theme, which is the copy of the version before', array_filter( array_column( netCall( $appData, 'list' )[1]['stock'], 'working' ) ) === [] );
netCall( $appData, 'activate', [ 'kind' => 'installed', 'key' => 'craft', 'stamp' => netCall( $appData, 'list' )[1]['stamp'] ] );
$craftWorking = netCall( $appData, 'list' )[1];
check( 'the installed theme that is activated is the working theme: the list says so', array_values( array_map( static fn( array $theme ): string => $theme['kind']. ':'. $theme['key'], array_filter( $craftWorking['stock'], static fn( array $theme ): bool => $theme['working'] === true ) ) ) === [ 'installed:craft' ] );
$treeWorking = netTree( $sandbox );
[ $status, $body ] = netCall( $appData, 'remove', [ 'key' => 'craft' ] );
check( 'the working theme is not taken away: 409, the code theme_working and its key, the folder is there', $status === 409 && ( $body['code'] ?? '' ) === 'theme_working' && ( $body['params'] ?? [] ) === [ 'craft' ] && is_file( $sandbox. '/private/packages/themes/craft/theme.json' ) === true
	&& netTree( $sandbox ) === $treeWorking );
check( '...and the refusal wrote no line into the activity log', netLogged( $appData, 'Remove theme' ) === 0 );

[ $status, ] = netCall( $appData, 'activate', [ 'kind' => 'shipped', 'key' => 'nino', 'stamp' => $craftWorking['stamp'] ] );
[ $status, $body ] = netCall( $appData, 'remove', [ 'key' => 'craft' ] );
check( 'a theme that is not the working theme any more is taken away: its folder is gone and nothing else is, the features it came with stay switched on', $status === 200 && ( $body['key'] ?? '' ) === 'craft' && is_dir( $sandbox. '/private/packages/themes/craft' ) === false
	&& \Nino\Packages::installed( $appData, 'theme' ) === [] && ( netFeatures( $appData )['looks'] ?? false ) === true );
check( '...and says so in one line of the activity log', netLogged( $appData, 'Remove theme "craft"' ) === 1 );
check( 'the list does not have it, and the offer of it is available once more', in_array( 'installed:craft', array_map( static fn( array $theme ): string => $theme['kind']. ':'. $theme['key'], netCall( $appData, 'list' )[1]['stock'] ), true ) === false
	&& ( array_values( array_filter( netCall( $appData, 'offers' )[1]['offers'], static fn( array $offer ): bool => $offer['key'] === 'craft' ) )[0]['state'] ?? '' ) === 'available' );
[ $status, $body ] = netCall( $appData, 'remove', [ 'key' => 'craft' ] );
check( 'a theme that is not installed is refused with 409 and the code theme_source, as an activation that finds none is', $status === 409 && ( $body['code'] ?? '' ) === 'theme_source' && ( $body['params'] ?? [] ) === [ 'craft' ] );
foreach( [ [ 'key' => '../craft' ], [ 'key' => '' ], [ 'key' => 7 ], [] ] as $data ) {
	[ $status, $body ] = netCall( $appData, 'remove', $data );
	check( 'a key that is no key is refused with 400 and the code of the Features panel: '. json_encode( $data ), $status === 400 && ( $body['code'] ?? '' ) === 'features_package_invalid' );
}
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => '../craft' ] );
check( 'so is an install of it', $status === 400 && ( $body['code'] ?? '' ) === 'features_package_invalid' );

check( 'an install of a theme that the catalogue does not list says so with the sentence of the kernel and places nothing', ( function() use ( &$appData, $sandbox ): bool {
	[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'nobody' ] );
		return $status === 400 && ( $body['code'] ?? '' ) === 'features_package_failed' && ( $body['params'] ?? [] ) === [ 'the catalogue lists no theme "nobody" this kernel can run' ] && \Nino\Packages::installed( $appData, 'theme' ) === [];
} )() );

echo "\nH. A package that the Features panel takes away between the list and the click\n";

[ $status, ] = netCall( $appData, 'install', [ 'key' => 'craft' ] );
$listed = netCall( $appData, 'list' )[1];
check( 'the theme is installed a second time and the list has it', $status === 200 && in_array( 'installed:craft', array_map( static fn( array $theme ): string => $theme['kind']. ':'. $theme['key'], $listed['stock'] ), true ) === true );

[ $status, $taken ] = netCall( $appData, 'package-remove', [ 'kind' => 'theme', 'key' => 'craft' ], 'features' );
$treeAway = netTree( $sandbox );
$statesAway = count( Theme::states( $appData ) );
check( 'the Features panel takes the package away, which the feature of the catalogue does not hear of', $status === 200 && ( $taken['removed'] ?? '' ) === 'craft' && \Nino\Packages::installed( $appData, 'theme' ) === [] );
[ $status, $body ] = netCall( $appData, 'activate', [ 'kind' => 'installed', 'key' => 'craft', 'stamp' => $listed['stamp'] ] );
check( 'an activation of it answers 409 with the code theme_source and the key, and nothing is written and no state is made', $status === 409 && ( $body['code'] ?? '' ) === 'theme_source' && ( $body['params'] ?? [] ) === [ 'craft' ] && netTree( $sandbox ) === $treeAway && count( Theme::states( $appData ) ) === $statesAway );
check( 'the list the screen draws anew does not have it', in_array( 'installed:craft', array_map( static fn( array $theme ): string => $theme['kind']. ':'. $theme['key'], netCall( $appData, 'list' )[1]['stock'] ), true ) === false );
[ $status, $body ] = netCall( $appData, 'remove', [ 'key' => 'craft' ] );
check( 'and a removal of it from the card that was drawn before is refused with the same code', $status === 409 && ( $body['code'] ?? '' ) === 'theme_source' );

echo "\nH2. A feature the theme needs that cannot be switched on\n";

// The manifest of this feature asks for a feature that is not there, which the entry of the catalogue does not say: the kernel places the feature and cannot switch it on
$shaky = netFeature( $remote, '1.0.0', 'shaky', [], ", 'requires' => [ 'ghost' ]" );
$shakyTheme = netOffer( $remote, 'shaky-theme', '1.0.0', netArchive( 'shaky-theme', netTheme( 'shaky-theme', '1.0.0' ) ), [ 'requires' => [ 'nino' => '^2.0', 'features' => [ 'shaky' ] ] ] );
netPublish( $appData, $remote, [ $looks, $shaky ], [ $craft, $shakyTheme ] );
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'shaky-theme' ] );
check( 'a feature that is placed and cannot be switched on is refused with 400 and the code of the Features panel for it, with the sentence of the kernel', $status === 400 && ( $body['code'] ?? '' ) === 'features_install_inactive'
	&& ( $body['params'] ?? [] ) === [ 'feature "shaky" cannot be activated: requires the feature "ghost", which is not installed' ] );
check( '...and no line of the activity log says the theme was installed', netLogged( $appData, 'Install theme "shaky-theme"' ) === 0 && netLogged( $appData, 'Theme "shaky-theme" installed, feature "shaky" not activated' ) === 1 );
check( '...the theme is placed all the same, the feature is placed and is off, and the list the screen draws anew has the theme', \Nino\Packages::installed( $appData, 'theme' ) === [ 'shaky-theme' => '1.0.0' ] && ( netFeatures( $appData )['shaky'] ?? null ) === false
	&& in_array( 'installed:shaky-theme', array_map( static fn( array $theme ): string => $theme['kind']. ':'. $theme['key'], netCall( $appData, 'list' )[1]['stock'] ), true ) === true );

echo "\nH3. Another change of the features is running\n";

// A real second process holds the lock of the features: it says by a file that it holds it and lets go when the file for that is there
$signals = $sandbox. '/signals';
mkdir( $signals, 0700, true );
$lockFile = \Nino\Filesystem::path( $appData, '/data' ). '/.locks/'. sha1( \Nino\Filesystem::lockKey( $appData, \Nino\Features::LOCK_PATH ) ). '.lock';
$holder = proc_open( [ PHP_BINARY, __FILE__, '--hold', $lockFile, $signals. '/held', $signals. '/release' ], [ [ 'file', '/dev/null', 'r' ], [ 'file', '/dev/null', 'w' ], [ 'file', '/dev/null', 'w' ] ], $pipes );

for( $wait = 0; $wait < 200000 && is_file( $signals. '/held' ) === false; $wait++ )
	usleep( 100 );

netPublish( $appData, $remote, [ $looks ], [ $craft ] );
$treeBusy = netTree( $sandbox );
$featuresBusy = netTree( NINO_FEATURES_DIR );
$installedBusy = \Nino\Packages::installed( $appData, 'theme' );
[ $status, $install ] = netCall( $appData, 'install', [ 'key' => 'craft' ] );
[ $statusRemove, $remove ] = netCall( $appData, 'remove', [ 'key' => 'shaky-theme' ] );
$treeAfter = netTree( $sandbox );
$featuresAfter = netTree( NINO_FEATURES_DIR );
touch( $signals. '/release' );
proc_close( $holder );
clearstatcache();

check( 'an install while another process changes the features is refused with 409 and the code features_busy, and places nothing', is_file( $signals. '/held' ) === true && $status === 409 && ( $install['code'] ?? '' ) === 'features_busy'
	&& $treeAfter === $treeBusy && $featuresAfter === $featuresBusy && \Nino\Packages::installed( $appData, 'theme' ) === $installedBusy );
check( 'so is a removal, and the theme is still there', $statusRemove === 409 && ( $remove['code'] ?? '' ) === 'features_busy' && \Nino\Packages::installed( $appData, 'theme' ) === $installedBusy );
[ $status, ] = netCall( $appData, 'install', [ 'key' => 'craft' ] );
check( 'when the other process has let go the same install is made', $status === 200 && ( \Nino\Packages::installed( $appData, 'theme' )['craft'] ?? '' ) === '1.0.0' );

echo "\nI. What the question lists is what the install places, and what is installed is what was asked\n";

// A theme that asks for a feature that asks for another: the question lists both, and the install switches on exactly those
$deep = netFeature( $remote, '1.0.0', 'deep' );
$layers = netFeature( $remote, '1.0.0', 'layers', [], ", 'requires' => [ 'deep' ]" );
$layers['requires'] = [ 'deep' ];
$stack = netOffer( $remote, 'stack', '1.0.0', netArchive( 'stack', netTheme( 'stack', '1.0.0' ) ), [ 'requires' => [ 'nino' => '^2.0', 'features' => [ 'layers' ] ] ] );
$flux100 = netOffer( $remote, 'flux', '1.0.0', netArchive( 'flux', netTheme( 'flux', '1.0.0' ) ) );
netPublish( $appData, $remote, [ $looks, $deep, $layers ], [ $craft, $stack, $flux100, $ancient ] );
[ , $offers ] = netCall( $appData, 'offers' );
$by = static fn( string $key ): array => array_values( array_filter( (array) ( $offers['offers'] ?? [] ), static fn( array $offer ): bool => $offer['key'] === $key ) )[0] ?? [];
check( 'the offer lists every feature the install places, the one it asks for and the one that one asks for, deepest first, with their names', ( $by( 'stack' )['features'] ?? null ) === [ 'deep', 'layers' ] && ( $by( 'stack' )['names'] ?? null ) === [ 'Deep', 'Layers' ] );
$treeStack = netTree( $sandbox );
[ $status, $done ] = netCall( $appData, 'install', [ 'key' => 'stack', 'version' => '1.0.0', 'features' => $by( 'stack' )['features'] ] );
check( 'the install switches on exactly the features the offer listed', $status === 200 && array_column( $done['switchedOn'] ?? [], 'key' ) === $by( 'stack' )['features'] && ( netFeatures( $appData )['deep'] ?? false ) === true && ( netFeatures( $appData )['layers'] ?? false ) === true );

// The catalogue changes after the question was drawn: the version that was asked for is not installed, and neither are features that nobody saw
$extra = netFeature( $remote, '1.0.0', 'extra' );
$flux110 = netOffer( $remote, 'flux', '1.1.0', netArchive( 'flux', netTheme( 'flux', '1.1.0' ) ), [ 'requires' => [ 'nino' => '^2.0', 'features' => [ 'extra' ] ] ] );
$shift100 = netOffer( $remote, 'shift', '1.0.0', netArchive( 'shift', netTheme( 'shift', '1.0.0' ) ) );
$shift110 = netOffer( $remote, 'shift', '1.1.0', netArchive( 'shift', netTheme( 'shift', '1.1.0' ) ) );
netPublish( $appData, $remote, [ $looks, $deep, $layers, $extra ], [ $craft, $stack, $flux100, $flux110, $shift100, $shift110, $ancient ] );
$treeFlux = netTree( $sandbox );
$featuresFlux = netTree( NINO_FEATURES_DIR );
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'flux', 'version' => '1.0.0', 'features' => [] ] );
check( 'a version that is not the newest the catalogue offers is refused with 409 and the code theme-catalogue_changed, and nothing is placed: not the old version, not the new one, not the feature the new one needs',
	$status === 409 && ( $body['code'] ?? '' ) === 'theme-catalogue_changed' && ( $body['params'] ?? [] ) === [ 'flux', '1.1.0' ] && netTree( $sandbox ) === $treeFlux && netTree( NINO_FEATURES_DIR ) === $featuresFlux && isset( \Nino\Packages::installed( $appData, 'theme' )['flux'] ) === false );
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'flux', 'version' => '1.1.0', 'features' => [] ] );
check( 'the newest version with a list of features that is not the one the install places is refused in the same way, and the feature is not placed', $status === 409 && ( $body['code'] ?? '' ) === 'theme-catalogue_changed' && netTree( $sandbox ) === $treeFlux && netTree( NINO_FEATURES_DIR ) === $featuresFlux );
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'shift', 'version' => '1.0.0', 'features' => [] ] );
check( 'an older version than the offered one is refused although it brings the same features', $status === 409 && ( $body['code'] ?? '' ) === 'theme-catalogue_changed' && netTree( $sandbox ) === $treeFlux && netTree( NINO_FEATURES_DIR ) === $featuresFlux );
[ $status, $done ] = netCall( $appData, 'install', [ 'key' => 'flux', 'version' => '1.1.0', 'features' => [ 'extra' ] ] );
check( 'the version that is offered, with the features that were shown, is installed: that version, and the feature switched on', $status === 200 && ( $done['version'] ?? '' ) === '1.1.0' && array_column( $done['switchedOn'] ?? [], 'key' ) === [ 'extra' ] );
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'flux', 'version' => 5 ] );
check( 'a version that is no text is refused with 400 and the code of the Features panel', $status === 400 && ( $body['code'] ?? '' ) === 'features_package_invalid' );

// A direct request cannot go round the offer: a theme that is there in the offered version, a version older than the installed one, a theme no version of which fits
$treeDone = netTree( $sandbox );
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'flux', 'version' => '1.1.0', 'features' => [ 'extra' ] ] );
check( 'an install of a theme whose offer is current is refused with 409 and the code theme-catalogue_offer, and nothing is placed', $status === 409 && ( $body['code'] ?? '' ) === 'theme-catalogue_offer' && ( $body['params'] ?? [] ) === [ 'flux' ] && netTree( $sandbox ) === $treeDone );
netPublish( $appData, $remote, [ $looks, $deep, $layers, $extra ], [ $craft, $stack, $flux100, $ancient ] );
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'flux' ] );
check( 'a catalogue that lists only an older version than the installed one does not downgrade it: the same refusal, and 1.1.0 stays', $status === 409 && ( $body['code'] ?? '' ) === 'theme-catalogue_offer' && ( \Nino\Packages::installed( $appData, 'theme' )['flux'] ?? '' ) === '1.1.0' && netTree( $sandbox ) === $treeDone );
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'ancient' ] );
check( 'an install of a theme that is incompatible is refused with the same code and nothing is placed', $status === 409 && ( $body['code'] ?? '' ) === 'theme-catalogue_offer' && ( $body['params'] ?? [] ) === [ 'ancient' ] && netTree( $sandbox ) === $treeDone
	&& isset( \Nino\Packages::installed( $appData, 'theme' )['ancient'] ) === false );

echo "\nJ. What the unit of a feature that was switched on with a theme did\n";

// A feature that puts a page into the menu "main" and one that is the start of a site: the project has the menu and a page of its own, so the first is put and the second is left out
$withMenu = netFeature( $remote, '1.0.0', 'menued', [ 'install/manifest.php' => "<?php return [ 'menus' => [ 'main' => [ '/menued' ] ] ];" ] );
$starting = netFeature( $remote, '1.0.0', 'starting', [ 'install/manifest.php' => "<?php return [ 'whenNoPages' => true, 'routes' => [ 'GET://starting' => [ 'uri' => '/starting', 'body' => 'starting' ] ] ];" ] );
$lined = netOffer( $remote, 'lined', '1.0.0', netArchive( 'lined', netTheme( 'lined', '1.0.0' ) ), [ 'requires' => [ 'nino' => '^2.0', 'features' => [ 'menued', 'starting' ] ] ] );
$content = (array) \Nino\Filesystem::getFileContent( $appData, '/config.php', [] );
$content['/nino/modules'] = array_merge( (array) ( $content['/nino/modules'] ?? [] ), [ '\\Nino\\Modules\\Navigation' ] );
$content['/nino/html/navs'] = [ 'main' ];
// A page the project made itself: the pages that the units of features laid are no start of a site, so the unit of "starting" is left out for this one
$content['/nino/http/routes']['GET://own'] = [ 'uri' => '/own', 'body' => '[template /templates/page-own.tpl]' ];
\Nino\Filesystem::putFileContent( $appData, '/config.php', $content );
$appData['/nino/html/navs'] = [ 'main' ];
$appData['/nino/http/routes']['GET://own'] = $content['/nino/http/routes']['GET://own'];
netPublish( $appData, $remote, [ $looks, $withMenu, $starting ], [ $lined ] );

// An account that may not change menus: the page is not put anywhere, and the line says so
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'lined' ] );
check( 'a theme that brings a feature whose unit offers a page to a menu is installed, and the feature is on', $status === 200 && ( netFeatures( $appData )['menued'] ?? false ) === true && ( netFeatures( $appData )['starting'] ?? false ) === true );
check( 'for an account that may not change menus the activity log holds a line that the unit was not allowed to, and no line that a page was put', netLogged( $appData, 'The unit of feature "menued" offered pages to menus and was not allowed to: the account may not change menus' ) === 1 && netLogged( $appData, 'put "/menued" into the menu' ) === 0 );
check( 'the unit that is the start of a site was left out where the project has pages, and the activity log says so in the words of the Features panel', netLogged( $appData, 'The unit of feature "starting" was left out: the project has pages' ) === 1 );

// An account that may: the page is put at the end of the menu, one line for it
$withMenuTwo = netFeature( $remote, '1.0.0', 'menutwo', [ 'install/manifest.php' => "<?php return [ 'menus' => [ 'main' => [ '/menutwo' ] ] ];" ] );
$linedTwo = netOffer( $remote, 'lined-two', '1.0.0', netArchive( 'lined-two', netTheme( 'lined-two', '1.0.0' ) ), [ 'requires' => [ 'nino' => '^2.0', 'features' => [ 'menutwo' ] ] ] );
netPublish( $appData, $remote, [ $looks, $withMenu, $starting, $withMenuTwo ], [ $lined, $linedTwo ] );
ninoUser( $appData, 'menus@example.com', [ ThemeCatalogue::PERM, \Nino\Modules\Features\Admin::MANAGE_PERM, \Nino\Modules\Navigation\Admin::MANAGE_PERM ] );
[ $status, $body ] = netCall( $appData, 'install', [ 'key' => 'lined-two' ] );
check( 'for an account that may change menus the activity log holds one line for the page that the unit put into the menu', $status === 200 && netLogged( $appData, 'The unit of feature "menutwo" put "/menutwo" into the menu "main"' ) === 1 );

ninoDone( $appData );
