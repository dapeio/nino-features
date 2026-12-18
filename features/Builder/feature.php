<?php
// The class is not declared: features/Builder/ can only serve \Nino\Modules\Builder
return [
	'key'					=> 'builder',
	'name'				=> [ 'en_US' => 'Builder', 'de_DE' => 'Builder' ],
	'description'	=> [
		'en_US' => 'Builder shows a page of the site as a row of blocks. Texts are written right where they appear, and images are swapped in place. People who may design assemble the page from blocks, open a block as a tree of components with their properties, choose where each piece of content comes from, save a block to the working theme, and create, duplicate and delete pages. Nothing is saved before Save, which stores the template, texts and image slots together and keeps the previous state as a backup.',
		'de_DE' => 'Der Builder zeigt eine Seite der Website als Folge von Blocks. Texte werden direkt dort geschrieben, wo sie stehen, und Bilder an Ort und Stelle getauscht. Wer gestalten darf, setzt die Seite aus Blocks zusammen, öffnet einen Block als Baum aus Komponenten mit ihren Eigenschaften, wählt, woher jeder Inhalt kommt, speichert einen Block im Arbeits-Theme und legt Seiten an, dupliziert und löscht sie. Gespeichert wird erst mit „Speichern“: Vorlage, Texte und Bildplätze zusammen, und der Zustand davor bleibt als Sicherung erhalten.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [
			'page-<name>.tpl' => [
				'en_US' => 'The template of a page is read as a row of blocks, each a call on its top level; free markup and calls without a schema stand as locked blocks.',
				'de_DE' => 'Die Vorlage einer Seite wird als Folge von Blocks gelesen, je ein Aufruf auf oberster Ebene; freies HTML und Aufrufe ohne Schema erscheinen als gesperrte Blocks.',
			],
			'[frame /templates/frame-<side>-<word>]' => [
				'en_US' => 'A page chooses a form of the header or the footer of the theme with this call; the dialog Appearance of this page writes and removes it.',
				'de_DE' => 'Mit diesem Aufruf wählt eine Seite eine Form des Kopf- oder Fußbereichs des Themes; der Dialog „Darstellung dieser Seite“ schreibt und entfernt ihn.',
			],
			'[page look="<look>"]' => [
				'en_US' => 'On a line of its own behind the header call it chooses the look of the page; the dialog Appearance of this page writes and removes it.',
				'de_DE' => 'In einer eigenen Zeile hinter dem Kopfbereich wählt der Aufruf den Seiten-Stil; der Dialog „Darstellung dieser Seite“ schreibt und entfernt ihn.',
			],
			'mod="<word> <word>"' => [
				'en_US' => 'The dialog writes the words chosen under Adjust into this attribute, one for each axis at most, and removes the attribute when none is left; the theme gives the words their values.',
				'de_DE' => 'Der Dialog schreibt die unter „Anpassen“ gewählten Wörter in dieses Attribut, höchstens eines je Achse, und entfernt es, wenn keines übrig ist; die Werte der Wörter kommen aus dem Theme.',
			],
		],
		'routes' => [
			'?nino-preview=<token>' => [
				'en_US' => 'Any page of the site, asked with the token of a draft by the session that holds it, shows the draft with its blocks marked while the token lasts.',
				'de_DE' => 'Jede Seite der Website zeigt, mit dem Token eines Entwurfs aus dessen Sitzung aufgerufen, den Entwurf mit markierten Blocks, solange das Token gilt.',
			],
			'/_admin/builder/blockuses' => [
				'en_US' => 'Counts for each block and variant the pages whose roots carry its marks, including their last backup, for people who may build.',
				'de_DE' => 'Zählt je Block und Variante die Seiten, deren Wurzeln seine Markierungen enthalten, auch in ihrer letzten Sicherung, für alle, die bauen dürfen.',
			],
			'?nino-preview=<token> (tile)' => [
				'en_US' => 'The same query with the token of a tile shows a single block on a bare page, small and without scripts, as its thumbnail in the Insert block dialog.',
				'de_DE' => 'Dieselbe Abfrage mit dem Token einer Kachel zeigt einen einzelnen Block auf einer leeren Seite, klein und ohne Skripte, als Vorschaubild im Dialog „Block einfügen“.',
			],
		],
		'panel' => [
			'Builder' => [
				'en_US' => 'The screen for the pages: the table with its search and a page with its outline, where whoever builds has a bar on each block to move, copy and remove it; the right is /_admin/builder/manage.',
				'de_DE' => 'Der Bildschirm für die Seiten: Tabelle mit Suche und je Seite die Gliederung; wer bauen darf, hat an jedem Block eine Leiste zum Verschieben, Duplizieren und Löschen (Recht /_admin/builder/manage).',
			],
			'Advanced' => [
				'en_US' => 'On a block of the page: the tree of its components, which are put in, moved and taken out where the register allows, and the properties of each in the lightbox.',
				'de_DE' => 'An einem Block der Seite: der Baum seiner Komponenten, die sich einfügen, verschieben und entfernen lassen, wo das Register es erlaubt, und die Eigenschaften jeder Komponente in der Lightbox.',
			],
			'Properties' => [
				'en_US' => 'The pencil at a component and a row of the tree open its properties in one lightbox: the source, the content, the style and Advanced (the ID), the last two for people who may design.',
				'de_DE' => 'Der Stift an einer Komponente und eine Zeile des Baums öffnen ihre Eigenschaften in einer Lightbox: Quelle, Inhalt, Aussehen und Erweitert (die ID), die letzten beiden für alle, die gestalten dürfen.',
			],
			'Adjust' => [
				'en_US' => 'Under the style in the dialog of a component, Adjust switches the additions its theme has for it, one choice for each axis; a button, for example, takes Corners: Pill and Type: Capitals.',
				'de_DE' => 'Im Dialog einer Komponente schaltet „Anpassen“ unter dem Stil die Zusätze ihres Themes ein und aus, je Achse eine Wahl; ein Knopf bekommt so Ecken: Pille und Schrift: Großbuchstaben.',
			],
			'Adjust (not in this theme)' => [
				'en_US' => 'A word in the call that the theme doesn\'t have stays chosen and is marked (not in this theme); a component whose theme has no additions shows no Adjust section at all.',
				'de_DE' => 'Ein Wort im Aufruf, das das Theme nicht hat, bleibt gewählt und ist mit „(nicht in diesem Theme)“ markiert; hat das Theme keine Zusätze für die Komponente, fehlt „Anpassen“ ganz.',
			],
			'/_admin/builder/*' => [
				'en_US' => 'The door /_admin/builder/manage allows texts, pictures and link targets; build/* also pages and blocks, design/* also designing and the appearance of a page.',
				'de_DE' => 'Das Recht /_admin/builder/manage erlaubt Texte, Bilder und Linkziele, build/* dazu Seiten und Blocks, design/* dazu Gestaltung und die Darstellung einer Seite.',
			],
			'Appearance of this page' => [
				'en_US' => 'The dialog of the outline for people who may design: the style of the page and its header and footer, each Standard, a visible form of the theme or None; the forms are edited in the theme lab.',
				'de_DE' => 'Der Dialog der Gliederung für alle, die gestalten dürfen: Stil, Kopf- und Fußbereich der Seite, je „Standard“, eine sichtbare Form des Themes oder „Keiner“; die Formen bearbeitet das Theme-Lab.',
			],
			'Variant' => [
				'en_US' => 'A block with variants is one tile of the Insert block dialog, standard form first, hidden blocks and forms left out; a section carries block and variant as marks, and its bar changes them.',
				'de_DE' => 'Ein Block mit Varianten ist eine Kachel im Dialog „Block einfügen“, Standardform zuerst, ohne Ausgeblendetes; eine Sektion enthält Block und Variante als Markierungen, die ihre Leiste wechselt.',
			],
			'Show hidden' => [
				'en_US' => 'The right /_admin/builder/hidden offers hidden blocks, forms, header and footer forms and page styles, each marked Hidden; it gives no step, and /_admin/builder/* and /* hold it.',
				'de_DE' => 'Das Recht /_admin/builder/hidden bietet ausgeblendete Blocks, Formen, Formen von Kopf und Fuß und Seiten-Stile mit Kennzeichen an; es gibt keine Stufe, /_admin/builder/* und /* haben es.',
			],
			'Source' => [
				'en_US' => 'Where the text, the address or the image of a component comes from: an existing or new text, a fixed text, a page, an address, an image slot or a field of the element of a loop.',
				'de_DE' => 'Woher Text, Adresse oder Bild einer Komponente kommen: ein vorhandener oder neuer Text, ein fester Text, eine Seite, eine Adresse, ein Bildplatz oder ein Feld des Elements einer Schleife.',
			],
			'Fields of a collection' => [
				'en_US' => 'In the lightbox of a collection, for people who may design: each field its children read is a choice among the fields of the type, rewritten in that collection only.',
				'de_DE' => 'In der Lightbox einer Sammlung, für alle, die gestalten dürfen: Jedes Feld, das die Kinder lesen, ist eine Wahl unter den Feldern des Typs und wird nur in dieser Sammlung umgeschrieben.',
			],
			'Save as block …' => [
				'en_US' => 'In the lightbox of the block, where a feature answers /builder/keep for the account: the block is saved to the working theme and the page stays unchanged.',
				'de_DE' => 'In der Lightbox des Blocks, wenn ein Feature /builder/keep für das Konto beantwortet: Der Block wird im Arbeits-Theme gespeichert, die Seite bleibt unverändert.',
			],
			'New page …' => [
				'en_US' => 'In the view #builder/builder/@new, for people who may build and edit routes: names, addresses, menus and a first block, in its standard form, create template, routes, menu entry and texts in one step.',
				'de_DE' => 'In der Ansicht #builder/builder/@new, für alle, die bauen und Routen bearbeiten dürfen: Namen, Adressen, Menüs und ein erster Block (Standardform) ergeben Vorlage, Routen, Menü und Texte auf einmal.',
			],
			'Duplicate (row)' => [
				'en_US' => 'In a row of the table, for the same accounts: the view #builder/builder/@new/<page> creates a copy of the page with its texts and images, under free names and addresses.',
				'de_DE' => 'In einer Zeile der Tabelle, für dieselben Konten: Die Ansicht #builder/builder/@new/<Seite> legt eine Kopie der Seite mit ihren Texten und Bildern an, unter freien Namen und Adressen.',
			],
			'Delete (row)' => [
				'en_US' => 'In a row of the table, for the same accounts: the question shows the page, the texts that stay because others use them and the pages that link to it, and confirming deletes the page whole.',
				'de_DE' => 'In einer Zeile der Tabelle, für dieselben Konten: Die Rückfrage zeigt die Seite, die anderswo verwendeten Texte, die bleiben, und die verlinkenden Seiten; danach wird die Seite ganz gelöscht.',
			],
			'+ Insert block' => [
				'en_US' => 'Between the blocks, at the end of the page and in the outline: a dialog of the available blocks by category, each shown in the active theme and only a draft until Save.',
				'de_DE' => 'Zwischen den Blocks, am Ende der Seite und in der Gliederung: ein Dialog mit den verfügbaren Blocks nach Kategorie, jeder im aktiven Theme dargestellt und bis zum Speichern nur ein Entwurf.',
			],
		],
		'callbacks' => [
			'/builder/keep' => [
				'en_US' => 'A feature that saves blocks answers it: with check set it says whether the account may save one, without it it writes the block of the request with Builder\\Admin::adopt() and answers the request.',
				'de_DE' => 'Ein Feature, das Blocks speichert, beantwortet ihn: Mit check sagt es, ob das Konto einen speichern darf, ohne check schreibt es den Block der Anfrage mit Builder\\Admin::adopt() und beantwortet sie.',
			],
			'/builder/form' => [
				'en_US' => 'A feature that makes the forms of the header and the footer answers it: it names the panel and the address where the form is made, for the accounts it lets in.',
				'de_DE' => 'Ein Feature, das die Formen von Kopf- und Fußbereich erstellt, beantwortet ihn: Es nennt das Panel und die Adresse, wo die Form erstellt wird, für die Konten, die es zulässt.',
			],
			'/builder/offer' => [
				'en_US' => 'A feature may take blocks out of the dialog Insert block of a page by answering it with the entries that stay; a block that is not offered can still be put in a page.',
				'de_DE' => 'Ein Feature kann Blocks aus dem Dialog „Block einfügen“ einer Seite nehmen, indem es mit den bleibenden Einträgen antwortet; ein nicht angebotener Block lässt sich trotzdem einfügen.',
			],
			'/theme/uses' => [
				'en_US' => 'Answers what the pages use: the blocks, variants and styles they write, the calls with no style and the forms of the header and the footer they choose, each counted; the theme says which it lacks.',
				'de_DE' => 'Beantwortet, was die Seiten verwenden: Blocks, Varianten und Stile, Aufrufe ohne Stil und die gewählten Formen von Kopf- und Fußbereich, je gezählt; das aktive Theme sagt, welche ihm fehlen.',
			],
			'/nino/pages/removed' => [
				'en_US' => 'When the kernel has deleted a page, the Builder deletes what it stored for it: the last backup and the drafts of its previews.',
				'de_DE' => 'Hat der Kernel eine Seite gelöscht, löscht der Builder, was er zu ihr gespeichert hat: die letzte Sicherung und die Entwürfe ihrer Vorschauen.',
			],
		],
		'install' => [
			'blocks/<key>/' => [
				'en_US' => 'The blocks of the project, one folder each with block.json, block.tpl and text/<language>.json, read by the kernel like every block; Save as block writes to the working theme, not here.',
				'de_DE' => 'Die Blocks des Projekts, je ein Ordner mit block.json, block.tpl und text/<Sprache>.json, vom Kernel wie jeder Block gelesen; „Als Block speichern“ schreibt ins Arbeits-Theme, nicht hierher.',
			],
			'data/builder/' => [
				'en_US' => 'The last backup of each saved page, one step back: a backup archive includes it, an update leaves it alone, and deleting the page deletes it too.',
				'de_DE' => 'Die letzte Sicherung jeder gespeicherten Seite, einen Schritt zurück: Ein Backup enthält sie, ein Update ändert sie nicht, und beim Löschen der Seite wird sie mitgelöscht.',
			],
		],
	],
	'category'		=> 'content',
	'version'			=> '1.2.2',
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
