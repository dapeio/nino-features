<?php
declare(strict_types=1);

/**
 *	Nino
 *	media-downloads-smoke.php		The test of the component downloads of the feature Media: its schema and its group, the list a page draws
 *															from a folder - with and without the kind and the size, the title in the language of the page, the file
 *															name where there is no title - and what it draws where there is nothing to list (nothing on the website, a
 *															sentence in the preview of the Builder), what a title that spells a call, a fill, a tag or a quote stays,
 *															the demo of the group, the block, and the feature off. A page is a real request of the site, answered by the
 *															whole of the request of the kernel (\Nino\request()); the address of a link is asked for too.
 *
 *	Usage: php features/Media/tests/media-downloads-smoke.php
 *	       NINO_ROOT=../nino php features/Media/tests/media-downloads-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$dir = dirname( __DIR__ );

use Nino\Modules\Media;

/**
 *	A project with Basis and the feature on, a page of its own for every call the suite draws - the route of a page is a body that is a source - and the
 *	folders of the index: forms (three files: a title in two languages, a title for every language, no title), empty and wild (one file whose title spells
 *	a call, a fill, a tag and quotes)
 *
 *	@param		string		$name
 *
 *	@return 	array											The app data of the sandbox
 */
function downloadsSite( string $name ): array {

	$site = ninoSandbox( $name );
	$sandbox = ninoSandboxDir( $site );
	mkdir( $sandbox. '/private', 0755, true );
	mkdir( $sandbox. '/public', 0755, true );
	\Nino\Features::activate( $site, 'basis' );
	\Nino\Features::activate( $site, 'media' );

	$pages = [
		'list'		=> '[downloads folder="forms"]',
		'first'		=> '[downloads]',
		'looked'		=> '[downloads folder="forms" look="soft"]',
		'plain'		=> '[downloads folder="forms" meta="0"]',
		'empty'		=> '[downloads folder="empty"]',
		'nobody'		=> '[downloads folder="nobody"]',
		'wild'		=> '[downloads folder="wild"]',
		'block'		=> '[section-wrap id="downloads"][section-row][section-col][section-title tag="h2" text="Downloads"][downloads folder="forms"][/section-col][/section-row][/section-wrap]',
	];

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

/** A file of the index, with the bytes it names put on the disk by hand: what an upload leaves, for a test of what is read */
function downloadsFile( array &$site, string $id, string $name, string|array $title, int $size, ?string $bytes = null ): array {

	[ $clean, $ext ] = Media::cleanName( $name );
	$stamp = gmdate( Media::TIME );
	$file = [ 'id' => $id, 'name' => $clean, 'title' => $title, 'ext' => $ext, 'mime' => Media::TYPES[$ext][0], 'size' => $size, 'sha256' => hash( 'sha256', (string) $bytes ), 'rev' => '', 'created' => $stamp, 'modified' => $stamp ];

	if( $bytes !== null ) {
		\Nino\Filesystem::forceDir( $site, Media::BYTES );
		file_put_contents( (string) Media::path( $site, $file ), $bytes );
	}

	return $file;
}

/** What the index holds, written whole */
function downloadsIndex( array &$site, array $folders ): void {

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
function downloadsGet( string $sandbox, string $uri, ?callable $prepare = null ): array {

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

/** The links of a body: href => the text of the link */
$links = static function( string $body ): array {

	preg_match_all( '/<a class="downloads-link" href="([^"]*)">(.*?)<\/a>/su', $body, $found, PREG_SET_ORDER );

	return array_column( $found, 2, 1 );
};

$pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
$docx = (string) ( static function(): string {
	$path = (string) tempnam( sys_get_temp_dir(), 'nino-z' );
	$archive = new ZipArchive();
	$archive->open( $path, ZipArchive::OVERWRITE | ZipArchive::CREATE );
	$archive->addFromString( '[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>' );
	$archive->addFromString( '_rels/.rels', '<Relationships/>' );
	$archive->addFromString( 'word/document.xml', '<w:document/>' );
	$archive->close();
	$bytes = (string) file_get_contents( $path );
	unlink( $path );

	return $bytes;
} )();

$site = downloadsSite( 'media-downloads' );
$sandbox = ninoSandboxDir( $site );

echo "A. The schema, the group and the manifest\n";

$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates, requires Basis, and names no stylesheet and no script for the website: the component carries none',
	is_array( $manifest ) === true && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true && $manifest['requires'] === [ 'basis' ] && isset( $manifest['components'] ) === false
	&& array_filter( (array) ( $manifest['assets'] ?? [] ), static fn( string $asset ): bool => str_ends_with( $asset, '.js' ) === true ) === [] );

$appData = $site;
\Nino\Html::init( $appData );
\Nino\Features::registerAssets( $appData );
\Nino\Features::registerComponents( $appData );
\Nino\Modules::callModules( $appData, 'init' );
\Nino\Features::registerParts( $appData );
ninoWarnings();

check( 'the folders are read without a reason', \Nino\Features::componentProblems( $appData, 'media' ) === [] );
$schema = \Nino\Components::components( $appData )['downloads'] ?? [];
$unlabelled = [];

foreach( $schema['attributes'] ?? [] as $name => $attribute )
	if( isset( $attribute['label']['de_DE'], $attribute['label']['en_US'], $attribute['hint']['de_DE'], $attribute['hint']['en_US'] ) === false )
		$unlabelled[] = $name;

check( 'the component is in the group media, labelled in both languages, with an icon of the table, and may stand in the flow of a column and nowhere else',
	( $schema['group'] ?? '' ) === 'media' && isset( $schema['label']['de_DE'], $schema['label']['en_US'] ) === true && in_array( $schema['icon'] ?? '', \Nino\Components::ICONS, true ) === true
	&& $schema['in'] === [ 'flow' ] && in_array( 'downloads', \Nino\Components::allowed( $appData, 'section-col' ), true ) === true && in_array( 'downloads', \Nino\Components::allowed( $appData, 'section-wrap' ), true ) === false );
check( 'it has two attributes, folder and meta, each labelled and explained in both languages; the folder is a choice of the folders there are, the kind and the size are on',
	array_keys( $schema['attributes'] ?? [] ) === [ 'folder', 'meta' ] && $unlabelled === [] && $schema['attributes']['folder']['type'] === 'choice' && ( (array) include $dir. '/components/downloads/component.php' )['attributes']['folder']['options'] === '\Nino\Modules\Media::folderOptions'
	&& $schema['attributes']['folder']['default'] === '' && $schema['attributes']['meta']['type'] === 'bool' && $schema['attributes']['meta']['default'] === true );
check( 'there is no look but the regular one: the component takes no style', ( $schema['looks'] ?? [] ) === [ 'regular' ] );

$group = \Nino\Components::groups( $appData )['media'] ?? [];
check( 'the group has a standard part, which keeps the rule of mixing, and four tokens: the space between the files, the size of the titles, the space in the audio and the corners of the video',
	( $group['part'] ?? false ) === true && \Nino\Components::partProblems( (string) file_get_contents( $dir. '/groups/media/part/part.css' ), [ 'downloads', 'audio', 'video' ] ) === []
	&& array_map( static fn( array $token ): string => $token['kind'], $group['tokens'] ?? [] ) === [ 'downloads.gap' => 'space', 'downloads.size' => 'text', 'audio.gap' => 'space', 'video.radius' => 'length' ] && ( $group['components'] ?? [] ) === [ 'audio', 'downloads', 'video' ] );
check( 'the part is in the style bundle of the website', str_contains( \Nino\Modules\Assets::stylesheet( $appData, '/.cache/style.css' ), '.downloads-item' ) === true );
check( 'the script bundle of the website holds no file of the feature: the component has no script, and the script of the panel is the workbench\'s',
	array_filter( \Nino\Html::getAssets( $appData, '/.cache/script.js' ), static fn( string $file ): bool => str_starts_with( $file, '/features/Media/' ) === true ) === [] );

echo "\nB. The list a page draws\n";

$forms = [ 'key' => 'forms', 'name' => 'Forms', 'files' => [
	downloadsFile( $site, 'aaaaaaaaaaaa', 'Preisliste.pdf', [ 'de_DE' => 'Preisliste', 'en_US' => 'Price list' ], 245760, $pdf ),
	downloadsFile( $site, 'bbbbbbbbbbbb', 'satzung.docx', 'Satzung', 1258291, $docx ),
	downloadsFile( $site, 'cccccccccccc', 'speisekarte.pdf', '', 100, $pdf ),
	downloadsFile( $site, 'dddddddddddd', 'sprache.pdf', [ 'fr_FR' => 'Langue', 'de_DE' => 'Sprache' ], 1048575, $pdf ),
	downloadsFile( $site, 'ffffffffffff', 'archiv.pdf', [ 'fr_FR' => 'Archive' ], 1536, $pdf ),
] ];
$wildTitle = '<script>alert(1)</script> [csrf] [[/project/company/general/name]] [template /templates/html-header] "q" \'s\' <img src=x onerror=y>';
$wild = [ 'key' => 'wild', 'name' => '<b>Wild</b>', 'files' => [ downloadsFile( $site, 'eeeeeeeeeeee', 'wild.pdf', $wildTitle, 2048, $pdf ) ] ];
$other = [ 'key' => 'empty', 'name' => 'Empty', 'files' => [] ];
downloadsIndex( $site, [ $forms, $other, $wild ] );

$list = downloadsGet( $sandbox, '/list' );
check( 'a page with the call is answered with the list: one row for each file in the order of the folder, each a link to the address of the file and, behind it, its kind and its size',
	$list['status'] === 200 && str_starts_with( $list['body'], '<ul class="downloads">' ) === true && substr_count( $list['body'], '<li class="downloads-item">' ) === 5
	&& str_contains( $list['body'], '<li class="downloads-item"><a class="downloads-link" href="/.media/aaaaaaaaaaaa/preisliste.pdf">Preisliste</a> <span class="downloads-meta">PDF, 240 KB</span></li>' ) === true
	&& str_contains( $list['body'], '<a class="downloads-link" href="/.media/bbbbbbbbbbbb/satzung.docx">Satzung</a> <span class="downloads-meta">DOCX, 1,2 MB</span>' ) === true );
check( 'a size that is not whole in its unit is rounded to whole KB below a MB, with no decimal: 1536 B is 2 KB, in both languages',
	str_contains( $list['body'], '<a class="downloads-link" href="/.media/ffffffffffff/archiv.pdf">Archive</a> <span class="downloads-meta">PDF, 2 KB</span>' ) === true
	&& str_contains( downloadsGet( $sandbox, '/list', $inEnglish )['body'], '>Archive</a> <span class="downloads-meta">PDF, 2 KB</span>' ) === true && Media::sizeLabel( $site, 1536 ) === '2 KB' );
$soft = downloadsGet( $sandbox, '/looked', static function( array &$appData ): void {
	\Nino\Callbacks::registerCallback( $appData, \Nino\Components::LOOKS, static function( array &$appData, array $asked ): array {
		return $asked['name'] === 'downloads' ? [ 'name' => 'downloads', 'looks' => array_merge( $asked['looks'], [ 'soft' ] ), 'standard' => $asked['standard'] ] : $asked;
	} );
} );
check( 'the list is made by the register from the template of the component, so the look a theme brings reaches the list element as a class: downloads--look-soft', str_starts_with( $soft['body'], '<ul class="downloads downloads--look-soft">' ) === true
	&& str_starts_with( $list['body'], '<ul class="downloads">' ) === true );
check( 'the size is written in the separators of the language of the page: whole bytes below a KB, KB below a MB, then MB with one decimal; 1023.99 KB is a MB',
	str_contains( $list['body'], '>PDF, 100 B</span>' ) === true && str_contains( $list['body'], '>PDF, 1 MB</span>' ) === true
	&& str_contains( downloadsGet( $sandbox, '/list', $inEnglish )['body'], '>DOCX, 1.2 MB</span>' ) === true
	&& Media::sizeLabel( $site, 1023 ) === '1023 B' && Media::sizeLabel( $site, 1024 ) === '1 KB' && Media::sizeLabel( $site, 10485760 ) === '10 MB' && Media::sizeLabel( $site, 1024 ** 3 * 3 ) === '3 GB' && Media::sizeLabel( $site, 0 ) === '0 B' );
$plain = downloadsGet( $sandbox, '/plain' );
check( 'with meta off the link stands alone: no kind and no size, the row has the title only', $plain['status'] === 200 && str_contains( $plain['body'], 'downloads-meta' ) === false && substr_count( $plain['body'], '<li class="downloads-item">' ) === 5
	&& str_contains( $plain['body'], '<a class="downloads-link" href="/.media/aaaaaaaaaaaa/preisliste.pdf">Preisliste</a> </li>' ) === true );
check( 'a freshly inserted component, with no folder chosen, draws nothing on the website although the project has folders, and the page stands', downloadsGet( $sandbox, '/first' )['status'] === 200 && downloadsGet( $sandbox, '/first' )['body'] === '' );

$english = downloadsGet( $sandbox, '/list', $inEnglish );
check( 'the title is the one of the language of the page, the site\'s own language where the file has none for it, any language where it has neither, and the name of the file where it has no title',
	$links( $list['body'] ) === [ '/.media/aaaaaaaaaaaa/preisliste.pdf' => 'Preisliste', '/.media/bbbbbbbbbbbb/satzung.docx' => 'Satzung', '/.media/cccccccccccc/speisekarte.pdf' => 'speisekarte.pdf', '/.media/dddddddddddd/sprache.pdf' => 'Sprache', '/.media/ffffffffffff/archiv.pdf' => 'Archive' ]
	&& $links( $english['body'] )['/.media/aaaaaaaaaaaa/preisliste.pdf'] === 'Price list' && $links( $english['body'] )['/.media/bbbbbbbbbbbb/satzung.docx'] === 'Satzung' && $links( $english['body'] )['/.media/ffffffffffff/archiv.pdf'] === 'Archive'
	&& $links( $english['body'] )['/.media/dddddddddddd/sprache.pdf'] === 'Sprache' && $links( $english['body'] )['/.media/cccccccccccc/speisekarte.pdf'] === 'speisekarte.pdf' );

// The links go where the address goes: a pdf is shown, a docx is saved
$hrefs = array_keys( $links( $list['body'] ) );
$pdfAnswer = downloadsGet( $sandbox, $hrefs[0] );
$docxAnswer = downloadsGet( $sandbox, $hrefs[1] );
check( 'a link of the list is the address of its file: followed, the pdf is shown in the browser and the docx is saved',
	$pdfAnswer['status'] === 200 && str_starts_with( (string) $pdfAnswer['header']['Content-Disposition'], 'inline;' ) === true && $docxAnswer['status'] === 200 && str_starts_with( (string) $docxAnswer['header']['Content-Disposition'], 'attachment;' ) === true );

check( 'the list carries no script, no handler and no attribute but the link\'s own', str_contains( $list['body'], '<script' ) === false && preg_match( '/\son[a-z]+=/i', $list['body'] ) !== 1 && str_contains( $list['body'], 'data-' ) === false );


echo "\nC. What a title may spell\n";

$wildPage = downloadsGet( $sandbox, '/wild' );
check( 'a title that spells a script, a call, a fill, a template and a tag stays text, once escaped: nothing of it runs, nothing of it is put in, and the quotes are entities',
	$wildPage['status'] === 200 && str_contains( $wildPage['body'], '<script' ) === false && str_contains( $wildPage['body'], '<img' ) === false
	&& str_contains( $wildPage['body'], '&lt;script&gt;alert(1)&lt;/script&gt; [csrf] [[/project/company/general/name]] [template /templates/html-header] &quot;q&quot; &#039;s&#039; &lt;img src=x onerror=y&gt;' ) === true
	&& substr_count( $wildPage['body'], '<li class="downloads-item">' ) === 1 && str_contains( $wildPage['body'], 'name="csrf"' ) === false );

echo "\nD. Nothing to list\n";

$empty = downloadsGet( $sandbox, '/empty' );
$nobody = downloadsGet( $sandbox, '/nobody' );
check( 'a folder with no file draws nothing on the website, and the page stands', $empty['status'] === 200 && $empty['body'] === '' );
check( 'a call whose folder is gone (a key that is none of the choices) is read as no choice and draws nothing on the website, although other folders are there: it never draws another folder\'s files', $nobody['status'] === 200 && $nobody['body'] === '' );

downloadsIndex( $site, [] );
$noFolders = [ downloadsGet( $sandbox, '/first' ), downloadsGet( $sandbox, '/list' ), downloadsGet( $sandbox, '/nobody' ) ];
check( 'a project with no folder draws nothing for every call, and the page stands', array_filter( $noFolders, static fn( array $answer ): bool => $answer['status'] !== 200 || $answer['body'] !== '' ) === [] );

// The preview of the Builder: a request that holds a draft, which only an account of the workbench can make. A query that only spells a token is none.
// The words are the project's: what the unit of the feature delivers, which the activation has put into the texts of the project
$words = [ 'de_DE' => require $dir. '/install/text/de_DE.php', 'en_US' => require $dir. '/install/text/en_US.php' ];
$preview = static function( array &$appData ): void {
	$appData['./nino/preview/held'] = [ 'kind' => 'builder', 'token' => 'probe' ];
};
$spelled = downloadsGet( $sandbox, '/first?nino-preview=0123456789abcdef0123456789abcdef' );
$sentence = downloadsGet( $sandbox, '/first', $preview );
check( 'in the preview the list that has no folder says so in a sentence of the project\'s words, so that the component is found; on the website, and with a query that only spells a token, there is nothing',
	$spelled['body'] === '' && downloadsGet( $sandbox, '/first' )['body'] === '' && $sentence['body'] === '<p class="downloads-note">'. htmlspecialchars( $words['de_DE']['[[/feature/media/downloads/no-folder]]'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</p>'
	&& str_contains( downloadsGet( $sandbox, '/first', static function( array &$appData ) use ( $preview ): void { $preview( $appData ); $appData['./nino/locales/current'] = 'en_US'; } )['body'], htmlspecialchars( $words['en_US']['[[/feature/media/downloads/no-folder]]'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) ) === true
	&& $words['en_US']['[[/feature/media/downloads/no-folder]]'] !== $words['de_DE']['[[/feature/media/downloads/no-folder]]'] );

downloadsIndex( $site, [ $forms, $other, $wild ] );
$gone = htmlspecialchars( $words['de_DE']['[[/feature/media/downloads/no-folder]]'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
check( 'in the preview a component with no folder chosen, and one whose folder is gone, both say "ohne Ordner" although other folders are there',
	downloadsGet( $sandbox, '/first', $preview )['body'] === '<p class="downloads-note">'. $gone. '</p>' && downloadsGet( $sandbox, '/nobody', $preview )['body'] === '<p class="downloads-note">'. $gone. '</p>' );
$sentence = downloadsGet( $sandbox, '/empty', $preview );
check( 'in the preview a folder with no file says that, and the website does not; a folder with files is drawn as the website draws it',
	$sentence['body'] === '<p class="downloads-note">'. htmlspecialchars( $words['de_DE']['[[/feature/media/downloads/no-files]]'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</p>' && downloadsGet( $sandbox, '/empty' )['body'] === '' && downloadsGet( $sandbox, '/list', $preview )['body'] === $list['body'] );

check( 'the unit delivers exactly these words, in both languages with the same keys and none empty: the two sentences of downloads, the two of audio, the two of video and the word of the link of audio; a key that is added there is a decision of its own',
	array_keys( $words['de_DE'] ) === [ '[[/feature/media/downloads/no-folder]]', '[[/feature/media/downloads/no-files]]', '[[/feature/media/audio/no-file]]', '[[/feature/media/audio/no-sound]]', '[[/feature/media/video/no-file]]', '[[/feature/media/video/no-film]]', '[[/feature/media/audio/download]]' ]
	&& array_keys( $words['de_DE'] ) === array_keys( $words['en_US'] ) && array_filter( array_merge( $words['de_DE'], $words['en_US'] ), static fn( string $text ): bool => trim( $text ) === '' ) === [] );

echo "\nE. The demo of the group and the block\n";

$demo = (string) ( $group['demo'] ?? '' );
check( 'the group has a demo, read without a note, which asks nothing of the project: no fill, no key, no folder, no file', $demo !== '' && str_contains( $demo, '[[' ) === false && str_contains( $demo, 'folder=' ) === false && str_contains( $demo, 'file=' ) === false && str_contains( $demo, '~' ) === false );

$draw = static function( array &$appData, string $source ): string {
	return trim( \Nino\Html::renderSource( $appData, $source, [ 'template' => 'page-home' ] + \Nino\Html::context( $appData ) ) );
};
$lab = $appData;
$lab['./nino/preview/held'] = [ 'kind' => 'theme-lab', 'token' => 'probe' ];
$shown = $draw( $lab, $demo );
check( 'the demo draws a fixed example in the lab, whatever the project has: the same two lists - with their kind and size, then without - and not one file of the project, no link to an address, no script',
	substr_count( $shown, '<ul class="downloads">' ) === 2 && str_contains( $shown, '>Price list</a> <span class="downloads-meta">PDF, 240 KB</span>' ) === true && str_contains( $shown, '>Statutes</a> <span class="downloads-meta">DOCX, 86 KB</span>' ) === true
	&& str_contains( $shown, 'Preisliste' ) === false && str_contains( $shown, '/.media/' ) === false && str_contains( $shown, '<script' ) === false && str_contains( $shown, 'downloads-note' ) === false );
$project = $appData;
check( 'the demo draws the two players of the group with no address, as the browser draws them with none: a sound with its fixed title, a film with the still of the kernel as a data: address and the shape of the standard ratio',
	substr_count( $shown, '<audio class="audio-player" controls preload="none"></audio>' ) === 1 && str_contains( $shown, '<figcaption class="audio-title">'. Media::EXAMPLE_SOUND. '</figcaption>' ) === true
	&& substr_count( $shown, '<figure class="video"><video class="video-player" controls playsinline preload="none" poster="data:' ) === 1 && str_contains( $shown, 'aria-label="'. Media::EXAMPLE_FILM. '"></video>' ) === true
	&& str_contains( $shown, '<video class="video-player" controls playsinline preload="none" src=' ) === false && str_contains( $shown, '<audio class="audio-player" controls preload="none" src=' ) === false && str_contains( $shown, '~' ) === false );
$websiteDemo = $draw( $project, $demo );
check( 'the same demo draws no example on the website: the id of its section means nothing where no draft is held - no list, and no player either, since neither has a file to play', str_contains( $websiteDemo, 'Price list' ) === false && str_contains( $websiteDemo, '<audio' ) === false && str_contains( $websiteDemo, '<video' ) === false );
downloadsIndex( $site, [] );
check( 'the example is there where the project has no folder at all, which is where the lab is first looked at', substr_count( $draw( $lab, $demo ), '<li class="downloads-item">' ) === 6 );
downloadsIndex( $site, [ $forms, $other, $wild ] );

$block = \Nino\Blocks::get( $appData, 'media-downloads' );
check( 'the block is valid, names the feature, misses nothing, and has a headline and a sentence in both languages',
	is_array( $block ) === true && in_array( 'media', $block['features'] ?? [], true ) === true && ( $block['missing'] ?? [] ) === [] && \Nino\Blocks::rejected( $appData ) === []
	&& array_keys( (array) json_decode( (string) file_get_contents( $dir. '/blocks/media-downloads/text/de_DE.json' ), true ) ) === [ 'title', 'text' ]
	&& array_keys( (array) json_decode( (string) file_get_contents( $dir. '/blocks/media-downloads/text/en_US.json' ), true ) ) === [ 'title', 'text' ] );
$inBlock = downloadsGet( $sandbox, '/block' );
check( 'a section made like the block, with the call, draws the list in its column', $inBlock['status'] === 200 && str_contains( $inBlock['body'], '<div class="section-col"><h2 class="section-title">Downloads</h2><ul class="downloads">' ) === true );

echo "\nF. The feature off\n";

\Nino\Features::deactivate( $site, 'media' );
$off = downloadsGet( $sandbox, '/list' );
$offHome = downloadsGet( $sandbox, '/block' );
\Nino\Features::activate( $site, 'media' );
$on = downloadsGet( $sandbox, '/list' );
check( 'with the feature off the page stands and the list is not there - the call is no component, and nothing of the folder is drawn; the files stay, and the list is back where the feature is on',
	$off['status'] === 200 && str_contains( $off['body'], 'downloads-item' ) === false && str_contains( $off['body'], '.media' ) === false && $offHome['status'] === 200 && str_contains( $offHome['body'], 'section-col' ) === true
	&& str_contains( $offHome['body'], 'downloads-item' ) === false && is_file( (string) Media::path( $site, $forms['files'][0] ) ) === true && $on === $list );

echo "\n";
ninoDone( $site );
