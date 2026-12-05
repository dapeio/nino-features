<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/theme-catalogue/nav]]'	=> 'Theme catalogue',

	// The list: what stands where there is nothing to show or the list could not be had
	'[[/_admin/theme-catalogue/empty]]'	=> 'There are no themes.',
	'[[/_admin/theme-catalogue/error/load]]'	=> 'The themes could not be loaded.',
	'[[/_admin/theme-catalogue/list]]'	=> 'Themes',

	// A card: where the theme comes from, what the badges say and the one button
	'[[/_admin/theme-catalogue/origin/shipped]]'	=> 'Shipped',
	'[[/_admin/theme-catalogue/origin/installed]]'	=> 'Catalogue',
	'[[/_admin/theme-catalogue/origin/own]]'	=> 'Own stock',
	'[[/_admin/theme-catalogue/working]]'	=> 'In use',
	'[[/_admin/theme-catalogue/version]]'	=> 'Version %s',
	'[[/_admin/theme-catalogue/license]]'	=> 'License %s',
	'[[/_admin/theme-catalogue/activate]]'	=> 'Activate',

	// The buttons of a card that holds a theme of the own themes, and what the errors of the three actions say where the server has no sentence of its own
	'[[/_admin/theme-catalogue/download]]'	=> 'Download',
	'[[/_admin/theme-catalogue/error/download]]'	=> 'The theme file could not be downloaded.',
	'[[/_admin/theme-catalogue/error/upload]]'	=> 'The theme file could not be kept.',
	'[[/_admin/theme-catalogue/error/delete]]'	=> 'The theme could not be deleted.',

	// A theme file is chosen above the list and shown before it is kept: the field, the dialog, what its key asks and what is said afterwards
	'[[/_admin/theme-catalogue/upload/label]]'	=> 'Theme file',
	'[[/_admin/theme-catalogue/upload/button]]'	=> 'Upload theme',
	'[[/_admin/theme-catalogue/upload/note]]'	=> 'A theme file (.tar.gz) of up to %s MB. It is shown first and kept only after you say so.',
	'[[/_admin/theme-catalogue/upload/title]]'	=> 'Keep theme',
	'[[/_admin/theme-catalogue/upload/counts]]'	=> 'Files: %s, parts: %s, looks: %s, blocks: %s',
	'[[/_admin/theme-catalogue/upload/groups]]'	=> 'Parts for groups this project does not have: %s',
	'[[/_admin/theme-catalogue/upload/none]]'	=> 'none',
	'[[/_admin/theme-catalogue/upload/keep]]'	=> 'Keep theme',
	'[[/_admin/theme-catalogue/upload/taken]]'	=> 'The own themes hold a theme with the key %s already: version %s of %s. This file is version %s of %s.',
	'[[/_admin/theme-catalogue/upload/both-help]]'	=> 'Keep both keeps this file under the key %s.',
	'[[/_admin/theme-catalogue/upload/replace-help]]'	=> 'Replace removes the folder there with everything in it, notes and other files too.',
	'[[/_admin/theme-catalogue/upload/replace]]'	=> 'Replace',
	'[[/_admin/theme-catalogue/upload/both]]'	=> 'Keep both',
	'[[/_admin/theme-catalogue/upload/other]]'	=> 'A delivered or an installed theme has the key %s. This theme is kept under the key %s; the other one stays as it is.',
	'[[/_admin/theme-catalogue/upload/kept]]'	=> 'The theme %s is kept.',
	'[[/_admin/theme-catalogue/upload/kept-as]]'	=> 'The theme %s is kept under the key %s.',
	'[[/_admin/theme-catalogue/upload/replaced]]'	=> 'The theme %s is replaced.',

	// A theme of the own themes is deleted
	'[[/_admin/theme-catalogue/delete/title]]'	=> 'Delete theme',
	'[[/_admin/theme-catalogue/delete/message]]'	=> 'The theme %s is deleted with all its files. The working theme and the website stay as they are. Download it first to keep a copy.',
	'[[/_admin/theme-catalogue/delete/done]]'	=> 'The theme %s is deleted.',

	// A website that is no theme website: the sentence over the list, the link in it, and what the refusal of an activation says
	'[[/_admin/theme-catalogue/no-theme]]'	=> 'This website is not a theme website yet. A theme can be activated once the website is converted.',
	'[[/_admin/theme-catalogue/no-theme/link]]'	=> 'To the conversion in the Theme panel',
	'[[/_admin/error/theme-catalogue_no_theme]]'	=> 'This website is not a theme website yet. Convert it in the Theme panel first. Nothing was changed.',
];
