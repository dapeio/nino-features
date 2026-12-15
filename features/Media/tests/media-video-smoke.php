<?php
declare(strict_types=1);

/**
 *	Nino
 *	media-video-smoke.php			The test of the component video of the feature Media: its schema and its group, the choices of the files it offers (film
 *														and subtitles by the extension, the folder before the name), the player a page draws - the controls of the browser,
 *														playsinline, no autoplay, no loop, no muted whatever the call says - its still, its track of subtitles in the main
 *														language of the site, its ratio, its name for a screen reader, what it draws where there is nothing to play (nothing on
 *														the website, a sentence in the preview of the Builder), what a title that spells a call, a fill, a tag or a quote stays,
 *														the part of the group and the feature off. A page is a real request of the site, answered by the whole of the request
 *														of the kernel (\Nino\request()).
 *
 *	Usage: php features/Media/tests/media-video-smoke.php
 *	       NINO_ROOT=../nino php features/Media/tests/media-video-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$dir = dirname( __DIR__ );

use Nino\Modules\Media;

/**
 *	A project with Basis and the feature on and a page of its own for every call the suite draws - the route of a page is a body that is a source
 *
 *	@param		string		$name
 *	@param		array			$pages				word => source
 *
 *	@return 	array											The app data of the sandbox
 */
function videoSite( string $name, array $pages ): array {

	$site = ninoSandbox( $name );
	$sandbox = ninoSandboxDir( $site );
	mkdir( $sandbox. '/private', 0755, true );
	mkdir( $sandbox. '/public', 0755, true );
	\Nino\Features::activate( $site, 'basis' );
	\Nino\Features::activate( $site, 'media' );

	\Nino\Filesystem::mutate( $site, '/config.php', static function( array $config ) use ( $pages ): array {

		foreach( $pages as $word => $source )
			$config['/nino/http/routes']['GET://'. $word] = [ 'uri' => '/'. $word, 'body' => $source, 'statusCode' => 200 ];

		return $config;
	} );

	$site['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/modules'] ?? [] );
	$site['/nino/features'] = (array) ( \Nino\Filesystem::getFileContent( $site, '/config.php', [] )['/nino/features'] ?? [] );
	ninoWarnings();

	return $site;
}

/** A file of the index, with the bytes it names put on the disk by hand: what an upload leaves, for a test of what is read. No bytes: a file that is gone from the disk */
function videoFile( array &$site, string $id, string $name, string|array $title, ?string $bytes = 'sound' ): array {

	[ $clean, $ext ] = Media::cleanName( $name );
	$stamp = gmdate( Media::TIME );
	$file = [ 'id' => $id, 'name' => $clean, 'title' => $title, 'ext' => $ext, 'mime' => Media::TYPES[$ext][0], 'size' => strlen( (string) $bytes ), 'sha256' => hash( 'sha256', (string) $bytes ), 'rev' => '', 'created' => $stamp, 'modified' => $stamp ];

	if( $bytes !== null ) {
		\Nino\Filesystem::forceDir( $site, Media::BYTES );
		file_put_contents( (string) Media::path( $site, $file ), $bytes );
	}

	return $file;
}

/** What the index holds, written whole */
function videoIndex( array &$site, array $folders ): void {

	\Nino\Filesystem::putFileContent( $site, Media::INDEX, $folders );
	unset( $site['./nino/filesystem/cache'] );
	clearstatcache();
}

/**
 *	A project booted the way a request of the site boots it, and one request for an address answered by the whole of the request of the kernel
 *
 *	@param		string		$sandbox
 *	@param		string		$uri
 *	@param		callable|null	$prepare		Called with the app data before the request, to put the project in a state: the language of the page, a draft
 *
 *	@return 	array											The status, the type and the body of the answer, and the headers
 */
