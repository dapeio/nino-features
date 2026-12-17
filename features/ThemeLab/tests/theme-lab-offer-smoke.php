<?php
declare(strict_types=1);

/**
 *	Nino features
 *	theme-lab-offer-smoke.php		Contract test for the answer of the lab to the hook /builder/offer: the dialog Insert block of a page on a theme website, through the real action of the Builder
 *
 *															A. on a theme website the dialog offers the blocks of the project and of the working theme and none that comes from a feature - the Basis too -, and says in a note that the blocks of
 *															   the features are imported in the lab; the blocks that stay are the Builder's own entries, in its order; a block that is not offered is no locked block: it is put in, a page
 *															   that carries it is made, opened and saved
 *															B. a website that is no theme website has the dialog whole and no note
 *															C. the blocks of the header and of the footer are not touched
 *
 *	Usage: php features/ThemeLab/tests/theme-lab-offer-smoke.php
 *				 NINO_ROOT=../nino php features/ThemeLab/tests/theme-lab-offer-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
defined( 'NINO_FEATURES_DIR' ) === true || define( 'NINO_FEATURES_DIR', dirname( __DIR__, 2 ) );
require $root. '/tests/harness.php';

use Nino\Modules\Builder;
use Nino\Modules\Theme;
use Nino\Modules\ThemeLab;

/** The next request: the register is read anew and the modules start */
function offerRestart( array &$appData ): void {

	$appData['/nino/modules'] = array_values( array_unique( array_merge( [ '\\Nino\\Modules\\Assets', '\\Nino\\Modules\\Template', '\\Nino\\Modules\\Jstext', '\\Nino\\Modules\\Csrf', '\\Nino\\Modules\\Elements', '\\Nino\\Modules\\Navigation' ], (array) ( \Nino\Filesystem::getFileContent( $appData, '/config.php', [] )['/nino/modules'] ?? [] ) ) ) );
	unset( $appData['/nino/html/assets']['/.cache/style.css'], $appData['./nino/theme/drafts'] );
	\Nino\Html::init( $appData );
	\Nino\Features::registerAssets( $appData );
	\Nino\Features::registerComponents( $appData );
	\Nino\Modules::callModules( $appData, 'init' );
	\Nino\Features::registerParts( $appData );
}

/** One action of the Builder, as the workbench sends it: [ status, answer ] */
function offerCall( array &$appData, string $action, array $data = [] ): array {

	$data += [ 'locale' => 'en_US' ];
	[ $status, $body ] = ninoCall( $appData, [ \Nino\Admin\Admin::class, 'handlePost' ], $data, $action );

	return [ $status, json_decode( (string) json_encode( $body ), true ) ];
}

/** A folder copied with everything in it */
function offerCopy( string $from, string $to ): void {

	mkdir( $to, 0755, true );

	foreach( (array) scandir( $from ) as $name )
		if( $name !== '.' && $name !== '..' )
			is_dir( $from. '/'. $name ) === true ? offerCopy( $from. '/'. $name, $to. '/'. $name ) : copy( $from. '/'. $name, $to. '/'. $name );
}

/**
 *	A project with the features on, a block of its own and an account that may do everything
 *
 *	@param		bool			$theme			Whether the project is a theme website - a project that has a page of its own is none
 *
 *	@return 	array										$appData
 */
$project = static function( bool $theme ): array {

	$appData = ninoSandbox( 'theme-lab-offer' );
	$dir = ninoSandboxDir( $appData );

	foreach( [ '/private/templates', '/private/text', '/private/assets' ] as $sub )
		is_dir( $dir. $sub ) === true || mkdir( $dir. $sub, 0777, true );

	if( $theme === false ) {
		$appData['/nino/http/routes']['GET://'] = [ 'uri' => '/start', 'body' => '[template /templates/page-start]', 'navs' => [ 'main' => 1 ] ];
		\Nino\AppData::writeContentData( $appData, [ '/nino/http/routes' ] );
	}

	foreach( [ 'basis', 'design', 'theme', 'builder', 'theme-lab', 'posts', 'collections' ] as $key )
		if( \Nino\Features::activate( $appData, $key ) !== true )
			throw new \RuntimeException( 'cannot switch on '. $key );

	// A block of the project: a copy of a block of the Basis under a key of its own
	offerCopy( dirname( __DIR__, 2 ). '/Basis/blocks/text-narrow', $dir. '/private/blocks/own-narrow' );

	offerRestart( $appData );
	ninoUser( $appData, 'maker@example.com', [ '/*' ] );

	return $appData;
};

