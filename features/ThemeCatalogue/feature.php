<?php
// The class is not declared: features/ThemeCatalogue/ can only serve \Nino\Modules\ThemeCatalogue
return [
	'key'					=> 'theme-catalogue',
	'name'				=> [ 'en_US' => 'Theme catalogue', 'de_DE' => 'Theme-Katalog' ],
	'description'	=> [
		'en_US' => 'The theme catalogue lists the themes a project can use: the one that comes with Theme, the installed ones and your own themes, each as a card with an image, name, key, version and licence. You activate a theme from its card after a question that offers maintenance mode during the change; a theme file is shown before it is saved, and your own themes can be downloaded as a file or deleted. For accounts that may also manage features, the themes of the online catalogue are listed with their image and can be installed - with the features they need, which are turned on with them - updated and deleted. The feature changes nothing on the website by itself, and the website stays as it is when the feature is turned off.',
		'de_DE' => 'Der Theme-Katalog listet die Themes, die ein Projekt verwenden kann: das mit Theme gelieferte, die installierten und die eigenen Themes, je als Karte mit Bild, Name, Schlüssel, Version und Lizenz. Ein Theme aktivierst Du von seiner Karte aus nach einer Rückfrage, die für die Dauer der Änderung den Wartungsmodus anbietet; eine Theme-Datei wird angezeigt, bevor sie übernommen wird, und eigene Themes lassen sich als Datei herunterladen oder löschen. Für Konten, die auch Features verwalten dürfen, werden die Themes des Online-Katalogs mit Bild aufgelistet und lassen sich installieren - mit den Features, die sie brauchen und die mit eingeschaltet werden -, aktualisieren und löschen. Das Feature ändert von sich aus nichts an der Website, und die Website bleibt, wie sie ist, wenn das Feature ausgeschaltet wird.',
	],
	// All six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [],
		'panel' => [
			'Theme catalogue' => [
				'en_US' => 'The theme cards: Activate, upload with a preview, Download and Delete, and the online catalogue (also needs /_admin/features/manage); needs /_admin/theme-catalogue/manage.',
				'de_DE' => 'Die Karten der Themes: Aktivieren, Hochladen mit Vorschau, Herunterladen und Löschen, und der Online-Katalog (braucht auch /_admin/features/manage); braucht /_admin/theme-catalogue/manage.',
			],
		],
		'callbacks' => [],
		'install' => [],
	],
	'category'		=> 'design',
	'version'			=> '1.0.0',
	'nino'				=> '^2.0',					// the kernel with the form of a theme in \Nino\Packages
	'requires'		=> [ 'theme' ],
	// The feature keeps nothing of its own: the themes are Theme's, and a theme is activated through Theme
	'data'				=> [],
	'settings'		=> [],
];
