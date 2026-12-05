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
	'[[/_admin/theme-lab/area/tokens/empty]]'	=> 'The values of the tokens of the page and of the components are set here.',
	'[[/_admin/theme-lab/area/css]]'	=> 'Theme CSS',
	'[[/_admin/theme-lab/area/css/empty]]'	=> 'The free CSS of the theme is written here.',
	'[[/_admin/theme-lab/area/details]]'	=> 'Details',
	'[[/_admin/theme-lab/area/details/empty]]'	=> 'The name, description, version, licence and picture of the theme are kept here.',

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
];