$keys = static fn( array $answer ): array => array_column( $answer['blocks'] ?? [], 'key' );
$sourcesOf = static fn( array $answer ): array => array_values( array_unique( array_column( $answer['blocks'] ?? [], 'source' ) ) );

echo "A. A theme website\n";

$app = $project( true );
check( 'the project is a theme website, the lab answers the hook and nobody else does', Theme::working( $app ) === true && in_array( [ \Nino\Modules\ThemeLab\Offer::class, 'listen' ], \Nino\Callbacks::registered( $app, Builder::OFFER ), true ) === true && count( \Nino\Callbacks::registered( $app, Builder::OFFER ) ) === 1 );

[ $status, $dialog ] = offerCall( $app, 'builder/blocks' );
$register = array_keys( array_filter( \Nino\Blocks::all( $app ), static fn( array $block ): bool => $block['side'] === 'page' ) );
$features = array_keys( \Nino\Features::all( $app ) );
$fromFeature = array_filter( \Nino\Blocks::all( $app ), static fn( array $block ): bool => $block['side'] === 'page' && in_array( (string) $block['origin'], $features, true ) === true && $block['origin'] !== 'theme' );

check( 'the register has blocks of the Basis and of other features on this website - what the dialog takes out is there to be taken', $status === 200 && count( $fromFeature ) > 2 && in_array( 'basis', array_column( $fromFeature, 'origin' ), true ) === true && count( array_unique( array_column( $fromFeature, 'origin' ) ) ) > 1 );
check( 'the dialog of a theme website offers no block that comes from a feature - the Basis too -, and each block it offers is one of the project or of the working theme',
	$keys( $dialog ) !== [] && array_intersect( $keys( $dialog ), array_keys( $fromFeature ) ) === [] && array_diff( $sourcesOf( $dialog ), [ 'project', 'theme' ] ) === [] );
check( 'the blocks of the project and of the working theme are there, in the order of the register, as the Builder makes the entries',
	in_array( 'own-narrow', $keys( $dialog ), true ) === true && in_array( 'theme', $sourcesOf( $dialog ), true ) === true && $keys( $dialog ) === array_values( array_intersect( $register, $keys( $dialog ) ) )
	&& array_values( array_diff( $register, $keys( $dialog ) ) ) === array_keys( $fromFeature ) );
check( 'the answer says in a word that the blocks of the features are imported, and the word is one the Builder knows', ( $dialog['note'] ?? '' ) === 'import' && in_array( $dialog['note'], Builder::NOTES, true ) === true );

// A block that is not offered is still a block: the dialog is no lock
$feature = (string) array_key_first( $fromFeature );
[ $blockStatus, $block ] = offerCall( $app, 'builder/block', [ 'key' => $feature ] );
[ $madeStatus, $made ] = offerCall( $app, 'builder/create', [ 'names' => [ 'de_DE' => 'Über uns', 'en_US' => 'About us' ], 'addresses' => [ 'de_DE' => '/ueber-uns', 'en_US' => '/about-us' ], 'navs' => [], 'block' => $feature ] );
$template = (string) ( $made['template'] ?? '' );
[ $openStatus, $open ] = offerCall( $app, 'builder/open', [ 'template' => $template ] );

check( 'a block that the dialog does not offer is put in by the Builder - its tree is answered - and a page is made with it, which opens with that block', $blockStatus === 200 && ( $block['key'] ?? '' ) === $feature && $madeStatus === 200 && $openStatus === 200 && count( array_filter( $open['tree'] ?? [], static fn( array $node ): bool => isset( $node['n'] ) === true && $node['n'] !== 'template' ) ) > 0 );

[ $saveStatus ] = offerCall( $app, 'builder/save', [ 'template' => $template, 'tree' => $open['tree'] ?? [], 'texts' => $open['texts'] ?? [], 'base' => $open['stamp'] ?? '' ] );
[ , $reopened ] = offerCall( $app, 'builder/open', [ 'template' => $template ] );

check( 'the page that carries a block of a feature is saved, and the dialog is the same after: the save takes no entry back into it', $saveStatus === 200 && ( $reopened['tree'] ?? [] ) === ( $open['tree'] ?? null ) && offerCall( $app, 'builder/blocks' )[1] === $dialog );

