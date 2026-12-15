<?php
declare(strict_types=1);

/**
 *	Nino
 *	media-blocks-smoke.php		The test of the two blocks of the feature Media that hold a player, media-audio and media-video: each is valid, names
 *														the feature, has the same words in both languages under the same names, keeps its id within the limit of a
 *														block, and a section made from its source with a file chosen draws its player where the block puts it - the
 *														headline before the sound, the sentence after the film. A page is a real request of the site, answered by the
 *														whole of the request of the kernel (\Nino\request()); with the feature off the page stands and the player is not there.
 *
 *	Usage: php features/Media/tests/media-blocks-smoke.php
 *	       NINO_ROOT=../nino php features/Media/tests/media-blocks-smoke.php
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
function blocksSite( string $name, array $pages ): array {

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
function blocksFile( array &$site, string $id, string $name, string|array $title, ?string $bytes = 'sound' ): array {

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
function blocksIndex( array &$site, array $folders ): void {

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
function blocksGet( string $sandbox, string $uri, ?callable $prepare = null ): array {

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


/**
 *	The source of a block as a page holds it: every place for a text of the block (~name) becomes the text of the language, as an attribute, and the
 *	call of the player names a file
 *
 *	@param		array			$block				A block as \Nino\Blocks::get() answers it
 *	@param		string		$locale
 *	@param		string		$call					The call of the player in the source
 *	@param		string		$with					The call with its file
 *
 *	@return 	string
 */
function blocksPage( array $block, string $locale, string $call, string $with ): string {

	$source = str_replace( $call, $with, (string) $block['source'] );

	foreach( $block['texts'][$locale] as $name => $text )
		$source = str_replace( '~'. $name, 'text="'. $text. '"', $source );

	return $source;
}

echo "\nA. The blocks\n";

$pages = [];
$site = blocksSite( 'media-blocks', $pages );
$appData = $site;
\Nino\Html::init( $appData );
\Nino\Features::registerAssets( $appData );
\Nino\Features::registerComponents( $appData );
\Nino\Modules::callModules( $appData, 'init' );
\Nino\Features::registerParts( $appData );
ninoWarnings();

$expect = [
	'media-audio'	=> [ 'call' => '[audio]', 'with' => '[audio file="aaaaaaaaaaaa"]', 'player' => '<audio class="audio-player" controls preload="none" src="/.media/aaaaaaaaaaaa/ton.mp3"></audio>', 'tag' => '<audio' ],
	'media-video'	=> [ 'call' => '[video]', 'with' => '[video file="bbbbbbbbbbbb"]', 'player' => '<video class="video-player" controls playsinline preload="none" src="/.media/bbbbbbbbbbbb/film.mp4" aria-label="Eröffnung"></video>', 'tag' => '<video' ],
];

foreach( $expect as $key => $want ) {

	$block = \Nino\Blocks::get( $appData, $key );

	check( $key. ': the block is valid, names the feature, misses nothing and is not rejected',
		is_array( $block ) === true && in_array( 'media', $block['features'] ?? [], true ) === true && ( $block['missing'] ?? [] ) === [] && \Nino\Blocks::rejected( $appData ) === [] );

	if( is_array( $block ) === false )
		continue;

	$de = (array) json_decode( (string) file_get_contents( $dir. '/blocks/'. $key. '/text/de_DE.json' ), true );
	$en = (array) json_decode( (string) file_get_contents( $dir. '/blocks/'. $key. '/text/en_US.json' ), true );
	check( $key. ': a headline and a sentence, under the same names in German and in English, none empty, and the source reads both as places of its own',
		array_keys( $de ) === [ 'title', 'text' ] && array_keys( $en ) === array_keys( $de ) && array_filter( array_merge( $de, $en ), static fn( mixed $text ): bool => is_string( $text ) === false || trim( $text ) === '' ) === []
		&& array_column( $block['slots'], 'name' ) === [ 'title', 'text' ] && $block['texts']['de_DE'] === $de && $block['texts']['en_US'] === $en );
	check( $key. ': name and description in both languages, an id of the root of at most 32 characters, and the call of the player written once, with no file',
		isset( $block['name']['de_DE'], $block['name']['en_US'], $block['description']['de_DE'], $block['description']['en_US'] ) === true && strlen( (string) $block['id'] ) <= 32
		&& substr_count( (string) $block['source'], $want['call'] ) === 1 && str_contains( (string) $block['source'], 'file=' ) === false );

	foreach( [ 'de_DE', 'en_US' ] as $locale ) {

		$pages = [ 'page' => blocksPage( $block, $locale, $want['call'], $want['with'] ) ];
		$page = blocksSite( 'media-blocks-'. $key. '-'. $locale, $pages );
		blocksIndex( $page, [ [ 'key' => 'ton', 'name' => 'Ton', 'files' => [ blocksFile( $page, 'aaaaaaaaaaaa', 'ton.mp3', 'Hörprobe' ), blocksFile( $page, 'bbbbbbbbbbbb', 'film.mp4', 'Eröffnung', 'film' ) ] ] ] );
		$answer = blocksGet( ninoSandboxDir( $page ), '/page', static function( array &$appData ) use ( $locale ): void { $appData['./nino/locales/current'] = $locale; } );
		$body = $answer['body'];
		$text = $block['texts'][$locale]['text'];
		$title = $block['texts'][$locale]['title'];

		$escape = static fn( string $word ): string => htmlspecialchars( $word, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
		$order = $key === 'media-audio' ? [ $escape( $title ), $escape( $text ), $want['tag'] ] : [ $escape( $title ), $want['tag'], $escape( $text ) ];
		$at = array_map( static fn( string $word ): int|false => strpos( $body, $word ), $order );
		check( $key. ' '. $locale. ': a section made from the block, with a file chosen, draws its three parts in the order of the block: headline, sentence, sound - or headline, film, sentence',
			$answer['status'] === 200 && str_contains( $body, $want['player'] ) === true && $at[0] !== false && $at[1] !== false && $at[2] !== false && $at[0] < $at[1] && $at[1] < $at[2] );

		\Nino\Features::deactivate( $page, 'media' );
		$off = blocksGet( ninoSandboxDir( $page ), '/page', static function( array &$appData ) use ( $locale ): void { $appData['./nino/locales/current'] = $locale; } );
		\Nino\Features::activate( $page, 'media' );
		check( $key. ' '. $locale. ': with the feature off the page stands, the headline is there and no player is',
			$off['status'] === 200 && str_contains( $off['body'], htmlspecialchars( $title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) ) === true && str_contains( $off['body'], '<audio' ) === false && str_contains( $off['body'], '<video' ) === false );
	}
}

echo "\n";
ninoDone( $site );
