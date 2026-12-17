<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Bilder', 'en_US' => 'Images' ],
	'tokens' => [
		'image.radius' => [ 'token' => '--image-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Rundung', 'en_US' => 'Radius' ] ],
		'image.height' => [ 'token' => '--image-height', 'kind' => 'space', 'label' => [ 'de_DE' => 'Feste Höhe', 'en_US' => 'Fixed height' ] ],
		'image.caption-size' => [ 'token' => '--image-caption-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße der Bildunterschrift', 'en_US' => 'Font size of the caption' ] ],
		'image.grayscale' => [ 'token' => '--image-grayscale', 'kind' => 'number', 'min' => 0, 'max' => 1, 'step' => 0.05, 'label' => [ 'de_DE' => 'Graustufen', 'en_US' => 'Greyscale' ] ],
	],
];
