<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Buttons', 'en_US' => 'Buttons' ],
	'tokens' => [
		'button.space' => [ 'token' => '--button-space', 'kind' => 'space', 'label' => [ 'de_DE' => 'Innenabstand', 'en_US' => 'Padding' ] ],
		'button.radius' => [ 'token' => '--button-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Rundung', 'en_US' => 'Radius' ] ],
		'button.size' => [ 'token' => '--button-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße', 'en_US' => 'Font size' ] ],
		'button.size-s' => [ 'token' => '--button-size-s', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße klein', 'en_US' => 'Font size, small' ] ],
		'button.size-l' => [ 'token' => '--button-size-l', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße groß', 'en_US' => 'Font size, large' ] ],
		'button.height' => [ 'token' => '--button-height', 'kind' => 'length', 'label' => [ 'de_DE' => 'Mindesthöhe', 'en_US' => 'Minimum height' ] ],
		'button.height-s' => [ 'token' => '--button-height-s', 'kind' => 'length', 'label' => [ 'de_DE' => 'Mindesthöhe klein', 'en_US' => 'Minimum height, small' ] ],
		'button.height-l' => [ 'token' => '--button-height-l', 'kind' => 'length', 'label' => [ 'de_DE' => 'Mindesthöhe groß', 'en_US' => 'Minimum height, large' ] ],
		'button.space-inline' => [ 'token' => '--button-space-inline', 'kind' => 'space', 'label' => [ 'de_DE' => 'Innenabstand an den Seiten', 'en_US' => 'Padding at the sides' ] ],
		'button.line' => [ 'token' => '--button-line', 'kind' => 'length', 'label' => [ 'de_DE' => 'Stärke der Linie', 'en_US' => 'Width of the line' ] ],
		'button.weight' => [ 'token' => '--button-weight', 'kind' => 'number', 'min' => 100, 'max' => 900, 'step' => 100, 'label' => [ 'de_DE' => 'Schriftstärke', 'en_US' => 'Font weight' ] ],
		'button.transform' => [ 'token' => '--button-transform', 'kind' => 'choice', 'options' => [ 'none' => [ 'de_DE' => 'Wie geschrieben', 'en_US' => 'As written' ], 'uppercase' => [ 'de_DE' => 'Großbuchstaben', 'en_US' => 'Capital letters' ] ], 'label' => [ 'de_DE' => 'Schreibweise', 'en_US' => 'Letter case' ] ],
		'button.tracking' => [ 'token' => '--button-tracking', 'kind' => 'length', 'signed' => true, 'label' => [ 'de_DE' => 'Laufweite', 'en_US' => 'Letter spacing' ] ],
		'button.icon-gap' => [ 'token' => '--button-icon-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand zum Symbol', 'en_US' => 'Space to the symbol' ] ],
		'button-group.gap' => [ 'token' => '--button-group-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Lücke zwischen den Knöpfen', 'en_US' => 'Gap between the buttons' ] ],
		'button.fill' => [ 'token' => '--button-fill', 'kind' => 'colour', 'label' => [ 'de_DE' => 'Fläche', 'en_US' => 'Fill' ] ],
		'button.text' => [ 'token' => '--button-text', 'kind' => 'colour', 'label' => [ 'de_DE' => 'Schriftfarbe', 'en_US' => 'Colour of the words' ] ],
		'button.gradient' => [ 'token' => '--button-gradient', 'kind' => 'gradient', 'label' => [ 'de_DE' => 'Verlauf', 'en_US' => 'Gradient' ] ],
		'button-group.direction' => [ 'token' => '--button-group-direction', 'kind' => 'choice', 'options' => [ 'row' => [ 'de_DE' => 'Nebeneinander', 'en_US' => 'Side by side' ], 'column' => [ 'de_DE' => 'Untereinander', 'en_US' => 'Stacked' ] ], 'label' => [ 'de_DE' => 'Richtung', 'en_US' => 'Direction' ] ],
		'button-group.justify' => [ 'token' => '--button-group-justify', 'kind' => 'choice', 'options' => [ 'flex-start' => [ 'de_DE' => 'Am Anfang', 'en_US' => 'At the start' ], 'space-between' => [ 'de_DE' => 'Verteilt', 'en_US' => 'Spread' ] ], 'label' => [ 'de_DE' => 'Verteilung', 'en_US' => 'Distribution' ] ],
		'button-group.width' => [ 'token' => '--button-group-width', 'kind' => 'choice', 'options' => [ 'auto' => [ 'de_DE' => 'Wie die Knöpfe', 'en_US' => 'As the buttons' ], 'stretch' => [ 'de_DE' => 'Ganze Spalte', 'en_US' => 'Whole column' ] ], 'label' => [ 'de_DE' => 'Breite', 'en_US' => 'Width' ] ],
	],
];
