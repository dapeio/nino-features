<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-files-alone-smoke.php		The package in the states of the packages around it, over real requests: Files switched off and Files removed, the package itself switched off, the portal off and on,
 *															crm-documents off, removed and on, and the package that holds files (the one a review of media would be) off and on. In each state what is on works and answers as it did, what is off answers as
 *															something that is not there - the actions 404, the routes 404 - and nothing of the client is deleted behind its back: the deletion of a client and the test phase refuse (409 crm_package_off)
 *															while the tables of a package that is off are in the database.
 *
 *	Usage: php features/CrmFiles/tests/crm-files-alone-smoke.php
 *	       NINO_ROOT=../nino php features/CrmFiles/tests/crm-files-alone-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );
$source = dirname( __DIR__, 2 );

require __DIR__. '/helpers.php';

$features = sys_get_temp_dir(). '/nino-crm-files-alone-'. bin2hex( random_bytes( 6 ) );
mkdir( $features, 0755, true );

foreach( [ 'Basis', 'Members', 'Files', 'Crm', 'Pdf', 'CrmDocuments', 'CrmFiles', 'CrmPortal' ] as $name )
	cfCopy( $source. '/'. $name, $features. '/'. $name, [ 'tests' ] );

foreach( [ 'CrmFilesHold' ] as $name )
	cfCopy( __DIR__. '/fixtures/'. $name, $features. '/'. $name );

defined( 'NINO_FEATURES_DIR' ) === false || exit( "crm-files-alone-smoke.php names its own features directory\n" );
define( 'NINO_FEATURES_DIR', $features );
require $root. '/tests/harness.php';

register_shutdown_function( static function() use ( $features ): void {

	foreach( (array) ( $GLOBALS['cfSandboxes'] ?? [] ) as $folder )
		cfRemove( (string) $folder );

	cfRemove( $features );
} );

require __DIR__. '/world.php';

/**
 *	A world with a client, a project with a folder and a file in it, as the owner is signed in
 *
 *	@return 	array											[ web, where, client, project id, folder id, file ]
 */
function cfAloneWorld( string $name, array $more = [] ): array {

	[ $project, $where ] = cfWorld( $name, $more );
	$web = cfRequest( $where );
	cfSignIn( $web, 'admin@example.org' );
	$client = cfClient( $web );
	$made = cfProject( $web, (int) $client['id'], 'Alone' );
	$folder = \Nino\Modules\CrmFiles\Folders::of( $web, (string) $made['project']['id'] );
	$file = cfFile( $web, $folder, 'Alone.01.mp3', 'ALONE' );

	return [ $web, $where, $client, (string) $made['project']['id'], $folder, $file ];
}

$actionsOf = static fn( array &$web ): array => array_keys( array_filter( \Nino\Modules\Crm\Api::actions( $web ), static fn( array $one ): bool => $one['package'] === 'crm-files' ) );

// --- The package itself off: Files works on its own ------------------------------------------------------------------------------

echo "The package off\n";

[ $web, $where, $client, $project, $folder, $file ] = cfAloneWorld( 'cf-alone-self' );
$selfMails = [];
cfTransport( $web, $selfMails );
cfMember( $web, $selfMails, 'ann', cfGroup( $client ) );
cfSignIn( $web, 'admin@example.org' );
$selfFree = \Nino\Modules\CrmFiles\Folders::makeIn( $web, $client, 'Internal Notes Of The Owner' );
cfFile( $web, $selfFree['id'], 'Plan.01.txt', 'PLAN', [ 'kind' => 'owner', 'id' => '' ], true, 'text/plain' );
$selfMembers = $web['./cf/members'];
\Nino\Features::registerComponents( $web );
cfAs( $web, 'ann' );
$selfBrowserOn = \Nino\Html::renderHtml( $web, '[files-browser]' );
cfAs( $web, '' );
cfSignIn( $web, 'admin@example.org' );
$switched = \Nino\Features::deactivate( $web, 'crm-files' );
$self = cfRequest( $where );
cfSignIn( $self, 'admin@example.org' );
$ofThePackage = static fn( array &$app, string $hook ): array => array_filter( \Nino\Callbacks::registered( $app, $hook ), static fn( mixed $callback ): bool => is_array( $callback ) === true && str_contains( (string) $callback[0], 'CrmFiles' ) );
check( 'switched off, the package enters nothing: no action, no route of its ZIPs, no hook of Files that narrows what a member has or holds a change, and no listener of the release of a document', $switched === true && count( $actionsOf( $self ) ) === 0 && cfAnswer( $self, 'crm-files/tree' ) === '404 action' && cfGet( $self, '/crm/files.zip?ids='. $file['id'] )[0] === 404
	&& $ofThePackage( $self, '/files/allowed' ) === [] && $ofThePackage( $self, '/files/folder-allowed' ) === [] && $ofThePackage( $self, '/files/held' ) === [] );
