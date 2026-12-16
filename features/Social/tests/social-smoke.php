<?php
declare(strict_types=1);

// The test of the feature Social: structure and behaviour, one pin each, and the security boundary named in its labels.
// php features/Social/tests/social-smoke.php
$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

$dir = dirname( __DIR__ );
$manifest = \Nino\Features::manifest( $dir );
check( 'the manifest validates and is written for this kernel', is_array( $manifest ) === true && $manifest['key'] === 'social' && \Nino\Features::satisfies( (string) $manifest['nino'] ) === true );

// The elements of a project: the type the unit installs, with the links it ships, and what a test adds to it
$type = require $dir. '/install/social.php';
$setElements = static function( array &$appData, array $links ) use ( $type ): void {

	$data = $type;
	$data['*'] = [ '*' => [ 'hidden' => false ] ] + $links;
	\Nino\Filesystem::putFileContent( $appData, '/elements/social.php', $data );
};
$site = static function( array $links = [], string $locale = 'de_DE' ) use ( $root, $setElements ): array {

	$appData = ninoSandbox( 'social' );
	$appData['./nino/locales/current'] = $locale;
	$appData['./nino/filesystem/path'] = $root;
	$appData['/nino/modules'] = [ '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Social', '\\Nino\\Modules\\Elements' ];
	\Nino\Html::init( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
	$setElements( $appData, $links );

	return $appData;
};
$draw = static fn( array &$appData, string $source ): string => trim( \Nino\Html::renderSource( $appData, $source, [ 'template' => 'page-home' ] + \Nino\Html::context( $appData ) ) );

$appData = $site( $type['*'] + [] );
$shipped = $site( array_diff_key( $type['*'], [ '*' => 1 ] ) );
check( 'the folders are read without a warning', ninoWarnings() === [] && \Nino\Features::componentProblems( $appData, 'social' ) === [] );

$schemas = \Nino\Components::components( $appData );
$names = [ 'social', 'social-link', 'social-icon' ];
check( 'the three components are registered in their group, with a label in both languages, an icon of the table and a standard part',
	array_filter( $names, static fn( string $name ): bool => ( $schemas[$name]['group'] ?? '' ) !== 'social' || isset( $schemas[$name]['label']['de_DE'], $schemas[$name]['label']['en_US'] ) === false || in_array( $schemas[$name]['icon'] ?? '', \Nino\Components::ICONS, true ) === false ) === []
	&& ( \Nino\Components::groups( $appData )['social']['part'] ?? false ) === true );
check( 'every attribute has a label in both languages', array_filter( $names, static fn( string $name ): bool => array_filter( $schemas[$name]['attributes'] ?? [], static fn( array $a ): bool => isset( $a['label']['de_DE'], $a['label']['en_US'] ) === false ) !== [] ) === [] );
check( 'the standard part keeps the rule of mixing', \Nino\Components::partProblems( (string) file_get_contents( $dir. '/groups/social/part/part.css' ), $names ) === [] );
check( 'a tool offers the list in a column, in the foot and in the actions of the header',
	array_filter( [ 'section-col', 'footer-col', 'header-actions' ], static fn( string $place ): bool => array_diff( $names, \Nino\Components::allowed( $appData, $place ) ) !== [] ) === [] );
check( 'the group has a size, a direction and a gap as tokens, and two looks besides the plain one', array_map( static fn( array $token ): string => $token['kind'], \Nino\Components::groups( $appData )['social']['tokens'] ?? [] ) === [ 'social.size' => 'length', 'social.direction' => 'choice', 'social.gap' => 'space' ]
	&& ( \Nino\Components::looks( $appData, 'social' )['looks'] ?? [] ) !== [] && array_keys( \Nino\Components::looks( $appData, 'social' )['looks'] ) === [ 'regular', 'badges', 'outline' ] );
check( 'the direction is a choice of the row and the column, with a label in both languages', array_keys( \Nino\Components::groups( $appData )['social']['tokens']['social.direction']['options'] ?? [] ) === [ 'row', 'column' ]
	&& array_filter( \Nino\Components::groups( $appData )['social']['tokens'] ?? [], static fn( array $t ): bool => isset( $t['label']['de_DE'], $t['label']['en_US'] ) === false ) === [] );
// The part as a browser reads it, comments cut: the body of the block behind a prelude and the part without that block; the first :root rule; whitespace folded
$cssOf = static fn( string $file ): string => (string) preg_replace( '~/\*.*?\*/~s', '', (string) file_get_contents( $file ) );
$blockOf = static function( string $css, string $prelude ): array {
	$at = strpos( $css, $prelude. ' {' );
	if( $at === false )
		return [ '', $css ];
	$from = $at + strlen( $prelude ) + 2;
	$depth = 1;
	for( $to = $from; $to < strlen( $css ) && $depth > 0; $to++ )
		$depth += $css[$to] === '{' ? 1 : ( $css[$to] === '}' ? -1 : 0 );
	return [ trim( (string) preg_replace( '/\s+/', ' ', substr( $css, $from, $to - $from - 1 ) ) ), substr( $css, 0, $at ). substr( $css, $to ) ];
};
$rootOf = static fn( string $css ): string => preg_match( '/:root \{([^}]*)\}/', $css, $found ) === 1 ? (string) preg_replace( '/\s+/', ' ', $found[1] ) : '';
$plain = $cssOf( $dir. '/groups/social/part/part.css' );
[ $column, $rest ] = $blockOf( $plain, '@container style( --social-direction: column )' );
check( 'the standard direction is the row, which the list reads as the direction of its own', str_contains( $rootOf( $plain ), '--social-direction: row;' ) === true && preg_match( '/\n\.social \{[^}]*flex-direction: var\(--social-direction\);/', $rest ) === 1
	// The rule sets the direction once: a flex-flow, or a second flex-direction, after it would reset it to the row
	&& preg_match( '/\n\.social \{([^}]*)\}/', $rest, $social ) === 1 && substr_count( $social[1], 'flex-direction' ) === 1 && str_contains( $social[1], 'flex-flow' ) === false );
check( 'the links stand at the start of the column inside the gate of the column and nowhere else', $column === '.social-item { align-self: flex-start; }' && str_contains( $rest, 'align-self' ) === false );

// The list
$html = $draw( $appData, '[social show="both"]' );
check( 'the list draws a link for each link that is not hidden, in the order of the position, each with the icon of its own',
	preg_match_all( '#<a class="social-link" href="([^"]+)"#', $html, $found ) === 4 && $found[1] === [ 'https://www.instagram.com/', 'https://www.facebook.com/', 'https://www.youtube.com/', 'https://t.me/' ]
	&& substr_count( $html, '<svg' ) === 4 && str_starts_with( $html, '<ul class="social social--show-both">' ) === true );
$positions = $site( [
	'late'	=> [ 'title' => 'Late', 'icon' => 'rss', 'link' => 'https://example.org/late', 'order' => 0 ],
	'two'		=> [ 'title' => 'Two', 'icon' => 'blog', 'link' => 'https://example.org/two', 'order' => 20 ],
	'one'		=> [ 'title' => 'One', 'icon' => 'blog', 'link' => 'https://example.org/one', 'order' => 5 ],
	'gone'	=> [ 'title' => 'Gone', 'icon' => 'blog', 'link' => 'https://example.org/gone', 'order' => 1, 'hidden' => true ],
] );
check( 'a hidden link is left out, a position that is none goes last', preg_match_all( '#href="https://example.org/([a-z]+)"#', $draw( $positions, '[social]' ), $order ) === 3 && $order[1] === [ 'one', 'two', 'late' ] );
check( 'only picks by id and keeps the order of the positions, exclude leaves some out',
	substr_count( $draw( $appData, '[social only="youtube, instagram, nobody"]' ), '<li class' ) === 2 && str_contains( $draw( $appData, '[social only="youtube,instagram"]' ), 'instagram.com/"' ) === true
	&& substr_count( $draw( $appData, '[social exclude="telegram"]' ), '<li class' ) === 3 && str_contains( $draw( $appData, '[social exclude="telegram"]' ), 't.me' ) === false );
check( 'show is a class, and the icon alone, the name alone and both are all drawn with the name of the link in the page',
	str_contains( $draw( $appData, '[social show="icon"]' ), 'social-link social-link--show-icon' ) === true && substr_count( $draw( $appData, '[social show="icon"]' ), 'class="social-label"' ) === 4
	&& substr_count( $draw( $appData, '[social show="text"]' ), '<svg' ) === 0 && substr_count( $draw( $appData, '[social show="text"]' ), 'class="social-label"' ) === 4
	&& substr_count( $draw( $appData, '[social show="both"]' ), '<svg' ) === 4 && str_contains( $draw( $appData, '[social show="both"]' ), 'social-link--show-' ) === false && str_contains( $draw( $appData, '[social]' ), 'social-link--show-icon' ) === true );
check( 'a size and a look are classes of the register', str_contains( $draw( $appData, '[social size="large" look="badges"]' ), 'class="social social--size-large social--look-badges"' ) === true
	&& str_contains( $draw( $appData, '[social size="huge" look="neon"]' ), 'class="social"' ) === true );
check( 'with no link left the list draws nothing', $draw( $site( [] ), '[social]' ) === '' && $draw( $appData, '[social only="nobody"]' ) === '' );

// SECURITY: the address of a link is held to a list of schemes
$hostile = $site( [
	'js'		=> [ 'title' => 'Js', 'icon' => 'blog', 'link' => 'javascript:alert(1)', 'order' => 10 ],
	'jsu'		=> [ 'title' => 'JsU', 'icon' => 'blog', 'link' => 'JavaScript:alert(1)', 'order' => 11 ],
	'tab'		=> [ 'title' => 'Tab', 'icon' => 'blog', 'link' => "java\tscript:alert(1)", 'order' => 12 ],
	'data'	=> [ 'title' => 'Data', 'icon' => 'blog', 'link' => 'data:text/html;base64,PHNjcmlwdD4=', 'order' => 13 ],
	'vb'		=> [ 'title' => 'Vb', 'icon' => 'blog', 'link' => 'vbscript:msgbox(1)', 'order' => 14 ],
	'proto'	=> [ 'title' => 'Proto', 'icon' => 'blog', 'link' => '//evil.example/x', 'order' => 15 ],
	'back'	=> [ 'title' => 'Back', 'icon' => 'blog', 'link' => '/\\evil.example/x', 'order' => 16 ],
	'space'	=> [ 'title' => 'Space', 'icon' => 'blog', 'link' => 'https://example.org/a b', 'order' => 17 ],
	'user'	=> [ 'title' => 'User', 'icon' => 'blog', 'link' => 'https://good.example@evil.example/', 'order' => 18 ],
	'bare'	=> [ 'title' => 'Bare', 'icon' => 'blog', 'link' => 'example.org', 'order' => 19 ],
	'ok'		=> [ 'title' => 'Ok', 'icon' => 'blog', 'link' => 'https://example.org/ok', 'order' => 30 ],
] );
$html = $draw( $hostile, '[social]' );
check( 'the address of a link is held to a list of schemes: javascript, data, vbscript, a host without a scheme, a tab, a space and user@host are left out',
	preg_match_all( '#href="([^"]*)"#', $html, $found ) === 1 && $found[1] === [ 'https://example.org/ok' ] && str_contains( strtolower( $html ), 'javascript' ) === false );
check( 'the address check answers the schemes a link may have and nothing else',
	\Nino\Modules\Social::safeUrl( 'https://example.org/' ) !== null && \Nino\Modules\Social::safeUrl( 'mailto:a@example.org' ) !== null && \Nino\Modules\Social::safeUrl( 'tel:+49123' ) !== null && \Nino\Modules\Social::safeUrl( '/contact' ) !== null
	&& \Nino\Modules\Social::safeUrl( 'ftp://example.org/' ) === null && \Nino\Modules\Social::safeUrl( 'javascript:alert(1)' ) === null );

// SECURITY: rel and target
$mixed = $site( [
	'web'		=> [ 'title' => 'Web', 'icon' => 'website', 'link' => 'https://example.org/', 'order' => 10 ],
	'plain'	=> [ 'title' => 'Plain', 'icon' => 'website', 'link' => 'http://example.org/', 'order' => 20 ],
	'mail'	=> [ 'title' => 'Mail', 'icon' => 'mail', 'link' => 'mailto:a@example.org', 'order' => 30 ],
	'tel'		=> [ 'title' => 'Tel', 'icon' => 'phone', 'link' => 'tel:+49123', 'order' => 40 ],
	'path'	=> [ 'title' => 'Path', 'icon' => 'map', 'link' => '/contact', 'order' => 50 ],
] );
preg_match_all( '#<a [^>]*>#', $draw( $mixed, '[social]' ), $anchors );
check( 'an address on the web opens in a new tab with rel="me noopener", a mail, a phone and a path of the site carry neither',
	count( $anchors[0] ) === 5 && array_values( array_map( static fn( string $a ): bool => str_contains( $a, ' target="_blank" rel="me noopener">' ), $anchors[0] ) ) === [ true, true, false, false, false ]
	&& str_contains( $anchors[0][4], 'href="/contact"' ) === true && str_contains( $anchors[0][4], 'rel=' ) === false );
check( 'a path of the site gets the directory the site is served from', ( static function() use ( $mixed, $draw ): bool { $mixed['/nino/dir'] = '/shop'; return str_contains( $draw( $mixed, '[social]' ), 'href="/shop/contact"' ); } )() === true );

// SECURITY: an svg is a file of the feature, never put together from what a project holds
$icons = $site( [
	'a'		=> [ 'title' => 'A', 'icon' => '../../../../etc/passwd', 'link' => 'https://example.org/a', 'order' => 10 ],
	'b'		=> [ 'title' => 'B', 'icon' => '<svg onload=alert(1)>', 'link' => 'https://example.org/b', 'order' => 20 ],
	'c'		=> [ 'title' => 'C', 'icon' => 'LICENSE', 'link' => 'https://example.org/c', 'order' => 30 ],
	'd'		=> [ 'title' => 'D', 'icon' => 'github.svg', 'link' => 'https://example.org/d', 'order' => 40 ],
	'e'		=> [ 'title' => 'E', 'icon' => 'github', 'link' => 'https://example.org/e', 'order' => 50 ],
] );
$html = $draw( $icons, '[social]' );
$files = array_map( static fn( string $file ): string => basename( $file, '.svg' ), glob( $dir. '/icons/*.svg' ) ?: [] );
sort( $files );
$listed = \Nino\Modules\Social::ICONS;
sort( $listed );
check( 'an icon that is none of the list draws the link icon: the file, the markup and the traversal of an element are never read',
	substr_count( $html, '<svg' ) === 5 && substr_count( $html, 'onload' ) === 0 && substr_count( $html, 'passwd' ) === 0 && substr_count( $html, 'Permission' ) === 0
	&& substr_count( $html, trim( (string) \Nino\Filesystem::getFileContent( $icons, '/features/Social/icons/link.svg', '' ) ) ) === 4 && substr_count( $html, trim( (string) \Nino\Filesystem::getFileContent( $icons, '/features/Social/icons/github.svg', '' ) ) ) === 1 );
check( 'the list of icons is the files of the feature, the options of the element type and the options of the component, and each file is an svg that holds no script',
	$listed === $files && array_diff( $type['model']['icon']['options'], $listed ) === []
	&& array_diff( $listed, $type['model']['icon']['options'] ) === [] && array_keys( \Nino\Modules\Social::iconOptions( $appData, 'name' ) ) === \Nino\Modules\Social::ICONS
	&& array_filter( $files, static function( string $name ) use ( $dir ): bool {
		$svg = trim( (string) file_get_contents( $dir. '/icons/'. $name. '.svg' ) );
		return str_starts_with( $svg, '<svg' ) === false || preg_match( '/<script|<foreignObject|\son[a-z]+\s*=|javascript:|<a\s|href\s*=/i', $svg ) === 1;
	} ) === [] );

// An icon has a name for a screen reader: in a link the name of the link, alone the one the call gives it
check( 'each link has its name as text, whatever it shows, and the icon in it is hidden from a screen reader',
	array_filter( [ 'icon', 'text', 'both' ], static function( string $show ) use ( $appData, $draw ): bool {
		$html = $draw( $appData, '[social show="'. $show. '"]' );
		return preg_match_all( '#<a [^>]*>(.*?)</a>#s', $html, $links ) !== 4 || array_filter( $links[1], static fn( string $inner ): bool => preg_match( '#<span class="social-label">[^<]+</span>#', $inner ) !== 1 ) !== []
			|| substr_count( $html, 'aria-hidden="true"><svg' ) !== ( $show === 'text' ? 0 : 4 );
	} ) === [] );
$named = $draw( $appData, '[social-icon name="telegram" label="Telegram"]' );
check( 'an icon alone is named by its label, and hidden where a word stands beside it',
	str_contains( $named, 'role="img" aria-label="Telegram"' ) === true && str_contains( $named, 'aria-hidden="true"><svg' ) === false
	&& str_contains( $draw( $appData, '[social-icon name="telegram"]' ), 'aria-hidden="true"><svg' ) === true && str_contains( $draw( $appData, '[social-icon name="telegram"]' ), 'aria-label' ) === false
	&& str_contains( $draw( $appData, '[social-icon name="nothing" label="x"]' ), 'github' ) === false && substr_count( $draw( $appData, '[social-icon name="nothing"]' ), '<svg' ) === 1 );

// The single link
$one = $draw( $appData, '[social-link profile="youtube"]' );
check( 'one link is drawn with icon and name, and a profile that is none draws nothing',
	str_starts_with( $one, '<a class="social-link" href="https://www.youtube.com/" target="_blank" rel="me noopener">' ) === true && substr_count( $one, '<svg' ) === 1
	&& $draw( $appData, '[social-link profile="nobody"]' ) === '' && $draw( $appData, '[social-link]' ) === '' && $draw( $appData, '[social-link profile="../x"]' ) === '' );
check( 'the options of a profile are the links to draw', array_keys( \Nino\Modules\Social::linkOptions( $appData, 'profile' ) ) === [ 'instagram', 'facebook', 'youtube', 'telegram' ] );

// SECURITY: what an element holds is text
$words = "[csrf] [[/project/company/general/name]] [template /templates/evil] <script>alert(1)</script> \"><img src=x onerror=alert(1)>";
$text = $site( [ 'x' => [ 'title' => $words, 'icon' => 'blog', 'link' => 'https://example.org/?a=1&b="2"', 'order' => 10 ] ] );
$html = $draw( $text, '[social show="both"]' ). $draw( $text, '[social-link profile="x"]' ). $draw( $text, '[social-icon label="\"><script>alert(1)</script> [csrf]"]' );
check( 'the name and the address of a link are text: a call, a fill, a tag and a quote in them stay what they are',
	str_contains( $html, '<script' ) === false && str_contains( $html, '<img' ) === false && str_contains( $html, 'name="csrf"' ) === false && str_contains( $html, 'evil' ) === true
	&& str_contains( $html, '[[/project/company/general/name]]' ) === true && str_contains( $html, 'href="https://example.org/?a=1&amp;b=&quot;2&quot;"' ) === true && substr_count( $html, '&amp;amp;' ) === 0 );

$groups = \Nino\Components::groups( $appData );
check( 'the demo of the group is read without a note and draws the list three times', ( $groups['social']['demo'] ?? '' ) !== '' && substr_count( $draw( $appData, $groups['social']['demo'] ), '<ul class="social' ) === 3 );
$block = \Nino\Blocks::get( $appData, 'social-row' );
check( 'the block is listed with the feature as its origin, valid and without a missing feature', is_array( $block ) === true && in_array( 'social', $block['features'] ?? [], true ) === true && ( $block['missing'] ?? [] ) === [] && \Nino\Blocks::rejected( $appData ) === [] );
check( 'the block reads no key of the project and draws the list', preg_match( '#\[\[|/project/|\s/#', (string) file_get_contents( $dir. '/blocks/social-row/block.tpl' ) ) !== 1 && str_contains( $draw( $appData, (string) file_get_contents( $dir. '/blocks/social-row/block.tpl' ) ), '<ul class="social">' ) === true );
check( 'the part is in the style bundle', str_contains( \Nino\Modules\Assets::stylesheet( $appData, '/.cache/style.css' ), '.social-link' ) === true );

// share="1": the links that pass this page on. The page is the request: its path, with no query, and the domain of the project
// as the head writes canonical; the title is the one the head writes, which a page may set at run time
$baseLinks = array_diff_key( $type['*'], [ '*' => 1 ] ) + [ 'mail' => [ 'title' => 'Mail', 'icon' => 'mail', 'link' => 'mailto:a@example.org', 'order' => 50 ] ];

// The bytes of the seven calls as the list, the link and the icon wrote them before the switch was added: sha1 and length, made by
// rendering these calls over this very fixture with the files of that state. A list without the switch, and with share="0", is the same bytes
$base = $site( $baseLinks );
$bytes = [
	'[social]'																											=> [ 'bb2ddb7e177e710add1e7d64b549234c0c191bdc', 3016 ],
	'[social show="both"]'																					=> [ 'ccd30cf5864b0b5b7c685660e126cba777cf64f9', 2919 ],
	'[social show="text" size="large" look="badges"]'								=> [ '2d5e8d530e56ce98f859a16636277a142d7f30cd', 966 ],
	'[social only="instagram,mail"]'																=> [ 'de98de823198dfbd2c7701ef7d5d383c4c4e36a3', 1172 ],
	'[social exclude="telegram" look="outline"]'										=> [ 'db8248b3e5d9f3e1c8f995ebe9ee614dd205b5f7', 2408 ],
	'[social-link profile="instagram" show="both"]'									=> [ 'c67accc0ec61320ac6e61d64702687781c512af0', 575 ],
	'[social-icon name="telegram" label="Telegram"]'								=> [ '5f19baab9b01b7888dca38aceb1ec57eb78487b6', 467 ],
];
$changed = [];
foreach( $bytes as $call => [ $sha, $length ] ) {

	$out = \Nino\Html::renderSource( $base, $call, [ 'template' => 'page-home' ] + \Nino\Html::context( $base ) );

	if( sha1( $out ) !== $sha || strlen( $out ) !== $length )
		$changed[] = $call;

	// The switch is a list's: the two calls that are no list have none, and the list says it is off with the same bytes
	if( str_starts_with( $call, '[social ' ) === true || $call === '[social]' ) {

		$off = \Nino\Html::renderSource( $base, str_replace( '[social', '[social share="0"', $call ), [ 'template' => 'page-home' ] + \Nino\Html::context( $base ) );

		if( sha1( $off ) !== $sha || strlen( $off ) !== $length )
			$changed[] = $call. ' with share="0"';
	}
}
check( 'with the switch off, in either way, the seven calls of the list, the link and the icon are the same bytes as without the switch', $changed === [] );
check( 'without the switch the list has no name for a screen reader and no space where it would stand', str_starts_with( $draw( $base, '[social]' ), '<ul class="social">' ) === true && str_contains( $draw( $base, '[social share="0"]' ), 'aria-label' ) === false );

// A page of the site as a visitor asks for it: the project's domain, a path, and a title the page may have set
$words = [];
foreach( [ 'de_DE', 'en_US' ] as $language )
	foreach( require $dir. '/install/text/'. $language. '.php' as $key => $word )
		if( str_starts_with( $key, '[[/feature/social/share/' ) === true )
			$words[$language][substr( $key, 2, -2 )] = $word;
// A word of the links as the unit's file holds it, escaped as an attribute and a text of the page are
$shared = static fn( string $name, string $language = 'de_DE' ): string => htmlspecialchars( $words[$language]['/feature/social/share/'. $name], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );

$shareSite = static function( string $uri = '/blog/post', ?string $title = 'Beitrag', ?string $domain = 'www.example.com', string $locale = 'de_DE', ?string $route = null ) use ( $site, $baseLinks, $words ): array {

	// $route is the page of the response where it is not the path asked for (a post at /blog/<slug> is the page /blog/post): the kernel sets it as
	// a fill once the route is known, while the copy of the request that getRequest() answers still has the path asked for
	$route ??= $uri;
	$appData = $site( $baseLinks, $locale );
	$fills = $words[$locale] + ( $title === null ? [] : [ '/_nino/webpage'. $route. '/title' => $title ] ) + ( $domain === null ? [] : [ '/project/website/general/url' => $domain ] ) + [ '/nino/http/response/uri' => $route ];
	\Nino\Html::addFills( $appData, $fills, '*' );
	array_unshift( $appData['./nino/http/requests'], [ '/nino/http/request' => [ 'uri' => $uri, 'host' => 'evil.example' ], '/nino/http/response' => [ 'uri' => $uri ] ] );

	return $appData;
};
$names = [ 'whatsapp', 'mail', 'linkedin', 'facebook', 'telegram', 'xing', 'bluesky', 'threads' ];
$hostile = 'A & B "q" <b>x</b> [csrf] [[/project/company/general/name]] [template /templates/evil] Ü 😀 100% [x';
$uri = '/seite%20eins?a=1&b=%22#frag';
$page = $shareSite( $uri, \Nino\Html::fieldValue( $hostile, [] ) );
$url = 'https://www.example.com'. $uri;
$expect = [
	'whatsapp'	=> [ 'wa.me', '/', [ 'text' => $hostile. ' – '. $url ] ],
	'mail'			=> [ '', '', [ 'subject' => $hostile, 'body' => $url ] ],
	'linkedin'	=> [ 'www.linkedin.com', '/sharing/share-offsite/', [ 'url' => $url ] ],
	'facebook'	=> [ 'www.facebook.com', '/sharer/sharer.php', [ 'u' => $url ] ],
	'telegram'	=> [ 't.me', '/share/url', [ 'url' => $url, 'text' => $hostile ] ],
	'xing'			=> [ 'www.xing.com', '/spi/shares/new', [ 'url' => $url ] ],
	'bluesky'		=> [ 'bsky.app', '/intent/compose', [ 'text' => $hostile. ' '. $url ] ],
	'threads'		=> [ 'www.threads.com', '/intent/post', [ 'text' => $hostile, 'url' => $url ] ],
];
$wrong = [];
foreach( $names as $name ) {

	$html = $draw( $page, '[social share="1" show="both" only="'. $name. '"]' );

	if( preg_match_all( '#<a [^>]*href="([^"]*)"#', $html, $found ) !== 1 ) {
		$wrong[$name] = 'no single link';
		continue;
	}

	// What the browser sees: the entities of the attribute read, then the address taken apart
	$href = html_entity_decode( $found[1][0], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$parts = parse_url( $href );
	parse_str( (string) ( $parts['query'] ?? '' ), $query );
	[ $host, $path, $values ] = $expect[$name];

	if( $parts === false || ( $parts['scheme'] ?? '' ) !== ( $name === 'mail' ? 'mailto' : 'https' ) || ( $parts['host'] ?? '' ) !== $host || ( $parts['path'] ?? '' ) !== $path || $query !== $values
		|| preg_match( '#^[A-Za-z0-9:/?=&%._~-]+$#D', $href ) !== 1 )
		$wrong[$name] = $href;

	// Text from the page's own words: no tag, no call, no fill, no new attribute came out of the title
	if( preg_match( '#<(?!/?(?:ul|li|a|span|svg|path|circle|rect|line|polyline|g)\b)#i', $html ) === 1 || str_contains( $html, '[csrf]' ) === true || str_contains( $html, '[template' ) === true || str_contains( $html, 'name="csrf"' ) === true
		|| str_contains( $html, '[[/project' ) === true || str_contains( $html, 'evil.example' ) === true || substr_count( $html, '<a ' ) !== 1 )
		$wrong[$name. ' markup'] = $html;
}
check( 'each target is a valid address that carries the title and the address of the page back out exactly - an ampersand, quotes, a tag, a call, a fill, an umlaut, an emoji, a percent sign and a bracket in the title, a query and a fragment in the path - and no markup, call or fill comes of it', $wrong === [] );

$html = $draw( $page, '[social share="1"]' );
check( 'the title and the address of the page are the words of the links only: the list is eight links and the names are the words of the feature, escaped once',
	substr_count( $html, '<li class="social-item">' ) === 8 && str_contains( $html, '<span class="social-label">'. $shared( 'whatsapp' ). '</span>' ) === true && str_contains( $html, '<span class="social-label">'. $shared( 'mail' ). '</span>' ) === true
	&& str_contains( $html, '&amp;amp;' ) === false );

// The domain is the text of the project, never the host of the request
$none = [ 'missing' => $shareSite( '/blog/post', 'Beitrag', null ), 'empty' => $shareSite( '/blog/post', 'Beitrag', '' ), 'blank' => $shareSite( '/blog/post', 'Beitrag', '  ' ), 'not a domain' => $shareSite( '/blog/post', 'Beitrag', 'a b.example' ), 'a scheme' => $shareSite( '/blog/post', 'Beitrag', 'https://x.example' ), 'a user' => $shareSite( '/blog/post', 'Beitrag', 'a@x.example' ) ];
check( 'without the domain of the project - none, empty, no domain - the list draws nothing',
	array_filter( $none, static function( array $appData ) use ( $draw ): bool { return $draw( $appData, '[social share="1"]' ) !== ''; } ) === [] );
$html = html_entity_decode( $draw( $shareSite( '/kontakt', 'Kontakt', 'shop.example.org' ), '[social share="1" only="facebook"]' ), ENT_QUOTES | ENT_HTML5 );
check( 'the address is https:// and the text of the project and the path of the request, and the host the request came with is in none of it', str_contains( $html, 'u=https%3A%2F%2Fshop.example.org%2Fkontakt"' ) === true && str_contains( $html, 'evil' ) === false );
check( 'a page with no title is shared by its address alone', str_contains( $draw( $shareSite( '/kontakt', null ), '[social share="1" only="whatsapp"]' ), 'text=https%3A%2F%2Fwww.example.com%2Fkontakt"' ) === true
	&& str_contains( $draw( $shareSite( '/kontakt', null ), '[social share="1" only="bluesky"]' ), 'text=https%3A%2F%2Fwww.example.com%2Fkontakt"' ) === true );
check( 'the title is the one of the response, as the head reads it, and a title that stands in none of the keys of this page is none',
	str_contains( $draw( $shareSite( '/kontakt', 'Kontakt' ), '[social share="1" only="telegram"]' ), '&amp;text=Kontakt"' ) === true && str_contains( $draw( $shareSite( '/kontakt', 'Kontakt' ), '[social share="1" only="telegram"]' ), '/nino/' ) === false
	&& str_contains( $draw( $shareSite( '/kontakt', null ), '[social share="1" only="telegram"]' ), '&amp;text="' ) === true );

$post = $draw( $shareSite( '/blog/post-1', 'Beitrag 1', 'www.example.com', 'de_DE', '/blog/post' ), '[social share="1" only="telegram"]' );
check( 'on the page of a post the address is the one asked for and the title is the one of the page the route made of it, as the head reads it', str_contains( $post, 'url=https%3A%2F%2Fwww.example.com%2Fblog%2Fpost-1&amp;text=Beitrag%201"' ) === true );

// The names, the order and the setting
$targets = static function( string $html ): array {

	preg_match_all( '#href="([^"]+)"#', html_entity_decode( $html ), $hrefs );

	return array_map( static fn( string $href ): string => match( true ) {
		str_starts_with( $href, 'https://wa.me' ) => 'whatsapp', str_starts_with( $href, 'mailto:' ) => 'mail', str_contains( $href, 'linkedin' ) === true => 'linkedin', str_contains( $href, 'facebook' ) === true => 'facebook',
		str_starts_with( $href, 'https://t.me' ) => 'telegram', str_contains( $href, 'xing' ) === true => 'xing', str_contains( $href, 'bsky' ) === true => 'bluesky', default => 'threads',
	}, $hrefs[1] );
};
$html = $draw( $page, '[social share="1"]' );
$iconless = [];
foreach( $names as $name ) {

	$icon = trim( (string) file_get_contents( $dir. '/icons/'. $name. '.svg' ) );
	$one = $draw( $page, '[social share="1" only="'. $name. '"]' );

	// The svg of the file of the target sits in the link of that target, and no other
	if( substr_count( $one, '<svg' ) !== 1 || str_contains( $one, $icon ) === false )
		$iconless[] = $name;
}
check( 'by default the eight are drawn, in the order of their default, each with the icon of its own: the svg of icons/<target>.svg is in the link of that target', $targets( $html ) === $names && substr_count( $html, '<svg' ) === 8
	&& array_diff( $names, \Nino\Modules\Social::ICONS ) === [] && $iconless === [] );
check( 'only takes the names of the targets and keeps the order of the setting, exclude leaves some out, and a name that is none is read over',
	$targets( $draw( $page, '[social share="1" only="threads, mail, nobody, instagram"]' ) ) === [ 'mail', 'threads' ] && $targets( $draw( $page, '[social share="1" exclude="whatsapp,xing,nobody"]' ) ) === [ 'mail', 'linkedin', 'facebook', 'telegram', 'bluesky', 'threads' ]
	&& $draw( $page, '[social share="1" only="nobody"]' ) === '' && $draw( $page, '[social share="1" only="mail" exclude="mail"]' ) === '' );

$active = ninoSandbox( 'social-share' );
$active['./nino/filesystem/path'] = $root;
check( 'Basis and the feature are switched on', \Nino\Features::activate( $active, 'basis' ) === true && \Nino\Features::activate( $active, 'social' ) === true );
$active['/nino/modules'] = (array) ( \Nino\Filesystem::getFileContent( $active, '/config.php', [] )['/nino/modules'] ?? [] );
\Nino\Html::init( $active );
\Nino\Features::registerComponents( $active );
\Nino\Modules::callModules( $active, 'init' );
\Nino\Features::registerParts( $active );
\Nino\Html::addFills( $active, [ '/project/website/general/url' => 'www.example.com', '/_nino/webpage/seite/title' => 'Seite' ], '*' );
array_unshift( $active['./nino/http/requests'], [ '/nino/http/request' => [ 'uri' => '/seite' ], '/nino/http/response' => [ 'uri' => '/seite' ] ] );
$setting = ( \Nino\Features::manifest( $dir )['settings']['share'] ?? [] );
check( 'the setting is a list of lines, and its default is the eight in order', ( $setting['type'] ?? '' ) === 'lines' && ( $setting['default'] ?? [] ) === $names && isset( $setting['label']['de_DE'], $setting['label']['en_US'], $setting['hint']['de_DE'], $setting['hint']['en_US'] ) === true );
check( 'the words of the unit are in the project once the feature is on, and the list is named by them', $targets( $draw( $active, '[social share="1"]' ) ) === $names
	&& str_contains( $draw( $active, '[social share="1"]' ), 'aria-label="'. $shared( 'label' ). '"' ) === true && str_contains( $draw( $active, '[social share="1" show="text"]' ), '>'. $shared( 'bluesky' ). '<' ) === true );
check( 'the setting chooses and orders the targets, a name it does not know is skipped, and a list that names none the feature knows - or none at all - is the eight',
	\Nino\Features::saveSettings( $active, 'social', [ 'share' => [ 'threads', 'nobody', 'mail', 'threads', 'whatsapp' ] ] ) === [] && $targets( $draw( $active, '[social share="1"]' ) ) === [ 'threads', 'mail', 'whatsapp' ]
	&& $targets( $draw( $active, '[social share="1" only="whatsapp,threads"]' ) ) === [ 'threads', 'whatsapp' ]
	&& \Nino\Features::saveSettings( $active, 'social', [ 'share' => [ 'nobody', 'x' ] ] ) === [] && $targets( $draw( $active, '[social share="1"]' ) ) === $names
	&& \Nino\Features::saveSettings( $active, 'social', [ 'share' => [] ] ) === [] && $targets( $draw( $active, '[social share="1"]' ) ) === $names );
check( 'the setting is the list of the switch only: the profiles keep their order', substr_count( $draw( $active, '[social]' ), '<li class' ) === 4 );

// The attributes of a link
$html = $draw( $page, '[social share="1"]' );
preg_match_all( '#<a [^>]*>#', $html, $anchors );
check( 'an address on the web opens in a new tab with rel="noopener" and never rel="me", and the mail carries neither',
	count( $anchors[0] ) === 8 && array_filter( $anchors[0], static fn( string $a ): bool => str_contains( $a, 'href="mailto:' ) === true ? ( str_contains( $a, 'target=' ) === true || str_contains( $a, 'rel=' ) === true ) : str_contains( $a, ' target="_blank" rel="noopener">' ) === false ) === []
	&& str_contains( $html, 'rel="me' ) === false && str_contains( $html, 'noopener me' ) === false );
check( 'the list is named for a screen reader in the language of the page, and the profiles are named by no list name', str_contains( $html, '<ul class="social" aria-label="'. $shared( 'label' ). '">' ) === true
	&& str_contains( $draw( $shareSite( '/seite', 'Seite', 'www.example.com', 'en_US' ), '[social share="1" show="text"]' ), '<ul class="social social--show-text" aria-label="'. $shared( 'label', 'en_US' ). '">' ) === true
	&& str_contains( $draw( $shareSite( '/seite', 'Seite', 'www.example.com', 'en_US' ), '[social share="1" show="text"]' ), '>'. $shared( 'whatsapp', 'en_US' ). '<' ) === true
	&& $shared( 'label' ) !== $shared( 'label', 'en_US' ) && $shared( 'whatsapp' ) !== $shared( 'whatsapp', 'en_US' )
	&& str_contains( $draw( $page, '[social]' ), 'aria-label' ) === false && str_contains( $draw( $page, '[social-link profile="instagram"]' ), 'aria-label' ) === false );
$labelled = $shareSite();
\Nino\Html::addFills( $labelled, [ '/feature/social/share/label' => 'Teilen "x" a < b & [[/key]]' ], '*' );
$label = $draw( $labelled, '[social share="1"]' );
check( 'the name of the list is text of the project: a quote, an angle bracket, an ampersand and a fill in it are escaped in aria-label and never close the attribute',
	str_contains( $label, '<ul class="social" aria-label="Teilen &quot;x&quot; a &lt; b &amp; [[/key]]">' ) === true && preg_match( '#^<ul [^>]*>#', $label, $open ) === 1 && substr_count( $open[0], '"' ) === 4 );
check( 'show and the looks work for the links of the switch as for the profiles', str_contains( $draw( $page, '[social share="1" show="icon"]' ), 'social-link social-link--show-icon' ) === true && str_contains( $draw( $page, '[social share="1" size="large" look="badges"]' ), 'class="social social--size-large social--look-badges"' ) === true
	&& substr_count( $draw( $page, '[social share="1" show="text"]' ), '<svg' ) === 0 );

// In a loop the address is the one of the page
$loop = $draw( $page, '[elements /social][social share="1" only="facebook"][/elements]' );
check( 'in a loop the address is the one of the page, drawn once for each element', substr_count( $loop, '<ul class="social"' ) === count( $baseLinks ) && substr_count( $loop, 'sharer.php?u=https%3A%2F%2Fwww.example.com%2Fseite%2520eins%3Fa%3D1%26b%3D%2522%23frag"' ) === count( $baseLinks ) );

// The block
$block = \Nino\Blocks::get( $appData, 'social-share' );
$source = (string) file_get_contents( $dir. '/blocks/social-share/block.tpl' );
check( 'the block is listed with the feature as its origin, valid, with its own id of at most 32 characters, and draws the list of the switch under the line of text',
	is_array( $block ) === true && in_array( 'social', $block['features'] ?? [], true ) === true && ( $block['missing'] ?? [] ) === [] && \Nino\Blocks::rejected( $appData ) === [] && preg_match( '#id="share"#', $source ) === 1
	&& str_contains( $draw( $page, $source ), 'aria-label="'. $shared( 'label' ). '"' ) === true );
$texts = [ json_decode( (string) file_get_contents( $dir. '/blocks/social-share/text/de_DE.json' ), true ), json_decode( (string) file_get_contents( $dir. '/blocks/social-share/text/en_US.json' ), true ) ];
check( 'the block has its line of text in both languages', array_keys( $texts[0] ?? [] ) === [ 'title' ] && array_keys( $texts[1] ?? [] ) === [ 'title' ] && ( $texts[0]['title'] ?? '' ) !== '' && ( $texts[1]['title'] ?? '' ) !== '' );
check( 'the words of the targets are in both languages, the same keys, none of them empty, and the manual has the same number of lines in both', array_keys( $words['de_DE'] ) === array_keys( $words['en_US'] ) && count( $words['de_DE'] ) === 9
	&& array_filter( array_merge( $words['de_DE'], $words['en_US'] ), static fn( string $word ): bool => trim( $word ) === '' ) === []
	&& count( array_filter( \Nino\Features::manifest( $dir )['manual']['shortcodes'] ?? [], static fn( array $line ): bool => isset( $line['de_DE'], $line['en_US'] ) === false ) ) === 0 );
$ignored = ninoWarnings();

$off = ninoSandbox( 'social-off' );
\Nino\Html::init( $off );
\Nino\Features::registerComponents( $off );
check( 'where the feature is off the call draws nothing', \Nino\Html::renderSource( $off, '[social]', \Nino\Html::context( $off ) ) === '' );
$ignored = ninoWarnings();

// Nothing of the old vocabulary is left in the folder
$old = [];
foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) ) as $file )
	if( str_contains( (string) $file, '/tests/' ) === false && str_contains( (string) $file, '/icons/' ) === false && preg_match( '/Feature::shortcode|Feature::template|Feature::classes|addShortcode|Modules\\\\Components|nino-social|nino-sr-only|nino-icon|--color-|--space-[0-9]|--radius-|--fontsize-|design\//', (string) file_get_contents( (string) $file ) ) === 1 )
		$old[] = (string) $file;
check( 'no file of the feature names the vocabulary of Nino 1', $old === [] );

ninoDone( $appData );
