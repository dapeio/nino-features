<?php
declare(strict_types=1);

return [
	'group'      => 'rating',
	'label'      => [ 'de_DE' => 'Bewertung', 'en_US' => 'Rating' ],
	'icon'       => 'check',
	'in'         => [ 'flow' ],
	'source'     => 'none',
	'preview'    => 'block',
	'attributes' => [
		'score' => [ 'type' => 'string', 'default' => '', 'class' => false, 'label' => [ 'de_DE' => 'Bewertung', 'en_US' => 'Score' ],
			'hint' => [ 'de_DE' => 'Eine Zahl von 0 bis 5 mit höchstens einer Nachkommastelle, geschrieben mit Punkt, zum Beispiel 4.8. Ohne gültige Zahl zeigt die Website nichts an.', 'en_US' => 'A number from 0 to 5 with at most one decimal, written with a point, for example 4.8. Without a valid number the website shows nothing.' ] ],
		'count' => [ 'type' => 'int', 'default' => 0, 'min' => 0, 'class' => false, 'label' => [ 'de_DE' => 'Zahl der Stimmen', 'en_US' => 'Number of votes' ],
			'hint' => [ 'de_DE' => 'Wie viele Bewertungen hinter der Zahl stehen. Bei 0 wird keine Zahl der Stimmen angezeigt.', 'en_US' => 'How many ratings the score is made of. With 0 no number of votes is shown.' ] ],
		'label' => [ 'type' => 'text', 'default' => '', 'class' => false, 'label' => [ 'de_DE' => 'Quelle', 'en_US' => 'Source' ] ],
		'href'  => [ 'type' => 'link', 'default' => '', 'class' => false, 'label' => [ 'de_DE' => 'Link der Quelle', 'en_US' => 'Link of the source' ],
			'hint' => [ 'de_DE' => 'Ohne Quelle wird kein Link angezeigt.', 'en_US' => 'Without a source no link is shown.' ] ],
		'show'  => [ 'type' => 'choice', 'options' => [ 'stars', 'both', 'value' ], 'default' => 'both', 'class' => false, 'label' => [ 'de_DE' => 'Anzeige', 'en_US' => 'Show' ],
			'labels' => [ 'stars' => [ 'de_DE' => 'Sterne', 'en_US' => 'Stars' ], 'both' => [ 'de_DE' => 'Sterne und Zahl', 'en_US' => 'Stars and number' ], 'value' => [ 'de_DE' => 'Zahl', 'en_US' => 'Number' ] ] ],
	],
];
