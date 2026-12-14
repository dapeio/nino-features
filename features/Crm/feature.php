<?php
// The class is not declared here: features/Crm/ can only serve \Nino\Modules\Crm
return [
	'key'					=> 'crm',
	'name'				=> [ 'en_US' => 'CRM', 'de_DE' => 'CRM' ],
	'description'	=> [
		'en_US' => 'The CRM manages a business\'s clients and projects in a database file of its own, whose schema every package built on it adds its tables to. It brings clients with their projects, phases, tasks and logbook, records of consent, client deletion, the test phase, settings, custom domains, the mail header and the endpoint /crm/api that the CRM surface works through. A panel shows what is set up and what is missing. Packages for documents, a portal and files build on it.',
		'de_DE' => 'Das CRM verwaltet die Kunden und Projekte eines Betriebs in einer eigenen Datenbankdatei, in deren Schema jedes darauf aufbauende Paket seine Tabellen einträgt. Dazu gehören Kunden mit Projekten, Phasen, Aufgaben und Logbuch, Nachweise über Zustimmungen, das Löschen eines Kunden, die Testphase, die Einstellungen, eigene Domains, der Kopfbereich der Mails und der Endpunkt /crm/api, über den die Oberfläche des CRM arbeitet. Ein Panel zeigt, was eingerichtet ist und was fehlt. Pakete für Belege, ein Portal und Dateien bauen darauf auf.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [
			'[mail-head]' => [
				'en_US' => 'The first line of every mail of the packages: the header with the logo or the wordmark from the settings; a header that another module already added stays.',
				'de_DE' => 'Die erste Zeile jeder Mail der Pakete: der Kopfbereich mit dem Logo oder der Wortmarke aus den Einstellungen; ein Kopfbereich, den ein anderes Modul schon eingefügt hat, bleibt stehen.',
			],
		],
		'markup' => [
			'[[word]], [[domain]], [[sign]], [[brand-color]]' => [
				'en_US' => 'The placeholders of the wordmark header in crm-head-word.tpl, which the core fills in one pass and escaped; the sign and the second line are templates of their own.',
				'de_DE' => 'Die Platzhalter des Kopfbereichs mit Wortmarke in crm-head-word.tpl, die der Kern in einem Durchgang und maskiert füllt; Zeichen und zweite Zeile sind eigene Vorlagen.',
			],
		],
		'routes' => [
			'/crm' => [
				'en_US' => 'The CRM surface with sign-in, overview, clients, projects, tasks, settings and values, for accounts with the CRM permission.',
				'de_DE' => 'Die Oberfläche des CRM mit Anmeldung, Übersicht, Kunden, Projekten, Aufgaben, Einstellungen und Werten, für Konten mit der Berechtigung des CRM.',
			],
			'/crm/todo' => [
				'en_US' => 'The app for the open tasks of the projects, with its own manifest and icon.',
				'de_DE' => 'Die App für die offenen Aufgaben der Projekte, mit eigenem Manifest und Icon.',
			],
			'/crm/assets/*' => [
				'en_US' => 'The scripts and the stylesheet of the surface and the packages, addressed by the hash of their content and cached for a year.',
				'de_DE' => 'Die Skripte und das Stylesheet der Oberfläche und der Pakete, adressiert über den Hash ihres Inhalts und ein Jahr lang gecacht.',
			],
			'/.crm/place' => [
				'en_US' => 'Answers a request that its host turns away: with 404, or with a 301 that sends a workbench bookmark to the host it belongs to.',
				'de_DE' => 'Beantwortet eine Anfrage, die ihr Host abweist: mit 404 oder mit einer 301, die ein Lesezeichen der Workbench auf den Host weiterleitet, zu dem es gehört.',
			],
			'/.crm/probe' => [
				'en_US' => 'Proves that a domain leads to this installation: for ten minutes it answers with the hash of a number made for the check, and with 404 to everyone else.',
				'de_DE' => 'Weist nach, dass eine Domain zu dieser Installation führt: Zehn Minuten lang antwortet sie mit dem Hash einer eigens erzeugten Zahl, allen anderen mit 404.',
			],
			'/crm/api' => [
				'en_US' => 'One POST with an action and its data, answered as JSON under the CRM permission; an accepted request triggers the daily backup when it is due, a refused one does not.',
				'de_DE' => 'Ein POST mit einer Aktion und ihren Daten, beantwortet als JSON unter der Berechtigung des CRM; eine angenommene Anfrage stößt das fällige tägliche Backup an, eine abgelehnte nicht.',
			],
		],
		'panel' => [
			'CRM' => [
				'en_US' => 'The status of the core as a table with a Fix button at each check that can be fixed, the link to the surface, and the data of removed packages, deleted after a typed confirmation.',
				'de_DE' => 'Der Status des Kerns als Tabelle mit „Beheben“ bei jedem Punkt, der sich beheben lässt, der Link zur Oberfläche und die Daten entfernter Pakete, gelöscht nach getippter Bestätigung.',
			],
		],
		'callbacks' => [
			'/crm/client/added' => [
				'en_US' => 'Tells the packages that a client was created, with the client and what its form sent; a listener answers under its key, and the answers go to the page.',
				'de_DE' => 'Meldet den Paketen, dass ein Kunde angelegt wurde, mit dem Kunden und dem, was sein Formular geschickt hat; ein Listener antwortet unter seinem Schlüssel, die Antworten gehen an die Seite.',
			],
			'/crm/client/changed' => [
				'en_US' => 'Tells the packages that a client\'s details were changed, with the client and what its form sent.',
				'de_DE' => 'Meldet den Paketen, dass die Stammdaten eines Kunden geändert wurden, mit dem Kunden und dem, was sein Formular geschickt hat.',
			],
			'/crm/client/active' => [
				'en_US' => 'Asked before a client is activated or deactivated; a package that cannot go along says so in failed, and the client stays as it was.',
				'de_DE' => 'Wird gefragt, bevor ein Kunde aktiviert oder deaktiviert wird; ein Paket, das nicht mitgehen kann, meldet das in failed, und der Kunde bleibt, wie er war.',
			],
			'/crm/client/view' => [
				'en_US' => 'Asks what a package adds to a client\'s card; a listener puts its fields under packages and its key, and changes it makes to the client itself are ignored.',
				'de_DE' => 'Fragt, was ein Paket der Karte eines Kunden hinzufügt; ein Listener legt seine Felder unter packages und seinem Schlüssel ab, Änderungen am Kunden selbst werden ignoriert.',
			],
			'/crm/clients/view' => [
				'en_US' => 'Asks in one call what a package adds to the rows of the client list: a map from client ID to its fields under packages and the key of the package.',
				'de_DE' => 'Fragt in einem Aufruf, was ein Paket den Zeilen der Kundenliste hinzufügt: eine Zuordnung von Kunden-ID zu seinen Feldern unter packages und dem Schlüssel des Pakets.',
			],
			'/crm/client/holds' => [
				'en_US' => 'Asks each listener on its own what a package still needs of a client; one that blocks, or one that does not answer, keeps the client from being deleted.',
				'de_DE' => 'Fragt jeden Listener einzeln, was ein Paket an einem Kunden noch braucht; ein sperrender Listener oder einer ohne Antwort verhindert, dass der Kunde gelöscht wird.',
			],
			'/crm/client/deleted' => [
				'en_US' => 'Tells the packages that a client is deleted, with its number and addresses; a package answers in gone (how much it deleted) or in failed.',
				'de_DE' => 'Meldet den Paketen, dass ein Kunde gelöscht ist, mit Nummer und Adressen; ein Paket antwortet in gone (wie viel es gelöscht hat) oder in failed.',
			],
			'/crm/project/added' => [
				'en_US' => 'Tells the packages that a project was created, with what the form sent; a listener may answer with a refusal, which undoes the project.',
				'de_DE' => 'Meldet den Paketen, dass ein Projekt angelegt wurde, mit dem, was das Formular geschickt hat; ein Listener darf ablehnen, dann wird das Projekt zurückgenommen.',
			],
			'/crm/project/removed' => [
				'en_US' => 'Tells the packages that a project is deleted, so that they forget what they stored about it.',
				'de_DE' => 'Meldet den Paketen, dass ein Projekt gelöscht ist, damit sie vergessen, was sie dazu gespeichert haben.',
			],
			'/crm/division/holds' => [
				'en_US' => 'Asks what keeps a division from being deleted; a listener adds holds with a count and a sentence, and one that does not answer keeps the division.',
				'de_DE' => 'Fragt, was verhindert, dass eine Sparte gelöscht wird; ein Listener ergänzt Sperren mit Anzahl und Satz, und einer ohne Antwort hält die Sparte fest.',
			],
			'/crm/project/holds' => [
				'en_US' => 'Asks what prevents a project from being deleted or from changing its client; a listener adds holds with a count, a sentence and the codes of the refusals.',
				'de_DE' => 'Fragt, was verhindert, dass ein Projekt gelöscht wird oder den Kunden wechselt; ein Listener ergänzt Sperren mit Anzahl, Satz und den Codes der Ablehnungen.',
			],
			'/crm/project/figures' => [
				'en_US' => 'Asks in one call for the numbers and marks a package adds to the rows of the project list, answered by project ID.',
				'de_DE' => 'Fragt in einem Aufruf nach den Zahlen und Markierungen, die ein Paket den Zeilen der Projektliste hinzufügt, beantwortet je Projekt-ID.',
			],
			'/crm/project/withheld' => [
				'en_US' => 'Asks whether a package withholds from a project\'s client what it would otherwise show; the answer gives its key, an ID and a label.',
				'de_DE' => 'Fragt, ob ein Paket dem Kunden eines Projekts etwas vorenthält, das es ihm sonst zeigt; die Antwort enthält seinen Schlüssel, eine ID und eine Bezeichnung.',
			],
			'/crm/wiped' => [
				'en_US' => 'Tells the packages that the test phase deleted the clients, so that they forget the numbers and IDs they stored; what a package cannot forget it reports in failed.',
				'de_DE' => 'Meldet den Paketen, dass die Testphase die Kunden gelöscht hat, damit sie gespeicherte Nummern und IDs vergessen; was ein Paket nicht vergessen kann, meldet es in failed.',
			],
			'/crm/overview' => [
				'en_US' => 'Asks what a package shows on the first screen: a part under packages and what needs the owner; division is the chosen division, and a package that follows it adds itself to filtered.',
				'de_DE' => 'Fragt, was ein Paket auf dem ersten Bildschirm zeigt: einen Teil unter packages und was auf den Inhaber wartet; division ist die Sparte, und wer ihr folgt, trägt sich in filtered ein.',
			],
			'/crm/settings/save' => [
				'en_US' => 'Asked before the settings are written; a package may add the keys it manages itself to clean, or refuse the whole request.',
				'de_DE' => 'Wird gefragt, bevor die Einstellungen geschrieben werden; ein Paket darf seine eigenen Schlüssel zu clean hinzufügen oder die ganze Anfrage ablehnen.',
			],
			'/crm/element/check' => [
				'en_US' => 'Asked before an element on the value screens is saved; a package may refuse it with a status, a sentence, a code and the field.',
				'de_DE' => 'Wird gefragt, bevor ein Element der Werte-Bildschirme gespeichert wird; ein Paket darf es mit Status, Satz, Code und Feld ablehnen.',
			],
			'/crm/element/start' => [
				'en_US' => 'Asked what a new element of a type starts with and which fields the form leaves out.',
				'de_DE' => 'Fragt, womit ein neues Element eines Typs beginnt und welche Felder das Formular auslässt.',
			],
			'/nino/http/request' => [
				'en_US' => 'Turns a request away from a host that does not own its path: the CRM domain, the workbench domain and the website each answer their own paths; 503 while the settings cannot be read.',
				'de_DE' => 'Weist eine Anfrage ab, wenn ihr Host den Pfad nicht besitzt: CRM-Domain, Workbench-Domain und Website beantworten je ihre eigenen Pfade; 503, solange sich die Einstellungen nicht lesen lassen.',
			],
			'/nino/html/absolute-url' => [
				'en_US' => 'Writes the addresses of the CRM and the workbench with the domains the settings give for them.',
				'de_DE' => 'Schreibt die Adressen des CRM und der Workbench mit den Domains, die in den Einstellungen stehen.',
			],
			'/crm/settings/changed' => [
				'en_US' => 'Fired when a setting was written, with key and value, for packages that keep a copy of it.',
				'de_DE' => 'Wird ausgelöst, wenn eine Einstellung geschrieben wurde, mit Schlüssel und Wert, für Pakete, die eine Kopie davon speichern.',
			],
			'/crm/settings/view' => [
				'en_US' => 'Asks what a package shows of itself in the settings; a callback puts its part under packages and its key.',
				'de_DE' => 'Fragt, was ein Paket von sich in den Einstellungen zeigt; ein Callback legt seinen Teil unter packages und seinem Schlüssel ab.',
			],
			'/crm/hosts/shared' => [
				'en_US' => 'Asks whether a path is answered on every domain; a callback sets shared to true for a path of its package.',
				'de_DE' => 'Fragt, ob ein Pfad unter jeder Domain beantwortet wird; ein Callback setzt shared für einen Pfad seines Pakets auf true.',
			],
		],
		'install' => [
			'templates/mail/crm-head.tpl' => [
				'en_US' => 'Four templates of the mail header (crm-head, -word, -domain, -sign), add-only, so the project may change them.',
				'de_DE' => 'Vier Vorlagen des Kopfbereichs der Mails (crm-head, -word, -domain, -sign), nur ergänzend, damit das Projekt sie ändern kann.',
			],
			'imageSlots /logo/mail' => [
				'en_US' => 'The image slot for the logo in mails, 440 by 88 pixels; it stays empty until the owner uploads an image.',
				'de_DE' => 'Der Bildplatz für das Logo in Mails, 440 × 88 Pixel; er bleibt leer, bis der Inhaber ein Bild hochlädt.',
			],
			'text/<locale>.php' => [
				'en_US' => 'The four texts of the wordmark test mail, which the project maintains in the Text panel, and the titles of the two element types.',
				'de_DE' => 'Die vier Texte der Testmail der Wortmarke, die das Projekt im Panel „Texte“ pflegt, und die Titel der beiden Elementtypen.',
			],
			'/data/crm.sqlite' => [
				'en_US' => 'The database, which a backup contains as a full copy made by the core; it runs without a write-ahead log, so readers can wait up to about 0.15 s for a write, with the log 0.015 s.',
				'de_DE' => 'Die Datenbank, die ein Backup als vollständige Kopie enthält, die der Kern anlegt; sie läuft ohne Write-ahead-Log, daher warten Leser bis zu etwa 0,15 s auf einen Schreibvorgang, mit Log 0,015 s.',
			],
			'/data/crm.sqlite run of the test phase' => [
				'en_US' => 'A test phase run that is not finished keeps a list with personal data in the database, and so in its backup, until it is finished or given up.',
				'de_DE' => 'Ein unfertiger Löschlauf der Testphase speichert eine Liste mit personenbezogenen Daten in der Datenbank und damit im Backup, bis er abgeschlossen oder aufgegeben ist.',
			],
			'/data/crm.sqlite restore' => [
				'en_US' => 'A restore checks the archived copy and writes it into the database with the SQLite online backup API (ext/sqlite3); a damaged, foreign or newer copy is not written, and the restore says so.',
				'de_DE' => 'Die Wiederherstellung prüft die Archivkopie und schreibt sie per Online-Backup-API von SQLite (ext/sqlite3) in die Datenbank; eine beschädigte, fremde oder neuere Kopie nicht, und sie meldet das.',
			],
			'/data/crm.sqlite restore over a damaged file' => [
				'en_US' => 'A damaged file that can be opened is overwritten page by page, and one that is no database is replaced; where SQLite cannot do that, the restore asks to move the file and restore again.',
				'de_DE' => 'Eine beschädigte, aber lesbare Datei wird Seite für Seite überschrieben, eine ohne Datenbank ersetzt; geht das nicht, bittet die Wiederherstellung, die Datei zu verschieben und es neu zu versuchen.',
			],
			'/data/crm.sqlite restore without sqlite3' => [
				'en_US' => 'Without ext/sqlite3 the CRM cannot restore its database: the restore says so, and the live database stays as it is.',
				'de_DE' => 'Ohne ext/sqlite3 kann das CRM seine Datenbank nicht wiederherstellen: Die Wiederherstellung meldet das, und die laufende Datenbank bleibt unverändert.',
			],
			'/data/crm.sqlite empty or cut off' => [
				'en_US' => 'A file at this path that is empty or shorter than its 72-byte header is not the core\'s database: the backup includes it as it is, without an error.',
				'de_DE' => 'Eine Datei an dieser Stelle, die leer oder kürzer als ihr 72 Byte langer Kopf ist, ist nicht die Datenbank des Kerns: Das Backup nimmt sie unverändert auf, ohne Fehler.',
			],
			'elements crm-projects, crm-divisions, crm-phases' => [
				'en_US' => 'The element types for projects, divisions and project phases, with the four work phases as elements in both languages and no division; add-only, so the project may change them.',
				'de_DE' => 'Die Elementtypen für Projekte, Sparten und Projektphasen, mit den vier Arbeitsphasen als Elemente in beiden Sprachen und ohne Sparte; nur ergänzend, damit das Projekt sie ändern kann.',
			],
			'elements/privacy.php' => [
				'en_US' => 'The CRM\'s section of the privacy policy at position 880: clients, logbook, records and the device cookie; a starting point, not legal advice.',
				'de_DE' => 'Der Abschnitt des CRM in der Datenschutzerklärung an Position 880: Kunden, Logbuch, Nachweise und das Cookie eines Geräts; ein Ausgangspunkt, keine Rechtsberatung.',
			],
		],
	],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'php'					=> [ 'ext' => [ 'pdo_sqlite', 'sqlite3' ] ],
	'requires'		=> [],
	// The one file of the database, which a backup carries as a copy the core makes (callbackBackup() of the core): the journal is DELETE, so that there is no -wal or -shm beside it
	'data'				=> [ '/data/crm.sqlite' ],
	'answers'		=> [ '/nino/admin/backup', '/nino/admin/restore' ],
	'settings'		=> [],
];
