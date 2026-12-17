<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Kopfbereich', 'en_US' => 'Header' ],
	'tokens' => [
		'header-wrap.space' => [ 'token' => '--header-wrap-space', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand oben und unten', 'en_US' => 'Space above and below' ] ],
		'header-logo.height' => [ 'token' => '--header-logo-height', 'kind' => 'length', 'label' => [ 'de_DE' => 'Höhe des Logos', 'en_US' => 'Height of the logo' ] ],
		'header-nav.gap' => [ 'token' => '--header-nav-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Einträge', 'en_US' => 'Gap between the entries' ] ],
		'header-wrap.line' => [ 'token' => '--header-wrap-line', 'kind' => 'length', 'label' => [ 'de_DE' => 'Stärke der Linie unter dem Kopfbereich', 'en_US' => 'Width of the line below the header' ] ],
		'header-logo.size' => [ 'token' => '--header-logo-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße des Namens', 'en_US' => 'Font size of the name' ] ],
		'header-nav.size' => [ 'token' => '--header-nav-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße der Einträge', 'en_US' => 'Font size of the entries' ] ],
		'header-nav.weight' => [ 'token' => '--header-nav-weight', 'kind' => 'number', 'min' => 100, 'max' => 900, 'step' => 100, 'label' => [ 'de_DE' => 'Schriftstärke der Einträge', 'en_US' => 'Font weight of the entries' ] ],
		'header-nav.transform' => [ 'token' => '--header-nav-transform', 'kind' => 'choice', 'options' => [ 'none' => [ 'de_DE' => 'Wie geschrieben', 'en_US' => 'As written' ], 'uppercase' => [ 'de_DE' => 'Großbuchstaben', 'en_US' => 'Capital letters' ] ], 'label' => [ 'de_DE' => 'Schreibweise der Einträge', 'en_US' => 'Letter case of the entries' ] ],
		'header-nav.tracking' => [ 'token' => '--header-nav-tracking', 'kind' => 'length', 'signed' => true, 'label' => [ 'de_DE' => 'Laufweite der Einträge', 'en_US' => 'Letter spacing of the entries' ] ],
		'header-nav.align' => [ 'token' => '--header-nav-align', 'kind' => 'choice', 'options' => [ 'flex-start' => [ 'de_DE' => 'Links', 'en_US' => 'Left' ], 'center' => [ 'de_DE' => 'Mitte', 'en_US' => 'Center' ], 'flex-end' => [ 'de_DE' => 'Rechts', 'en_US' => 'Right' ] ], 'label' => [ 'de_DE' => 'Ausrichtung des Menüs', 'en_US' => 'Menu alignment' ] ],
		'header-nav.font' => [ 'token' => '--header-nav-font', 'kind' => 'font', 'label' => [ 'de_DE' => 'Schrift der Einträge', 'en_US' => 'Font of the entries' ] ],
		'header-nav.toggle' => [ 'token' => '--header-nav-toggle', 'kind' => 'length', 'label' => [ 'de_DE' => 'Größe des Menü-Knopfs', 'en_US' => 'Size of the menu button' ] ],
		'header-nav.radius' => [ 'token' => '--header-nav-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Rundung des Menü-Knopfs', 'en_US' => 'Radius of the menu button' ] ],
		'header-actions.display' => [ 'token' => '--header-actions-display', 'kind' => 'choice', 'options' => [ 'flex' => [ 'de_DE' => 'Sichtbar', 'en_US' => 'Visible' ], 'none' => [ 'de_DE' => 'Verborgen', 'en_US' => 'Hidden' ] ], 'label' => [ 'de_DE' => 'Aktionen im Kopfbereich', 'en_US' => 'Actions in the header' ] ],
		'header-actions.gap' => [ 'token' => '--header-actions-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Lücke zwischen den Aktionen', 'en_US' => 'Gap between the actions' ] ],
		'header-wrap.shadow' => [ 'token' => '--header-wrap-shadow', 'kind' => 'number', 'min' => 0, 'max' => 1, 'step' => 0.05, 'label' => [ 'de_DE' => 'Schatten', 'en_US' => 'Shadow' ] ],
	],
];
