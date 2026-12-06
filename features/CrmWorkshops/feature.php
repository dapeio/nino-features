<?php
// The class is not declared here: features/CrmWorkshops/ can only serve \Nino\Modules\CrmWorkshops
return [
	'key'					=> 'crm-workshops',
	'name'				=> [ 'en_US' => 'CRM workshops', 'de_DE' => 'CRM-Workshops' ],
	'description'	=> [
		'en_US' => 'The workshops, courses and evenings of the owner in the surface of the CRM: a page of its own, /crm/workshops, with the list of the events, a card to make and change an event with its banner, the people at it with the waiting list, the messages to them and the check-in on the day that a phone opens from its home screen. A person at an event is a client of the CRM. A seat given, given back or moved to a person and a message to the people are mails of the owner through the outbox of the kernel; a message to 200 people needs a cron job that runs every minute, and the settings say when the cron job of the outbox last ran and give the entry for the crontab. The deletion of a client and the test phase take what the package holds of a client with them.',
		'de_DE' => 'Die Workshops, Kurse und Abende des Inhabers in der Oberfläche des CRM: eine eigene Seite, /crm/workshops, mit der Liste der Events, einer Karte zum Anlegen und Ändern eines Events mit seinem Banner, den Teilnehmern samt Warteliste, den Nachrichten an sie und dem Check-in am Tag, den ein Telefon vom Startbildschirm öffnet. Ein Teilnehmer ist ein Kunde des CRM. Ein vergebener, zurückgegebener oder zugeteilter Platz und eine Nachricht an die Teilnehmer sind Mails des Inhabers über den Postausgang des Kernels; eine Nachricht an 200 Teilnehmer braucht einen Cron-Job, der jede Minute läuft, und die Einstellungen sagen, wann der Cron-Job des Postausgangs zuletzt lief, und geben den Eintrag für die Crontab.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [
			'/crm/workshops' => [
				'en_US' => 'The page of the owner: the events, the people at them, the messages and the check-in, an app of the surface of the CRM with the same login and the devices that stay signed in.',
				'de_DE' => 'Die Seite des Inhabers: die Events, die Teilnehmer, die Nachrichten und der Check-in, eine App der Oberfläche des CRM mit demselben Login und den Geräten, die angemeldet bleiben.',
			],
			'/crm/workshops/manifest.webmanifest, /crm/workshops/icon.*' => [
				'en_US' => 'The manifest and the icon of the app for the home screen of a phone; public, and nothing of an event or a person is in them.',
				'de_DE' => 'Das Manifest und das Symbol der App für den Startbildschirm eines Telefons; öffentlich, und nichts von einem Event oder einer Person steht darin.',
			],
		],
		'panel' => [
			'crm-workshops/*' => [
				'en_US' => 'The actions of the endpoint of the CRM that read, make and change the events, the people at them, the messages and the check-in, and say whether the cron job of the outbox runs.',
				'de_DE' => 'Die Aktionen des Endpunkts des CRM, die die Events, die Teilnehmer, die Nachrichten und den Check-in lesen, anlegen und ändern und sagen, ob der Cron-Job des Postausgangs läuft.',
			],
			'workshop_events, workshop_registrations, workshop_tokens, workshop_messages, workshop_recipients (tables)' => [
				'en_US' => 'The events, the people at them, their links and the messages, in the database of the CRM; a mail already in the outbox when a client is deleted is still delivered or expires there.',
				'de_DE' => 'Die Events, die Teilnehmer, ihre Links und die Nachrichten, in der Datenbank des CRM; eine Mail, die beim Löschen eines Kunden schon im Postausgang liegt, wird noch zugestellt oder verfällt dort.',
			],
		],
		'callbacks' => [
			'/nino/admin/restore' => [
				'en_US' => 'After the database of a backup is written back, takes away the banners of events that database does not know.',
				'de_DE' => 'Nimmt, nachdem die Datenbank einer Sicherung zurückgeschrieben ist, die Banner von Events weg, die diese Datenbank nicht kennt.',
			],
		],
		'install' => [
			'templates/mail/crm-workshops-*.tpl' => [
				'en_US' => 'The markup of the mails the owner sets off and of the part that lists the facts of the event, add-only: the project may change them.',
				'de_DE' => 'Das Markup der Mails, die der Inhaber auslöst, und des Teils mit den Eckdaten des Events, nur ergänzend: Das Projekt darf sie ändern.',
			],
			'/feature/crm-workshops/mail/*' => [
				'en_US' => 'The words of those mails in the Text panel, where the project keeps them.',
				'de_DE' => 'Die Worte dieser Mails im Panel Texte, wo das Projekt sie pflegt.',
			],
			'images/workshops/<uid>/' => [
				'en_US' => 'The pictures of the events in three sizes below a folder for each event, carried by the backup of the images.',
				'de_DE' => 'Die Bilder der Events in drei Größen unter einem Ordner je Event, getragen von der Sicherung der Bilder.',
			],
		],
	],
	'category'		=> 'business',
	'version'		=> '2.0.0',
	'nino'				=> '^2.0',
	'php'					=> [ 'ext' => [ 'pdo_sqlite', 'sqlite3' ] ],
	'requires'		=> [ 'crm' ],
	// The tables are in the database of the CRM, which carries its own backup; the pictures lie below images/, which the backup of the images carries
	'data'				=> [],
	'answers'		=> [ '/nino/admin/restore' ],
	'assets'			=> [],
	'settings'		=> [],
];
