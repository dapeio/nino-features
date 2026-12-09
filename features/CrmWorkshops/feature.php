<?php
// The class is not declared here: features/CrmWorkshops/ can only serve \Nino\Modules\CrmWorkshops
return [
	'key'					=> 'crm-workshops',
	'name'				=> [ 'en_US' => 'CRM workshops', 'de_DE' => 'CRM-Workshops' ],
	'description'	=> [
		'en_US' => 'Workshops, courses and evening events in the CRM: a separate page, /crm/workshops, with the list of events, a card to create and edit an event with its banner, the participants with the waiting list, messages to them, and a check-in for the day of the event that a phone opens from its home screen. Every participant is a client in the CRM, and with the portal turned on, every event has a public page where visitors sign up in two steps and can cancel their seat. Emails about a confirmed, released or reassigned seat and messages to participants are sent as owner emails through the kernel\'s outbox; a message to 200 people needs a cron job that runs every minute, and the settings show when the outbox cron job last ran and provide the crontab entry. Deleting a client and the test phase also remove the package\'s data about that client.',
		'de_DE' => 'Workshops, Kurse und Abendveranstaltungen im CRM: eine eigene Seite, /crm/workshops, mit der Liste der Events, einer Karte zum Anlegen und Bearbeiten eines Events samt Banner, den Teilnehmern mit Warteliste, Mitteilungen an sie und einem Check-in für den Veranstaltungstag, den ein Telefon vom Startbildschirm öffnet. Jeder Teilnehmer ist ein Kunde im CRM, und ist das Portal eingeschaltet, hat jedes Event eine öffentliche Seite, auf der sich Besucher in zwei Schritten anmelden und ihren Platz absagen können. Mails zu einem vergebenen, freigegebenen oder zugeteilten Platz und Mitteilungen an die Teilnehmer gehen als Mails des Inhabers über den Postausgang des Kernels; eine Mitteilung an 200 Teilnehmer braucht einen Cronjob, der jede Minute läuft, und die Einstellungen zeigen, wann der Cronjob zuletzt lief, und liefern den Eintrag für die Crontab. Beim Löschen eines Kunden und in der Testphase werden auch seine Daten in diesem Paket gelöscht.',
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
			'/<path>/<uid>' => [
				'en_US' => 'The public page of an event, in the template page-workshops-card with the head and the foot of the portal and on its host where it has one, open to everybody and never for a search engine.',
				'de_DE' => 'Die öffentliche Seite eines Events, in der Vorlage page-workshops-card mit Kopf und Fuß des Portals und auf dessen Host, wo es einen hat, für jeden offen und nie für eine Suchmaschine.',
			],
			'POST /<path>/<uid>/signup' => [
				'en_US' => 'The first step: every address gets the same 303 to ?state=sent before any work is done, and the counting, the row and the mail follow it and stay out for an address over a limit.',
				'de_DE' => 'Der erste Schritt: Jede Adresse bekommt dieselbe 303 auf ?state=sent, bevor Arbeit getan wird, und das Zählen, die Zeile und die Mail folgen ihr und bleiben bei einer Adresse über einer Grenze aus.',
			],
			'GET /<path>/<uid>/r/<token>' => [
				'en_US' => 'The second step and the state of a finished sign-up: the page shows and changes nothing, a client is shown as a first name and an initial, and a bad or expired token is a 404 with no data.',
				'de_DE' => 'Der zweite Schritt und der Stand einer Anmeldung: Die Seite zeigt und ändert nichts, ein Kunde erscheint als Vorname mit Initiale, und ein falsches oder abgelaufenes Token ist eine 404 ohne Daten.',
			],
			'POST /<path>/<uid>/r/<token>' => [
				'en_US' => 'do=complete finishes the sign-up in one transaction and keeps the proof of the privacy policy with the client, do=cancel gives the seat back and moves the first of the waiting up, each with a 303.',
				'de_DE' => 'do=complete schließt die Anmeldung in einer Transaktion ab und legt den Datenschutz-Nachweis beim Kunden ab, do=cancel gibt den Platz zurück und lässt den Ersten der Warteliste nachrücken, je mit 303.',
			],
		],
		'panel' => [
			'crm-workshops/*' => [
				'en_US' => 'The CRM actions that change events, people, messages and the check-in, close an event with invoice drafts (crm-documents), make its project, match releases, set its client, and report the cron.',
				'de_DE' => 'Die CRM-Aktionen, die Events, Teilnehmer, Nachrichten und Check-in ändern, ein Event mit Rechnungsentwürfen (crm-documents) abschließen, sein Projekt anlegen, Freigaben abgleichen und den Cron melden.',
			],
			'workshop_events, workshop_registrations, workshop_tokens, workshop_messages, workshop_recipients, workshop_host (tables)' => [
				'en_US' => 'Events (with their project), people (with their invoice), links, messages and the client of the projects, in the CRM database; a mail in the outbox is still delivered or expires when a client goes.',
				'de_DE' => 'Events (mit Projekt), Teilnehmer (mit Rechnung), Links, Nachrichten und der Kunde der Projekte in der CRM-Datenbank; eine Mail im Postausgang wird beim Löschen eines Kunden zugestellt oder verfällt.',
			],
		],
		'callbacks' => [
			'/nino/admin/restore' => [
				'en_US' => 'After the database is restored from a backup, deletes the banners of events that database doesn\'t know.',
				'de_DE' => 'Löscht, nachdem die Datenbank aus einem Backup zurückgespielt wurde, die Banner von Events, die diese Datenbank nicht kennt.',
			],
			'/members/open' => [
				'en_US' => 'Opens /portal/<path>/* in the access control of the Members feature so that the public page needs no sign-in, but only while the portal is turned on.',
				'de_DE' => 'Öffnet /portal/<path>/* in der Zugangskontrolle des Features Mitglieder, damit die öffentliche Seite keine Anmeldung braucht – nur solange das Portal eingeschaltet ist.',
			],
			'/nino/http/output' => [
				'en_US' => 'Marks every answer under /<path> noindex, sends the page of an event as never cached and with no Referer, and leads the redirect of the language picker back to the address that was asked for.',
				'de_DE' => 'Markiert jede Antwort unter /<path> mit noindex, sendet die Seite eines Events nie gespeichert und ohne Referer und führt die Weiterleitung der Sprachwahl zur erfragten Adresse zurück.',
			],
		],
		'install' => [
			'templates/mail/crm-workshops-*.tpl' => [
				'en_US' => 'The markup of the mails the owner sets off and of the part that lists the facts of the event, add-only: the project may change them.',
				'de_DE' => 'Das Markup der Mails, die der Inhaber auslöst, und des Teils mit den Eckdaten des Events, nur ergänzend: Das Projekt darf sie ändern.',
			],
			'/feature/crm-workshops/mail/*' => [
				'en_US' => 'The texts of these emails in the Texts panel, where the project maintains them.',
				'de_DE' => 'Die Texte dieser Mails im Panel „Texte“, wo das Projekt sie pflegt.',
			],
			'templates/page-workshops-card.tpl, templates/crm-workshops/block-*.tpl' => [
				'en_US' => 'The page every public event page is rendered in and the markup of its blocks, add-only so the project can change them; a page without its template answers 503.',
				'de_DE' => 'Die Seite, in der jede öffentliche Event-Seite angezeigt wird, und das Markup ihrer Blöcke, nur ergänzend, damit das Projekt sie ändern kann; eine Seite ohne ihre Vorlage antwortet mit 503.',
			],
			'elements/privacy' => [
				'en_US' => 'The section of the privacy policy of the Legal module about the sign-up, the check-in and the messages, added and never replacing one an editor changed.',
				'de_DE' => 'Der Abschnitt der Datenschutzerklärung des Moduls Rechtliches über Anmeldung, Check-in und Nachrichten, ergänzend und nie einen ersetzend, den ein Redakteur geändert hat.',
			],
			'images/workshops/<uid>/' => [
				'en_US' => 'The event images in three sizes, in one folder per event, included in the image backup.',
				'de_DE' => 'Die Bilder der Events in drei Größen, in einem Ordner je Event, enthalten im Backup der Bilder.',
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
	'settings'		=> [
		'path' => [
			'type'			=> 'string',
			'label'			=> [ 'en_US' => 'Address of the event pages', 'de_DE' => 'Adresse der Event-Seiten' ],
			'hint'			=> [
				'en_US' => 'The part of the address under which public event pages are found: example.com/events/<event>. Lowercase letters, digits and hyphens. Links that were already sent stop working when you change it, so set it before the first email goes out.',
				'de_DE' => 'Der Teil der Adresse, unter dem die öffentlichen Event-Seiten erreichbar sind: example.com/events/<Event>. Erlaubt sind Kleinbuchstaben, Ziffern und Bindestriche. Bereits verschickte Links funktionieren nach einer Änderung nicht mehr, leg das Wort also fest, bevor die erste Mail verschickt wird.',
			],
			'default'		=> 'events',
			'maxlength'	=> 40,
			'pattern'		=> '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',
		],
	],
];