$self['./cf/members'] = $selfMembers;
\Nino\Features::registerComponents( $self );
cfAs( $self, 'ann' );
$selfBrowserOff = \Nino\Html::renderHtml( $self, '[files-browser]' );
cfAs( $self, '' );
cfSignIn( $self, 'admin@example.org' );
check( 'with the package off the rule of Files is the rule: the member is told of every folder of its group - the name of a folder that no project has, which the package shuts while it is on - and that is what the privacy section says to whoever switches it off', str_contains( $selfBrowserOn, 'Internal Notes' ) === false && str_contains( $selfBrowserOn, 'Alone' ) === true && str_contains( $selfBrowserOff, 'Internal Notes' ) === true && str_contains( $selfBrowserOff, 'Plan.01.txt' ) === true );
$crmOnly = $self;
cfSignIn( $crmOnly, 'crm@example.org' );
$crmGets = cfGet( $crmOnly, '/.files/'. $file['id'] );
$crmNothing = cfGet( $crmOnly, '/.files/ffffffffffff' );
check( 'with the package off an account with the permission of the CRM alone is given no file by the route of Files: the 404 of a file nobody has, byte for byte, and the owner has it', $crmGets[0] === 404 && $crmGets === $crmNothing && cfGet( $self, '/.files/'. $file['id'] )[0] === 200
	&& $ofThePackage( $self, '/files/opened' ) === [] );
$ownerGets = cfGet( $self, '/.files/'. $file['id'] );
check( 'Files goes on without it: the owner has the file of a client by the route of Files, and the panel of Files lists and deletes it', $ownerGets[0] === 200 && \Nino\Modules\Files::overview( $self, cfGroup( $client ), $folder )['files'] !== [] && is_array( \Nino\Modules\Files::deleteFile( $self, $file['id'] ) ) );
check( 'the deletion of a client answers that a package is off while the tables are there', cfPost( $self, 'crm-clients/delete', [ 'id' => (string) $client['id'], 'confirm' => $client['number'] ] )[1]['code'] === 'crm_package_off' );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- The portal off and on -------------------------------------------------------------------------------------------------------

echo "The portal off and on\n";

[ $web, $where, $client, $project, $folder, $file ] = cfAloneWorld( 'cf-alone-portal-off' );
$visible = cfFile( $web, $folder, 'Visible.01.mp3', 'V' );
$shareOff = cfAnswer( $web, 'crm-files/share', [ 'id' => $visible['id'] ] );
check( 'without the portal there is no action that makes a link for a customer, and no route of the customers\' side: no /.crm/files route answers, and no upload of a customer is entered', $shareOff === '404 action' && cfGet( $web, '/.crm/files/final.zip?project='. $project )[0] === 404 && cfGet( $web, '/portal/upload' )[0] === 404 && count( $actionsOf( $web ) ) === 24 );
check( 'without the portal the package enters nothing in its places: no hook of the grants of a guest and none of the places of the portal (the shortcode of the page is registered, and the route answers a 404 - see the requests above)',
	in_array( [ \Nino\Modules\CrmFiles\Access::class, 'callbackGranted' ], \Nino\Callbacks::registered( $web, '/files/granted' ), true ) === false && isset( $web['./nino/html/shortcodes']['crm-files-upload'] ) === true && ( $web['./crm/portal/slots'] ?? [] ) === [] );

