<?php
// The class is not declared here: features/CrmSites/ can only serve \Nino\Modules\CrmSites
return [
	'key'					=> 'crm-sites',
	'name'				=> [ 'en_US' => 'CRM websites', 'de_DE' => 'CRM-Webseiten' ],
	'description'	=> [
		'en_US' => 'A directory of the websites of each client in the CRM: the host, whether the website is planned, live or ended, the day it goes live, the package it runs on, the day its domain is paid until and a note. Each website has a key that is shown once, when it is made. With the key the CRM fetches the status of the website and its versions of Nino and PHP and shows them in the list and on the client card, but only while someone has the CRM open; the owner can fetch it at once. A domain that runs out within 30 days is a need on the overview, and a live website keeps its client from being deleted.',
		'de_DE' => 'Ein Verzeichnis der Webseiten jedes Kunden im CRM: der Host, ob die Webseite geplant, live oder beendet ist, der Tag des Go-live, das Paket, auf dem sie läuft, der Tag, bis zu dem die Domain bezahlt ist, und eine Notiz. Jede Webseite hat einen Schlüssel, der nur einmal angezeigt wird, wenn er erzeugt wird. Mit dem Schlüssel holt das CRM den Status der Webseite und ihre Versionen von Nino und PHP ab und zeigt sie in der Liste und auf der Kundenkarte, aber nur, solange jemand das CRM geöffnet hat; der Inhaber kann ihn sofort abrufen. Eine Domain, die in 30 Tagen abläuft, steht als Hinweis in der Übersicht, und eine Webseite, die live ist, verhindert das Löschen ihres Kunden.',
	],
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [],
		'panel' => [
			'/crm#websites' => [
				'en_US' => 'The Websites page of the CRM: all websites with their status and versions, the form for a new one and one website with its status and its key, shown once; the Websites tab is on every client card.',
				'de_DE' => 'Die Seite „Webseiten“ im CRM: alle Webseiten mit Status und Versionen, das Formular für eine neue und eine Webseite mit Status und Schlüssel; der Reiter „Webseiten“ steht auf jeder Kundenkarte.',
			],
			'crm-sites/list, crm-sites/client' => [
				'en_US' => 'The CRM endpoint actions that read the websites of all clients and of one client; the permission of the CRM is enough.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts, die die Webseiten aller Kunden und eines Kunden lesen; die Berechtigung des CRM genügt.',
			],
			'crm-sites/save, crm-sites/delete, crm-sites/key' => [
				'en_US' => 'The CRM endpoint actions that create, change and delete a website and make its key, which also need the permission of the CRM websites panel.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts, die eine Webseite anlegen, ändern und löschen und ihren Schlüssel erzeugen; sie brauchen zusätzlich die Berechtigung des Panels „CRM-Webseiten“.',
			],
			'crm-sites/fetch' => [
				'en_US' => 'Asks one website for its status at once, with the permission of the CRM websites panel; by itself the CRM asks one website after a request, so nobody asks while nobody opens the CRM.',
				'de_DE' => 'Fragt eine Webseite sofort nach ihrem Status; von selbst fragt das CRM nach einer Anfrage eine Webseite ab, öffnet also niemand das CRM, ruft niemand ab.',
			],
			'/_admin/crm-sites' => [
				'en_US' => 'The CRM websites panel, which offers the permission that lets an account with the right of the CRM change the websites and says where they are worked on: in the CRM.',
				'de_DE' => 'Das Panel „CRM-Webseiten“, das die Berechtigung anbietet, mit der ein Konto mit dem Recht des CRM die Webseiten ändern darf, und sagt, wo sie bearbeitet werden: im CRM.',
			],
			'/data/crm-sites-status.php, /data/crm-sites-run.php' => [
				'en_US' => 'Keep what each website reported, signed and without a key, and the time of the last run, in two files of their own that are not in the backup; after a restore the next run asks the websites anew.',
				'de_DE' => 'Halten, was jede Webseite gemeldet hat (ohne Schlüssel), und die Zeit des letzten Laufs in zwei eigenen Dateien außerhalb des Backups; nach einer Wiederherstellung wird neu abgerufen.',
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
			'/sysadmin/findings' => [
				'en_US' => 'Brings a website that stays down, and one that reports a warning or an error, to the report of the Sysadmin feature of this site, which says it in its mail of problems.',
				'de_DE' => 'Meldet eine Webseite, die nicht erreichbar bleibt, und eine, die selbst eine Warnung oder einen Fehler meldet, im Bericht des Features Sysadmin dieser Website, das sie in seiner Problem-Mail nennt.',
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
