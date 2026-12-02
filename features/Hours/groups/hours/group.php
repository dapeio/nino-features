<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Öffnungszeiten', 'en_US' => 'Opening hours' ],
	'tokens' => [
		'hours.width' => [ 'token' => '--hours-width', 'kind' => 'length', 'label' => [ 'de_DE' => 'Breite der Tabelle', 'en_US' => 'Width of the table' ] ],
		'hours.days' => [ 'token' => '--hours-days', 'kind' => 'length', 'label' => [ 'de_DE' => 'Breite der Tagesspalte', 'en_US' => 'Width of the day column' ] ],
		'hours.gap' => [ 'token' => '--hours-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand von Woche, Abweichungen und Hinweis', 'en_US' => 'Space between the week, the closures and the note' ] ],
		'hours.row-gap' => [ 'token' => '--hours-row-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Zeilen der Woche', 'en_US' => 'Space between the rows of the week' ] ],
	],
];
