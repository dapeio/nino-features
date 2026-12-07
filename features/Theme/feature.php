<?php
// The class is not declared: features/Theme/ can only serve \Nino\Modules\Theme
return [
	'key'					=> 'theme',
	'name'				=> [ 'en_US' => 'Theme', 'de_DE' => 'Theme' ],
	'description'	=> [
		'en_US' => 'Theme holds the working theme of a project: a folder of parts, looks, blocks and a stylesheet in the one form every theme has. It builds the stylesheet the website reads and the list of looks the components are drawn with from that folder, and swaps both in whole. A theme of the project, an installed one or the one delivered with the feature can be taken as the working theme. A new website that is made from the components of Basis starts with the start page, the contact page and the 404 page, and with the theme Nino as its working theme.',
		'de_DE' => 'Theme hält das Arbeits-Theme eines Projekts: einen Ordner mit Teilen, Stilen, Blocks und einem Stylesheet in der einen Form, die jedes Theme hat. Aus diesem Ordner baut es das Stylesheet, das die Website liest, und die Liste der Stile, mit denen die Komponenten gezeichnet werden, und tauscht beides als Ganzes aus. Ein eigenes, ein installiertes oder das mit dem Feature gelieferte Theme lässt sich als Arbeits-Theme übernehmen. Eine neue Website, die aus den Komponenten von Basis gebaut wird, beginnt mit Startseite, Kontaktseite und 404-Seite und mit dem Theme Nino als Arbeits-Theme.',
	],
	// All six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [
			'private/data/theme/current/' => [
				'en_US' => 'The working theme as a folder of files - theme.json, theme.css, parts, looks, blocks - written file by file; a file the form of a theme does not name is left where it is.',
				'de_DE' => 'Das Arbeits-Theme als Ordner von Dateien - theme.json, theme.css, Teile, Stile, Blocks - Datei für Datei geschrieben; eine Datei, die die Form eines Themes nicht nennt, bleibt, wo sie ist.',
			],
			'private/assets/theme.css' => [
				'en_US' => 'The stylesheet built from the folder: the tokens the theme sets, the css of its parts and looks and its own css, with a head that names the checksum of what follows.',
				'de_DE' => 'Das aus dem Ordner gebaute Stylesheet: die Tokens, die das Theme setzt, das CSS seiner Teile und Stile und sein eigenes CSS, mit einem Kopf, der die Prüfsumme des Folgenden nennt.',
			],
			'private/data/theme/live/looks.php' => [
				'en_US' => 'The looks the theme adds to each component, with their labels and the look drawn where a page names none; the components are drawn from this file and never from the folder.',
				'de_DE' => 'Die Stile, die das Theme je Komponente dazutut, mit Beschriftungen und dem Stil, der gilt, wo eine Seite keinen nennt; die Komponenten werden nach dieser Datei gezeichnet, nie nach dem Ordner.',
			],
			'private/data/theme/live/report.php' => [
				'en_US' => 'What the last build did: when and for which stamp, the file that is no theme, parts that rest or were passed over, values that were left out and the stylesheet that was changed by hand.',
				'de_DE' => 'Was der letzte Bau getan hat: wann und für welchen Stempel, die Datei, die kein Theme ist, Teile, die ruhen oder übergangen wurden, ausgelassene Werte und ein von Hand geändertes Stylesheet.',
			],
			'private/data/theme/own/<key>/' => [
				'en_US' => 'A theme of the project that is kept beside the working theme, in the same form; it is a source a theme can be taken from.',
				'de_DE' => 'Ein Theme des Projekts, das neben dem Arbeits-Theme aufbewahrt wird, in derselben Form; es ist eine Quelle, aus der ein Theme übernommen werden kann.',
			],
			'private/data/theme/states/<time>-<n>/' => [
				'en_US' => 'A state saved before every hard change: the working theme as it was, the values of Design and a note of when, for what and by whom; the ten youngest stay, more after a change that failed.',
				'de_DE' => 'Ein Stand vor jeder harten Änderung: das Arbeits-Theme, wie es war, die Werte von Design und ein Vermerk, wann, wofür und von wem; die zehn jüngsten bleiben, nach einer gescheiterten Änderung mehr.',
			],
			'private/data/theme/before/' => [
				'en_US' => 'What the conversion of a website of the setup wizard replaced: its templates and its style.css, as they were.',
				'de_DE' => 'Was der Umstieg einer Website aus dem Assistenten ersetzt hat: ihre Vorlagen und ihre style.css, wie sie waren.',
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
				'en_US' => 'The working theme and its states (put back, keep, delete), the conversion of a wizard website after a backup, the end of the maintenance mode; behind /_admin/theme/manage, which no role has by itself.',
				'de_DE' => 'Arbeits-Theme und Stände (wiederherstellen, übernehmen, löschen), Umstieg einer Assistenten-Website nach Backup, Ende des Wartungsmodus; hinter /_admin/theme/manage, das keine Rolle von sich aus hat.',
			],
		],
		'callbacks' => [
			'/nino/components/looks' => [
				'en_US' => 'Adds the looks of the working theme to the components, with their labels, and chooses the look drawn where a page names none; answered from the built file alone.',
				'de_DE' => 'Fügt den Komponenten die Stile des Arbeits-Themes mit ihren Beschriftungen hinzu und wählt den Stil, der gilt, wo eine Seite keinen nennt; beantwortet allein aus der gebauten Datei.',
			],
			'/nino/blocks' => [
				'en_US' => 'Names the folder of the blocks of the working theme as a folder of blocks of the project, so that one of its blocks wins against a block of a feature of the same key.',
				'de_DE' => 'Nennt den Ordner der Blocks des Arbeits-Themes als Ordner von Blocks des Projekts, sodass einer seiner Blocks gegen einen Block eines Features mit demselben Schlüssel gewinnt.',
			],
			'/design/suggestion' => [
				'en_US' => 'Answers with the brand of the theme.json of the working theme, as a suggestion for the values of the brand that the project has not set.',
				'de_DE' => 'Antwortet mit der Marke aus der theme.json des Arbeits-Themes, als Vorschlag für die Werte der Marke, die das Projekt nicht gesetzt hat.',
			],
			'/design/roles' => [
				'en_US' => 'Answers second where the built stylesheet of the working theme reads the second colour or a block of it draws a component of the tone secondary, so that Design offers that colour.',
				'de_DE' => 'Antwortet second, wo das gebaute Stylesheet des Arbeits-Themes die zweite Farbe liest oder ein Block davon eine Komponente im Ton secondary zeichnet, damit Design diese Farbe anbietet.',
			],
			'/theme/uses' => [
				'en_US' => 'Asked after an activation and by the lab: an answerer gives the blocks, variants and looks that pages name and the calls with no look, each with how many; the report names what the new theme lacks.',
				'de_DE' => 'Wird nach einer Aktivierung und vom Lab gefragt: Ein Antwortender gibt Blocks, Varianten und Stile, die Seiten nennen, und Aufrufe ohne Stil, je mit der Zahl; der Bericht nennt, was dem Theme fehlt.',
			],
			'/nino/http/request' => [
				'en_US' => 'Builds the output for a signed-in account in the workbench where the folder changed, and once for a visitor where the output is missing; draws a page with the draft of a preview.',
				'de_DE' => 'Baut die Ausgabe für ein angemeldetes Konto in der Werkstatt, wo der Ordner sich änderte, und einmal für einen Besucher, wo die Ausgabe fehlt; zeichnet eine Seite mit dem Entwurf einer Vorschau.',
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
				'de_DE' => 'Der Kopf jeder Seite: das Logo oder der Name, das Hauptmenü und ein Button in header-actions, das der Token display von Basis zeigt oder verbirgt (ein Kopf aus Zeilen: von Hand oder im Builder).',
			],
			'templates/frame-footer.tpl' => [
				'en_US' => 'The footer of every page: the logo, the description of the company, the footer menu and the legal pages.',
				'de_DE' => 'Der Fuß jeder Seite: das Logo, die Beschreibung des Unternehmens, das Fußmenü und die Rechtsseiten.',
			],
			'templates/page-home.tpl' => [
				'en_US' => 'The start page, a title area with a picture and three cards.',
				'de_DE' => 'Die Startseite, ein Titelbereich mit Bild und drei Karten.',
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
				'en_US' => 'The placeholder picture of the title area, in the picture place of the start page that the Images panel replaces.',
				'de_DE' => 'Das Platzhalter-Bild des Titelbereichs, im Bildplatz der Startseite, den das Panel Bilder ersetzt.',
			],
			'text/<locale>.php' => [
				'en_US' => 'The words of the pages and the name, title and description of each page, in English and German.',
				'de_DE' => 'Die Wörter der Seiten und Name, Titel und Beschreibung jeder Seite, auf Deutsch und Englisch.',
			],
			'data/theme/start/' => [
				'en_US' => 'The theme Nino as a delivery that Theme makes the working theme of a new website where there is none, and removes where there is one.',
				'de_DE' => 'Das Theme Nino als Lieferung, die Theme zum Arbeits-Theme einer neuen Website macht, wo es keines gibt, und entfernt, wo es eines gibt.',
			],
		],
	],
	'category'		=> 'ui',
	'version'			=> '1.0.0',
	'nino'				=> '^2.0',					// the kernel with the form of a theme in \Nino\Packages and the looks of the components
	'requires'		=> [ 'basis', 'design' ],
	// The working theme, the themes of the project and what is built from them; a backup carries the folder but its dot entries (.git and the like), and a restore leaves those where they are. Theme registers no callback for a backup or a restore: the
	// restore of the kernel puts private/data/theme/ back from the archive - every folder whole - and removes what was made after it, and a feature that has such a callback is left out
	// of that removal, so it would have to do it itself
	'data'				=> [ '/data/theme' ],
	'settings'		=> [],
];
