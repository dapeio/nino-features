<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Akkordeon', 'en_US' => 'Accordion' ],
	'tokens' => [
		'accordion.gap' => [ 'token' => '--accordion-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Einträge', 'en_US' => 'Space between the entries' ] ],
		'accordion.line' => [ 'token' => '--accordion-line', 'kind' => 'length', 'label' => [ 'de_DE' => 'Stärke der Linie', 'en_US' => 'Width of the line' ] ],
		'accordion.radius' => [ 'token' => '--accordion-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Rundung der Ecken', 'en_US' => 'Corner radius' ] ],
		'accordion-item.pad' => [ 'token' => '--accordion-item-pad', 'kind' => 'space', 'label' => [ 'de_DE' => 'Innenabstand', 'en_US' => 'Padding' ] ],
		'accordion-item.size' => [ 'token' => '--accordion-item-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße des Titels', 'en_US' => 'Font size of the title' ] ],
		'accordion-item.weight' => [ 'token' => '--accordion-item-weight', 'kind' => 'number', 'min' => 100, 'max' => 900, 'step' => 100, 'label' => [ 'de_DE' => 'Schriftstärke des Titels', 'en_US' => 'Font weight of the title' ] ],
		'accordion-item.marker' => [ 'token' => '--accordion-item-marker', 'kind' => 'choice', 'options' => [ 'plus' => [ 'de_DE' => 'Plus', 'en_US' => 'Plus' ], 'chevron' => [ 'de_DE' => 'Winkel', 'en_US' => 'Chevron' ], 'none' => [ 'de_DE' => 'Keines', 'en_US' => 'None' ] ], 'label' => [ 'de_DE' => 'Zeichen am Titel', 'en_US' => 'Mark at the title' ] ],
	],
];
