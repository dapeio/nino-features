<?php
declare(strict_types=1);

// The test of the feature Posts: structure and behaviour, one pin each - the sections, the two routes and their
// limits, what is published, the four components, the two pages, the hooks of Seo and Search against the real
// features. php features/Posts/tests/posts-smoke.php
$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

/*	The features of this run are a copy of the folder, without the tests: the end of the suite removes Posts from a project, and that deletes the directory
	it was switched on from - which has to be none of this repository's	*/
if( defined( 'NINO_FEATURES_DIR' ) === false ) {

	$copy = sys_get_temp_dir(). '/nino-posts-features-'. bin2hex( random_bytes( 6 ) );
	mkdir( $copy, 0755, true );

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( dirname( __DIR__, 2 ), \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::SELF_FIRST ) as $entry ) {

		$relative = substr( (string) $entry, strlen( dirname( __DIR__, 2 ) ) + 1 );

		if( preg_match( '#^[^/]+/tests(/|$)#', $relative ) === 1 )
			continue;

		if( $entry->isDir() === true )
			mkdir( $copy. '/'. $relative, 0755, true );
		else
			copy( (string) $entry, $copy. '/'. $relative );
	}

	define( 'NINO_FEATURES_DIR', $copy );
}

require $root. '/tests/harness.php';

if( isset( $copy ) === true )
	register_shutdown_function( static fn() => \Nino\Filesystem::removeDir( $copy ) );

$dir = dirname( __DIR__ );
$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates and is written for this kernel, with no component of the old kind', is_array( $manifest ) === true && $manifest['key'] === 'posts'
	&& \Nino\Features::satisfies( (string) $manifest['nino'] ) === true && isset( $manifest['components'] ) === false && isset( $manifest['stacks'] ) === false && $manifest['version'] === '2.1.0' );
check( 'the sections file is declared under data and the posts are not: they are elements a backup carries already',
	$manifest['data'] === [ \Nino\Modules\Posts\Sections::PATH ] );

$appData = ninoSandbox( 'posts' );
$appData['./nino/filesystem/path'] = $root;
$sections = \Nino\Modules\Posts\Sections::class;

// What a section is normalised to: the gate every string passes that ends up in a route, a path or a query
$notes = [];
check( 'an empty section is the defaults and says nothing', $sections::normalizeSection( 'blog', [], $notes ) === $sections::DEFAULTS && $notes === [] );
$refused = $sections::normalizeSection( 'blog', [ 'type' => '../../etc', 'path' => '../secrets', 'post' => '/templates/../../config', 'date' => 'a field' ], $notes );
check( 'a type, a path or a template that could climb out never becomes one, and a field name that is none is nothing',
	$refused['type'] === '/posts' && $refused['path'] === 'blog' && $refused['post'] === '/templates/page-post' && $refused['date'] === '' && count( $notes ) === 3 );
$notes = [];
$many = $sections::normalize( [ 'sections' => [ 'blog' => [ 'path' => 'blog' ], 'news' => [ 'type' => '/news', 'path' => 'blog' ], 'Not A Key' => [ 'path' => 'nope' ] ] ], $notes );
check( 'two sections may not share a path and a key that is no slug is no section', array_keys( $many ) === [ 'blog' ] && count( $notes ) === 2 );
$held = $sections::normalizeSection( 'blog', [ 'perPage' => 999, 'sort' => '-date,title' ] );
check( 'the page size is held to what a page can be', $held['perPage'] === $sections::MAX_PER_PAGE && $held['sort'] === '-date,title' );

check( 'Basis, Seo, Search and the feature are switched on', \Nino\Features::activate( $appData, 'basis' ) === true && \Nino\Features::activate( $appData, 'seo' ) === true
	&& \Nino\Features::activate( $appData, 'search' ) === true && \Nino\Features::activate( $appData, 'posts' ) === true );
check( 'the unit brought the element type, the two pages and the words of the list page',
	\Nino\Filesystem::fileExists( $appData, '/elements/posts.php' ) === true && \Nino\Filesystem::fileExists( $appData, '/templates/page-posts.tpl' ) === true
	&& \Nino\Filesystem::fileExists( $appData, '/templates/page-post.tpl' ) === true && \Nino\Html::renderTextfill( $appData, '/template/page-posts/intro/title' ) !== '' );

// A file of the 1.x format is read as it is
\Nino\Filesystem::putFileContent( $appData, $sections::PATH, [ 'sections' => [ 'blog' => [ 'type' => '/posts', 'path' => 'blog', 'perPage' => 2 ] ] ] );

$text = [ 'type' => 'string', 'locale' => true ];
// Every date is counted from today, so that the suite holds on any day: a post is published once its day has come
$ago = static fn( int $days ): string => date( 'Y-m-d', time() - 86400 * $days );
$ahead = static fn( int $days ): string => date( 'Y-m-d', time() + 86400 * $days );
// The type has a field named url and a field named image-alt of its own: neither may be read by what the section computes
$model = \Nino\Elements::getElementModel( $appData, '/posts' );
$put = static function( string $slug, array $fields, string $locale = 'de_DE' ) use ( &$appData ): void {
	\Nino\Elements::insertElement( $appData, '/posts/'. $slug, $fields, $locale );
};
$put( 'first-light', [ 'title' => 'First light', 'summary' => 'How it began.', 'date' => $ago( 60 ), 'author' => 'Ada', 'body' => "One.\n\nTwo <script>alert(1)</script> <b>bold</b> <img src=x onerror=alert(1)>" ] );
$put( 'second-wind', [ 'title' => 'Second wind', 'summary' => 'It went on.', 'date' => $ago( 40 ) ] );
$put( 'third-rail', [ 'title' => 'Third rail', 'date' => $ago( 20 ) ] );
$put( 'from-monday', [ 'title' => 'Hidden future', 'summary' => 'Not yet.', 'date' => $ahead( 40 ) ] );
$put( 'undated', [ 'title' => 'Hidden draft', 'date' => $ago( 60 ) ] );
\Nino\Filesystem::mutate( $appData, '/elements/posts.php', static function( mixed $state ): array {
	$state = is_array( $state ) === true ? $state : [];
	$state['*']['undated']['date'] = '';
	return $state;
}, [] );
$put( 'hostile', [ 'title' => '"><script>alert(1)</script> [csrf] [[/project/company/general/name]] & x', 'summary' => '[template /templates/evil] <i>x</i>', 'author' => '<u>Eve</u>', 'date' => $ago( 10 ) ] );
unset( $appData['./nino/elements/cache'] );

