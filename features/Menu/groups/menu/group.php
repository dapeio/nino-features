<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Menü mit Panels', 'en_US' => 'Menu with panels' ],
	'tokens' => [
		'menu.width'  => [ 'token' => '--menu-width', 'kind' => 'length', 'label' => [ 'de_DE' => 'Breite des Panels', 'en_US' => 'Width of the panel' ] ],
		'menu.gap'    => [ 'token' => '--menu-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Spalten', 'en_US' => 'Space between the columns' ] ],
		'menu.radius' => [ 'token' => '--menu-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Ecken des Panels', 'en_US' => 'Corners of the panel' ] ],
		'menu.offset' => [ 'token' => '--menu-offset', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand des Panels zum Menü', 'en_US' => 'Space between the menu and its panel' ] ],
	],
];