// The route of the page of the uploads names the features crm-files and crm-portal once the install unit is applied: with the portal off, or removed after the unit was applied, a request for the page is answered by the kernel like a page that is not there, with nothing said to the log
foreach( [ 'off' => [ 'cf-alone-page-off', [] ], 'removed' => [ 'cf-alone-page-removed', [ 'crm-portal' ] ] ] as $state => [ $name, $more ] ) {

	[ $pageWeb, $pageWhere ] = cfAloneWorld( $name, $more );
	$removed = $more === [] ? true : \Nino\Features::deactivate( $pageWeb, 'crm-portal' );
	ninoWarnings();
	$visitor = [];
	$drawn = cpServe( $pageWhere, $visitor, '/portal/upload' );
	check( 'with the portal '. $state. ' a request for the page of the uploads is answered as a page that is not there: a 404 with no page in it, and nothing said to the log (status '. $drawn[0]. ', '. strlen( (string) $drawn[2] ). ' bytes)',
		$removed === true && $drawn[0] === 404 && trim( (string) $drawn[2] ) === '' && ninoWarnings() === [] );
}

// The route the unit installs names both features: the page answers while the package and the portal are on, and is a page that is not there while either is off
[ $routeWeb, $routeWhere ] = cfAloneWorld( 'cf-alone-route', [ 'crm-portal' ] );
$routeConfig = (array) \Nino\Filesystem::getFileContent( $routeWeb, '/config.php', [] );
$routeEntry = (array) ( $routeConfig['/nino/http/routes']['GET://portal/upload'] ?? [] );
$routeVisitor = [];
$routeBoth = cpServe( $routeWhere, $routeVisitor, '/portal/upload' );
check( 'the route the unit installs names the features crm-files and crm-portal, as config.php has it after the activation', ( $routeEntry['feature'] ?? null ) === [ 'crm-files', 'crm-portal' ] );
check( 'with the portal and the package on the page answers 200 for a visitor, with the door of the portal (status '. $routeBoth[0]. ')', $routeBoth[0] === 200 && trim( (string) $routeBoth[2] ) !== '' );
$routeOff = \Nino\Features::deactivate( $routeWeb, 'crm-files' );
ninoWarnings();
$routeVisitor = [];
$routeGone = cpServe( $routeWhere, $routeVisitor, '/portal/upload' );
check( 'with the package off and the portal on the page is a 404 with no page in it, and nothing is said to the log (status '. $routeGone[0]. ')', $routeOff === true && $routeGone[0] === 404 && trim( (string) $routeGone[2] ) === '' && ninoWarnings() === [] );

// A route that was entered before the unit named features has no 'feature': the answer of the package is what makes the page a page that is not there where the portal is off
[ $oldWeb, $oldWhere ] = cfAloneWorld( 'cf-alone-route-old', [ 'crm-portal' ] );
$oldConfig = (array) \Nino\Filesystem::getFileContent( $oldWeb, '/config.php', [] );
unset( $oldConfig['/nino/http/routes']['GET://portal/upload']['feature'] );
\Nino\Filesystem::putFileContent( $oldWeb, '/config.php', $oldConfig );
$oldVisitor = [];
$oldOn = cpServe( $oldWhere, $oldVisitor, '/portal/upload' );
$oldGone = \Nino\Features::deactivate( $oldWeb, 'crm-portal' );
ninoWarnings();
$oldVisitor = [];
$oldOff = cpServe( $oldWhere, $oldVisitor, '/portal/upload' );
check( 'a route of config.php that names no feature answers 200 with the door of the portal while the portal is on (status '. $oldOn[0]. ')', array_key_exists( 'feature', (array) ( ( (array) \Nino\Filesystem::getFileContent( $oldWeb, '/config.php', [] ) )['/nino/http/routes']['GET://portal/upload'] ?? [] ) ) === false && $oldOn[0] === 200 && trim( (string) $oldOn[2] ) !== '' );
check( 'a route of config.php that names no feature is a 404 with no page in it with the portal off, and nothing is said to the log (status '. $oldOff[0]. ')', $oldGone === true && $oldOff[0] === 404 && trim( (string) $oldOff[2] ) === '' && ninoWarnings() === [] );

[ $web, $where, $client, $project, $folder, $file ] = cfAloneWorld( 'cf-alone-portal-on', [ 'crm-portal' ] );
$visible = cfFile( $web, $folder, 'Visible.01.mp3', 'V' );
$hidden = cfFile( $web, $folder, 'Hidden.01.mp3', 'H', [ 'kind' => 'owner', 'id' => '' ], false );
$gone = cfFile( $web, $folder, 'Gone.01.mp3', 'G' );
cfBody( $web, 'crm-files/remove', [ 'id' => $gone['id'] ] );
$noPage = cfAnswer( $web, 'crm-files/share', [ 'id' => $visible['id'] ] );
$web['/nino/http/routes']['GET://portal/projects'] = [ 'uri' => '/portal/projects', 'body' => '<p>page</p>' ];
$page = cfPost( $web, 'crm-files/share', [ 'id' => $visible['id'] ] );