function videoGet( string $sandbox, string $uri, ?callable $prepare = null ): array {

	$_SESSION = [];
	$appData = [ './nino/uid' => $sandbox ];
	\Nino\AppData::prepare( $appData );

	foreach( [ 'path' => $sandbox, 'configpath' => $sandbox. '/private', 'contentpath' => $sandbox. '/private', 'publicpath' => $sandbox. '/public' ] as $name => $value )
		$appData['./nino/filesystem/'. $name] = $value;

	$appData['./nino/test/sandbox'] = $sandbox;
	\Nino\Filesystem::init( $appData );
	\Nino\AppData::init( $appData );
	$appData['/nino/dir'] = '';
	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Csrf' ], (array) ( $appData['/nino/modules'] ?? [] ) ) ) );
	\Nino\Locales::init( $appData );
	\Nino\Csrf::init( $appData );
	\Nino\Html::init( $appData );
	\Nino\Auth::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
	// A site whose own language is German, with English beside it, shown in German unless a test says another language
	$appData['/nino/locales/native'] = 'de_DE';
	$appData['/nino/locales/available'] = [ 'de_DE', 'en_US' ];
	$appData['./nino/locales/current'] = 'de_DE';
	$appData['./nino/jstext/nonce'] = str_repeat( 'a', 32 );

	if( $prepare !== null )
		$prepare( $appData );

	$request = \Nino\request( $appData, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'example.com', 'HTTPS' => 'on' ] );
	$response = $request['/nino/http/response'];

	return [ 'status' => $response['statusCode'], 'body' => (string) ( $response['body'] ?? '' ), 'header' => (array) ( $response['header'] ?? [] ) ];
}

/** The page in the language of the page that the call names */
$inEnglish = static function( array &$appData ): void {
	$appData['./nino/locales/current'] = 'en_US';
};

/** A request that holds a draft, which only an account of the workbench can make: the preview of the Builder */
$preview = static function( array &$appData ): void {
	$appData['./nino/preview/held'] = [ 'kind' => 'builder', 'token' => 'probe' ];
};

$wildTitle = '<script>alert(1)</script> [csrf] [[/project/company/general/name]] [template /templates/html-header] "q" \'s\' <img src=x onerror=y>';
// A quote in the value of a call is written as an entity; a call or a fill of the website that stands in it is read before the call is, so it is none of what the title is
$wildCall = '<script>alert(1)</script> [video file=&quot;aaaaaaaaaaaa&quot;] [downloads folder=&quot;x&quot;] &quot;q&quot; <img src=x onerror=y>';
$still = '/nino/placeholder/landscape';

$pages = [
	'play'			=> '[video file="aaaaaaaaaaaa"]',
	'plain'			=> '[video file="bbbbbbbbbbbb"]',
	'named'			=> '[video file="cccccccccccc"]',
	'native'		=> '[video file="dddddddddddd"]',
	'wild'			=> '[video file="eeeeeeeeeeee"]',
	'called'		=> '[video file="aaaaaaaaaaaa" title="Mein Titel"]',
	'wildcall'	=> '[video file="aaaaaaaaaaaa" title="'. $wildCall. '"]',
	'still'			=> '[video file="aaaaaaaaaaaa" poster="'. $still. '"]',
	'nostill'		=> '[video file="aaaaaaaaaaaa" poster="/nino/no-such-slot"]',
	'subtitled'	=> '[video file="aaaaaaaaaaaa" captions="333333333333"]',
	'noname'		=> '[video file="aaaaaaaaaaaa" captions="777777777777"]',
	'nosubs'		=> '[video file="aaaaaaaaaaaa" captions="888888888888"]',
	'gonesubs'	=> '[video file="aaaaaaaaaaaa" captions="999999999998"]',
	'pdfsubs'		=> '[video file="aaaaaaaaaaaa" captions="111111111111"]',
	'all'				=> '[video file="aaaaaaaaaaaa" poster="'. $still. '" captions="333333333333" title="Alles" ratio="1-1"]',
	'ratio169'	=> '[video file="aaaaaaaaaaaa" ratio="16-9"]',
	'ratio43'		=> '[video file="aaaaaaaaaaaa" ratio="4-3"]',
	'ratio11'		=> '[video file="aaaaaaaaaaaa" ratio="1-1"]',
	'ratio916'	=> '[video file="aaaaaaaaaaaa" ratio="9-16"]',
	'ratiowild'	=> '[video file="aaaaaaaaaaaa" ratio="21-9"]',
	'forced'		=> '[video file="aaaaaaaaaaaa" autoplay="1" loop="1" muted="1" controls="0" preload="auto" playsinline="0"]',
	'bare'			=> '[video file="aaaaaaaaaaaa" autoplay loop muted]',
	'two'				=> '[video file="aaaaaaaaaaaa"][video file="bbbbbbbbbbbb" ratio="4-3"]',
	'digits'		=> '[video file="555555555555"]',
	'looked'		=> '[video file="aaaaaaaaaaaa" look="soft"]',
	'none'			=> '[video]',
	'document'	=> '[video file="111111111111"]',
	'sound'			=> '[video file="222222222222"]',
	'vtt'				=> '[video file="333333333333"]',
	'deleted'		=> '[video file="999999999999"]',
	'junk'			=> '[video file="x y&quot;"]',
	'gone'			=> '[video file="ffffffffffff"]',
	'column'		=> '[section-wrap id="film"][section-row][section-col][section-title tag="h2" text="Film"][video file="aaaaaaaaaaaa"][/section-col][/section-row][/section-wrap]',
];

