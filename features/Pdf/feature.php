<?php
// The class is not declared: features/Pdf/ can only serve \Nino\Modules\Pdf
return [
	'key'					=> 'pdf',
	'name'				=> [ 'en_US' => 'PDF', 'de_DE' => 'PDF' ],
	'description'	=> [
		'en_US' => 'A PDF builder that needs no outside PDF library. The owner sets up the layout once – paper, margins, font, header and footer with page numbers, a logo and a signature – and keeps a library of text blocks and templates built from them. render() turns a template and the data of the calling feature into the bytes of a PDF, the same bytes every time, and templates(), fields(), inputs(), tags() and layout() tell that feature what it can offer; every PDF is styled by CSS rules the owner can override property by property, and install() adds templates, text blocks and layout texts to a project without changing what\'s already there. A package with a screen of its own builds on the writers of Store, the four views of View, preview(), uses(), vocabulary() and editorAddress().',
		'de_DE' => 'Ein PDF-Baukasten ohne fremde PDF-Bibliothek: Der Inhaber richtet das Layout einmal ein – Papier, Ränder, Schrift, Kopf- und Fußbereich mit Seitenzahlen, Logo und Unterschrift – und pflegt eine Bibliothek aus Textbausteinen und daraus gebauten Vorlagen. render() erzeugt aus einer Vorlage und den Daten des aufrufenden Features die Bytes eines PDFs, jedes Mal genau dieselben; templates(), fields(), inputs(), tags() und layout() sagen diesem Feature, was es anbieten kann. Jedes PDF wird nach CSS-Regeln gestaltet, die der Inhaber je Eigenschaft überschreiben kann, und install() legt Vorlagen, Textbausteine und Layout-Texte in einem Projekt an, ohne Vorhandenes zu ändern. Ein Paket mit eigenem Bildschirm baut auf den Schreibfunktionen von Store, den vier Ansichten von View, preview(), uses(), vocabulary() und editorAddress() auf.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [],
		'panel' => [
			'PDF' => [
				'en_US' => 'Four tabs (Layout, Images, Text blocks and Templates) plus the Settings tab with the project\'s tags; everything the panel stores is kept below data/pdf and is part of every backup.',
				'de_DE' => 'Vier Reiter (Layout, Bilder, Textbausteine und Vorlagen) und der Reiter „Einstellungen“ mit den Tags des Projekts; alles, was das Panel speichert, liegt unter data/pdf und ist in jedem Backup.',
			],
			'Layout' => [
				'en_US' => 'Sets the paper (A4 or US Letter), the four margins in millimeters, the font and base size, the header and footer as HTML, and the design as CSS.',
				'de_DE' => 'Legt Papier (A4 oder US Letter), die vier Ränder in Millimetern, Schrift und Grundgröße, Kopf- und Fußbereich als HTML und das Design als CSS fest.',
			],
			'Pictures' => [
				'en_US' => 'The Images tab holds the logo and the owner\'s signature, each a PNG or JPEG of at most 4000 × 4000 pixels, saved or deleted right away.',
				'de_DE' => 'Im Reiter „Bilder“ liegen Logo und Unterschrift des Inhabers, je ein PNG oder JPEG bis 4000 × 4000 Pixel, die sofort gespeichert oder gelöscht werden.',
			],
			'Paper' => [
				'en_US' => 'Changing the paper is refused while a template\'s signature field would lie outside the new page; the answer names those templates.',
				'de_DE' => 'Das Papier lässt sich nicht wechseln, solange ein Unterschriftsfeld einer Vorlage auf dem neuen Papier außerhalb der Seite läge; die Meldung nennt diese Vorlagen.',
			],
			'Text blocks' => [
				'en_US' => 'A directory of the texts that templates use by reference, one record each; a change to a text block applies to every template using it, and a text block in use can\'t be deleted.',
				'de_DE' => 'Ein Verzeichnis der Texte, auf die Vorlagen verweisen; eine Änderung am Textbaustein gilt für jede Vorlage, die ihn verwendet, und ein verwendeter Textbaustein lässt sich nicht löschen.',
			],
			'Cleaning' => [
				'en_US' => 'The HTML of a block, the header, the footer and a slot is cleaned against the feature\'s own list of tags and attributes; any other tag is replaced by its text.',
				'de_DE' => 'Das HTML von Textbausteinen, Kopf- und Fußbereich und den Bereichen wird nach der Liste des Features bereinigt; andere Tags werden durch ihren Text ersetzt.',
			],
			'Font size in a text' => [
				'en_US' => 'A p, div, heading, cell, li or span accepts style="font-size: ..." in pt, px, mm, em, rem or percent between 0.5 and 72 pt; any other value is dropped when the text is saved.',
				'de_DE' => 'p, div, Überschriften, Zellen, li und span akzeptieren style="font-size: ..." in pt, px, mm, em, rem oder Prozent zwischen 0,5 und 72 pt; jeder andere Wert fällt beim Speichern weg.',
			],
			'Ground and margin in a text' => [
				'en_US' => 'A td, th or tr accepts style="background:#rrggbb", and a p or div accepts style="margin:..." with one to four lengths up to 200 mm; anything else is dropped when the text is saved.',
				'de_DE' => 'td, th und tr akzeptieren style="background:#rrggbb", p und div akzeptieren style="margin:..." mit ein bis vier Längen bis 200 mm; alles andere fällt beim Speichern weg.',
			],
			'Templates' => [
				'en_US' => 'A directory with search, the tag as category, New, Duplicate and Delete, and the editor of a template: a name, a key, an optional tag from the project\'s list and up to 60 blocks in order.',
				'de_DE' => 'Ein Verzeichnis mit Suche, dem Tag als Kategorie, Neu, Duplizieren und Löschen, dazu der Editor einer Vorlage: Name, Schlüssel, optional ein Tag des Projekts und bis zu 60 Blöcke in ihrer Reihenfolge.',
			],
			'Blocks of a template' => [
				'en_US' => 'A block is a text from the library or a custom text, a slot for HTML from the calling feature, an input for free text, a signature field at a position in millimeters, or a page break.',
				'de_DE' => 'Ein Block ist ein Text aus der Bibliothek, ein eigener Text, ein Bereich für HTML des aufrufenden Features, ein Eingabefeld, ein Unterschriftsfeld an einer Position in mm oder ein Seitenumbruch.',
			],
			'Preview' => [
				'en_US' => 'Renders what\'s in the editor, saved or not, with sample data and shows it with a download link; nothing is stored.',
				'de_DE' => 'Erzeugt den Inhalt des Editors, gespeichert oder nicht, mit Beispieldaten und zeigt ihn mit einem Link zum Herunterladen; gespeichert wird dabei nichts.',
			],
			'Placeholders' => [
				'en_US' => 'A text can contain [[page]] and [[pages]] in the header and footer, a key such as [[/customer/name]] or a name such as [[a.b]]; a key without a value is removed.',
				'de_DE' => 'Ein Text kann [[page]] und [[pages]] in Kopf- und Fußbereich, einen Schlüssel wie [[/customer/name]] oder einen Namen wie [[a.b]] enthalten; ein Schlüssel ohne Wert fällt weg.',
			],
			'Design' => [
				'en_US' => 'Every PDF is styled by CSS rules: the feature\'s own are read-only, the owner\'s override them property by property, and anything unknown is rejected with its line number.',
				'de_DE' => 'Jedes PDF wird mit CSS-Regeln gestaltet: Die des Features sind nur lesbar, die des Inhabers überschreiben sie je Eigenschaft, und Unbekanntes wird mit Zeilenangabe abgelehnt.',
			],
			'Design selectors' => [
				'en_US' => 'The design reads body, h1 to h3, p, li, ul, ol, table, th, td, hr, a, odd and even table rows, and the classes .address, .header, .footer and .signature.',
				'de_DE' => 'Das Design kennt body, h1 bis h3, p, li, ul, ol, table, th, td, hr, a, gerade und ungerade Tabellenzeilen sowie die Klassen .address, .header, .footer und .signature.',
			],
			'Design properties' => [
				'en_US' => 'The design reads font-family, font-size, font-weight, font-style, color, line-height, text-align, background, text-decoration, margin, padding, border-top and border-bottom wherever they apply.',
				'de_DE' => 'Das Design kennt font-family, font-size, font-weight, font-style, color, line-height, text-align, background, text-decoration, margin, padding, border-top und border-bottom, jeweils wo sie wirken.',
			],
			'Fonts' => [
				'en_US' => 'TrueType files named <Family>-<Style>.ttf in the folder private/pdf-fonts, such as Satoshi-Regular.ttf, add the family to the font list and to font-family; each family needs its Regular file.',
				'de_DE' => 'TrueType-Dateien namens <Familie>-<Schnitt>.ttf in private/pdf-fonts, etwa Satoshi-Regular.ttf, ergänzen die Schriftauswahl und font-family um ihre Familie; jede Familie braucht eine Regular-Datei.',
			],
			'Font limits' => [
				'en_US' => 'Text is set in the WinAnsi code page, so a character outside it becomes a question mark; every PDF embeds the whole TrueType file, at most 2 MB each, without subsetting.',
				'de_DE' => 'Text wird in der Codepage WinAnsi gesetzt, ein Zeichen außerhalb davon wird zum Fragezeichen; jedes PDF bettet die ganze TrueType-Datei ein, je höchstens 2 MB, ohne Subsetting.',
			],
			'Settings' => [
				'en_US' => 'The Settings tab lists the template tags, one per line; a template doesn\'t need one, and there are none until the project sets them.',
				'de_DE' => 'Im Reiter „Einstellungen“ stehen die Tags der Vorlagen, eines pro Zeile; eine Vorlage braucht keines, und es gibt keine, bis das Projekt welche festlegt.',
			],
		],
		'callbacks' => [
			'/pdf/template/uses' => [
				'en_US' => 'Asked of each listener by uses() before every template deletion; a listener answers with template key, package and count, and a count above zero or an invalid answer keeps the template.',
				'de_DE' => 'Fragt uses() vor jedem Löschen einer Vorlage bei jedem Listener ab; er antwortet mit Schlüssel, Paket und Anzahl, und eine Anzahl über null oder eine ungültige Antwort verhindert das Löschen.',
			],
			'/pdf/vocabulary' => [
				'en_US' => 'Asked of each listener by vocabulary() for the placeholder groups, slots and sample data the templates of a calling feature can use; anything invalid in an answer is left out, the rest is kept.',
				'de_DE' => 'Wird von vocabulary() bei jedem Listener nach Platzhaltergruppen, Bereichen und Beispieldaten abgefragt, die die Vorlagen eines Features verwenden dürfen; Ungültiges fällt weg, der Rest bleibt.',
			],
			'/pdf/editor' => [
				'en_US' => 'Asked of each listener by editorAddress() where the editor of a template or block is: a path or hash of the site, and whether it opens inside the screen that asked.',
				'de_DE' => 'Wird von editorAddress() bei jedem Listener abgefragt: wo der Editor einer Vorlage oder eines Textbausteins liegt, als Pfad oder Hash der Website, und ob er im anfragenden Bildschirm öffnet.',
			],
			'/nino/http/output' => [
				'en_US' => 'Adds one source to the frame-src of workbench responses so they can embed a blob: address and the preview shows; pages of the site keep their policy.',
				'de_DE' => 'Ergänzt das frame-src der Antworten der Workbench um eine Quelle, damit sie eine blob:-Adresse einbetten und die Vorschau erscheint; Seiten der Website behalten ihre Policy.',
			],
		],
		'install' => [],
	],
	'category'		=> 'content',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	// gd decodes a picture that is no JPEG, dom reads the HTML of a document, zlib compresses every stream of the file and
	// iconv writes the text in the code page of the fonts; mbstring, which the kernel names, is not named again
	'php'					=> [ 'ext' => [ 'gd', 'dom', 'iconv', 'zlib' ] ],
	'requires'		=> [],
	// The layout, the blocks, the templates and the two pictures, and the numbers read from the owner's fonts
	'data'				=> [ '/data/pdf', '/data/pdf-fonts' ],
	'settings'		=> [
		'tags' => [
			'type'		=> 'lines',
			'label'		=> [ 'en_US' => 'Template tags', 'de_DE' => 'Tags der Vorlagen' ],
			'hint'		=> [
				'en_US' => 'One tag per line – lowercase letters, digits and hyphens, 2 to 40 characters, starting with a letter. Features find templates by their tag. A template keeps the tag it was saved with; if that tag is no longer on this list, the template is marked in the list of templates and can still be saved. A newly chosen tag has to be on the list.',
				'de_DE' => 'Ein Tag pro Zeile – Kleinbuchstaben, Ziffern und Bindestriche, 2 bis 40 Zeichen, am Anfang ein Buchstabe. Über das Tag finden Features die passenden Vorlagen. Eine Vorlage behält das Tag, mit dem sie gespeichert wurde; steht es nicht mehr in dieser Liste, wird die Vorlage in der Liste der Vorlagen markiert und lässt sich weiter speichern. Ein neu gewähltes Tag muss in der Liste stehen.',
			],
			'default'	=> [],
		],
	],
];
