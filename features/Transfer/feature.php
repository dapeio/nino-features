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
			'Import a file' => [
				'en_US' => 'Reads a CSV file in the browser, shows every change before anything is saved and, after a question, imports the new and changed rows; nothing is deleted.',
				'de_DE' => 'Liest eine CSV-Datei im Browser, zeigt jede Änderung vor dem Speichern und importiert nach einer Rückfrage die neuen und geänderten Zeilen; gelöscht wird nichts.',
			],
			'Save the file as CSV UTF-8' => [
				'en_US' => 'A file that Excel saves as plain CSV is in Windows-1252 and is refused, because its umlauts would be read wrong; save it as "CSV UTF-8".',
				'de_DE' => 'Eine Datei, die Excel als einfaches CSV speichert, ist in Windows-1252 und wird abgelehnt, weil ihre Umlaute falsch gelesen würden; speichere sie als „CSV UTF-8“.',
			],
			'What a spreadsheet changes' => [
				'en_US' => 'A spreadsheet may turn a postcode with a leading zero, a long number, a date or a decimal comma into something else before the import sees it, and the preview shows every such change.',
				'de_DE' => 'Eine Tabellenkalkulation kann eine Postleitzahl mit führender Null, eine lange Zahl, ein Datum oder ein Dezimalkomma verändern, bevor der Import sie sieht, und die Vorschau zeigt jede solche Änderung.',
			],
			'Rows without a name' => [
				'en_US' => 'A new row without a name in a type with numbers gets the next number, so the same file imported a second time creates that element once more.',
				'de_DE' => 'Eine neue Zeile ohne Namen in einem Typ mit Nummern bekommt die nächste Nummer, sodass dieselbe Datei bei einem zweiten Import dieses Element noch einmal anlegt.',
			],
			'Numbers and dates' => [
				'en_US' => 'A number may have a decimal point or a decimal comma but no thousands separator, and a date may be written 2026-12-24 or 24.12.2026.',
				'de_DE' => 'Eine Zahl darf einen Dezimalpunkt oder ein Dezimalkomma haben, aber keinen Tausenderpunkt, und ein Datum darf als 2026-12-24 oder 24.12.2026 stehen.',
			],
			'Rows with a gap' => [
				'en_US' => 'A row with more or fewer cells than the head is refused with its line number and never fitted to the columns, because shifted cells would land in the wrong fields.',
				'de_DE' => 'Eine Zeile mit mehr oder weniger Zellen als der Kopf wird mit ihrer Zeilennummer abgelehnt und nie an die Spalten angepasst, weil verschobene Zellen in falschen Feldern landen würden.',
			],
			'Rules of other features' => [
				'en_US' => 'A type with rules of its own, such as opening hours, refuses a row only at the import and may store a value in its own form, which the same file then shows as changed each time.',
				'de_DE' => 'Ein Typ mit eigenen Regeln, etwa Öffnungszeiten, lehnt eine Zeile erst beim Import ab und speichert einen Wert manchmal in eigener Form, den dieselbe Datei dann jedes Mal als geändert zeigt.',
			],
			'Rejected rows' => [
				'en_US' => 'The report lists the rows that were not saved with the reason and offers the rejected ones as a CSV file with the head of the file, to correct and import once more.',
				'de_DE' => 'Der Bericht listet die Zeilen, die nicht gespeichert wurden, mit dem Grund und bietet die abgelehnten als CSV-Datei mit dem Kopf der Datei an, zum Berichtigen und erneuten Importieren.',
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
