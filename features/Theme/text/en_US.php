<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/theme/nav]]'	=> 'Theme',

	// The sentence for a project whose folder of the working theme has no theme.json, and what it says of a failure the server gave no word for
	'[[/_admin/theme/empty]]'	=> 'This website is not a theme website yet.',
	'[[/_admin/theme/error/load]]'	=> 'The theme could not be loaded.',

	// The facts of the working theme
	'[[/_admin/theme/label/name]]'	=> 'Name',
	'[[/_admin/theme/label/version]]'	=> 'Version',
	'[[/_admin/theme/label/license]]'	=> 'License',
	'[[/_admin/theme/label/source]]'	=> 'Source',
	'[[/_admin/theme/label/built]]'	=> 'Last built',
	'[[/_admin/theme/source/none]]'	=> 'No source named',
	'[[/_admin/theme/source/of]]'	=> 'Taken from %s, version %s',

	// What the last build did not take
	'[[/_admin/theme/problem]]'	=> 'The file %s makes the folder of the theme no theme. The website shows the last good build.',
	'[[/_admin/theme/problem/folder]]'	=> 'The folder of the theme is no theme. The website shows the last good build.',
	'[[/_admin/theme/problem/unfinished]]'	=> 'A change of several files of the theme did not end. Nothing is built until it is ended. The stylesheet is the last good build; the blocks are those of the folder as it is.',
	'[[/_admin/theme/problem/code]]'	=> 'Reason: %s',
	'[[/_admin/theme/why/unreadable]]'	=> 'The folder of the theme cannot be read.',
	'[[/_admin/theme/why/empty]]'	=> 'The folder of the theme holds no file.',
	'[[/_admin/theme/why/swap]]'	=> 'The file of the output could not be swapped.',
	'[[/_admin/theme/why/busy]]'	=> 'Another change of the working theme is running.',
	'[[/_admin/theme/why/unfinished]]'	=> 'The folder can hold files of two themes. A whole activation of a theme ends the change.',
	'[[/_admin/theme/why/unlockable]]'	=> 'The working theme cannot be locked.',
	'[[/_admin/theme/brand]]'	=> 'Design does not take the brand of the theme: the value of %s is wrong. The theme suggests no brand.',
	'[[/_admin/theme/foreign]]'	=> 'The stylesheet of the theme was changed by hand and has been replaced by the last build. A rule of your own belongs in the theme.css of the theme.',
	'[[/_admin/theme/section/resting]]'	=> 'Parts that rest',
	'[[/_admin/theme/section/dropped]]'	=> 'Values that were left out',
	'[[/_admin/theme/section/absent]]'	=> 'Parts without a group in this project',
	'[[/_admin/theme/section/skipped]]'	=> 'Paths no part of a theme names',
	'[[/_admin/theme/resting/feature]]'	=> 'The part asks for %s, which this project does not have.',
	'[[/_admin/theme/resting/version]]'	=> 'The part asks for %s, and the version there is %s.',
	'[[/_admin/theme/dropped/token]]'	=> 'The group has no such token.',
	'[[/_admin/theme/dropped/value]]'	=> 'The token does not take this value.',
	'[[/_admin/theme/dropped/standard]]'	=> 'The component has no such look; its own standard look stays.',
	'[[/_admin/theme/more]]'	=> '%s more are not listed.',
	'[[/_admin/theme/nothing]]'	=> 'The last build left out nothing.',
];
