<?php
// The class is not declared here: features/CrmExpenses/ can only serve \Nino\Modules\CrmExpenses
return [
	'key'					=> 'crm-expenses',
	'name'				=> [ 'en_US' => 'CRM expenses', 'de_DE' => 'CRM-Ausgaben' ],
	'description'	=> [
		'en_US' => 'Records the expenses of a business, and the income that has no invoice in the CRM, for each tax year: the day it was paid, the amount, a category in the order of the annex of the income statement, who was paid or who paid and what it was for. Every entry has a number of its own, up to five attachments (a PDF, a photo or an XML invoice) and can be copied for the next month. Once a year has been handed over, its entries are cancelled and not deleted. Only an account with the right of this package sees the page, the entries or a figure of them.',
		'de_DE' => 'Erfasst die Ausgaben eines Betriebs und die Einnahmen, für die es keine Rechnung im CRM gibt, je Steuerjahr: den Tag der Zahlung, den Betrag, eine Kategorie in der Folge der Anlage EÜR, wer bezahlt wurde oder bezahlt hat und wofür. Jeder Eintrag hat eine eigene Nummer, bis zu fünf Anhänge (ein PDF, ein Foto oder eine XML-Rechnung) und lässt sich für den nächsten Monat duplizieren. Ist ein Jahr übergeben, werden seine Einträge storniert und nicht gelöscht. Nur ein Konto mit dem Recht dieses Pakets sieht die Seite, die Einträge und ihre Zahlen.',
	],
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [
			'/crm/receipt/*' => [
				'en_US' => 'Hands out the file of an entry to an account with the permission of the CRM and the one of this package, and answers no one else.',
				'de_DE' => 'Liefert die Datei eines Eintrags an ein Konto mit der Berechtigung des CRM und der dieses Pakets aus und antwortet niemandem sonst.',
			],
			'/crm/euer/*' => [
				'en_US' => 'Hands out the journal, the overview and the ZIP package of a tax year (/crm/euer/<year>.csv, .pdf and .zip; ?files=0 leaves out the attachments) to an account with both permissions.',
				'de_DE' => 'Liefert Journal, Übersicht und ZIP-Paket eines Steuerjahrs (/crm/euer/<Jahr>.csv, .pdf und .zip; mit ?files=0 ohne Anhänge) an ein Konto mit beiden Berechtigungen.',
			],
		],
		'panel' => [
			'/crm#expenses' => [
				'en_US' => 'The Expenses page of the CRM: the entries of a tax year with sums, the card of its income statement with the handover and the downloads, and the entry form.',
				'de_DE' => 'Die Seite „Ausgaben“ im CRM: die Einträge eines Steuerjahrs mit Summen, die EÜR-Karte mit Übergabe und Downloads und das Formular eines Eintrags.',
			],
			'/_admin/crm-expenses' => [
				'en_US' => 'The CRM expenses panel, which offers the permission that lets an account with the right of the CRM work on expenses and income, and says where that is done: in the CRM, on the page Expenses.',
				'de_DE' => 'Das Panel „CRM-Ausgaben“, das die Berechtigung anbietet, mit der ein Konto mit dem Recht des CRM Ausgaben und Einnahmen bearbeiten darf, und sagt, wo das geschieht: im CRM auf der Seite „Ausgaben“.',
			],
			'crm-expenses/list, crm-expenses/get, crm-expenses/suggest, crm-expenses/year' => [
				'en_US' => 'The CRM actions that read the entries of a year, one entry, matching names and the figures of a tax year; they need the permission of the CRM and the one of this panel.',
				'de_DE' => 'Die CRM-Aktionen, die die Einträge eines Jahres, einen Eintrag, passende Namen und die Zahlen eines Steuerjahrs lesen; sie brauchen die Berechtigung des CRM und die dieses Panels.',
			],
			'crm-expenses/save, crm-expenses/delete, crm-expenses/restore, crm-expenses/duplicate' => [
				'en_US' => 'The CRM endpoint actions that make, change, delete, cancel, restore and copy an entry; they need the permission of the CRM and the one of this panel.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts, die einen Eintrag anlegen, ändern, löschen, stornieren, zurückholen und duplizieren; sie brauchen die Berechtigung des CRM und die dieses Panels.',
			],
			'crm-expenses/handover' => [
				'en_US' => 'The CRM action that records the handover of a tax year to the adviser; it cannot be taken back and needs the permission of the CRM and the one of this panel.',
				'de_DE' => 'Die CRM-Aktion, die die Übergabe eines Steuerjahrs an die Steuerberatung festhält; sie lässt sich nicht zurücknehmen und braucht die Berechtigung des CRM und die dieses Panels.',
			],
			'crm-expenses/file-add, crm-expenses/file-remove' => [
				'en_US' => 'The CRM endpoint actions that add a file to an entry, up to five, and take one from it; they need the permission of the CRM and the one of this panel.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts, die einem Eintrag eine Datei hinzufügen, bis zu fünf, und eine wieder entfernen; sie brauchen die Berechtigung des CRM und die dieses Panels.',
			],
			'entries, entry_files, handovers (tables)' => [
				'en_US' => 'Store the entries, the files that belong to an entry and the handovers of a year in the CRM database, so that the CRM backup carries them; an entry names no client and no project.',
				'de_DE' => 'Speichern die Einträge, die Dateien eines Eintrags und die Übergaben eines Jahres in der Datenbank des CRM, damit das Backup des CRM sie enthält; ein Eintrag gehört keinem Kunden und keinem Projekt.',
			],
		],
		'callbacks' => [
			'/nino/admin/restore' => [
				'en_US' => 'Puts the files of the entries back with the database of a restore, and leaves them as they are where the database of the CRM stays as it is.',
				'de_DE' => 'Spielt die Dateien der Einträge zusammen mit der Datenbank eines Restores zurück und lässt sie, wie sie sind, wo die Datenbank des CRM bleibt, wie sie ist.',
			],
			'/crm/division/holds' => [
				'en_US' => 'Prevents a division from being deleted while an entry, a cancelled one included, names it.',
				'de_DE' => 'Verhindert das Löschen einer Sparte, solange ein Eintrag, auch ein stornierter, sie verwendet.',
			],
		],
		'install' => [
			'/data/crm/receipts' => [
				'en_US' => 'The files of the entries in one folder per year, written once and never replaced; the daily backup includes them, the test phase deletes them and removing the package leaves them.',
				'de_DE' => 'Die Dateien der Einträge in einem Ordner je Jahr, einmal geschrieben und nie ersetzt; das tägliche Backup enthält sie, die Testphase löscht sie, und beim Entfernen des Pakets bleiben sie liegen.',
			],
			'/data/crm-zip' => [
				'en_US' => 'The ZIP package of a tax year (euer-*.zip) lies here while one request hands it out; the folder is not in the backup.',
				'de_DE' => 'Das ZIP-Paket eines Steuerjahrs (euer-*.zip) liegt hier, solange eine Anfrage es ausliefert; der Ordner gehört nicht zum Backup.',
			],
		],
	],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'php'					=> [],
	'requires'		=> [ 'crm' ],
	// The files of the entries: the database that names them is in the backup of the core, and the files are what its rows point at
	'data'				=> [ '/data/crm/receipts' ],
	'answers'			=> [ '/nino/admin/restore' ],
	'assets'			=> [],
	'settings'		=> [],
];
