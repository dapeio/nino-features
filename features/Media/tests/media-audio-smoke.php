<?php
declare(strict_types=1);

/**
 *	Nino
 *	media-audio-smoke.php			The test of the component audio of the feature Media: its schema and its group, the choice of the files it offers
 *														(sound by the extension, the folder before the name), the player a page draws - the controls of the browser, no
 *														autoplay, no loop, no muted whatever the call says - its title in the language of the page, the link that saves the
 *														file, what it draws where there is nothing to play (nothing on the website, a sentence in the preview of the Builder),
 *														what a title that spells a call, a fill, a tag or a quote stays, the part of the group and the feature off. A page is a
 *														real request of the site, answered by the whole of the request of the kernel (\Nino\request()).
 *
 *	Usage: php features/Media/tests/media-audio-smoke.php
 *	       NINO_ROOT=../nino php features/Media/tests/media-audio-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$dir = dirname( __DIR__ );
// The word of the link in both languages, read from the unit's own files: what a page draws is compared with it
$download = [ 'de_DE' => ( require __DIR__. '/../install/text/de_DE.php' )['[[/feature/media/audio/download]]'], 'en_US' => ( require __DIR__. '/../install/text/en_US.php' )['[[/feature/media/audio/download]]'] ];

use Nino\Modules\Media;

/**
 *	A project with Basis and the feature on and a page of its own for every call the suite draws - the route of a page is a body that is a source
 *
 *	@param		string		$name
 *	@param		array			$pages				word => source
 *
 *	@return 	array											The app data of the sandbox
 */
