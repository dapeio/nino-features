<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Zitat', 'en_US' => 'Quote' ],
	'tokens' => [
		'quote.size' => [ 'token' => '--quote-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße', 'en_US' => 'Font size' ] ],
		'quote.line' => [ 'token' => '--quote-line', 'kind' => 'length', 'label' => [ 'de_DE' => 'Stärke des Balkens', 'en_US' => 'Width of the bar' ] ],
		'quote.gap' => [ 'token' => '--quote-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand', 'en_US' => 'Gap' ] ],
	],
];
