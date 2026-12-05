<?php
// The class is not declared: features/ThemeCatalogue/ can only serve \Nino\Modules\ThemeCatalogue
return [
	'key'					=> 'theme-catalogue',
	'name'				=> [ 'en_US' => 'Theme catalogue', 'de_DE' => 'Theme-Katalog' ],
	'description'	=> [
		'en_US' => 'The theme catalogue lists the themes a project can take: the one delivered with Theme, the installed ones and the themes of the project, each as a card with a picture, its name, key, version and licence. A theme is activated from its card, after a question that offers the maintenance mode for the time of the change; a state of the website is saved first, and the report says what rests and which blocks and looks of the pages the new theme does not have. The feature changes nothing on the website, and the website stays as it is where the feature is switched off.',
		'de_DE' => 'Der Theme-Katalog listet die Themes, die ein Projekt nehmen kann: das mit Theme gelieferte, die installierten und die Themes des Projekts, je als Karte mit Bild, Name, Schlüssel, Version und Lizenz. Ein Theme wird von seiner Karte aus aktiviert, nach einer Rückfrage, die für die Zeit der Änderung den Wartungsmodus anbietet; zuerst wird ein Stand der Website gespeichert, und der Bericht nennt, was ruht und welche Blocks und Stile der Seiten das neue Theme nicht hat. Das Feature ändert nichts an der Website, und die Website bleibt, wie sie ist, wo das Feature ausgeschaltet wird.',
	],
	// All six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [],
		'panel' => [
			'Theme catalogue' => [
				'en_US' => 'The cards of the themes with a picture each, and Activate on every card but the working one; behind /_admin/theme-catalogue/manage, which no role has by itself.',
				'de_DE' => 'Die Karten der Themes mit je einem Bild und Aktivieren auf jeder Karte außer der des Arbeits-Themes; hinter /_admin/theme-catalogue/manage, das keine Rolle von sich aus hat.',
			],
		],
		'callbacks' => [],
		'install' => [],
	],
	'category'		=> 'ui',
	'version'			=> '1.0.0',
	'nino'				=> '^2.0',					// the kernel with the form of a theme in \Nino\Packages
	'requires'		=> [ 'theme' ],
	// The feature keeps nothing of its own: the themes are Theme's, and a theme is activated through Theme
	'data'				=> [],
	'settings'		=> [],
];
