<?php
declare(strict_types=1);

/**
 *	Nino features
 *	basis-blocks-smoke.php	Contract test for the blocks of the feature Basis, as \Nino\Blocks reads them:
 *
 *												A. the twelve blocks of basis: listed, within their sizes, written back byte for byte, and drawn with their texts
 *												B. what is told of them where a block is listed: their origin and the label of it, the order of the roots - Basis first, then the
 *													 project, then the other features by key - and the variants two of them name
 *												C. the roots of a block that Basis brings: the three components, each with the side of its page
 *												E. a block whose accordion reads the titles of its entries as places of the block, and the page it makes
 *
 *												What a block is, what makes one fail, what is kept, what a frame reads and how a root is told is tests/blocks-smoke.php, on the blocks
 *												of the test feature.
 *
 *	Usage: php features/Basis/tests/basis-blocks-smoke.php
 *				 NINO_ROOT=../nino php features/Basis/tests/basis-blocks-smoke.php
 */

require __DIR__. '/prepare.php';

// Two features of the project's own that bring blocks: Aaa and Zzz, on where the test says so
foreach( [ 'Aaa' => 'aaa', 'Zzz' => 'zzz' ] as $directory => $key ) {

	mkdir( NINO_FEATURES_DIR. '/'. $directory, 0755, true );
	file_put_contents( NINO_FEATURES_DIR. '/'. $directory. '/'. $directory. ".php", "<?php\ndeclare(strict_types=1);\nnamespace Nino\\Modules {\n\tclass ". $directory. " {\n\t}\n}\n" );
	file_put_contents( NINO_FEATURES_DIR. '/'. $directory. '/feature.php', "<?php\nreturn [ 'key' => '". $key. "', 'name' => '". $directory. "', 'version' => '1.0.0', 'requires' => [ 'basis' ] ];\n" );
}

register_shutdown_function( static function(): void {
	foreach( [ 'Aaa', 'Zzz' ] as $directory )
		\Nino\Filesystem::removeDir( NINO_FEATURES_DIR. '/'. $directory );
} );

require $root. '/tests/harness.php';
require __DIR__. '/support.php';

$ignored = ninoWarnings();
$basisDir = basisUnderTest();

/**
 *	A project with basis on, as \Nino\init() registers it, and the calls the templates of a page make that are no component
 *
 *	@return 	array										$appData
 */
function blocksSite(): array {

	$appData = ninoSandbox( 'blocks' );
	$appData['./nino/filesystem/path'] = $GLOBALS['root'];
	$appData['/nino/modules'] = [ '\\Nino\\Modules\\Basis' ];
	$appData['/nino/html/navs'] = [ 'main', 'footer' ];

	\Nino\Features::registerComponents( $appData );

	foreach( [ 'template', 'assets', 'jstext', 'legal', 'privacy', 'json', 'imagevalues', 'csrf' ] as $shortcode )
		\Nino\Html::addShortcode( $appData, $shortcode, static fn(): string => '', null );

	return $appData;
}

/**
 *	The parts of a block that has nothing against it: a section with a title, a picture behind it and two languages
 *
 *	@return 	array										What \Nino\Blocks::validate() takes
 */
function blocksParts(): array {

	$words = static fn( string $de, string $en ): array => [ 'de_DE' => $de, 'en_US' => $en ];

	return [
		'json'	=> json_encode( [
			'name'				=> $words( 'Probe', 'Probe' ),
			'description'	=> $words( 'Eine Probe', 'A probe' ),
			'category'		=> 'content',
			'rank'				=> 5,
			'images'			=> [ 'background' => [ 'placeholder' => '/nino/placeholder/landscape', 'width' => 800, 'height' => 600, 'label' => $words( 'Bild', 'Picture' ) ] ],
		] ),
		'tpl'		=> "[section-wrap id=\"probe\" image=\"~background\"]\n\t[section-row]\n\t\t[section-col id=\"probe-1\"]\n\t\t\t[section-title ~title]\n\t\t[/section-col]\n\t[/section-row]\n[/section-wrap]",
		'texts'	=> [ 'de_DE' => json_encode( [ '1-title' => 'Titel' ] ), 'en_US' => json_encode( [ '1-title' => 'Title' ] ) ],
	];
}

