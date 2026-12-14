<?php
// The class is not declared here: features/CrmSites/ can only serve \Nino\Modules\CrmSites
return [
	'key'					=> 'crm-sites',
	'name'				=> [ 'en_US' => 'CRM websites', 'de_DE' => 'CRM-Webseiten' ],
	'description'	=> [
		'en_US' => 'A directory of the websites of each client in the CRM: the host, whether the website is planned, live or ended, the day it goes live, the package it runs on, the day its domain is paid until and a note. Each website has a key that is shown once, when it is made. A domain that runs out within 30 days is a need on the overview, and a live website keeps its client from being deleted.',
		'de_DE' => 'Ein Verzeichnis der Webseiten jedes Kunden im CRM: der Host, ob die Webseite geplant, live oder beendet ist, der Tag des Go-live, das Paket, auf dem sie läuft, der Tag, bis zu dem die Domain bezahlt ist, und eine Notiz. Jede Webseite hat einen Schlüssel, der nur einmal angezeigt wird, wenn er erzeugt wird. Eine Domain, die in 30 Tagen abläuft, steht als Hinweis in der Übersicht, und eine Webseite, die live ist, verhindert das Löschen ihres Kunden.',
	],
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [],
		'panel' => [
			'/crm#websites' => [
				'en_US' => 'The Websites page of the CRM: all websites, the form for a new one and one website with its key, shown once; the Websites tab is on every client card.',
				'de_DE' => 'Die Seite „Webseiten“ im CRM: alle Webseiten, das Formular für eine neue und eine Webseite mit ihrem Schlüssel, der einmal angezeigt wird; der Reiter „Webseiten“ steht auf jeder Kundenkarte.',
			],
			'crm-sites/list, crm-sites/client' => [
				'en_US' => 'The CRM endpoint actions that read the websites of all clients and of one client; the permission of the CRM is enough.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts, die die Webseiten aller Kunden und eines Kunden lesen; die Berechtigung des CRM genügt.',
			],
			'crm-sites/save, crm-sites/delete, crm-sites/key' => [
				'en_US' => 'The CRM endpoint actions that create, change and delete a website and make its key, which also need the permission of the CRM websites panel.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts, die eine Webseite anlegen, ändern und löschen und ihren Schlüssel erzeugen; sie brauchen zusätzlich die Berechtigung des Panels „CRM-Webseiten“.',
			],
			'/_admin/crm-sites' => [
				'en_US' => 'The CRM websites panel, which offers the permission that lets an account with the right of the CRM change the websites and says where they are worked on: in the CRM.',
				'de_DE' => 'Das Panel „CRM-Webseiten“, das die Berechtigung anbietet, mit der ein Konto mit dem Recht des CRM die Webseiten ändern darf, und sagt, wo sie bearbeitet werden: im CRM.',
			],
			'sites (table)' => [
				'en_US' => 'Stores each website with its client in the CRM database, so that the CRM backup carries the directory and the keys.',
				'de_DE' => 'Speichert jede Webseite mit ihrem Kunden in der Datenbank des CRM, damit das Backup des CRM das Verzeichnis und die Schlüssel enthält.',
			],
		],
		'callbacks' => [
			'/crm/client/view, /crm/clients/view' => [
				'en_US' => 'Supplies how many websites a client has and how many are live, and on the client card the websites without their keys and notes.',
				'de_DE' => 'Liefert, wie viele Webseiten ein Kunde hat und wie viele davon live sind, und auf der Kundenkarte die Webseiten ohne Schlüssel und Notizen.',
			],
			'/crm/client/holds' => [
				'en_US' => 'Prevents a client from being deleted while one of its websites is live; the other websites go with the client.',
				'de_DE' => 'Verhindert das Löschen eines Kunden, solange eine seiner Webseiten live ist; die übrigen Webseiten werden mit dem Kunden gelöscht.',
			],
			'/crm/overview' => [
				'en_US' => 'Supplies the domains that are paid until a day in the next 30 days or that have run out, as a need in the overview.',
				'de_DE' => 'Liefert die Domains, die bis zu einem Tag in den nächsten 30 Tagen bezahlt sind oder abgelaufen sind, als Hinweis in der Übersicht.',
			],
		],
		'install' => [],
	],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'php'					=> [],
	'requires'		=> [ 'crm' ],
	'data'				=> [],  // the websites are rows in the database of the CRM, which its backup carries
	'assets'			=> [],
	'settings'		=> [],
];