function audioSite( string $name, array $pages ): array {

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
function audioFile( array &$site, string $id, string $name, string|array $title, ?string $bytes = 'sound' ): array {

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
function audioIndex( array &$site, array $folders ): void {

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
function audioGet( string $sandbox, string $uri, ?callable $prepare = null ): array {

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
$wildCall = '<script>alert(1)</script> [audio file=&quot;aaaaaaaaaaaa&quot;] [downloads folder=&quot;x&quot;] &quot;q&quot; <img src=x onerror=y>';

$pages = [
	'play'			=> '[audio file="aaaaaaaaaaaa"]',
	'plain'			=> '[audio file="bbbbbbbbbbbb"]',
	'named'			=> '[audio file="cccccccccccc"]',
	'native'		=> '[audio file="dddddddddddd"]',
	'wild'			=> '[audio file="eeeeeeeeeeee"]',
	'called'		=> '[audio file="aaaaaaaaaaaa" title="Mein Titel"]',
	'wildcall'	=> '[audio file="aaaaaaaaaaaa" title="'. $wildCall. '"]',
	'linked'		=> '[audio file="aaaaaaaaaaaa" link="1"]',
	'unlinked'	=> '[audio file="aaaaaaaaaaaa" link="0"]',
	'forced'		=> '[audio file="aaaaaaaaaaaa" autoplay="1" loop="1" muted="1" controls="0" preload="auto"]',
	'bare'			=> '[audio file="aaaaaaaaaaaa" autoplay loop muted]',
	'two'				=> '[audio file="aaaaaaaaaaaa"][audio file="bbbbbbbbbbbb" link="1"]',
	'digits'		=> '[audio file="555555555555"]',
	'looked'		=> '[audio file="aaaaaaaaaaaa" look="soft"]',
	'none'			=> '[audio]',
	'document'	=> '[audio file="111111111111"]',
	'film'			=> '[audio file="222222222222"]',
	'webm'			=> '[audio file="444444444444"]',
	'captions'	=> '[audio file="333333333333"]',
	'deleted'		=> '[audio file="999999999999"]',
	'junk'			=> '[audio file="x y&quot;"]',
	'gone'			=> '[audio file="ffffffffffff"]',
	'column'		=> '[section-wrap id="sound"][section-row][section-col][section-title tag="h2" text="Sound"][audio file="aaaaaaaaaaaa" link="1"][/section-col][/section-row][/section-wrap]',
];

$site = audioSite( 'media-audio', $pages );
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
$schema = \Nino\Components::components( $appData )['audio'] ?? [];
$declared = (array) include $dir. '/components/audio/component.php';
$unlabelled = [];

foreach( $schema['attributes'] ?? [] as $name => $attribute )
	if( isset( $attribute['label']['de_DE'], $attribute['label']['en_US'], $attribute['hint']['de_DE'], $attribute['hint']['en_US'] ) === false )
		$unlabelled[] = $name;

check( 'the component is in the group media, labelled in both languages, with an icon of the table, draws no source and may stand in the flow of a column and nowhere else',
	( $schema['group'] ?? '' ) === 'media' && ( $schema['label'] ?? [] ) === [ 'de_DE' => 'Audio', 'en_US' => 'Audio' ] && ( $schema['icon'] ?? '' ) === 'music' && in_array( 'music', \Nino\Components::ICONS, true ) === true
	&& $schema['in'] === [ 'flow' ] && ( $schema['source'] ?? '' ) === 'none' && in_array( 'audio', \Nino\Components::allowed( $appData, 'section-col' ), true ) === true && in_array( 'audio', \Nino\Components::allowed( $appData, 'section-wrap' ), true ) === false );
check( 'it has three attributes, file, title and link, each labelled and explained in both languages; there is none for autoplay, loop, muted or controls, and no look but the regular one',
	array_keys( $schema['attributes'] ?? [] ) === [ 'file', 'title', 'link' ] && $unlabelled === [] && ( $schema['looks'] ?? [] ) === [ 'regular' ] );
check( 'the file is a choice of the sound files there are, with no choice as the default and no class of its own; the title is a text, empty by default; the link is a switch, off by default',
	$schema['attributes']['file']['type'] === 'choice' && $declared['attributes']['file']['options'] === '\Nino\Modules\Media::audioOptions' && $schema['attributes']['file']['default'] === '' && $declared['attributes']['file']['class'] === false
	&& $schema['attributes']['title']['type'] === 'text' && $schema['attributes']['title']['default'] === '' && $schema['attributes']['link']['type'] === 'bool' && $schema['attributes']['link']['default'] === false );

$group = \Nino\Components::groups( $appData )['media'] ?? [];
$css = (string) file_get_contents( $dir. '/groups/media/part/part.css' );
check( 'the group has the token of the space between the player, the title and the link, of the kind space, and its part says it in :root',
	( $group['tokens']['audio.gap']['kind'] ?? '' ) === 'space' && ( $group['tokens']['audio.gap']['token'] ?? '' ) === '--audio-gap' && isset( $group['tokens']['audio.gap']['label']['de_DE'], $group['tokens']['audio.gap']['label']['en_US'] ) === true
	&& preg_match( '/:root\s*\{[^}]*--audio-gap:\s*var\(--page-space-\d\);/', $css ) === 1 );
check( 'the part keeps the rule of mixing and holds the player to the width of its column: the figure and the player are as wide as the column, which a player without a width is not',
	\Nino\Components::partProblems( $css, [ 'downloads', 'audio', 'video' ] ) === [] && preg_match( '/^\.audio\s*\{[^}]*\swidth:\s*100%/m', $css ) === 1 && preg_match( '/^\.audio-player\s*\{[^}]*\swidth:\s*100%/m', $css ) === 1 );

// The line is stricter than partProblems(): no element selector and no attribute selector, only the classes of the components - measured: figure.audio, .audio audio and .audio-player[controls] pass partProblems()
$plain = (string) preg_replace( '~/\*.*?\*/~s', '', $css );
preg_match_all( '~@media\s*([^{]+)\{~', $plain, $queries );
$plain = (string) preg_replace( '~@media[^{]+\{~', '', $plain );
preg_match_all( '~([^{}]+)\{~', $plain, $found );
$loose = [];

foreach( $found[1] as $list )
	foreach( explode( ',', $list ) as $selector )
		if( preg_match( '/^(?::root|\.[a-z0-9]+(?:-{1,2}[a-z0-9]+)*(?::[a-z-]+)?)$/', trim( $selector ) ) !== 1 )
			$loose[] = trim( $selector );

$wrong = array_values( array_filter( array_map( 'trim', $queries[1] ), static fn( string $query ): bool => preg_match( '/^\(min-width:\s*(?:640|768|1024|1280)px\)$|^\(prefers-reduced-motion:\s*reduce\)$/', $query ) !== 1 ) );
check( 'every selector of the part is a class of its components or :root, with at most a state: no element and no attribute selector; every width it asks for is one of the four thresholds, from a width', $loose === [] && $wrong === [] && count( $found[1] ) > 8,
	json_encode( [ $loose, $wrong ] ) );
check( 'the part is in the style bundle of the website', str_contains( \Nino\Modules\Assets::stylesheet( $appData, '/.cache/style.css' ), '.audio-player' ) === true );
check( 'the script bundle of the website holds no file of the feature: the component has no script',
	array_filter( \Nino\Html::getAssets( $appData, '/.cache/script.js' ), static fn( string $file ): bool => str_starts_with( $file, '/features/Media/' ) === true ) === [] );

echo "\nB. The files the choice offers\n";

$pdf = "%PDF-1.4\n%%EOF\n";
$sound = [ 'key' => 'sound', 'name' => 'Hörproben', 'files' => [
	audioFile( $site, 'aaaaaaaaaaaa', 'ton.mp3', [ 'de_DE' => 'Hörprobe', 'en_US' => 'Sample' ] ),
	audioFile( $site, 'bbbbbbbbbbbb', 'lied.m4a', 'Lied' ),
	audioFile( $site, 'cccccccccccc', 'interview.ogg', '' ),
	audioFile( $site, 'dddddddddddd', 'stimme.opus', [ 'fr_FR' => 'Voix', 'de_DE' => 'Stimme' ] ),
	audioFile( $site, 'eeeeeeeeeeee', 'wild.wav', $wildTitle ),
	audioFile( $site, 'ffffffffffff', 'fehlt.flac', 'Fehlt', null ),
] ];
$other = [ 'key' => 'more', 'name' => '', 'files' => [
	audioFile( $site, '111111111111', 'preisliste.pdf', 'Preisliste', $pdf ),
	audioFile( $site, '222222222222', 'film.mp4', 'Film' ),
	audioFile( $site, '333333333333', 'untertitel.vtt', 'Untertitel', "WEBVTT\n" ),
	audioFile( $site, '444444444444', 'film.webm', 'Webm' ),
	audioFile( $site, '555555555555', 'klang.aac', 'Klang' ),
	audioFile( $site, '666666666666', 'musik.m4v', 'Musik' ),
] ];
audioIndex( $site, [ $sound, $other ] );

$options = Media::audioOptions( $site, 'file' );
check( 'the choice has no file first and as its only entry in both languages, then every file whose extension is sound - mp3, m4a, ogg, opus, wav, flac, aac - by its id, in the order of the folders and of the files in them',
	array_map( 'strval', array_keys( $options ) ) === [ '', 'aaaaaaaaaaaa', 'bbbbbbbbbbbb', 'cccccccccccc', 'dddddddddddd', 'eeeeeeeeeeee', 'ffffffffffff', '555555555555' ] && $options[''] === [ 'de_DE' => 'Keine Datei', 'en_US' => 'No file' ] );
check( 'a label is the name of the folder, a slash and the file name; a folder with no name is its key',
	$options['aaaaaaaaaaaa'] === 'Hörproben / ton.mp3' && $options['dddddddddddd'] === 'Hörproben / stimme.opus' && $options['555555555555'] === 'more / klang.aac' );
check( 'the choice names no document (pdf, vtt), and no film - mp4, m4v and a webm, which finfo may call sound, are film by their extension',
	array_intersect( array_keys( $options ), [ '111111111111', '222222222222', '333333333333', '444444444444', '666666666666' ] ) === [] );
audioIndex( $site, [] );
check( 'a project with no file offers the empty choice alone', array_keys( Media::audioOptions( $site, 'file' ) ) === [ '' ] );
audioIndex( $site, [ $sound, $other ] );

echo "\nC. The player a page draws\n";

$player = static fn( string $name, string $title, string $more = '' ): string => '<figure class="audio"><figcaption class="audio-title">'. $title. '</figcaption><audio class="audio-player" controls preload="none" src="/.media/'. $name. '"></audio>'. $more. '</figure>';

$play = audioGet( $sandbox, '/play' );
check( 'a page with the call is answered with a figure that holds the title above the player of the browser - with its controls, preload none and the address of the file - and nothing else',
	$play['status'] === 200 && $play['body'] === $player( 'aaaaaaaaaaaa/ton.mp3', 'Hörprobe' ) );
check( 'the player has the controls of the browser and no script: no handler, no script, no data attribute, no track and no poster', str_contains( $play['body'], '<script' ) === false && preg_match( '/\son[a-z]+=/i', $play['body'] ) !== 1 && str_contains( $play['body'], 'data-' ) === false
	&& str_contains( $play['body'], '<track' ) === false && str_contains( $play['body'], 'poster' ) === false && substr_count( $play['body'], ' controls ' ) === 1 );

$forced = audioGet( $sandbox, '/forced' );
$bare = audioGet( $sandbox, '/bare' );
check( 'whatever the call says - autoplay, loop and muted as words or as 1, controls off, preload auto - the player is the same: controls, preload none, and none of the three that start, repeat or silence it',
	$forced['body'] === $play['body'] && $bare['body'] === $play['body'] && preg_match( '/autoplay|loop|muted/i', $forced['body']. $bare['body'] ) !== 1 );

$english = audioGet( $sandbox, '/play', $inEnglish );
check( 'the title of the file is the one of the language of the page; where the file has none for it, the site\'s own language; where it has neither, any; and the file name where it has no title',
	str_contains( $play['body'], '>Hörprobe</figcaption>' ) === true && str_contains( $english['body'], '>Sample</figcaption>' ) === true
	&& str_contains( audioGet( $sandbox, '/plain', $inEnglish )['body'], '>Lied</figcaption>' ) === true && str_contains( audioGet( $sandbox, '/native', $inEnglish )['body'], '>Stimme</figcaption>' ) === true
	&& str_contains( audioGet( $sandbox, '/named' )['body'], '>interview.ogg</figcaption>' ) === true && str_contains( audioGet( $sandbox, '/named', $inEnglish )['body'], '>interview.ogg</figcaption>' ) === true );
check( 'a title written in the call is the title, in every language', audioGet( $sandbox, '/called' )['body'] === $player( 'aaaaaaaaaaaa/ton.mp3', 'Mein Titel' ) && audioGet( $sandbox, '/called', $inEnglish )['body'] === $player( 'aaaaaaaaaaaa/ton.mp3', 'Mein Titel' ) );

// An id of twelve digits is a number to php, and an array key of it is an int: the register reads the keys as strings, and the player is there
check( 'a file whose id is twelve digits and no letter is a choice like any other and plays', audioGet( $sandbox, '/digits' )['body'] === $player( '555555555555/klang.aac', 'Klang' ) );

$linked = audioGet( $sandbox, '/linked' );
$unlinked = audioGet( $sandbox, '/unlinked' );
check( 'with the link on a link stands last, after the title and the player - in the words of the language of the page - to the address of the file with ?download=1; with it off, and without the word, there is none',
	$linked['body'] === $player( 'aaaaaaaaaaaa/ton.mp3', 'Hörprobe', '<p class="audio-link"><a class="audio-download" href="/.media/aaaaaaaaaaaa/ton.mp3?download=1">'. htmlspecialchars( $download['de_DE'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</a></p>' )
	&& str_contains( audioGet( $sandbox, '/linked', $inEnglish )['body'], '>'. htmlspecialchars( $download['en_US'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</a>' ) === true && $download['de_DE'] !== $download['en_US'] && $unlinked['body'] === $play['body'] && str_contains( $play['body'], 'audio-link' ) === false );
check( 'the address of the player is the file, played in the browser, and the address of the link saves it',
	( $played = audioGet( $sandbox, '/.media/aaaaaaaaaaaa/ton.mp3' ) )['status'] === 200 && str_starts_with( (string) $played['header']['Content-Disposition'], 'inline;' ) === true
	&& ( $saved = audioGet( $sandbox, '/.media/aaaaaaaaaaaa/ton.mp3?download=1' ) )['status'] === 200 && str_starts_with( (string) $saved['header']['Content-Disposition'], 'attachment;' ) === true );
check( 'a page with two players has two figures, one link where one asks for it', substr_count( audioGet( $sandbox, '/two' )['body'], '<figure class="audio">' ) === 2 && substr_count( audioGet( $sandbox, '/two' )['body'], 'audio-link' ) === 1 );

$soft = audioGet( $sandbox, '/looked', static function( array &$appData ): void {
	\Nino\Callbacks::registerCallback( $appData, \Nino\Components::LOOKS, static function( array &$appData, array $asked ): array {
		return $asked['name'] === 'audio' ? [ 'name' => 'audio', 'looks' => array_merge( $asked['looks'], [ 'soft' ] ), 'standard' => $asked['standard'] ] : $asked;
	} );
} );
check( 'the figure is made by the register from the template of the component, so the look a theme brings reaches it as a class: audio--look-soft', str_starts_with( $soft['body'], '<figure class="audio audio--look-soft">' ) === true );
$column = audioGet( $sandbox, '/column' );
check( 'in a column the figure stands beside the title of the section', $column['status'] === 200 && str_contains( $column['body'], '<div class="section-col"><h2 class="section-title">Sound</h2><figure class="audio">' ) === true );

echo "\nD. What a title may spell\n";

$wild = audioGet( $sandbox, '/wild' );
$escaped = '&lt;script&gt;alert(1)&lt;/script&gt; [csrf] [[/project/company/general/name]] [template /templates/html-header] &quot;q&quot; &#039;s&#039; &lt;img src=x onerror=y&gt;';
check( 'the title of a file that spells a script, a call, a fill, a template and a tag stays text, once escaped: nothing of it runs, nothing of it is put in, and the quotes are entities',
	$wild['status'] === 200 && $wild['body'] === $player( 'eeeeeeeeeeee/wild.wav', $escaped ) && str_contains( $wild['body'], 'name="csrf"' ) === false );
$call = audioGet( $sandbox, '/wildcall' );
check( 'a title written in the call that spells a script, two calls of components, a quote and a tag is text as well: the tags and the quotes are entities, the calls are not run, and the page has no second player and no list',
	$call['status'] === 200 && $call['body'] === $player( 'aaaaaaaaaaaa/ton.mp3', '&lt;script&gt;alert(1)&lt;/script&gt; [audio file=&quot;aaaaaaaaaaaa&quot;] [downloads folder=&quot;x&quot;] &quot;q&quot; &lt;img src=x onerror=y&gt;' ) );

echo "\nE. Nothing to play\n";

$cases = [ 'none' => 'no choice', 'document' => 'a pdf', 'film' => 'a film', 'webm' => 'a webm', 'captions' => 'a vtt', 'deleted' => 'an id nobody has', 'junk' => 'a value that is no id', 'gone' => 'a file whose bytes are gone' ];
$empty = [];

foreach( $cases as $word => $what )
	if( ( $answer = audioGet( $sandbox, '/'. $word ) )['status'] !== 200 || $answer['body'] !== '' )
		$empty[] = $word;

check( 'with no choice, with a pdf, a film, a webm or a vtt chosen, with an id nobody has, with a value that is no id and with a file whose bytes are gone the website draws nothing, and the page stands', $empty === [], implode( ' ', $empty ) );

$words = [ 'de_DE' => require $dir. '/install/text/de_DE.php', 'en_US' => require $dir. '/install/text/en_US.php' ];
$note = static fn( string $word, string $locale = 'de_DE' ): string => '<p class="downloads-note">'. htmlspecialchars( $words[$locale]['[[/feature/media/audio/'. $word. ']]'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</p>';
$wrongPreview = [];

foreach( [ 'none' => 'no-file', 'document' => 'no-file', 'film' => 'no-file', 'webm' => 'no-file', 'captions' => 'no-file', 'deleted' => 'no-file', 'junk' => 'no-file', 'gone' => 'no-sound' ] as $word => $sentence )
	if( audioGet( $sandbox, '/'. $word, $preview )['body'] !== $note( $sentence ) )
		$wrongPreview[] = $word;

check( 'in the preview of the Builder each of them says so in a sentence of the project\'s words, so that the component is found and mended: no file for a call that has no sound file chosen, whatever is in its place; no sound for a file whose bytes are gone',
	$wrongPreview === [], implode( ' ', $wrongPreview ) );
check( 'the sentences are in the language of the page, and a query that only spells a token of a preview is none',
	audioGet( $sandbox, '/none', static function( array &$appData ) use ( $preview ): void { $preview( $appData ); $appData['./nino/locales/current'] = 'en_US'; } )['body'] === $note( 'no-file', 'en_US' )
	&& audioGet( $sandbox, '/gone?nino-preview=0123456789abcdef0123456789abcdef' )['body'] === '' );
check( 'in the preview a file that plays is drawn as the website draws it', audioGet( $sandbox, '/play', $preview )['body'] === $play['body'] );

// The renderer asked for a file the register would not have handed it: it draws nothing for it as well, whatever the register did
$direct = [];

foreach( [ '111111111111', '222222222222', '333333333333', '999999999999', 'ffffffffffff' ] as $id )
	$direct[] = Media::componentAudio( $appData, [ 'file' => $id, 'title' => '', 'link' => '1' ], '', [] );

check( 'called with the id of a pdf, a film, a vtt, a file nobody has or a file whose bytes are gone, the renderer draws nothing on the website', array_filter( $direct, static fn( string $drawn ): bool => $drawn !== '' ) === [] );

// A file that is deleted after a page has named it: the page stands and the player is gone
$without = [ 'key' => 'sound', 'name' => 'Hörproben', 'files' => array_slice( $sound['files'], 1 ) ];
audioIndex( $site, [ $without, $other ] );
$deleted = audioGet( $sandbox, '/play' );
check( 'a file that is deleted after a page has named it: the page stands, and the player is not there', $deleted['status'] === 200 && $deleted['body'] === '' && audioGet( $sandbox, '/play', $preview )['body'] === $note( 'no-file' ) );
audioIndex( $site, [ $sound, $other ] );

$audioWords = static fn( array $set ): array => array_filter( $set, static fn( string $key ): bool => str_starts_with( $key, '[[/feature/media/audio/' ) === true, ARRAY_FILTER_USE_KEY );
check( 'the words of the component are words of the project in both languages, with the same keys, none of them empty: the two sentences and the word of the link',
	array_keys( $audioWords( $words['de_DE'] ) ) === [ '[[/feature/media/audio/no-file]]', '[[/feature/media/audio/no-sound]]', '[[/feature/media/audio/download]]' ] && array_keys( $audioWords( $words['de_DE'] ) ) === array_keys( $audioWords( $words['en_US'] ) )
	&& array_filter( array_merge( $audioWords( $words['de_DE'] ), $audioWords( $words['en_US'] ) ), static fn( string $text ): bool => trim( $text ) === '' ) === [] );

echo "\nF. The feature off\n";

\Nino\Features::deactivate( $site, 'media' );
$off = audioGet( $sandbox, '/column' );
$offLinked = audioGet( $sandbox, '/linked' );
\Nino\Features::activate( $site, 'media' );
$on = audioGet( $sandbox, '/linked' );
check( 'with the feature off the page stands and the player is not there - the call is no component, and nothing of the file is drawn; the files stay, and the player is back where the feature is on',
	$off['status'] === 200 && str_contains( $off['body'], 'section-col' ) === true && str_contains( $off['body'], '<audio' ) === false && str_contains( $off['body'], '.media' ) === false && $offLinked['body'] === ''
	&& is_file( (string) Media::path( $site, $sound['files'][0] ) ) === true && $on === $linked );

echo "\n";
ninoDone( $site );
