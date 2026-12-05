<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/theme-catalogue/nav]]'	=> 'Theme-Katalog',

	// The list: what stands where there is nothing to show or the list could not be had
	'[[/_admin/theme-catalogue/empty]]'	=> 'Es gibt keine Themes.',
	'[[/_admin/theme-catalogue/error/load]]'	=> 'Die Themes konnten nicht geladen werden.',
	'[[/_admin/theme-catalogue/list]]'	=> 'Themes',

	// A card: where the theme comes from, what the badges say and the one button
	'[[/_admin/theme-catalogue/origin/shipped]]'	=> 'Ausgeliefert',
	'[[/_admin/theme-catalogue/origin/installed]]'	=> 'Katalog',
	'[[/_admin/theme-catalogue/origin/own]]'	=> 'Eigener Bestand',
	'[[/_admin/theme-catalogue/working]]'	=> 'Aktiv',
	'[[/_admin/theme-catalogue/version]]'	=> 'Version %s',
	'[[/_admin/theme-catalogue/license]]'	=> 'Lizenz %s',
	'[[/_admin/theme-catalogue/activate]]'	=> 'Aktivieren',

	// A website that is no theme website: the sentence over the list, the link in it, and what the refusal of an activation says
	'[[/_admin/theme-catalogue/no-theme]]'	=> 'Diese Website ist noch keine Theme-Website. Ein Theme lässt sich aktivieren, sobald die Website umgestiegen ist.',
	'[[/_admin/theme-catalogue/no-theme/link]]'	=> 'Zum Umstieg im Panel Theme',
	'[[/_admin/error/theme-catalogue_no_theme]]'	=> 'Diese Website ist noch keine Theme-Website. Steige zuerst im Panel Theme um. Nichts wurde geändert.',
];