$site = videoSite( 'media-video', $pages );
$sandbox = ninoSandboxDir( $site );

echo "A. The schema, the group and the part\n";

$appData = $site;
\Nino\Html::init( $appData );
\Nino\Features::registerAssets( $appData );
\Nino\Features::registerComponents( $appData );
\Nino\Modules::callModules( $appData, 'init' );
\Nino\Features::registerParts( $appData );
ninoWarnings();

check( 'the folders are read without a reason', \Nino\Features::componentProblems( $appData, 'media' ) === [] );
$schema = \Nino\Components::components( $appData )['video'] ?? [];
$declared = (array) include $dir. '/components/video/component.php';
$unlabelled = [];

foreach( $schema['attributes'] ?? [] as $name => $attribute )
	if( isset( $attribute['label']['de_DE'], $attribute['label']['en_US'], $attribute['hint']['de_DE'], $attribute['hint']['en_US'] ) === false )
		$unlabelled[] = $name;

check( 'the component is in the group media, labelled in both languages, with an icon of the table, draws no source and may stand in the flow of a column and nowhere else',
	( $schema['group'] ?? '' ) === 'media' && ( $schema['label'] ?? [] ) === [ 'de_DE' => 'Video', 'en_US' => 'Video' ] && ( $schema['icon'] ?? '' ) === 'play' && in_array( 'play', \Nino\Components::ICONS, true ) === true
	&& $schema['in'] === [ 'flow' ] && ( $schema['source'] ?? '' ) === 'none' && in_array( 'video', \Nino\Components::allowed( $appData, 'section-col' ), true ) === true && in_array( 'video', \Nino\Components::allowed( $appData, 'section-wrap' ), true ) === false );
check( 'it has five attributes, file, poster, captions, title and ratio, each labelled and explained in both languages; there is none for autoplay, loop, muted, controls or playsinline, and no look but the regular one',
	array_keys( $schema['attributes'] ?? [] ) === [ 'file', 'poster', 'captions', 'title', 'ratio' ] && $unlabelled === [] && ( $schema['looks'] ?? [] ) === [ 'regular' ] );
check( 'the file and the captions are choices of the files there are, with no choice as the default and no class of their own; the poster is a picture slot, empty by default, an attribute and no source; the title is a text, empty by default',
	$schema['attributes']['file']['type'] === 'choice' && $declared['attributes']['file']['options'] === '\Nino\Modules\Media::videoOptions' && $schema['attributes']['file']['default'] === '' && $declared['attributes']['file']['class'] === false
	&& $schema['attributes']['captions']['type'] === 'choice' && $declared['attributes']['captions']['options'] === '\Nino\Modules\Media::captionOptions' && $schema['attributes']['captions']['default'] === '' && $declared['attributes']['captions']['class'] === false
	&& $schema['attributes']['poster']['type'] === 'image' && $schema['attributes']['poster']['default'] === '' && ( $schema['source'] ?? '' ) === 'none'
	&& $schema['attributes']['title']['type'] === 'text' && $schema['attributes']['title']['default'] === '' );
check( 'the ratio is a choice of 16-9, 4-3, 1-1 and 9-16, 16-9 by default, labelled in both languages, whose value the register writes as a class (it has none of its own switched off)',
	$schema['attributes']['ratio']['type'] === 'choice' && array_values( $schema['attributes']['ratio']['options'] ) === [ '16-9', '4-3', '1-1', '9-16' ] && $schema['attributes']['ratio']['default'] === '16-9' && isset( $declared['attributes']['ratio']['class'] ) === false
	&& array_filter( $declared['attributes']['ratio']['labels'], static fn( array $label ): bool => isset( $label['de_DE'], $label['en_US'] ) === false ) === [] );

$group = \Nino\Components::groups( $appData )['media'] ?? [];
$css = (string) file_get_contents( $dir. '/groups/media/part/part.css' );
check( 'the group has the token of the corners of the player, of the kind length, and its part says it in :root, with the ratio',
	( $group['tokens']['video.radius']['kind'] ?? '' ) === 'length' && ( $group['tokens']['video.radius']['token'] ?? '' ) === '--video-radius' && isset( $group['tokens']['video.radius']['label']['de_DE'], $group['tokens']['video.radius']['label']['en_US'] ) === true
	&& preg_match( '/:root\s*\{[^}]*--video-radius:\s*var\(--page-radius\);/', $css ) === 1 && preg_match( '/:root\s*\{[^}]*--video-ratio:\s*16 \/ 9;/', $css ) === 1 );
