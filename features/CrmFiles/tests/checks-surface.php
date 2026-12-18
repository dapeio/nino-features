<?php
declare(strict_types=1);

// What the package gives the page /crm besides its server part: its style sheet and script on the list of the page, its part of the data block, its words in both languages, and the suite of its script

echo "The page of the surface\n";

[ $surfaceProject, $surfaceWhere ] = cfWorld( 'cf-surface' );
$surface = cfRequest( $surfaceWhere );
cfSignIn( $surface, 'admin@example.org' );

$entered = array_values( array_filter( \Nino\Modules\Crm\Surface\Scripts::entries( $surface ), static fn( array $one ): bool => $one['package'] === 'crm-files' ) );
check( 'the style sheet and the script of the package are on the list of the page, the style first, each of the package and in its folder, and none was refused', array_column( $entered, 'name' ) === [ 'crm-files.css', 'crm-files.js' ] && \Nino\Modules\Crm\Surface\Scripts::refused( $surface ) === []
	&& array_filter( $entered, static fn( array $one ): bool => str_starts_with( (string) realpath( $one['file'] ), (string) realpath( $one['folder'] ) ) === false ) === [] );

$data = \Nino\Modules\Crm\Register::all( $surface, './crm/surface/data' )['crm-files'] ?? [];
check( 'the data of the page are the package\'s: its key, its own method, and the part says that the portal is not on', ( $data['package'] ?? '' ) === 'crm-files' && ( $data['source'] ?? null ) === [ \Nino\Modules\CrmFiles\Surface::class, 'data' ] && \Nino\Modules\CrmFiles\Surface::data( $surface ) === [ 'portal' => false ] );

check( 'the words of the package are in both languages with the same keys, none empty, none with more than four segments, and the page has them', ( static function() use ( $surface ): bool {
	$folder = dirname( __DIR__ ). '/Surface/text/';
	$de = (array) require $folder. 'de_DE.php';
	$en = (array) require $folder. 'en_US.php';
	$long = array_filter( array_keys( $de ), static fn( string $key ): bool => count( explode( '.', $key ) ) > 4 );

	return array_keys( $de ) === array_keys( $en ) && count( $de ) > 150 && $long === [] && array_filter( array_merge( $de, $en ), static fn( mixed $text ): bool => is_string( $text ) === false || $text === '' ) === []
		&& \Nino\Modules\Crm\Surface\Texts::word( $surface, 'filetab.tab' ) === $de['filetab.tab'] && \Nino\Modules\Crm\Surface\Texts::word( $surface, 'upload.send' ) === $de['upload.send'];
} )() === true );

check( 'the two switches of the mails in the settings of the CRM have their label and their sentence in both languages: the settings draw no raw key for them', ( static function() use ( $surface ): bool {
	$folder = dirname( __DIR__ ). '/Surface/text/';
	$de = (array) require $folder. 'de_DE.php';
	$en = (array) require $folder. 'en_US.php';
	$all = [];

	foreach( [ 'files_owner', 'files_members' ] as $key )
		foreach( [ 'sw', 'hint' ] as $part )
			$all[] = isset( $de['mailnotes.'. $part. '-'. $key], $en['mailnotes.'. $part. '-'. $key] ) === true && \Nino\Modules\Crm\Surface\Texts::word( $surface, 'mailnotes.'. $part. '-'. $key ) === $de['mailnotes.'. $part. '-'. $key];

	return array_unique( $all ) === [ true ];
} )() === true );

// --- The app Files ------------------------------------------------------------------------------------------------------------

[ $status, $page ] = cfGet( $surface, '/crm/files' );
$block = [];
preg_match( '~<script type="application/json" id="crm-data">(.*?)</script>~s', (string) ( $page['body'] ?? '' ), $found );

if( isset( $found[1] ) === true )
	$block = json_decode( html_entity_decode( $found[1], ENT_QUOTES ), true ) ?: json_decode( $found[1], true ) ?: [];

check( 'the app Files is a page of its own at /crm/files: 200, the data block names the app and carries the part of the package, and the page loads the script and the style sheet of the package, not cached', $status === 200 && ( $block['app'] ?? '' ) === 'files'
	&& is_array( $block['packages']['crm-files'] ?? null ) === true && preg_match_all( '~/crm/assets/[0-9a-f]{12}-(crm-files\.(?:js|css))~', (string) $page['body'], $names ) >= 2 && str_contains( (string) ( $page['header']['Cache-Control'] ?? '' ), 'no-store' ) === true );
