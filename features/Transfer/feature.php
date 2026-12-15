<?php
return [
	'key'					=> 'transfer',
	'name'				=> [ 'en_US' => 'Import & export', 'de_DE' => 'Import & Export' ],
	'description'	=> [
		'en_US' => 'Import & export lists the element types of the website and downloads the elements of one type as a CSV file for a spreadsheet. Nothing of the file stays on the server, and every download is written to the activity log.',
		'de_DE' => 'Import & Export listet die Elementtypen der Website und lädt die Elemente eines Typs als CSV-Datei für eine Tabellenkalkulation herunter. Von der Datei bleibt nichts auf dem Server, und jeder Download steht im Protokoll.',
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
