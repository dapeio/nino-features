<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Einwilligung', 'en_US' => 'Consent' ],
	'tokens' => [
		'consent.space'  => [ 'token' => '--consent-space', 'kind' => 'space', 'label' => [ 'de_DE' => 'Innenabstand des Banners', 'en_US' => 'Space inside the banner' ] ],
		'consent.radius' => [ 'token' => '--consent-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Ecken des Banners', 'en_US' => 'Corners of the banner' ] ],
		'consent.gap'  => [ 'token' => '--consent-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand zwischen Text und Knöpfen', 'en_US' => 'Space between the text and the buttons' ] ],
		'consent.size' => [ 'token' => '--consent-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße des Banners', 'en_US' => 'Font size of the banner' ] ],
		'consent.button-pad' => [ 'token' => '--consent-button-pad', 'kind' => 'space', 'label' => [ 'de_DE' => 'Innenabstand der Knöpfe oben und unten', 'en_US' => 'Padding of the buttons at top and bottom' ] ],
	],
];