check( 'the part keeps the rule of mixing; the figure and the player are as wide as the column, and the player has the shape of the ratio, which a player that has not loaded does not have by itself',
	\Nino\Components::partProblems( $css, [ 'downloads', 'audio', 'video' ] ) === [] && preg_match( '/^\.video\s*\{[^}]*\swidth:\s*100%/m', $css ) === 1
	&& preg_match( '/^\.video-player\s*\{[^}]*\swidth:\s*100%[^}]*\saspect-ratio:\s*var\(--video-ratio\)/m', $css ) === 1 && preg_match( '/^\.video-player\s*\{[^}]*\sborder-radius:\s*var\(--video-radius\)/m', $css ) === 1
	&& preg_match( '/^\.video--ratio-4-3\s*\{\s*--video-ratio:\s*4 \/ 3;/m', $css ) === 1 && preg_match( '/^\.video--ratio-1-1\s*\{\s*--video-ratio:\s*1 \/ 1;/m', $css ) === 1 && preg_match( '/^\.video--ratio-9-16\s*\{\s*--video-ratio:\s*9 \/ 16;/m', $css ) === 1 );
check( 'the part is in the style bundle of the website', str_contains( \Nino\Modules\Assets::stylesheet( $appData, '/.cache/style.css' ), '.video-player' ) === true );
check( 'the script bundle of the website holds no file of the feature: the component has no script',
	array_filter( \Nino\Html::getAssets( $appData, '/.cache/script.js' ), static fn( string $file ): bool => str_starts_with( $file, '/features/Media/' ) === true ) === [] );

echo "\nB. The files the choices offer\n";

$pdf = "%PDF-1.4\n%%EOF\n";
$vtt = "WEBVTT\n\n00:00.000 --> 00:01.000\nHallo\n";
$film = [ 'key' => 'film', 'name' => 'Filme', 'files' => [
	videoFile( $site, 'aaaaaaaaaaaa', 'film.mp4', [ 'de_DE' => 'Der Film', 'en_US' => 'The film' ] ),
	videoFile( $site, 'bbbbbbbbbbbb', 'kurz.m4v', 'Kurz' ),
	videoFile( $site, 'cccccccccccc', 'ohne-titel.webm', '' ),
	videoFile( $site, 'dddddddddddd', 'schnitt.mp4', [ 'fr_FR' => 'Coupe', 'de_DE' => 'Schnitt' ] ),
	videoFile( $site, 'eeeeeeeeeeee', 'wild.mp4', $wildTitle ),
	videoFile( $site, 'ffffffffffff', 'fehlt.mp4', 'Fehlt', null ),
	videoFile( $site, '777777777777', 'spur.vtt', '', $vtt ),
	videoFile( $site, '888888888888', 'leer.vtt', 'Leer', $vtt ),
] ];
$other = [ 'key' => 'more', 'name' => '', 'files' => [
	videoFile( $site, '111111111111', 'preisliste.pdf', 'Preisliste', $pdf ),
	videoFile( $site, '222222222222', 'ton.mp3', 'Ton' ),
	videoFile( $site, '333333333333', 'untertitel.vtt', [ 'de_DE' => 'Deutsch', 'en_US' => 'English' ], $vtt ),
	videoFile( $site, '444444444444', 'musik.m4a', 'Musik' ),
	videoFile( $site, '555555555555', 'klein.mp4', 'Klein' ),
	videoFile( $site, '666666666666', 'text.txt', 'Text', 'text' ),
] ];
videoIndex( $site, [ $film, $other ] );

$options = Media::videoOptions( $site, 'file' );
check( 'the choice of films has no file first and as its only entry in both languages, then every file whose extension is film - mp4, m4v, webm - by its id, in the order of the folders and of the files in them',
	array_map( 'strval', array_keys( $options ) ) === [ '', 'aaaaaaaaaaaa', 'bbbbbbbbbbbb', 'cccccccccccc', 'dddddddddddd', 'eeeeeeeeeeee', 'ffffffffffff', '555555555555' ] && $options[''] === [ 'de_DE' => 'Keine Datei', 'en_US' => 'No file' ] );
check( 'a label is the name of the folder, a slash and the file name; a folder with no name is its key',
	$options['aaaaaaaaaaaa'] === 'Filme / film.mp4' && $options['cccccccccccc'] === 'Filme / ohne-titel.webm' && $options['555555555555'] === 'more / klein.mp4' );
