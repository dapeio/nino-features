<?php
declare(strict_types=1);

return [
	'group'      => 'header',
	'label'      => [ 'de_DE' => 'Kopfbereich', 'en_US' => 'Header' ],
	'icon'       => 'panel-top',
	'in'         => [ 'page' ],
	'offers'     => [],
	'deep'       => [ 'header' ],
	'block'      => 'header',
	'attributes' => [
		'id' => [ 'type' => 'id', 'default' => '', 'label' => [ 'de_DE' => 'Id', 'en_US' => 'Id' ] ],
		'sticky' => [ 'type' => 'bool', 'default' => false, 'label' => [ 'de_DE' => 'Bleibt oben stehen', 'en_US' => 'Stays at the top' ] ],
		'over' => [ 'type' => 'bool', 'default' => false, 'label' => [ 'de_DE' => 'Über dem ersten Bild', 'en_US' => 'Over the first picture' ], 'hint' => [ 'de_DE' => 'Wirkt nur, wenn der erste Abschnitt der Seite ein Bild im Hintergrund hat. Gut lesbar ist der Kopf beim Schleier „Standard“, wenn der Inhalt nicht unten steht.', 'en_US' => 'Applies only where the first section of the page has a picture behind its content. The header is legible over the Default veil unless the content sits at the bottom.' ] ],
		'ground' => [ 'type' => 'choice', 'options' => [ 'base', 'alt', 'tint', 'primary', 'dark', 'gradient-1', 'gradient-2' ], 'labels' => [ 'base' => [ 'de_DE' => 'Standard', 'en_US' => 'Default' ], 'alt' => [ 'de_DE' => 'Abgesetzt', 'en_US' => 'Offset' ], 'tint' => [ 'de_DE' => 'Getönt', 'en_US' => 'Tinted' ], 'primary' => [ 'de_DE' => 'Markenfarbe', 'en_US' => 'Brand color' ], 'dark' => [ 'de_DE' => 'Dunkel', 'en_US' => 'Dark' ], 'gradient-1' => [ 'de_DE' => 'Verlauf 1', 'en_US' => 'Gradient 1' ], 'gradient-2' => [ 'de_DE' => 'Verlauf 2', 'en_US' => 'Gradient 2' ] ], 'default' => 'base', 'label' => [ 'de_DE' => 'Grund', 'en_US' => 'Ground' ] ],
		'image'  => [ 'type' => 'image', 'default' => '', 'label' => [ 'de_DE' => 'Bild im Hintergrund', 'en_US' => 'Picture behind the content' ] ],
		'picture' => [ 'type' => 'choice', 'options' => [ 'on', 'off' ], 'labels' => [ 'on' => [ 'de_DE' => 'Zeigen', 'en_US' => 'Show' ], 'off' => [ 'de_DE' => 'Verbergen', 'en_US' => 'Hide' ] ], 'default' => 'on', 'label' => [ 'de_DE' => 'Hintergrundbild zeigen', 'en_US' => 'Show background picture' ] ],
		'dim'    => [ 'type' => 'bool', 'default' => false, 'label' => [ 'de_DE' => 'Kräftig', 'en_US' => 'Strong' ] ],
		'height' => [ 'type' => 'choice', 'options' => [ 'auto', '60', '80', '100' ], 'labels' => [ 'auto' => [ 'de_DE' => 'Automatisch', 'en_US' => 'Automatic' ], '60' => [ 'de_DE' => '60 %', 'en_US' => '60 %' ], '80' => [ 'de_DE' => '80 %', 'en_US' => '80 %' ], '100' => [ 'de_DE' => 'Volle Höhe', 'en_US' => 'Full height' ] ], 'default' => 'auto', 'label' => [ 'de_DE' => 'Höhe', 'en_US' => 'Height' ] ],
	],
];
