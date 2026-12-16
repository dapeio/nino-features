<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-page-looks-smoke.php		Contract test for the looks of the page in the lab, through the real actions of the panel, the real check of the kernel and real requests of the website
 *
 *																		A. the list: the page is a group with one component, page, whose looks are the part.json of the page and a css file each; its grounds, its standard, whether a look is hidden
 *																		B. saving: a look of the page - its tokens, its css, its label, its ground - is written to parts/page/part.json and parts/page/looks/page.<look>.css; the standard look and the
 *																		   switch hidden go there and come back; what the theme builds of it
 *																		C. what the lab refuses: a look that is no look of the page, a token that is none, a ground that is none, a hidden that is no switch - and what stays refused
 *																		   elsewhere: the looks of a component with hidden, a standard of a component the part does not have, a css file of the page
 *																		D. the css of a look of the page: every selector starts with the class of the look - the findings and their codes, in the field and at the save -, and a custom
 *																		   property that :root.page--look-x sets is no property that the css of the theme sets
 *																		E. taking a look away: soft where no template names it, hard where one does - the count of the templates in the answer -, the standard goes with it
 *																		F. the dialog of the themes: a look of the page of a theme is offered, and taken; the part of the page is none to take
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-page-looks-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-page-looks-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;

/** The next request: the register is read anew and the modules start */
function plkRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of the panel of the lab, as the workbench sends it */
function plkCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => 'en_US' ];
	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, 'theme-lab/'. $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** The files of a folder, relative path => md5 - what the kernel keeps on its own, the hidden folders and the register, is left out */
function plkTree( string $base ): array {

	$tree = [];

	foreach( is_dir( $base ) === true ? new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ) ) : [] as $file )
		if( $file->isFile() === true && preg_match( '~/\\.|^/private/config\\.php$|^/private/data/cache/|/live/report\\.php$~', substr( $file->getPathname(), strlen( $base ) ) ) !== 1 )
			$tree[substr( $file->getPathname(), strlen( $base ) )] = md5_file( $file->getPathname() );

	ksort( $tree );

	return $tree;
}

$project = static function(): array {

	$appData = ninoSandbox( 'theme-lab-page-looks' );
	$dir = ninoSandboxDir( $appData );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

	foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	plkRestart( $appData );
	ninoUser( $appData, 'maker@example.com', [ ThemeLab::PERM ] );

	return $appData;
};

$app = $project();
$dir = ninoSandboxDir( $app );
$working = static function() use ( &$app ): array { return Theme::current( $app )['files']; };
$part = static function() use ( $working ): array { return (array) json_decode( (string) ( $working()['parts/page/part.json'] ?? '' ), true ); };
$states = static function() use ( &$app ): array { return \Nino\Modules\Theme\States::ids( $app ); };
$save = static function( array $files ) use ( &$app ): array { return plkCall( $app, 'save', [ 'stamp' => Theme::stamp( $app ), 'files' => $files ] ); };
$list = static function() use ( &$app ): array { return plkCall( $app, 'list' )[1]; };
$pageGroup = static function() use ( $list ): array {

	foreach( $list()['looks'] ?? [] as $group )
		if( $group['group'] === 'page' )
			return $group;

	return [];
};
$json = static fn( array $data ): string => (string) json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ). "\n";
$words = static fn( string $de, string $en ): array => [ 'de_DE' => $de, 'en_US' => $en ];
$contract = ThemeLab::contract( $app, 'page' );
$narrowCss = ".page--look-narrow .section { padding: 0; }\n:root.page--look-narrow { --section-title-size: 1.1rem; }\n";

