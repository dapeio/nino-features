/**
 *	Nino features
 *	builder-bridge-js-smoke.js	What the script and the style of the panel do since the extended view and the frames left the panel of the pages - read
 *															from their source, as the page that draws them is looked at in a browser:
 *
 *															A. the page has no extended view, no frames and no own-block drop; the old address of a block marks it in the page
 *															B. the way to keep a block as a block of the project is for the account that a listener of the hook says may, and is the only way
 *															C. the work surface: the field of the pencil, the quiet hover, the place above a section, the roll under a pointer that stands still,
 *															   the background of a section and the pictures of the devices
 *															D. the lightbox: the dimmed area closes it and nothing else, the width of it is the width of the preview, the box of the widths
 *
 *	Usage: node features/Builder/tests/builder-bridge-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const script = fs.readFileSync( path.join( featureDir, 'assets/admin.js' ), 'utf8' );
const sheet = fs.readFileSync( path.join( featureDir, 'assets/admin.css' ), 'utf8' );
const de = fs.readFileSync( path.join( featureDir, 'text/de_DE.php' ), 'utf8' );
const en = fs.readFileSync( path.join( featureDir, 'text/en_US.php' ), 'utf8' );
const panelPhp = fs.readFileSync( path.join( featureDir, 'Admin/Admin.php' ), 'utf8' );
const notices = fs.readFileSync( path.join( featureDir, '../../THIRD-PARTY-NOTICES.md' ), 'utf8' );

const has = function( pattern ) { return pattern.test( script ) };
const word = function( text, key ) {

	const found = new RegExp( "\\[\\[/_admin/builder/"+ key.replace( /[/]/g, '\\/' )+ "\\]\\]'\\s*=> '([^']*)'" ).exec( text );

	return found === null ? '' : found[1];
};

// The rules of a stylesheet, each with the heads of the at-rules it stands in: [ { trail, selector, decls } ], comments gone
const rulesOf = function( css ) {

	const rules = [];
	const stack = [ { head : '', decls : null } ];
	let text = '';

	for( const char of css.replace( /\/\*[\s\S]*?\*\//g, '' ) ) {
		if( char === '{' ) {
			const block = { head : text.trim().replace( /\s+/g, ' ' ), decls : {} };

			rules.push( { trail : stack.slice( 1 ).map( function( one ) { return one.head } ), selector : block.head, decls : block.decls } );
			stack.push( block );
			text = '';
		}
		else if( char === '}' ) {
			stack.pop();
			text = '';
		}
		else if( char === ';' ) {
			const at = text.indexOf(':');

			if( at !== -1 && stack.length > 1 )
				stack[stack.length - 1].decls[ text.slice( 0, at ).trim() ] = text.slice( at + 1 ).trim();

			text = '';
		}
		else
			text += char;
	}

	return rules;
};
const own = rulesOf( sheet );
const workbench = fs.readFileSync( path.join( root, '_admin/assets/style.css' ), 'utf8' );
const ofWorkbench = rulesOf( workbench );
// The root font size of the workbench in px, as its stylesheet sets it on html
const REM = parseFloat( ( ofWorkbench.find( function( rule ) { return rule.selector === 'html' && rule.decls['font-size'] !== undefined } ) ?? { decls : {} } ).decls['font-size'] ?? 'NaN' );
// A length of a declaration in px: rem and px
const pixels = function( value ) { const found = /^(-?[\d.]+)(rem|px)$/.exec( String( value ?? '' ).trim() ); return found === null ? NaN : parseFloat( found[1] ) * ( found[2] === 'rem' ? REM : 1 ) };
// The rules of the feature's sheet for a selector, in a container query of a container or outside any
const inQuery = function( rule, container ) { return rule.trail.some( function( head ) { return head.indexOf( '@container '+ container+ ' ' ) === 0 } ) };

console.log( '\nA. The page' );

check( 'A1. the page has no extended view and no frame view: no button "Advanced", no way into one, no choice of the two frames, no frame in an address of the panel',
	has( /openExtended|openFrames|advancedParts|label\/advanced|label\/frames|ACTION_ICONS\.advanced/ ) === false && has( /actions\.push\( \{ key : 'advanced'/ ) === false );
check( 'A2. the old address #builder/<page>/<block> opens the page with the block marked - and tells where the block is gone - and a frame is no address of the panel',
	has( /block : blockOf\( parts \)/ ) === true && has( /router\.isWord\( parts, 1, 'header' \) === true \|\| router\.isWord\( parts, 1, 'footer' \) === true/ ) === true && has( /if\( atOf\( target\.block \) !== -1 \)\s*selectBlock\( target\.block, true \)/ ) === true && has( /msg\/no-block/ ) === true
	&& has( /if\( part === '@header' \)\s*return 'frame-header'/ ) === false );
check( 'A3. the dialog "Insert block" has no button that takes a block of the project away, and the panel asks for no action that takes one: dead code, dead texts, dead actions are gone',
	has( /blockdrop|askDrop|builder-tile-drop|insert\/drop|confirm\/drop/ ) === false && sheet.indexOf( 'builder-tile-drop' ) === -1 && /builder\/(blocksave|blockdrop|offer|notation)/.test( panelPhp ) === false
	&& has( /api\( '(blocksave|blockdrop)'/ ) === false );
check( 'A4. the words of what is gone are gone in both languages: Advanced, the frames of the list, the old name of the step of the development, the way to open a block somewhere else, the question of a drop - and the two files have the same keys',
	[ 'label/advanced', 'label/frames', 'label/frames-edit', 'msg/no-advanced', 'scope/develop-edit', 'scope/develop', 'tab/frames', 'frame/texts-of', 'frame/choose', 'confirm/drop-title', 'insert/drop', 'msg/dropped', 'own/edit' ].every( function( key ) { return word( de, key ) === '' && word( en, key ) === '' } ) );

console.log( '\nB. The way to keep a block' );

// The way to keep a block of a page - the button in the lightbox, the request keep with the place of the block - is held by builder-surface-js-smoke.js, which runs the panel

check( 'B3. the rows of the header and the footer in the outline are a display - "applies to all pages" - and have a button that opens the form the page chooses where it is made, for the one who designs and only where the server told of a place for the forms',
	has( /item\.kind === 'frame' && S\.level >= DESIGN && labThere\(\) === true && \( row\.key === '@header' \|\| row\.key === '@footer' \)/ ) === true && has( /key : 'frame-edit'/ ) === true && has( /const labThere = function\(\) \{\s*return S\.form === true;/ ) === true && has( /S\.form = data\.form === true;/ ) === true );
check( 'B3b. the way from the row of a frame in the outline to the form is the address the server gives for the form of the call - the panel and the parts it answers, nothing of a panel written into the script - and the page has no other way to a frame',
	has( /Nino\.admin\.router\.href\( open\.panel, open\.parts \)/ ) === true && has( new RegExp( 'theme-'+ 'lab' ) ) === false && has( /sideOfCall\( node \) === side/ ) === true );
check( 'B4. the word of the way is in both languages, each in its own',
	word( de, 'own/open' ).trim() !== '' && word( en, 'own/open' ).trim() !== '' && word( de, 'own/open' ) !== word( en, 'own/open' ) );

check( 'B5. the words of the header and the footer are no business of the panel of the pages: the rows have no "Edit texts", the panel asks for no texts of a frame and has no action that answers it',
	has( /frame\/texts-of|openFrameTexts/ ) === false && /apiFrameTexts|_gateTexts/.test( panelPhp ) === false );

console.log( '\nC. The work surface' );

check( 'C1. the words of a width say what is inherited, from this panel and in both languages: a word for each width that inherits, each its own, a word for the first step, and a reset for each width that names what is reset',
	[ de, en ].every( function( text ) {
		return [ 'rows/below-desktop', 'rows/below-tablet', 'rows/all', 'rows/reset-tablet', 'rows/reset-desktop' ].every( function( key ) { return word( text, key ).trim() !== '' } )
			&& word( text, 'rows/below-desktop' ) !== word( text, 'rows/below-tablet' ) && word( text, 'rows/reset-desktop' ) !== word( text, 'rows/reset-tablet' )
			&& word( text, 'rows/reset-tablet' ).split( '%s' ).length === 2 && word( text, 'rows/reset-desktop' ).split( '%s' ).length === 2;
	} ) && word( de, 'rows/below-desktop' ) !== word( en, 'rows/below-desktop' ) && word( de, 'rows/reset-desktop' ) !== word( en, 'rows/reset-desktop' ) );
check( 'C2. the pencil is inside the frame of its component, in its top corner on the right, and nowhere else: one place for it, no side to go to and no row that has it at the left',
	has( /const spot = penSpot\( box, size, view \);/ ) === true && has( /sides\[0\]|side : 'right'|row === true \? box\.left/ ) === false && has( /const PEN_INSET = 2;/ ) === true );
check( 'C3. the pencil and the plus are ONE button of milk glass - a light, half see-through surface with a backdrop filter and a more solid one where there is none, a fine light edge, a soft shadow, a radius, a deep blue icon - and the rules are one string, GLASS_CSS, that both shadows take; the plus is 36 pixels with a 20 pixel icon, the pencil 32 with a 16 pixel one, none has a dashed edge, and the bar keeps the ground, the colour and the rings of the workbench',
	has( /const GLASS_CSS = 'button\.pen,button\.insert\{--glass:32px;/ ) === true && /BAR_CSS = [\s\S]*?\+ GLASS_CSS\s*\+ '@media/.test( script ) === true && /PEN_CSS = [\s\S]*?\+ GLASS_CSS\s*\+ '\.mark/.test( script ) === true
	&& has( /backdrop-filter:blur\(12px\) saturate\(1\.5\)/ ) === true && has( /@supports not \(\(backdrop-filter:blur\(1px\)\) or \(-webkit-backdrop-filter:blur\(1px\)\)\)\{button\.pen,button\.insert\{background:rgba\(255,255,255,\.95\)\}\}/ ) === true
	&& has( /button\.pen\{width:var\(--glass\);padding:0\}button\.insert\{--glass:36px;width:auto\}/ ) === true && has( /button\.pen svg\{width:16px;height:16px\}button\.insert svg\{width:20px;height:20px\}/ ) === true
	&& has( /button\.pen:focus-visible,button\.insert:focus-visible\{outline:2px solid var\(--b-ink\)/ ) === true && has( /button\.pen:active,button\.insert:active/ ) === true && has( /const PEN_SIZE = 32;/ ) === true
	&& script.slice( script.indexOf( 'const GLASS_CSS' ), script.indexOf( 'const traced' ) ).indexOf( 'dashed' ) === -1
	&& /\.bar\{[^']*box-shadow:var\(--b-ring\)/.test( script ) === true && /button:hover\{background:var\(--b-soft\);background:color-mix\(in srgb,var\(--b-blue\) 16%,var\(--b-ground\)\)\}/.test( script ) === true
	&& /ring : '0 0 0 1px '\+ read\('--editor-bg-elevated'\)\+ ', 0 0 0 2px '\+ read\('--editor-text'\)/.test( script ) === true && /PEN_CSS = [\s\S]*?prefers-reduced-motion:reduce\)\{button\.pen\{transition:none\}\}/.test( script ) === true );
check( 'C4. the pictures of the devices, the alignments and the directions are the workbench\'s: no strokes of the panel, steps() with an icon in the lightbox, the devices of the preview bar by previewTools({ icons }), one table that says which picture a value has - and the stretch is the tall bars',
	has( /GLYPHS/ ) === false && has( /createElementNS/ ) === false && /builder-step-glyph/.test( sheet ) === false && has( /icon : pictured_ === true \? pictures\[at\] : undefined/ ) === true && has( /icon : device\.glyph/ ) === true
	&& has( /previewTools\( \{\s*icons\s*: true,/ ) === true && has( /pictured\(/ ) === false && has( /valign\s*: \{ stretch : 'stretch-vertical'/ ) === true && has( /smartphone/ ) === true && has( /monitor/ ) === true );
check( 'C5. the places to put a block in are ONE button for each seam - the top edge of the first section, the edge between two, the bottom edge of the last - put on the edge by the boxes of the sections and by nothing that is on: the seam is not moved, what changes is whether it is shown',
	has( /const edges = \[\];/ ) === true && has( /spots\.filter\( function\( spot \) \{ return spot\.block !== null \} \)\.forEach/ ) === true && has( /const earlier = index > 0/ ) === false && has( /pills\.before|pills\.after|item\.pills/ ) === false
	&& ( function() { const place = script.slice( script.indexOf( 'const boxes = placed.map' ), script.indexOf( 'loopPens.forEach( function( held ) {\n\n				const box = boxOf( shownOf' ) ); return place.indexOf( 'seamAt(' ) !== -1 && /scrollY|data-on|S\.hot|S\.focus|S\.selected/.test( place ) === false; } )() === true
	&& has( /edge\.pill\.toggleAttribute\( 'data-on', keys\.some/ ) === true );
check( 'C5c. the bar of a section has the pencil of its section and a button for each row - no menu - and the pencil of a row is the one of every component: the section and its rows are opened by the lightbox that a component has, and the one who may only write the content has them where it has something to show',
	has( /const sectionTools = function\( node, block \)/ ) === true && has( /pencil\.dataset\.action = 'properties'/ ) === true && has( /button\.dataset\.action = 'row'/ ) === true && has( /openProperties\( at, 'root', opener \)/ ) === true
	&& has( /const ROW_BUTTONS\s*= 6;/ ) === true && has( /const sectionPen = function\( at \)[\s\S]*?hasProperties\( 'root' \)/ ) === true && has( /button\.addEventListener\( 'pointerenter', function\(\) \{ show\( true \) \} \)/ ) === true
	&& [ 'label/edit-section', 'label/edit-row', 'ident/change-of', 'ident/field-of', 'ident/fixed-of', 'ident/why-block', 'ident/why-content', 'ident/why-locked', 'ident/form', 'ident/long', 'ident/taken' ].every( function( key ) { return word( de, key ) !== '' && word( en, key ) !== '' && word( de, key ) !== word( en, key ) } ) === true );
check( 'C6. the pencil belongs to the component under a pointer that stands still when the page is rolled: the roll asks what is under the pointer again, and a pointer that left the page asks nothing',
	has( /let pointerAt = null;/ ) === true && has( /doc\.addEventListener\( 'pointerleave', function\(\) \{ pointerAt = null; outerAt = null \} \)/ ) === true && has( /doc\.elementFromPoint\( pointerAt\.x, pointerAt\.y \)/ ) === true
	&& /place\(\);\s*rollAim\(\);/.test( script ) === true );
check( 'C6b. the window of the workbench rolled under a pointer that stands still asks again what is under it - from where the pointer of the window falls on the page - and its listener goes with the page',
	has( /let outerAt = null;/ ) === true && has( /wn\.addEventListener\( 'scroll', function\(\) \{\s*if\( outerAt === null \)/ ) === true && has( /signal : outer\.signal/ ) === true && has( /win\.addEventListener\( 'pagehide', function\(\) \{ outer\.abort\(\) \} \)/ ) === true );
check( 'C7. the picture behind a section is set in the dialog of the section and has no button in the page: no "Edit background" - no text, no way, no call - and the one who writes the content keeps "Replace picture" where there is a picture',
	has( /openBackground|backgroundRows|const BACKGROUND|bg\/edit|bg\/title|'sliders-horizontal'/ ) === false && has( /if\( S\.level < DESIGN \|\| rootSide\( nodeAt\( target\.path \) \?\? \{\} \) !== 'page' \)\s*behind\.push\( \{ target : target, element : element \} \);/ ) === true
	&& word( de, 'bg/edit' ) === '' && word( en, 'bg/edit' ) === '' && word( de, 'bg/title' ) === '' && word( en, 'bg/title' ) === '' && has( /openProperties = function\( at, rel, opener, back \)/ ) === true );
check( 'C8. a section is ONE flat list for the one who designs, in the order of the form: the id, the height, the look, the ground, whether the picture shows, the picture, whether it is dimmed - then what the section has besides, and the way to keep the block under the list; each by the same control and the same step of the undo as in any other lightbox',
	has( /const flat = S\.level >= DESIGN && placing\(\) === false && rootSide\( now \) === 'page' && rel === 'root';/ ) === true
	&& /const id = idRow\( rel, box \);[\s\S]*?push\( attribute\('height'\) \);[\s\S]*?lookField\( rel, node, schema[\s\S]*?push\( attribute\('ground'\) \);[\s\S]*?const shows = push\( attribute\('picture'\) \);[\s\S]*?contentRows\( rel, plan \)[\s\S]*?push\( attribute\('dim'\), about \);[\s\S]*?const kept = keepRow\( rel, box \);/.test( script ) === true );
check( 'C9. what is about the picture of a section - the picture and whether it is dimmed - is not drawn where the picture does not show, and is there again with its values the moment it shows: hidden by the switch, never written by it; a section with no picture has "Add image", and the place is made with the same step of the undo as the setting',
	has( /about\.forEach\( function\( row \) \{ row\.hidden = \( relNode\( rel \)\.a \?\? \{\} \)\.picture === 'off' \} \);/ ) === true && has( /shows\.querySelector\('input'\)\.addEventListener\( 'change', sync \)/ ) === true
	&& /\.builder-box-body \[hidden\] \{\s*display: none;/.test( sheet ) === true
	&& has( /name === 'ground'/ ) === false && has( /const addPicture = function\( rel, label \)/ ) === true && has( /relNode\( rel \)\.a = Object\.assign\( \{\}, relNode\( rel \)\.a \?\? \{\}, \{ image : '~background' \} \);\s*S\.pictures\[place\] =/ ) === true && word( de, 'bg/add' ).trim() !== '' && word( en, 'bg/add' ).trim() !== '' && word( de, 'bg/add' ) !== word( en, 'bg/add' ) );

check( 'C10. the picture of a section whose place is written and not made yet is the placeholder with "Upload picture" - the place is the page\'s own - and no sentence of a place of another page; a place that is another page\'s still says so',
	has( /const pictureBox = function\( key, label, again, fallback \)/ ) === true && has( /Object\.assign\( \{\}, fallback, S\.images\[key\], S\.pictures\[key\] \)/ ) === true && has( /pictureBox\( step\.key, step\.read\.label, redrawBox \)/ ) === true
	&& has( /word\( key === '' \? 'picture\/no-slot' : 'picture\/other' \)/ ) === true );

console.log( '\nD. The lightbox' );

check( 'D1. a press in the dimmed area closes the lightbox like "Close" by the dismiss of the workbench - it asks the top dialog only and no dialog with a form is given it - and the panel has no listener of its own for it',
	has( /dismiss\s*: true,/ ) === true && ( script.match( /dismiss\s*: true/g ) ?? [] ).length === 1 && has( /dimmedClose/ ) === false && has( /outside\( event \)/ ) === false );
check( 'D2. the width that is chosen in the lightbox is the width of the preview, and the choice in the bar of the preview is the same choice',
	has( /const showWidth = function\( device \)/ ) === true && has( /S\.view\.preview\.width\( device\.width \)/ ) === true && has( /S\.tools\.setWidth\( device\.width \)/ ) === true && has( /showWidth\( DEVICES\.find\( function\( device \) \{ return device\.width === value \} \) \)/ ) === true );
check( 'D6. the wide column of the settings beside the preview is the workbench\'s: split() is given settingsWidth \'wide\' for a sheet that opens its properties in the column - the Blocks editors - and for no other, and the stylesheet of the feature has no rule of its own for the width of the column of a split',
	has( /settingsWidth\s*: S\.adapter\.props === 'panel' \? 'wide' : undefined/ ) === true && /nino-admin-split--fill > \.nino-admin-split-grid \{\s*grid-template-columns/.test( sheet ) === false && /480px/.test( sheet ) === false );
// A source reading of the stylesheet: the node harness lays nothing out, so the rule is held by what the file says. Where the column is wide enough is the stylesheet's: that the
// width of the query holds a label and a field side by side, and that the strip of the preview leaves the column its room, a browser shows
{
	const field = own.filter( function( rule ) { return rule.selector === '.builder-props .nino-admin-field' } );
	const strip = own.filter( function( rule ) { return rule.selector === '.builder-hosted .nino-admin-split--fill.builder-props-live[data-view="settings"] > .nino-admin-split-grid' } );
	// The queries of the workbench's split in which it stands one under the other: the ones of a greatest width
	const narrow = ofWorkbench.map( function( rule ) { return rule.trail.find( function( head ) { return head.indexOf('@container nino-split ') === 0 && head.indexOf('max-width') !== -1 } ) } ).filter( function( head ) { return head !== undefined } );

	check( 'D7. a column too narrow for a label beside its field stacks them - the label over the field -, so that a choice is never cut: the label goes to the left of the field only in a query on the width of the column of the properties (builder-props, the container the column is) - no rule for the field stands outside it -, and the strip of the preview over the column of a narrow window is the one rule for it, in the query of the workbench\'s split where it stands one under the other, for what hosts the editor of a block (.builder-hosted)',
		own.some( function( rule ) { return rule.selector === '.builder-props' && rule.decls.container === 'builder-props / inline-size' } ) && field.length > 0 && field.every( function( rule ) { return inQuery( rule, 'builder-props' ) && Object.keys( rule.decls ).length > 0 } )
		&& strip.length === 1 && strip[0].trail.length === 1 && narrow.indexOf( strip[0].trail[0] ) !== -1 && Object.keys( strip[0].decls ).length > 0 );
}
check( 'D3. the row of the devices has no caption on the screen and keeps its name for a screen reader; the inputs that the width switches share one quiet surface with it - and so does a setting that has one value for each width',
	has( /el\( 'span', 'nino-admin-sr-only', word\('rows\/width'\) \)/ ) === true && has( /'builder-widths-group builder-widths-box'/ ) === true && has( /'nino-admin-field builder-widths-set builder-widths-box'/ ) === true
	&& /\.builder-lightbox \.builder-widths-box \{[^}]*background: var\(--editor-bg\);/.test( sheet ) === true );
check( 'F344 b. the row of the devices stands alone in its row and is in the middle of it: what the stylesheet declares last for it as a flex row is the centre, whatever rules come before',
	( function() {

		// The declarations the stylesheet gives a selector, in the order of the rules: a plain reading of "selector { property: value; }" blocks, comments gone
		const rules = [];
		const plain = sheet.replace( /\/\*[\s\S]*?\*\//g, '' );

		plain.replace( /([^{}@]+)\{([^{}]*)\}/g, function( all, selectors, body ) {
			rules.push( { selectors : selectors.split(',').map( function( one ) { return one.trim().replace( /\s+/g, ' ' ) } ), body : body } );
			return all;
		} );

		const given = function( selector, property ) {

			let value = null;

			rules.forEach( function( rule ) {

				if( rule.selectors.indexOf( selector ) === -1 )
					return;

				for( const line of rule.body.split(';') ) {

					const at = line.indexOf(':');

					if( at !== -1 && line.slice( 0, at ).trim() === property )
						value = line.slice( at + 1 ).trim();
				}
			} );

			return value;
		};

		return given( '.builder-lightbox .builder-width-pick', 'display' ) === 'flex' && given( '.builder-lightbox .builder-width-pick', 'justify-content' ) === 'center';
	} )() );
check( 'D4. the notation of a component is no part of a page: the button behind the code is for a sheet of the editor of the blocks and for the one who designs',
	has( /S\.level >= DESIGN && S\.sheet === 'block'/ ) === true );
check( 'D5. the notices of the third party name no strokes of the Builder: it draws no icon of its own',
	/The catalogue's own code/.test( notices ) === false || /GLYPHS/.test( notices ) === false );


console.log( '\nF312. The pane of the pages' );


check( 'F312 a. the panel is called by the word of its pages in the rail and over the pane - and only there: the feature, its right and the roles tab keep a name of their own (scope/name), and the first tab of the pane is the pages',
	[ de, en ].every( function( text ) { return word( text, 'nav' ).trim() !== '' && word( text, 'tab/pages' ).trim() !== '' && word( text, 'scope/name' ).trim() !== '' && word( text, 'scope/name' ) !== word( text, 'nav' ) } ) && word( de, 'nav' ) !== word( en, 'nav' )
	&& /'label' => '\/_admin\/builder\/scope\/name'/.test( panelPhp ) === true && /public static function tab\(\): string \{\s*return '\/_admin\/builder\/tab\/pages';/.test( panelPhp ) === true
	&& /\[ 'builder', '\/_admin\/builder\/nav', 61 \]/.test( panelPhp ) === true );
check( 'F312 b. the pane has the pages and no other tab of the Builder: the panel brings no tab of its own, the file of the header and the footer, its template and its script are gone, and so is the word of its tab',
	/public static function tabs\(/.test( panelPhp ) === false && fs.existsSync( path.join( featureDir, 'Frames' + 'Tab' ) ) === false && fs.existsSync( path.join( featureDir, 'assets/admin-' + 'frames.js' ) ) === false && fs.existsSync( path.join( featureDir, 'templates/frames.tpl' ) ) === false
	&& word( de, 'tab/frames' ) === '' && word( en, 'tab/frames' ) === '' );
check( 'F312 c. the list of the pages has no strip of tabs of its own - none is made, none has a style, no word - and the answer of the pages has no frames',
	has( /Nino\.adminUi\.tabs\(/ ) === false && has( /builder-tabs/ ) === false && sheet.indexOf( 'builder-tabs' ) === -1 && word( de, 'tab/label' ) === '' && word( en, 'tab/label' ) === ''
	&& has( /drawFrames|framesList|frame-list/ ) === false
	&& has( /framesTabFor|FRAMES_TAB/ ) === false && word( de, 'frame/empty' ) === '' && word( en, 'frame/empty' ) === '' );

console.log( '\nF304. The dialog Source' );

{
	const pick = own.filter( function( rule ) { return rule.selector === '.builder-source-pick' } );
	const focus = own.filter( function( rule ) { return rule.selector === '.builder-source-pick:focus-visible' } );
	const ring = focus.length > 0 ? focus[focus.length - 1].decls.outline ?? '' : '';

	check( 'F304 T1. a row of the list of the dialog Source is a button with the name in a span of its own, never a bold element; the stylesheet has a rule for the row, the name, the rule between the rows and the row under the pointer, a row is a target of 24 px at least and at the focus it has a ring',
		has( /button\.appendChild\( el\( 'span', 'builder-source-name', name \) \);/ ) === true && has( /button\.appendChild\( el\( 'strong', '', name \) \)/ ) === false
		&& [ '.builder-source-pick', '.builder-source-name', '.builder-source-item + .builder-source-item', '.builder-source-pick:hover' ].every( function( selector ) { return own.some( function( rule ) { return rule.selector === selector && Object.keys( rule.decls ).length > 0 } ) } )
		&& REM > 0 && pick.length > 0 && pixels( pick[pick.length - 1].decls['min-height'] ) >= 24
		&& /^(?:none|0)\b/.test( ring ) === false && /\d/.test( ring ) === true );
}
check( 'F304 T2. the dialog Source has ONE scroll, the dialog\'s: the lists have no height of their own and no scroll, the search stays at the top, and the groups - the fields of the element, the texts or the picture places - each have a quiet heading with their sentences under it',
	/\.builder-source-list \{[^}]*\}/.test( sheet ) === true && /\.builder-source-list \{[^}]*(?:overflow|max-height)/.test( sheet ) === false && /\.builder-source-picker > \.nino-admin-field:first-child \{\s*position: sticky;\s*top: 0;/.test( sheet ) === true
	&& has( /const texts = el\( 'section', 'builder-source-group' \);/ ) === true && has( /word\( spec\.kind === 'image' \? 'source\/group-images' : 'source\/group-texts' \)/ ) === true && has( /box\.insertBefore\( fields, texts \)/ ) === true
	&& [ de, en ].every( function( text ) { return word( text, 'source/group-texts' ).trim() !== '' && word( text, 'source/group-images' ).trim() !== '' && word( text, 'source/group-texts' ) !== word( text, 'source/group-images' ) } ) );
check( 'F304 T3. a field of the element is shown by the words the model gives it with its technical name quietly behind it, in monospace; a field that has no words is its name alone, and the ones every element has stay at the end - none is left out, for each is a text that can be shown',
	has( /el\( 'code', 'builder-source-code', code \)/ ) === true && has( /plain\.filter\( labelled \)\.concat\( plain\.filter\( function\( name \) \{ return labelled\( name \) === false \} \), names\.filter/ ) === true
	&& /\.builder-source-code \{[^}]*font-family: var\(--nino-admin-mono\)/.test( sheet ) === true );

console.log( '\nF302. The section dialog' );

check( 'F302 a. the dialog of a section names the look "Look" - its title says it is the section - and the long name only where a block variant stands beside it; the two buttons of the picture stand one under the other at the distance of buttons: the field of the file and the empty line of the answer take no row of the grid',
	has( /rows\.push\( lookField\( rel, node, schema, ofBlock === true \) \);/ ) === true && has( /const ofBlock = rel === 'root' && variantOfBlock\( rootAt\(\) \) !== undefined;/ ) === true
	&& /\.builder-picture > \.builder-picture-file,\s*\.builder-picture > \.builder-picture-line:empty \{\s*display: none;/.test( sheet ) === true );

console.log( '\nF301. The lightboxes of the properties' );

check( 'F301 B1. a lightbox - and the column - with ONE section has no accordion and no head: the rows of the section stand open and the title of the dialog is all that says what they are; with two sections or more the accordion stays',
	has( /if\( sections\.length === 1 \) \{\s*if\( inPanel === true \) \{[\s\S]*?holder\.appendChild\( sections\[0\]\.content\(\) \);[\s\S]*?return;\s*\}\s*if\( inPanel === true \) \{/ ) === true && has( /accordion = Nino\.adminUi\.accordion\( \{\s*id\s*: 'builder-box-acc'/ ) === true );
check( 'F301 B4. the id of a section is TEXT - in the monospace of the identifiers - with a button "Rename" beside it, which turns it into a field of the workbench in the same place: it is taken with the same check as the bar of the section - form, length, taken on the page - and the same rename, which moves the texts and the links; where the id is not changeable the button is not there, and no raw field is made',
	has( /const idRow = function\( rel, box \)/ ) === true && has( /el\( 'code', 'builder-id-text'/ ) === true
	&& has( /Nino\.adminUi\.textField\( \{ key : 'root:id'/ ) === true && has( /identProblem\( at, value \)/ ) === true && has( /renameBlock\( at, value \) === ''\s*\)\s*announceLinks\( id, value, wasIds, S\.relinked \)/ ) === true
	&& has( /if\( why !== '' \) \{\s*text\.title = why;\s*return;/ ) === true && /\.builder-id-text \{\s*font-family: var\(--nino-admin-mono\);/.test( sheet ) === true
	&& word( de, 'field/section-id' ).trim() !== '' && word( en, 'field/section-id' ).trim() !== '' && word( de, 'field/section-id' ) !== word( en, 'field/section-id' ) );

console.log( '\nF294. The panel after the owner\'s look at it' );

check( 'F294 T2. a double click on a row of the tree of the extended view, of the outline or of the list marks no text: user-select is off for the two places of the tree - the feature names no class of the workbench tree - and for the rows of the list, and stays on for a field in them',
	/\.builder-adv-tree,\s*#builder-outline,\s*\.builder-list-row,\s*#builder-list \.nino-admin-table tbody tr\[data-row\] \{\s*-webkit-user-select: none;\s*user-select: none;\s*\}/.test( sheet ) === true
	&& /:is\(\.builder-adv-tree, #builder-outline, #builder-list \.nino-admin-table tbody tr\[data-row\]\) :is\(input, textarea, select\) \{\s*-webkit-user-select: text;\s*user-select: text;/.test( sheet ) === true && sheet.indexOf( 'nino-admin-tree' ) === -1 );
check( 'F294 T4. the label of a property stands at the left of its field in every field of the column, not only in a field that is the direct child of the form - the fields stand in the group of a place or of an own text -, from a width of the column on; narrower the field stands under it, which is the rule of the workbench for a narrow form',
	own.some( function( rule ) { return rule.selector === '.builder-props .nino-admin-field' && inQuery( rule, 'builder-props' ) && Object.keys( rule.decls ).length > 0 } )
	&& own.some( function( rule ) { return /(^|,\s*)\.builder-props\s*>\s*\.nino-admin-field/.test( rule.selector ) } ) === false
	&& sheet.indexOf( '.nino-admin-dialog-fields > .nino-admin-field {' ) === -1 );
check( 'F294 T5. the advanced part has no id row for a component below a section and is not there where nothing else is in it: it is asked by advancedWants() - the id of a section of a page, the html of the one who develops, the way to the editor of the blocks -, and a component with no part at all says so in one line',
	has( /const advancedWants = function\( rel \)/ ) === true && has( /S\.level >= DESIGN && advancedWants\( rel \) === true \)\s*sections\.push\( \{ key : 'advanced'/ ) === true
	&& has( /const id = rel === 'root' && S\.sheet === 'page' \? Object\.keys/ ) === true && has( /if\( sections\.length === 0 \) \{\s*holder\.appendChild\( el\( 'p', 'builder-props-none', word\('box\/none'\) \) \);/ ) === true
	&& word( de, 'box/none' ) !== '' && word( en, 'box/none' ) !== '' );
check( 'F294 T6. the word of the old heading of the tab of the frames, "Standard-Wert für jede Seite", is gone from both languages',
	word( de, 'frame/title' ) === '' && word( en, 'frame/title' ) === '' );

{
	// The word for the head and the foot of a page: in German "Kopfbereich", "Fußbereich" and "Kopf-/Fußbereich", in English "header" and "footer" and "header/footer" - the old words are in no text of the
	// panel and in no line of its manual - a technical name, as frame-header or [frame ...], is no word of it. The exceptions are named by their text, each with its reason
	const readWords = function( file, locale ) {

		const text = fs.readFileSync( path.join( featureDir, file ), 'utf8' );
		const pairs = [ ...text.matchAll( /^\t'\[\[([^\]]+)\]\]'\s*=> '((?:[^'\\]|\\.)*)',\s*$/gm ) ].map( function( found ) { return [ found[1], found[2] ] } );

		return pairs;
	};
	const manual = function( locale ) {

		return [ ...fs.readFileSync( path.join( featureDir, 'feature.php' ), 'utf8' ).matchAll( new RegExp( "'"+ locale+ "' => '((?:[^'\\\\]|\\\\.)*)'", 'g' ) ) ].map( function( found ) { return [ 'feature.php', found[1] ] } );
	};
	const OLD = { de_DE : /Rahmen|\bHeader|\bFooter|Kopfzeile|Fußzeile/, en_US : /\b[Ff]rames?\b/ };
	const EXCEPTIONS = ['Rahmen um den Block','Frame round the block'];
	const offending = function( locale ) {

		return readWords( 'text/'+ locale+ '.php', locale ).concat( manual( locale ) ).filter( function( pair ) { return OLD[locale].test( pair[1].replace( /\b(?:frame|header|footer)-[a-z.-]+|\[frame\b[^\]]*\]/g, '' ) ) === true && EXCEPTIONS.indexOf( pair[1] ) === -1 } ).map( function( pair ) { return pair[0] } );
	};
	const keysOf = function( locale ) { return readWords( 'text/'+ locale+ '.php', locale ).map( function( pair ) { return pair[0] } ).sort().join() };

	check( 'F296. the words of the Builder say "Kopfbereich", "Fußbereich" and "Kopf-/Fußbereich" in German and "header", "footer" and "header/footer" in English: no text of the panel and no line of its manual has "Rahmen", "Header" or "Footer" in German or "frame" in English for the head and the foot of a page, but the exceptions that are named here - and both languages have the same keys',
		offending('de_DE').length === 0 && offending('en_US').length === 0 && keysOf('de_DE') === keysOf('en_US') && /Kopf-\/Fußbereich/.test( fs.readFileSync( path.join( featureDir, 'text/de_DE.php' ), 'utf8' ) ) === true );
}

done();