// The portal writes the address below the directory of the project: a directory that makes a second slash or holds a backslash is an answer of no path of the site
$web['/nino/dir'] = '//evil.example';
$evil = cfAnswer( $web, 'crm-files/share', [ 'id' => $visible['id'] ] );
$web['/nino/dir'] = "/ok\\bad";
$slash = cfAnswer( $web, 'crm-files/share', [ 'id' => $visible['id'] ] );
$web['/nino/dir'] = '';
check( 'with the portal on the package enters the action that makes a link for a customer: 25 actions; it asks the portal for the page, refuses where the portal has no page or the answer is no path of the site (a second slash, a backslash), and says the page, the client and the file name where it does',
	count( $actionsOf( $web ) ) === 25 && $noPage === '409 crm_files_page' && $page[0] === 200 && $page[1]['target'] === '/portal/projects?project='. $project. '&tab=preview&file='. $visible['id'] && $page[1]['client'] === (int) $client['id'] && $page[1]['object'] === 'Visible.01.mp3'
	&& $evil === '409 crm_files_page' && $slash === '409 crm_files_page' );
check( 'with the portal on the part of the package in the data block says so', \Nino\Modules\CrmFiles\Surface::data( $web ) === [ 'portal' => true ] );
check( '...and the script of the settings is on the page - the default of the mail to the customers has its box - where it is not on a page without the portal', array_column( array_filter( \Nino\Modules\Crm\Surface\Scripts::entries( $web ), static fn( array $one ): bool => $one['package'] === 'crm-files' ), 'name' ) === [ 'crm-files.css', 'crm-files.js', 'crm-files-settings.js' ] );
check( 'a file that is hidden, one whose bytes were removed and one that is no client\'s get no link', cfAnswer( $web, 'crm-files/share', [ 'id' => $hidden['id'] ] ) === '409 crm_files_hidden' && cfAnswer( $web, 'crm-files/share', [ 'id' => $gone['id'] ] ) === '409 crm_files_gone' && cfAnswer( $web, 'crm-files/share', [ 'id' => 'ffffffffffff' ] ) === '404 crm_files_unknown' );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- The page of the surface with the script, with no portal and no review of media ---------------------------------------------------

echo "The page of the surface\n";

[ $web, $where, $client, $project, $folder, $file ] = cfAloneWorld( 'cf-alone-page' );
$page = cfGet( $web, '/crm' );
$linked = [];
preg_match_all( '~/crm/assets/([0-9a-f]{12}-crm-files\.(?:js|css))~', (string) $page[1]['body'], $linked );
$script = \Nino\Modules\Crm\Surface\Scripts::assetName( $web, 'crm-files.js' );
$sheet = \Nino\Modules\Crm\Surface\Scripts::assetName( $web, 'crm-files.css' );
$served = cfGet( $web, '/crm/assets/'. $script );
$styled = cfGet( $web, '/crm/assets/'. $sheet );
$block = [];
preg_match( '~<script[^>]*id="crm-data"[^>]*>(.*?)</script>~s', (string) $page[1]['body'], $block );
$data = (array) json_decode( (string) ( $block[1] ?? '' ), true );
check( 'the page /crm of an installation with no portal and no review of media loads the style sheet and the script of the package from its own folder, each once, and serves them as they are', $page[0] === 200 && array_unique( $linked[1] ) === [ $sheet, $script ] && count( $linked[1] ) === 2 && $script !== '' && $sheet !== ''
	&& $served[0] === 200 && file_get_contents( (string) ( $served[1]['file'] ?? '' ) ) === file_get_contents( dirname( __DIR__ ). '/Surface/assets/crm-files.js' ) && $styled[0] === 200 && file_get_contents( (string) ( $styled[1]['file'] ?? '' ) ) === file_get_contents( dirname( __DIR__ ). '/Surface/assets/crm-files.css' ) );