/**
 *	A block as files in a folder of blocks
 *
 *	@param		string		$dir					The folder of blocks
 *	@param		string		$key
 *	@param		array			$parts				See blocksParts()
 *
 *	@return 	string										The folder of the block
 */
function blocksWrite( string $dir, string $key, array $parts ): string {

	mkdir( $dir. '/'. $key. '/text', 0755, true );
	file_put_contents( $dir. '/'. $key. '/block.json', $parts['json'] );
	file_put_contents( $dir. '/'. $key. '/block.tpl', $parts['tpl'] );

	foreach( $parts['texts'] as $locale => $text )
		file_put_contents( $dir. '/'. $key. '/text/'. $locale. '.json', $text );

	return $dir. '/'. $key;
}

/**
 *	What the next request would do: nothing of the last one is kept in the app data
 *
 *	@param		array 		&$appData			(reference)
 *
 *	@return 	void
 */
function blocksRequest( array &$appData ): void {

	unset( $appData['./nino/blocks/state'], $appData['./nino/blocks/said'], $appData['./nino/blocks/absent'], $appData['./nino/features/all'], $appData['./nino/features/listed'] );
}

/**
 *	A source drawn in a page of the test
 *
 *	@param		array 		&$appData			(reference)
 *	@param		string		$source
 *
 *	@return 	string
 */
function basisLessDraw( array &$appData, string $source ): string {

	return \Nino\Components::render( $appData, \Nino\Markup::parse( $source, \Nino\Components::containers( $appData ) ), [ 'template' => 'page-x' ] );
}

$appData = blocksSite();
$own = ninoSandboxDir( $appData ). '/private/blocks';

// --- A. the blocks of basis ----------------------------------------------------------------------------

echo "\nA. The blocks that basis brings\n";

$all = \Nino\Blocks::all( $appData );
$wanted = [ 'hero-full', 'hero-centered', 'page-header', 'split-image-text', 'text-narrow', 'three-columns', 'list-over-elements', 'table-over-elements', 'jobs-list', 'logo-row', 'header-line', 'footer-columns' ];

check( 'the twelve blocks of basis are listed, all of basis and made of its components, and nothing is refused or said', array_keys( $all ) === array_values( array_filter( $wanted, static fn( string $key ): bool => isset( $all[$key] ) ) )
	&& count( $all ) === 12 && array_unique( array_column( $all, 'origin' ) ) === [ 'basis' ] && array_unique( array_merge( ...array_column( $all, 'features' ) ) ) === [ 'basis' ]
	&& \Nino\Blocks::rejected( $appData ) === [] && ninoWarnings() === [] );
check( 'they are listed by category and rank, the header and the footer last, each with its words in both languages', array_column( $all, 'category' ) === [ 'intro', 'intro', 'intro', 'content', 'content', 'content', 'content', 'content', 'content', 'trust', 'header', 'footer' ]
	&& array_unique( array_map( static fn( array $block ): string => implode( ',', array_keys( $block['name'] ) ), $all ) ) === [ 'hero-full' => 'de_DE,en_US' ] );
check( 'a look the block names is told, with the component that has it', $all['three-columns']['looks'] === [ 'section-col' => [ 'card' ] ] && $all['hero-full']['looks'] === [] );

$bytes = 0;
$tight = true;
$back = true;
$drawn = [];
$buttons = [];
$appData['/nino/http/routes'] = [ 'GET://contact' => [ 'uri' => '/contact' ] ];

