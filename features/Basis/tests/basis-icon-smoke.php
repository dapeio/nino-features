<?php
declare(strict_types=1);

/**
 *	Nino features
 *	basis-icon-smoke.php	The component icon over its real drawings: every picture of icons/ draws an svg that is not empty, and the folder and the list
 *												of the attribute name are one list; a name that is not on it - a path, a word of another feature, nothing - draws the standard
 *												picture and reads no file; label makes the icon an image with that name or leaves it out of the reach of a screen reader, and is
 *												escaped; size is a class of its own; the files are one line of an svg of the form every picture of the feature has, and the
 *												licences of Lucide stand beside them.
 *												Runs against an isolated sandbox directory, never touches the real project data.
 *
 *	Usage: php features/Basis/tests/basis-icon-smoke.php
 *				 NINO_ROOT=../nino php features/Basis/tests/basis-icon-smoke.php
 */

require __DIR__. '/prepare.php';

require $root. '/tests/harness.php';
require __DIR__. '/support.php';

$basisDir = basisUnderTest();

$appData = ninoSandbox( 'basis-icon' );
$GLOBALS['iconSandbox'] = ninoSandboxDir( $appData );
register_shutdown_function( static function(): void {

	if( is_dir( $GLOBALS['iconSandbox'] ) === true )
		\Nino\Filesystem::removeDir( $GLOBALS['iconSandbox'] );
} );
$appData['./nino/filesystem/path'] = $root;
$appData['/nino/modules'] = [ '\\Nino\\Modules\\Basis' ];
\Nino\Features::registerComponents( $appData );
\Nino\Html::init( $appData );
\Nino\Locales::useLocale( $appData, 'en_US' );
ninoWarnings();

/**
 *	One call drawn as a page draws it
 */
$draw = static function( string $call ) use ( &$appData ): string {
	return \Nino\Html::renderSource( $appData, $call, \Nino\Html::context( $appData ) );
};

$icons = \Nino\Modules\Basis::icons( $appData, 'name' );
$files = array_map( static fn( string $path ): string => basename( $path, '.svg' ), (array) glob( $basisDir. '/icons/*.svg' ) );
sort( $files );
$names = array_keys( $icons );
sort( $names );

echo "The pictures: the folder, the list and the register\n";

$schema = \Nino\Components::components( $appData )['icon'] ?? [];
$options = $schema['attributes']['name']['options'] ?? [];
sort( $options );
check( 'the 118 files of icons/ are the 118 names the method answers and the 118 options of the attribute name - no picture without an option, no option without a picture', count( $files ) === 118 && $files === $names && $options === $names );

$bare = [];

foreach( $icons as $name => $labels )
	if( is_array( $labels ) === false || array_keys( $labels ) !== [ 'de_DE', 'en_US' ] || trim( $labels['de_DE'] ) === '' || trim( $labels['en_US'] ) === '' || preg_match( '/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/', $name ) !== 1 )
		$bare[] = $name;

foreach( [ 'de_DE', 'en_US' ] as $locale ) {

	$seen = array_count_values( array_column( $icons, $locale ) );

	foreach( $seen as $label => $count )
		if( $count > 1 )
			$bare[] = $locale. ': '. $label;
}

check( 'every picture has a name in the form of a file, a label in each language, and no two of them have the same label in a language'. ( $bare === [] ? '' : ' - '. implode( ', ', $bare ) ), $bare === [] );

$empty = [];

foreach( $names as $name ) {

	$html = $draw( '[icon name="'. $name. '"]' );

	if( preg_match( '/^<span class="icon" aria-hidden="true"><svg [^>]*aria-hidden="true" focusable="false">(<(?:path|circle|rect|line|polyline|polygon|ellipse)\b[^>]*>)+<\/svg><\/span>$/', $html ) !== 1 )
		$empty[] = $name;
}

check( 'each of the 118 pictures is drawn: one span with one svg that holds at least one shape, and nothing else'. ( $empty === [] ? '' : ' - '. implode( ', ', $empty ) ), $empty === [] && count( $names ) === 118 );

echo "\nA name that is none of the pictures\n";

$standard = $draw( '[icon]' );
$check = $draw( '[icon name="check"]' );
$bad = [];

foreach( [ '../../Social/icons/mail', '../icons/phone', 'nope', 'Phone', 'phone.svg', '/features/Basis/icons/phone', 'phone ', '', 'LICENSE', '..', '&lt;b&gt;', '[icon]' ] as $name )
	if( $draw( '[icon name="'. $name. '"]' ) !== $check )
		$bad[] = $name;

