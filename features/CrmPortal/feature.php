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
		'shortcodes' => [
				'crm-portal-bar' => [
					'en_US' => 'The bar of the portal: the name, the navigation, the language picker, the account with the sign-out, the message of the owner and the button to report a problem.',
					'de_DE' => 'Die Leiste des Portals: der Name, die Navigation, die Sprachwahl, das Konto mit der Abmeldung, die Nachricht des Inhabers und der Knopf zum Melden eines Problems.',
				],
				'crm-portal-gate' => [
					'en_US' => 'A container for a page of the portal: it draws its content for a signed-in member of a client, the step of the gate that is pending instead where there is one, and the door for a visitor.',
					'de_DE' => 'Ein Container für eine Seite des Portals: er zeichnet seinen Inhalt für ein angemeldetes Mitglied eines Kunden, wo ein Schritt der Schranke ansteht stattdessen diesen, und für einen Besucher die Tür.',
				],
				'crm-portal-start' => [
					'en_US' => 'The start page of a client: the greeting, the hint for the home screen, the key figures and the cards of the portal and of the packages.',
					'de_DE' => 'Die Startseite eines Kunden: die Begrüßung, der Hinweis für den Home-Screen, die Kennzahlen und die Karten des Portals und der Pakete.',
				],
				'crm-portal-projects' => [
					'en_US' => 'The projects of a client: the list, the open ones first, and with ?project= the page of one project with its overview and the tabs the packages entered.',
					'de_DE' => 'Die Projekte eines Kunden: die Liste, die offenen zuerst, und mit ?project= die Seite eines Projekts mit ihrer Übersicht und den Reitern, die die Pakete eintrugen.',
				],
				'crm-portal-foot' => [
					'en_US' => 'The foot of the door for a visitor: the links of the law of the site, the picker of the language and the switch between light and dark.',
					'de_DE' => 'Der Fuß der Tür für einen Besucher: die Rechtslinks der Website, die Sprachwahl und der Schalter zwischen hell und dunkel.',
				],
				'crm-portal-app' => [
					'en_US' => 'The lines of the head of the app: the manifest, the colour of the bar of the browser, the touch icon and the title of the app.',
					'de_DE' => 'Die Zeilen im Kopf der App: das Manifest, die Farbe der Leiste des Browsers, das Touch-Icon und der Titel der App.',
				],
				'crm-portal-door' => [
					'en_US' => 'The door of the portal: the sign-in of Members for a visitor, the button to enter for a member.',
					'de_DE' => 'Die Tür des Portals: die Anmeldung von Members für einen Besucher, der Knopf zum Eintreten für ein Mitglied.',
				],
				'crm-portal-style' => [
					'en_US' => 'The link of the sheet bundle of the portal; where the package is off nothing is drawn, so that a page of the unit that stays links no bundle that is not built.',
					'de_DE' => 'Der Link des Blattbündels des Portals; wo das Paket aus ist, wird nichts gezeichnet, damit eine Seite der Einheit, die bleibt, kein Bündel verlinkt, das nicht gebaut wird.',
				],
				'crm-portal-script' => [
					'en_US' => 'The link of the script bundle of the portal, with the same rule as the sheet.',
					'de_DE' => 'Der Link des Skriptbündels des Portals, mit derselben Regel wie das Blatt.',
				],
				'crm-portal-actions' => [
					'en_US' => 'The buttons that packages put in the head of a page of the portal: those entered for the page being answered, by rank.',
					'de_DE' => 'Die Knöpfe, die Pakete in den Kopf einer Seite des Portals setzen: die für die gerade beantwortete Seite eingetragenen, nach Rang.',
				],
				'crm-portal-tags' => [
					'en_US' => 'The tags in the head of a page that a package asked for - the canonical address, the description and the picture of the sharing; nothing where none was asked for.',
					'de_DE' => 'Die Tags im Kopf einer Seite, um die ein Paket bat - die kanonische Adresse, die Beschreibung und das Bild fürs Teilen; nichts, wo keiner verlangt wurde.',
				],
				'crm-portal-data' => [
					'en_US' => 'The page of the data of a client: the address, the sign-in with its devices, the language, the standing with the privacy text and the consents with their revocation.',
					'de_DE' => 'Die Seite der Daten eines Kunden: die Adresse, die Anmeldung mit ihren Geräten, die Sprache, der Stand beim Datenschutztext und die Einwilligungen mit ihrem Widerruf.',
				],
				'crm-portal-privacy' => [
					'en_US' => 'The page of the privacy text of the owner with the standing of the client and the form to agree.',
					'de_DE' => 'Die Seite des Datenschutztextes des Inhabers mit dem Stand des Kunden und dem Formular zum Zustimmen.',
				],
			],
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
			'/portal/manifest.webmanifest' => [
				'en_US' => 'The web app manifest of the portal: the name, the page the app opens, the colours and the icons; open to a visitor, a browser asks for it without a session.',
				'de_DE' => 'Das Web-App-Manifest des Portals: der Name, die Seite, die die App öffnet, die Farben und die Icons; offen für einen Besucher, ein Browser fragt es ohne Sitzung ab.',
			],
			'/portal/icon.svg' => [
				'en_US' => 'The icon of the app of the portal (also icon.png, icon-192.png and icon-512.png): the picture of the image slot, else the initials of the name on the surface of the brand.',
				'de_DE' => 'Das Icon der App des Portals (auch icon.png, icon-192.png und icon-512.png): das Bild des Bildplatzes, sonst die Initialen des Namens auf der Fläche der Marke.',
			],
			'/.crm/portal/fragment' => [
				'en_US' => 'A piece of a page that a package answers (the point fragment) for a signed-in member of a client that has passed the gate; anything else is 404.',
				'de_DE' => 'Ein Stück einer Seite, das ein Paket beantwortet (der Punkt fragment), für ein angemeldetes Mitglied eines Kunden, das die Schranke passiert hat; alles andere ist 404.',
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
			'/crm/portal/legal' => [
				'en_US' => 'Opens the links of the navigation of the law in a tab of their own and, on the host of the portal, names the pages of the site by their address on the site.',
				'de_DE' => 'Öffnet die Links der Rechts-Navigation in einem eigenen Tab und nennt auf dem Host des Portals die Seiten der Website mit ihrer Adresse auf der Website.',
			],
			'/design/roles' => [
				'en_US' => 'Answers second, since the menu of the portal is drawn in the second colour of the brand, so that Design offers that colour.',
				'de_DE' => 'Antwortet second, denn das Menü des Portals wird in der zweiten Farbe der Marke gezeichnet, damit Design diese Farbe anbietet.',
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
				'en_US' => 'The privacy section, the pages with their parts, the welcome in both languages, the type of the greetings with their sentences and the place of the app icon; add-only.',
				'de_DE' => 'Der Datenschutzabschnitt, die Seiten mit ihren Teilen, das Willkommen in beiden Sprachen, der Typ der Begrüßungen mit Sätzen und der Platz des App-Icons; nur ergänzend.',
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
