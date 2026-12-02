<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Countdown', 'en_US' => 'Countdown' ],
	'tokens' => [
		'countdown.size'   => [ 'token' => '--countdown-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Größe der Ziffern', 'en_US' => 'Size of the digits' ] ],
		'countdown.gap'    => [ 'token' => '--countdown-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Teile', 'en_US' => 'Space between the parts' ] ],
		'countdown.radius' => [ 'token' => '--countdown-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Ecken der Kacheln', 'en_US' => 'Corners of the tiles' ] ],
	],
];
