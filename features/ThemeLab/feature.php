<?php
// The class is not declared: features/ThemeLab/ can only serve \Nino\Modules\ThemeLab
return [
	'key'					=> 'theme-lab',
	'name'				=> [ 'en_US' => 'Theme lab', 'de_DE' => 'Theme-Lab' ],
	'description'	=> [
		'en_US' => 'The theme lab is the workshop at the working theme of the project: a work surface with the website beside it, drawn with the changes that are not saved yet. It is for the account that holds the right of the lab and for nobody else. Its areas set the tokens, the looks, the parts, the blocks, the CSS and the details of the theme, and it saves the result as a theme of its own or hands it out as one file.',
		'de_DE' => 'Das Theme-Lab ist die Werkstatt am Arbeits-Theme des Projekts: eine Arbeitsfläche mit der Website daneben, gezeichnet mit den Änderungen, die noch nicht gespeichert sind. Es ist für das Konto, das das Recht des Labs hat, und für niemanden sonst. Seine Bereiche setzen die Tokens, die Stile, die Teile, die Blocks, das CSS und die Angaben des Themes, und das Ergebnis wird als eigenes Theme behalten oder als eine Datei herausgegeben.',
	],
	// All six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [
			'?nino-preview=<token>' => [
				'en_US' => 'Any page of the site, asked with the token of the lab by the session that holds it, shows the working theme with the changes of the lab laid over it, while the token lasts.',
				'de_DE' => 'Jede Seite der Website, mit dem Token des Labs von der Sitzung aufgerufen, die es hält, zeigt das Arbeits-Theme mit den Änderungen des Labs darüber, solange das Token gilt.',
			],
			'?nino-preview=<token> for a block' => [
				'en_US' => 'A block of the working theme that is worked on, drawn alone on a page of its own, for the session that holds the token of its draft and the right of the lab.',
				'de_DE' => 'Ein Block des Arbeits-Themes, an dem gearbeitet wird, allein auf einer eigenen Seite gezeichnet, für die Sitzung, die das Token seines Entwurfs und das Recht des Labs hält.',
			],
			'/?nino-demo=<group>&nino-preview=<token>' => [
				'en_US' => 'The demo of a group of components on a page of its own, for the account that holds the right of the lab and the token of its draft; for nobody else the start page answers as it does.',
				'de_DE' => 'Das Schaustück einer Gruppe von Komponenten auf einer eigenen Seite, für das Konto mit dem Recht des Labs und dem Token seines Entwurfs; für niemanden sonst antwortet die Startseite, wie sie es tut.',
			],
		],
		'panel' => [
			'Theme lab' => [
				'en_US' => 'The work surface at the working theme with the preview beside it and its areas, among them the blocks of the theme; behind /_admin/theme-lab/manage, which no role gets by itself.',
				'de_DE' => 'Die Arbeitsfläche am Arbeits-Theme mit der Vorschau daneben und ihren Bereichen, darunter die Blocks des Themes; hinter /_admin/theme-lab/manage, das keine Rolle von sich aus hat.',
			],
		],
		'callbacks' => [
			'/nino/http/request' => [
				'en_US' => 'Asks whether the request holds the draft of a block, which is drawn alone, or the draft of the lab with a demo; only a demo makes the response of the start page the demo of that group.',
				'de_DE' => 'Fragt, ob die Anfrage den Entwurf eines Blocks hält, der allein gezeichnet wird, oder den des Labs mit einem Schaustück; nur das macht die Startseite zum Schaustück der Gruppe.',
			],
			'/builder/keep' => [
				'en_US' => 'Answers the Builder\'s hook for keeping a block: allows an account with the right of the lab on a theme website and keeps the block of a page, header or footer in the working theme with its pictures.',
				'de_DE' => 'Beantwortet den Hook des Builders zum Sichern eines Blocks: erlaubt ihn mit dem Recht des Labs auf einer Theme-Website und legt den Block einer Seite oder des Kopf-/Fußbereichs samt Bildern ab.',
			],
			'/nino/http/response' => [
				'en_US' => 'Answers the start page of a request that holds the draft of the lab and names a demo with the page of the demo, not kept and for no search engine.',
				'de_DE' => 'Beantwortet die Startseite einer Anfrage, die den Entwurf des Labs hält und ein Schaustück nennt, mit der Seite des Schaustücks, nicht gespeichert und für keine Suchmaschine.',
			],
		],
		'install' => [],
	],
	'category'		=> 'ui',
	'version'			=> '1.0.0',
	'nino'				=> '^2.0',					// the kernel with the draft of a preview and the demo of a group of components
	'requires'		=> [ 'basis', 'theme', 'builder', 'design' ],
	// The feature keeps nothing of its own: the working theme is Theme's, and the draft is the kernel's preview
	'data'				=> [],
	'settings'		=> [],
];
