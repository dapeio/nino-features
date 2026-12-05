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
	'[[/_admin/theme-lab/area/css]]'	=> 'Theme-CSS',
	'[[/_admin/theme-lab/area/css/empty]]'	=> 'Hier wird das freie CSS des Themes geschrieben.',
	'[[/_admin/theme-lab/area/details]]'	=> 'Angaben',
	'[[/_admin/theme-lab/area/details/empty]]'	=> 'Hier stehen Name, Beschreibung, Version, Lizenz und Bild des Themes.',

	// The area Tokens: the sections, what stands at a field and what it says of a value
	'[[/_admin/theme-lab/group/page]]'	=> 'Seite',
	'[[/_admin/theme-lab/token/summary]]'	=> '%d gesetzt',
	'[[/_admin/theme-lab/token/default]]'	=> 'Standard',
	'[[/_admin/theme-lab/token/default/name]]'	=> 'Wert von %s wegnehmen: es gilt der Standard',
	'[[/_admin/theme-lab/token/less]]'	=> 'Weniger: %s',
	'[[/_admin/theme-lab/token/more]]'	=> 'Mehr: %s',
	'[[/_admin/theme-lab/token/measured]]'	=> 'Was die Vorschau misst, in Pixeln, bei der gezeigten Breite',
	'[[/_admin/theme-lab/token/css]]'	=> 'vom CSS gesetzt',
	'[[/_admin/theme-lab/token/css/hint]]'	=> 'Ein Stil oder das CSS des Themes setzt dieses Token dort, wo es gilt: ein Wert hier ändert dort nichts.',
	'[[/_admin/theme-lab/token/invalid]]'	=> '%s nimmt diesen Wert nicht an. %s',
	'[[/_admin/theme-lab/token/expects/length]]'	=> 'Ein Prozentwert des Standards, 1 % bis 1000 % wie 120%, oder eine Länge mit Einheit wie 3rem oder 12px, oder 0.',
	'[[/_admin/theme-lab/token/expects/signed]]'	=> 'Ein Prozentwert des Standards, 1 % bis 1000 % wie 120%, oder eine Länge mit Einheit wie 0.05em, die ein Minus haben darf wie -0.02em.',
	'[[/_admin/theme-lab/token/expects/number]]'	=> 'Eine Zahl in den Grenzen des Tokens, auf seinen Schritten.',
	'[[/_admin/theme-lab/token/expects/time]]'	=> 'Eine Zeit mit Einheit wie 0.2s oder 150ms.',
	'[[/_admin/theme-lab/token/blocked]]'	=> 'Ein Feld hat einen Wert, den sein Token nicht annimmt. Er ist nicht im Entwurf; zum Speichern berichtigen oder wegnehmen.',
	'[[/_admin/theme-lab/colour/ink]]'	=> 'Tinte',
	'[[/_admin/theme-lab/colour/ink-quiet]]'	=> 'Leise Tinte',
	'[[/_admin/theme-lab/colour/accent]]'	=> 'Akzent',
	'[[/_admin/theme-lab/colour/second]]'	=> 'Zweite Farbe',
	'[[/_admin/theme-lab/colour/line]]'	=> 'Linie',
	'[[/_admin/theme-lab/colour/ground]]'	=> 'Grund',
	'[[/_admin/theme-lab/font/title]]'	=> 'Schrift der Titel',
	'[[/_admin/theme-lab/font/text]]'	=> 'Schrift des Textes',
	'[[/_admin/theme-lab/font/button]]'	=> 'Schrift der Knöpfe',
	'[[/_admin/theme-lab/error/save]]'	=> 'Die Änderungen konnten nicht gespeichert werden.',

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

	// What the refusals of a save say
	'[[/_admin/error/theme-lab_path]]'	=> 'Das Theme-Lab speichert die Datei %s nicht.',
	'[[/_admin/error/theme-lab_part]]'	=> 'Der Teil %s unterscheidet sich vom Arbeits-Theme in mehr als seinen Tokens.',
	'[[/_admin/error/theme-lab_token]]'	=> '%s ist kein Token dieser Website.',
	'[[/_admin/error/theme-lab_value]]'	=> 'Das Token %s nimmt den Wert %s nicht an.',
];
