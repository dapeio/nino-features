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

	// A website that is no theme website: the sentence over the list, the link in it, and what the refusal of an activation says
	'[[/_admin/theme-catalogue/no-theme]]'	=> 'This website is not a theme website yet. A theme can be activated once the website is converted.',
	'[[/_admin/theme-catalogue/no-theme/link]]'	=> 'To the conversion in the Theme panel',
	'[[/_admin/error/theme-catalogue_no_theme]]'	=> 'This website is not a theme website yet. Convert it in the Theme panel first. Nothing was changed.',
];