check( 'the choice of films names no sound (mp3, m4a), no document (pdf, txt) and no vtt', array_intersect( array_keys( $options ), [ '111111111111', '222222222222', '333333333333', '444444444444', '666666666666', '777777777777', '888888888888' ] ) === [] );

$subtitles = Media::captionOptions( $site, 'captions' );
check( 'the choice of subtitles has no subtitles first and as its only entry in both languages, then every file whose extension is vtt - a document to the kind of a file, so the extension is asked - labelled like the films',
	array_map( 'strval', array_keys( $subtitles ) ) === [ '', '777777777777', '888888888888', '333333333333' ] && $subtitles[''] === [ 'de_DE' => 'Keine Untertitel', 'en_US' => 'No subtitles' ]
	&& $subtitles['777777777777'] === 'Filme / spur.vtt' && $subtitles['333333333333'] === 'more / untertitel.vtt' );
check( 'the choice of subtitles names no film, no sound and no other document', array_intersect( array_keys( $subtitles ), [ 'aaaaaaaaaaaa', '111111111111', '222222222222', '666666666666' ] ) === [] );
check( 'the choice of sound is the one it was: a film and a vtt are not in it', array_map( 'strval', array_keys( Media::audioOptions( $site, 'file' ) ) ) === [ '', '222222222222', '444444444444' ] );
videoIndex( $site, [] );
check( 'a project with no file offers the empty choice alone, in both choices', array_keys( Media::videoOptions( $site, 'file' ) ) === [ '' ] && array_keys( Media::captionOptions( $site, 'captions' ) ) === [ '' ] );
videoIndex( $site, [ $film, $other ] );

echo "\nC. The player a page draws\n";

$track = static fn( string $path, string $label, string $lang = 'de-DE' ): string => '<track kind="subtitles" src="/.media/'. $path. '" srclang="'. $lang. '" label="'. $label. '" default>';
$player = static fn( string $path, string $name, string $poster = '', string $tracks = '', string $class = 'video' ): string => '<figure class="'. $class. '"><video class="video-player" controls playsinline preload="none" src="/.media/'. $path. '"'. $poster. ' aria-label="'. $name. '">'. $tracks. '</video></figure>';

$play = videoGet( $sandbox, '/play' );
check( 'a page with the call is answered with a figure that holds the player of the browser - with its controls, playsinline, preload none, the address of the file and the title of the file as its name - and nothing else',
	$play['status'] === 200 && $play['body'] === $player( 'aaaaaaaaaaaa/film.mp4', 'Der Film' ) );
check( 'the player has the controls of the browser and no script: no handler, no script, no data attribute, no track, no poster and no caption', str_contains( $play['body'], '<script' ) === false && preg_match( '/\son[a-z]+=/i', $play['body'] ) !== 1 && str_contains( $play['body'], 'data-' ) === false
	&& str_contains( $play['body'], '<track' ) === false && str_contains( $play['body'], 'poster' ) === false && str_contains( $play['body'], 'figcaption' ) === false && substr_count( $play['body'], ' controls ' ) === 1 && substr_count( $play['body'], ' playsinline ' ) === 1 );

$forced = videoGet( $sandbox, '/forced' );
$bare = videoGet( $sandbox, '/bare' );
check( 'whatever the call says - autoplay, loop and muted as words or as 1, controls off, preload auto, playsinline off - the player is the same: controls, playsinline, preload none, and none of the three that start, repeat or silence it',
	$forced['body'] === $play['body'] && $bare['body'] === $play['body'] && preg_match( '/autoplay|loop|muted/i', $forced['body']. $bare['body'] ) !== 1 );

$english = videoGet( $sandbox, '/play', $inEnglish );
check( 'the name of the player is the title of the file in the language of the page; where the file has none for it, the site\'s own language; where it has neither, any; and the file name where it has no title',
	str_contains( $play['body'], 'aria-label="Der Film"' ) === true && str_contains( $english['body'], 'aria-label="The film"' ) === true
	&& str_contains( videoGet( $sandbox, '/plain', $inEnglish )['body'], 'aria-label="Kurz"' ) === true && str_contains( videoGet( $sandbox, '/native', $inEnglish )['body'], 'aria-label="Schnitt"' ) === true
	&& str_contains( videoGet( $sandbox, '/named' )['body'], 'aria-label="ohne-titel.webm"' ) === true && str_contains( videoGet( $sandbox, '/named', $inEnglish )['body'], 'aria-label="ohne-titel.webm"' ) === true );
