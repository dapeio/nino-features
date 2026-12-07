<?php
// The class is not declared here: features/CrmDocuments/ can only serve \Nino\Modules\CrmDocuments
return [
	'key'					=> 'crm-documents',
	'name'				=> [ 'en_US' => 'CRM documents', 'de_DE' => 'CRM-Belege' ],
	'description'	=> [
		'en_US' => 'The documents of the CRM: offers, invoices and credit notes with lines, totals in cents and numbers that run without a gap, and the contracts, privacy documents and information sheets that have no amount. A document is a draft until it is finalised; then it has its number, its frozen client and its PDF file, which is written once and never replaced, and no action of the feature changes or deletes it again. The test phase of the core deletes the documents and the files of the books; the removal of the data of a removed package deletes the tables, and the files stay in their folder. The feature adds the settings of the invoices, the electronic invoice for business clients, the export for the accountant and what it holds of a client to the deletion of the client and to the test phase.',
		'de_DE' => 'Die Belege des CRM: Angebote, Rechnungen und Stornorechnungen mit Positionen, Summen in Cent und lückenlosen Nummern, dazu Verträge, Datenschutzdokumente und Informationsblätter ohne Betrag. Ein Beleg ist ein Entwurf, bis Du ihn festschreibst; danach hat er seine Nummer, seinen eingefrorenen Kunden und seine PDF-Datei, die einmal geschrieben und nie ersetzt wird, und keine Aktion des Features ändert oder löscht ihn wieder. Die Testphase des Kerns löscht die Belege und die Dateien der Bücher; das Entfernen der Daten eines entfernten Pakets löscht die Tabellen, und die Dateien bleiben in ihrem Ordner. Das Feature bringt die Einstellungen der Rechnungen, die E-Rechnung für Firmenkunden, den Export für den Steuerberater und das, was es von einem Kunden hält, in die Löschung des Kunden und in die Testphase.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [
			'[[first]], [[more]], [[text]], [[rows]], [[pos]], [[title]], [[qty]], [[price]], [[amount]]' => [
				'en_US' => 'The places of the slots of a PDF (address, lines, totals) in the fragments below templates/pdf, which the feature fills in one pass, escaped; the words around them are texts of the project.',
				'de_DE' => 'Die Plätze der Slots eines PDF (Anschrift, Positionen, Summen) in den Bausteinen unter templates/pdf, die das Feature in einem Durchgang und maskiert füllt; die Worte darum sind Texte des Projekts.',
			],
		],
		'routes' => [
			'/.crm/pdf/*' => [
				'en_US' => 'The PDF file of a finalised document by its id, for the owner only, as an attachment or inline, checked against its stored hash.',
				'de_DE' => 'Die PDF-Datei eines festgeschriebenen Belegs nach seiner Kennung, nur für den Inhaber, als Anhang oder im Fenster, geprüft gegen den gespeicherten Hash.',
			],
			'/.crm/xml/*' => [
				'en_US' => 'The electronic invoice of a finalised invoice or credit note by its id, for the owner only, as an attachment, checked against its stored hash.',
				'de_DE' => 'Die E-Rechnung einer festgeschriebenen Rechnung oder Stornorechnung nach ihrer Kennung, nur für den Inhaber, als Anhang, geprüft gegen den gespeicherten Hash.',
			],
			'/portal/documents' => [
				'en_US' => 'The page of the portal where a client reads the documents released to it, downloads them, answers an offer and reports a payment; with the portal off it is a 404.',
				'de_DE' => 'Die Seite des Portals, auf der ein Kunde seine freigegebenen Belege liest, lädt, ein Angebot beantwortet und eine Zahlung meldet; ohne Portal ein 404.',
			],
			'/.crm/documents/pdf/*' => [
				'en_US' => 'The PDF file of a released document by its id, for the client it belongs to on the host of the portal; every other request is a 404.',
				'de_DE' => 'Die PDF-Datei eines freigegebenen Belegs nach seiner Kennung, für den Kunden, zu dem er gehört, auf dem Host des Portals; jede andere Anfrage ist ein 404.',
			],
			'/.crm/documents/xml/*' => [
				'en_US' => 'The electronic invoice of a released invoice or credit note by its id, for the client it belongs to on the host of the portal; every other request is a 404.',
				'de_DE' => 'Die E-Rechnung einer freigegebenen Rechnung oder Gutschrift nach ihrer Kennung, für den Kunden, zu dem sie gehört, auf dem Host des Portals; jede andere Anfrage ist ein 404.',
			],
			'/.crm/documents/order' => [
				'en_US' => 'The order of an offer by a client of the portal, with its optional consents; asks the token, the account, the gate of the portal and the document, in that order.',
				'de_DE' => 'Die Beauftragung eines Angebots durch einen Kunden des Portals, mit den freiwilligen Einwilligungen; fragt Token, Konto, Gate des Portals und Beleg, in dieser Reihenfolge.',
			],
			'/.crm/documents/decline' => [
				'en_US' => 'The decline of an offer by a client of the portal, with a reason it may give; asks the token, the account, the gate of the portal and the document, in that order.',
				'de_DE' => 'Die Ablehnung eines Angebots durch einen Kunden des Portals, mit einem Grund, den er nennen kann; fragt Token, Konto, Gate des Portals und Beleg, in dieser Reihenfolge.',
			],
			'/.crm/documents/payment' => [
				'en_US' => 'The report of a payment of an open invoice by a client of the portal; asks the token, the account, the gate of the portal and the document, in that order.',
				'de_DE' => 'Die Meldung einer Zahlung für eine offene Rechnung durch einen Kunden des Portals; fragt Token, Konto, Gate des Portals und Beleg, in dieser Reihenfolge.',
			],
			'/crm/preview/*' => [
				'en_US' => 'The PDF of a draft as its template would make it now, for the account of the CRM; nothing is stored and no number is taken.',
				'de_DE' => 'Das PDF eines Entwurfs, wie seine Vorlage es jetzt machte, für das Konto des CRM; nichts wird gespeichert und keine Nummer vergeben.',
			],
			'/crm/export/*' => [
				'en_US' => 'The documents of a year as a CSV, and the PDF files of a year or of a choice as a ZIP, for the accountant.',
				'de_DE' => 'Die Belege eines Jahres als CSV und die PDF-Dateien eines Jahres oder einer Auswahl als ZIP, für den Steuerberater.',
			],
		],
		'panel' => [
			'/crm#documents' => [
				'en_US' => 'The page Documents of the CRM: list, figures, settings, a document and the editor of a draft, the tab Documents of clients and projects, and five tiles of the overview.',
				'de_DE' => 'Die Seite Belege des CRM: Liste, Zahlen, Einstellungen, ein Beleg und der Editor eines Entwurfs, der Reiter Belege an Kunden und Projekten und fünf Kacheln der Übersicht.',
			],
			'crm-documents/sign' => [
				'en_US' => 'Asks an account of the client of a contract or a privacy document for a signature through Sign, sends the link once more or takes the request back.',
				'de_DE' => 'Fordert bei einem Konto des Kunden eines Vertrags oder einer Datenschutzerklärung die Unterschrift über Sign an, sendet den Link erneut oder zieht die Anfrage zurück.',
			],
			'crm-documents/restore-file' => [
				'en_US' => 'Makes the file of a finalised document again where it is gone and writes it only if it has the stored hash; the button stands on the card of the document.',
				'de_DE' => 'Erzeugt die Datei eines festgeschriebenen Belegs neu, wo sie fehlt, und schreibt sie nur mit dem gespeicherten Hash; der Knopf steht an der Karte des Belegs.',
			],
		],
		'callbacks' => [
			'/sign/signed' => [
				'en_US' => 'Writes a signature of Sign on the document that asked for it, and a line of the logbook; with the portal off nothing listens.',
				'de_DE' => 'Schreibt eine Unterschrift aus Sign auf den Beleg, der sie angefordert hat, und eine Zeile ins Logbuch; ohne Portal hört niemand zu.',
			],
			'/sign/declined' => [
				'en_US' => 'Writes the decline of a signature of Sign on the document that asked for it, and a line of the logbook.',
				'de_DE' => 'Schreibt die Ablehnung einer Unterschrift aus Sign auf den Beleg, der sie angefordert hat, und eine Zeile ins Logbuch.',
			],
			'/sign/page' => [
				'en_US' => 'Draws the page of Sign as a page of the portal for the signed-in client whose account the request is for, and only when the way back leads to the portal.',
				'de_DE' => 'Zeichnet die Seite von Sign als Seite des Portals für den angemeldeten Kunden, dessen Konto die Anfrage gilt, und nur, wenn der Rückweg ins Portal führt.',
			],
			'/pdf/template/uses' => [
				'en_US' => 'Answers which templates of Pdf documents name, so that a template that a document names is not deleted.',
				'de_DE' => 'Antwortet, welche Vorlagen aus PDF Belege nennen, damit eine Vorlage, die ein Beleg nennt, nicht gelöscht wird.',
			],
			'/pdf/vocabulary' => [
				'en_US' => 'Answers the tokens, the slots and the sample values a template of a document may use.',
				'de_DE' => 'Antwortet mit den Platzhaltern, den Slots und den Beispielwerten, die eine Vorlage eines Belegs nutzen darf.',
			],
			'/crm/overview' => [
				'en_US' => 'Adds the books at a glance, the latest documents and what needs the owner to the first screen of the CRM.',
				'de_DE' => 'Fügt dem ersten Bildschirm des CRM die Bücher auf einen Blick, die letzten Belege und das, was den Inhaber braucht, hinzu.',
			],
			'/crm/client/view' => [
				'en_US' => 'Adds what the client still owes - the open invoices, what is asked for of them with the credit notes taken off, and how many are overdue - to the card of the client.',
				'de_DE' => 'Fügt der Karte des Kunden hinzu, was er noch schuldet: die offenen Rechnungen, was davon verlangt wird (die Stornorechnungen abgezogen) und wie viele überfällig sind.',
			],
			'/crm/clients/view' => [
				'en_US' => 'Adds the same to every row of the list of the clients, in one question.',
				'de_DE' => 'Fügt dasselbe jeder Zeile der Kundenliste hinzu, in einer einzigen Frage.',
			],
			'/crm/project/holds' => [
				'en_US' => 'Says that documents name a project, so that the project is neither deleted nor given to another client.',
				'de_DE' => 'Meldet, dass Belege ein Projekt nennen, damit das Projekt weder gelöscht noch einem anderen Kunden gegeben wird.',
			],
			'/crm/project/withheld' => [
				'en_US' => 'Says that the files of a project are held back from its client while an offer of the project that is released to the client can still be ordered; with the portal off nothing is held.',
				'de_DE' => 'Meldet, dass die Dateien eines Projekts seinem Kunden zurückgehalten werden, solange ein dem Kunden freigegebenes Angebot des Projekts noch bestellt werden kann; ohne Portal wird nichts gehalten.',
			],
			'/crm/project/figures' => [
				'en_US' => 'Adds the number of documents and of open offers to the rows of the list of projects.',
				'de_DE' => 'Fügt den Zeilen der Projektliste die Zahl der Belege und der offenen Angebote hinzu.',
			],
			'/crm/settings/view' => [
				'en_US' => 'Adds the numbers the sequences give next and the templates of Pdf by tag to the view of the settings.',
				'de_DE' => 'Fügt der Ansicht der Einstellungen die Nummern, die die Nummernkreise als nächste geben, und die Vorlagen aus PDF nach Tag hinzu.',
			],
			'/crm/settings/save' => [
				'en_US' => 'Takes the VAT rates written in percent as the rates the settings keep, or refuses the post.',
				'de_DE' => 'Nimmt die in Prozent geschriebenen Steuersätze als die Sätze, die die Einstellungen führen, oder lehnt den Post ab.',
			],
			'/crm/element/start' => [
				'en_US' => 'Starts a new item with the highest rate of the settings and leaves the rate out for a small business.',
				'de_DE' => 'Beginnt eine neue Position mit dem höchsten Satz der Einstellungen und lässt den Satz bei einem Kleinunternehmen aus.',
			],
		],
		'install' => [
			'templates/pdf/crm-documents-address.tpl' => [
				'en_US' => 'Ten fragments of the PDF of a document (address, lines, totals and their rows), add-only: the project may change them.',
				'de_DE' => 'Zehn Bausteine des PDF eines Belegs (Anschrift, Positionen, Summen und ihre Zeilen), nur ergänzend: Das Projekt darf sie ändern.',
			],
			'crm-items' => [
				'en_US' => 'The element type of the items a line of a document is filled from, with a price, a rate and a unit code, add-only.',
				'de_DE' => 'Der Elementtyp der Positionen, aus denen eine Zeile eines Belegs gefüllt wird, mit Preis, Satz und Einheitencode, nur ergänzend.',
			],
			'install/pdf-<locale>.php' => [
				'en_US' => 'The templates, text blocks and layout of the six kinds of document that the status line mends into Pdf, in the native language of the site, add-only.',
				'de_DE' => 'Die Vorlagen, Textbausteine und das Layout der sechs Belegarten, die die Statuszeile in PDF einrichtet, in der Muttersprache der Website, nur ergänzend.',
			],
			'text/<locale>.php' => [
				'en_US' => 'The words the PDF of a document says (titles, table heads, sentences of the terms), in the Text panel, where the project keeps them.',
				'de_DE' => 'Die Worte, die das PDF eines Belegs sagt (Titel, Tabellenköpfe, Sätze der Zahlungsbedingungen), im Panel Texte, wo das Projekt sie pflegt.',
			],
			'/data/crm/pdf' => [
				'en_US' => 'The PDF files and electronic invoices below a folder for each year, written once and never replaced; the daily backup carries them.',
				'de_DE' => 'Die PDF-Dateien und E-Rechnungen unter einem Ordner je Jahr, einmal geschrieben und nie ersetzt; die tägliche Sicherung trägt sie.',
			],
		],
	],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	// xmlwriter writes the electronic invoice; the ZIP of the export needs zip, which the export asks for itself, so that a server without it still runs the feature
	'php'					=> [ 'ext' => [ 'pdo_sqlite', 'sqlite3', 'xmlwriter' ] ],
	'requires'		=> [ 'crm', 'pdf' ],
	// The PDF files and the electronic invoices of the documents: the database that names them is in the backup of the core, and the files are what its rows point at
	'data'				=> [ '/data/crm/pdf' ],
	'answers'		=> [ '/nino/admin/restore' ],
	'settings'		=> [],
];
