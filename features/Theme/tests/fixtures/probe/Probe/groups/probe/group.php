<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Probe', 'en_US' => 'Probe' ],
	'tokens' => [
		'probe-box.gap' => [ 'token' => '--probe-box-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Lücke', 'en_US' => 'Gap' ] ],
		'probe-box.size' => [ 'token' => '--probe-box-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße', 'en_US' => 'Font size' ] ],
		'probe-box.radius' => [ 'token' => '--probe-box-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Rundung', 'en_US' => 'Radius' ] ],
		'probe-box.weight' => [ 'token' => '--probe-box-weight', 'kind' => 'number', 'min' => 100, 'max' => 900, 'step' => 100, 'label' => [ 'de_DE' => 'Stärke', 'en_US' => 'Weight' ] ],
		'probe-box.fade' => [ 'token' => '--probe-box-fade', 'kind' => 'time', 'label' => [ 'de_DE' => 'Dauer', 'en_US' => 'Duration' ] ],
		'probe-box.case' => [ 'token' => '--probe-box-case', 'kind' => 'choice', 'options' => [ 'none' => [ 'de_DE' => 'Wie geschrieben', 'en_US' => 'As written' ], 'uppercase' => [ 'de_DE' => 'Großbuchstaben', 'en_US' => 'Capital letters' ] ], 'label' => [ 'de_DE' => 'Schreibweise', 'en_US' => 'Letter case' ] ],
		'probe-box.ink' => [ 'token' => '--probe-box-ink', 'kind' => 'colour', 'label' => [ 'de_DE' => 'Farbe', 'en_US' => 'Colour' ] ],
		'probe-box.face' => [ 'token' => '--probe-box-face', 'kind' => 'font', 'label' => [ 'de_DE' => 'Schrift', 'en_US' => 'Font' ] ],
		'probe-box.fill' => [ 'token' => '--probe-box-fill', 'kind' => 'gradient', 'label' => [ 'de_DE' => 'Verlauf', 'en_US' => 'Gradient' ] ],
	],
];
