<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Formular', 'en_US' => 'Form' ],
	'tokens' => [
		'form.gap'    => [ 'token' => '--form-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Felder', 'en_US' => 'Space between the fields' ] ],
		'form.radius' => [ 'token' => '--form-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Ecken der Felder', 'en_US' => 'Corners of the fields' ] ],
		'form.size'   => [ 'token' => '--form-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße der Felder', 'en_US' => 'Text size of the fields' ] ],
		'form.label-size' => [ 'token' => '--form-label-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße der Beschriftung', 'en_US' => 'Text size of the labels' ] ],
		'form.label-weight' => [ 'token' => '--form-label-weight', 'kind' => 'number', 'min' => 100, 'max' => 900, 'step' => 100, 'label' => [ 'de_DE' => 'Schriftgewicht der Beschriftung', 'en_US' => 'Weight of the labels' ] ],
		'form.label-colour' => [ 'token' => '--form-label-colour', 'kind' => 'colour', 'label' => [ 'de_DE' => 'Farbe der Beschriftung', 'en_US' => 'Colour of the labels' ] ],
		'form.field-pad' => [ 'token' => '--form-field-pad', 'kind' => 'space', 'label' => [ 'de_DE' => 'Innenabstand der Felder an den Seiten', 'en_US' => 'Space inside the fields at the sides' ] ],
		'form.columns' => [ 'token' => '--form-columns', 'kind' => 'number', 'min' => 1, 'max' => 2, 'step' => 1, 'label' => [ 'de_DE' => 'Spalten', 'en_US' => 'Columns' ] ],
		'form.submit' => [ 'token' => '--form-submit', 'kind' => 'choice', 'options' => [ 'start' => [ 'de_DE' => 'Am Anfang', 'en_US' => 'At the start' ], 'full' => [ 'de_DE' => 'Über die ganze Breite', 'en_US' => 'Across the full width' ] ], 'label' => [ 'de_DE' => 'Knopf', 'en_US' => 'Button' ] ],
	],
];
