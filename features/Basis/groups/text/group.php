<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Textblöcke', 'en_US' => 'Text blocks' ],
	'tokens' => [
		'text.size' => [ 'token' => '--text-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße', 'en_US' => 'Font size' ] ],
		'text.gap' => [ 'token' => '--text-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand zwischen Absätzen', 'en_US' => 'Gap between paragraphs' ] ],
		'text.size-s' => [ 'token' => '--text-size-s', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße klein', 'en_US' => 'Font size, small' ] ],
		'text.size-l' => [ 'token' => '--text-size-l', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße groß', 'en_US' => 'Font size, large' ] ],
		'text.measure' => [ 'token' => '--text-measure', 'kind' => 'length', 'label' => [ 'de_DE' => 'Größte Breite einer Zeile', 'en_US' => 'Widest line' ] ],
		'text.columns' => [ 'token' => '--text-columns', 'kind' => 'number', 'min' => 0, 'max' => 2, 'step' => 1, 'label' => [ 'de_DE' => 'Spalten ab 768 px (0: keine)', 'en_US' => 'Columns from 768 px (0: none)' ] ],
	],
];
