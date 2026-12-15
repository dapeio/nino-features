<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Social-Links', 'en_US' => 'Social links' ],
	'tokens' => [
		'social.size' => [ 'token' => '--social-size', 'kind' => 'length', 'label' => [ 'de_DE' => 'Größe eines Icons', 'en_US' => 'Size of an icon' ] ],
		'social.direction' => [ 'token' => '--social-direction', 'kind' => 'choice', 'options' => [ 'row' => [ 'de_DE' => 'Nebeneinander', 'en_US' => 'In a row' ], 'column' => [ 'de_DE' => 'Untereinander', 'en_US' => 'Stacked' ] ], 'label' => [ 'de_DE' => 'Richtung der Links', 'en_US' => 'Direction of the links' ] ],
		'social.gap'  => [ 'token' => '--social-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Links', 'en_US' => 'Space between the links' ] ],
	],
];
