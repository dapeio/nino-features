<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Listen', 'en_US' => 'Lists' ],
	'tokens' => [
		'collection-list.gap' => [ 'token' => '--collection-list-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Zeilen einer Liste', 'en_US' => 'Space between the rows of a list' ] ],
		'collection-filter.gap' => [ 'token' => '--collection-filter-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Filterknöpfe', 'en_US' => 'Space between the filter buttons' ] ],
		'collection-filter.radius' => [ 'token' => '--collection-filter-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Rundung der Filterknöpfe', 'en_US' => 'Radius of the filter buttons' ] ],
		'collection-list.columns' => [ 'token' => '--collection-list-columns', 'kind' => 'number', 'min' => 1, 'max' => 2, 'step' => 1, 'label' => [ 'de_DE' => 'Spalten ab 768 px', 'en_US' => 'Columns from 768 px' ] ],
		'collection-list.display' => [ 'token' => '--collection-list-display', 'kind' => 'choice', 'options' => [ 'flex' => [ 'de_DE' => 'Zeilen untereinander', 'en_US' => 'Rows one below the other' ], 'block' => [ 'de_DE' => 'Spaltensatz', 'en_US' => 'Column flow' ] ], 'label' => [ 'de_DE' => 'Satz der Zeilen ab 768 px', 'en_US' => 'Flow of the rows from 768 px' ] ],
	],
];