check( '...the head names the manifest of the app', str_contains( (string) $page['body'], '/crm/files/manifest.webmanifest' ) === true );

[ $status, $manifestPage ] = cfGet( $surface, '/crm/files/manifest.webmanifest' );
$manifest = json_decode( (string) ( $manifestPage['body'] ?? '' ), true );

// The name of the app in each language as the words of the package make it: the name of the site in its sentence, or the short name where the site has none
$appNames = static function( string $locale ) use ( $surface ): array {

	$words = (array) require dirname( __DIR__ ). '/Surface/text/'. $locale. '.php';

	return [ (string) ( $words['files.app.short'] ?? '' ), str_replace( '%s', \Nino\Modules\Crm::siteName( $surface ), (string) ( $words['files.app.name'] ?? '' ) ) ];
};
check( 'the manifest is JSON with an id, a start address and a scope of its own below /crm/files, in the language of the site, and has the icons of the app', $status === 200 && ( $manifest['start_url'] ?? '' ) === '/crm/files' && ( $manifest['scope'] ?? '' ) === '/crm/files' && ( $manifest['display'] ?? '' ) === 'standalone'
	&& str_contains( (string) ( $manifestPage['header']['Content-Type'] ?? '' ), 'manifest+json' ) === true && is_array( $manifest['icons'] ?? null ) === true && $manifest['icons'] !== [] && in_array( (string) ( $manifest['name'] ?? '' ), $appNames( 'de_DE' ), true ) === true && in_array( (string) ( $manifest['name'] ?? '' ), $appNames( 'en_US' ), true ) === false );

$colourData = cfRequest( $surfaceWhere );
$colours = \Nino\Modules\Crm\Surface\App::colours( $colourData );
check( 'the manifest carries the colours of the surface as crm.css says them: the ground of the page as background_color and the surface of the bar as theme_color, each a colour, and the light ones are not the dark ones', $colours['page'] !== '' && $colours['bar'] !== '' && ( $manifest['background_color'] ?? null ) === $colours['page'] && ( $manifest['theme_color'] ?? null ) === $colours['bar']
	&& $colours['page'] !== $colours['page-dark'] && $colours['bar'] !== $colours['bar-dark'] );
$appData = cfRequest( $surfaceWhere );
$entered = \Nino\Modules\Crm\Surface\Apps::get( $appData, 'files' );
check( 'the app is entered under its key with the route of its page, its scope and its manifest, by the package, and its route is told to the devices that stay signed in - only through the app', is_array( $entered ) === true && $entered['route'] === '/crm/files' && $entered['scope'] === '/crm/files' && $entered['package'] === 'crm-files'
	&& in_array( '/crm/files', \Nino\Modules\Crm\Surface\Devices::pages( $appData ), true ) === true );
[ $status, $icon ] = cfGet( $surface, '/crm/files/icon.svg' );
check( '...its icon is the icon of the app files, made in the colours of the surface: the route of the icon answers an image', ( $entered['icon'] ?? '' ) === 'files' && $status === 200 && str_contains( (string) ( $icon['header']['Content-Type'] ?? '' ), 'image/svg' ) === true );

cfSignIn( $surface, '' );
[ $status, $page ] = cfGet( $surface, '/crm/files' );
check( 'a visitor with no session gets the page of the sign-in and nothing of the files: no script of the package, no app in the data block', $status === 200 && str_contains( (string) $page['body'], 'crm-files' ) === false && str_contains( (string) $page['body'], '"app":"files"' ) === false );
cfSignIn( $surface, 'admin@example.org' );

$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );
$js = __DIR__. '/crm-files-js-smoke.js';

if( $node !== '' && is_file( $js ) === true ) {

	$output = [];
	exec( escapeshellarg( $node ). ' '. escapeshellarg( $js ). ' 2>&1', $output, $code );
	echo implode( "\n", array_slice( $output, -3 ) ), "\n";
	check( 'the suite of the script passes', $code === 0 );
}

check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );
