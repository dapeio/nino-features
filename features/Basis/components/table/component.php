<?php
declare(strict_types=1);

return [
	'group'      => 'table',
	'label'      => [ 'de_DE' => 'Tabelle', 'en_US' => 'Table' ],
	'icon'       => 'table',
	'in'         => [ 'flow', 'collection-filter' ],
	'offers'     => [ 'table', 'loop' ],
	'children'   => 'nodes',
	'source'     => 'text',
	'optional'   => true,
	'format'     => 'lines',
	'preview'    => 'table',
	'attributes' => [
		'head'    => [ 'type' => 'bool', 'default' => true, 'class' => false, 'label' => [ 'de_DE' => 'Erste Zeile ist der Kopf', 'en_US' => 'First row is the heading' ] ],
		'rowhead' => [ 'type' => 'bool', 'default' => false, 'class' => false, 'label' => [ 'de_DE' => 'Erste Spalte ist der Zeilenkopf', 'en_US' => 'First column is the row heading' ] ],
		'caption' => [ 'type' => 'text', 'default' => '', 'label' => [ 'de_DE' => 'Beschriftung', 'en_US' => 'Caption' ], 'hint' => [ 'de_DE' => 'Der Name der Tabelle für Screenreader', 'en_US' => 'The name of the table for screen readers' ] ],
		'numbers' => [ 'type' => 'choice', 'options' => [ 'auto', 'off' ], 'labels' => [ 'auto' => [ 'de_DE' => 'Automatisch', 'en_US' => 'Automatic' ], 'off' => [ 'de_DE' => 'Aus', 'en_US' => 'Off' ] ], 'default' => 'auto', 'class' => false, 'label' => [ 'de_DE' => 'Zahlen rechtsbündig', 'en_US' => 'Numbers to the right' ] ],
	],
];