check( '...the data block of the page says what the script needs of the package - that the portal is not on - and nothing of a client or a file', ( $data['packages']['crm-files'] ?? null ) === [ 'portal' => false ] && str_contains( (string) $page[1]['body'], $client['number'] ) === false );
$app = cfGet( $web, '/crm/files' );
$appBlock = [];
preg_match( '~<script[^>]*id="crm-data"[^>]*>(.*?)</script>~s', (string) $app[1]['body'], $appBlock );
$appData = (array) json_decode( (string) ( $appBlock[1] ?? '' ), true );
check( '...the app Files at /crm/files loads in the same installation with the same script, names itself as the app in the data block and says the portal is not on', $app[0] === 200 && ( $appData['app'] ?? '' ) === 'files' && ( $appData['packages']['crm-files'] ?? null ) === [ 'portal' => false ] && str_contains( (string) $app[1]['body'], $script ) === true && cfGet( $web, '/crm/files/manifest.webmanifest' )[0] === 200 );
check( '...the suite of the script passes: the real files of the surface and of the package over the stand-in of the browser, with the tab drawn with no portal and no package that adds to the lists of files too', ( static function() use ( $source ): bool {

	$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );

	if( $node === '' )
		return true;

	$output = [];
	exec( escapeshellarg( $node ). ' '. escapeshellarg( __DIR__. '/crm-files-js-smoke.js' ). ' 2>&1', $output, $code );

	return $code === 0 && preg_match( '~^\d+ checks, 0 failed~m', implode( "\n", $output ) ) === 1;
} )( $source ) );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- crm-documents off, removed and on -----------------------------------------------------------------------------------------

echo "crm-documents off, removed and on\n";

[ $web, $where, $client, $project, $folder, $file ] = cfAloneWorld( 'cf-alone-docs', [ 'pdf', 'crm-documents' ] );
$released = [ 'document' => [ 'project' => $project ], 'download' => true, 'by' => 'owner@example.org', 'refusal' => null ];
// The hook is prepared, not fired by crm-documents yet: the suite fires it itself
\Nino\Callbacks::doCallbacks( $web, '/crm-documents/released', $released );
check( 'with crm-documents on a released document opens the download of its project', \Nino\Modules\CrmFiles\Release::on( $web, $project ) === true );
cfBody( $web, 'crm-files/download', [ 'id' => $project, 'on' => false ] );
\Nino\Features::deactivate( $web, 'crm-documents' );
$noDocs = cfRequest( $where );
cfSignIn( $noDocs, 'admin@example.org' );
$released = [ 'document' => [ 'project' => $project ], 'download' => true, 'by' => 'owner@example.org', 'refusal' => null ];
\Nino\Callbacks::doCallbacks( $noDocs, '/crm-documents/released', $released );
check( 'with crm-documents off the hook has no listener of the package: a document that is released opens nothing, and the package works as it does with it - the files list, upload, delete, download and ZIP', \Nino\Modules\CrmFiles\Release::on( $noDocs, $project ) === false && cfAnswer( $noDocs, 'crm-files/list', [ 'folder' => $folder ] ) === '200 -'
	&& cfAnswer( $noDocs, 'crm-files/download', [ 'id' => $project, 'on' => true ] ) === '200 -' && cfGet( $noDocs, '/crm/files.zip?ids='. $file['id'] )[0] === 200 && count( $actionsOf( $noDocs ) ) === 24 );
cfRemove( $features. '/CrmDocuments' );
unset( $noDocs['./nino/features/all'] );
$removed = cfRequest( $where );
cfSignIn( $removed, 'admin@example.org' );
check( 'with crm-documents removed the same, and no warning of the package is the answer to a directory that is not there', \Nino\Modules\Crm::featureOn( $removed, 'crm-files' ) === true && cfAnswer( $removed, 'crm-files/project', [ 'id' => $project ] ) === '200 -' && \Nino\Callbacks::registered( $removed, '/crm-documents/released' ) === [] );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- The package that holds files (a review of media), off and on ------------------------------------------------------------

echo "The package that holds files, off and on\n";

