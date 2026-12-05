<?php
// The class is not declared: features/ThemeCatalogue/ can only serve \Nino\Modules\ThemeCatalogue
return [
	'key'					=> 'theme-catalogue',
	'name'				=> [ 'en_US' => 'Theme catalogue', 'de_DE' => 'Theme-Katalog' ],
	'description'	=> [
		'en_US' => 'The theme catalogue lists the themes a project can take: the one delivered with Theme, the installed ones and the themes of the project, each as a card with a picture, its name, key, version and licence. A theme is activated from its card, after a question that offers the maintenance mode for the time of the change; a theme file is shown before it is kept, and a theme of the project is downloaded as a file or deleted. For an account that may also place features, the themes of the catalogue on the net are listed with their picture and installed - with the features they need, which are switched on with them - updated and deleted. The feature changes nothing on the website by itself, and the website stays as it is where the feature is switched off.',
		'de_DE' => 'Der Theme-Katalog listet die Themes, die ein Projekt nehmen kann: das mit Theme gelieferte, die installierten und die Themes des Projekts, je als Karte mit Bild, Name, Schlüssel, Version und Lizenz. Ein Theme wird von seiner Karte aus aktiviert, nach einer Rückfrage, die für die Zeit der Änderung den Wartungsmodus anbietet; eine Theme-Datei wird gezeigt, bevor sie übernommen wird, und ein Theme des Projekts wird als Datei heruntergeladen oder gelöscht. Für ein Konto, das auch Features einrichten darf, werden die Themes des Katalogs im Netz mit Bild aufgelistet und installiert - mit den Features, die sie brauchen und die mit eingeschaltet werden -, aktualisiert und gelöscht. Das Feature ändert von sich aus nichts an der Website, und die Website bleibt, wie sie ist, wo das Feature ausgeschaltet wird.',
	],
	// All six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [],
		'panel' => [
			'Theme catalogue' => [
				'en_US' => 'The cards of the themes: Activate, upload after a preview, Download and Delete, and the catalogue on the net (needs /_admin/features/manage too); behind /_admin/theme-catalogue/manage.',
				'de_DE' => 'Die Karten der Themes: Aktivieren, Hochladen nach Vorschau, Herunterladen und Löschen, und der Katalog im Netz (braucht auch /_admin/features/manage); hinter /_admin/theme-catalogue/manage.',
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