foreach( $all as $key => $listed ) {

	$block = \Nino\Blocks::get( $appData, $key );
	$dir = $basisDir. '/blocks/'. $key;
	$source = (string) file_get_contents( $dir. '/block.tpl' );
	$bytes += strlen( $source );
	$tight = $tight && strlen( $source ) <= 2048 && filesize( $dir. '/text/de_DE.json' ) <= 1024 && filesize( $dir. '/text/en_US.json' ) <= 1024;
	$back = $back && $block['source'] === $source && \Nino\Markup::write( $block['tree'], \Nino\Components::containers( $appData ) ) === $source;

	// Put in a page as a tool does: the words of each source under the page and the id of the call that holds it
	$template = 'page-'. $key;
	$lines = [];

	foreach( $block['slots'] as $slot ) {

		$scope = $block['id']. ( $slot['scope'] === '' ? '' : '-'. $slot['scope'] );

		if( $slot['kind'] === 'image' )
			$appData['/nino/html/images']['/template/'. $template. '/'. $scope. '/'. substr( $slot['source'], 1 )] = [ 'label' => 'x', 'width' => 800, 'height' => 600, 'filename' => 'x.jpg', 'alt' => [] ];
		else
			$lines['/template/'. $template. '/'. $scope. '/'. substr( $slot['source'], 1 )] = $block['texts']['de_DE'][$slot['name']];
	}

	\Nino\Html::addFills( $appData, $lines, 'de_DE' );
	$html = \Nino\Components::render( $appData, $block['tree'], [ 'template' => $template ] );
	$drawn[$key] = $html !== '' && ninoWarnings() === [];

	$links = array_column( array_filter( $block['slots'], static fn( array $slot ): bool => $slot['kind'] === 'link' ), 'name' );

	// A text that block.tpl does not read is one a variant reads (the cards of a list of jobs have a button of their own)
	$ofVariants = array_merge( [], ...array_map( static fn( array $variant ): array => array_column( $variant['slots'], 'name' ), array_values( (array) $block['variants'] ) ) );

	foreach( $block['texts']['de_DE'] as $name => $text )
		$drawn[$key] = $drawn[$key] && ( in_array( $name, array_column( $block['slots'], 'name' ), true ) === true ? in_array( $name, $links, true ) === true || str_contains( $html, htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) ) : in_array( $name, $ofVariants, true ) === true );

	$buttons[$key] = [ preg_match_all( '/<(?:a|span) class="button[ "]/', $html ), preg_match_all( '/<a class="button[ "]/', $html ) ];

	$drawn[$key] = $drawn[$key] && ( $block['images'] === [] || str_contains( $html, '<img' ) );
}

check( 'each is at most 2 KB of template and 1 KB of text for a language, and the twelve templates together at most 16 KB', $tight === true && $bytes <= 16384 );
check( 'each is written back byte for byte from its tree, the same text a tool is handed', $back === true );
check( 'each is drawn with its texts and its picture slot as a page that holds it, and says nothing in the log', array_keys( array_filter( $drawn ) ) === $wanted );

check( 'the buttons of the blocks are links whose target is a text of the block, and are links where the page it names is there', array_sum( array_column( $buttons, 0 ) ) === 6 && array_sum( array_column( $buttons, 1 ) ) === 6
	&& preg_match_all( '/<a class="button/', basisLessDraw( $appData, '[button text="x" href="page:/nowhere" /]' ) ) === 0 );

$cards = \Nino\Blocks::get( $appData, 'three-columns' );
check( 'the sources of a block are named by the id above them: the words of the root by their name, those of a call with an id by the part of that id behind the root and the name', array_column( $cards['slots'], 'name' ) === [ 'title', 'text', 'a-title', 'a-text', 'b-title', 'b-text', 'c-title', 'c-text' ]
	&& $cards['slots'][2]['scope'] === 'a' && $cards['slots'][2]['source'] === '~title' && array_keys( $cards['texts'] ) === [ 'de_DE', 'en_US' ] && \Nino\Blocks::get( $appData, 'nobody' ) === null );

// The frames are made of rows and columns as a page is: the register finds nothing against them, nor against the templates of the starter site, and each holds its row
$frames = [];

foreach( [ 'header-line' => 'header-wrap', 'footer-columns' => 'footer-wrap' ] as $frameKey => $frameWrap ) {

	$frame = \Nino\Blocks::get( $appData, $frameKey );
	$starter = (string) file_get_contents( __DIR__. '/fixtures/basis/starter/base/templates/frame-'. ( $frameWrap === 'header-wrap' ? 'header' : 'footer' ). '.tpl' );
	$frames[$frameKey] = [ \Nino\Components::check( $appData, $frame['tree'] ), \Nino\Components::check( $appData, \Nino\Markup::parse( $starter, \Nino\Components::containers( $appData ) ) ),
		str_contains( $frame['source'], '[section-row' ), str_contains( $starter, '[section-row' ) ];
}

