<?php
// The class is not declared here: features/CrmPortal/ can only serve \Nino\Modules\CrmPortal
return [
	'key'					=> 'crm-portal',
	'name'				=> [ 'en_US' => 'CRM portal', 'de_DE' => 'CRM-Portal' ],
	'description'	=> [
		'en_US' => 'The client portal of the CRM: a client\'s accounts (Members accounts in the client\'s group) with their chosen language, their visits and the welcome; the gate every client passes before reading a page, which asks for the privacy confirmation and the data a package needs; records of what a client agreed to, acknowledged and revoked; the owner\'s message to one client or to all; problem reports; and emails telling the owner what a client did there. It also includes the host the portal is served under, what happens when a client is deleted and during the test phase, the settings and the status lines. The pages and the CRM surface are separate parts of the package.',
		'de_DE' => 'Das Kundenportal des CRM: die Konten eines Kunden (Konten des Features Mitglieder in der Gruppe des Kunden) mit der gewählten Sprache, den Besuchen und dem Willkommen; die Zugangskontrolle, die jeder Kunde vor dem Lesen einer Seite durchläuft und die nach der Bestätigung des Datenschutztexts und nach den Daten fragt, die ein Paket braucht; Nachweise darüber, wozu ein Kunde eingewilligt, was er zur Kenntnis genommen und was er widerrufen hat; die Nachricht des Inhabers an einen Kunden oder an alle; Problemmeldungen; und Mails, die dem Inhaber mitteilen, was ein Kunde im Portal getan hat. Dazu gehören auch der Host des Portals, was beim Löschen eines Kunden und in der Testphase passiert, die Einstellungen und die Statuszeilen. Die Seiten und die Oberfläche im CRM sind eigene Teile des Pakets.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [
				'crm-portal-bar' => [
					'en_US' => 'The bar of the portal: the name, the navigation, the language picker, the account with the sign-out, the message of the owner and the button to report a problem.',
					'de_DE' => 'Die Leiste des Portals: Name, Navigation, Sprachwahl, das Konto mit der Abmeldung, die Nachricht des Inhabers und der Button zum Melden eines Problems.',
				],
				'crm-portal-gate' => [
					'en_US' => 'A container for a portal page: it renders its content for a signed-in member of a client, or the pending step of the gate if there is one, and the door for a visitor.',
					'de_DE' => 'Ein Container für eine Seite des Portals: Er zeigt einem angemeldeten Mitglied eines Kunden seinen Inhalt an, steht ein Schritt der Zugangskontrolle an, stattdessen diesen, und einem Besucher die Tür.',
				],
				'crm-portal-start' => [
					'en_US' => 'The start page of a client: the greeting, the hint for the home screen, the key figures and the cards of the portal and of the packages.',
					'de_DE' => 'Die Startseite eines Kunden: die Begrüßung, der Hinweis für den Home-Bildschirm, die Kennzahlen und die Karten des Portals und der Pakete.',
				],
				'crm-portal-projects' => [
					'en_US' => 'The projects of a client: the list, the open ones first, and with ?project= the page of one project with its overview and the tabs the packages entered.',
					'de_DE' => 'Die Projekte eines Kunden: die Liste, die offenen zuerst, und mit ?project= die Seite eines Projekts mit Übersicht und den Reitern, die Pakete hinzugefügt haben.',
				],
				'crm-portal-foot' => [
					'en_US' => 'The foot of the door for a visitor: the links of the law of the site, the picker of the language and the switch between light and dark.',
					'de_DE' => 'Der Fuß der Tür für einen Besucher: die Rechtslinks der Website, die Sprachwahl und der Schalter zwischen hell und dunkel.',
				],
				'crm-portal-app' => [
					'en_US' => 'The lines in the head of the app: the manifest, the color of the browser bar, the touch icon and the app title.',
					'de_DE' => 'Die Zeilen im Kopf der App: das Manifest, die Farbe der Leiste des Browsers, das Touch-Icon und der Titel der App.',
				],
				'crm-portal-door' => [
					'en_US' => 'The door of the portal: the sign-in of the Members feature for a visitor, the button to enter for a member.',
					'de_DE' => 'Die Tür des Portals: die Anmeldung des Features Mitglieder für einen Besucher, der Button zum Eintreten für ein Mitglied.',
				],
				'crm-portal-style' => [
					'en_US' => 'The link to the portal\'s style bundle; while the package is turned off, nothing is rendered, so a remaining page of the unit links no bundle that isn\'t built.',
					'de_DE' => 'Der Link auf das Stylesheet-Bündel des Portals; ist das Paket ausgeschaltet, wird nichts ausgegeben, damit eine verbleibende Seite der Einheit kein Bündel verlinkt, das nicht gebaut wird.',
				],
				'crm-portal-script' => [
					'en_US' => 'The link to the portal\'s script bundle, with the same rule as the stylesheet.',
					'de_DE' => 'Der Link auf das Skript-Bündel des Portals, mit derselben Regel wie beim Stylesheet.',
				],
				'crm-portal-actions' => [
					'en_US' => 'The buttons that packages put in the head of a page of the portal: those entered for the page being answered, by rank.',
					'de_DE' => 'Die Buttons, die Pakete in den Kopf einer Seite des Portals setzen: die für die aufgerufene Seite eingetragenen, nach Rang.',
				],
				'crm-portal-tags' => [
					'en_US' => 'The tags in the head of a page that a package requested – the canonical address, the description and the image for sharing; none without a request.',
					'de_DE' => 'Die Tags im Kopf einer Seite, die ein Paket angefordert hat – die kanonische Adresse, die Beschreibung und das Bild fürs Teilen; ohne Anforderung keine.',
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
				'de_DE' => 'Die Platzhalter der drei Mails an den Inhaber in den Vorlagen mail-*.tpl des Features, in einem Durchgang und maskiert gefüllt; die Texte darum sind Texte des Projekts.',
			],
		],
		'routes' => [
			'/.crm/portal/*' => [
				'en_US' => 'The forms of the portal post here, each for a signed-in member of a client: privacy, data, address, devices, language, consent, message, problem and welcome.',
				'de_DE' => 'Hierhin senden die Formulare des Portals, je für ein angemeldetes Mitglied eines Kunden: Datenschutz, Daten, Adresse, Geräte, Sprache, Einwilligung, Nachricht, Problem und Willkommen.',
			],
			'/.crm/portal/host' => [
				'en_US' => 'Answers the 301 of a page of the portal on the website to the host of the portal.',
				'de_DE' => 'Leitet eine Seite des Portals auf der Website mit 301 auf den Host des Portals um.',
			],
			'/portal/manifest.webmanifest' => [
				'en_US' => 'The web app manifest of the portal: the name, the page the app opens, the colors and the icons; open to visitors, because a browser requests it without a session.',
				'de_DE' => 'Das Web-App-Manifest des Portals: der Name, die Seite, die die App öffnet, die Farben und die Icons; offen für Besucher, weil ein Browser es ohne Sitzung abruft.',
			],
			'/portal/icon.svg' => [
				'en_US' => 'The icon of the app of the portal (also icon.png, icon-192.png and icon-512.png): the picture of the image slot, else the initials of the name on the surface of the brand.',
				'de_DE' => 'Das Icon der App des Portals (auch icon.png, icon-192.png und icon-512.png): das Bild des Bildplatzes, sonst die Initialen des Namens auf der Fläche der Marke.',
			],
			'/.crm/portal/fragment' => [
				'en_US' => 'A piece of a page that a package answers (the point fragment) for a signed-in member of a client that has passed the gate; anything else is 404.',
				'de_DE' => 'Ein Teil einer Seite, den ein Paket liefert (der Punkt fragment), für ein angemeldetes Mitglied eines Kunden, das die Zugangskontrolle durchlaufen hat; alles andere ist 404.',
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
				'de_DE' => 'Sperrt mit dem Kunden auch seine Konten; ein Kunde, dessen Konten sich nicht sperren lassen, bleibt, wie er war.',
			],
			'/crm/client/holds' => [
				'en_US' => 'Prevents a client with accounts from being deleted while the Members feature is turned off, because the accounts can\'t be deleted then.',
				'de_DE' => 'Verhindert das Löschen eines Kunden mit Konten, solange das Feature Mitglieder ausgeschaltet ist, weil sich seine Konten dann nicht löschen lassen.',
			],
			'/crm/division/holds' => [
				'en_US' => 'Reports that sentences of the greeting are for a division, so the division is not deleted while one is.',
				'de_DE' => 'Meldet, dass Sätze der Begrüßung für eine Sparte sind, damit die Sparte nicht gelöscht wird, solange es welche gibt.',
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
				'en_US' => 'Adds the portal address, its pages, the Members settings that affect it and the mail limit to the settings view.',
				'de_DE' => 'Fügt der Ansicht der Einstellungen die Adresse des Portals, seine Seiten, die Einstellungen des Features Mitglieder, die es betreffen, und die Mailgrenze hinzu.',
			],
			'/crm/settings/save' => [
				'en_US' => 'Refuses a portal host while a page of the portal lies outside the base the host maps.',
				'de_DE' => 'Lehnt einen Portal-Host ab, solange eine Seite des Portals außerhalb der Basis liegt, die der Host abbildet.',
			],
			'/crm/portal/activity' => [
				'en_US' => 'Asks the packages for entries about the clients\' actions, for the card in the CRM overview; an entry in a different form from the others is left out.',
				'de_DE' => 'Fragt die Pakete nach Einträgen zu den Aktionen der Kunden, für die Karte in der Übersicht des CRM; ein Eintrag, der anders aufgebaut ist als die übrigen, wird weggelassen.',
			],
			'/crm/portal/legal' => [
				'en_US' => 'Opens the links of the legal navigation in a new tab and, on the portal host, links the website pages by their address on the website.',
				'de_DE' => 'Öffnet die Links der Rechts-Navigation in einem eigenen Tab und verlinkt auf dem Host des Portals die Seiten der Website mit ihrer Adresse auf der Website.',
			],
			'/design/roles' => [
				'en_US' => 'Answers second, since the portal menu is shown in the brand\'s second color, so that Design offers that color.',
				'de_DE' => 'Antwortet second, denn das Menü des Portals wird in der zweiten Farbe der Marke angezeigt; so bietet Design diese Farbe an.',
			],
			'/nino/elements/crm-greetings/insert' => [
				'en_US' => 'Refuses a division of a sentence of the greeting that no division has; the same rule holds for writes in the Elements panel.',
				'de_DE' => 'Lehnt eine Sparte eines Begrüßungssatzes ab, die es nicht gibt; dieselbe Regel gilt für Schreibzugriffe im Panel Elemente.',
			],
			'/nino/elements/crm-greetings/update' => [
				'en_US' => 'Refuses a change of the division of a sentence of the greeting to one that no division has; a division the sentence has stored already stays valid while the write doesn\'t change it.',
				'de_DE' => 'Lehnt ab, die Sparte eines Begrüßungssatzes auf eine zu ändern, die es nicht gibt; eine Sparte, die der Satz schon hat, bleibt gültig, solange das Speichern sie nicht ändert.',
			],
			'/members/login' => [
				'en_US' => 'Keeps a sign-in of an account as a visit, so that the portal knows the first one.',
				'de_DE' => 'Speichert die Anmeldung eines Kontos als Besuch, damit das Portal den ersten Besuch erkennt.',
			],
			'/members/removed' => [
				'en_US' => 'Takes the row of an account that is gone and the messages it put away with it; the reports of problems stay.',
				'de_DE' => 'Löscht die Zeile eines gelöschten Kontos und die Vermerke, welche Nachrichten es ausgeblendet hat; die Problemmeldungen bleiben.',
			],
			'/members/start' => [
				'en_US' => 'Leads a sign-in to the step of the gate that is pending for the client, with the page it wanted as the next.',
				'de_DE' => 'Führt eine Anmeldung zu dem Schritt der Zugangskontrolle, der für den Kunden ansteht, mit der gewünschten Seite als nächster.',
			],
			'/members/language' => [
				'en_US' => 'Names the language an account chose for the mails that go to it.',
				'de_DE' => 'Liefert die Sprache, die ein Konto für seine Mails gewählt hat.',
			],
		],
		'install' => [
			'crm-portal' => [
				'en_US' => 'The privacy section, the pages with their parts, the welcome, the type of the greetings with its division and the place of the app icon; add-only, so a project copies changed templates by hand.',
				'de_DE' => 'Der Datenschutzabschnitt, die Seiten mit ihren Teilen, das Willkommen, der Typ der Begrüßungen mit Sparte und der Platz des App-Icons; nur ergänzend, geänderte Vorlagen kopiert ein Projekt von Hand.',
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
