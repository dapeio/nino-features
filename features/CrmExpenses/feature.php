<?php
// The class is not declared here: features/CrmExpenses/ can only serve \Nino\Modules\CrmExpenses
return [
	'key'					=> 'crm-expenses',
	'name'				=> [ 'en_US' => 'CRM expenses', 'de_DE' => 'CRM-Ausgaben' ],
	'description'	=> [
		'en_US' => 'Records the expenses of a business, and the income that has no invoice in the CRM, for each tax year: the day it was paid, the amount, a category in the order of the annex of the income statement, who was paid or who paid and what it was for. Every entry has a number of its own and can be copied for the next month. Once a year has been handed over, its entries are cancelled and not deleted. Only an account with the right of this package sees the page, the entries or a figure of them.',
		'de_DE' => 'Erfasst die Ausgaben eines Betriebs und die Einnahmen, für die es keine Rechnung im CRM gibt, je Steuerjahr: den Tag der Zahlung, den Betrag, eine Kategorie in der Folge der Anlage EÜR, wer bezahlt wurde oder bezahlt hat und wofür. Jeder Eintrag hat eine eigene Nummer und lässt sich für den nächsten Monat duplizieren. Ist ein Jahr übergeben, werden seine Einträge storniert und nicht gelöscht. Nur ein Konto mit dem Recht dieses Pakets sieht die Seite, die Einträge und ihre Zahlen.',
	],
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [],
		'panel' => [
			'/_admin/crm-expenses' => [
				'en_US' => 'The CRM expenses panel, which offers the permission that lets an account with the right of the CRM work on expenses and income, and says where that is done: in the CRM, on the page Expenses.',
				'de_DE' => 'Das Panel „CRM-Ausgaben“, das die Berechtigung anbietet, mit der ein Konto mit dem Recht des CRM Ausgaben und Einnahmen bearbeiten darf, und sagt, wo das geschieht: im CRM auf der Seite „Ausgaben“.',
			],
			'entries, entry_files, handovers (tables)' => [
				'en_US' => 'Store the entries, the files that belong to an entry and the handovers of a year in the CRM database, so that the CRM backup carries them; an entry names no client and no project.',
				'de_DE' => 'Speichern die Einträge, die Dateien eines Eintrags und die Übergaben eines Jahres in der Datenbank des CRM, damit das Backup des CRM sie enthält; ein Eintrag gehört keinem Kunden und keinem Projekt.',
			],
		],
		'callbacks' => [],
		'install' => [],
	],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'php'					=> [],
	'requires'		=> [ 'crm' ],
	'data'				=> [],  // the entries are rows in the database of the CRM, which its backup carries
	'assets'			=> [],
	'settings'		=> [],
];
