<?php
declare(strict_types=1);

return [
	'group'      => 'locale',
	'label'      => [ 'de_DE' => 'Sprachwahl', 'en_US' => 'Language switch' ],
	'icon'       => 'list',
	'in'         => [ 'flow', 'header-actions', 'footer-col' ],
	'preview'    => 'text',
	'attributes' => [
		'show'     => [ 'type' => 'choice', 'options' => [ 'name', 'code' ], 'labels' => [ 'name' => [ 'de_DE' => 'Name', 'en_US' => 'Name' ], 'code' => [ 'de_DE' => 'Kürzel', 'en_US' => 'Code' ] ], 'default' => 'name', 'label' => [ 'de_DE' => 'Sprache als', 'en_US' => 'Language as' ] ],
		'collapse' => [ 'type' => 'choice', 'options' => [ 'never', 'always' ], 'labels' => [ 'never' => [ 'de_DE' => 'Nie', 'en_US' => 'Never' ], 'always' => [ 'de_DE' => 'Immer', 'en_US' => 'Always' ] ], 'default' => 'never', 'label' => [ 'de_DE' => 'Aufklappen', 'en_US' => 'Fold' ] ],
		'current'  => [ 'type' => 'bool', 'default' => true, 'class' => false, 'label' => [ 'de_DE' => 'Aktuelle Sprache zeigen', 'en_US' => 'Show the current language' ] ],
	],
];