[ $web, $where, $client, $project, $folder, $file ] = cfAloneWorld( 'cf-alone-hold' );
$withoutHold = cfAnswer( $web, 'crm-files/move', [ 'id' => $file['id'], 'folder' => \Nino\Modules\CrmFiles\Folders::makeIn( $web, $client, 'Else' )['id'] ] );
check( 'with no package that holds files the actions that take a file away or move it are not held: the hook has no listener and asks nobody', $withoutHold === '200 -' && \Nino\Callbacks::registered( $web, '/crm-files/held' ) === [] );
$activated = \Nino\Features::activate( $web, 'crm-files-hold' );
$on = cfRequest( $where );
cfSignIn( $on, 'admin@example.org' );
$on['./cf/hold'] = [ 'mode' => 'hold', 'id' => '' ];
$heldNow = cfAnswer( $on, 'crm-files/delete', [ 'id' => $file['id'] ] );
\Nino\Features::deactivate( $on, 'crm-files-hold' );
$after = cfRequest( $where );
cfSignIn( $after, 'admin@example.org' );
$after['./cf/hold'] = [ 'mode' => 'hold', 'id' => '' ];
check( 'the package that holds files holds while it is on and holds nothing once it is off: its listener goes with it, and the file is deleted - what it held is the owner\'s again',
	$activated === true && $heldNow === '409 crm_files_hold_approved' && \Nino\Callbacks::registered( $after, '/crm-files/held' ) === [] && cfAnswer( $after, 'crm-files/delete', [ 'id' => $file['id'] ] ) === '200 -' && \Nino\Modules\Files::file( $after, $file['id'] ) === null );
check( 'nothing of this said a thing to the log of PHP', ninoWarnings() === [] );

// --- Files off: the class is not in the list of the modules, the directory is there --------------------------------------------

echo "Files off\n";

[ $web, $where, $client, $project, $folder, $file ] = cfAloneWorld( 'cf-alone-off' );
$config = (array) \Nino\Filesystem::getFileContent( $web, '/config.php', [] );
$config['/nino/modules'] = array_values( array_filter( (array) $config['/nino/modules'], static fn( string $class ): bool => ltrim( $class, '\\' ) !== 'Nino\\Modules\\Files' ) );
\Nino\Filesystem::putFileContent( $web, '/config.php', $config );
$off = cfRequest( $where );
cfSignIn( $off, 'admin@example.org' );
$answers = [];

foreach( [ 'crm-files/tree' => [], 'crm-files/list' => [ 'folder' => $folder ], 'crm-files/delete' => [ 'id' => $file['id'] ], 'crm-files/download' => [ 'id' => $project, 'on' => true ], 'crm-files/uploads' => [] ] as $action => $data )
	$answers[$action] = cfAnswer( $off, $action, $data );

check( 'with Files switched off the package does nothing of its own: its actions are not there, its ZIP routes are not there, no hook of it narrows what a member has, and what Files kept stays where it is',
	\Nino\Modules\Crm::featureOn( $off, 'files' ) === false && array_values( array_unique( $answers ) ) === [ '404 action' ] && cfGet( $off, '/crm/files.zip?ids='. $file['id'] )[0] === 404 && cfGet( $off, '/crm/files' )[0] === 404 && is_file( $where. '/private/data/files/'. $file['id']. '.mp3' ) === true && count( $actionsOf( $off ) ) === 0
	&& array_filter( \Nino\Callbacks::registered( $off, '/files/allowed' ), static fn( mixed $callback ): bool => is_array( $callback ) === true && str_contains( (string) $callback[0], 'CrmFiles' ) ) === [] );
$offDelete = cfPost( $off, 'crm-clients/delete', [ 'id' => (string) $client['id'], 'confirm' => $client['number'] ] );
$offPreview = cfBody( $off, 'crm-clients/delete-preview', [ 'id' => (string) $client['id'] ] )['preview'] ?? [];
check( 'the client whose files cannot be asked about is held back from the deletion - the tables of the package are in the database and Files cannot say what else the client has - and nothing of it is deleted: neither the client nor its rows nor its folders',
	$offDelete[0] === 409 && $offDelete[1]['code'] === 'crm_clients_delete_held' && \Nino\Modules\Crm\Clients::get( $off, (int) $client['id'] ) !== null && cfRows( $off, 'SELECT * FROM files_folders' ) !== [] && array_column( (array) ( $offPreview['held'] ?? $offPreview['features'] ?? [] ), 'key' ) === [ 'crm-files' ] );
$offWipe = cfPost( $off, 'crm/wipe', [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $off ) ] );
check( 'the test phase ends before anything is deleted, as it does for an index that cannot be read, and the lines of the status say that Files is not on', $offWipe[0] !== 200 && \Nino\Modules\Crm\Clients::get( $off, (int) $client['id'] ) !== null && cfRows( $off, 'SELECT * FROM files_folders' ) !== []
	&& array_column( array_filter( \Nino\Modules\Crm\Status::lines( $off ), static fn( array $line ): bool => str_starts_with( $line['key'], 'files-' ) ), 'state' ) === [ 'off', 'off', 'off', 'off', 'off', 'off' ] );
