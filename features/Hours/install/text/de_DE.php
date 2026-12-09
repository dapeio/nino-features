<?php
declare(strict_types=1);

// Die Wörter der Öffnungszeiten - bei jeder Aktivierung in text/de_DE.php des
// Projekts gemischt (nur hinzufügen: ein Schlüssel, den das Projekt hat, bleibt,
// ein fehlender kommt dazu); danach pflegt die Redaktion sie im Panel Texte.
return [

	'[[/feature/hours/day-short/mon]]'	=> 'Mo',
	'[[/feature/hours/day-short/tue]]'	=> 'Di',
	'[[/feature/hours/day-short/wed]]'	=> 'Mi',
	'[[/feature/hours/day-short/thu]]'	=> 'Do',
	'[[/feature/hours/day-short/fri]]'	=> 'Fr',
	'[[/feature/hours/day-short/sat]]'	=> 'Sa',
	'[[/feature/hours/day-short/sun]]'	=> 'So',

	'[[/feature/hours/day-long/mon]]'		=> 'Montag',
	'[[/feature/hours/day-long/tue]]'		=> 'Dienstag',
	'[[/feature/hours/day-long/wed]]'		=> 'Mittwoch',
	'[[/feature/hours/day-long/thu]]'		=> 'Donnerstag',
	'[[/feature/hours/day-long/fri]]'		=> 'Freitag',
	'[[/feature/hours/day-long/sat]]'		=> 'Samstag',
	'[[/feature/hours/day-long/sun]]'		=> 'Sonntag',

	'[[/feature/hours/word/closed]]'		=> 'Geschlossen',
	'[[/feature/hours/word/deviation]]'		=> 'Abweichung',
	'[[/feature/hours/word/today]]'			=> 'Heute',

	'[[/feature/hours/time/clock]]'			=> '24',
	'[[/feature/hours/time/range]]'			=> '%1$s–%2$s Uhr',
	'[[/feature/hours/time/am]]'				=> 'vormittags',
	'[[/feature/hours/time/midnight]]'		=> 'Mitternacht',
	'[[/feature/hours/time/pm]]'				=> 'nachmittags',
	'[[/feature/hours/date/range]]'			=> '%1$s bis %2$s',
	'[[/feature/hours/week/first]]'			=> 'mon',

	'[[/feature/hours/field/location]]'	=> 'Standort',
	'[[/feature/hours/field/from]]'			=> 'Von',
	'[[/feature/hours/field/until]]'		=> 'Bis',
	'[[/feature/hours/field/times]]'		=> 'Zeiten',

	'[[/feature/hours/error/unreadable]]'	=> '„%2$s“, %1$s: „%3$s“ ist ungültig. Erwartet werden Zeiten wie 9-12, 14-18.',
	'[[/feature/hours/error/many]]'		=> '„%2$s“, %1$s: „%3$s“ enthält mehr als 8 Zeiten.',
	'[[/feature/hours/error/minutes]]'		=> '„%2$s“, %1$s: „%3$s“ enthält Minuten über 59.',
	'[[/feature/hours/error/hours]]'			=> '„%2$s“, %1$s: „%3$s“ enthält eine Stunde außerhalb von 0 bis 24. 24 ist nur als Ende erlaubt.',
	'[[/feature/hours/error/equal]]'			=> '„%2$s“, %1$s: In „%3$s“ sind Beginn und Ende gleich.',
	'[[/feature/hours/error/overlap]]'		=> '„%2$s“, %1$s: „%3$s“ enthält Zeiten, die sich überschneiden.',
	'[[/feature/hours/error/date]]'				=> '„%2$s“, %1$s: „%3$s“ ist kein gültiges Datum. Erwartet wird z. B. 2026-12-24.',
	'[[/feature/hours/error/order]]'			=> '„%2$s“, %1$s: Der letzte Tag liegt vor dem ersten.',
	'[[/feature/hours/error/unknown]]'		=> '„%2$s“, %1$s: Einen Standort „%3$s“ gibt es nicht.',

	// Die Beschriftungen des Elements-Panels für die Felder der beiden Typen: Wörter
	// der Verwaltung, die die Einheit auf die Blacklist setzt
	'[[/_admin/elements/field/locations/name]]'		=> 'Name',
	'[[/_admin/elements/field/locations/address]]'	=> 'Adresse (optional)',
	'[[/_admin/elements/field/locations/mon]]'		=> 'Montag (z. B. 9-12, 14-18; leer = geschlossen)',
	'[[/_admin/elements/field/locations/tue]]'		=> 'Dienstag (z. B. 9-12, 14-18; leer = geschlossen)',
	'[[/_admin/elements/field/locations/wed]]'		=> 'Mittwoch (z. B. 9-12, 14-18; leer = geschlossen)',
	'[[/_admin/elements/field/locations/thu]]'		=> 'Donnerstag (z. B. 9-12, 14-18; leer = geschlossen)',
	'[[/_admin/elements/field/locations/fri]]'		=> 'Freitag (z. B. 9-12, 14-18; leer = geschlossen)',
	'[[/_admin/elements/field/locations/sat]]'		=> 'Samstag (z. B. 9-12, 14-18; leer = geschlossen)',
	'[[/_admin/elements/field/locations/sun]]'		=> 'Sonntag (z. B. 9-12, 14-18; leer = geschlossen)',
	'[[/_admin/elements/field/locations/note]]'		=> 'Hinweis (optional, z. B. „nach Vereinbarung“)',
	'[[/_admin/elements/field/closures/location]]'	=> 'Standort (leer = alle Standorte)',
	'[[/_admin/elements/field/closures/from]]'		=> 'Erster Tag',
	'[[/_admin/elements/field/closures/until]]'		=> 'Letzter Tag (leer = nur der erste Tag)',
	'[[/_admin/elements/field/closures/times]]'		=> 'Zeiten an diesen Tagen (z. B. 10-14; leer = geschlossen)',
	'[[/_admin/elements/field/closures/reason]]'	=> 'Grund (optional)',
];