check( 'a title written in the call is the name, in every language', videoGet( $sandbox, '/called' )['body'] === $player( 'aaaaaaaaaaaa/film.mp4', 'Mein Titel' ) && videoGet( $sandbox, '/called', $inEnglish )['body'] === $player( 'aaaaaaaaaaaa/film.mp4', 'Mein Titel' ) );

// An id of twelve digits is a number to php, and an array key of it is an int: the register reads the keys as strings, and the player is there
check( 'a file whose id is twelve digits and no letter is a choice like any other and plays', videoGet( $sandbox, '/digits' )['body'] === $player( '555555555555/klein.mp4', 'Klein' ) );
check( 'the address of the player is the file, played in the browser', ( $played = videoGet( $sandbox, '/.media/aaaaaaaaaaaa/film.mp4' ) )['status'] === 200 && str_starts_with( (string) $played['header']['Content-Disposition'], 'inline;' ) === true );
check( 'a page with two players has two figures', substr_count( videoGet( $sandbox, '/two' )['body'], '<figure class="video' ) === 2 && substr_count( videoGet( $sandbox, '/two' )['body'], '<video ' ) === 2 );

$soft = videoGet( $sandbox, '/looked', static function( array &$appData ): void {
	\Nino\Callbacks::registerCallback( $appData, \Nino\Components::LOOKS, static function( array &$appData, array $asked ): array {
		return $asked['name'] === 'video' ? [ 'name' => 'video', 'looks' => array_merge( $asked['looks'], [ 'soft' ] ), 'standard' => $asked['standard'] ] : $asked;
	} );
} );
check( 'the figure is made by the register from the template of the component, so the look a theme brings reaches it as a class: video--look-soft', str_starts_with( $soft['body'], '<figure class="video video--look-soft">' ) === true );
$column = videoGet( $sandbox, '/column' );
check( 'in a column the figure stands beside the title of the section', $column['status'] === 200 && str_contains( $column['body'], '<div class="section-col"><h2 class="section-title">Film</h2><figure class="video">' ) === true );

echo "\nD. The still, the subtitles and the ratio\n";

$picture = \Nino\Images::picture( $appData, $still, null );
$stillAttribute = ' poster="'. \Nino\Components::escape( (string) ( $picture['url'] ?? '' ) ). '"';
$withStill = videoGet( $sandbox, '/still' );
check( 'a picture slot in poster is the still: the address of its picture, escaped, behind the address of the film; the placeholder of the kernel is one',
	$picture !== null && str_starts_with( (string) $picture['url'], 'data:image/svg+xml;base64,' ) === true && $withStill['body'] === $player( 'aaaaaaaaaaaa/film.mp4', 'Der Film', $stillAttribute ) );
check( 'a slot that has no picture, and a call with no poster, draw the film without a still, and the attribute is not there empty', videoGet( $sandbox, '/nostill' )['body'] === $play['body'] && str_contains( videoGet( $sandbox, '/nostill' )['body'], 'poster' ) === false );

$withTrack = videoGet( $sandbox, '/subtitled' );
check( 'a vtt in captions is a track of subtitles, switched on, with the address of the file, the language tag of the site\'s own language and the title of the file in the language of the page as its label',
	$withTrack['body'] === $player( 'aaaaaaaaaaaa/film.mp4', 'Der Film', '', $track( '333333333333/untertitel.vtt', 'Deutsch' ) ) );
$trackEnglish = videoGet( $sandbox, '/subtitled', $inEnglish );
check( 'on the page of another language the track says the language of the site and its label the title in the language of the page: one file is the one of every language',
	$trackEnglish['body'] === $player( 'aaaaaaaaaaaa/film.mp4', 'The film', '', $track( '333333333333/untertitel.vtt', 'English' ) ) );
$native = videoGet( $sandbox, '/subtitled', static function( array &$appData ): void {
	$appData['/nino/locales/native'] = 'en_US';
	$appData['./nino/locales/current'] = 'de_DE';
} );
check( 'the language tag is the native language of the site, whichever language the page is in', str_contains( $native['body'], 'srclang="en-US"' ) === true && str_contains( $withTrack['body'], 'srclang="de-DE"' ) === true && str_contains( $trackEnglish['body'], 'srclang="de-DE"' ) === true );
check( 'a vtt that has no title is labelled with its file name', str_contains( videoGet( $sandbox, '/noname' )['body'], 'label="spur.vtt"' ) === true );
check( 'a vtt that is not in the index, and a pdf in its place, leave the film without a track',
	videoGet( $sandbox, '/gonesubs' )['body'] === $play['body'] && videoGet( $sandbox, '/pdfsubs' )['body'] === $play['body'] );

