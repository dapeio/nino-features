<?php
// The class is not declared here: features/CrmPortal/ can only serve \Nino\Modules\CrmPortal
return [
	'key'					=> 'crm-portal',
	'name'				=> [ 'en_US' => 'CRM portal', 'de_DE' => 'CRM-Portal' ],
	'description'	=> [
		'en_US' => 'The portal of the clients of the CRM: the accounts of a client, which are accounts of Members in the group of the client, with the language they chose, their visits and the welcome; the gate every client passes before it reads a page, which asks for the privacy text and for the data a package needs; the evidence of what a client agreed to, took note of and took back; the message of the owner to one client or to all; the report of a problem; and the mails that tell the owner what a client did there. The host the portal is served under, what goes with a client that is deleted and with the test phase, the settings and the lines of the status are part of it. The pages and the surface in the CRM are other parts of the package.',
		'de_DE' => 'Das Portal der Kunden des CRM: die Konten eines Kunden, die Konten von Members in der Gruppe des Kunden sind, mit der gewählten Sprache, den Besuchen und dem Willkommen; die Schranke, die jeder Kunde passiert, bevor er eine Seite liest, und die den Datenschutztext und die Daten verlangt, die ein Paket braucht; der Nachweis dessen, wozu ein Kunde zugestimmt, was er zur Kenntnis genommen und was er widerrufen hat; die Nachricht des Inhabers an einen Kunden oder an alle; die Meldung eines Problems; und die Mails, die dem Inhaber sagen, was ein Kunde dort getan hat. Der Host, unter dem das Portal läuft, das, was mit einem gelöschten Kunden und mit der Testphase geht, die Einstellungen und die Zeilen des Zustands gehören dazu. Die Seiten und die Oberfläche im CRM sind andere Teile des Pakets.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [
			'[[heading]], [[intro]], [[account]], [[link]], [[cta]], [[notice]], [[report]]' => [
				'en_US' => 'The places of the three mails to the owner in the templates mail-*.tpl of the feature, which it fills in one pass, escaped; the words around them are texts of the project.',
				'de_DE' => 'Die Plätze der drei Mails an den Inhaber in den Vorlagen mail-*.tpl des Features, die es in einem Durchgang und maskiert füllt; die Worte darum sind Texte des Projekts.',
			],
		],
		'routes' => [
			'/.crm/portal/*' => [
				'en_US' => 'The forms of the portal post here, each for a signed-in member of a client: privacy, data, address, devices, language, consent, message, problem and welcome.',
				'de_DE' => 'Hierhin senden die Formulare des Portals, je für ein angemeldetes Mitglied eines Kunden: Datenschutz, Daten, Adresse, Geräte, Sprache, Einwilligung, Nachricht, Problem und Willkommen.',
			],
			'/.crm/portal/host' => [
				'en_US' => 'Answers the 301 of a page of the portal on the website to the host of the portal.',
				'de_DE' => 'Beantwortet mit der 301 einer Seite des Portals auf der Website den Host des Portals.',
			],
			'/portal/robots.txt' => [
				'en_US' => 'The robots file of the host of the portal, which disallows everything; 404 on every other host.',
				'de_DE' => 'Die Robots-Datei des Hosts des Portals, die alles untersagt; auf jedem anderen Host 404.',
			],
		],
		'panel' => [],
		'callbacks' => [
			'/crm/client/added' => [
				'en_US' => 'Makes the first account of a new client from the address, the name and the message its form posted, and answers what became of it.',
				'de_DE' => 'Legt aus der Adresse, dem Namen und der Nachricht, die sein Formular schickte, das erste Konto eines neuen Kunden an und antwortet, was daraus wurde.',
			],
			'/crm/client/active' => [
				'en_US' => 'Switches the accounts of a client off with it; a client whose accounts cannot be switched off stays as it was.',
				'de_DE' => 'Schaltet die Konten eines Kunden mit ihm aus; ein Kunde, dessen Konten sich nicht ausschalten lassen, bleibt, wie er war.',
			],
			'/crm/client/holds' => [
				'en_US' => 'Holds back the deletion of a client with accounts while Members is off, since its accounts cannot be deleted then.',
				'de_DE' => 'Hält die Löschung eines Kunden mit Konten zurück, solange Members aus ist, denn seine Konten lassen sich dann nicht löschen.',
			],
			'/crm/client/view' => [
				'en_US' => 'Adds the accounts, the standing with the privacy text, the message and the number of consents and reports to the card of a client.',
				'de_DE' => 'Fügt der Karte eines Kunden die Konten, den Stand beim Datenschutztext, die Nachricht und die Zahl der Einwilligungen und Meldungen hinzu.',
			],
			'/crm/clients/view' => [
				'en_US' => 'Adds the number of accounts, the standing with the privacy text and a waiting message to each row of the list of clients.',
				'de_DE' => 'Fügt jeder Zeile der Kundenliste die Zahl der Konten, den Stand beim Datenschutztext und eine wartende Nachricht hinzu.',
			],
			'/crm/settings/view' => [
				'en_US' => 'Adds the address of the portal, its pages, the settings of Members that shape it and the mail cap to the view of the settings.',
				'de_DE' => 'Fügt der Ansicht der Einstellungen die Adresse des Portals, seine Seiten, die Einstellungen von Members, die es prägen, und die Mailgrenze hinzu.',
			],
			'/crm/settings/save' => [
				'en_US' => 'Refuses a portal host while a page of the portal lies outside the base the host maps.',
				'de_DE' => 'Lehnt einen Portal-Host ab, solange eine Seite des Portals außerhalb der Basis liegt, die der Host abbildet.',
			],
			'/crm/portal/activity' => [
				'en_US' => 'Asks the packages for rows of what clients did, for the card of the first screen; a row that is not the shape of the others is left out.',
				'de_DE' => 'Fragt die Pakete nach Zeilen dessen, was Kunden taten, für die Karte des ersten Bildschirms; eine Zeile, die nicht die Form der anderen hat, bleibt weg.',
			],
			'/members/login' => [
				'en_US' => 'Keeps a sign-in of an account as a visit, so that the portal knows the first one.',
				'de_DE' => 'Hält eine Anmeldung eines Kontos als Besuch fest, damit das Portal die erste kennt.',
			],
			'/members/removed' => [
				'en_US' => 'Takes the row of an account that is gone and the messages it put away with it; the reports of problems stay.',
				'de_DE' => 'Nimmt die Zeile eines Kontos, das weg ist, und die Nachrichten, die es weglegte, mit; die Meldungen von Problemen bleiben.',
			],
			'/members/start' => [
				'en_US' => 'Leads a sign-in to the step of the gate that is pending for the client, with the page it wanted as the next.',
				'de_DE' => 'Führt eine Anmeldung zu dem Schritt der Schranke, der für den Kunden ansteht, mit der gewünschten Seite als nächster.',
			],
			'/members/language' => [
				'en_US' => 'Names the language an account chose for the mails that go to it.',
				'de_DE' => 'Nennt die Sprache, die ein Konto gewählt hat, für die Mails, die an es gehen.',
			],
		],
		'install' => [
			'crm-portal' => [
				'en_US' => 'The section of the privacy policy of the website for what the portal keeps, add-only; the words of the three mails to the owner come with the text files.',
				'de_DE' => 'Der Abschnitt der Datenschutzerklärung der Website für das, was das Portal hält, nur ergänzend; die Worte der drei Mails an den Inhaber kommen mit den Textdateien.',
			],
		],
	],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'crm', 'members' ],
	'data'				=> [],
	'settings'		=> [],
];
