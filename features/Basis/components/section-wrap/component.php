<?php
declare(strict_types=1);

return [
	'group'      => 'section',
	'label'      => [ 'de_DE' => 'Abschnitt', 'en_US' => 'Section' ],
	'icon'       => 'panel-top',
	'in'         => [ 'page' ],
	'offers'     => [],
	'looks'      => [ 'window' ],
	'labels'     => [ 'window' => [ 'de_DE' => 'Fenster', 'en_US' => 'Window' ] ],
	'block'      => 'page',
	'attributes' => [
		'id'     => [ 'type' => 'id', 'default' => '', 'label' => [ 'de_DE' => 'Id', 'en_US' => 'Id' ] ],
		'ground' => [ 'type' => 'choice', 'options' => [ 'base', 'alt', 'tint', 'primary', 'dark', 'gradient-1', 'gradient-2' ], 'labels' => [ 'base' => [ 'de_DE' => 'Standard', 'en_US' => 'Default' ], 'alt' => [ 'de_DE' => 'Abgesetzt', 'en_US' => 'Offset' ], 'tint' => [ 'de_DE' => 'Getönt', 'en_US' => 'Tinted' ], 'primary' => [ 'de_DE' => 'Markenfarbe', 'en_US' => 'Brand color' ], 'dark' => [ 'de_DE' => 'Dunkel', 'en_US' => 'Dark' ], 'gradient-1' => [ 'de_DE' => 'Verlauf 1', 'en_US' => 'Gradient 1' ], 'gradient-2' => [ 'de_DE' => 'Verlauf 2', 'en_US' => 'Gradient 2' ] ], 'default' => 'base', 'label' => [ 'de_DE' => 'Grund', 'en_US' => 'Ground' ] ],
		'image'  => [ 'type' => 'image', 'default' => '', 'label' => [ 'de_DE' => 'Bild im Hintergrund', 'en_US' => 'Picture behind the content' ] ],
		'picture' => [ 'type' => 'choice', 'options' => [ 'on', 'off' ], 'labels' => [ 'on' => [ 'de_DE' => 'Zeigen', 'en_US' => 'Show' ], 'off' => [ 'de_DE' => 'Verbergen', 'en_US' => 'Hide' ] ], 'default' => 'on', 'label' => [ 'de_DE' => 'Hintergrundbild zeigen', 'en_US' => 'Show background picture' ] ],
		'focus'  => [ 'type' => 'choice', 'options' => [ 'center', 'top', 'right', 'bottom', 'left', 'top-left', 'top-right', 'bottom-left', 'bottom-right' ], 'labels' => [ 'center' => [ 'de_DE' => 'Mitte', 'en_US' => 'Center' ], 'top' => [ 'de_DE' => 'Oben', 'en_US' => 'Top' ], 'right' => [ 'de_DE' => 'Rechts', 'en_US' => 'Right' ], 'bottom' => [ 'de_DE' => 'Unten', 'en_US' => 'Bottom' ], 'left' => [ 'de_DE' => 'Links', 'en_US' => 'Left' ], 'top-left' => [ 'de_DE' => 'Oben links', 'en_US' => 'Top left' ], 'top-right' => [ 'de_DE' => 'Oben rechts', 'en_US' => 'Top right' ], 'bottom-left' => [ 'de_DE' => 'Unten links', 'en_US' => 'Bottom left' ], 'bottom-right' => [ 'de_DE' => 'Unten rechts', 'en_US' => 'Bottom right' ] ], 'default' => 'center', 'label' => [ 'de_DE' => 'Fokus', 'en_US' => 'Focus' ], 'hint' => [ 'de_DE' => 'Welcher Teil des Bildes sichtbar bleibt, wenn es zugeschnitten wird.', 'en_US' => 'Which part of the picture stays visible when it is cropped.' ] ],
		'veil'   => [ 'type' => 'choice', 'options' => [ 'standard', 'light', 'none', 'bright' ], 'labels' => [ 'standard' => [ 'de_DE' => 'Standard', 'en_US' => 'Default' ], 'light' => [ 'de_DE' => 'Leicht – nur große Titel', 'en_US' => 'Light – large titles only' ], 'none' => [ 'de_DE' => 'Ohne – nur für Text auf einer Karte', 'en_US' => 'None – only for text on a card' ], 'bright' => [ 'de_DE' => 'Hell, dunkle Schrift', 'en_US' => 'Bright, dark text' ] ], 'default' => 'standard', 'label' => [ 'de_DE' => 'Schleier', 'en_US' => 'Veil' ], 'hint' => [ 'de_DE' => 'Liegt über dem Bild, damit die Schrift lesbar bleibt.', 'en_US' => 'Covers the picture so that the text stays legible.' ] ],
		'dim'    => [ 'type' => 'bool', 'default' => false, 'label' => [ 'de_DE' => 'Kräftig', 'en_US' => 'Strong' ], 'hint' => [ 'de_DE' => 'Der Schleier wird dichter. Gilt nur beim Schleier „Standard“.', 'en_US' => 'The veil gets denser. Applies only to the Default veil.' ] ],
		'height' => [ 'type' => 'choice', 'options' => [ 'auto', '60', '80', '100' ], 'labels' => [ 'auto' => [ 'de_DE' => 'Automatisch', 'en_US' => 'Automatic' ], '60' => [ 'de_DE' => '60 %', 'en_US' => '60 %' ], '80' => [ 'de_DE' => '80 %', 'en_US' => '80 %' ], '100' => [ 'de_DE' => 'Volle Höhe', 'en_US' => 'Full height' ] ], 'default' => 'auto', 'label' => [ 'de_DE' => 'Höhe', 'en_US' => 'Height' ] ],
		'valign' => [ 'type' => 'choice', 'options' => [ 'start', 'center', 'end' ], 'labels' => [ 'start' => [ 'de_DE' => 'Oben', 'en_US' => 'Top' ], 'center' => [ 'de_DE' => 'Mitte', 'en_US' => 'Middle' ], 'end' => [ 'de_DE' => 'Unten', 'en_US' => 'Bottom' ] ], 'default' => 'center', 'label' => [ 'de_DE' => 'Lage des Inhalts', 'en_US' => 'Place of the content' ], 'hint' => [ 'de_DE' => 'Wirkt nur mit einer Höhe.', 'en_US' => 'Applies only with a height.' ] ],
	],
];
