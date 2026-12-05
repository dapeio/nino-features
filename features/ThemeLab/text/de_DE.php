<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/theme-lab/nav]]'	=> 'Theme-Lab',

	// The screen: what stands where it could not be had, and the name of the strip of its areas
	'[[/_admin/theme-lab/error/load]]'	=> 'Das Theme-Lab konnte nicht geladen werden.',
	'[[/_admin/theme-lab/areas]]'	=> 'Bereiche',

	// The areas, and what an area says that has nothing in it yet
	'[[/_admin/theme-lab/area/tokens]]'	=> 'Tokens',
	'[[/_admin/theme-lab/area/tokens/empty]]'	=> 'Hier werden die Werte der Tokens der Seite und der Komponenten eingestellt.',
	'[[/_admin/theme-lab/area/css]]'	=> 'Theme-CSS',
	'[[/_admin/theme-lab/area/css/empty]]'	=> 'Hier wird das freie CSS des Themes geschrieben.',
	'[[/_admin/theme-lab/area/details]]'	=> 'Angaben',
	'[[/_admin/theme-lab/area/details/empty]]'	=> 'Hier stehen Name, Beschreibung, Version, Lizenz und Bild des Themes.',

	// The preview: its name, what it shows besides the pages of the project, and the draft that went with it
	'[[/_admin/theme-lab/preview/title]]'	=> 'Vorschau der Website',
	'[[/_admin/theme-lab/preview/demo]]'	=> 'Schaustück: %s',
	'[[/_admin/theme-lab/changed]]'	=> 'Das Arbeits-Theme wurde inzwischen geändert.',
	'[[/_admin/theme-lab/changed/reload]]'	=> 'Der Entwurf wurde am Theme davor gemacht. Überschreiben legt ihn über das Theme, wie es ist; Neu laden liest das Theme und gibt den Entwurf auf.',
	'[[/_admin/theme-lab/adopted]]'	=> 'Der Entwurf liegt jetzt über dem Arbeits-Theme, wie es ist.',
	'[[/_admin/theme-lab/error/preview]]'	=> 'Die Vorschau konnte nicht gezeichnet werden.',

	// A website that is no theme website
	'[[/_admin/theme-lab/no-theme]]'	=> 'Diese Website ist noch keine Theme-Website. Das Theme-Lab arbeitet am Arbeits-Theme; der Umstieg im Panel Theme macht eines.',
	'[[/_admin/theme-lab/no-theme/link]]'	=> 'Zum Umstieg',

	// What the refusals of the preview say that the panel of the features has no words for
	'[[/_admin/error/theme-lab_no_theme]]'	=> 'Diese Website ist keine Theme-Website: Das Theme-Lab hat kein Arbeits-Theme zu zeichnen.',
	'[[/_admin/error/theme-lab_changed]]'	=> 'Das Arbeits-Theme wurde inzwischen geändert.',
	'[[/_admin/error/theme-lab_files]]'	=> 'Die Dateien des Entwurfs sind keine Textdateien.',
	'[[/_admin/error/theme-lab_refused]]'	=> 'Die Dateien des Entwurfs ergeben kein Theme: %s',
	'[[/_admin/error/theme-lab_large]]'	=> 'Der Entwurf ist größer, als die Vorschau hält (%s MB).',
];