// The header of the block stands in direct form: the logo, the menu and header-actions in header-wrap, so that header-actions hidden leaves no column and no gap behind it; the starter site's header and both footers are made of rows
check( 'the header of the block is made of header-logo, header-nav and header-actions straight in header-wrap with no row, the footer of the block and the starter site are made of section-row and section-col, and the register finds nothing against any of the four',
	$frames['header-line'] === [ [], [], false, true ] && $frames['footer-columns'] === [ [], [], true, true ] );
$headerDrawn = \Nino\Components::render( $appData, \Nino\Blocks::get( $appData, 'header-line' )['tree'], [ 'template' => 'page-x' ] );
check( 'the header of the block draws .header-actions under header-wrap, and no section-row', preg_match( '#<header\b[^>]*>.*<div class="header-wrap-inner">.*<div class="header-actions">.*</div>.*</header>#s', $headerDrawn ) === 1 && str_contains( $headerDrawn, 'section-row' ) === false );

// A component of the test that says the root of the context it is drawn in: put into every column of a frame it is asked there, in the columns of the header and of the footer alike
$roots = new \ArrayObject();
\Nino\Components::addComponent( $appData, 'root-echo', [ 'label' => 'Root echo', 'in' => [ 'flow' ], 'offers' => [] ],
	static function( array &$appData, array $args, string $content, array $context ) use ( $roots ): string {
		$roots[] = [ $context['root'], $context['place'] ];
		return '';
	} );

$beside = static function( array $nodes ) use ( &$beside ): array {

	foreach( $nodes as $at => $node ) {

		if( is_array( $node['c'] ?? null ) === true )
			$nodes[$at]['c'] = $beside( $node['c'] );

		if( in_array( $node['n'] ?? '', [ 'section-col', 'header-actions' ], true ) === true )
			$nodes[$at]['c'] = array_merge( (array) ( $nodes[$at]['c'] ?? [] ), [ [ 'n' => 'root-echo', 's' => '', 'a' => [], 'c' => null, 'o' => 0 ] ] );
	}

	return $nodes;
};
$answered = [];

foreach( [ 'header-line' => 'header-wrap', 'footer-columns' => 'footer-wrap' ] as $frameKey => $frameWrap ) {

	$roots->exchangeArray( [] );
	\Nino\Components::render( $appData, $beside( \Nino\Blocks::get( $appData, $frameKey )['tree'] ), [ 'template' => 'page-x' ] );
	$answered[$frameKey] = [ array_unique( array_column( $roots->getArrayCopy(), 0 ) ), array_unique( array_column( $roots->getArrayCopy(), 1 ) ) ];
}

check( 'what is put into the header-actions of the header block is drawn under the root header-wrap and a column of the footer block under footer-wrap, the place being header-actions and the column', $answered === [ 'header-line' => [ [ 'header-wrap' ], [ 'header-actions' ] ], 'footer-columns' => [ [ 'footer-wrap' ], [ 'section-col' ] ] ] );

// --- B. what is told of a block of basis ---------------------------------------------------------------------

echo "\nB. Origin, order of the roots, variants\n";

$features = \Nino\Features::all( $appData );
check( 'a block of basis is listed with the origin basis and the label of its origin: the name of the feature', ( $all['hero-full']['origin'] ?? '' ) === 'basis' && $all['hero-full']['label'] === $features['basis']['name'] );
check( 'the blocks that name variants say them: hero-full has some, and three-columns has none', $all['hero-full']['variants'] !== [] && $all['three-columns']['variants'] === [] && $all['three-columns']['form'] === [] );

// What decides between two blocks of one key: the project, then the features, each after the one it requires - the two of the test require Basis, so Basis stands before them
blocksWrite( NINO_FEATURES_DIR. '/Aaa/blocks', 'hero-full', blocksParts() );
blocksWrite( NINO_FEATURES_DIR. '/Zzz/blocks', 'pricing', blocksParts() );
blocksWrite( $own, 'pricing', blocksParts() );
$appData['/nino/modules'] = [ '\\Nino\\Modules\\Zzz', '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Aaa' ];
blocksRequest( $appData );
$all = \Nino\Blocks::all( $appData );
$rejected = \Nino\Blocks::rejected( $appData );
ninoWarnings();
check( 'the order of the roots is the project, Basis, the other features that require it: a block of the project is not put out by a feature that comes later, and none that requires Basis puts out one of Basis, and what is put out says by whom',
	array_column( \Nino\Blocks::roots( $appData ), 'origin' ) === [ 'project', 'basis', 'aaa', 'zzz' ] && $all['hero-full']['origin'] === 'basis' && $all['pricing']['origin'] === 'project'
	&& str_contains( (string) ( $rejected['aaa/hero-full'] ?? '' ), '"basis"' ) && str_contains( (string) ( $rejected['zzz/pricing'] ?? '' ), '"project"' ) );

