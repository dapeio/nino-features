<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Galerie', 'en_US' => 'Gallery' ],
	'tokens' => [
		'gallery.gap' => [ 'token' => '--gallery-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Bilder', 'en_US' => 'Space between the pictures' ] ],
		'gallery.radius' => [ 'token' => '--gallery-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Ecken der Bilder', 'en_US' => 'Corners of the pictures' ] ],
		'gallery.ratio' => [ 'token' => '--gallery-ratio', 'kind' => 'choice', 'options' => [ 'auto' => [ 'de_DE' => 'Wie im Album', 'en_US' => 'As in the album' ], 'square' => [ 'de_DE' => 'Quadratisch', 'en_US' => 'Square' ] ], 'label' => [ 'de_DE' => 'Seitenverhältnis der Bilder', 'en_US' => 'Ratio of the pictures' ] ],
		'gallery.grayscale' => [ 'token' => '--gallery-grayscale', 'kind' => 'number', 'min' => 0, 'max' => 1, 'step' => 0.05, 'label' => [ 'de_DE' => 'Graustufen der Bilder', 'en_US' => 'Greyscale of the pictures' ] ],
	],
];
