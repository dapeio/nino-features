<?php
// The class is not declared: features/Builder/ can only serve \Nino\Modules\Builder
return [
	'key'					=> 'builder',
	'name'				=> [ 'en_US' => 'Builder', 'de_DE' => 'Builder' ],
	'description'	=> [
		'en_US' => 'Builder shows a page of the site as a row of blocks. A text is clicked and written where it stands, and a picture is changed there, in the blocks that are on the page; whoever may design puts blocks together into the page - puts them in, moves, copies and removes them -, opens a block as a tree of components with their properties, chooses where each content comes from, keeps a block as a block of the project and makes, copies and deletes pages. Nothing is written before Save, which keeps the template, the texts and the picture slots together and the state before it as the last state.',
		'de_DE' => 'Der Builder zeigt eine Seite der Website als Folge von Blocks. Ein Text wird dort angeklickt und geschrieben, wo er steht, und ein Bild dort getauscht, in den Blocks, die auf der Seite sind; wer gestalten darf, setzt die Seite aus Blocks zusammen - fügt Blocks ein, verschiebt, kopiert und entfernt sie -, öffnet einen Block als Baum aus Komponenten mit ihren Eigenschaften, wählt, woher jeder Inhalt kommt, legt einen Block als Block des Projekts ab und macht, kopiert und löscht Seiten. Vor dem Speichern wird nichts geschrieben; es hält Vorlage, Texte und Bildplätze zusammen und behält den Stand davor als letzten Stand.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [
			'page-<name>.tpl' => [
				'en_US' => 'The template of a page is read as a row of blocks, each a call on its top level; free markup and calls without a schema stand as locked blocks.',
				'de_DE' => 'Die Vorlage einer Seite wird als Folge von Blocks gelesen, je ein Aufruf auf oberster Ebene; freies HTML und Aufrufe ohne Schema stehen als gesperrte Blocks da.',
			],
			'frame-header.tpl' => [
				'en_US' => 'The header and the footer stand in every page as two quiet rows; the tab Header/footer makes, writes, renames and deletes them for whoever designs.',
				'de_DE' => 'Kopfbereich und Fußbereich stehen in jeder Seite als zwei leise Zeilen; der Reiter Kopf-/Fußbereich legt sie an, schreibt, benennt um und löscht sie für alle, die gestalten.',
			],
		],
		'routes' => [
			'?nino-preview=<token>' => [
				'en_US' => 'Any page of the site, asked with the token of a draft by the session that holds it, shows the draft with its blocks marked while the token lasts.',
				'de_DE' => 'Jede Seite der Website, mit dem Token eines Entwurfs von der Sitzung aufgerufen, die ihn hält, zeigt den Entwurf mit markierten Blocks, solange das Token gilt.',
			],
			'/_admin/builder/blockuses' => [
				'en_US' => 'Counts for each block and variant the pages, headers and footers whose roots carry its marks, their last state too, for whoever builds.',
				'de_DE' => 'Zählt je Block und Variante die Seiten, Kopf- und Fußbereiche, deren Wurzeln seine Marken tragen, auch ihren letzten Stand, für alle, die bauen.',
			],
			'?nino-preview=<token> (tile)' => [
				'en_US' => 'The same query with the token of a tile draws one block alone on a bare page, small and without scripts, for the picture of the block in the dialog Insert block.',
				'de_DE' => 'Dieselbe Abfrage mit dem Token einer Kachel zeichnet einen Block allein auf einer nackten Seite, klein und ohne Skripte, für das Bild des Blocks im Dialog Block einfügen.',
			],
		],
		'panel' => [
			'Builder' => [
				'en_US' => 'The screen for the pages: the table with its search and a page with its outline, where whoever builds has a bar on each block to move, copy and remove it; the right is /_admin/builder/manage.',
				'de_DE' => 'Der Bildschirm für die Seiten: die Tabelle mit Suche und je Seite die Gliederung; wer baut, hat an jedem Block eine Leiste (Verschieben, Kopieren, Löschen); das Recht: /_admin/builder/manage.',
			],
			'Advanced' => [
				'en_US' => 'On a block of the page: the tree of its components, which are put in, moved and taken out where the register allows, and the properties of each in the lightbox.',
				'de_DE' => 'An einem Block der Seite: der Baum seiner Komponenten, die eingefügt, verschoben und entfernt werden, wo das Register es erlaubt, und die Eigenschaften jeder in der Lightbox.',
			],
			'Properties' => [
				'en_US' => 'The pencil at a component and a row of the tree open its properties in one lightbox: the source, the content, how it looks and the advanced part, the last two for whoever designs.',
				'de_DE' => 'Der Stift an einer Komponente und eine Zeile des Baums öffnen ihre Eigenschaften in einer Lightbox: Quelle, Inhalt, Aussehen und Erweitert (die Kennung), die letzten beiden für alle, die gestalten.',
			],
			'/_admin/builder/*' => [
				'en_US' => 'The door /_admin/builder/manage allows texts, pictures and link targets; build/* also pages and blocks, design/* also designing, header and footer; html needs design/* and the right develop.',
				'de_DE' => 'Die Tür /_admin/builder/manage erlaubt Texte, Bilder und Linkziele; build/* auch Seiten und Blocks, design/* auch Gestalten, Kopf- und Fußbereich; html braucht design/* und das Recht develop.',
			],
			'Header/footer' => [
				'en_US' => 'The tab for the header and the footer: a table with search, New, Choose, Rename and Delete for whoever designs, Edit for one with a block, Save as block for one made of a block, and a note below.',
				'de_DE' => 'Der Reiter für Kopf- und Fußbereich: Tabelle mit Suche, Neu, Auswählen, Umbenennen, Löschen; Bearbeiten bei einem Bereich mit Block, Als Block sichern bei einem aus einem Block; ein Hinweis darunter.',
			],
			'Variant' => [
				'en_US' => 'A block with variants is one tile of the insert dialog; a section carries block and variant as marks; its bar shows and changes them for whoever builds, its look too for whoever designs.',
				'de_DE' => 'Ein Block mit Varianten ist eine Kachel des Einfügen-Dialogs; ein Abschnitt trägt Block und Variante als Marken; die Leiste wechselt sie für alle, die bauen, das Aussehen für alle, die gestalten.',
			],
			'Source' => [
				'en_US' => 'Where the text, the address or the picture of a component comes from: a text that is there or a new one, a fixed text, a page, an address, a picture slot or a field of the element of a loop.',
				'de_DE' => 'Woher Text, Adresse oder Bild einer Komponente kommen: ein Text, der da ist, oder ein neuer, ein fester Text, eine Seite, eine Adresse, ein Bildplatz oder ein Feld des Elements einer Schleife.',
			],
			'Keep as block …' => [
				'en_US' => 'In the lightbox of the block, where a feature answers /builder/keep for the account: the block is kept as a block of the working theme and the page stays as it is.',
				'de_DE' => 'In der Lightbox des Blocks, wo ein Feature /builder/keep für das Konto beantwortet: der Block wird als Block des Arbeits-Themes abgelegt, die Seite bleibt, wie sie ist.',
			],
			'New page …' => [
				'en_US' => 'In the view #builder/builder/@new, for whoever builds and may write routes: names, addresses, menus and a first block make the template, routes, menu entry and words in one step.',
				'de_DE' => 'In der Ansicht #builder/builder/@new, für alle, die bauen und Routen schreiben dürfen: Namen, Adressen, Menüs und ein erster Block machen Vorlage, Routen, Menüeintrag und Texte in einem Schritt.',
			],
			'Duplicate (row)' => [
				'en_US' => 'In a row of the table, for the same accounts: the view #builder/builder/@new/<page> makes a copy of the page with its texts and pictures, from names and addresses that are free.',
				'de_DE' => 'In einer Zeile der Tabelle, für dieselben Konten: die Ansicht #builder/builder/@new/<Seite> macht eine Kopie der Seite mit ihren Texten und Bildern, aus freien Namen und Adressen.',
			],
			'Delete (row)' => [
				'en_US' => 'In a row of the table, for the same accounts: one question names the page, the texts that stay because others read them and the pages that link to it, and a yes takes the page away whole.',
				'de_DE' => 'In einer Zeile der Tabelle, für dieselben Konten: eine Rückfrage nennt die Seite, die Texte, die bleiben, weil andere sie lesen, und die Seiten, die auf sie verweisen; ein Ja nimmt die Seite ganz weg.',
			],
			'+ Insert block' => [
				'en_US' => 'Between the blocks, at the end of the page and in the outline: a dialog of the available blocks by category, each drawn in the active theme, put in as a draft until Save.',
				'de_DE' => 'Zwischen den Blocks, am Ende der Seite und in der Gliederung: ein Dialog der verfügbaren Blocks nach Kategorie, jeder im aktiven Theme gezeichnet, bis zum Speichern nur ein Entwurf.',
			],
		],
		'callbacks' => [
			'/builder/keep' => [
				'en_US' => 'A feature that keeps blocks answers it: with check set it says whether the account may keep one, without it it writes the block of the request with Builder\\Admin::adopt() and answers the request.',
				'de_DE' => 'Ein Feature, das Blocks sichert, beantwortet ihn: mit check sagt es, ob das Konto einen sichern darf, ohne check schreibt es den Block der Anfrage mit Builder\\Admin::adopt() und beantwortet sie.',
			],
			'/theme/uses' => [
				'en_US' => 'Answers what the pages name: the blocks, variants and looks they write and the calls with no look, each with how many and in which templates; the activated theme says which it lacks.',
				'de_DE' => 'Beantwortet, was die Seiten nennen: die Blocks, Varianten und Stile, die sie schreiben, und die Aufrufe ohne Stil, je mit der Zahl und den Vorlagen; das aktivierte Theme sagt, welche ihm fehlen.',
			],
			'/nino/pages/removed' => [
				'en_US' => 'When the kernel has removed a page, the Builder takes away what it kept of it: the last state and the drafts of its previews.',
				'de_DE' => 'Hat der Kernel eine Seite entfernt, nimmt der Builder weg, was er von ihr hielt: den letzten Stand und die Entwürfe ihrer Vorschauen.',
			],
		],
		'install' => [
			'blocks/<key>/' => [
				'en_US' => 'The blocks of the project, one folder each with block.json, block.tpl and text/<language>.json, read by the kernel like every block; Keep as block writes to the working theme, not here.',
				'de_DE' => 'Die Blocks des Projekts, je ein Ordner mit block.json, block.tpl und text/<Sprache>.json, vom Kernel wie jeder Block gelesen; „Als Block sichern“ schreibt ins Arbeits-Theme, nicht hierher.',
			],
			'data/builder/' => [
				'en_US' => 'The last state of each page that was saved, one step back, which the backup carries, an update does not change and the removal of the page takes away.',
				'de_DE' => 'Der letzte Stand jeder gespeicherten Seite, einen Schritt zurück, den das Backup mitnimmt, ein Update nicht ändert und das Entfernen der Seite wegnimmt.',
			],
		],
	],
	'category'		=> 'ui',
	'version'			=> '1.1.0',
	'nino'				=> '^2.0',					// the kernel with the draft of a preview, the trace of the drawing, the words put in one step and the bars of the workbench
	'php'					=> [],
	'requires'		=> [ 'basis' ],
	'data'				=> [ '/data/builder' ],
	// How the block under the pointer shows in the page: "frame" draws a frame of the accent colour round it and leaves the others as they are, "fade" leaves it as it is and
	// draws the others at four fifths of their strength
	'settings'		=> [
		'dim' => [
			'type'		=> 'select',
			'label'		=> [ 'en_US' => 'Show the block under the pointer', 'de_DE' => 'Block unter dem Zeiger zeigen' ],
			'hint'		=> [
				'en_US' => 'How the page of the Builder tells which block the pointer or the keyboard is on.',
				'de_DE' => 'Wie die Seite im Builder zeigt, auf welchem Block der Zeiger oder die Tastatur steht.',
			],
			'options'	=> [
				'frame'	=> [ 'en_US' => 'Frame round the block', 'de_DE' => 'Rahmen um den Block' ],
				'fade'	=> [ 'en_US' => 'Fade the other blocks', 'de_DE' => 'Andere Blocks abdunkeln' ],
			],
			'default'	=> 'frame',
		],
	],
	'assets'			=> [],
];
