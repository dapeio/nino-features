<?php
// The class is not declared here: features/CrmDocuments/ can only serve \Nino\Modules\CrmDocuments
return [
	'key'					=> 'crm-documents',
	'name'				=> [ 'en_US' => 'CRM documents', 'de_DE' => 'CRM-Belege' ],
	'description'	=> [
		'en_US' => 'The documents of the CRM: offers, invoices and credit notes with line items, totals in cents and gapless numbers, plus contracts, privacy documents and information sheets without an amount. A document stays a draft until you finalize it; from then on it has its number, a frozen copy of the client and a PDF file that is written once and never replaced, and nothing in the feature changes or deletes it. The kernel\'s test phase deletes the documents and the document files; removing the data of a removed package drops the tables, while the files stay in their folder. The feature adds the invoice settings, electronic invoices for business clients and the export for the accountant; deleting a client deletes its drafts, and finalized documents prevent the deletion.',
		'de_DE' => 'Die Belege des CRM: Angebote, Rechnungen und Stornorechnungen mit Positionen, Summen in Cent und lückenlosen Nummern, dazu Verträge, Datenschutzdokumente und Informationsblätter ohne Betrag. Ein Beleg bleibt ein Entwurf, bis Du ihn festschreibst; danach hat er seine Nummer, eine eingefrorene Kopie des Kunden und eine PDF-Datei, die einmal geschrieben und nie ersetzt wird, und kein Vorgang des Features ändert oder löscht ihn. Die Testphase des Kernels löscht die Belege und ihre Dateien; werden die Daten eines entfernten Pakets gelöscht, verschwinden die Tabellen, die Dateien bleiben in ihrem Ordner. Das Feature ergänzt die Rechnungseinstellungen, die E-Rechnung für Firmenkunden und den Export für den Steuerberater; wird ein Kunde gelöscht, werden seine Entwürfe mit gelöscht, und festgeschriebene Belege verhindern das Löschen.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [
			'[[first]], [[more]], [[text]], [[rows]], [[pos]], [[title]], [[qty]], [[price]], [[amount]]' => [
				'en_US' => 'Where the slots of a PDF (address, line items, totals) go in the template parts below templates/pdf; the feature fills and escapes them in one pass; the words around them are project texts.',
				'de_DE' => 'Die Stellen der Bereiche eines PDF (Anschrift, Positionen, Summen) in den Vorlagenteilen unter templates/pdf; das Feature füllt sie maskiert in einem Durchgang, ringsum stehen Projekttexte.',
			],
		],
		'routes' => [
			'/.crm/pdf/*' => [
				'en_US' => 'The PDF file of a finalized document by its ID, for the owner only, as a download or inline, checked against its stored hash.',
				'de_DE' => 'Die PDF-Datei eines festgeschriebenen Belegs nach seiner ID, nur für den Inhaber, als Download oder im Browser, geprüft gegen den gespeicherten Hash.',
			],
			'/.crm/xml/*' => [
				'en_US' => 'The electronic invoice of a finalized invoice or credit note by its ID, for the owner only, as a download, checked against its stored hash.',
				'de_DE' => 'Die E-Rechnung einer festgeschriebenen Rechnung oder Stornorechnung nach ihrer ID, nur für den Inhaber, als Download, geprüft gegen den gespeicherten Hash.',
			],
			'/portal/documents' => [
				'en_US' => 'The portal page where clients read the documents released to them, download them, accept or decline an offer and report a payment; with the portal off it returns a 404.',
				'de_DE' => 'Die Portalseite, auf der Kunden ihre freigegebenen Belege lesen und herunterladen, ein Angebot annehmen oder ablehnen und eine Zahlung melden; ohne Portal gibt sie 404 zurück.',
			],
			'/.crm/documents/pdf/*' => [
				'en_US' => 'The PDF file of a released document by its ID, for the client it belongs to, on the portal host; any other request gets a 404.',
				'de_DE' => 'Die PDF-Datei eines freigegebenen Belegs nach seiner ID, für den Kunden, dem er gehört, auf dem Host des Portals; jede andere Anfrage bekommt 404.',
			],
			'/.crm/documents/xml/*' => [
				'en_US' => 'The electronic invoice of a released invoice or credit note by its ID, for the client it belongs to, on the portal host; any other request gets a 404.',
				'de_DE' => 'Die E-Rechnung einer freigegebenen Rechnung oder Stornorechnung nach ihrer ID, für den Kunden, dem sie gehört, auf dem Host des Portals; jede andere Anfrage bekommt 404.',
			],
			'/.crm/documents/order' => [
				'en_US' => 'A portal client orders an offer, with optional consents; checks the token, the account, the portal gate and the document, in that order.',
				'de_DE' => 'Ein Kunde beauftragt im Portal ein Angebot, mit freiwilligen Einwilligungen; geprüft werden Token, Konto, Zugang zum Portal und Beleg, in dieser Reihenfolge.',
			],
			'/.crm/documents/decline' => [
				'en_US' => 'A portal client declines an offer, optionally with a reason; checks the token, the account, the portal gate and the document, in that order.',
				'de_DE' => 'Ein Kunde lehnt im Portal ein Angebot ab, auf Wunsch mit Begründung; geprüft werden Token, Konto, Zugang zum Portal und Beleg, in dieser Reihenfolge.',
			],
			'/.crm/documents/payment' => [
				'en_US' => 'A portal client reports a payment for an open invoice; checks the token, the account, the portal gate and the document, in that order.',
				'de_DE' => 'Ein Kunde meldet im Portal eine Zahlung für eine offene Rechnung; geprüft werden Token, Konto, Zugang zum Portal und Beleg, in dieser Reihenfolge.',
			],
			'/crm/preview/*' => [
				'en_US' => 'The PDF of a draft as its template would render it right now, for the CRM account; nothing is stored and no number is used up.',
				'de_DE' => 'Das PDF eines Entwurfs, wie seine Vorlage es im Moment erzeugen würde, für das Konto des CRM; es wird nichts gespeichert und keine Nummer vergeben.',
			],
			'/crm/export/*' => [
				'en_US' => 'The documents of a year as a CSV file, and the PDF files of a year or of a selection as a ZIP file, for the accountant.',
				'de_DE' => 'Die Belege eines Jahres als CSV-Datei und die PDF-Dateien eines Jahres oder einer Auswahl als ZIP-Datei, für den Steuerberater.',
			],
		],
		'panel' => [
			'/crm#documents' => [
				'en_US' => 'The Documents page of the CRM (list, figures, settings, a single document and the draft editor), the Documents tab on clients and projects, and five tiles on the overview.',
				'de_DE' => 'Die Seite Belege des CRM (Liste, Kennzahlen, Einstellungen, ein einzelner Beleg und der Editor für Entwürfe), der Reiter Belege bei Kunden und Projekten und fünf Kacheln der Übersicht.',
			],
			'crm-documents/sign' => [
				'en_US' => 'Asks an account of the client for a signature on a contract or privacy document through Sign, sends the link again or withdraws the request.',
				'de_DE' => 'Fordert über Sign die Unterschrift eines Kundenkontos unter einen Vertrag oder ein Datenschutzdokument an, sendet den Link erneut oder zieht die Anfrage zurück.',
			],
			'crm-documents/division' => [
				'en_US' => 'Corrects the division of a finalized document that is no credit note, with the credit notes of the invoice; nothing else of the document changes, and the logbook gets a line.',
				'de_DE' => 'Korrigiert die Sparte eines festgeschriebenen Belegs, der keine Stornorechnung ist, samt den Stornorechnungen der Rechnung; sonst ändert sich nichts am Beleg, und das Logbuch bekommt eine Zeile.',
			],
			'crm-documents/restore-file' => [
				'en_US' => 'Recreates the missing file of a finalized document and writes it only if it matches the stored hash; the button is on the document card.',
				'de_DE' => 'Erzeugt die fehlende Datei eines festgeschriebenen Belegs neu und schreibt sie nur, wenn sie zum gespeicherten Hash passt; der Button steht auf der Karte des Belegs.',
			],
		],
		'callbacks' => [
			'/sign/signed' => [
				'en_US' => 'Records a signature from Sign on the document that requested it and adds a logbook entry; with the portal off nothing listens.',
				'de_DE' => 'Vermerkt eine Unterschrift aus Sign auf dem Beleg, der sie angefordert hat, und schreibt einen Eintrag ins Logbuch; ohne Portal reagiert niemand darauf.',
			],
			'/sign/declined' => [
				'en_US' => 'Records a declined signature from Sign on the document that requested it and adds a logbook entry.',
				'de_DE' => 'Vermerkt eine abgelehnte Unterschrift aus Sign auf dem Beleg, der sie angefordert hat, und schreibt einen Eintrag ins Logbuch.',
			],
			'/sign/page' => [
				'en_US' => 'Shows the Sign page as a portal page for the signed-in client the request is for, and only if the way back leads to the portal.',
				'de_DE' => 'Zeigt die Seite von Sign als Portalseite für den angemeldeten Kunden, für dessen Konto die Anfrage gilt, und nur, wenn der Rückweg ins Portal führt.',
			],
			'/pdf/template/uses' => [
				'en_US' => 'Reports which PDF templates are used by documents, so that a template in use isn\'t deleted.',
				'de_DE' => 'Meldet, welche Vorlagen aus PDF von Belegen verwendet werden, damit eine verwendete Vorlage nicht gelöscht wird.',
			],
			'/pdf/vocabulary' => [
				'en_US' => 'Lists the tokens, the slots and the sample values a document template can use.',
				'de_DE' => 'Liefert die Platzhalter, die Bereiche und die Beispielwerte, die eine Vorlage für Belege verwenden kann.',
			],
			'/crm/overview' => [
				'en_US' => 'Adds the books at a glance, the latest documents and what needs the owner\'s attention to the first screen of the CRM, narrowed to the division that is chosen.',
				'de_DE' => 'Ergänzt den ersten Bildschirm des CRM um die Buchhaltung auf einen Blick, die neuesten Belege und das, worum sich der Inhaber kümmern muss, eingegrenzt auf die gewählte Sparte.',
			],
			'/crm/client/view' => [
				'en_US' => 'Adds what the client still owes to the client card: the open invoices, the amount due after credit notes, and how many are overdue.',
				'de_DE' => 'Ergänzt die Karte des Kunden um das, was er noch schuldet: die offenen Rechnungen, den Betrag nach Abzug der Stornorechnungen und wie viele davon überfällig sind.',
			],
			'/crm/clients/view' => [
				'en_US' => 'Adds the same to every row of the client list, with a single query.',
				'de_DE' => 'Ergänzt dasselbe in jeder Zeile der Kundenliste, mit einer einzigen Abfrage.',
			],
			'/crm/project/holds' => [
				'en_US' => 'Reports that documents refer to a project, so the project is neither deleted nor moved to another client.',
				'de_DE' => 'Meldet, dass Belege auf ein Projekt verweisen, damit das Projekt weder gelöscht noch einem anderen Kunden zugeordnet wird.',
			],
			'/crm/division/holds' => [
				'en_US' => 'Reports that documents and items carry a division, so the division is not deleted while one does.',
				'de_DE' => 'Meldet, dass Belege und Artikel eine Sparte tragen, damit die Sparte nicht gelöscht wird, solange es welche gibt.',
			],
			'/crm/project/withheld' => [
				'en_US' => 'Reports that a project\'s files are withheld from its client while a released offer for the project can still be ordered; with the portal off nothing is withheld.',
				'de_DE' => 'Meldet, dass der Kunde die Dateien eines Projekts nicht sieht, solange ein für ihn freigegebenes Angebot des Projekts noch beauftragt werden kann; ohne Portal wird nichts zurückgehalten.',
			],
			'/crm/project/figures' => [
				'en_US' => 'Adds the number of documents and of open offers to the rows of the project list.',
				'de_DE' => 'Ergänzt die Zeilen der Projektliste um die Zahl der Belege und der offenen Angebote.',
			],
			'/crm/settings/view' => [
				'en_US' => 'Adds the next number of each sequence and the PDF templates by tag to the settings view.',
				'de_DE' => 'Ergänzt die Ansicht der Einstellungen um die nächste Nummer jedes Nummernkreises und die Vorlagen aus PDF nach Tag.',
			],
			'/crm/settings/save' => [
				'en_US' => 'Converts the VAT rates entered in percent into the values the settings store, or rejects the save.',
				'de_DE' => 'Wandelt die in Prozent eingegebenen Steuersätze in die Werte um, die die Einstellungen speichern, oder lehnt das Speichern ab.',
			],
			'/crm/element/check' => [
				'en_US' => 'Refuses a division of an item that no division has, with the code crm_documents_item_division; the same rule holds for writes of the type in the Elements panel.',
				'de_DE' => 'Lehnt eine Sparte eines Artikels ab, die es nicht gibt, mit dem Code crm_documents_item_division; dieselbe Regel gilt für Schreibzugriffe auf den Typ im Panel Elemente.',
			],
			'/crm/element/start' => [
				'en_US' => 'Starts a new item with the highest VAT rate from the settings, and with no rate for a small business.',
				'de_DE' => 'Legt eine neue Position mit dem höchsten Steuersatz der Einstellungen an, bei Kleinunternehmern ohne Steuersatz.',
			],
		],
		'install' => [
			'templates/pdf/crm-documents-address.tpl' => [
				'en_US' => 'Ten template parts for the PDF of a document (address, line items, totals and their rows), add-only, so the project can change them.',
				'de_DE' => 'Zehn Vorlagenteile für das PDF eines Belegs (Anschrift, Positionen, Summen und ihre Zeilen), nur ergänzend, damit das Projekt sie ändern kann.',
			],
			'templates/crm-documents-portal/*.tpl' => [
				'en_US' => 'The parts of the documents page in the portal, add-only: a project that has them keeps its own and copies changed templates by hand.',
				'de_DE' => 'Die Teile der Belegseite im Portal, nur ergänzend: ein Projekt, das sie schon hat, behält seine eigenen und kopiert geänderte Vorlagen von Hand.',
			],
			'crm-items' => [
				'en_US' => 'The element type for the items that fill a line of a document, with price, VAT rate, unit code and division, add-only.',
				'de_DE' => 'Der Elementtyp für die Artikel, aus denen eine Zeile eines Belegs gefüllt wird, mit Preis, Steuersatz, Einheitencode und Sparte, nur ergänzend.',
			],
			'install/pdf-<locale>.php' => [
				'en_US' => 'The templates, text blocks and layout of the six document types, which the status line sets up in PDF in the site\'s main language, add-only.',
				'de_DE' => 'Die Vorlagen, Textbausteine und das Layout der sechs Belegarten, die die Statuszeile in PDF einrichtet, in der Hauptsprache der Website, nur ergänzend.',
			],
			'text/<locale>.php' => [
				'en_US' => 'The words on the PDF of a document (titles, table headings, sentences of the terms) in the Texts panel, where the project maintains them.',
				'de_DE' => 'Die Wörter auf dem PDF eines Belegs (Titel, Tabellenköpfe, Sätze der Zahlungsbedingungen) im Panel Texte, wo das Projekt sie pflegt.',
			],
			'/data/crm/pdf' => [
				'en_US' => 'The PDF files and electronic invoices in one folder per year, written once and never replaced; the daily backup includes them.',
				'de_DE' => 'Die PDF-Dateien und E-Rechnungen in einem Ordner je Jahr, einmal geschrieben und nie ersetzt; das tägliche Backup enthält sie.',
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
