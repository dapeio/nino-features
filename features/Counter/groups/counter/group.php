<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Zähler', 'en_US' => 'Counter' ],
	'tokens' => [
		'counter.size' => [ 'token' => '--counter-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße der Zahl', 'en_US' => 'Font size of the number' ] ],
		'counter.weight' => [ 'token' => '--counter-weight', 'kind' => 'number', 'min' => 100, 'max' => 900, 'step' => 100, 'label' => [ 'de_DE' => 'Schriftstärke der Zahl', 'en_US' => 'Font weight of the number' ] ],
		'counter.colour' => [ 'token' => '--counter-colour', 'kind' => 'colour', 'label' => [ 'de_DE' => 'Farbe der Zahl', 'en_US' => 'Colour of the number' ] ],
		'counter.label-size' => [ 'token' => '--counter-label-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße der Beschriftung', 'en_US' => 'Font size of the label' ] ],
		'counter.gap' => [ 'token' => '--counter-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand zwischen Zahl und Beschriftung', 'en_US' => 'Space between the number and the label' ] ],
		'counter.order' => [ 'token' => '--counter-order', 'kind' => 'choice', 'options' => [ 'number-first' => [ 'de_DE' => 'Zahl zuerst', 'en_US' => 'Number first' ], 'label-first' => [ 'de_DE' => 'Beschriftung zuerst', 'en_US' => 'Label first' ] ], 'label' => [ 'de_DE' => 'Reihenfolge', 'en_US' => 'Order' ] ],
	],
];