check( 'the standard is check, and a name that is a path, a word of another feature, a file that is no picture, another case or nothing draws it'. ( $bad === [] ? '' : ' - drawn another: '. implode( ', ', $bad ) ), $standard === $check && str_contains( $check, '<path d="M20 6 9 17l-5-5"/>' ) && $bad === [] );
check( 'the picture of a name is the file of that name, as the file has it', str_contains( $draw( '[icon name="phone"]' ), trim( (string) file_get_contents( $basisDir. '/icons/phone.svg' ) ) ) );

echo "\nThe label\n";

$hidden = $draw( '[icon name="clock"]' );
$named = $draw( '[icon name="clock" label="Opening hours"]' );
check( 'without a label the icon is decoration - hidden from a screen reader, with no role and no name', str_starts_with( $hidden, '<span class="icon" aria-hidden="true">' ) && str_contains( $hidden, 'role=' ) === false && str_contains( $hidden, 'aria-label' ) === false
	&& $draw( '[icon name="clock" label=""]' ) === $hidden && $draw( '[icon name="clock" label="  "]' ) === $hidden );
check( 'with a label it is an image of that name, and the span is not hidden', str_starts_with( $named, '<span class="icon" role="img" aria-label="Opening hours">' ) && str_contains( $named, '<span class="icon" aria-hidden' ) === false );

$hostile = $draw( '[icon name="clock" label="<b>&quot;x&quot;</b> & y"]' );
preg_match( '/aria-label="([^"]*)"/', $hostile, $found );
check( 'a label that holds markup, a quote and an ampersand is text in the attribute: nothing of it is a tag or ends the attribute', ( $found[1] ?? '' ) !== '' && str_contains( $found[1], '<' ) === false && str_contains( $found[1], '>' ) === false && str_contains( $hostile, '<b>' ) === false
	&& preg_match( '/^<span class="icon" role="img" aria-label="[^"<>]*"><svg /', $hostile ) === 1 );

echo "\nThe size\n";

$classes = [];

foreach( [ 's', 'm', 'l', 'xl', 'xxl', '' ] as $size ) {

	preg_match( '/^<span class="([^"]*)"/', $draw( '[icon size="'. $size. '"]' ), $found );
	$classes[$size] = $found[1] ?? '';
}

check( 'size s, l and xl are a class of their own, m - the standard - and a size that is none are the bare class icon', $classes === [ 's' => 'icon icon--size-s', 'm' => 'icon', 'l' => 'icon icon--size-l', 'xl' => 'icon icon--size-xl', 'xxl' => 'icon', '' => 'icon' ] );
check( 'the schema has the sizes s, m, l and xl with m the standard, and the attributes name, size and label - a tool offers it in flow', array_keys( $schema['attributes'] ?? [] ) === [ 'name', 'size', 'label' ] && ( $schema['attributes']['size']['options'] ?? [] ) === [ 's', 'm', 'l', 'xl' ] && ( $schema['attributes']['size']['default'] ?? '' ) === 'm'
	&& ( $schema['attributes']['name']['default'] ?? '' ) === 'check' && ( $schema['in'] ?? [] ) === [ 'flow' ] && ( $schema['group'] ?? '' ) === 'icon' );

echo "\nThe files\n";

$badFiles = [];

foreach( $names as $name ) {

	$file = (string) file_get_contents( $basisDir. '/icons/'. $name. '.svg' );

	if( preg_match( '/^<svg xmlns="http:\/\/www\.w3\.org\/2000\/svg" [^\n<>]*stroke="currentColor"[^\n<>]* aria-hidden="true" focusable="false">[^\n]+<\/svg>\n$/', $file ) !== 1 || str_contains( $file, '<!--' ) === true || str_contains( $file, 'class=' ) === true || preg_match( '/\b(?:href|style|on[a-z]+)=|<(?:script|image|use|style|foreignObject)\b/i', $file ) === 1 )
		$badFiles[] = $name;
}

check( 'every picture is one line of an svg that draws in currentColor, hidden from a screen reader, with no comment, no class, no script, no style and no link'. ( $badFiles === [] ? '' : ' - '. implode( ', ', $badFiles ) ), $badFiles === [] );

$isc = (string) file_get_contents( $basisDir. '/icons/LICENSE' );
$older = (string) file_get_contents( $basisDir. '/icons/LICENSE-0.577.0' );
check( 'the two licences of Lucide stand beside the pictures: the ISC licence of the project with the list of what it took from Feather, and the licence of the version the pictures are from', str_starts_with( $isc, 'ISC License' ) && str_contains( $isc, 'Lucide Icons and Contributors' ) && str_contains( $isc, 'Cole Bemis' )
	&& str_starts_with( $older, 'ISC License' ) && str_contains( $older, 'Lucide Contributors' ) && str_contains( $older, 'Feather' ) && count( (array) glob( $basisDir. '/icons/*' ) ) === 120 );

echo "\nThe renderer called itself\n";

