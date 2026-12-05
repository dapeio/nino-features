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

	// The states: what the website was before a hard change
	'[[/_admin/theme/states/title]]'	=> 'States',
	'[[/_admin/theme/states/hint]]'	=> 'Before every hard change Theme saves a state: the working theme and the colours, fonts and sizes of the project. The %s youngest stay.',
	'[[/_admin/theme/states/empty]]'	=> 'No states yet.',
	'[[/_admin/theme/error/states]]'	=> 'The states could not be loaded.',
	'[[/_admin/theme/occasion/activate]]'	=> 'Before activating %s',
	'[[/_admin/theme/occasion/restore]]'	=> 'Before restoring the state of %s',
	'[[/_admin/theme/state/design-only]]'	=> 'Colours, fonts and sizes only, no theme',
	'[[/_admin/theme/state/unfinished]]'	=> 'Unfinished',
	'[[/_admin/theme/state/keep]]'	=> 'Keep in own themes',
	'[[/_admin/theme/kept]]'	=> 'The theme %s is in the own themes.',
	'[[/_admin/theme/error/keep]]'	=> 'The theme of the state could not be kept in the own themes.',

	// Restoring a state: the question, and what the answer tells
	'[[/_admin/theme/restore/title]]'	=> 'Restore state',
	'[[/_admin/theme/restore/message]]'	=> 'The working theme is replaced by the theme of the state of %s. A state of the website is saved first, so that this can be taken back as well.',
	'[[/_admin/theme/restore/design]]'	=> 'Colours, fonts and sizes of that time too',
	'[[/_admin/theme/restore/design-help]]'	=> 'Without the tick the colours, fonts and sizes of the project stay as they are.',
	'[[/_admin/theme/restored]]'	=> 'The state is restored.',
	'[[/_admin/theme/restored/maintenance]]'	=> 'The maintenance mode could not be switched on. The state is restored all the same.',
	'[[/_admin/theme/restored/design]]'	=> 'The colours, fonts and sizes of that time could not be put back. The theme is restored.',
	'[[/_admin/theme/restored/unfinished]]'	=> 'The state was saved from a change that did not end. The theme is back as the state held it, and nothing is built until a whole theme is activated or a whole state is restored.',
	'[[/_admin/theme/error/restore]]'	=> 'The state could not be restored.',
	'[[/_admin/theme/delete/title]]'	=> 'Delete state',
	'[[/_admin/theme/delete/message]]'	=> 'The state of %s is deleted. The working theme and the website stay as they are.',
	'[[/_admin/theme/deleted]]'	=> 'The state is deleted.',
	'[[/_admin/theme/error/delete]]'	=> 'The state could not be deleted.',

	// The maintenance mode, which a hard change can switch on and which stays on until somebody ends it
	'[[/_admin/theme/maintenance/label]]'	=> 'Maintenance mode for the website meanwhile',
	'[[/_admin/theme/maintenance/help]]'	=> 'Visitors see the maintenance page until you switch the maintenance mode off, here or in the Maintenance panel. A signed-in account sees the website as usual.',
	'[[/_admin/theme/maintenance/on]]'	=> 'The website shows its visitors the maintenance page.',
	'[[/_admin/theme/maintenance/off]]'	=> 'Switch maintenance mode off',
	'[[/_admin/theme/maintenance/ended]]'	=> 'The maintenance mode is off.',
	'[[/_admin/theme/error/maintenance]]'	=> 'The maintenance mode could not be switched.',

	// What a change that was refused says (the codes of /_admin/error/theme_<code> are the ones the panel's actions send)
	'[[/_admin/error/theme_busy]]'	=> 'Another change of the working theme is running. Please retry in a moment.',
	'[[/_admin/error/theme_unlockable]]'	=> 'The working theme cannot be locked.',
	'[[/_admin/error/theme_changed]]'	=> 'The working theme was changed after you opened the panel. The panel is reloaded.',
	'[[/_admin/error/theme_state]]'	=> 'A state could not be saved (%s). Nothing was changed.',
	'[[/_admin/error/theme_nostate]]'	=> 'There is no state %s.',
	'[[/_admin/error/theme_notheme]]'	=> 'The state %s holds no theme, only colours, fonts and sizes.',
	'[[/_admin/error/theme_exists]]'	=> 'The own themes hold a theme with the key %s.',
	'[[/_admin/error/theme_write]]'	=> 'The working theme could not be written (file: %s).',
	'[[/_admin/error/theme_remove]]'	=> 'The working theme could not be changed: the file %s cannot be removed.',
	'[[/_admin/error/theme_swap]]'	=> 'The output of the theme could not be swapped.',
	'[[/_admin/error/theme_keepwrite]]'	=> 'The own themes could not be written (file: %s).',
	'[[/_admin/error/theme_mark]]'	=> 'The mark of a change that did not end is no file (%s). It has to be taken away by hand.',
	'[[/_admin/error/theme_unfinished]]'	=> 'A change of several files did not end. Only a whole activation or putting back a state goes on.',
	'[[/_admin/error/theme_fault]]'	=> 'The files are no theme as the form wants it (file: %s, code: %s).',
	'[[/_admin/theme/keep/title]]'	=> 'Keep in own themes',
	'[[/_admin/theme/keep/taken]]'	=> 'The own themes hold a theme with the key %s already: version %s, from %s. The state holds version %s, from %s. What is to be done with it?',
	'[[/_admin/theme/keep/replace]]'	=> 'Replace',
	'[[/_admin/theme/keep/both]]'	=> 'Keep both',
	'[[/_admin/theme/keep/both-help]]'	=> 'Both stay in the own themes, the one of the state under the key %s.',
	'[[/_admin/theme/keep/replace-help]]'	=> 'Replace removes the folder there with everything in it, notes and other files too.',
	'[[/_admin/theme/kept/replaced]]'	=> 'The theme %s in the own themes is replaced.',
	'[[/_admin/theme/kept/as]]'	=> 'The key %s is taken: the theme is kept under %s.',
	'[[/_admin/theme/version/none]]'	=> 'no version',
	'[[/_admin/error/theme_maintenance]]'	=> 'The maintenance mode could not be switched.',
];