unlink( (string) Media::path( $site, $film['files'][7] ) );
check( 'a vtt whose bytes are gone leaves the film without a track, and the film plays', videoGet( $sandbox, '/nosubs' )['body'] === $play['body'] );
videoFile( $site, '888888888888', 'leer.vtt', 'Leer', $vtt );
check( 'a vtt whose bytes are put back is a track once more', str_contains( videoGet( $sandbox, '/nosubs' )['body'], '<track kind="subtitles" src="/.media/888888888888/leer.vtt"' ) === true );

check( 'with the still and the subtitles and a title and a ratio the figure holds them all, the still behind the film and the track inside it',
	videoGet( $sandbox, '/all' )['body'] === $player( 'aaaaaaaaaaaa/film.mp4', 'Alles', $stillAttribute, $track( '333333333333/untertitel.vtt', 'Deutsch' ), 'video video--ratio-1-1' ) );

check( 'the ratio is a class of the figure: none for 16-9, which is the default and the one of the part, and video--ratio-4-3, -1-1 and -9-16 for the others',
	videoGet( $sandbox, '/ratio169' )['body'] === $play['body'] && videoGet( $sandbox, '/ratio43' )['body'] === $player( 'aaaaaaaaaaaa/film.mp4', 'Der Film', '', '', 'video video--ratio-4-3' )
	&& videoGet( $sandbox, '/ratio11' )['body'] === $player( 'aaaaaaaaaaaa/film.mp4', 'Der Film', '', '', 'video video--ratio-1-1' ) && videoGet( $sandbox, '/ratio916' )['body'] === $player( 'aaaaaaaaaaaa/film.mp4', 'Der Film', '', '', 'video video--ratio-9-16' ) );
check( 'a ratio the component does not have is the default: the page stands, and the player is the one of 16-9', videoGet( $sandbox, '/ratiowild' )['body'] === $play['body'] );

echo "\nE. What a title may spell\n";

$wild = videoGet( $sandbox, '/wild' );
$escaped = '&lt;script&gt;alert(1)&lt;/script&gt; [csrf] [[/project/company/general/name]] [template /templates/html-header] &quot;q&quot; &#039;s&#039; &lt;img src=x onerror=y&gt;';
check( 'the title of a file that spells a script, a call, a fill, a template and a tag stays text, once escaped in the name of the player: nothing of it runs, nothing of it is put in, and the quotes are entities',
	$wild['status'] === 200 && $wild['body'] === $player( 'eeeeeeeeeeee/wild.mp4', $escaped ) && str_contains( $wild['body'], 'name="csrf"' ) === false );
$call = videoGet( $sandbox, '/wildcall' );
check( 'a title written in the call that spells a script, two calls of components, a quote and a tag is text as well: the tags and the quotes are entities, the calls are not run, and the page has no second player and no list',
	$call['status'] === 200 && $call['body'] === $player( 'aaaaaaaaaaaa/film.mp4', '&lt;script&gt;alert(1)&lt;/script&gt; [video file=&quot;aaaaaaaaaaaa&quot;] [downloads folder=&quot;x&quot;] &quot;q&quot; &lt;img src=x onerror=y&gt;' ) );

echo "\nF. Nothing to play\n";

$cases = [ 'none' => 'no choice', 'document' => 'a pdf', 'sound' => 'a sound', 'vtt' => 'a vtt', 'deleted' => 'an id nobody has', 'junk' => 'a value that is no id', 'gone' => 'a file whose bytes are gone' ];
$empty = [];

foreach( $cases as $word => $what )
	if( ( $answer = videoGet( $sandbox, '/'. $word ) )['status'] !== 200 || $answer['body'] !== '' )
		$empty[] = $word;

check( 'with no choice, with a pdf, a sound or a vtt chosen, with an id nobody has, with a value that is no id and with a file whose bytes are gone the website draws nothing, and the page stands', $empty === [], implode( ' ', $empty ) );

