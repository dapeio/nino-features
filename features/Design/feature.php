<?php
// The class is not declared: features/Design/ can only serve \Nino\Modules\Design
return [
	'key'					=> 'design',
	'name'				=> [ 'en_US' => 'Design', 'de_DE' => 'Design' ],
	'description'	=> [
		'en_US' => 'Design holds the look that belongs to the project: the brand – two colours, the surface tone, the colour mode and a font each for titles, text and buttons – and three sizes for the page, the text and the spacing. It writes them into a stylesheet of its own, which comes after the project\'s own stylesheet and contains only what was set; where only the first colour was set, the second follows it. Suggested values apply only where the project set none.',
		'de_DE' => 'Design verwaltet das Aussehen des Projekts: die Marke – zwei Farben, den Grundton der Flächen, den Farbmodus und je eine Schrift für Titel, Text und Buttons – und drei Größen für Seite, Text und Abstände. Daraus erstellt es ein eigenes Stylesheet, das hinter dem eigenen Stylesheet des Projekts steht und nur enthält, was gesetzt wurde; ist nur die erste Farbe gesetzt, richtet sich die zweite nach ihr. Vorgeschlagene Werte gelten nur, wo das Projekt keinen Wert gesetzt hat.',
	],
	// All six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [
			'private/data/design/design.json' => [
				'en_US' => 'The values the project set, as one flat map: the seven values of the brand and the sizes size, text and space as small or large; medium is the default and is not stored.',
				'de_DE' => 'Die Werte, die das Projekt gesetzt hat, als eine flache Liste: die sieben Werte der Marke und die Größen size, text und space als small oder large; medium ist der Standard und wird nicht gespeichert.',
			],
			'private/assets/brand.css' => [
				'en_US' => 'The stylesheet built from them: font faces and one :root rule of --brand-* tokens, put at the end of the site bundle; where nothing is set or suggested, there is no file.',
				'de_DE' => 'Das daraus erstellte Stylesheet: Schriftschnitte und eine :root-Regel mit --brand-*-Tokens, ans Ende des Bundles der Website gesetzt; ist nichts gesetzt oder vorgeschlagen, gibt es die Datei nicht.',
			],
			'--brand-scale-size' => [
				'en_US' => 'The factor of the page size, 0.9375 for small and 1.125 for large; --brand-scale-text (0.9, 1.1) and --brand-scale-space (0.8, 1.25) are the same for the text and the space, and medium writes no line.',
				'de_DE' => 'Der Faktor der Seitengröße, 0.9375 für small und 1.125 für large; --brand-scale-text (0.9, 1.1) und --brand-scale-space (0.8, 1.25) sind dasselbe für Text und Abstände, bei medium steht keine Zeile.',
			],
		],
		'routes' => [],
		'panel' => [
			'Design' => [
				'en_US' => 'Sets the brand and the three sizes - page, text and spacing - with a palette view and a preview of the website, behind /_admin/design/manage, which no role gets by itself.',
				'de_DE' => 'Legt die Marke und die drei Größen - Seite, Text und Abstände - fest, mit Palette und Vorschau der Website, hinter /_admin/design/manage, das keine Rolle von sich aus bekommt.',
			],
			'Design > Fonts' => [
				'en_US' => 'The fonts of public/fonts/ with their licence and place in the brand, and the signed list of the repository, loaded on the button alone, each name shown as a picture in its own letters.',
				'de_DE' => 'Die Schriften aus public/fonts/ mit Lizenz und ihrem Platz in der Marke, dazu die signierte Liste des Repositorys, geladen nur auf Knopfdruck, jeder Name als Bild in der eigenen Schrift.',
			],
			'Design > Settings' => [
				'en_US' => 'The form of the two repository settings, its address and its public key, which the workbench builds from the manifest; it needs the right /_admin/features/manage.',
				'de_DE' => 'Das Formular der zwei Einstellungen des Repositorys, Adresse und öffentlicher Schlüssel, das die Workbench aus dem Manifest erstellt; es braucht das Recht /_admin/features/manage.',
			],
			'Design > Custom CSS' => [
				'en_US' => 'Edits the project stylesheet, private/assets/style.css, as it is, with a preview of the website, behind /_admin/design/css, which no role gets by itself.',
				'de_DE' => 'Bearbeitet das Stylesheet des Projekts, private/assets/style.css, so, wie es ist, mit Vorschau der Website, hinter /_admin/design/css, das keine Rolle von sich aus bekommt.',
			],
		],
		'callbacks' => [
			'/nino/http/request' => [
				'en_US' => 'Renders a page with the draft of the panel in place of the brand stylesheet, or the draft of the custom CSS in place of the project stylesheet, for the session and account that hold its token.',
				'de_DE' => 'Zeigt eine Seite mit dem Entwurf des Panels statt des Stylesheets der Marke oder dem Entwurf des eigenen CSS statt des Stylesheets des Projekts, für Sitzung und Konto, denen das Token gehört.',
			],
			'/nino/shortcodes/assets/output/css' => [
				'en_US' => 'Answers the link to /.cache/style.css of a request with a draft with the bundle built in memory; a link to another bundle and the draft of another feature stay as they are.',
				'de_DE' => 'Beantwortet den Verweis auf /.cache/style.css einer Anfrage mit Entwurf mit dem im Speicher gebauten Bündel; ein Verweis auf ein anderes Bündel und der Entwurf eines anderen Features bleiben.',
			],
			'/nino/admin/restore' => [
				'en_US' => 'Puts the values of the archive back itself and builds the stylesheet where the archive holds one; its file leaves the folder the kernel copies, and an archive with none leaves none.',
				'de_DE' => 'Spielt die Werte des Archivs selbst zurück und erstellt das Stylesheet, wo das Archiv eines enthält; die Datei liegt außerhalb des vom Kernel kopierten Ordners, ein Archiv ohne lässt keines.',
			],
			'/design/suggestion' => [
				'en_US' => 'Asked whenever the stylesheet is built: a feature that answers it gives a map of the seven values of the brand or nothing, and a value stands only where the project set none.',
				'de_DE' => 'Wird gefragt, sooft das Stylesheet gebaut wird: ein Feature, das ihn beantwortet, gibt eine Karte der sieben Werte der Marke oder nichts, und ein Wert gilt nur, wo das Projekt keinen gesetzt hat.',
			],
			'/design/roles' => [
				'en_US' => 'Asked whenever the panel opens: an answer lists the brand roles a feature uses; the second colour is offered where nobody answers, an answer or the custom CSS uses it, or the project set it.',
				'de_DE' => 'Beim Öffnen des Panels: Eine Antwort nennt die Markenrollen eines Features; die zweite Farbe erscheint, wenn niemand antwortet, eine Antwort oder das eigene CSS sie nutzt oder sie gesetzt ist.',
			],
		],
		'install' => [
			'data/design/design.json' => [
				'en_US' => 'An empty set of values, put there when the feature is switched on, so that a backup made before any value was set holds the folder and a restore of it takes values set later away.',
				'de_DE' => 'Eine leere Menge von Werten, beim Einschalten des Features angelegt, damit ein Backup vor dem ersten Wert den Ordner enthält und seine Wiederherstellung später gesetzte Werte wieder löscht.',
			],
			'public/fonts/<slug>/' => [
				'en_US' => 'A family installed from the repository: .woff2 files, LICENSE.txt and font.json, checked against the signed list and moved into place whole; a folder put there by hand is not replaced.',
				'de_DE' => 'Eine aus dem Repository installierte Familie: .woff2-Dateien, LICENSE.txt und font.json, gegen die signierte Liste geprüft und als Ganzes abgelegt; ein Ordner von Hand wird nicht ersetzt.',
			],
			'data/design/.fonts/' => [
				'en_US' => 'The list of the repository as it was fetched last, with its signature, the bundle of name pictures it names and the lock of an install; a backup carries none of them.',
				'de_DE' => 'Die zuletzt geholte Liste des Repositorys mit ihrer Signatur, das darin genannte Bündel der Namensbilder und die Sperre einer Installation; das Backup nimmt nichts davon mit.',
			],
		],
	],
	'category'		=> 'design',
	'version'			=> '1.0.0',
	'nino'				=> '^2.0',					// the kernel with the layers of the stylesheet and the factors of the sizes in Nino.css
	'requires'		=> [],
	// The values of the project; a backup carries the folder whole, and the stylesheet and the fonts come with the trees of the project
	'data'				=> [ '/data/design' ],
	'answers'		=> [ '/nino/admin/restore' ],
	// Where the Fonts tab reads the signed list of fonts from, and the key that list has to be signed with. The two are the repository of Nino by
	// default; a project that publishes fonts of its own changes both
	'settings'		=> [
		'fontsUrl' => [
			'type'		=> 'url',
			'label'		=> [ 'en_US' => 'Font repository', 'de_DE' => 'Schrift-Repository' ],
			'hint'		=> [
				'en_US' => 'Where the signed list of fonts is published. The Fonts tab loads it when asked and never on its own. Empty, an address that is not https or the name of a host that is not public switches the Available half of that tab off.',
				'de_DE' => 'Wo die signierte Liste der Schriftarten veröffentlicht ist. Der Reiter Schriftarten lädt sie auf Knopfdruck und nie von selbst. Leer, keine https-Adresse oder ein Rechnername, der nicht öffentlich ist, schaltet die Hälfte „Verfügbar“ dieses Reiters ab.',
			],
			'default'	=> 'https://webfonts.getnino.dev/webfonts.json',
		],
		'fontsKey' => [
			'type'		=> 'text',
			'label'		=> [ 'en_US' => 'Repository public key', 'de_DE' => 'Öffentlicher Schlüssel des Repositorys' ],
			'hint'		=> [
				'en_US' => 'The PEM public key that signed the list, for a repository of your own. Empty means the key of Nino\'s own repository.',
				'de_DE' => 'Der öffentliche Schlüssel im PEM-Format, mit dem die Liste signiert ist, für ein eigenes Repository. Leer heißt: der des Repositorys von Nino.',
			],
			'default'	=> '',
		],
	],
];