$appData['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] );
\Nino\Html::init( $appData );
\Nino\Features::registerComponents( $appData );
\Nino\Modules::callModules( $appData, 'init' );
\Nino\Features::registerParts( $appData );
$ignored = ninoWarnings();

$visit = static function( string $path ) use ( &$appData ): array {
	unset( $appData['./posts/current'] );
	foreach( [ 'title', 'description' ] as $detail )
		\Nino\Html::removeFill( $appData, '/_nino/webpage/blog/post/'. $detail );
	$appData['./nino/http/requests'] = [];
	return ninoVisit( $appData, $path );
};
// The request a post's page is: the route matched, so the response uri is the section's own
$post = static function( string $slug ) use ( &$appData, $visit ): array {
	$request = $visit( '/blog/'. $slug );
	$request['/nino/http/response']['uri'] = '/blog/post';
	\Nino\Modules\Posts::callbackPost( $appData, $request );
	return $request;
};
$index = static function( string $query ) use ( &$appData, $visit ): array {
	$request = $visit( '/blog'. $query );
	$request['/nino/http/response']['uri'] = '/blog';
	\Nino\Modules\Posts::callbackIndex( $appData, $request );
	return $request;
};
$draw = static function( string $source ) use ( &$appData ): string {
	return trim( \Nino\Html::renderSource( $appData, $source, [ 'template' => 'page-posts' ] + \Nino\Html::context( $appData ) ) );
};
$card = '[posts][section-col][section-title .title href=".url"][/section-col][/posts]';

echo "\nThe components\n";
check( 'the folders are read without a reason', \Nino\Features::componentProblems( $appData, 'posts' ) === [] );
$schemas = \Nino\Components::components( $appData );
$mine = array_intersect_key( $schemas, array_flip( [ 'posts', 'posts-entry', 'posts-pager', 'posts-nav' ] ) );
check( 'the four components are in their group, labelled in both languages, with an icon of the table, and the group has a standard part and a demo',
	count( $mine ) === 4 && array_filter( $mine, static fn( array $s ): bool => $s['group'] !== 'posts' || isset( $s['label']['de_DE'], $s['label']['en_US'] ) === false || in_array( $s['icon'] ?? '', \Nino\Components::ICONS, true ) === false ) === []
	&& ( \Nino\Components::groups( $appData )['posts']['part'] ?? false ) === true && \Nino\Components::groups( $appData )['posts']['demo'] !== '' );
$unlabelled = [];
foreach( $mine as $name => $schema )
	foreach( $schema['attributes'] as $attribute => $declared )
		if( isset( $declared['label']['de_DE'], $declared['label']['en_US'] ) === false )
			$unlabelled[] = $name. '.'. $attribute;
check( 'every attribute has a label in both languages', $unlabelled === [] );
check( 'the standard part keeps the rule of mixing', \Nino\Components::partProblems( (string) file_get_contents( $dir. '/groups/posts/part/part.css' ), [ 'posts', 'posts-entry', 'posts-pager', 'posts-nav' ] ) === [] );
check( 'a tool offers the list in a row, the pager and the navigation in a column, and the list and the post are loops that draw no element of their own',
	in_array( 'posts', \Nino\Components::allowed( $appData, 'section-row' ), true ) === true && in_array( 'posts-pager', \Nino\Components::allowed( $appData, 'section-col' ), true ) === true
	&& in_array( 'posts-nav', \Nino\Components::allowed( $appData, 'section-col' ), true ) === true
	&& ( $schemas['posts']['through'] ?? false ) === true && ( $schemas['posts-entry']['through'] ?? false ) === true && ( $schemas['posts']['children'] ?? '' ) === 'nodes' );
check( 'the section is a choice over the sections of the file, the page\'s own first',
	array_keys( $schemas['posts']['attributes']['section']['optionLabels'] ?? [] ) === [ '', 'blog' ] );

echo "\nThe routes and their limits\n";
check( 'a section registers its list and its wildcard route, and answers for both', ( $appData['/nino/http/routes']['GET://blog']['uri'] ?? '' ) === '/blog'
	&& ( $appData['/nino/http/routes']['GET://blog/*']['uri'] ?? '' ) === '/blog/post'
	&& \Nino\Callbacks::registered( $appData, '/nino/http/response/GET://blog/post' ) !== [] && \Nino\Callbacks::registered( $appData, '/nino/http/response/GET://blog' ) !== [] );
$found = [];
foreach( [ 'first-light', 'second-wind', 'hostile' ] as $slug )
	$found[$slug] = ( $post( $slug )['/nino/http/response']['statusCode'] ?? 200 ) !== 404;
check( 'a post that is published is a page', $found === [ 'first-light' => true, 'second-wind' => true, 'hostile' => true ] );
$slugs = [ 'from-monday', 'undated', 'nothing-here', '..', '.hidden', 'a..b', '-x', 'first-light/extra', 'first-light%00', 'FIRST-LIGHT', 'x y', 'posts/first-light', str_repeat( 'a', 5000 ) ];
$refused = [];
foreach( $slugs as $slug )
	if( ( $post( $slug )['/nino/http/response']['statusCode'] ?? 200 ) !== 404 )
		$refused[] = $slug;
check( 'a slug that is no post - one hidden, a draft, one that is none, a climb, a second segment, another type, a null byte - is a 404, and never a warning', $refused === [] && ninoWarnings() === [] );
$bad = [];
foreach( [ '', '?page=1', '?page=2' ] as $query )
	if( ( $index( $query )['/nino/http/response']['statusCode'] ?? 200 ) === 404 )
		$bad[] = $query;
check( 'the first page and a page the list has are no 404', $bad === [] );
$pages = [];
foreach( [ '?page=0', '?page=-1', '?page=3', '?page=01', '?page=1.5', '?page=abc', '?page=', '?page[]=1', '?page=99999999999999999999', '?page=9999999', '?page=%00' ] as $query )
	if( ( $index( $query )['/nino/http/response']['statusCode'] ?? 200 ) !== 404 )
		$pages[] = $query;
check( 'a page that is 0, negative, not a number, one past the last or beyond any size is a 404, and never a warning', $pages === [] && ninoWarnings() === [] );
$visit( '/blog?page=-1' );
check( 'a list that stands on another page draws the first page for a number that is none', $draw( '[posts]x[/posts]' ) === str_repeat( 'x', 2 ) );

echo "\nWhat is published\n";
$listed = static function() use ( &$appData ): array {
	$section = \Nino\Modules\Posts::section( $appData, 'blog' );
	return array_column( \Nino\Modules\Posts::posts( $appData, $section ), '.uri' );
};
check( 'a post dated in the future and one without a date are not published: not in the list the pager counts, and the others are', $listed() === [ '/posts/hostile', '/posts/third-rail', '/posts/second-wind', '/posts/first-light' ] );
// A page that shows the list is good for the cache only until the next post comes due - the moment itself, never the clock of the server
unset( $appData['./nino/cache/until'] );
$visit( '/blog' );
$draw( '[posts limit="9"]x[/posts]' );
check( 'where a list is drawn the page of the cache is limited to the day of the next post that waits', ( $appData['./nino/cache/until'] ?? 0 ) === strtotime( $ahead( 40 ) ) );
$appData['./posts/now'] = strtotime( $ahead( 41 ) );
unset( $appData['./nino/cache/until'] );
check( 'with the clock held past that day the post is published and no limit is asked for', in_array( '/posts/from-monday', $listed(), true ) === true && isset( $appData['./nino/cache/until'] ) === false );
unset( $appData['./posts/now'], $appData['./nino/cache/until'] );
$visit( '/blog' );
check( 'the list draws the posts of the first page, newest first, by the section\'s perPage, as links built from the path and the name',
	$draw( $card ) === '<div class="section-col"><h2 class="section-title"><a href="/blog/hostile">&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt; [csrf] [[/project/company/general/name]] &amp; x</a></h2></div>'
	. '<div class="section-col"><h2 class="section-title"><a href="/blog/third-rail">Third rail</a></h2></div>' );
check( 'a teaser is the newest posts without paging, and the hidden ones are in none of them', substr_count( $draw( '[posts limit="9"]<x>[/posts]' ), '<x>' ) === 4
	&& str_contains( $draw( '[posts limit="9"][section-col][section-title .title][/section-col][/posts]' ), 'Hidden' ) === false );
$visit( '/blog?page=2' );
check( 'the second page is the rest', substr_count( $draw( $card ), "section-col" ) === 2
	&& str_contains( $draw( $card ), '/blog/second-wind' ) === true );
$visit( '/blog' );

echo "\nWhat a post is, and is not\n";
$cell = static fn( string $field ): string => $draw( '[posts limit="1"][section-col][text .'. $field. '][/section-col][/posts]' );
check( 'the title, the summary and the author stay text: a tag, a call and a fill are what they are',
	$draw( '[posts limit="1"][section-col][section-title .title][text .summary][/section-col][/posts]' ) !== ''
	&& str_contains( $draw( '[posts limit="1"][section-col][section-title .title][/section-col][/posts]' ), '<script' ) === false
	&& str_contains( $draw( '[posts limit="1"][section-col][text .summary][/section-col][/posts]' ), '&lt;i&gt;x&lt;/i&gt;' ) === true );
$idDrawn = $draw( '[section-col id="outside"]o[/section-col][posts limit="2"][section-col id="inside"]i[/section-col][/posts]' );
check( 'a component of a round carries no id, there would be one in the page for each post - and the id outside the list stays',
	str_contains( $idDrawn, 'id="outside"' ) === true && str_contains( $idDrawn, 'id="inside"' ) === false && substr_count( $idDrawn, 'class="section-col"' ) === 3 );
$visit( '/blog/first-light' );
$appData['./posts/current'] = '/posts/first-light';
$entry = $draw( '[posts-entry][section-col][section-title .title][text .author][text .body][/section-col][/posts-entry]' );
check( 'the entry draws the post of the address once', str_contains( $entry, 'First light' ) === true && str_contains( $entry, 'Ada' ) === true && substr_count( $entry, 'class="section-col"' ) === 1 );
check( 'the body goes through the sanitizer of the kernel: paragraphs and emphasis stay, a script and an event handler do not',
	str_contains( $entry, '<p>One.</p>' ) === true && str_contains( $entry, '<b>' ) === false && str_contains( $entry, '<script' ) === false && str_contains( $entry, 'onerror' ) === false && str_contains( $entry, '<img' ) === false );
$appData['./posts/current'] = '/posts/hostile';
$hostile = $draw( '[posts-entry][section-col][section-title .title][text .author][text .summary][/section-col][/posts-entry]' );
check( 'a title, an author and a summary that spell tags, a call or a fill are text, once escaped', str_contains( $hostile, '<script' ) === false && str_contains( $hostile, '&lt;u&gt;Eve&lt;/u&gt;' ) === true
	&& str_contains( $hostile, '[template /templates/evil]' ) === true && str_contains( $hostile, '<i>' ) === false );
$appData['./posts/current'] = '/posts/from-monday';
check( 'the entry draws nothing for a post that is hidden, and nothing where the address names none', $draw( '[posts-entry]x[/posts-entry]' ) === '' && ( $appData['./posts/current'] = '' ) === '' && $draw( '[posts-entry]x[/posts-entry]' ) === '' );

// The text of a post is its summary in a list and its body on the page of the post itself
$appData['./posts/current'] = '/posts/first-light';
$entryText = $draw( '[posts-entry][text .text][/posts-entry]' );
$listText = $draw( '[posts limit="4"][text .text][/posts]' );
check( 'the page of a post reads .text as the body of the post and a list as its summary: the two differ',
	str_contains( $entryText, 'One.' ) === true && str_contains( $entryText, 'How it began.' ) === false && str_contains( $listText, 'How it began.' ) === true && str_contains( $listText, 'One.' ) === false );
$appData['./posts/current'] = '';

// The box of a post names the language the text of the post is from where all of it is from one language that is not the page's: a post in the page's language has none
$boxCall = '[posts limit="4"][text .title][/posts]';
$boxesOf = static function() use ( $draw, $boxCall ): array {
	preg_match_all( '~<div class="posts-box" lang="([^"]*)">(.*?)</div>~s', $draw( $boxCall ), $found, PREG_SET_ORDER );
	return array_map( static fn( array $box ): string => $box[1]. ' '. trim( strip_tags( $box[2] ) ), $found );
};
$germanBoxes = $boxesOf();
// On the English page: one post wholly English, one with its title alone, one with its summary alone, one wholly German
\Nino\Elements::updateElement( $appData, '/posts/second-wind', [ 'title' => 'Second wind in English', 'summary' => 'It went on in English.' ], 'en_US' );
\Nino\Elements::updateElement( $appData, '/posts/first-light', [ 'title' => 'First light in English' ], 'en_US' );
\Nino\Elements::updateElement( $appData, '/posts/third-rail', [ 'summary' => 'The rail in English.' ], 'en_US' );
unset( $appData['./nino/elements/cache'] );
$appData['./nino/locales/current'] = 'en_US';
$englishBoxes = $boxesOf();
$englishList = $draw( $boxCall );
$appData['./posts/current'] = '/posts/second-wind';
$langNav = $draw( '[posts-nav]' );
$appData['./posts/current'] = '';
$appData['./nino/locales/current'] = 'de_DE';
check( 'a post that is in the language of the page has no box, and neither has one that took only some fields from another language; one that took all its text from another has a box that names it',
	$germanBoxes === [] && count( $englishBoxes ) === 1 && str_starts_with( $englishBoxes[0], 'de-DE ' ) === true && str_contains( $englishBoxes[0], 'alert' ) === true
	&& str_contains( $englishList, 'First light in English' ) === true && str_contains( $englishList, 'Third rail' ) === true && str_contains( $englishList, 'Second wind in English' ) === true );
check( 'the way to a neighbour names the language of its title alone: German for a title taken, none for a title of the page\'s language whose summary was taken',
	str_contains( $langNav, 'rel="prev" href="/blog/third-rail" lang="de-DE"' ) === true && str_contains( $langNav, 'rel="next" href="/blog/first-light">' ) === true );
check( 'a list inside a list draws nothing, so that the rounds are the limit and not its square', substr_count( $draw( '[posts limit="2"][posts limit="2"]z[/posts][/posts]' ), 'z' ) === 0 );

// The rounds of a list are counted in the budget of the loops inside each other (see Elements::ROUNDS): 100 posts with a collection of 250 elements in each would be 25000 rounds
$budget = ninoSandbox( 'posts-budget' );
$budget['./nino/filesystem/path'] = $root;
\Nino\Features::activate( $budget, 'basis' );
\Nino\Features::activate( $budget, 'collections' );
\Nino\Features::activate( $budget, 'posts' );
$bigRows = [];
$bigText = [];
for( $i = 0; $i < 250; $i++ ) {
	$bigRows['b'. $i] = [ 'when' => $ago( 90 + $i ) ];
	$bigText['b'. $i] = [ 'headline' => 'B'. $i, 'blurb' => 'b' ];
}
\Nino\Filesystem::putFileContent( $budget, '/elements/big.php', [ 'model' => [ 'headline' => $text, 'blurb' => $text, 'when' => [ 'type' => 'date' ] ], '*' => [ '*' => [] ] + $bigRows, 'de_DE' => $bigText ] );
\Nino\Filesystem::putFileContent( $budget, $sections::PATH, [ 'sections' => [ 'big' => [ 'type' => '/big', 'path' => 'big', 'title' => 'headline', 'summary' => 'blurb', 'date' => 'when', 'sort' => '-when', 'image' => '', 'body' => '' ] ] ] );
unset( $budget['./posts/sections'], $budget['./nino/elements/cache'] );
$budget['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $budget, '/config.php', [] )['/nino/modules'] ?? [] );
\Nino\Html::init( $budget );
\Nino\Features::registerComponents( $budget );
\Nino\Modules::callModules( $budget, 'init' );
\Nino\Features::registerParts( $budget );
$budgetDraw = static function( string $source ) use ( &$budget ): string {
	return trim( \Nino\Html::renderSource( $budget, $source, [ 'template' => 'page-posts' ] + \Nino\Html::context( $budget ) ) );
};
$ignored = ninoWarnings();
$inside = $budgetDraw( '[posts section="big" limit="100"][collection /big][text .slug][/collection][/posts]' );
$said = ninoWarnings();
check( 'the 100 posts of a list count in the budget with the loop inside them: the rounds of the loop are the 19900 that are left, the budget is used up and the loop says so once',
	substr_count( $inside, '<div class="text">' ) === 19900 && ( $budget['./nino/loop/rounds'] ?? 0 ) === 20000 && count( $said ) === 1 && str_contains( $said[0], '20000' ) === true );
$filtered = $budgetDraw( '[collection-filter by=".headline"][posts section="big" limit="2"][collection /big limit="1"][text .slug][/collection][/posts][/collection-filter]' );
check( 'a loop in the round of a list under a filter is marked as the loops of a collection are: the filter asks the loop in the round for its value', substr_count( $filtered, 'data-collection-value="' ) === 2 );

// An element type with fields of its own named url and picture: neither is read for what the section computes
\Nino\Elements::insertElementType( $appData, '/notes', [ 'headline' => $text, 'blurb' => $text, 'when' => [ 'type' => 'date' ], 'url' => [ 'type' => 'string' ], 'text' => [ 'type' => 'string', 'html' => true ] ] );
\Nino\Filesystem::putFileContent( $appData, $sections::PATH, [ 'sections' => [ 'notes' => [ 'type' => '/notes', 'path' => 'notes', 'title' => 'headline', 'summary' => 'blurb', 'date' => 'when', 'sort' => '-when', 'image' => '', 'body' => 'text' ] ] ] );
unset( $appData['./posts/sections'] );
\Nino\Elements::insertElement( $appData, '/notes/one', [ 'headline' => 'Note one', 'blurb' => 'A blurb', 'when' => $ago( 90 ), 'url' => 'javascript:alert(1)', 'text' => '<p>Body</p>' ], 'de_DE' );
\Nino\Elements::insertElement( $appData, '/notes/bad..name', [ 'headline' => 'Climb', 'when' => $ago( 90 ) ], 'de_DE' );
unset( $appData['./nino/elements/cache'] );
$notes = $draw( '[posts section="notes"][section-col][section-title .title href=".url"][text .summary][text .date][/section-col][/posts]' );
check( 'the fields a call reads are the section\'s whatever they are called, and .url is made of the path and the name, never of a field named url; an element whose name is no slug is not listed',
	str_contains( $notes, 'href="/notes/one"' ) === true && str_contains( $notes, 'javascript' ) === false && str_contains( $notes, 'Note one' ) === true && str_contains( $notes, 'A blurb' ) === true && str_contains( $notes, 'Climb' ) === false );
\Nino\Filesystem::putFileContent( $appData, $sections::PATH, [ 'sections' => [ 'blog' => [ 'type' => '/posts', 'path' => 'blog', 'perPage' => 2 ] ] ] );
unset( $appData['./posts/sections'] );

echo "\nThe pager and the way between posts\n";
$visit( '/blog' );
$pager = $draw( '[posts-pager]' );
check( 'the pager is a navigation of links with the page in the query: page one is the section itself, the page that is on is marked and a link to the next carries rel',
	str_contains( $pager, '<nav class="posts-pager" aria-label="' ) === true && str_contains( $pager, 'aria-current="page">1</a>' ) === true && str_contains( $pager, 'href="/blog?page=2">2</a>' ) === true
	&& str_contains( $pager, 'rel="next"' ) === true && str_contains( $pager, 'rel="prev"' ) === false && str_contains( $pager, 'href="/blog"' ) === true );
$visit( '/blog?page=2' );
check( 'from page two the way back is the section\'s own url', str_contains( $draw( '[posts-pager]' ), 'href="/blog" rel="prev"' ) === true );
$visit( '/blog?page=9' );
$beyond = $draw( '[posts-pager]' );
check( 'a page past the end marks none and leads back to the last page that has posts', str_contains( $beyond, 'aria-current' ) === false && str_contains( $beyond, 'href="/blog?page=2" rel="prev"' ) === true );
\Nino\Filesystem::putFileContent( $appData, $sections::PATH, [ 'sections' => [ 'blog' => [ 'type' => '/posts', 'path' => 'blog', 'perPage' => 50 ] ] ] );
unset( $appData['./posts/sections'] );
$visit( '/blog' );
check( 'one page is no pager, and the hidden posts are not counted', $draw( '[posts-pager]' ) === '' );
\Nino\Filesystem::putFileContent( $appData, $sections::PATH, [ 'sections' => [ 'blog' => [ 'type' => '/posts', 'path' => 'blog', 'perPage' => 2 ] ] ] );
unset( $appData['./posts/sections'] );
$visit( '/blog?page=2' );
$word = $draw( '[posts-pager prev="<b>[csrf]" label="x"]' );
check( 'a word of the call is text, escaped once, and is the word of the way back on page two', str_contains( $word, 'rel="prev">&lt;b&gt;[csrf]</a>' ) === true && str_contains( $word, '<b>' ) === false );
// A pager on a page that is not the section\'s leads to the page it stands on, where the list reads its page
$visit( '/elsewhere?page=2' );
$foreign = $draw( '[posts-pager]' );
check( 'a pager on another page of the site leads to that page and not to the section', str_contains( $foreign, 'href="/elsewhere" rel="prev"' ) === true && str_contains( $foreign, '/blog' ) === false );

$appData['./posts/current'] = '/posts/third-rail';
$nav = $draw( '[posts-nav]' );
check( 'the navigation leads to the post before and the post after in the section\'s order, as links of the path and the name',
	str_contains( $nav, 'rel="prev" href="/blog/hostile"' ) === true && str_contains( $nav, 'rel="next" href="/blog/second-wind"' ) === true && str_contains( $nav, 'Third rail' ) === false
	&& str_contains( $nav, '<script' ) === false && str_contains( $nav, '[[/project' ) === true && str_contains( $nav, '&amp; x' ) === true );
$appData['./posts/current'] = '/posts/hostile';
$edge = $draw( '[posts-nav]' );
check( 'a title that spells a call is text there as well, and the first post has no way back', str_contains( $edge, 'rel="prev"' ) === false && str_contains( $edge, '[[' ) === false );
$appData['./posts/current'] = '/posts/from-monday';
check( 'a post that is hidden has no neighbours, and no address no navigation', $draw( '[posts-nav]' ) === '' && ( $appData['./posts/current'] = '' ) === '' && $draw( '[posts-nav]' ) === '' );

echo "\nThe page of a post\n";
$request = $post( 'hostile' );
$head = \Nino\Html::getFills( $appData );
$title = (string) ( $head['[[/_nino/webpage/blog/post/title]]'] ?? '' );
check( 'the title of the page is the post\'s title as text: no tag, no call and no fill is left in it', $title !== '' && str_contains( $title, '<' ) === false && str_contains( $title, '[' ) === false && str_contains( $title, '&quot;&gt;&lt;script&gt;' ) === true );
$page = (string) file_get_contents( ninoSandboxDir( $appData ). '/private/templates/page-post.tpl' );
$list = (string) file_get_contents( ninoSandboxDir( $appData ). '/private/templates/page-posts.tpl' );
$found = [];
foreach( [ $page, $list ] as $source )
	foreach( \Nino\Components::check( $appData, \Nino\Markup::parse( $source, \Nino\Components::containers( $appData ) ) ) as $at => $problems )
		foreach( $problems as $problem )
			if( ( $problem['code'] === 'unknown' && $problem['detail'] === 'template' ) === false && ( $problem['code'] === 'free' && $at === 0 ) === false )
				$found[] = $problem['code'];
check( 'the two pages of the unit are made of components: no class of Nino 1, no element of its own, nothing a tool keeps as free html', preg_match( '/nino-|<section|<div|<article|<h1/', $page. $list ) === 0 && $found === [] );
$full = \Nino\Html::renderSource( $appData, $list, [ 'template' => 'page-posts' ] + \Nino\Html::context( $appData ) );
check( 'the list page draws the cards with a link, and the pager', str_contains( $full, 'section-col--look-card' ) === true && str_contains( $full, 'href="/blog/' ) === true );

echo "\nThe hooks, against the real features\n";
$map = static function( array $pages ): array { return array_column( $pages, null, 'externalPath' ); };
$sitemap = ninoVisit( $appData, '/sitemap.xml' );
\Nino\Http::response( $appData, $sitemap );
$xml = (string) ( $sitemap['/nino/http/response']['body'] ?? '' );
check( 'the sitemap of Seo names the list and the published posts, and neither a hidden one nor a draft',
	str_contains( $xml, '/blog/first-light' ) === true && str_contains( $xml, '/blog/hostile' ) === true && str_contains( $xml, '/blog</loc>' ) === true
	&& str_contains( $xml, 'from-monday' ) === false && str_contains( $xml, 'undated' ) === false );
$seo = [];
\Nino\Modules\Posts::callbackSeoPages( $appData, $seo );
check( 'a post carries its title, its summary and its date, and the list the date of the newest post it shows', ( $map( $seo )['/blog/first-light']['lastmod'] ?? '' ) === $ago( 60 )
	&& ( $map( $seo )['/blog/first-light']['title'] ?? '' ) === 'First light' && ( $map( $seo )['/blog']['lastmod'] ?? '' ) === $ago( 10 ) );
$appData['/nino/dir'] = '/shop';
$sub = [];
\Nino\Modules\Posts::callbackSeoPages( $appData, $sub );
$appData['/nino/dir'] = '';
check( 'in a project directory the pages are listed without it, as the Seo feature keys its own', in_array( '/blog/first-light', array_column( $sub, 'externalPath' ), true ) === true );

// A post whose title and summary spell a call, a fill and a tag, through the documents of the real Seo: text in a document, never run
\Nino\Html::addFills( $appData, [ '/template/trap/mark/word' => 'TRAPMARK' ], '*' );
$trap = 'trap [csrf] [[/template/trap/mark/word]] <b>x</b> end';
$put( 'llms-trap', [ 'title' => $trap, 'summary' => $trap, 'date' => $ago( 5 ) ] );
unset( $appData['./nino/elements/cache'] );
$documents = '';
foreach( [ '/llms.txt', '/sitemap.xml' ] as $address ) {
	$appData['./nino/http/requests'] = [];
	$document = ninoVisit( $appData, $address );
	\Nino\Http::response( $appData, $document );
	// What the kernel does with every body that is a string before it sends it: it is read for calls and fills
	\Nino\Html::response( $appData, $document );
	$documents .= (string) ( $document['/nino/http/response']['body'] ?? '' );
}
check( 'a title and a summary that spell a call, a fill and a tag are text in llms.txt and sitemap.xml: no call is read, no fill is filled, no tag is drawn',
	str_contains( $documents, 'llms-trap' ) === true && str_contains( $documents, '_csrf' ) === false && str_contains( $documents, 'TRAPMARK' ) === false && str_contains( $documents, '<input' ) === false );
\Nino\Elements::deleteElement( $appData, '/posts/llms-trap', '*' );
unset( $appData['./nino/elements/cache'] );

$appData['/nino/elements/index'] = [ 'posts' => [ 0 => 'title', 1 => 'summary' ] ];
$put( 'lantern-now', [ 'title' => 'Lantern now', 'date' => $ago( 60 ) ] );
$put( 'lantern-soon', [ 'title' => 'Lantern soon', 'date' => $ahead( 40 ) ] );
unset( $appData['./nino/elements/cache'] );
$built = \Nino\Modules\Search::createIndexes( $appData, 'posts' );
\Nino\Modules\Search::forget( $appData );
$hits = array_column( \Nino\Modules\Search::getHits( $appData, 'posts', 'lantern' ), 'uri' );
check( 'the index holds a post that is not published and the search of Search does not find it', $built['failed'] === [] && str_contains( (string) file_get_contents( \Nino\Filesystem::path( $appData, '/data/index-posts.php' ) ), '/posts/lantern-soon' ) === true
	&& $hits === [ '/posts/lantern-now' ] );
$appData['./nino/http/requests'] = [];
$api = ninoVisit( $appData, '/.search?q=lantern' );
\Nino\Modules\Search::forget( $appData );
\Nino\Modules\Search::callbackApi( $appData, $api );
$first = $api['/nino/http/response']['body']['hits'][0] ?? [];
check( 'a hit of the json endpoint that is a post carries its url, made of the path and the name', ( $first['uri'] ?? '' ) === '/posts/lantern-now' && ( $first['url'] ?? '' ) === '/blog/lantern-now' && count( $api['/nino/http/response']['body']['hits'] ?? [] ) === 1 );
$list = static fn( array $uris ): array => array_map( static fn( string $uri ): array => [ 'uri' => $uri, 'type' => '/posts', 'score' => 1.0, 'coverage' => 1.0, 'fields' => [] ], $uris );
$kept = array_column( \Nino\Callbacks::doCallbacks( $appData, '/search/hits', $list( [ '/posts/first-light', '/posts/from-monday', '/posts/undated', '/posts/missing' ] ) ), 'uri' );
check( 'a hit of a post that is hidden, a draft or none is taken from the list, in whatever order it comes', $kept === [ '/posts/first-light' ] );
$later = \Nino\Elements::getElementWithFallback( $appData, '/posts/from-monday', '' );
$unpublished = [ 'uri' => '/posts/from-monday', 'type' => '/posts', 'element' => $later ];
$published = [ 'uri' => '/posts/first-light', 'type' => '/posts', 'element' => \Nino\Elements::getElementWithFallback( $appData, '/posts/first-light', '' ) ];
$withUnpublished = \Nino\Modules\Posts::callbackSearchHit( $appData, $unpublished );
$withPublished = \Nino\Modules\Posts::callbackSearchHit( $appData, $published );
check( 'a hit of a post that is not published gets no url from the hook of the json endpoint, one that is published gets it', array_key_exists( 'url', $withUnpublished ) === false && ( $withPublished['url'] ?? '' ) === '/blog/first-light' );
$nonList = false;
check( 'an answer that is no list is left as it is, for Search to refuse', \Nino\Callbacks::doCallbacks( $appData, '/search/hits', $nonList ) === false );

echo "\nThe tiles of the Dashboard\n";
use Nino\Modules\Dashboard\Admin as Dashboard;

// A type of its own, so that its posts are counted from nothing: a title per language, a date for every language
\Nino\Elements::insertElementType( $appData, '/diary', [ 'title' => [ 'type' => 'string', 'locale' => true ], 'date' => [ 'type' => 'date' ] ] );
$today = date( 'Y-m-d' );
$notes = [
	[ 'dn-today', $today, 'Heute' ],
	[ 'dn-tomorrow', date( 'Y-m-d', time() + 86400 ), 'Morgen' ],
	[ 'dn-empty', '', '' ],
	[ 'dn-1400', $today. ' 14:00', 'Vierzehn' ],
	[ 'dn-both', date( 'Y-m-d', time() - 86400 * 3 ), 'Zweisprachig' ],
];
foreach( $notes as [ $slug, $date, $title ] )
	\Nino\Elements::insertElement( $appData, '/diary/'. $slug, array_filter( [ 'title' => $title, 'date' => $date ], static fn( string $value ): bool => $value !== '' ), 'de_DE' );
\Nino\Elements::updateElement( $appData, '/diary/dn-both', [ 'title' => 'Bilingual' ], 'en_US' );
\Nino\Elements::insertElement( $appData, '/diary/dn-english', [ 'title' => 'Only English', 'date' => $today ], 'en_US' );

// A type whose dates are not all text and whose names are not all pages, written as a hand-edited file holds them
\Nino\Elements::insertElementType( $appData, '/ledger', [ 'title' => [ 'type' => 'string', 'locale' => true ], 'date' => [ 'type' => 'date' ] ] );
\Nino\Filesystem::mutate( $appData, '/elements/ledger.php', static function( mixed $state ) use ( $ahead ): array {
	$state = is_array( $state ) === true ? $state : [];
	$state['*']['l-ok'] = [ 'date' => date( 'Y-m-d', time() - 86400 ) ];
	$state['*']['l-int'] = [ 'date' => (int) date( 'Ymd', time() + 86400 * 5 ) ];
	$state['*']['l-float'] = [ 'date' => (float) ( time() + 86400 * 5 ) ];
	$state['*']['l-array'] = [ 'date' => [ $ahead( 5 ) ] ];
	$state['*']['l-bool'] = [ 'date' => true ];
	$state['*']['-lead'] = [ 'date' => $ahead( 5 ) ];
	$state['*']['a..b'] = [ 'date' => $ahead( 5 ) ];
	return $state;
}, [] );
// A type whose title field is called headline, and a title that is another language's than the words of the tile
\Nino\Elements::insertElementType( $appData, '/journal', [ 'headline' => [ 'type' => 'string', 'locale' => true ], 'date' => [ 'type' => 'date' ] ] );
\Nino\Elements::insertElement( $appData, '/journal/j-one', [ 'headline' => 'Überschrift', 'date' => $today ], 'de_DE' );
\Nino\Elements::updateElement( $appData, '/journal/j-one', [ 'headline' => 'Headline' ], 'en_US' );
unset( $appData['./nino/elements/cache'] );

// Two sections on one type, one on the type of the blog, one on a type that is no slug
\Nino\Filesystem::putFileContent( $appData, $sections::PATH, [ 'sections' => [
	'blog'		=> [ 'type' => '/posts', 'path' => 'blog' ],
	'diary'		=> [ 'type' => '/diary', 'path' => 'diary' ],
	'more'		=> [ 'type' => '/diary', 'path' => 'more' ],
	'archive'	=> [ 'type' => '/diary/archive', 'path' => 'archive' ],
	'plain'		=> [ 'type' => '/diary', 'path' => 'plain', 'date' => '' ],
	'ledger'	=> [ 'type' => '/ledger', 'path' => 'ledger' ],
	'journal'	=> [ 'type' => '/journal', 'path' => 'journal', 'title' => 'headline' ],
	'ghost'		=> [ 'type' => '/ghost', 'path' => 'ghost' ],
] ] );
unset( $appData['./posts/sections'] );

$tileAccounts = [ 'tiles-door' => [ \Nino\Modules\Elements\Admin::MANAGE_PERM ], 'tiles-nodoor' => [ '/_admin/elements/diary/*' ], 'tiles-updater' => [ \Nino\Modules\Elements\Admin::MANAGE_PERM, '/_admin/elements/diary/update/*' ], 'tiles-full' => [ '/*' ] ];
foreach( $tileAccounts as $mail => $perms )
	ninoUser( $appData, $mail. '@example.com', $perms );
$tileAs = static function( string $mail, array $asked = [] ) use ( &$appData ): array {
	\Nino\Auth::loginUser( $appData, $mail. '@example.com', 'correct horse battery staple' );
	unset( $appData['./nino/filesystem/cache'], $appData['./nino/elements/cache'] );
	ninoWarnings();
	$offer = array_column( Dashboard::offer( $appData ), null, 'name' );
	$answer = $asked === [] ? [] : Dashboard::tiles( $appData, array_map( static fn( string $name, array $options ): array => [ 'name' => $name, 'options' => $options ], array_keys( $asked ), $asked ) );
	return [ $offer, $answer, ninoWarnings() ];
};
$heldAt = static function( string $moment ) use ( &$appData ): void {
	$appData['./posts/now'] = strtotime( date( 'Y-m-d' ). ' '. $moment );
};

$heldAt( '13:59:59' );
[ $offer, , $warned ] = $tileAs( 'tiles-door' );
check( 'an account with the door is offered a tile for each section, named after its key, and the tile of the kernel for a type a section stands in for is not there',
	isset( $offer['posts:blog'], $offer['posts:diary'], $offer['posts:more'], $offer['posts:plain'], $offer['posts:ledger'], $offer['posts:journal'] ) === true && isset( $offer['elements:posts'] ) === false && isset( $offer['elements:diary'] ) === false );
check( '...a section on a type that is gone (and one on a type that is no slug) has no tile, and no warning is raised, though two sections lie on one type and one lies on a type nobody has', isset( $offer['posts:ghost'] ) === false && isset( $offer['posts:archive'] ) === false && $warned === [] );
check( '...its kind is stock and it offers the option rows as the tile of the kernel does', $offer['posts:diary']['kind'] === 'stock' && $offer['posts:diary']['options'] === $offer['posts:blog']['options']
	&& $offer['posts:blog']['options']['rows']['kind'] === 'int' && $offer['posts:blog']['options']['rows']['default'] === 3 && $offer['posts:blog']['options']['rows']['min'] === 0 && $offer['posts:blog']['options']['rows']['max'] === Dashboard::ROWS );
check( '...its label is what typeTitle() answers for the type in the interface language, and is not empty', $offer['posts:diary']['label'] === \Nino\Elements::typeTitle( $appData, 'diary', \Nino\Admin\Admin::sessionLocale( $appData ) )
	&& $offer['posts:blog']['label'] === \Nino\Elements::typeTitle( $appData, 'posts', \Nino\Admin\Admin::sessionLocale( $appData ) ) && $offer['posts:diary']['label'] !== '' );

$declared = \Nino\Modules\Posts::callbackDashboardTiles( $appData, [] );
check( 'the first section of a type stands in for the tile of the kernel and the second does not',
	$declared['posts:blog']['replaces'] === 'elements:posts' && $declared['posts:diary']['replaces'] === 'elements:diary' && isset( $declared['posts:more']['replaces'] ) === false
	&& isset( $declared['posts:archive']['replaces'] ) === false && isset( $declared['posts:plain']['replaces'] ) === false && $declared['posts:diary']['perm'] === \Nino\Modules\Elements\Admin::MANAGE_PERM );
check( 'the callback is registered under its name as a string, so that a kernel without the constant does not throw', in_array( [ \Nino\Modules\Posts::class, 'callbackDashboardTiles' ], \Nino\Callbacks::registered( $appData, '/nino/admin/dashboard/tiles' ), true ) === true );

[ $offer, $answer ] = $tileAs( 'tiles-nodoor', [ 'posts:diary' => [] ] );
check( 'an account without the door is offered neither the tile of the section nor the tile of the kernel, and the data of the tile is not asked', array_intersect( [ 'posts:blog', 'posts:diary', 'elements:posts', 'elements:diary' ], array_keys( $offer ) ) === [] && $answer === [] );
// The data asks for the door itself as well: an account that may add to the type and has no door is shown no link to a new element
\Nino\Auth::loginUser( $appData, 'tiles-nodoor@example.com', 'correct horse battery staple' );
$direct = \Nino\Modules\Posts::callbackDashboardTiles( $appData, [] )['posts:diary']['data']( $appData, [ 'rows' => 0 ] );
check( 'the data of the tile makes no link to a new element for an account without the door, though the type lets it add', \Nino\Elements::mayInsert( $appData, 'diary' ) === true && is_array( $direct ) === true && isset( $direct['action'] ) === false && isset( $direct['more'] ) === true );

// A probe in front of the data of every tile: it says whether the Dashboard asked for it
$asked = [];
\Nino\Callbacks::removeCallbacks( $appData, '/nino/admin/dashboard/tiles' );
\Nino\Callbacks::registerCallback( $appData, '/nino/admin/dashboard/tiles', static function( array &$appData, array $handed ) use ( &$asked ): array {
	$declared = \Nino\Modules\Posts::callbackDashboardTiles( $appData, $handed );
	foreach( $declared as $name => $declaration )
		$declared[$name]['data'] = static function( array &$appData, array $options ) use ( &$asked, $name, $declaration ): ?array { $asked[] = $name; return $declaration['data']( $appData, $options ); };
	return $declared;
} );
$tileAs( 'tiles-nodoor', [ 'posts:diary' => [] ] );
check( 'the data of a tile an account may not see is never asked', $asked === [] );
$tileAs( 'tiles-door', [ 'posts:diary' => [] ] );
check( 'with the door it is asked', $asked === [ 'posts:diary' ] );
\Nino\Callbacks::removeCallbacks( $appData, '/nino/admin/dashboard/tiles' );
\Nino\Callbacks::registerCallback( $appData, '/nino/admin/dashboard/tiles', [ \Nino\Modules\Posts::class, 'callbackDashboardTiles' ] );

// The figures, with the clock held at a second before 14:00 and at 14:00
$figures = static fn( array $tile ): array => array_column( $tile['figures'], 'value' );
$listedOf = static function( string $key ) use ( &$appData ): int {
	return count( \Nino\Modules\Posts::posts( $appData, \Nino\Modules\Posts::section( $appData, $key ) ) );
};
$heldAt( '13:59:59' );
unset( $appData['./nino/elements/cache'] );
[ , $answer ] = $tileAs( 'tiles-full', [ 'posts:diary' => [], 'posts:more' => [], 'posts:plain' => [] ] );
check( 'dated today, tomorrow, empty and today at 14:00 with the clock at 13:59:59: the posts of the date are published, the one at 14:00 and the one of tomorrow wait, the empty one is a draft - the count and the first figure are what the list shows',
	$answer['posts:diary']['count'] === '3' && $figures( $answer['posts:diary'] ) === [ '3', '1', '2' ] && (int) $answer['posts:diary']['count'] === $listedOf( 'diary' ) );
check( '...a second section on the type says the same, and a section without a date field publishes everything, with no draft and nothing scheduled',
	$figures( $answer['posts:more'] ) === $figures( $answer['posts:diary'] ) && $figures( $answer['posts:plain'] ) === [ '6', '0', '0' ] && (int) $answer['posts:plain']['count'] === $listedOf( 'plain' ) );
$heldAt( '14:00:00' );
[ , $answer ] = $tileAs( 'tiles-full', [ 'posts:diary' => [] ] );
check( 'at 14:00 the post of that moment is published, as in the list, and the post of tomorrow still waits', $answer['posts:diary']['count'] === '4' && $figures( $answer['posts:diary'] ) === [ '4', '1', '1' ] && (int) $answer['posts:diary']['count'] === $listedOf( 'diary' ) );
$appData['./posts/now'] = strtotime( $today. ' 13:59:59' ) + 86400 * 2;
[ , $answer ] = $tileAs( 'tiles-full', [ 'posts:diary' => [] ] );
check( 'the clock is the one ./posts/now holds: two days later the post of tomorrow is published and no post waits', $figures( $answer['posts:diary'] ) === [ '5', '1', '0' ] && (int) $answer['posts:diary']['count'] === $listedOf( 'diary' ) );
unset( $appData['./posts/now'] );
[ , $answer ] = $tileAs( 'tiles-full', [ 'posts:diary' => [] ] );
check( 'with no clock held the clock of the server is read, as the list reads it', (int) $answer['posts:diary']['count'] === $listedOf( 'diary' ) );

// A date that is no text, and a name that is no page, are drafts: never scheduled, whatever day they name
$heldAt( '13:59:59' );
[ , $answer ] = $tileAs( 'tiles-full', [ 'posts:ledger' => [ 'rows' => 0 ] ] );
check( 'a date that is a number, a list or a flag, and a name that is no page (-lead, a..b) with a date in the future, are drafts: one published, six drafts, none scheduled - and the count is what the list shows',
	$figures( $answer['posts:ledger'] ) === [ '1', '6', '0' ] && (int) $answer['posts:ledger']['count'] === $listedOf( 'ledger' ) );

// The rows: newest first, the mark, the date, the title in the working language with its fallback
$heldAt( '13:59:59' );
\Nino\Runtime::setSessionValue( $appData, './admin/locale', 'de_DE' );
\Nino\Runtime::setSessionValue( $appData, './admin/content-locale', 'de_DE' );
[ , $answer ] = $tileAs( 'tiles-full', [ 'posts:diary' => [ 'rows' => 5 ] ] );
$rows = $answer['posts:diary']['rows'];
check( 'the rows are the posts made last, newest first, with the title as the working language has it - the other language where it has none, the uri where no language has one',
	array_column( $rows, 'label' ) === [ 'Only English', 'Zweisprachig', 'Vierzehn', '/dn-empty', 'Morgen' ] );
$on = \Nino\Format::date( $appData, $today );
check( '...a post that waits is marked and has its date, a draft is marked and has none, a published post has its date and no mark',
	$rows[2]['mark'] !== '' && $rows[2]['tail'] === $on && $rows[4]['mark'] === $rows[2]['mark'] && $rows[4]['tail'] === \Nino\Format::date( $appData, date( 'Y-m-d', time() + 86400 ) )
	&& $rows[3]['mark'] !== '' && $rows[3]['mark'] !== $rows[2]['mark'] && $rows[3]['tail'] === '' && $rows[0]['mark'] === '' && $rows[0]['tail'] === $on && $rows[1]['mark'] === '' && $rows[1]['tail'] !== '' && $on !== '' );
check( '...a row leads to the element in the Elements panel, and the tile to the list of the type', $rows[0]['address'] === \Nino\AdminAddress::of( 'elements', [ 'diary', 'dn-english' ] )
	&& $answer['posts:diary']['more']['address'] === \Nino\AdminAddress::of( 'elements', [ 'diary' ] ) );
$german = [ $answer['posts:diary']['figures'], $rows[2]['mark'], $rows[3]['mark'] ];
\Nino\Runtime::setSessionValue( $appData, './admin/locale', 'en_US' );
\Nino\Runtime::setSessionValue( $appData, './admin/content-locale', 'en_US' );
[ , $answer ] = $tileAs( 'tiles-full', [ 'posts:diary' => [ 'rows' => 5 ] ] );
check( '...in English the words are English and the titles are those of English, with the fallback for the post that has none: three words, all different, none empty, and none the German one',
	array_column( $answer['posts:diary']['rows'], 'label' ) === [ 'Only English', 'Bilingual', 'Vierzehn', '/dn-empty', 'Morgen' ]
	&& count( array_unique( array_column( $answer['posts:diary']['figures'], 'label' ) ) ) === 3 && in_array( '', array_column( $answer['posts:diary']['figures'], 'label' ), true ) === false
	&& array_intersect( array_column( $answer['posts:diary']['figures'], 'label' ), array_column( $german[0], 'label' ) ) === [] && $answer['posts:diary']['rows'][2]['mark'] !== $german[1] && $answer['posts:diary']['rows'][3]['mark'] !== $german[2] );
[ , $answer ] = $tileAs( 'tiles-full', [ 'posts:diary' => [ 'rows' => 0 ], 'posts:blog' => [ 'rows' => 2 ] ] );
[ , $answer ] = $tileAs( 'tiles-full', [ 'posts:diary' => [] ] );
check( 'without the option the tile shows the last three', count( $answer['posts:diary']['rows'] ) === 3 );
[ , $answer ] = $tileAs( 'tiles-full', [ 'posts:diary' => [ 'rows' => 0 ], 'posts:blog' => [ 'rows' => 2 ] ] );
check( 'the option rows 0 shows no row and the count and the figures stay, and 2 shows the two last', $answer['posts:diary']['rows'] === [] && $answer['posts:diary']['count'] === '3' && count( $answer['posts:blog']['rows'] ) === 2 );

// The words follow the interface language and the titles the working language, and the title is the field the section names
\Nino\Runtime::setSessionValue( $appData, './admin/locale', 'en_US' );
\Nino\Runtime::setSessionValue( $appData, './admin/content-locale', 'de_DE' );
[ , $answer ] = $tileAs( 'tiles-full', [ 'posts:journal' => [] ] );
$englishWords = array_column( $answer['posts:journal']['figures'], 'label' );
\Nino\Runtime::setSessionValue( $appData, './admin/locale', 'de_DE' );
\Nino\Runtime::setSessionValue( $appData, './admin/content-locale', 'en_US' );
[ , $swapped ] = $tileAs( 'tiles-full', [ 'posts:journal' => [] ] );
\Nino\Runtime::setSessionValue( $appData, './admin/locale', 'en_US' );
[ , $same ] = $tileAs( 'tiles-full', [ 'posts:journal' => [] ] );
check( 'the row title is the field the section names (headline) in the working language, whatever the interface language is, and the words are those of the interface language',
	array_column( $answer['posts:journal']['rows'], 'label' ) === [ 'Überschrift' ] && array_column( $swapped['posts:journal']['rows'], 'label' ) === [ 'Headline' ]
	&& $englishWords !== array_column( $swapped['posts:journal']['figures'], 'label' ) && $englishWords === array_column( $same['posts:journal']['figures'], 'label' ) && in_array( '', $englishWords, true ) === false );

// The link to a new element only where the account may add one and holds the door
[ , $answer ] = $tileAs( 'tiles-full', [ 'posts:diary' => [] ] );
$add = $answer['posts:diary']['action'] ?? null;
check( 'the link to a new element is the one of the kernel: the label of the Elements panel and the blank form of the type', is_array( $add ) === true && $add['address'] === \Nino\AdminAddress::of( 'elements', [ 'diary', \Nino\AdminAddress::word( 'new' ) ] ) && $add['label'] === '/_admin/elements/label/add' );
[ , $kernelAnswer ] = ( static function() use ( &$appData ): array {
	$direct = \Nino\Modules\Elements\Admin::dashboardTiles( $appData, [] )['elements:diary']['data']( $appData, [ 'rows' => 1 ] );
	return [ null, $direct ];
} )();
check( '...and the same as the tile of the kernel makes of it', ( $kernelAnswer['action'] ?? null ) === $add && $kernelAnswer['more'] === $answer['posts:diary']['more'] );
[ , $answer ] = $tileAs( 'tiles-updater', [ 'posts:diary' => [] ] );
check( 'an account that holds the door and may not add to the type has the tile without the link to a new element', isset( $answer['posts:diary'] ) === true && isset( $answer['posts:diary']['action'] ) === false && \Nino\Elements::mayInsert( $appData, 'diary' ) === false
	&& isset( $answer['posts:diary']['more'] ) === true );
\Nino\Filesystem::putFileContent( $appData, $sections::PATH, [ 'sections' => [ 'blog' => [ 'type' => '/posts', 'path' => 'blog', 'perPage' => 2 ] ] ] );
unset( $appData['./posts/sections'], $appData['./posts/now'] );
\Nino\Runtime::setSessionValue( $appData, './admin/locale', '' );
\Nino\Runtime::setSessionValue( $appData, './admin/content-locale', '' );
\Nino\Auth::logoutUser( $appData );
unset( $appData['./nino/auth/current'] );

echo "\nThe blocks, the words and the folder\n";
$blocks = [];
foreach( [ 'posts-list', 'posts-entry' ] as $key ) {
	$block = \Nino\Blocks::get( $appData, $key );
	$blocks[$key] = is_array( $block ) === true && in_array( 'posts', $block['features'] ?? [], true ) === true && ( $block['missing'] ?? [] ) === [];
}
check( 'both blocks are valid and name the feature', $blocks === [ 'posts-list' => true, 'posts-entry' => true ] );
check( 'the demo of the group draws', str_contains( $draw( (string) \Nino\Components::groups( $appData )['posts']['demo'] ), 'section-wrap' ) === true );
$words = [ 'de_DE' => (array) include $dir. '/install/text/de_DE.php', 'en_US' => (array) include $dir. '/install/text/en_US.php' ];
$details = [];
foreach( [ 'blog', 'blog/post' ] as $page )
	foreach( [ 'name', 'title', 'description' ] as $detail )
		foreach( $words as $locale => $set )
			if( isset( $set['[[/_nino/webpage/'. $page. '/'. $detail. ']]'] ) === false )
				$details[] = $locale. ' '. $page. ' '. $detail;
check( 'both languages bring the same words, and name, title and description of both pages the section is: the list and the post', array_keys( $words['de_DE'] ) === array_keys( $words['en_US'] ) && $details === [] );

// The list page of a section with no words of its own is titled by the page of the first one, never by the key of a text
\Nino\Filesystem::putFileContent( $appData, $sections::PATH, [ 'sections' => [ 'blog' => [ 'path' => 'blog' ], 'b2' => [ 'path' => 'blog/notes' ] ] ] );
unset( $appData['./posts/sections'] );
\Nino\Html::removeFill( $appData, '/_nino/webpage/b2/title' );
$second = $visit( '/blog/notes' );
$second['/nino/http/response']['uri'] = '/b2';
\Nino\Modules\Posts::callbackIndex( $appData, $second );
$fills = \Nino\Html::getFills( $appData );
check( 'the list of a second section has a title and a description of its own where nobody wrote them: the first section\'s, not the key', ( $fills['[[/_nino/webpage/b2/title]]'] ?? '' ) === $words['de_DE']['[[/_nino/webpage/blog/title]]'] && trim( $words['de_DE']['[[/_nino/webpage/blog/title]]'] ) !== '' && ( $fills['[[/_nino/webpage/b2/description]]'] ?? '' ) !== '' );
\Nino\Filesystem::putFileContent( $appData, $sections::PATH, [ 'sections' => [ 'blog' => [ 'type' => '/posts', 'path' => 'blog', 'perPage' => 2 ] ] ] );
unset( $appData['./posts/sections'] );

check( 'switched off, the posts stay', \Nino\Features::deactivate( $appData, 'posts' ) === true && \Nino\Elements::getElement( $appData, '/posts/first-light', 'de_DE', false ) !== false );
$off = ninoSandbox( 'posts-off' );
$off['./nino/filesystem/path'] = $root;
\Nino\Features::activate( $off, 'basis' );
\Nino\Html::init( $off );
\Nino\Features::registerComponents( $off );
$drawnOff = \Nino\Html::renderSource( $off, '[posts]x[/posts][posts-entry]x[/posts-entry][posts-pager][posts-nav]', \Nino\Html::context( $off ) );
check( 'where the feature is off its four names are registered by nobody, the calls draw nothing and the log says so', $drawnOff === '' && array_intersect( [ 'posts', 'posts-entry', 'posts-pager', 'posts-nav' ], array_keys( \Nino\Components::components( $off ) ) ) === [] && ninoWarnings() !== [] );

$oldWorld = [];
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( str_contains( (string) $file, '/tests/' ) === false && preg_match( '/Feature::shortcode|Modules\\\\Components|\bnino-(?!sanitize)[a-z]|--(?:space|color|radius|fontsize)-|Nino\.ui\./', (string) file_get_contents( (string) $file ) ) === 1 )
		$oldWorld[] = (string) $file;
check( 'no file of the feature names the vocabulary of Nino 1', $oldWorld === [] );


// --- The type the unit installs: what a post's text, its date and its fields' names are -------------------------------------------------

echo "\nThe element type of the unit\n";
// The way of the panel: Elements::save(), which sanitizes by the model of the type - insertElement() writes what it is given
$saveNew = static function( string $slug, array $fields ) use ( &$appData ): array {
	$saved = \Nino\Elements::save( $appData, 'posts', $slug, 'de_DE', $fields, [ 'new' => true ] );
	unset( $appData['./nino/elements/cache'] );
	return $saved;
};
$article = $saveNew( 'article-one', [ 'title' => 'Article', 'date' => $ago( 5 ), 'body' => '<p>Eins</p><p>Zwei</p><ul><li>Drei</li><li>Vier</li></ul>' ] );
check( 'the text of a post saved the way the panel saves it keeps its paragraphs and its list',
	( $article['ok'] ?? false ) === true && ( $article['element']['body'] ?? '' ) === '<p>Eins</p><p>Zwei</p><ul><li>Drei</li><li>Vier</li></ul>' );
check( 'the text of a post that holds paragraphs and a list is drawn with them', ( function() use ( &$appData, $draw, $visit ): bool {
	$visit( '/blog/article-one' );
	$appData['./posts/current'] = '/posts/article-one';
	$drawn = $draw( '[posts-entry][section-col][text .body][/section-col][/posts-entry]' );
	return str_contains( $drawn, '<p>Eins</p><p>Zwei</p><ul><li>Drei</li><li>Vier</li></ul>' ) === true;
} )() );

$draft = $saveNew( 'a-draft', [ 'title' => 'A draft', 'body' => '<p>Not yet</p>' ] );
$draftRequest = $post( 'a-draft' );
check( 'a post saved without a date is accepted, and it is a draft: its page answers 404 and the list does not hold it',
	( $draft['ok'] ?? false ) === true && ( $draftRequest['/nino/http/response']['statusCode'] ?? 200 ) === 404 && in_array( '/posts/a-draft', $listed(), true ) === false
	&& in_array( '/posts/article-one', $listed(), true ) === true );

$labels = [ 'title' => [ 'Titel', 'Title' ], 'summary' => [ 'Kurztext', 'Summary' ], 'date' => [ 'Datum', 'Date' ], 'author' => [ 'Autor', 'Author' ],
	'image' => [ 'Bild', 'Image' ], 'imageAlt' => [ 'Bildbeschreibung', 'Image description' ], 'body' => [ 'Text', 'Text' ], 'tags' => [ 'Schlagworte', 'Tags' ] ];
$wrong = [];
foreach( [ 'de_DE' => 0, 'en_US' => 1 ] as $locale => $at ) {
	$types = array_column( \Nino\Elements::readTypes( $appData, [ 'locale' => $locale ] )['types'] ?? [], null, 'type' );
	$typeModel = $types['posts']['model'] ?? [];
	foreach( $labels as $field => $names )
		if( ( $typeModel[$field]['label'] ?? null ) !== $names[$at] )
			$wrong[] = $locale. ' '. $field;
}
$installed = \Nino\Elements::getElementModel( $appData, '/posts' );
check( 'the installed type names its eight fields in German and in English, and its text is blocks up to 20000 characters',
	$wrong === [] && count( $labels ) === 8 && ( $installed['body']['blocks'] ?? false ) === true && ( $installed['body']['maxlength'] ?? 0 ) === 20000 && isset( $installed['date']['required'] ) === false );
// The words are the type file's own: compared with what it ships, so a change of wording changes no check
$shippedHint = ( include __DIR__. '/../install/posts.php' )['model']['date']['hint'] ?? [];
check( 'the installed type carries a hint at the field date, in German and in English, as the feature ships it',
	is_array( $shippedHint ) === true && ( $shippedHint['de_DE'] ?? '' ) !== '' && ( $shippedHint['en_US'] ?? '' ) !== '' && ( $installed['date']['hint'] ?? null ) === $shippedHint );


// --- The menu: what the unit offers the main menu of the project -------------------------------------------------------------------------

echo "\nThe list page in the main menu\n";

require $root. '/_admin/install/Install.php';

$keypair = openssl_pkey_new( [ 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1' ] );
openssl_pkey_export( $keypair, $privateKey );
$publicKey = openssl_pkey_get_details( $keypair )['key'];

// The index of this run: every feature of the folder, signed with a key of this run's own. The folders are there, so nothing is fetched and nothing is placed
$offers = [];
foreach( glob( dirname( __DIR__, 2 ). '/*', GLOB_ONLYDIR ) ?: [] as $folder ) {

	if( is_file( $folder. '/feature.php' ) === false )
		continue;

	$entry = (array) ( static fn( string $path ): mixed => include $path )( $folder. '/feature.php' );
	$offers[] = [ 'key' => $entry['key'], 'name' => $entry['name'], 'description' => $entry['description'], 'category' => $entry['category'], 'version' => $entry['version'], 'nino' => $entry['nino'], 'php' => [ 'ext' => [] ],
		'requires' => $entry['requires'] ?? [], 'directory' => basename( $folder ), 'archive' => 'https://catalogue.test/'. basename( $folder ). '.tar.gz', 'sha256' => str_repeat( '0', 64 ), 'size' => 1, 'released' => '2026-11-13' ];
}

/*	The applications of the run: the order of the features of applications/website.php and applications/blog.php, written here because a test of a feature is run from a copy below the
	kernel's features/, which has no applications/ beside it (bin/check.sh). The start page is the application's own, as it is there	*/
$website = [ 'basis', 'design', 'theme', 'builder', 'forms', 'consent', 'modeswitch', 'seo' ];
$applications = [];
foreach( [ 'website' => $website, 'blog' => array_merge( array_slice( $website, 0, 8 ), [ 'collections', 'posts', 'search', 'toc', 'progress' ] ) ] as $applicationKey => $applicationFeatures )
	$applications[] = [ 'key' => $applicationKey, 'name' => [ 'en_US' => ucfirst( $applicationKey ), 'de_DE' => ucfirst( $applicationKey ) ], 'description' => [ 'en_US' => 'An application of this run', 'de_DE' => 'Eine Anwendung dieses Laufs' ],
		'features' => $applicationFeatures, 'next' => '/_admin/#builder', 'start' => 'own', 'menu' => null ];

$index = ninoCatalogue( $offers, $applications );
openssl_sign( $index, $signature, $privateKey, OPENSSL_ALGO_SHA256 );
$remote = [ \Nino\Catalogue::DEFAULT_URL => $index, \Nino\Catalogue::DEFAULT_URL. '.sig' => base64_encode( $signature ) ];

/**
 *	A project made by the setup wizard, step by step as a browser takes them: Setup, the account, the application with each of its features, the end
 *
 *	@param		string		$applicationKey		'website' or 'blog'
 *
 *	@return 	array											$appData of the wizard's last request
 */
$wizard = static function( string $applicationKey ) use ( &$remote, $publicKey ): array {

	$app = ninoSandbox( 'posts-menu-'. $applicationKey );
	$dir = ninoSandboxDir( $app );
	register_shutdown_function( static fn() => \Nino\Filesystem::removeDir( $dir ) );

	foreach( [ '/private/templates', '/private/text', '/public/images', '/private/assets' ] as $sub )
		mkdir( $dir. $sub, 0777, true );

	$app['./nino/filesystem/path']	= $GLOBALS['root'];
	$app['/nino/catalogue/key']			= $publicKey;
	$app['/nino/dir']								= '';
	\Nino\Filesystem::putFileContent( $app, '/config.php', [ '/nino/locales/native' => 'de_DE', '/nino/locales/available' => [ 'de_DE', 'en_US' ], '/nino/modules' => [] ] );
	$app['./nino/fetch/stub'] = static function( string $url, array $options ) use ( &$remote ): array {
		return isset( $remote[$url] ) === false ? [ 'ok' => false, 'status' => 404, 'error' => 'http 404' ] : [ 'ok' => true, 'status' => 200, 'body' => $remote[$url] ];
	};
	$app['/nino/html/navs']	= \Nino\AppData::DEFAULTS['/nino/html/navs'];
	$app['/nino/modules']		= [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf' ];
	$_SERVER['REMOTE_ADDR']	= '127.0.0.1';

	ninoCall( $app, [ \Nino\Install\Setup::class, 'apiApply' ], [ 'locales' => [ 'de_DE' ], 'native' => 'de_DE', 'modules' => [] ] );
	ninoCall( $app, [ \Nino\Install\Accounts::class, 'apiCreate' ], [ 'mail' => 'owner@example.com', 'pw' => 'a long enough password' ] );
	$app[ \Nino\Install\Applications::KEY_OVERRIDE ] = $publicKey;

	$step = static function( string $action, array $data ) use ( &$app ): array {
		return ninoCall( $app, [ \Nino\Install\Install::class, 'handlePost' ], $data, $action );
	};

	$step( 'applications/list', [] );
	[ , $plan ] = $step( 'applications/plan', [ 'applications' => [ $applicationKey ] ] );

	foreach( (array) ( $plan['features'] ?? [] ) as $feature )
		$step( 'applications/apply', [ 'applications' => [ $applicationKey ], 'feature' => $feature['key'] ] );

	unset( $app['./nino/features/all'] );
	ninoCall( $app, [ \Nino\Install\Finish::class, 'apiComplete' ], [ 'password' => 'a brand new dev password', 'applications' => [ $applicationKey ] ] );

	return $app;
};

/**
 *	The project as the next request boots it
 */
$boot = static function( array &$project ): array {

	$dir = ninoSandboxDir( $project );
	$booted = [ './nino/uid' => $dir ];
	\Nino\AppData::prepare( $booted );

	foreach( [ 'path' => $dir, 'configpath' => $dir. '/private', 'contentpath' => $dir. '/private', 'publicpath' => $dir. '/public' ] as $part => $path )
		$booted['./nino/filesystem/'. $part] = $path;

	\Nino\Filesystem::init( $booted );
	\Nino\AppData::init( $booted );
	$booted['/nino/dir'] = '';
	\Nino\Locales::init( $booted );
	\Nino\Csrf::init( $booted );
	\Nino\Html::init( $booted );
	\Nino\Auth::init( $booted );
	\Nino\Features::registerAssets( $booted );
	\Nino\Features::registerComponents( $booted );
	\Nino\Modules::callModules( $booted, 'init' );
	\Nino\Features::registerParts( $booted );
	$booted['./nino/locales/current'] = 'de_DE';

	return $booted;
};

/**
 *	One request of it: status and body
 */
$request = static function( array &$project, string $uri ) use ( $boot ): array {

	$booted = $boot( $project );
	$answered = \Nino\request( $booted, [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $uri, 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'example.com', 'HTTPS' => 'on' ] );

	return [ (int) $answered['/nino/http/response']['statusCode'], (string) ( $answered['/nino/http/response']['body'] ?? '' ) ];
};

/**
 *	The links of the main menu in the header of the start page, in their order: what the visitor is offered
 */
$mainMenu = static function( array &$project ) use ( $request ): array {

	[ , $page ] = $request( $project, '/' );
	preg_match( '~<nav[^>]*class="[^"]*header-nav[^"]*"[^>]*>(.*?)</nav>~s', $page, $nav );
	preg_match_all( '~<a [^>]*href="([^"]*)"~', $nav[1] ?? '', $links );

	return $links[1];
};

$stored = static fn( array &$project ): array => \Nino\Filesystem::getFileContent( $project, '/config.php', [] );

/**
 *	The addresses the sitemap names
 */
$listed = static function( array &$project ) use ( $request ): array {

	[ $status, $body ] = $request( $project, '/sitemap.xml' );
	preg_match_all( '~<loc>https?://[^/<]+([^<]*)</loc>~', $body, $found );

	return [ $status, $found[1] ];
};

// A. The application Blog, through the wizard: its main menu is the start page, the contact page and the list - in the order the features are put in
$blog = $wizard( 'blog' );
$config = $stored( $blog );

check( 'a site that the wizard makes with the application Blog has the main menu Start, Contact, Blog: the list is offered after the pages of the feature Theme, as a membership of its Element-URI, and its link answers',
	$mainMenu( $blog ) === [ '/', '/contact', '/blog' ] && ( $config['/nino/html/navroutes']['/blog'] ?? [] ) === [ 'main' => 3 ] && $request( $blog, '/blog' )[0] === 200
	&& ( $config['/nino/features']['posts']['menus'] ?? null ) === [ 'offered' => [ '/blog' ], 'parked' => [] ] );
check( 'the unit offers the list and nothing else: one page, to the main menu - the pages of the project are never in it', method_exists( \Nino\Features::class, 'unitMenus' ) === true && \Nino\Features::unitMenus( (array) \Nino\Features::readUnitManifest( $dir. '/install' ), 'posts' ) === [ 'main' => [ '/blog' ] ] );

// B. The application Website has no list in it, and nothing is made for one
$site = $wizard( 'website' );
$before = $stored( $site );

check( 'a site that the wizard makes with the application Website has the main menu Start, Contact, and no list: nothing of Posts is in the project', $mainMenu( $site ) === [ '/', '/contact' ] && isset( $before['/nino/html/navroutes']['/blog'] ) === false
	&& isset( $before['/nino/features']['posts'] ) === false && $request( $site, '/blog' )[0] === 404 );

// C. Switched on later, in a project with a menu of its own: the list is the last entry, and the project is not changed anywhere else
$settled = static function( array $config ): array {
	unset( $config['/nino/modules'], $config['/nino/features'], $config['/nino/html/navroutes'], $config['/nino/auth/user'] );
	return $config;
};
$templates = static fn( array &$project ): array => array_combine( array_map( 'basename', glob( ninoSandboxDir( $project ). '/private/templates/*.tpl' ) ?: [] ), array_map( 'md5_file', glob( ninoSandboxDir( $project ). '/private/templates/*.tpl' ) ?: [] ) );
$filesBefore = $templates( $site );
$result = \Nino\Features::activate( $site, 'posts' );
$after = $stored( $site );

check( 'Posts switched on in that project puts "Blog" at the end of its main menu and changes nothing else the project has: not its menus, its routes, its other settings or the templates it has',
	$result === true && $mainMenu( $site ) === [ '/', '/contact', '/blog' ] && $after['/nino/html/navroutes']['/blog'] === [ 'main' => 3 ] && $settled( $after ) === $settled( $before )
	&& array_intersect_key( $templates( $site ), $filesBefore ) === $filesBefore );

// D. Off: the entry is not drawn, the list answers 404 and the sitemap does not name it; on again, it is where it was
\Nino\Features::deactivate( $site, 'posts' );
[ , $mapOff ] = $listed( $site );

check( 'Posts switched off: no entry in the menu, /blog answers 404 as it did before the feature, and the sitemap does not list it',
	$mainMenu( $site ) === [ '/', '/contact' ] && $request( $site, '/blog' )[0] === 404 && in_array( '/blog', $mapOff, true ) === false && count( $mapOff ) > 0 );

\Nino\Features::activate( $site, 'posts' );
[ , $mapOn ] = $listed( $site );

check( 'Posts switched on again: the entry is back at its place and the sitemap lists the list', $mainMenu( $site ) === [ '/', '/contact', '/blog' ] && $request( $site, '/blog' )[0] === 200 && in_array( '/blog', $mapOn, true ) === true );

// ...and while it is off the entry is parked, so that a save of the menu in the panel has nothing of it to lose
\Nino\Features::deactivate( $site, 'posts' );
$parkedAway = isset( $stored( $site )['/nino/html/navroutes']['/blog'] ) === false;
$booted = $boot( $site );
\Nino\Auth::loginUser( $booted, 'owner@example.com', 'a long enough password' );
[ $saved ] = ninoCall( $booted, [ \Nino\Modules\Navigation\Admin::class, 'apiSave' ], [ 'key' => 'main', 'originalKey' => 'main', 'entries' => [ '/contact', '/' ] ] );
\Nino\Features::activate( $site, 'posts' );

check( 'a menu saved in the Navigations panel while Posts is off does not cost the entry: with the feature on again it is the last of the menu',
	$parkedAway === true && $saved === 200 && $mainMenu( $site ) === [ '/contact', '/', '/blog' ] );

// E. The project took the entry out - in the panel of the menus, as it does - and it does not come back
$booted = $boot( $site );
\Nino\Auth::loginUser( $booted, 'owner@example.com', 'a long enough password' );
[ $saved ] = ninoCall( $booted, [ \Nino\Modules\Navigation\Admin::class, 'apiSave' ], [ 'key' => 'main', 'originalKey' => 'main', 'entries' => [ '/', '/contact' ] ] );
\Nino\Features::deactivate( $site, 'posts' );
\Nino\Features::activate( $site, 'posts' );
$report = null;
\Nino\Features::activate( $site, 'posts', [], $report, true );

check( 'an entry that the project took out of the menu does not come back: not by switching the feature off and on, not by applying its content again, and the list is still there',
	$saved === 200 && $mainMenu( $site ) === [ '/', '/contact' ] && isset( $stored( $site )['/nino/html/navroutes']['/blog'] ) === false && $request( $site, '/blog' )[0] === 200 );

// F. A project that moves the path of the default section: the entry is the section's, and follows it
$moved = $wizard( 'blog' );
\Nino\Filesystem::putFileContent( $moved, $sections::PATH, [ 'sections' => [ 'blog' => [ 'type' => '/posts', 'path' => 'news' ] ] ] );

check( 'when the project moves the path of the default section the entry follows it: the menu links to the new path and the old one answers 404 - there is no entry that points at nothing',
	$mainMenu( $moved ) === [ '/', '/contact', '/news' ] && $request( $moved, '/news' )[0] === 200 && $request( $moved, '/blog' )[0] === 404 );

\Nino\Filesystem::putFileContent( $moved, $sections::PATH, [ 'sections' => [] ] );

check( 'when the project takes the section away there is no entry and no page: the menu has the pages of the project and the addresses answer 404, never an empty page',
	$mainMenu( $moved ) === [ '/', '/contact' ] && $request( $moved, '/blog' )[0] === 404 && $request( $moved, '/news' )[0] === 404 );

// G. Removed: nothing is left, and the address is the project's
$gone = $wizard( 'blog' );
\Nino\Features::deactivate( $gone, 'posts' );
$removed = \Nino\Features::remove( $gone, 'posts' );
$left = $stored( $gone );
[ , $mapGone ] = $listed( $gone );

check( 'Posts removed takes its entry with it: nothing of it is left under navroutes, the menu has the pages of the project, /blog answers 404 and the sitemap does not list it',
	$removed === true && isset( $left['/nino/html/navroutes']['/blog'] ) === false && $mainMenu( $gone ) === [ '/', '/contact' ] && $request( $gone, '/blog' )[0] === 404 && in_array( '/blog', $mapGone, true ) === false && count( $mapGone ) > 0 );

$own = \Nino\Pages::put( $gone, [ 'uri' => '/blog', 'httpUris' => [ '' => '/blog' ], 'template' => 'page-home', 'text' => [ 'de_DE' => [ 'name' => 'Eigene', 'title' => 'Eigene', 'description' => '' ], 'en_US' => [ 'name' => 'Own', 'title' => 'Own', 'description' => '' ] ] ] );

check( 'a page of the project can be made under /blog once Posts is removed - no route of the feature holds the address - and it answers', isset( $own['error'] ) === false && $request( $gone, '/blog' )[0] === 200 );

ninoDone( $appData );
