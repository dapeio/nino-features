<?php
declare(strict_types=1);

return [
	'group'      => 'rating',
	'label'      => [ 'de_DE' => 'Einzelne Bewertung', 'en_US' => 'Single rating' ],
	'icon'       => 'check',
	'in'         => [ 'flow' ],
	'source'     => 'none',
	'preview'    => 'block',
	'attributes' => [
		'entry' => [ 'type' => 'choice', 'options' => '\\Nino\\Modules\\Rating::entryOptions', 'default' => '', 'class' => false, 'label' => [ 'de_DE' => 'Eintrag', 'en_US' => 'Entry' ],
			'hint' => [ 'de_DE' => 'Ein Eintrag des Elementtyps Bewertungen oder ein zufälliger sichtbarer. Ohne Wahl, bei einem gelöschten oder ausgeblendeten Eintrag zeigt die Website nichts.', 'en_US' => 'One entry of the element type Ratings or a random visible one. Without a choice, or with an entry that is gone or hidden, the website shows nothing.' ] ],
		'show'  => [ 'type' => 'choice', 'options' => [ 'stars', 'both', 'value' ], 'default' => 'both', 'class' => false, 'label' => [ 'de_DE' => 'Anzeige', 'en_US' => 'Show' ],
			'labels' => [ 'stars' => [ 'de_DE' => 'Sterne', 'en_US' => 'Stars' ], 'both' => [ 'de_DE' => 'Sterne und Zahl', 'en_US' => 'Stars and number' ], 'value' => [ 'de_DE' => 'Zahl', 'en_US' => 'Number' ] ] ],
	],
];