// A block that comes through the hook of the kernel with an origin of its own is no block of a feature: it stays
$elsewhere = ninoSandboxDir( $app ). '/elsewhere';
offerCopy( dirname( __DIR__, 2 ). '/Basis/blocks/text-narrow', $elsewhere. '/else-narrow' );
\Nino\Callbacks::registerCallback( $app, \Nino\Blocks::HOOK, static function( array &$appData, array $given ) use ( $elsewhere ): array {
	return array_merge( $given, [ [ 'dir' => $elsewhere, 'origin' => 'elsewhere' ] ] );
} );
\Nino\Blocks::forget( $app );
unset( $app['./nino/blocks/state'] );
[ , $strangeDialog ] = offerCall( $app, 'builder/blocks' );

check( 'an entry whose source is no key of a feature stays in the dialog of a theme website', in_array( 'else-narrow', array_column( $strangeDialog['blocks'] ?? [], 'key' ), true ) === true && in_array( 'elsewhere', array_column( $strangeDialog['blocks'] ?? [], 'source' ), true ) === true && array_diff( array_column( $strangeDialog['blocks'] ?? [], 'source' ), [ 'project', 'theme', 'elsewhere' ] ) === [] );

$warned = ninoWarnings();

// What the person imports in the lab is a block of the theme and is offered: the way the note names leads to the block
[ $takeStatus ] = offerCall( $app, 'theme-lab/pool-take', [ 'kind' => 'features', 'key' => 'features', 'block' => $feature, 'stamp' => Theme::stamp( $app ) ] );
\Nino\Blocks::forget( $app );
unset( $app['./nino/blocks/state'] );
[ , $taken ] = offerCall( $app, 'builder/blocks' );
$entry = array_column( $taken['blocks'] ?? [], null, 'key' )[$feature] ?? null;

check( 'a block of a feature that is imported into the working theme is offered by the dialog, as a block of the theme', $takeStatus === 200 && $entry !== null && $entry['source'] === 'theme' && ( $taken['note'] ?? '' ) === 'import' );

echo "\nB. No theme website\n";

$plain = $project( false );
[ $plainStatus, $whole ] = offerCall( $plain, 'builder/blocks' );
$plainRegister = array_keys( array_filter( \Nino\Blocks::all( $plain ), static fn( array $block ): bool => $block['side'] === 'page' ) );

check( 'the project that has a page of its own is no theme website', Theme::working( $plain ) === false );
check( 'where there is no working theme the dialog is the whole list of the register, in its order, with no note - the blocks of the features among them', $plainStatus === 200 && $keys( $whole ) === $plainRegister && array_key_exists( 'note', $whole ) === false
	&& array_diff( array_keys( $fromFeature ), $keys( $whole ) ) === [] && in_array( 'own-narrow', $keys( $whole ), true ) === true );

echo "\nC. The header and the footer\n";

$sides = [];

foreach( [ 'header', 'footer' ] as $side )
	$sides[$side] = [ \Nino\Modules\Builder\Library::all( $app, $side ), array_keys( array_filter( \Nino\Blocks::all( $app ), static fn( array $block ): bool => $block['side'] === $side ) ) ];

check( 'the blocks of a header and of a footer are as the register has them on a theme website - the lab takes nothing out of them - and no note is given', $sides['header'][0]['blocks'] !== [] && $sides['footer'][0]['blocks'] !== []
	&& $keys( $sides['header'][0] ) === $sides['header'][1] && $keys( $sides['footer'][0] ) === $sides['footer'][1] && array_key_exists( 'note', $sides['header'][0] ) === false && array_key_exists( 'note', $sides['footer'][0] ) === false );
check( 'the lab answers for the side page alone: a list of a header with the block of a feature stays whole', Builder::offer( $app, 'header', [ [ 'key' => 'one', 'source' => 'basis' ] ] ) === [ 'blocks' => [ [ 'key' => 'one', 'source' => 'basis' ] ], 'note' => '' ] );
check( 'the lab leaves a list with no block of a feature as it is, and gives no note', Builder::offer( $app, 'page', [ [ 'key' => 'mine', 'source' => 'project' ], [ 'key' => 'ours', 'source' => 'theme' ] ] ) === [ 'blocks' => [ [ 'key' => 'mine', 'source' => 'project' ], [ 'key' => 'ours', 'source' => 'theme' ] ], 'note' => '' ] );
check( 'no warning was raised by the dialog', $warned === [] );

ninoDone( $app );