// The part of the page with the looks the lab saves: a look with tokens and css, and a look that is only a label
$pageWith = static function( array $looks, array $more = [], bool $keep = true ) use ( $contract, $part ): string {

	$held = $part();
	$held['contract'] ??= $contract;

	// The looks the working theme has stay unless the save is meant to take one away
	return (string) json_encode( [ 'looks' => [ 'page' => array_replace( $keep === true ? $held['looks']['page'] ?? [] : [], $looks ) ] ] + $more + $held, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
};
$narrow = [ 'label' => $words( 'Schmal', 'Narrow' ), 'tokens' => [ 'width' => '70%', 'space-1' => '150%' ] ];

echo "A. The list\n";

$group = $pageGroup();
check( 'the list has the page as a group of its own with one component, page, that has no look of a schema, no look of the theme and the regular standard', ( $group['components'][0]['component'] ?? '' ) === 'page' && count( $group['components'] ?? [] ) === 1
	&& ( $group['components'][0]['schema'] ?? null ) === [] && ( $group['components'][0]['own'] ?? null ) === [] && ( $group['components'][0]['standard'] ?? '' ) === 'regular' && ( $group['contract'] ?? '' ) === $contract );
check( 'its grounds are the words of the kernel but none', array_column( $group['components'][0]['grounds'] ?? [], 'word' ) === [ 'base', 'alt', 'tint', 'primary', 'dark', 'gradient-1', 'gradient-2' ] );
check( 'the groups of the register have no look called page: the page is the last group of the list', array_column( $list()['looks'], 'group' )[count( $list()['looks'] ) - 1] === 'page' && count( array_filter( array_column( $list()['looks'], 'group' ), static fn( string $name ): bool => $name === 'page' ) ) === 1 );

echo "\nB. Saving the looks of the page\n";

[ $status, $body ] = $save( [ 'parts/page/part.json' => $pageWith( [ 'narrow' => $narrow, 'dark' => [ 'label' => $words( 'Dunkel', 'Dark' ), 'ground' => 'dark' ] ], [ 'standard' => [ 'page' => 'narrow' ] ] ), 'parts/page/looks/page.narrow.css' => $narrowCss ] );
check( 'a look with tokens and css, a look with a ground, and a standard are saved: 200', $status === 200 );
check( 'the part.json of the page has both looks with their tokens, label and ground, the standard, and the css file of the first is written', ( $part()['looks']['page']['narrow']['tokens'] ?? [] ) === [ 'space-1' => '150%', 'width' => '70%' ] && ( $part()['looks']['page']['dark']['ground'] ?? '' ) === 'dark'
	&& ( $part()['standard']['page'] ?? '' ) === 'narrow' && ( $working()['parts/page/looks/page.narrow.css'] ?? '' ) === $narrowCss && isset( $working()['parts/page/looks/page.dark.css'] ) === false );
$group = $pageGroup();
$own = array_column( $group['components'][0]['own'] ?? [], null, 'look' );
check( 'the list has them, in the order the theme writes them: the tokens, the css, the ground, not hidden, and the standard', array_keys( $own ) === [ 'dark', 'narrow' ] && ( $own['narrow']['tokens'] ?? [] ) === [ 'space-1' => '150%', 'width' => '70%' ] && ( $own['narrow']['css'] ?? '' ) === $narrowCss
	&& ( $own['dark']['ground'] ?? '' ) === 'dark' && ( $own['narrow']['hidden'] ?? null ) === false && ( $group['components'][0]['standard'] ?? '' ) === 'narrow' );
$looks = \Nino\Components::pageLooks( $app );
check( 'the kernel reads them as the looks of the page: the standard, the labels, the ground of the dark one and none hidden', $looks['standard'] === 'narrow' && array_keys( $looks['looks'] ) === [ 'dark', 'narrow' ] && ( $looks['grounds'] ?? [] ) === [ 'dark' => 'dark' ] && $looks['hidden'] === [] );
$sheet = (string) @file_get_contents( $dir. '/private/assets/theme.css' );
check( 'the theme builds the values of the look under :root.page--look-narrow and its css after the rules of theme.css', str_contains( $sheet, ':root.page--look-narrow' ) === true && str_contains( $sheet, '.page--look-narrow .section' ) === true );

// hidden: there and back
[ $status ] = $save( [ 'parts/page/part.json' => $pageWith( [ 'narrow' => $narrow + [ 'hidden' => true ], 'dark' => $part()['looks']['page']['dark'] ], [ 'standard' => [ 'page' => 'narrow' ] ] ) ] );
$own = array_column( $pageGroup()['components'][0]['own'] ?? [], null, 'look' );
check( 'a look is hidden: saved, the part.json has hidden true for it alone, the list says it, and the kernel offers it no more (and still has it)', $status === 200 && ( $part()['looks']['page']['narrow']['hidden'] ?? null ) === true && isset( $part()['looks']['page']['dark']['hidden'] ) === false
	&& ( $own['narrow']['hidden'] ?? null ) === true && ( $own['dark']['hidden'] ?? null ) === false && \Nino\Components::pageLooks( $app )['hidden'] === [ 'narrow' ] && isset( \Nino\Components::pageLooks( $app )['looks']['narrow'] ) === true );
[ $status ] = $save( [ 'parts/page/part.json' => $pageWith( [ 'narrow' => $narrow, 'dark' => $part()['looks']['page']['dark'] ], [ 'standard' => [ 'page' => 'narrow' ] ] ) ] );
check( 'the look is shown once more: the key hidden is gone from the part.json, and the kernel hides none', $status === 200 && isset( $part()['looks']['page']['narrow']['hidden'] ) === false && \Nino\Components::pageLooks( $app )['hidden'] === [] );

// directions: the lab takes them at a look of the page as at a look of a component, keeps them, and hands them to the list
[ $status ] = $save( [ 'parts/page/part.json' => $pageWith( [ 'dark' => [ 'label' => $words( 'Dunkel', 'Dark' ), 'ground' => 'dark', 'directions' => [ 'clear', 'modern' ] ] ], [ 'standard' => [ 'page' => 'narrow' ] ] ) ] );
$own = array_column( $pageGroup()['components'][0]['own'] ?? [], null, 'look' );
check( 'directions at a look of the page are saved: 200, the part.json has them for that look alone, the list says them and a look without has an empty list', $status === 200 && ( $part()['looks']['page']['dark']['directions'] ?? null ) === [ 'clear', 'modern' ]
	&& isset( $part()['looks']['page']['narrow']['directions'] ) === false && ( $own['dark']['directions'] ?? null ) === [ 'clear', 'modern' ] && ( $own['narrow']['directions'] ?? null ) === [] );
check( 'the kernel takes the part with the directions: the theme is good and the look is still one of the page', \Nino\Packages::check( $app, 'theme', $working() ) === null && isset( \Nino\Components::pageLooks( $app )['looks']['dark'] ) === true );

echo "\nC. What the lab refuses\n";

$before = plkTree( $dir );
$refused = static function( string $what, array $files, string $code ) use ( $save, $dir, &$before ): void {

	[ $status, $body ] = $save( $files );
	check( $what. ': 400 '. $code. ' and nothing is changed', $status === 400 && ( $body['code'] ?? '' ) === $code && plkTree( $dir ) === $before );
};

$refused( 'the word regular for a look of the page', [ 'parts/page/part.json' => $pageWith( [ 'regular' => [ 'label' => 'Base' ] ] ) ], 'theme-lab_look_regular' );
$refused( 'a word that is no word of a look', [ 'parts/page/part.json' => $pageWith( [ 'Bad Word' => [ 'label' => 'Bad' ] ] ) ], 'theme-lab_look_word' );
$refused( 'a look with no label', [ 'parts/page/part.json' => $pageWith( [ 'bare' => [ 'tokens' => [ 'width' => '90%' ] ] ] ) ], 'theme-lab_look_label' );
$refused( 'a token the page has none of', [ 'parts/page/part.json' => $pageWith( [ 'x' => [ 'label' => 'X', 'tokens' => [ 'nope' => '1rem' ] ] ] ) ], 'theme-lab_token' );
$refused( 'a value the token does not take', [ 'parts/page/part.json' => $pageWith( [ 'x' => [ 'label' => 'X', 'tokens' => [ 'width' => 'wide' ] ] ] ) ], 'theme-lab_value' );
$refused( 'directions that are no words of the list', [ 'parts/page/part.json' => $pageWith( [ 'x' => [ 'label' => 'X', 'directions' => [ 'bold' ] ] ] ) ], 'theme-lab_look_directions' );
$refused( 'directions out of the order of the list', [ 'parts/page/part.json' => $pageWith( [ 'x' => [ 'label' => 'X', 'directions' => [ 'modern', 'clear' ] ] ] ) ], 'theme-lab_look_directions' );
$refused( 'the ground none', [ 'parts/page/part.json' => $pageWith( [ 'x' => [ 'label' => 'X', 'ground' => 'none' ] ] ) ], 'theme-lab_look_ground' );
$refused( 'a ground that is no word of the grounds', [ 'parts/page/part.json' => $pageWith( [ 'x' => [ 'label' => 'X', 'ground' => 'neon' ] ] ) ], 'theme-lab_look_ground' );
$refused( 'a hidden that is no switch', [ 'parts/page/part.json' => $pageWith( [ 'x' => [ 'label' => 'X', 'hidden' => 'yes' ] ] ) ], 'theme-lab_part' );
$refused( 'a key beside the keys of a look', [ 'parts/page/part.json' => $pageWith( [ 'x' => [ 'label' => 'X', 'colour' => 'red' ] ] ) ], 'theme-lab_part' );
$refused( 'a source written by the screen', [ 'parts/page/part.json' => $pageWith( [ 'x' => [ 'label' => 'X', 'source' => [ 'theme' => 'nino', 'name' => 'Nino', 'version' => '1.0.0' ] ] ] ) ], 'theme-lab_part' );
$refused( 'looks of a component under the page', [ 'parts/page/part.json' => (string) json_encode( [ 'looks' => [ 'section-wrap' => [ 'x' => [ 'label' => 'X' ] ] ] ] + $part() ) ], 'theme-lab_part' );
$refused( 'a standard of a component of the page', [ 'parts/page/part.json' => $pageWith( [ 'narrow' => $narrow ], [ 'standard' => [ 'button' => 'regular' ] ] ) ], 'theme-lab_standard' );
$refused( 'a standard that is no look of the page', [ 'parts/page/part.json' => $pageWith( [ 'narrow' => $narrow ], [ 'standard' => [ 'page' => 'missing' ] ] ) ], 'theme-lab_standard' );
$refused( 'taking a look of the page away by a save', [ 'parts/page/part.json' => $pageWith( [ 'dark' => $part()['looks']['page']['dark'] ], [ 'standard' => [ 'page' => 'dark' ] ], false ) ], 'theme-lab_part' );
$refused( 'a key of the part of the page that the screen does not change', [ 'parts/page/part.json' => (string) json_encode( [ 'contract' => 'kernel@^1.0' ] + $part() ) ], 'theme-lab_part' );
$refused( 'the css of the part of the page', [ 'parts/page/part.css' => ".page--look-narrow { color: red; }\n" ], 'theme-lab_path' );
$refused( 'the css of a look of another component under the page', [ 'parts/page/looks/button.narrow.css' => ".page--look-narrow .button { color: red; }\n" ], 'theme-lab_path' );

$nine = [];

foreach( range( 1, 9 ) as $number )
	$nine['look-'. $number] = [ 'label' => 'Look '. $number ];

[ $status, $body ] = $save( [ 'parts/page/part.json' => $pageWith( $nine, [ 'standard' => [ 'page' => 'look-1' ] ] ) ] );
check( 'a ninth look of the page is refused by the check of the kernel, which holds a part to its eight, and nothing is changed', $status >= 400 && plkTree( $dir ) === $before );

// What stays refused elsewhere: hidden is a switch of the looks of the page
$stock = (array) json_decode( (string) ( $working()['parts/button/part.json'] ?? '' ), true );
$stock['contract'] ??= 'basis@^1.0';
$stock['looks']['button']['pill-x'] = [ 'label' => 'Pill', 'hidden' => true ];
$refused( 'hidden at the look of a component', [ 'parts/button/part.json' => (string) json_encode( $stock ) ], 'theme-lab_part' );

echo "\nD. The css of a look of the page\n";

$css = static function( string $text, array $more = [] ) use ( &$app ): array { return plkCall( $app, 'css', [ 'group' => 'page', 'look' => 'narrow', 'css' => $text ] + $more ); };
[ $status, $body ] = $css( ".page--look-narrow .section { padding: 0; }\n:root.page--look-narrow { --section-title-size: 1.1rem; }\n@media (min-width: 40em) { .page--look-narrow .section, .page--look-narrow .band { margin: 0; } }" );
check( 'a css whose every selector starts with the class of the look keeps the rule: 200 and no finding', $status === 200 && ( $body['findings'] ?? null ) === [] );
[ $status, $body ] = $css( ".section { padding: 0; }" );
check( 'a selector without the class of the look is a finding with the code page-look, the look and the selector, and a sentence', $status === 200 && ( $body['findings'][0]['code'] ?? '' ) === 'page-look' && ( $body['findings'][0]['params'] ?? [] ) === [ 'narrow', '.section' ] && str_contains( (string) ( $body['findings'][0]['text'] ?? '' ), '.page--look-narrow' ) === true );
[ $status, $body ] = $css( ".page--look-narrow .a, .b { padding: 0; }" );
check( 'one selector of a list without the class is found, in a list of selectors', ( $body['findings'][0]['code'] ?? '' ) === 'page-look' && ( $body['findings'][0]['params'][1] ?? '' ) === '.b' );
[ $status, $body ] = $css( "@media (min-width: 40em) { .band { padding: 0; } }" );
check( 'a selector without the class in a media query is found as well', ( $body['findings'][0]['code'] ?? '' ) === 'page-look' && ( $body['findings'][0]['params'][1] ?? '' ) === '.band' );
[ $status, $body ] = $css( ".page--look-wide .section { padding: 0; }" );
check( 'the class of another look is none: found, with the look the field is of', ( $body['findings'][0]['code'] ?? '' ) === 'page-look' && ( $body['findings'][0]['params'][0] ?? '' ) === 'narrow' );
[ $status, $body ] = $css( ":root.page--look-narrow { --page-width: 40rem; }" );
check( 'the custom properties of the page are set by the tokens of the look and not by its css: found', $status === 200 && count( $body['findings'] ?? [] ) > 0 );
$over = ".page--look-narrow { padding: 0; }\n". str_repeat( ' ', \Nino\Packages::MAX_CSS );
[ $status, $body ] = $css( $over );
check( 'a css of a look of the page over the size a css file may have is refused: 400 theme-lab_css_large with the size in KiB, and no finding of the rule', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_css_large' && ( $body['params'] ?? [] ) === [ (string) intdiv( \Nino\Packages::MAX_CSS, 1024 ) ] );
[ $status, $body ] = $css( substr( $over, 0, \Nino\Packages::MAX_CSS ) );
check( 'a css of exactly that size is checked by the rule and not refused for its size', $status === 200 && ( $body['findings'] ?? null ) === [] );
[ $status, $body ] = $css( "x" );
check( 'the sentences of the findings of the page-look codes are in both languages', ( function() use ( $body ): bool {

	foreach( [ 'en_US', 'de_DE' ] as $locale ) {
		$text = (array) include dirname( __DIR__ ). '/text/'. $locale. '.php';

		foreach( [ 'page-look' => 2, 'page-look-nest' => 1, 'page-look-name' => 1 ] as $code => $count )
			if( substr_count( (string) ( $text['[[/_admin/theme-lab/css/why/'. $code. ']]'] ?? '' ), '%s' ) !== $count )
				return false;
	}

	return true;
} )() );
[ $status, $body ] = plkCall( $app, 'css', [ 'group' => 'page', 'css' => ".page--look-narrow { padding: 0; }" ] );
check( 'a css of the page with no look is no css to check: 400 theme-lab_look_word', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_word' );
[ $status, $body ] = plkCall( $app, 'css', [ 'group' => 'page', 'look' => 'regular', 'css' => ".page--look-regular { padding: 0; }" ] );
check( 'the css of the base style of the page has no field of this kind: 400 theme-lab_look_regular', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_regular' );
[ $status, $body ] = plkCall( $app, 'css', [ 'group' => 'page', 'look' => 'Bad Word', 'css' => 'x' ] );
check( 'a word that is no word of a look: 400 theme-lab_look_word', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_word' );
[ $status, $body ] = plkCall( $app, 'css', [ 'group' => 'nothing', 'look' => 'narrow', 'css' => 'x' ] );
check( 'a group that is none is still refused: 400 theme-lab_path', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_path' );

$before = plkTree( $dir );
[ $status, $body ] = $save( [ 'parts/page/looks/page.narrow.css' => ".section { padding: 0; }\n" ] );
check( 'a css file of a look of the page that breaks the rule is refused at the save: 400 theme-lab_look_css with the finding and its code, and nothing is changed', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_css' && ( $body['findings'][0]['code'] ?? '' ) === 'page-look' && plkTree( $dir ) === $before );
[ $status, $body ] = $save( [ 'parts/page/looks/page.regular.css' => ".page--look-regular { padding: 0; }\n" ] );
check( 'a css file of the base style of the page is refused: 400 theme-lab_look_regular', $status === 400 && ( $body['code'] ?? '' ) === 'theme-lab_look_regular' && plkTree( $dir ) === $before );
$moreCss = $narrowCss. "@media (min-width: 40em) { .page--look-narrow .button, .page--look-narrow .band { margin: 0; } }\n";
[ $status ] = $save( [ 'parts/page/looks/page.narrow.css' => $moreCss ] );
check( 'a css file that keeps the rule is saved', $status === 200 && ( $working()['parts/page/looks/page.narrow.css'] ?? '' ) === $moreCss );

// The custom properties the css of the theme sets on :root are the ones a value of the lab does not move; what :root.page--look-x sets is not one of them
check( 'declared() names what :root sets and not what :root.page--look-x sets', ThemeLab::declared( ':root { --a: 1; } :root.page--look-x { --b: 2; } .page--look-x { --c: 3; }' ) === [ '--a' ] );
$withRoot = $working()['theme.css'] ?? '';
[ $status ] = $save( [ 'theme.css' => $withRoot. "\n:root { --section-title-tracking: 0.02em; }\n" ] );
$set = $list()['cssSet'] ?? [];
check( 'the list has among the properties the css sets those of :root and not the one the css of the look sets on :root.page--look-narrow', $status === 200 && in_array( '--section-title-tracking', $set, true ) === true && in_array( '--section-title-size', $set, true ) === false );

echo "\nE. Taking a look away\n";

$remove = static function( array $more = [] ) use ( &$app ): array { return plkCall( $app, 'remove', $more + [ 'stamp' => Theme::stamp( $app ), 'group' => 'page', 'component' => 'page', 'look' => 'dark' ] ); };
$treeBefore = plkTree( $dir );
$idsBefore = $states();
[ $status, $body ] = plkCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'page', 'component' => 'other', 'look' => 'dark' ] );
check( 'a component of the page that is none has no look: 409 theme-lab_no_look, nothing is changed', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_no_look' && plkTree( $dir ) === $treeBefore );
[ $status, $body ] = plkCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'page', 'component' => 'page', 'look' => 'missing' ] );
check( 'a look the page has not: 409 theme-lab_no_look', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_no_look' && plkTree( $dir ) === $treeBefore );
[ $status, $body ] = plkCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'section', 'component' => 'page', 'look' => 'dark' ] );
check( 'the component page of a group of the register is none: 409 theme-lab_no_look', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_no_look' && plkTree( $dir ) === $treeBefore );

[ $status, $body ] = $remove();
check( 'a look of the page that no template names is taken away softly: 200, not hard, no state, the entry and nothing else of the part goes', $status === 200 && ( $body['hard'] ?? null ) === false && ( $body['state'] ?? 'x' ) === '' && $states() === $idsBefore
	&& array_keys( $part()['looks']['page'] ?? [] ) === [ 'narrow' ] && ( $part()['standard']['page'] ?? '' ) === 'narrow' && ( $part()['looks']['page']['narrow']['tokens'] ?? [] ) === [ 'space-1' => '150%', 'width' => '70%' ] );
check( 'the answer has the looks without it - the page group - and what the pages name', array_column( $pageGroup()['components'][0]['own'] ?? [], 'look' ) === [ 'narrow' ] && ( $body['looks'][count( $body['looks'] ) - 1]['group'] ?? '' ) === 'page' && array_key_exists( 'uses', $body ) === true );

// A template that names the look: the removal is hard, with the count and the template in the answer
\Nino\Filesystem::putFileContent( $app, '/templates/page-narrowed.tpl', "[frame header]\n[page look=\"narrow\"]\n[frame footer]\n" );
\Nino\Filesystem::putFileContent( $app, '/templates/page-narrowed-too.tpl', "[frame header]\n[page look=\"narrow\"]\n[frame footer]\n" );
[ $status, $uses ] = plkCall( $app, 'list' );
check( 'the list counts the templates that name the look under the component page', ( $uses['uses']['looks']['page']['narrow']['pages'] ?? 0 ) === 2 && ( $uses['uses']['looks']['page']['narrow']['templates'] ?? [] ) === [ 'page-narrowed', 'page-narrowed-too' ] );
$treeNamed = plkTree( $dir );
$idsNamed = $states();
[ $status, $body ] = plkCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'page', 'component' => 'page', 'look' => 'narrow' ] );
check( 'a look of the page that templates name is not taken away without the flag: 409 theme-lab_used with the look and the count of the templates, and the templates; nothing is changed and no state is saved',
	$status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_used' && ( $body['params'] ?? [] ) === [ 'page.narrow', 2 ] && ( $body['used']['templates'] ?? [] ) === [ 'page-narrowed', 'page-narrowed-too' ] && plkTree( $dir ) === $treeNamed && $states() === $idsNamed );
[ $status, $body ] = plkCall( $app, 'remove', [ 'stamp' => Theme::stamp( $app ), 'group' => 'page', 'component' => 'page', 'look' => 'narrow', 'hard' => true ] );
// The pages are read as the next request reads them: the kernel has read the looks of the page once in a request
plkRestart( $app );
unset( $app['./nino/theme/looks'] );
check( 'with the flag it is taken away: 200, hard, a state is saved first; the entry, its css file and the standard that was the look go - the page draws its base look', $status === 200 && ( $body['hard'] ?? null ) === true && ( $body['state'] ?? '' ) !== '' && count( $states() ) === count( $idsNamed ) + 1
	&& isset( $part()['looks'] ) === false && isset( $part()['standard'] ) === false && isset( $working()['parts/page/looks/page.narrow.css'] ) === false && \Nino\Components::pageLooks( $app )['standard'] === 'regular' && \Nino\Components::pageLooks( $app )['looks'] === [] );
@unlink( $dir. '/private/templates/page-narrowed.tpl' );
@unlink( $dir. '/private/templates/page-narrowed-too.tpl' );

// The standard look that no template names, and that the pages carry: the pages that name no look draw it, so taking it away is a hard change with their count, as for a component
$served = array_values( array_unique( array_filter( array_column( \Nino\Pages::all( $app ), 'template' ), static fn( mixed $name ): bool => is_string( $name ) === true && $name !== '' ) ) );
$standardNarrow = static function() use ( $save, $pageWith, $narrow, $narrowCss ): int { return $save( [ 'parts/page/part.json' => $pageWith( [ 'narrow' => $narrow ], [ 'standard' => [ 'page' => 'narrow' ] ] ), 'parts/page/looks/page.narrow.css' => $narrowCss ] )[0]; };
check( 'the project has pages that name no look of the page', count( $served ) > 0 );
check( 'the standard look is saved again', $standardNarrow() === 200 && ( $part()['standard']['page'] ?? '' ) === 'narrow' );
$treeCarried = plkTree( $dir );
$idsCarried = $states();
[ $status, $body ] = plkCall( $app, 'list' );
check( 'the list counts the pages that name no look under the component page', ( $body['uses']['bare']['page']['pages'] ?? 0 ) === count( $served ) && ( $body['uses']['bare']['page']['templates'] ?? [] ) === $served );

// What shows the standard look is the page that draws the scaffold of the document and chooses no look the theme has
$originals = [];

foreach( $served as $name )
	$originals[$name] = \Nino\Filesystem::getFileContent( $app, '/templates/'. $name. '.tpl', '' );

$source = static fn( string $name, string $text ) => \Nino\Filesystem::putFileContent( $app, '/templates/'. $name. '.tpl', $text );
$carriers = static fn(): array => (array) ( plkCall( $app, 'list' )[1]['uses']['bare']['page']['templates'] ?? [] );
$scaffold = "[template /templates/html-header]\n<p>x</p>\n[template /templates/html-footer]\n";
$source( 'page-contact', "<p>plain</p>\n" );
check( 'a page without the scaffold has no <html> and no class: it is not counted', in_array( 'page-contact', $carriers(), true ) === false && count( $carriers() ) === count( $served ) - 1 );
$source( 'page-contact', '' );
check( 'a page with an empty body is not counted', in_array( 'page-contact', $carriers(), true ) === false );
$source( 'page-contact', "<!-- written by hand -->\n<h1>Hello</h1>\n[frame header]\n" );
check( 'a page written by hand with no call of the scaffold is not counted', in_array( 'page-contact', $carriers(), true ) === false );
$source( 'page-contact', "[frame /templates/frame-header-wide]\n<p>x</p>\n" );
check( 'a page that draws the scaffold with a frame of the header is counted', in_array( 'page-contact', $carriers(), true ) === true );
$source( 'page-contact', $scaffold. "[page look=\"missing\"]\n" );
check( 'a page that names a look the theme has not shows the standard look: it is counted', in_array( 'page-contact', $carriers(), true ) === true );
$source( 'page-contact', $scaffold. "[page look=\"narrow\"]\n" );
check( 'a page that names the look that is the standard names it: it is not counted as one that carries it', in_array( 'page-contact', $carriers(), true ) === false );
$source( 'page-contact', $scaffold. "[page look=\"regular\"]\n" );
check( 'a page that names the base look names a look: it is not counted', in_array( 'page-contact', $carriers(), true ) === false );
$source( 'page-contact', $originals['page-contact'] );
check( 'the page with its own source is counted again', count( $carriers() ) === count( $served ) );

[ $status, $body ] = $remove( [ 'look' => 'narrow' ] );
check( 'the standard look that the pages carry is not taken away without the flag: 409 theme-lab_drawn with the look and the count of the pages; nothing is changed and no state is saved',
	$status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_drawn' && ( $body['params'] ?? [] ) === [ 'page.narrow', count( $served ) ] && plkTree( $dir ) === $treeCarried && $states() === $idsCarried );
[ $status, $body ] = $remove( [ 'look' => 'narrow', 'hard' => true ] );
check( 'with the flag it is taken away: 200, hard, a state is saved first, and the standard is the base look',
	$status === 200 && ( $body['hard'] ?? null ) === true && ( $body['state'] ?? '' ) !== '' && count( $states() ) === count( $idsCarried ) + 1 && isset( $part()['standard'] ) === false && isset( $part()['looks'] ) === false );

// Every page names a look: the standard look is carried by no page and is taken away softly
foreach( $served as $name )
	$source( $name, $scaffold. "[page look=\"regular\"]\n" );

$standardNarrow();
[ $status, $body ] = plkCall( $app, 'list' );
check( 'no page is left that names no look: the list counts none', array_key_exists( 'page', $body['uses']['bare'] ?? [] ) === false );
$idsFree = $states();
[ $status, $body ] = $remove( [ 'look' => 'narrow' ] );
check( 'the standard look that no page carries is taken away softly: 200, not hard, no state', $status === 200 && ( $body['hard'] ?? null ) === false && ( $body['state'] ?? 'x' ) === '' && $states() === $idsFree && isset( $part()['standard'] ) === false );

foreach( $originals as $name => $source )
	\Nino\Filesystem::putFileContent( $app, '/templates/'. $name. '.tpl', $source );

echo "\nF. The dialog of the themes\n";

$ownTheme = static function( string $key, array $changes ) use ( $dir, $json, $words ): void {

	$shipped = dirname( __DIR__, 2 ). '/Theme/install/data/theme/start';
	$files = [];

	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $shipped, \FilesystemIterator::SKIP_DOTS ) ) as $file )
		if( $file->isFile() === true )
			$files[substr( $file->getPathname(), strlen( $shipped ) + 1 )] = (string) file_get_contents( $file->getPathname() );

	$info = json_decode( $files['theme.json'], true );
	$info['key'] = $key;
	$info['version'] = '9.0.0';
	$info['name'] = $words( 'Quelle '. $key, 'Source '. $key );
	$files['theme.json'] = $json( $info );

	foreach( $changes + $files as $path => $bytes ) {

		if( array_key_exists( $path, $changes ) === true && $changes[$path] === null )
			continue;

		$file = $dir. '/private/data/theme/own/'. $key. '/'. $path;
		is_dir( dirname( $file ) ) === true || mkdir( dirname( $file ), 0777, true );
		file_put_contents( $file, $changes[$path] ?? $bytes );
	}
};
$ownTheme( 'wide', [
	'parts/page/part.json'							=> $json( [ 'contract' => $contract, 'tokens' => [ 'radius' => '.5rem' ], 'looks' => [ 'page' => [ 'wide' => [ 'label' => $words( 'Breit', 'Wide' ), 'tokens' => [ 'width' => '130%' ] ], 'plain' => [ 'label' => 'Plain' ] ] ], 'standard' => [ 'page' => 'wide' ] ] ),
	'parts/page/looks/page.wide.css'		=> ".page--look-wide .section { padding: 2rem; }\n",
] );
plkRestart( $app );

[ $status, $body ] = plkCall( $app, 'source', [ 'kind' => 'own', 'key' => 'wide' ] );
$page = [];

foreach( $body['parts'] ?? [] as $one )
	if( $one['group'] === 'page' )
		$page = $one;

check( 'the theme to take from offers the page among its parts with its looks as page.<look> - the one that has css or tokens, not the one that is a label - the label in the language of the screen, and the look is neither taken nor refused', $status === 200 && array_column( $page['looks'] ?? [], 'look' ) === [ 'wide' ] && array_column( $page['looks'] ?? [], 'component' ) === [ 'page' ]
	&& ( $page['looks'][0]['label'] ?? '' ) === 'Breit' && array_column( $page['looks'] ?? [], 'taken' ) === [ false ] && array_column( $page['looks'] ?? [], 'refused' ) === [ '' ] && ( $page['known'] ?? null ) === true && ( $page['mine'] ?? null ) === [] );

$take = static function( array $more ) use ( &$app ): array { return plkCall( $app, 'take', [ 'stamp' => Theme::stamp( $app ), 'kind' => 'own', 'key' => 'wide' ] + $more ); };
$treeTake = plkTree( $dir );
[ $status, $body ] = $take( [ 'group' => 'page', 'component' => '', 'look' => '', 'hard' => true ] );
check( 'the part of the page is no part to take: 409 theme-lab_take_path, nothing is changed', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_take_path' && plkTree( $dir ) === $treeTake );
[ $status, $body ] = $take( [ 'group' => 'section', 'component' => 'page', 'look' => 'wide' ] );
check( 'a look of the component page in a group of the register is none: 409', $status === 409 && plkTree( $dir ) === $treeTake );
[ $status, $body ] = $take( [ 'group' => 'page', 'component' => 'page', 'look' => 'wide' ] );
check( 'a look of the page is taken: 200, soft - no state -, the entry with its tokens, the label and where it came from, and its css file', $status === 200 && ( $body['hard'] ?? null ) === false && ( $body['state'] ?? 'x' ) === ''
	&& ( $part()['looks']['page']['wide']['tokens'] ?? [] ) === [ 'width' => '130%' ] && ( $part()['looks']['page']['wide']['source']['theme'] ?? '' ) === 'wide' && ( $part()['looks']['page']['wide']['label']['en_US'] ?? '' ) === 'Wide'
	&& ( $working()['parts/page/looks/page.wide.css'] ?? '' ) === ".page--look-wide .section { padding: 2rem; }\n" && isset( $part()['standard'] ) === false && isset( $part()['looks']['page']['plain'] ) === false );
[ $status, $body ] = $take( [ 'group' => 'page', 'component' => 'page', 'look' => 'wide' ] );
check( 'taking it a second time is refused as for a look of a component: 409 theme-lab_taken', $status === 409 && ( $body['code'] ?? '' ) === 'theme-lab_taken' );
[ $status, $body ] = $take( [ 'group' => 'page', 'component' => 'page', 'look' => 'wide', 'how' => 'replace' ] );
check( 'with how = replace it is put in its place', $status === 200 && ( $part()['looks']['page']['wide']['tokens'] ?? [] ) === [ 'width' => '130%' ] );
[ $status, $body ] = plkCall( $app, 'source', [ 'kind' => 'own', 'key' => 'wide' ] );
$page = [];

foreach( $body['parts'] ?? [] as $one )
	if( $one['group'] === 'page' )
		$page = $one;

check( 'the dialog then says the look is taken and names it among the looks the working theme has', ( $page['looks'][0]['taken'] ?? null ) === true && ( $page['mine'] ?? [] ) === [ 'page.wide' ] );

check( 'it ended without a warning', ninoWarnings() === [] );

ninoDone( $app );
