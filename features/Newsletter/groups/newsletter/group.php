<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Newsletter', 'en_US' => 'Newsletter' ],
	'tokens' => [
		'newsletter-signup.gap'    => [ 'token' => '--newsletter-signup-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Felder', 'en_US' => 'Space between the fields' ] ],
		'newsletter-signup.radius' => [ 'token' => '--newsletter-signup-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Ecken der Felder', 'en_US' => 'Corners of the fields' ] ],
		'newsletter-signup.size'   => [ 'token' => '--newsletter-signup-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße der Felder', 'en_US' => 'Text size of the fields' ] ],
		'newsletter-result.gap'    => [ 'token' => '--newsletter-result-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Teile der Antwortseite', 'en_US' => 'Space between the parts of the answer page' ] ],
	],
];
