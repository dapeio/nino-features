<?php
declare(strict_types=1);

return [
	'group'      => 'counter',
	'label'      => [ 'de_DE' => 'Zähler', 'en_US' => 'Counter' ],
	'icon'       => 'gauge',
	'in'         => [ 'flow' ],
	'source'     => 'none',
	'preview'    => 'block',
	'attributes' => [
		'to'       => [ 'type' => 'string', 'default' => '', 'class' => false, 'label' => [ 'de_DE' => 'Zahl', 'en_US' => 'Number' ],
			'hint' => [ 'de_DE' => 'Die Zahl, bis zu der gezählt wird: Ziffern, optional ein Minus und ein Punkt als Dezimalzeichen, ohne Tausenderzeichen, zum Beispiel 1250 oder 1250.5. Anders geschriebene Zahlen stehen wie geschrieben da und zählen nicht.', 'en_US' => 'The number to count up to: digits, an optional minus and a point as the decimal sign, no thousands sign, for example 1250 or 1250.5. A number written any other way stands as written and does not count.' ] ],
		'prefix'   => [ 'type' => 'string', 'default' => '', 'label' => [ 'de_DE' => 'Text davor', 'en_US' => 'Text before' ] ],
		'suffix'   => [ 'type' => 'string', 'default' => '', 'label' => [ 'de_DE' => 'Text danach', 'en_US' => 'Text after' ] ],
		'label'    => [ 'type' => 'text', 'default' => '', 'label' => [ 'de_DE' => 'Beschriftung', 'en_US' => 'Label' ] ],
		'duration' => [ 'type' => 'choice', 'options' => [ 'short', 'regular', 'long' ], 'default' => 'regular', 'class' => false, 'label' => [ 'de_DE' => 'Dauer', 'en_US' => 'Duration' ],
			'labels' => [ 'short' => [ 'de_DE' => 'Kurz', 'en_US' => 'Short' ], 'regular' => [ 'de_DE' => 'Normal', 'en_US' => 'Regular' ], 'long' => [ 'de_DE' => 'Lang', 'en_US' => 'Long' ] ] ],
	],
];