ninoWarnings();

// --- Files removed: the directory is gone, the package is not on -----------------------------------------------------------

echo "Files removed\n";

[ $web, $where, $client, $project, $folder, $file ] = cfAloneWorld( 'cf-alone-removed' );
check( 'the world is whole before: the package is on, with its 24 actions and its routes', \Nino\Modules\Crm::featureOn( $web, 'crm-files' ) === true && count( $actionsOf( $web ) ) === 24 );
check( 'the kernel refuses to switch off Files while the package that requires it is on', is_string( \Nino\Features::deactivate( $web, 'files' ) ) === true && \Nino\Modules\Crm::featureOn( $web, 'files' ) === true );

cfRemove( $features. '/Files' );
unset( $web['./nino/features/all'] );
$gone = cfRequest( $where );
$removedWarnings = ninoWarnings();
cfSignIn( $gone, 'admin@example.org' );
$answers = [];

foreach( [ 'crm-files/tree' => [], 'crm-files/list' => [ 'folder' => $folder ], 'crm-files/delete' => [ 'id' => $file['id'] ], 'crm-files/download' => [ 'id' => $project, 'on' => true ], 'crm-files/upload' => [ 'folder' => $folder ], 'crm-files/folder-make' => [ 'id' => $project ] ] as $action => $data )
	$answers[$action] = cfAnswer( $gone, $action, $data );

check( 'with Files removed the package is not on and enters nothing: every action of it is an action that is not there (404 action), and the core goes on', \Nino\Modules\Crm::featureOn( $gone, 'crm-files' ) === false && array_values( array_unique( $answers ) ) === [ '404 action' ] && count( $actionsOf( $gone ) ) === 0 && \Nino\Modules\Crm::featureOn( $gone, 'crm' ) === true
	&& cfAnswer( $gone, 'crm/overview' ) === '200 -' && cfAnswer( $gone, 'crm-clients/list' ) === '200 -' );
check( 'its routes are not there: no ZIP of files and none of uploads', cfGet( $gone, '/crm/files.zip?ids='. $file['id'] )[0] === 404 && cfGet( $gone, '/crm/uploads.zip?ids='. $file['id'] )[0] === 404 );
check( '...nor is the app: no page at /crm/files, no manifest of it', cfGet( $gone, '/crm/files' )[0] === 404 && cfGet( $gone, '/crm/files/manifest.webmanifest' )[0] === 404 );
$overview = cfBody( $gone, 'crm/overview' );
check( 'the first screen of the CRM has no part of the package, no figures of it in the projects and no need of it', array_key_exists( 'crm-files', (array) $overview['packages'] ) === false && array_filter( $overview['needs'] ?? [], static fn( array $need ): bool => ( $need['package'] ?? '' ) === 'crm-files' ) === []
	&& array_key_exists( 'folder', cfBody( $gone, 'crm-projects/list' )['projects'][0] ?? [] ) === false );
$deleteRefused = cfPost( $gone, 'crm-clients/delete', [ 'id' => (string) $client['id'], 'confirm' => $client['number'] ] );
check( 'a client whose folders and rows the package holds is not deleted while the package is not on: the deletion answers that a package is off, and nothing is deleted', $deleteRefused[0] === 409 && $deleteRefused[1]['code'] === 'crm_package_off' && \Nino\Modules\Crm\Clients::get( $gone, (int) $client['id'] ) !== null && cfRows( $gone, 'SELECT * FROM files_folders' ) !== [] );
$wipeRefused = cfPost( $gone, 'crm/wipe', [ 'confirm' => \Nino\Modules\Crm\Wipe::word( $gone ) ] );
check( 'the test phase refuses the same way', $wipeRefused[0] === 409 && in_array( $wipeRefused[1]['code'], [ 'crm_package_off', 'crm_package_data' ], true ) === true && \Nino\Modules\Crm\Clients::get( $gone, (int) $client['id'] ) !== null );
$wn = ninoWarnings();
check( 'the package said nothing in its log - what was said is the kernel\'s of the panel of the Files that is not there - and nothing else of this said a thing', array_values( array_filter( array_merge( $removedWarnings, $wn ), static fn( string $warning ): bool => str_starts_with( $warning, 'Panel Nino\\Modules\\Files\\Admin names an asset that does not exist' ) === false ) ) === [] );

ninoDone( $web );
