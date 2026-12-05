<?php
// The class is not declared: features/ThemeLab/ can only serve \Nino\Modules\ThemeLab
return [
	'key'					=> 'theme-lab',
	'name'				=> [ 'en_US' => 'Theme lab', 'de_DE' => 'Theme-Lab' ],
	'description'	=> [
		'en_US' => 'The theme lab is the workshop at the working theme of the project: a work surface with the website beside it, drawn with the changes that are not saved yet, for the account that holds the right of the lab and for nobody else. The website shows a page of the project or the demo of a group of components, at the width of a phone, a tablet or a desktop. The area Tokens lists the tokens of the page and of the components with a field, a step down, a step up and Default for each, with the value the preview measures beside it, and Save writes them to the parts of the working theme. The lab works on the working theme only; a project that is no theme website is shown the way to the conversion in the Theme panel. The feature changes nothing on the website by itself, and the website stays as it is where the feature is switched off.',
		'de_DE' => 'Das Theme-Lab ist die Werkstatt am Arbeits-Theme des Projekts: eine Arbeitsfläche mit der Website daneben, gezeichnet mit den Änderungen, die noch nicht gespeichert sind, für das Konto, das das Recht des Labs hat, und für niemanden sonst. Die Website zeigt eine Seite des Projekts oder das Schaustück einer Gruppe von Komponenten, in der Breite eines Telefons, eines Tablets oder eines Desktops. Der Bereich Tokens listet die Tokens der Seite und der Komponenten mit je einem Feld, einem Schritt nach unten, einem nach oben und Standard, daneben den Wert, den die Vorschau misst; Speichern schreibt sie in die Teile des Arbeits-Themes. Das Lab arbeitet nur am Arbeits-Theme; ein Projekt, das keine Theme-Website ist, bekommt den Weg zum Umstieg im Panel Theme gezeigt. Das Feature ändert von sich aus nichts an der Website, und die Website bleibt, wie sie ist, wo das Feature ausgeschaltet wird.',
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
			'/?nino-demo=<group>&nino-preview=<token>' => [
				'en_US' => 'The demo of a group of components on a page of its own, for the account that holds the right of the lab and the token of its draft; for nobody else the start page answers as it does.',
				'de_DE' => 'Das Schaustück einer Gruppe von Komponenten auf einer eigenen Seite, für das Konto mit dem Recht des Labs und dem Token seines Entwurfs; für niemanden sonst antwortet die Startseite, wie sie es tut.',
			],
		],
		'panel' => [
			'Theme lab' => [
				'en_US' => 'The work surface at the working theme with the preview of the website beside it and its areas; behind /_admin/theme-lab/manage, which no role gets by itself.',
				'de_DE' => 'Die Arbeitsfläche am Arbeits-Theme mit der Vorschau der Website daneben und ihren Bereichen; hinter /_admin/theme-lab/manage, das keine Rolle von sich aus hat.',
			],
		],
		'callbacks' => [
			'/nino/http/request' => [
				'en_US' => 'Asks whether the request holds the draft of the lab and names a demo; only then the response of the start page is the demo of that group.',
				'de_DE' => 'Fragt, ob die Anfrage den Entwurf des Labs hält und ein Schaustück nennt; nur dann ist die Antwort der Startseite das Schaustück dieser Gruppe.',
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
	'requires'		=> [ 'theme', 'builder' ],
	// The feature keeps nothing of its own: the working theme is Theme's, and the draft is the kernel's preview
	'data'				=> [],
	'settings'		=> [],
];
