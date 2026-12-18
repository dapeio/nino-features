/**
 *	Nino features
 *	theme-lab-stepper-js-smoke.js		The arithmetic behind the fields of the tokens of the panel Theme lab - what a press on - or + does to a value, what the browser takes for a
 *												value before the server says, and when the preview's measured value stands for the CSS - with no page and no frame:
 *
 *												A. a share goes by five points inside 1% and 1000%; a length by its unit and stays a length - a typed length is fixed, a typed percentage is relative
 *												B. a length does not go below zero unless the token is signed, and a signed one steps through zero to the minus without a drift of the places
 *												C. where the theme stores nothing: a press starts from 100% of the default, from a length where the default is zero, from the default or the measured value of a number
 *												D. a number goes by its step on the grid counted from its lowest value and stays inside its bounds; a time by its unit
 *												E. the coarse check of a typed value: what it takes and what it refuses, as the kernel's rule does, for every kind
 *												F. the measured value: pixels with one place, and the rule that says the CSS sets the token where the value on :root is at no element of the component
 *												G. the default of a token, read for the words of the empty field: a var() that names one custom property, what is calculated, a plain value
 *												H. the angle of a gradient: a press goes by fifteen degrees, a typed value is held to the grid of the token, and a number of 0 to 100 goes by its own step
 *
 *												The script is loaded over the kernel's stand-in of a page, as theme-lab-js-smoke.js does. theme-lab-smoke.php runs this where node is on the path.
 *
 *	Usage: node features/ThemeLab/tests/theme-lab-stepper-js-smoke.js
 *	       NINO_ROOT=../nino node features/ThemeLab/tests/theme-lab-stepper-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, load, element, adminPage } = require( path.join( root, 'tests/harness.js' ) );

const relative = path.relative( root, path.join( __dirname, '../assets/admin.js' ) );

const h = adminPage( { 'theme-lab' : [], theme : [] } );
const mount = element('div');

mount.id = 'theme-lab-list';
h.page.appendChild( mount );
h.Nino.content.getText = function() { return '' };
h.router.start();
load( relative, h.context );

const S = h.admin['theme-lab'].stepper;

// The tokens as the list of the panel gives them
const size = { key : 'section-title.size', kind : 'text', default : 'var(--page-text-5)' };
const radius = { key : 'section-col.radius', kind : 'length', default : 'var(--page-radius)' };
const rule = { key : 'section-title.rule', kind : 'length', default : '0px' };
const bare = { key : 'x.y', kind : 'length', default : '0' };
const tracking = { key : 'section-title.tracking', kind : 'length', default : '0em', signed : true };
const space = { key : 'section-wrap.space', kind : 'space', default : 'var(--page-space-6)' };
const weight = { key : 'section-title.weight', kind : 'number', default : 'var(--page-weight-title)', min : 100, max : 900, step : 100 };
const leading = { key : 'section-title.leading', kind : 'number', default : '1.2', min : 0.8, max : 2.4, step : 0.05 };
const motion = { key : 'page.motion', kind : 'time', default : '.15s' };
const choice = { key : 'section-title.transform', kind : 'choice', default : 'none', options : [ [ 'none', 'None' ], [ 'uppercase', 'Upper' ] ] };
const colour = { key : 'section-title.colour', kind : 'colour', default : 'var(--brand-ink)', options : [ [ 'ink', '' ], [ 'accent', '' ] ] };
const gradient = { key : 'button.gradient', kind : 'gradient', default : 'none', options : [ [ 'none', '' ], [ 'gradient-1', '' ], [ 'gradient-2', '' ] ] };
const angle = { key : 'gradient-1-angle', kind : 'number', default : '135', min : 0, max : 360, step : 1 };
const stretch = { key : 'gradient-1-start', kind : 'number', default : '0', min : 0, max : 100, step : 1 };
const font = { key : 'header-nav.font', kind : 'font', default : 'var(--brand-font-text)', options : [ [ 'title', '' ], [ 'text', '' ] ] };

const up = function( spec, text, context ) { return S.step( spec, text, 1, context ) };
const down = function( spec, text, context ) { return S.step( spec, text, -1, context ) };

console.log( 'Theme lab - the stepper\n' );

// --- A. a share and a length -------------------------------------------------------------------------------------------------

check( 'a share goes by five points: 120% is 125% and 115%', up( size, '120%' ) === '125%' && down( size, '120%' ) === '115%' );
check( 'a share with places keeps them: 102.5% is 107.5%', up( size, '102.5%' ) === '107.5%' && down( size, '102.5%' ) === '97.5%' );
check( 'a share is held between 1% and 1000%: 5% down is 1%, 1000% up is 1000%, 998% up is 1000%', down( size, '5%' ) === '1%' && down( size, '1%' ) === '1%' && up( size, '1000%' ) === '1000%' && up( size, '998%' ) === '1000%' );
check( 'a typed length is fixed: it goes by its unit and is a length after the press - 12px by a pixel', up( size, '12px' ) === '13px' && down( size, '12px' ) === '11px' );
check( '3rem goes by a sixteenth of a rem, and stays rem', up( size, '3rem' ) === '3.0625rem' && down( size, '3rem' ) === '2.9375rem' );
check( 'em goes by a twentieth', up( size, '2em' ) === '2.05em' && down( size, '2em' ) === '1.95em' );
check( 'ch goes by half, vw and vh by a quarter', up( size, '4vw' ) === '4.25vw' && down( size, '4vh' ) === '3.75vh' && up( size, '70ch' ) === '70.5ch' );
check( 'sixteen presses of + on a rem make a rem, with no drift of the places', ( function() {
	let value = '1rem';
	for( let i = 0; i < 16; i++ ) value = up( size, value );
	return value === '2rem';
} )() );
check( 'ten presses of + on a tracking from 0.05em make half an em and no place more than the kernel reads', ( function() {
	let value = '0.05em';
	for( let i = 0; i < 9; i++ ) value = up( tracking, value );
	return value === '0.5em';
} )() );
check( 'a share that goes up and down is where it was, a length too', down( size, up( size, '120%' ) ) === '120%' && down( size, up( size, '0.7rem' ) ) === '0.7rem' );

// --- B. below zero ------------------------------------------------------------------------------------------------------------

check( 'a length does not go below zero where the token is not signed: 0.5px down is 0px, 0px down is 0px', down( radius, '0.5px' ) === '0px' && down( radius, '0px' ) === '0px' && down( size, '0.03rem' ) === '0rem' );
check( 'a zero with no unit is a length of pixels: 0 up is 1px, down is 0px', up( rule, '0' ) === '1px' && down( rule, '0' ) === '0px' );
check( 'a signed length goes through zero to the minus: 0.05em down is 0em, 0em down is -0.05em, -0.05em down is -0.1em', down( tracking, '0.05em' ) === '0em' && down( tracking, '0em' ) === '-0.05em' && down( tracking, '-0.05em' ) === '-0.1em' );
check( 'and back up: -0.05em up is 0em, which is no minus zero', up( tracking, '-0.05em' ) === '0em' && up( tracking, '-0.05em' ).indexOf('-') === -1 );
check( 'a signed length that is typed in pixels steps by pixels: -1px up is 0px', up( tracking, '-1px' ) === '0px' && down( tracking, '-1px' ) === '-2px' );
check( 'a signed length is not signed in every kind: the same value on a space goes no lower than zero', down( space, '0.05em' ) === '0em' && down( Object.assign( {}, space, { signed : true } ), '0.05em' ) === '0em' && down( Object.assign( {}, tracking, { signed : undefined } ), '0em' ) === '0em' );
check( 'a length is held to what the kernel reads, four figures before the point: 9999.5px up is 9999.9999px at most', up( size, '9999.9999px' ) === '9999.9999px' );

// --- C. nothing stored --------------------------------------------------------------------------------------------------------

check( 'a field with no value starts from 100% of the default, which a press moves relative to it: 105% and 95%', up( size, '' ) === '105%' && down( size, '' ) === '95%' && up( radius, '' ) === '105%' && up( space, '' ) === '105%' );
check( 'where the default is a length, it is still the share that starts', up( { kind : 'length', default : '2.75rem' }, '' ) === '105%' );
check( 'where the default is zero a length begins - in the unit of the default, in pixels where it has none', up( tracking, '' ) === '0.05em' && down( tracking, '' ) === '-0.05em' && up( rule, '' ) === '1px' && down( rule, '' ) === '0px' && up( bare, '' ) === '1px' );
check( 'a share is no value of a default that is a bare number, 0 or 1.5: the browser does not take it, as the kernel does not; a default that is a length with a unit is one, 0px too', S.valid( bare, '120%' ) === false && S.valid( { kind : 'length', default : '1.5' }, '120%' ) === false && S.valid( rule, '120%' ) === true && S.valid( radius, '120%' ) === true && S.valid( tracking, '120%' ) === true );
check( 'sharable says the same: a default with a unit is, a bare number and none are not', S.sharable( tracking ) === true && S.sharable( rule ) === true && S.sharable( bare ) === false && S.sharable( { default : '' } ) === false && S.sharable( { default : '1.5' } ) === false );

// --- D. a number and a time ---------------------------------------------------------------------------------------------------

check( 'a number goes by its step: 600 is 700 and 500', up( weight, '600' ) === '700' && down( weight, '600' ) === '500' );
check( 'it stays inside its bounds: 900 up is 900, 100 down is 100', up( weight, '900' ) === '900' && down( weight, '100' ) === '100' );
check( 'a number with places keeps the grid: 1.2 is 1.25 and 1.15, 0.85 down is 0.8, 2.35 up is 2.4', up( leading, '1.2' ) === '1.25' && down( leading, '1.2' ) === '1.15' && down( leading, '0.85' ) === '0.8' && up( leading, '2.35' ) === '2.4' && up( leading, '2.4' ) === '2.4' );
check( 'a number that is off the grid is put on it: 1.22 up is 1.25', up( leading, '1.22' ) === '1.25' );
check( 'a press on a number off its grid goes to the next place in its direction, not two: 650 up is 700 and down is 600, 640 down is 600, 700 up is 800', up( weight, '650' ) === '700' && down( weight, '650' ) === '600' && down( weight, '640' ) === '600' && up( weight, '700' ) === '800' && up( leading, '1.18' ) === '1.2' && down( leading, '1.18' ) === '1.15' );
check( 'a highest value that is no place of the grid is not passed: from 50 to 340 by 100 the last place is 250, and 350 is no value', S.step( { kind : 'number', min : 50, max : 340, step : 100 }, '250', 1 ) === '250' && S.step( { kind : 'number', min : 50, max : 340, step : 100 }, '150', 1 ) === '250' && S.valid( { kind : 'number', min : 50, max : 340, step : 100 }, '350' ) === false );
check( 'a number with no value starts from its default where that is a number: 1.2 up is 1.25', up( leading, '' ) === '1.25' && down( leading, '' ) === '1.15' );
check( 'where the default reads another token the page measures it: a weight of 700 up is 800', up( weight, '', { measured : '700' } ) === '800' && down( weight, '', { measured : '700' } ) === '600' );
check( 'and where nothing is measured it starts from the lowest', up( weight, '' ) === '200' && up( weight, '', { measured : 'bold' } ) === '200' );
check( 'a time goes by a twentieth of a second, and by fifty milliseconds', up( motion, '0.3s' ) === '0.35s' && down( motion, '0.3s' ) === '0.25s' && up( motion, '150ms' ) === '200ms' && down( motion, '150ms' ) === '100ms' );
check( 'a time does not go below zero and starts from its default: 0s down is 0s, an empty field is .15s up', down( motion, '0s' ) === '0s' && down( motion, '30ms' ) === '0ms' && up( motion, '' ) === '0.2s' && down( motion, '' ) === '0.1s' );
check( 'a list has no steps, a text that is no value of the kind has none either', up( choice, 'none' ) === null && up( colour, 'ink' ) === null && up( font, 'title' ) === null && up( gradient, 'none' ) === null && up( size, 'big' ) === null && up( size, '3 rem' ) === null && up( weight, '650x' ) === null && up( motion, '3' ) === null && up( size, '0.5%' ) === null );

// --- E. the check of a typed value ---------------------------------------------------------------------------------------------

const takes = function( spec, values ) { return values.every( function( value ) { return S.valid( spec, value ) === true } ) };
const refuses = function( spec, values ) { return values.every( function( value ) { return S.valid( spec, value ) === false } ) };

check( 'a space or a text takes a share and a length of its own, and zero', takes( space, [ '120%', '1%', '1000%', '12.5%', '3rem', '12px', '2em', '70ch', '4vw', '10vh', '0', '0.0625rem', '.5rem' ] ) && takes( size, [ '120%', '3rem' ] ) );
check( 'it refuses what the kernel refuses: nothing, a share out of 1% to 1000%, a space in a value, upper case, a calculation, a number with no unit', refuses( space, [ '', '-5%', '0%', '1001%', '3 rem', '3REM', 'calc(1rem)', '3', '1.5', 'var(--x)', '12 px', '120 %', '12.345%', 'rem', '3rem;', '-1px', '-0.02em' ] ) );
check( 'a length takes the same, and a minus only where it is signed and not for zero', takes( radius, [ '999px', '50%' ] ) && refuses( radius, [ '-0.02em', '-1px', '-5%' ] ) && takes( tracking, [ '-0.02em', '-1px', '0.05em', '0em', '100%' ] ) && refuses( tracking, [ '-0em', '-0', '-0.0px', '-5%', '-', '--1px' ] ) );
check( 'a number takes a number of its grid inside its bounds: 600 and 1.25, not 650 or 1000 or 50 or 600px', takes( weight, [ '100', '600', '900' ] ) && refuses( weight, [ '650', '1000', '50', '600px', '', 'bold' ] ) && takes( leading, [ '0.8', '1.25', '2.4', '1.2' ] ) && refuses( leading, [ '0.75', '1.22', '2.45' ] ) );
check( 'a time takes a number with s or ms', takes( motion, [ '0.3s', '150ms', '0s', '.5s' ] ) && refuses( motion, [ '3', '1h', 's', '-1s', '0.3 s', '' ] ) );
check( 'a gradient takes the words of its list and nothing else, as the server does: none and the two gradients, no third, no percentage, no empty text', takes( gradient, [ 'none', 'gradient-1', 'gradient-2' ] ) && refuses( gradient, [ '', 'gradient-3', '120%', 'Gradient-1', 'var(--page-gradient-1)', 'initial' ] ) );
check( 'a list takes its words', takes( choice, [ 'none', 'uppercase' ] ) && refuses( choice, [ '', 'lowercase', 'None' ] ) && takes( colour, [ 'ink', 'accent' ] ) && refuses( colour, [ '#fff', 'var(--brand-ink)' ] ) && takes( font, [ 'title' ] ) && refuses( font, [ 'mono' ] ) );
check( 'what is parsed is what is checked: a value is read as a share, a length with its sign, a number or a time, and a text of none is null', JSON.stringify( S.parse( size, '120%' ) ) === JSON.stringify( { type : 'share', n : 120, unit : '%' } ) && S.parse( tracking, '-0.02em' ).minus === true && S.parse( tracking, '-0.02em' ).n === -0.02
	&& S.parse( weight, '600' ).type === 'number' && S.parse( motion, '150ms' ).unit === 'ms' && S.parse( size, '1001%' ) === null && S.parse( size, 'x' ) === null && S.parse( size, 5 ) === null && S.parse( choice, 'none' ) === null );

// --- F. the measured value -----------------------------------------------------------------------------------------------------

check( 'a length is shown in pixels with two places at most, the computed value as it is, a whole one with none', S.pixels( '36px' ) === '36px' && S.pixels( '17.555px' ) === '17.56px' && S.pixels( '47.52px' ) === '47.52px' && S.pixels( '0px' ) === '0px' && S.pixels( '-0.3px' ) === '-0.3px' && S.pixels( '1152px' ) === '1152px' );
check( 'what is no length in pixels is nothing: normal, an empty text, a length of another unit', S.pixels( 'normal' ) === '' && S.pixels( '' ) === '' && S.pixels( '2rem' ) === '' && S.pixels( undefined ) === '' );
check( 'the CSS sets the token where :root has a value and at no element of the component is it the one of :root', S.overridden( 'calc( 1rem * 1 )', [ '0px', '0px' ] ) === true && S.overridden( 'calc( 1rem * 1 )', [ '0px' ] ) === true );
check( 'it does not where one element has the value of :root: the draft reaches it', S.overridden( 'calc( 1rem * 1 )', [ '0px', 'calc( 1rem * 1 )' ] ) === false && S.overridden( 'calc( 1rem * 1 )', [ 'calc( 1rem * 1 )' ] ) === false );
check( 'and not where the frame shows no element of the component, or the token has no value on :root', S.overridden( 'calc( 1rem * 1 )', [] ) === false && S.overridden( '', [ '0px' ] ) === false );

// --- G. the default of a token -------------------------------------------------------------------------------------------------

const read = function( text ) { return JSON.stringify( S.defaultOf( text ) ) };

check( 'a var() that names one custom property is that token, with or without spaces inside it', read('var(--page-space-2)') === JSON.stringify( { type : 'token', token : '--page-space-2' } ) && read('var( --page-radius )') === JSON.stringify( { type : 'token', token : '--page-radius' } ) && read(' var(--brand-ink) ') === JSON.stringify( { type : 'token', token : '--brand-ink' } ) );
check( 'what the browser works out is calculated: calc(), clamp(), min(), max(), a var() with a fallback, a list', [ 'calc( 3rem + 2 * var(--page-space-3) )', 'clamp( 2rem, 1.3rem + 3.2vw, 3.5rem )', 'min( 20rem, 100% )', 'max( 1rem, 2vw )', 'var(--page-gutter, 1rem)', 'a, b, serif', 'calc( var(--button-size) * .875 )' ].every( function( text ) { return read( text ) === JSON.stringify( { type : 'calculated' } ) } ) );
check( 'a calc() around one var() and nothing else is that token too, with or without spaces: the corners of a form follow the corners of the page', read('calc( var(--page-radius) )') === JSON.stringify( { type : 'token', token : '--page-radius' } ) && read('calc(var(--page-radius))') === JSON.stringify( { type : 'token', token : '--page-radius' } ) && read(' calc( var( --page-radius ) ) ') === JSON.stringify( { type : 'token', token : '--page-radius' } ) );
check( 'a calc() with a factor or a sum behind the var() is worked out: calculated', [ 'calc( var(--page-radius) * .875 )', 'calc( var(--page-radius) + 1px )', 'calc( 2 * var(--page-radius) )', 'calc( var(--page-radius) )x' ].every( function( text ) { return read( text ) === JSON.stringify( { type : 'calculated' } ) } ) );
check( 'a plain value is itself: a length, a number, a time, a word, nothing', read('.375rem') === JSON.stringify( { type : 'plain', text : '.375rem' } ) && read('1.6') === JSON.stringify( { type : 'plain', text : '1.6' } ) && read('.15s') === JSON.stringify( { type : 'plain', text : '.15s' } ) && read('none') === JSON.stringify( { type : 'plain', text : 'none' } ) && read('') === JSON.stringify( { type : 'plain', text : '' } ) && read( undefined ) === JSON.stringify( { type : 'plain', text : '' } ) );

// --- H. the angle of a gradient ------------------------------------------------------------------------------------------------

check( 'a press on the angle goes by fifteen degrees: 135 is 150 and 120, an empty field starts from the default and goes to 150', up( angle, '135' ) === '150' && down( angle, '135' ) === '120' && up( angle, '' ) === '150' && down( angle, '' ) === '120' );
check( 'it stays inside the turn: 360 up is 360, 0 down is 0, 350 up is 360, 10 down is 0', up( angle, '360' ) === '360' && down( angle, '0' ) === '0' && up( angle, '350' ) === '360' && down( angle, '10' ) === '0' );
check( 'an angle that is off the grid of fifteen goes to the next place in the direction of the press: 140 up is 150 and down is 135', up( angle, '140' ) === '150' && down( angle, '140' ) === '135' );
check( 'the check of a typed angle stays on the grid of the token, one degree, as the server takes it: 140 and 359 are values, 361 and 12.5 are not', takes( angle, [ '0', '140', '150', '359', '360' ] ) && refuses( angle, [ '361', '-15', '12.5', '45deg', '' ] ) );
check( 'the start and the end of a gradient go by the step of the token: 0 up is 1, 100 up is 100', up( stretch, '0' ) === '1' && down( stretch, '1' ) === '0' && up( stretch, '100' ) === '100' && up( stretch, '' ) === '1' );
check( 'a number of another range goes by its own step: a weight by a hundred, a leading by its twentieth', up( weight, '600' ) === '700' && up( leading, '1.2' ) === '1.25' );

done();
