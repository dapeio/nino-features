<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Laufband', 'en_US' => 'Ticker' ],
	'tokens' => [
		'ticker.picture-height' => [ 'token' => '--ticker-picture-height', 'kind' => 'length', 'label' => [ 'de_DE' => 'Höhe der Bilder', 'en_US' => 'Height of the pictures' ] ],
		'ticker.grayscale' => [ 'token' => '--ticker-grayscale', 'kind' => 'number', 'min' => 0, 'max' => 1, 'step' => 0.05, 'label' => [ 'de_DE' => 'Graustufen', 'en_US' => 'Greyscale' ] ],
		'ticker.opacity' => [ 'token' => '--ticker-opacity', 'kind' => 'number', 'min' => 0.5, 'max' => 1, 'step' => 0.05, 'label' => [ 'de_DE' => 'Deckkraft', 'en_US' => 'Opacity' ] ],
	],
];
