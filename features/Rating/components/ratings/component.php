<?php
declare(strict_types=1);

return [
	'group'      => 'rating',
	'label'      => [ 'de_DE' => 'Bewertungen', 'en_US' => 'Ratings' ],
	'icon'       => 'list',
	'in'         => [ 'flow' ],
	'source'     => 'none',
	'preview'    => 'block',
	'attributes' => [
		'sort'  => [ 'type' => 'choice', 'options' => [ 'order', 'date', 'score', 'random' ], 'default' => 'order', 'class' => false, 'label' => [ 'de_DE' => 'Reihenfolge', 'en_US' => 'Order' ],
			'labels' => [ 'order' => [ 'de_DE' => 'Position', 'en_US' => 'Position' ], 'date' => [ 'de_DE' => 'Datum, neueste zuerst', 'en_US' => 'Date, newest first' ], 'score' => [ 'de_DE' => 'Bewertung, beste zuerst', 'en_US' => 'Score, best first' ], 'random' => [ 'de_DE' => 'Zufällig', 'en_US' => 'Random' ] ],
			'hint' => [ 'de_DE' => 'Einträge ohne Position oder Datum kommen zuletzt; bei gleicher Bewertung entscheidet die Position.', 'en_US' => 'Entries without a position or a date come last; with the same score the position decides.' ] ],
		'limit' => [ 'type' => 'int', 'default' => 3, 'min' => 0, 'max' => 100, 'class' => false, 'label' => [ 'de_DE' => 'Anzahl', 'en_US' => 'Number' ],
			'hint' => [ 'de_DE' => 'Wie viele Einträge höchstens angezeigt werden. Bei 0 sind es alle.', 'en_US' => 'The most entries that are shown. With 0 all of them are.' ] ],
		'show'  => [ 'type' => 'choice', 'options' => [ 'stars', 'both', 'value' ], 'default' => 'both', 'class' => false, 'label' => [ 'de_DE' => 'Anzeige', 'en_US' => 'Show' ],
			'labels' => [ 'stars' => [ 'de_DE' => 'Sterne', 'en_US' => 'Stars' ], 'both' => [ 'de_DE' => 'Sterne und Zahl', 'en_US' => 'Stars and number' ], 'value' => [ 'de_DE' => 'Zahl', 'en_US' => 'Number' ] ] ],
	],
];
