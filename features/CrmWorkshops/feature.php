<?php
// The class is not declared here: features/CrmWorkshops/ can only serve \Nino\Modules\CrmWorkshops
return [
	'key'					=> 'crm-workshops',
	'name'				=> [ 'en_US' => 'CRM workshops', 'de_DE' => 'CRM-Workshops' ],
	'description'	=> [
		'en_US' => 'The workshops, courses and evenings of the owner in the surface of the CRM: a page of its own, /crm/workshops, with the list of the events, a card to make and change an event with its banner, the people at it with the waiting list, the messages to them and the check-in on the day that a phone opens from its home screen. A person at an event is a client of the CRM, and where the portal is on every event has a public page where a visitor signs up in two steps and can cancel a seat. A seat given, given back or moved to a person and a message to the people are mails of the owner through the outbox of the kernel; a message to 200 people needs a cron job that runs every minute, and the settings say when the cron job of the outbox last ran and give the entry for the crontab. The deletion of a client and the test phase take what the package holds of a client with them.',
		'de_DE' => 'Die Workshops, Kurse und Abende des Inhabers in der Oberfläche des CRM: eine eigene Seite, /crm/workshops, mit der Liste der Events, einer Karte zum Anlegen und Ändern eines Events mit seinem Banner, den Teilnehmern samt Warteliste, den Nachrichten an sie und dem Check-in am Tag, den ein Telefon vom Startbildschirm öffnet. Ein Teilnehmer ist ein Kunde des CRM, und wo das Portal an ist, hat jedes Event eine öffentliche Seite, auf der sich ein Besucher in zwei Schritten anmeldet und einen Platz absagen kann. Ein vergebener, zurückgegebener oder zugeteilter Platz und eine Nachricht an die Teilnehmer sind Mails des Inhabers über den Postausgang des Kernels; eine Nachricht an 200 Teilnehmer braucht einen Cron-Job, der jede Minute läuft, und die Einstellungen sagen, wann der Cron-Job des Postausgangs zuletzt lief, und geben den Eintrag für die Crontab.',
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
				'en_US' => 'After the database of a backup is written back, takes away the banners of events that database does not know.',
				'de_DE' => 'Nimmt, nachdem die Datenbank einer Sicherung zurückgeschrieben ist, die Banner von Events weg, die diese Datenbank nicht kennt.',
			],
			'/members/open' => [
				'en_US' => 'Opens /portal/<path>/* in the gate of Members, so that the public page needs no sign-in, only where the portal is on.',
				'de_DE' => 'Öffnet /portal/<path>/* im Tor von Mitglieder, damit die öffentliche Seite keine Anmeldung braucht, nur wo das Portal an ist.',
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
				'en_US' => 'The words of those mails in the Text panel, where the project keeps them.',
				'de_DE' => 'Die Worte dieser Mails im Panel Texte, wo das Projekt sie pflegt.',
			],
			'templates/page-workshops-card.tpl, templates/crm-workshops/block-*.tpl' => [
				'en_US' => 'The page every public page of an event is drawn in and the markup of its blocks, add-only so that the project may change them, and a page without its template answers 503.',
				'de_DE' => 'Die Seite, in der jede öffentliche Seite eines Events gezeichnet wird, und das Markup ihrer Blöcke, nur ergänzend, damit das Projekt sie ändern darf, und eine Seite ohne ihre Vorlage antwortet 503.',
			],
			'elements/privacy' => [
				'en_US' => 'The section of the privacy policy of the Legal module about the sign-up, the check-in and the messages, added and never replacing one an editor changed.',
				'de_DE' => 'Der Abschnitt der Datenschutzerklärung des Moduls Rechtliches über Anmeldung, Check-in und Nachrichten, ergänzend und nie einen ersetzend, den ein Redakteur geändert hat.',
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
	'settings'		=> [
		'path' => [
			'type'			=> 'string',
			'label'			=> [ 'en_US' => 'Address of the event pages', 'de_DE' => 'Adresse der Event-Seiten' ],
			'hint'			=> [
				'en_US' => 'The word the public page of an event has in its address: example.com/events/<event>. Lower case letters, digits and hyphens. Links already sent keep the old word only until it is changed, so change it before the first mail goes out.',
				'de_DE' => 'Das Wort, das die öffentliche Seite eines Events in ihrer Adresse hat: example.com/events/<Event>. Kleinbuchstaben, Ziffern und Bindestriche. Schon verschickte Links gelten nur unter dem alten Wort, ändere es also, bevor die erste Mail hinausgeht.',
			],
			'default'		=> 'events',
			'maxlength'	=> 40,
			'pattern'		=> '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',
		],
	],
];