$words = [ 'de_DE' => require $dir. '/install/text/de_DE.php', 'en_US' => require $dir. '/install/text/en_US.php' ];
$note = static fn( string $word, string $locale = 'de_DE' ): string => '<p class="downloads-note">'. htmlspecialchars( $words[$locale]['[[/feature/media/video/'. $word. ']]'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</p>';
$wrongPreview = [];

foreach( [ 'none' => 'no-file', 'document' => 'no-file', 'sound' => 'no-file', 'vtt' => 'no-file', 'deleted' => 'no-file', 'junk' => 'no-file', 'gone' => 'no-film' ] as $word => $sentence )
	if( videoGet( $sandbox, '/'. $word, $preview )['body'] !== $note( $sentence ) )
		$wrongPreview[] = $word;

check( 'in the preview of the Builder each of them says so in a sentence of the project\'s words, so that the component is found and mended: no file for a call that has no film chosen, whatever is in its place; no film for a file whose bytes are gone',
	$wrongPreview === [], implode( ' ', $wrongPreview ) );
check( 'the sentences are in the language of the page, and a query that only spells a token of a preview is none',
	videoGet( $sandbox, '/none', static function( array &$appData ) use ( $preview ): void { $preview( $appData ); $appData['./nino/locales/current'] = 'en_US'; } )['body'] === $note( 'no-file', 'en_US' )
	&& videoGet( $sandbox, '/gone?nino-preview=0123456789abcdef0123456789abcdef' )['body'] === '' );
check( 'in the preview a film that plays is drawn as the website draws it', videoGet( $sandbox, '/all', $preview )['body'] === videoGet( $sandbox, '/all' )['body'] );

// The renderer asked for a file the register would not have handed it: it draws nothing for it as well, whatever the register did
$direct = [];

foreach( [ '111111111111', '222222222222', '333333333333', '999999999999', 'ffffffffffff' ] as $id )
	$direct[] = Media::componentVideo( $appData, [ 'file' => $id, 'poster' => '', 'captions' => '', 'title' => '', 'ratio' => '16-9' ], '', [] );

check( 'called with the id of a pdf, a sound, a vtt, a file nobody has or a file whose bytes are gone, the renderer draws nothing on the website', array_filter( $direct, static fn( string $drawn ): bool => $drawn !== '' ) === [] );

// The register lets only a vtt of the choice through as captions; the renderer asked for any other file as captions draws the film without a track
$odd = [];

foreach( [ '111111111111', '222222222222', 'aaaaaaaaaaaa', '999999999999' ] as $id )
	$odd[] = Media::componentVideo( $appData, [ 'file' => 'aaaaaaaaaaaa', 'poster' => '', 'captions' => $id, 'title' => '', 'ratio' => '16-9' ], '', [] );

check( 'called with the id of a pdf, a sound, a film or a file nobody has as captions, the renderer draws the film without a track', array_unique( $odd ) === [ $odd[0] ] && str_contains( $odd[0], '<video ' ) === true && str_contains( $odd[0], '<track' ) === false );

// A file that is deleted after a page has named it: the page stands and the player is gone
$without = [ 'key' => 'film', 'name' => 'Filme', 'files' => array_slice( $film['files'], 1 ) ];
videoIndex( $site, [ $without, $other ] );
$deleted = videoGet( $sandbox, '/play' );
check( 'a file that is deleted after a page has named it: the page stands, and the player is not there', $deleted['status'] === 200 && $deleted['body'] === '' && videoGet( $sandbox, '/play', $preview )['body'] === $note( 'no-file' ) );
videoIndex( $site, [ $film, $other ] );

$videoWords = static fn( array $set ): array => array_filter( $set, static fn( string $key ): bool => str_starts_with( $key, '[[/feature/media/video/' ) === true, ARRAY_FILTER_USE_KEY );
check( 'the words of the component are words of the project in both languages, with the same keys, none of them empty: the two sentences',
	array_keys( $videoWords( $words['de_DE'] ) ) === [ '[[/feature/media/video/no-file]]', '[[/feature/media/video/no-film]]' ] && array_keys( $videoWords( $words['de_DE'] ) ) === array_keys( $videoWords( $words['en_US'] ) )
	&& array_filter( array_merge( $videoWords( $words['de_DE'] ), $videoWords( $words['en_US'] ) ), static fn( string $text ): bool => trim( $text ) === '' ) === [] );

echo "\nG. The feature off\n";

\Nino\Features::deactivate( $site, 'media' );
$off = videoGet( $sandbox, '/column' );
$offAll = videoGet( $sandbox, '/all' );
\Nino\Features::activate( $site, 'media' );
$on = videoGet( $sandbox, '/all' );
check( 'with the feature off the page stands and the player is not there - the call is no component, and nothing of the file, the still or the track is drawn; the files stay, and the player is back where the feature is on',
	$off['status'] === 200 && str_contains( $off['body'], 'section-col' ) === true && str_contains( $off['body'], '<video' ) === false && str_contains( $off['body'], '.media' ) === false && $offAll['body'] === ''
	&& is_file( (string) Media::path( $site, $film['files'][0] ) ) === true && $on['body'] !== '' && str_contains( $on['body'], '<track' ) === true );

echo "\n";
ninoDone( $site );