$containers = \Nino\Components::containers( $appData );

// The form of block.tpl and each variant of the two blocks: a label in both languages, a template of its own that is block.tpl with the attributes the variant is about - and the same texts and
// the same picture slots, so that a change from one to the other loses nothing
$names = [ 'hero-full' => [ 'image-compact' => [ 'height="100"', 'height="60"' ], 'plain' => [ 'height="100"]', 'height="100" picture="off"]' ] ], 'split-image-text' => [ 'image-right' => [ 'valign="center"]', 'valign="center" reverse="on"]' ] ] ];
$told = true;
$same = true;
$drawn = true;

foreach( $names as $key => $variants ) {

	$basis = \Nino\Blocks::get( $appData, $key );
	$told = $told && array_keys( $basis['variants'] ) === array_keys( $variants ) && $basis['form']['de_DE'] !== '' && $basis['form']['en_US'] !== '';

	foreach( $variants as $name => [ $from, $to ] ) {

		$one = $basis['variants'][$name];
		$told = $told && $one['label']['de_DE'] !== '' && $one['label']['en_US'] !== '' && $one['missing'] === [] && $one['tree'] !== $basis['tree'] && $one['source'] === str_replace( $from, $to, $basis['source'] );
		$same = $same && $one['slots'] === $basis['slots'] && $one['texts'] === $basis['texts'];
		$drawn = $drawn && ( $name !== 'plain' || ( str_contains( \Nino\Markup::write( $one['tree'], $containers ), ' picture="off"' ) === true && str_contains( \Nino\Markup::write( $one['tree'], $containers ), 'image="~background"' ) === true ) );
	}
}

check( 'hero-full and split-image-text name their form and their variants, each variant is block.tpl with its attributes in a template of its own, and the second one is a tree of its own', $told === true && $drawn === true );
check( 'every variant of the two reads the texts and the picture slots block.tpl reads: a change from one to another loses nothing', $same === true );

// --- C. the roots of a block that basis brings -----------------------------------------------------------

echo "\nC. The three roots\n";

$wraps = \Nino\Blocks::wraps( $appData );
ksort( $wraps );
check( 'the roots of a block that the feature Basis says are three, each with its side: the section of a page, the header and the footer', $wraps === [ 'footer-wrap' => 'footer', 'header-wrap' => 'header', 'section-wrap' => 'page' ] );

// --- D. the templates of every feature of the run -------------------------------------------------------

echo "\nD. The templates that a feature puts into a block, a demo or a project\n";

// The templates of every feature in the run, read with the components of all of them registered: a call of a component that
// names the word variant is foreign to the register - the look of a component is look - and a block that writes it is refused; a name
// that is no component of the run comes back unknown and would let the word pass, so it is a finding of its own
$listed = [];

foreach( glob( NINO_FEATURES_DIR. '/*/feature.php' ) ?: [] as $manifest )
	$listed[] = '\\Nino\\Modules\\'. basename( dirname( $manifest ) );

$every = blocksSite();
$every['/nino/modules'] = $listed;
unset( $every['./nino/features/listed'] );
\Nino\Features::registerComponents( $every );

$templates = array_merge( glob( NINO_FEATURES_DIR. '/*/blocks/*/block.tpl' ) ?: [], glob( NINO_FEATURES_DIR. '/*/blocks/*/variants/*.tpl' ) ?: [], glob( NINO_FEATURES_DIR. '/*/groups/*/demo.tpl' ) ?: [], glob( NINO_FEATURES_DIR. '/*/install/templates/*.tpl' ) ?: [] );
$foreign = [];

