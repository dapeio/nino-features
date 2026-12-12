<?php
// The class is not declared: features/Theme/ can only serve \Nino\Modules\Theme
return [
	'key'					=> 'theme',
	'name'				=> [ 'en_US' => 'Theme', 'de_DE' => 'Theme' ],
	'description'	=> [
		'en_US' => 'Theme manages the working theme of a project: a folder with parts, looks, blocks and a stylesheet, in the form every theme has. From this folder it builds the stylesheet of the website and the list of looks the components use, and replaces both as a whole. Your own themes, installed themes or the theme that comes with the feature can become the working theme. A new website built from the components of Basis starts with a start page, a contact page and a 404 page, and with the theme Nino as its working theme.',
		'de_DE' => 'Theme verwaltet das Arbeits-Theme eines Projekts: einen Ordner mit Teilen, Stilen, Blocks und einem Stylesheet, in der Form, die jedes Theme hat. Aus diesem Ordner erstellt es das Stylesheet der Website und die Liste der Stile, die die Komponenten verwenden, und ersetzt beides als Ganzes. Eigene Themes, installierte Themes oder das mit dem Feature gelieferte Theme können zum Arbeits-Theme werden. Eine neue Website aus den Komponenten von Basis beginnt mit Startseite, Kontaktseite und 404-Seite und mit dem Theme Nino als Arbeits-Theme.',
	],
	// All six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [
			'private/data/theme/current/' => [
				'en_US' => 'The working theme as a folder of files - theme.json, theme.css, parts, looks, blocks - written file by file; files that aren\'t part of the form of a theme stay where they are.',
				'de_DE' => 'Das Arbeits-Theme als Ordner mit Dateien - theme.json, theme.css, Teile, Stile, Blocks -, Datei für Datei geschrieben; Dateien, die nicht zur Form eines Themes gehören, bleiben, wo sie sind.',
			],
			'private/assets/theme.css' => [
				'en_US' => 'The stylesheet built from the folder: the tokens the theme sets, the CSS of its parts and looks and its own CSS, with a header that contains the checksum of the rest.',
				'de_DE' => 'Das aus dem Ordner erstellte Stylesheet: die Tokens, die das Theme setzt, das CSS seiner Teile und Stile und sein eigenes CSS, mit einem Kopf, der die Prüfsumme des Rests enthält.',
			],
			'private/data/theme/live/looks.php' => [
				'en_US' => 'The looks the theme adds to each component and to the page, with their labels and the default look for calls that specify none; the components read this file, never the folder.',
				'de_DE' => 'Die Stile, die das Theme jeder Komponente und der Seite hinzufügt, mit ihren Bezeichnungen und dem Standardstil für Aufrufe ohne Stil; die Komponenten lesen diese Datei, nie den Ordner.',
			],
			'private/data/theme/live/report.php' => [
				'en_US' => 'What the last build did: when and for which stamp, the file that isn\'t a theme, parts that are inactive or were skipped, values that were left out and a stylesheet that was changed by hand.',
				'de_DE' => 'Was der letzte Build ergeben hat: wann, für welchen Stempel, die Datei, die kein Theme ist, inaktive oder übersprungene Teile, ausgelassene Werte und ein von Hand geändertes Stylesheet.',
			],
			'private/data/theme/live/frames.php' => [
				'en_US' => 'The map of the headers and footers the last build wrote: the standard of each side, each word with its block and form, and the template files the build owns.',
				'de_DE' => 'Die Karte der Kopf- und Fußbereiche des letzten Builds: Standardform jeder Seite, jedes Wort mit Block und Form und die Vorlagen, die der Build besitzt; der Hook der Frames antwortet daraus.',
			],
			'private/templates/frame-<header|footer>[-<word>].tpl' => [
				'en_US' => 'The header and the footer of the website, built from the blocks of the working theme: the standard form and every form of every block of the category; a file you wrote yourself is never overwritten.',
				'de_DE' => 'Kopf- und Fußbereich der Website, aus den Blocks des Arbeits-Themes gebaut: jede Form jedes Blocks der Kategorie; eine Datei, die Du selbst geschrieben hast, bleibt unberührt.',
			],
			'private/data/theme/own/<key>/' => [
				'en_US' => 'One of your themes, saved beside the working theme in the same form; it can become the working theme.',
				'de_DE' => 'Ein eigenes Theme, neben dem Arbeits-Theme in derselben Form gespeichert; es kann zum Arbeits-Theme werden.',
			],
			'private/data/theme/states/<time>-<n>/' => [
				'en_US' => 'A theme backup made before every change that is hard to undo: the working theme, the Design values and a note of when, why and by whom; the ten most recent are kept, more after a failed change.',
				'de_DE' => 'Eine Sicherung vor jeder Änderung, die sich nicht einfach zurücknehmen lässt: das Arbeits-Theme, die Werte von Design und wann, wofür und von wem; die zehn neuesten bleiben, nach einem Fehler mehr.',
			],
			'private/data/theme/before/' => [
				'en_US' => 'What converting a website from the setup wizard replaced: its templates and its style.css, as they were.',
				'de_DE' => 'Was die Umstellung einer Website aus dem Einrichtungsassistenten ersetzt hat: ihre Vorlagen und ihre style.css, wie sie waren.',
			],
		],
		'routes' => [
			'/' => [
				'en_US' => 'The start page of a new website, in the main menu and the footer menu.',
				'de_DE' => 'Die Startseite einer neuen Website, im Hauptmenü und im Fußmenü.',
			],
			'/contact' => [
				'en_US' => 'The contact page with its form, in the main menu and the footer menu.',
				'de_DE' => 'Die Kontaktseite mit ihrem Formular, im Hauptmenü und im Fußmenü.',
			],
			'/404' => [
				'en_US' => 'The page that answers an address that is not there, with the status 404 and in no menu.',
				'de_DE' => 'Die Seite, die auf eine Adresse antwortet, die es nicht gibt, mit dem Status 404 und in keinem Menü.',
			],
		],
		'panel' => [
			'Theme' => [
				'en_US' => 'The working theme and its theme backups (restore, save to your themes, delete), converting a setup wizard website after a backup, ending maintenance mode; needs /_admin/theme/manage.',
				'de_DE' => 'Arbeits-Theme und Sicherungen (wiederherstellen, als eigenes Theme speichern, löschen), Umstellung einer Website aus dem Assistenten nach Backup, Ende des Wartungsmodus; braucht /_admin/theme/manage.',
			],
		],
		'callbacks' => [
			'/nino/components/looks' => [
				'en_US' => 'Adds the looks of the working theme to the components and to the page (the name page), with their labels, and sets the default look for calls that specify none; reads only the built file.',
				'de_DE' => 'Fügt den Komponenten und der Seite (dem Namen page) die Stile des Arbeits-Themes mit ihren Bezeichnungen hinzu und legt den Standardstil für Aufrufe ohne Stil fest; liest nur die erstellte Datei.',
			],
			'/nino/blocks' => [
				'en_US' => 'Adds the block folder of the working theme as a block folder of the project, so its blocks take precedence over blocks of a feature with the same key.',
				'de_DE' => 'Meldet den Blocks-Ordner des Arbeits-Themes als Blocks-Ordner des Projekts an, sodass seine Blocks Vorrang vor Blocks eines Features mit demselben Schlüssel haben.',
			],
			'/design/suggestion' => [
				'en_US' => 'Answers with the brand of the theme.json of the working theme, as a suggestion for the values of the brand that the project has not set.',
				'de_DE' => 'Antwortet mit der Marke aus der theme.json des Arbeits-Themes, als Vorschlag für die Werte der Marke, die das Projekt nicht gesetzt hat.',
			],
			'/design/roles' => [
				'en_US' => 'Answers second where the built stylesheet of the working theme uses the second colour or one of its blocks shows a component in the tone secondary, so that Design offers that colour.',
				'de_DE' => 'Antwortet second, wo das erstellte Stylesheet des Arbeits-Themes die zweite Farbe verwendet oder ein Block davon eine Komponente im Ton secondary anzeigt, damit Design diese Farbe anbietet.',
			],
			'/theme/uses' => [
				'en_US' => 'Asked after activating a theme and by the lab: returns the blocks, variants and looks that pages use and the calls without a look, each with a count; the report lists what the new theme lacks.',
				'de_DE' => 'Wird nach dem Aktivieren eines Themes und vom Lab gefragt: liefert Blocks, Varianten und Stile, die Seiten verwenden, und Aufrufe ohne Stil, je mit Anzahl; der Bericht listet, was dem Theme fehlt.',
			],
			'/nino/http/request' => [
				'en_US' => 'Builds the output for a signed-in account in the workbench when the folder has changed, and once for a visitor when the output is missing; shows a page with the draft of a preview.',
				'de_DE' => 'Erstellt die Ausgabe für ein angemeldetes Konto in der Werkbank, wenn sich der Ordner geändert hat, und einmal für Besucher, wenn sie fehlt; zeigt eine Seite mit dem Entwurf einer Vorschau an.',
			],
			'/nino/shortcodes/assets/output/css' => [
				'en_US' => 'Answers the link to /.cache/style.css of a request with a draft with the bundle built in memory; a link to another bundle and the draft of another feature stay as they are.',
				'de_DE' => 'Beantwortet den Verweis auf /.cache/style.css einer Anfrage mit Entwurf mit dem im Speicher gebauten Bündel; ein Verweis auf ein anderes Bündel und der Entwurf eines anderen Features bleiben.',
			],
		],
		'install' => [
			'install/manifest.php' => [
				'en_US' => 'Says whenNoPages: the unit is applied as a whole where the project has no page, and not at all where it has one.',
				'de_DE' => 'Sagt whenNoPages: die Einheit wird ganz angewendet, wo das Projekt keine Seite hat, und gar nicht, wo es eine hat.',
			],
			'templates/frame-header.tpl' => [
				'en_US' => 'The header of every page: the logo or the name, the main menu and a button in header-actions, which the token display of Basis shows or hides (a header of rows is changed by hand or in the Builder).',
				'de_DE' => 'Der Kopfbereich jeder Seite: Logo oder Name, Hauptmenü und ein Button in header-actions, den der Token display von Basis ein- oder ausblendet (ein Kopfbereich aus Zeilen: von Hand oder im Builder).',
			],
			'templates/frame-footer.tpl' => [
				'en_US' => 'The footer of every page: the logo, the description of the company, the footer menu and the legal pages.',
				'de_DE' => 'Der Fußbereich jeder Seite: das Logo, die Beschreibung des Unternehmens, das Fußmenü und die Rechtsseiten.',
			],
			'templates/page-home.tpl' => [
				'en_US' => 'The start page: a title area with an image and three cards.',
				'de_DE' => 'Die Startseite: ein Titelbereich mit Bild und drei Karten.',
			],
			'templates/page-contact.tpl' => [
				'en_US' => 'The contact page, the address of the company beside the contact form.',
				'de_DE' => 'Die Kontaktseite, die Adresse des Unternehmens neben dem Kontaktformular.',
			],
			'templates/page-404.tpl' => [
				'en_US' => 'The page for an address that is not there, with a button to the start page.',
				'de_DE' => 'Die Seite für eine Adresse, die es nicht gibt, mit einem Button zur Startseite.',
			],
			'images/template/page-home/hero/background.svg' => [
				'en_US' => 'The placeholder image of the title area, in the image slot of the start page that you replace in the Images panel.',
				'de_DE' => 'Das Platzhalterbild des Titelbereichs, im Bildplatz der Startseite, den Du im Panel Bilder ersetzt.',
			],
			'text/<locale>.php' => [
				'en_US' => 'The words of the pages and the name, title and description of each page, in English and German.',
				'de_DE' => 'Die Wörter der Seiten und Name, Titel und Beschreibung jeder Seite, auf Deutsch und Englisch.',
			],
			'data/theme/start/' => [
				'en_US' => 'The theme Nino as delivered, which Theme makes the working theme of a new website that has none, and removes where there is one.',
				'de_DE' => 'Das Theme Nino in der gelieferten Form, die Theme zum Arbeits-Theme einer neuen Website ohne Theme macht und entfernt, wo es eines gibt.',
			],
		],
	],
	'category'		=> 'design',
	'version'			=> '1.0.0',
	'nino'				=> '^2.0',					// the kernel with the form of a theme in \Nino\Packages and the looks of the components
	'requires'		=> [ 'basis', 'design' ],
	// The working theme, the themes of the project and what is built from them; a backup carries the folder but its dot entries (.git and the like), and a restore leaves those where they are. Theme registers no callback for a backup or a restore: the
	// restore of the kernel puts private/data/theme/ back from the archive - every folder whole - and removes what was made after it, and a feature that has such a callback is left out
	// of that removal, so it would have to do it itself
	'data'				=> [ '/data/theme' ],
	'settings'		=> [],
];
