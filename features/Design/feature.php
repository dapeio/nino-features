<?php
// The class is not declared: features/Design/ can only serve \Nino\Modules\Design
return [
	'key'					=> 'design',
	'name'				=> [ 'en_US' => 'Design', 'de_DE' => 'Design' ],
	'description'	=> [
		'en_US' => 'Design holds the look that belongs to the project: the brand - two colours, the tone of the grounds, the mode of the page and a font each for titles, text and buttons - and three sizes, one for the page, one for the text and one for the space between things. It writes them into a stylesheet of its own, which stands behind the project\'s own stylesheet and names only what was set - and, where only the first colour was set, leaves the second to follow it. Whatever else suggests a value is followed only where the project set none.',
		'de_DE' => 'Design hält das Aussehen, das dem Projekt gehört: die Marke - zwei Farben, den Ton der Flächen, den Modus der Seite und je eine Schrift für Titel, Text und Knöpfe - und drei Größen, eine für die Seite, eine für den Text und eine für die Abstände. Es schreibt sie in ein eigenes Stylesheet, das hinter dem eigenen Stylesheet des Projekts steht und nur nennt, was gesetzt wurde - und, wo nur die erste Farbe gesetzt wurde, die zweite ihr folgen lässt. Was sonst einen Wert vorschlägt, gilt nur dort, wo das Projekt keinen gesetzt hat.',
	],
	// All six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [
			'private/data/design/design.json' => [
				'en_US' => 'The values the project set, as one flat map: the seven values of the brand and the sizes size, text and space as small or large; medium is the standard and is not kept.',
				'de_DE' => 'Die Werte, die das Projekt gesetzt hat, als eine flache Karte: die sieben Werte der Marke und die Größen size, text und space als small oder large; medium ist der Standard und wird nicht gehalten.',
			],
			'private/assets/brand.css' => [
				'en_US' => 'The stylesheet built from them: font faces and one :root rule of --brand-* tokens, put at the end of the bundle of the site; there is no file where nothing is set or suggested.',
				'de_DE' => 'Das daraus gebaute Stylesheet: Schriftschnitte und eine :root-Regel aus --brand-*-Tokens, ans Ende des Bündels der Website gesetzt; wo nichts gesetzt oder vorgeschlagen ist, gibt es die Datei nicht.',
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
				'en_US' => 'The fonts of public/fonts/ with their licence and their place in the brand, and the signed list of the repository, loaded on the button alone, to install a family from.',
				'de_DE' => 'Die Schriften aus public/fonts/ mit Lizenz und ihrem Platz in der Marke, dazu die signierte Liste des Repositorys, geladen nur auf Knopfdruck, um eine Familie zu installieren.',
			],
			'Design > Settings' => [
				'en_US' => 'The form of the two settings of the repository, its address and its public key, which the workbench draws from the manifest; it needs the right /_admin/features/manage.',
				'de_DE' => 'Das Formular der zwei Einstellungen des Repositorys, Adresse und öffentlicher Schlüssel, das die Werkbank aus dem Manifest zeichnet; es braucht das Recht /_admin/features/manage.',
			],
			'Design > Own CSS' => [
				'en_US' => 'Writes the stylesheet of the project, private/assets/style.css, as it is, with a preview of the website, behind /_admin/design/css, which no role gets by itself.',
				'de_DE' => 'Schreibt das Stylesheet des Projekts, private/assets/style.css, wie es ist, mit Vorschau der Website, hinter /_admin/design/css, das keine Rolle von sich aus bekommt.',
			],
		],
		'callbacks' => [
			'/nino/http/request' => [
				'en_US' => 'Draws a page with the draft of the panel in place of the stylesheet of the brand, or the draft of the own css in place of the stylesheet of the project, for the session and account holding its token.',
				'de_DE' => 'Zeichnet eine Seite mit dem Entwurf des Panels statt des Stylesheets der Marke oder dem Entwurf des eigenen CSS statt des Stylesheets des Projekts, für Sitzung und Konto, die sein Token halten.',
			],
			'/nino/shortcodes/assets/output/css' => [
				'en_US' => 'Answers the link to /.cache/style.css of a request with a draft with the bundle built in memory; a link to another bundle and the draft of another feature stay as they are.',
				'de_DE' => 'Beantwortet den Verweis auf /.cache/style.css einer Anfrage mit Entwurf mit dem im Speicher gebauten Bündel; ein Verweis auf ein anderes Bündel und der Entwurf eines anderen Features bleiben.',
			],
			'/nino/admin/restore' => [
				'en_US' => 'Puts the values of the archive back itself and builds the stylesheet where the archive holds one; its file leaves the folder the kernel copies, and an archive with none leaves none.',
				'de_DE' => 'Legt die Werte des Archivs selbst zurück und baut das Stylesheet, wo das Archiv eines enthält; seine Datei verlässt den Ordner, den der Kernel kopiert, und ein Archiv ohne lässt keines.',
			],
			'/design/suggestion' => [
				'en_US' => 'Asked whenever the stylesheet is built: a feature that answers it gives a map of the seven values of the brand or nothing, and a value stands only where the project set none.',
				'de_DE' => 'Wird gefragt, sooft das Stylesheet gebaut wird: ein Feature, das ihn beantwortet, gibt eine Karte der sieben Werte der Marke oder nichts, und ein Wert gilt nur, wo das Projekt keinen gesetzt hat.',
			],
			'/design/roles' => [
				'en_US' => 'Asked whenever the panel opens: an answer lists the roles of the brand a feature paints; the second colour is offered where nobody answers, an answer or the own css names it, or the project set it.',
				'de_DE' => 'Gefragt beim Öffnen des Panels: eine Antwort listet die gemalten Rollen; die zweite Farbe wird angeboten, wo niemand antwortet, eine Antwort oder das eigene CSS sie nennt oder sie gesetzt ist.',
			],
		],
		'install' => [
			'data/design/design.json' => [
				'en_US' => 'An empty set of values, put there when the feature is switched on, so that a backup made before any value was set holds the folder and a restore of it takes values set later away.',
				'de_DE' => 'Eine leere Menge von Werten, beim Einschalten des Features dorthin gelegt, damit eine Sicherung vor dem ersten Wert den Ordner enthält und ihre Wiederherstellung später gesetzte Werte wieder wegnimmt.',
			],
			'public/fonts/<slug>/' => [
				'en_US' => 'A family installed from the repository: .woff2 files, LICENSE.txt and font.json, checked against the signed list and moved into place whole; a folder put there by hand is not replaced.',
				'de_DE' => 'Eine aus dem Repository installierte Familie: .woff2-Dateien, LICENSE.txt und font.json, gegen die signierte Liste geprüft und als Ganzes abgelegt; ein Ordner von Hand wird nicht ersetzt.',
			],
			'data/design/.fonts/' => [
				'en_US' => 'The list of the repository as it was fetched last, with its signature, and the lock of an install; a backup does not carry them.',
				'de_DE' => 'Die zuletzt geholte Liste des Repositorys mit ihrer Signatur und die Sperre einer Installation; das Backup nimmt beides nicht mit.',
			],
		],
	],
	'category'		=> 'ui',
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