// What the register lets through is not all the renderer holds to: it is called here with the names the register would have turned into the standard
$args = static fn( string $name, string $label = '' ): array => [ 'name' => $name, 'size' => 'm', 'label' => $label, 'class' => 'icon' ];
$render = static fn( array $arguments, array &$site ): string => \Nino\Modules\Basis::componentIcon( $site, $arguments, '', [] );
$through = [];

foreach( [ '../../Social/icons/mail', '../icons/phone', 'nope', '', 'phone.svg', '/features/Basis/icons/phone', 'PHONE', 'phone/../check' ] as $name )
	if( $render( $args( $name ), $appData ) !== $render( $args( 'check' ), $appData ) )
		$through[] = $name;

check( 'the renderer draws the standard for a name that is none of the pictures - a path to the picture of another feature included - and only a name of the list is read as a file'. ( $through === [] ? '' : ' - drawn another: '. implode( ', ', $through ) ),
	$through === [] && $render( $args( 'check' ), $appData ) !== '' && $render( $args( 'phone' ), $appData ) !== $render( $args( 'check' ), $appData ) );

// The same site with the files of three names put somewhere else (the cache of the filesystem is told where a virtual path lives): a file that does not begin with an svg draws
// nothing, a name with no file draws nothing, a file of a name that is not on the list is not read - and a good file is drawn in its span
$other = ninoSandbox( 'basis-icon-other' );
$otherDir = ninoSandboxDir( $other );
$other['./nino/filesystem/path'] = $root;
$other['/nino/modules'] = [ '\\Nino\\Modules\\Basis' ];
\Nino\Features::registerComponents( $other );
file_put_contents( $otherDir. '/check.svg', '<?php echo 1; ?><svg></svg>' );
file_put_contents( $otherDir. '/hammer.svg', "<svg><path d=\"M0 0\"/></svg>\n" );
file_put_contents( $otherDir. '/zzz.svg', "<svg><path d=\"M1 1\"/></svg>\n" );

foreach( [ 'check', 'hammer', 'zzz' ] as $name )
	$other['./nino/filesystem/cache']['/features/Basis/icons/'. $name. '.svg'] = [ 'path' => $otherDir. '/'. $name. '.svg', 'content' => '', 'fstat' => [] ];

$other['./nino/filesystem/cache']['/features/Basis/icons/phone.svg'] = [ 'path' => $otherDir. '/none.svg', 'content' => '', 'fstat' => [] ];
check( 'a file that does not begin with an svg draws nothing, a name whose file is not there draws nothing, a file of a name that is not on the list is not read, and a good file is drawn in its span',
	$render( $args( 'check' ), $other ) === '' && $render( $args( 'phone' ), $other ) === '' && $render( $args( 'zzz' ), $other ) === ''
	&& $render( $args( 'hammer', 'Hammer' ), $other ) === '<span class="icon" role="img" aria-label="Hammer"><svg><path d="M0 0"/></svg></span>' );
\Nino\Filesystem::removeDir( $otherDir );

echo "\nAn icon beside the rest of a column\n";

$col = \Nino\Components::components( $appData )['section-col']['attributes']['beside'] ?? [];
check( 'section-col has the flag beside, off by default, and it is a class of the column - a column that does not say it has none, and a value that is no flag is none',
	( $col['type'] ?? '' ) === 'bool' && ( $col['default'] ?? null ) === false
	&& $draw( '[section-col beside][icon][/section-col]' ) === '<div class="section-col section-col--beside">'. $draw( '[icon]' ). '</div>'
	&& $draw( '[section-col][icon][/section-col]' ) === '<div class="section-col">'. $draw( '[icon]' ). '</div>' && $draw( '[section-col beside="0"][/section-col]' ) === '<div class="section-col"></div>'
	&& $draw( '[section-col beside="x"][/section-col]' ) === '<div class="section-col"></div>' );

$tree = static function( string $source ) use ( &$appData ): array {

	$notes = [];

	return \Nino\Markup::parse( $source, \Nino\Components::containers( $appData ), $notes );
};
check( 'the Builder takes an icon, a title and a text in a column with beside, and an icon in the page is refused - and no row in the column: the column has no way to set a row beside its first item',
	\Nino\Components::check( $appData, $tree( '[section-wrap][section-row][section-col beside][icon name="phone"][section-title text="A"][text text="B"][/section-col][/section-row][/section-wrap]' ) ) === []
	&& \Nino\Components::check( $appData, $tree( '[icon]' ) ) !== []
	&& \Nino\Components::check( $appData, $tree( '[section-wrap][section-row][section-col beside][section-row][section-col][/section-col][/section-row][/section-col][/section-row][/section-wrap]' ) ) !== [] );

ninoDone( $appData );