foreach( $templates as $template ) {

	$notes = [];
	$found = \Nino\Components::check( $every, \Nino\Markup::parse( (string) file_get_contents( $template ), \Nino\Components::containers( $every ), $notes ) );

	foreach( $found as $list )
		foreach( $list as $finding )
			if( ( $finding['code'] === \Nino\Components::CODE_FOREIGN && $finding['detail'] === 'variant' ) || $finding['code'] === \Nino\Components::CODE_UNKNOWN )
				$foreign[] = substr( $template, strlen( NINO_FEATURES_DIR ) + 1 ). ' ('. $finding['code']. ')';
}

$probe = static function( string $attribute ) use ( $every ): int {

	$notes = [];
	$found = \Nino\Components::check( $every, \Nino\Markup::parse( '[section-col '. $attribute. '="card"]x[/section-col]', \Nino\Components::containers( $every ), $notes ) );

	return count( array_filter( $found, static fn( array $list ): bool => in_array( [ 'code' => \Nino\Components::CODE_FOREIGN, 'detail' => 'variant' ], $list, true ) ) );
};

check( 'every block.tpl, variant template, demo.tpl and install template of the run is read, and none of them writes variant on a component or names a component the run lacks'. ( $foreign === [] ? '' : ' - '. implode( ', ', $foreign ) ),
	count( $templates ) > 0 && $foreign === [] && $probe( 'variant' ) === 1 && $probe( 'look' ) === 0 );

// --- E. the accordion in a block -----------------------------------------------------------------------

echo "\nE. The title of an entry as a place of a block\n";

$questions = blocksParts();
$questions['json'] = (string) json_encode( [ 'name' => [ 'de_DE' => 'Fragen', 'en_US' => 'Questions' ], 'description' => [ 'de_DE' => 'Fragen und Antworten', 'en_US' => 'Questions and answers' ], 'category' => 'content', 'rank' => 5 ] );
$questions['tpl'] = '[section-wrap id="faq"][section-row][section-col][accordion][accordion-item title="~q1"][text ~a1][/accordion-item][accordion-item title="~q2"][text ~a2][/accordion-item][/accordion][/section-col][/section-row][/section-wrap]';
$questions['texts'] = [ 'de_DE' => (string) json_encode( [ 'q1' => 'Wie lange?', 'a1' => 'Zwei Wochen.', 'q2' => 'Wie viel?', 'a2' => 'Fragen Sie uns.' ] ), 'en_US' => (string) json_encode( [ 'q1' => 'How long?', 'a1' => 'Two weeks.', 'q2' => 'How much?', 'a2' => 'Ask us.' ] ) ];
blocksWrite( $own, 'questions', $questions );
blocksRequest( $appData );
$faq = \Nino\Blocks::get( $appData, 'questions' );
$rejected = \Nino\Blocks::rejected( $appData );
ninoWarnings();
check( 'a block whose entries read title="~q1" is read: the titles are places of the block, named q1 and q2 like any text of its root, and the block is made of Basis alone',
	$faq !== null && ( $rejected['project/questions'] ?? null ) === null && $faq['missing'] === [] && array_column( $faq['slots'], 'name' ) === [ 'q1', 'a1', 'q2', 'a2' ] && array_unique( array_column( $faq['slots'], 'kind' ) ) === [ 'text' ]
	&& $faq['slots'][0]['source'] === '~q1' && $faq['slots'][0]['scope'] === '' && $faq['features'] === [ 'basis' ] );

$appData['/nino/html/images'] = [];
\Nino\Html::addFills( $appData, [ '/template/page-faq/faq/q1' => 'Wie lange?', '/template/page-faq/faq/a1' => 'Zwei Wochen.', '/template/page-faq/faq/q2' => 'Wie viel?', '/template/page-faq/faq/a2' => 'Fragen Sie uns.' ], 'de_DE' );
$html = \Nino\Components::render( $appData, $faq['tree'], [ 'template' => 'page-faq' ] );
check( 'put in a page, the block draws the texts it was given under the titles: a heading with the title of each entry, and the answer in its body', str_contains( $html, '<h3 class="accordion-item-title">Wie lange?</h3>' ) === true && str_contains( $html, '<h3 class="accordion-item-title">Wie viel?</h3>' ) === true
	&& str_contains( $html, '<div class="accordion-item-body"><div class="text"><p>Zwei Wochen.</p></div></div>' ) === true && ninoWarnings() === [] );

ninoDone( $appData );
