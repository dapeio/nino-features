<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/theme-lab/nav]]'	=> 'Theme lab',

	// The screen: what stands where it could not be had, and the name of the strip of its areas
	'[[/_admin/theme-lab/error/load]]'	=> 'The theme lab could not be loaded.',
	'[[/_admin/theme-lab/areas]]'	=> 'Areas',

	// The areas, and what an area says that has nothing in it yet
	'[[/_admin/theme-lab/area/tokens]]'	=> 'Tokens',
	'[[/_admin/theme-lab/area/css]]'	=> 'Theme CSS',
	'[[/_admin/theme-lab/area/css/empty]]'	=> 'The free CSS of the theme is written here.',
	'[[/_admin/theme-lab/area/details]]'	=> 'Details',
	'[[/_admin/theme-lab/area/details/empty]]'	=> 'The name, description, version, licence and picture of the theme are kept here.',

	// The area Tokens: the sections, what stands at a field and what it says of a value
	'[[/_admin/theme-lab/group/page]]'	=> 'Page',
	'[[/_admin/theme-lab/token/summary]]'	=> '%d set',
	'[[/_admin/theme-lab/token/default]]'	=> 'Default',
	'[[/_admin/theme-lab/token/default/name]]'	=> 'Take the value of %s away: the default applies',
	'[[/_admin/theme-lab/token/less]]'	=> 'Less: %s',
	'[[/_admin/theme-lab/token/more]]'	=> 'More: %s',
	'[[/_admin/theme-lab/token/measured]]'	=> 'What the preview measures, in pixels, at the width shown',
	'[[/_admin/theme-lab/token/css]]'	=> 'set by the CSS',
	'[[/_admin/theme-lab/token/css/hint]]'	=> 'A style or the CSS of the theme sets this token where it is used: a value here changes nothing there.',
	'[[/_admin/theme-lab/token/invalid]]'	=> '%s does not take this value. %s',
	'[[/_admin/theme-lab/token/expects/length]]'	=> 'A percentage of the default, 1% to 1000% as in 120%, or a length with its unit as in 3rem or 12px, or 0.',
	'[[/_admin/theme-lab/token/expects/signed]]'	=> 'A percentage of the default, 1% to 1000% as in 120%, or a length with its unit as in 0.05em, which may have a minus as in -0.02em.',
	'[[/_admin/theme-lab/token/expects/number]]'	=> 'A number within the limits of the token, on its steps.',
	'[[/_admin/theme-lab/token/expects/time]]'	=> 'A time with its unit as in 0.2s or 150ms.',
	'[[/_admin/theme-lab/token/blocked]]'	=> 'A field holds a value its token does not take. It is not in the draft; mend it or take it away to save.',
	'[[/_admin/theme-lab/colour/ink]]'	=> 'Ink',
	'[[/_admin/theme-lab/colour/ink-quiet]]'	=> 'Quiet ink',
	'[[/_admin/theme-lab/colour/accent]]'	=> 'Accent',
	'[[/_admin/theme-lab/colour/second]]'	=> 'Second colour',
	'[[/_admin/theme-lab/colour/line]]'	=> 'Line',
	'[[/_admin/theme-lab/colour/ground]]'	=> 'Ground',
	'[[/_admin/theme-lab/font/title]]'	=> 'Font of titles',
	'[[/_admin/theme-lab/font/text]]'	=> 'Font of text',
	'[[/_admin/theme-lab/font/button]]'	=> 'Font of buttons',
	'[[/_admin/theme-lab/error/save]]'	=> 'The changes could not be saved.',

	// The preview: its name, what it shows besides the pages of the project, and the draft that went with it
	'[[/_admin/theme-lab/preview/title]]'	=> 'Preview of the website',
	'[[/_admin/theme-lab/preview/demo]]'	=> 'Demo: %s',
	'[[/_admin/theme-lab/changed]]'	=> 'The working theme was changed meanwhile.',
	'[[/_admin/theme-lab/changed/reload]]'	=> 'Your draft was made on the theme before. Overwrite lays it over the theme as it is; Reload reads the theme and gives the draft up.',
	'[[/_admin/theme-lab/adopted]]'	=> 'The draft is laid over the working theme as it is.',
	'[[/_admin/theme-lab/error/preview]]'	=> 'The preview could not be drawn.',

	// A website that is no theme website
	'[[/_admin/theme-lab/no-theme]]'	=> 'This website is not a theme website yet. The theme lab works on the working theme; the conversion in the Theme panel makes one.',
	'[[/_admin/theme-lab/no-theme/link]]'	=> 'To the conversion',

	// What the refusals of the preview say that the panel of the features has no words for
	'[[/_admin/error/theme-lab_no_theme]]'	=> 'This website is no theme website: the theme lab has no working theme to draw.',
	'[[/_admin/error/theme-lab_changed]]'	=> 'The working theme was changed meanwhile.',
	'[[/_admin/error/theme-lab_files]]'	=> 'The files of the draft are no text files.',
	'[[/_admin/error/theme-lab_refused]]'	=> 'The files of the draft make no theme: %s',
	'[[/_admin/error/theme-lab_large]]'	=> 'The draft is larger than the preview keeps (%s MB).',

	// What the refusals of a save say
	'[[/_admin/error/theme-lab_path]]'	=> 'The theme lab does not save the file %s.',
	'[[/_admin/error/theme-lab_part]]'	=> 'The part %s differs from the working theme in more than its tokens.',
	'[[/_admin/error/theme-lab_token]]'	=> '%s is no token of this website.',
	'[[/_admin/error/theme-lab_value]]'	=> 'The token %s does not take the value %s.',
];
