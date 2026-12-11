<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Icon', 'en_US' => 'Icon' ],
	'tokens' => [
		'icon.size-s' => [ 'token' => '--icon-size-s', 'kind' => 'length', 'label' => [ 'de_DE' => 'Größe klein', 'en_US' => 'Size, small' ] ],
		'icon.size' => [ 'token' => '--icon-size', 'kind' => 'length', 'label' => [ 'de_DE' => 'Größe', 'en_US' => 'Size' ] ],
		'icon.size-l' => [ 'token' => '--icon-size-l', 'kind' => 'length', 'label' => [ 'de_DE' => 'Größe groß', 'en_US' => 'Size, large' ] ],
		'icon.size-xl' => [ 'token' => '--icon-size-xl', 'kind' => 'length', 'label' => [ 'de_DE' => 'Größe sehr groß', 'en_US' => 'Size, very large' ] ],
		'icon.stroke' => [ 'token' => '--icon-stroke', 'kind' => 'number', 'min' => 0.5, 'max' => 3, 'step' => 0.25, 'label' => [ 'de_DE' => 'Strichstärke', 'en_US' => 'Stroke width' ] ],
		'icon.colour' => [ 'token' => '--icon-colour', 'kind' => 'colour', 'label' => [ 'de_DE' => 'Farbe', 'en_US' => 'Colour' ] ],
	],
];
