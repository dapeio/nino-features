<?php
return [
	'key'					=> 'transfer',
	'name'				=> [ 'en_US' => 'Import & export', 'de_DE' => 'Import & Export' ],
	'description'	=> [
		'en_US' => 'Import & export lists the element types of the website and downloads the elements of one type as a CSV file for a spreadsheet. A file read back is checked row by row first, and the import saves each element through the checks of the Elements panel. Nothing of the file stays on the server, an import never deletes anything, and every download and every import is written to the activity log.',
		'de_DE' => 'Import & Export listet die Elementtypen der Website und lädt die Elemente eines Typs als CSV-Datei für eine Tabellenkalkulation herunter. Eine Datei, die zurückgeladen wird, wird zuerst Zeile für Zeile geprüft, und der Import speichert jedes Element mit den Prüfungen des Panels „Elemente“. Von der Datei bleibt nichts auf dem Server, ein Import löscht nie etwas, und jeder Download und jeder Import steht im Protokoll.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [],
		'panel' => [
			'Import & export' => [
				'en_US' => 'Lists the element types with the number of their elements and downloads the elements of one type as a CSV file.',
				'de_DE' => 'Listet die Elementtypen mit der Zahl ihrer Elemente und lädt die Elemente eines Typs als CSV-Datei herunter.',
			],
			'Check an import' => [
				'en_US' => 'Compares the rows of a file with the stored elements and says for each row whether it is new, changes fields, changes nothing or is refused, without saving anything.',
				'de_DE' => 'Vergleicht die Zeilen einer Datei mit den gespeicherten Elementen und sagt je Zeile, ob sie neu ist, Felder ändert, nichts ändert oder abgelehnt wird, ohne etwas zu speichern.',
			],
			'Import rows' => [
				'en_US' => 'Saves the rows of a checked file one element and one language at a time, with the rights and checks of the Elements panel, and never deletes anything.',
				'de_DE' => 'Speichert die Zeilen einer geprüften Datei je Element und Sprache einzeln, mit den Rechten und Prüfungen des Panels „Elemente“, und löscht nie etwas.',
			],
		],
		'callbacks' => [],
		'install' => [],
	],
	'category'		=> 'system',				// one of \Nino\Features::CATEGORIES
	'version'			=> '1.0.0',
	'nino'				=> '^2.0',					// the kernel whose vocabulary it uses
	'requires'		=> [],
	'settings'		=> [],
	'data'				=> [],
];
