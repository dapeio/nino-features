<?php
// The class is not declared here: features/CrmDates/ can only serve \Nino\Modules\CrmDates
return [
	'key'					=> 'crm-dates',
	'name'				=> [ 'en_US' => 'CRM dates', 'de_DE' => 'CRM-Termine' ],
	'description'	=> [
		'en_US' => 'A client\'s dates in the CRM: a list of upcoming and past dates, a form to create, edit and delete them, a tab on the client card and the next date on the overview. The dates are elements of the Events feature, filed under the client\'s group; in the CRM you see and edit only dates that belong to a client. With the portal turned on, clients see their dates on a portal page and the next one on their start page.',
		'de_DE' => 'Die Termine eines Kunden im CRM: eine Liste der anstehenden und vergangenen Termine, ein Formular zum Anlegen, Ändern und Löschen, ein Reiter in der Kundenkarte und der nächste Termin in der Übersicht. Die Termine sind Elemente des Features Termine und unter der Gruppe des Kunden abgelegt; im CRM siehst und änderst Du nur Termine, die einem Kunden gehören. Ist das Portal eingeschaltet, sieht ein Kunde seine Termine auf einer Seite des Portals und den nächsten auf seiner Startseite.',
	],
	'manual'			=> [
		'shortcodes' => [
			'crm-dates-portal' => [
				'en_US' => 'The page where clients see their upcoming dates, each with its place and a link to add it to a calendar, shown only while the portal is turned on.',
				'de_DE' => 'Die Seite, auf der ein Kunde seine anstehenden Termine sieht, jeweils mit Ort und einem Link für den Kalender, angezeigt nur, solange das Portal eingeschaltet ist.',
			],
		],
		'markup' => [
			'[[rows]], [[anchor]], [[iso]], [[day]], [[month]], [[title]], [[running]], [[when]], [[place]], [[ics]], [[feed]]' => [
				'en_US' => 'The placeholders in the project\'s templates crm-dates-portal/*.tpl that render the dates page, filled in one pass and escaped; the calendar links come from Events.',
				'de_DE' => 'Die Platzhalter in den Vorlagen crm-dates-portal/*.tpl des Projekts, aus denen die Terminseite besteht, in einem Durchgang und maskiert gefüllt; die Kalender-Links kommen vom Feature Termine.',
			],
		],
		'routes' => [
			'/portal/dates' => [
				'en_US' => 'The portal page where a client sees their dates, with the calendar subscription in the page head; it answers 404 while the portal is turned off.',
				'de_DE' => 'Die Seite des Portals, auf der ein Kunde seine Termine sieht, mit dem Kalender-Abo im Kopf der Seite; sie antwortet mit 404, solange das Portal ausgeschaltet ist.',
			],
		],
		'panel' => [
			'/crm#dates' => [
				'en_US' => 'The Dates page of the CRM with the list of all clients\' dates, the form for a new date and the date itself; the Dates tab is on every client card.',
				'de_DE' => 'Die Seite „Termine“ im CRM mit der Liste der Termine aller Kunden, dem Formular für einen neuen Termin und dem Termin selbst; der Reiter „Termine“ steht auf jeder Kundenkarte.',
			],
			'crm-dates/list, crm-dates/get, crm-dates/save, crm-dates/delete' => [
				'en_US' => 'The CRM endpoint actions that read, create, change and delete the clients\' dates and no other element of the Events type.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts, die die Termine der Kunden lesen, anlegen, ändern und löschen, und kein anderes Element des Typs Termine.',
			],
			'crm-dates/adopt' => [
				'en_US' => 'Assigns dates with a client\'s group that belong to no client to that client, or deletes them, per group: deleting asks you to type the group, assigning to confirm the client.',
				'de_DE' => 'Ordnet Termine mit der Gruppe eines Kunden, die keinem Kunden zugeordnet sind, ihm zu oder löscht sie, je Gruppe: Zum Löschen tippst Du die Gruppe ein, zum Zuordnen bestätigst Du den Kunden.',
			],
			'crm_dates (table)' => [
				'en_US' => 'Stores the element and the client of every date in the CRM database, so that a client number given to another client later inherits no date.',
				'de_DE' => 'Speichert zu jedem Termin Element und Kunde in der Datenbank des CRM, damit eine Kundennummer, die später an einen anderen Kunden geht, keinen Termin erbt.',
			],
		],
		'callbacks' => [
			'/crm/overview' => [
				'en_US' => 'Supplies a client\'s next upcoming date for the tile in the overview.',
				'de_DE' => 'Liefert den nächsten anstehenden Termin eines Kunden für die Kachel in der Übersicht.',
			],
			'/crm/client/holds' => [
				'en_US' => 'Prevents a client from being deleted while the dates of the Events type can\'t be read, so that none is left behind.',
				'de_DE' => 'Verhindert das Löschen eines Kunden, solange sich die Termine des Typs Termine nicht lesen lassen, damit keiner zurückbleibt.',
			],
			'/crm/portal/zone' => [
				'en_US' => 'Supplies the portal greeting with the website\'s time zone as the Events feature stores it; registered only while the portal is turned on.',
				'de_DE' => 'Liefert der Begrüßung im Portal die Zeitzone der Website, wie das Feature Termine sie speichert; nur eingetragen, solange das Portal eingeschaltet ist.',
			],
			'/events/organizer' => [
				'en_US' => 'Supplies the owner\'s name and contact for the calendar file when the setting is turned on (off by default).',
				'de_DE' => 'Liefert Namen und Kontakt des Inhabers für die Kalenderdatei, wenn die Einstellung eingeschaltet ist (standardmäßig aus).',
			],
		],
		'install' => [
			'install/manifest.php' => [
				'en_US' => 'The route and the page for the dates in the portal with their parts, and the package texts in both languages, add-only; they are used only while the portal is turned on.',
				'de_DE' => 'Die Route und die Seite der Termine im Portal mit ihren Teilen und die Texte des Pakets in beiden Sprachen, nur ergänzend; sie werden nur gebraucht, solange das Portal eingeschaltet ist.',
			],
		],
	],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'php'					=> [],
	'requires'		=> [ 'crm', 'events' ],
	// The dates are elements of the feature Events, which keeps them below /elements and its feed tokens in /data/events.php: nothing of this feature's own is kept
	'data'				=> [],  // the dates are elements of Events; the rows that name them are in the database of the CRM, which its backup carries
	'assets'			=> [],
	'settings'		=> [
		'feedContact' => [
			'type'		=> 'bool',
			'label'		=> [ 'en_US' => 'Contact in the calendar file', 'de_DE' => 'Kontakt in der Kalenderdatei' ],
			'hint'		=> [
				'en_US' => 'Lists you as the organizer in the calendar file of the public dates, with the name, email, phone and address from the seller settings. The file is public, so every visitor can read them. When off, the file contains only what Events provides.',
				'de_DE' => 'Trägt Dich als Veranstalter in die Kalenderdatei der öffentlichen Termine ein, mit Name, E-Mail, Telefon und Anschrift aus den Einstellungen des Rechnungsstellers. Die Datei ist öffentlich, jeder Besucher kann diese Angaben lesen. Ausgeschaltet enthält sie nur, was das Feature Termine selbst liefert.',
			],
			'default'	=> false,
		],
	],
];
