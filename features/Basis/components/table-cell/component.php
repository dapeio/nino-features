<?php
declare(strict_types=1);

return [
	'group'      => 'table',
	'label'      => [ 'de_DE' => 'Zelle', 'en_US' => 'Cell' ],
	'icon'       => 'columns-3',
	'in'         => [ 'table-row' ],
	'source'     => 'text',
	'format'     => 'inline',
	'preview'    => 'cells',
	'attributes' => [
		'as' => [ 'type' => 'choice', 'options' => '\\Nino\\Modules\\Basis::formats', 'default' => '', 'class' => false, 'label' => [ 'de_DE' => 'Formatierung', 'en_US' => 'Formatting' ], 'hint' => [ 'de_DE' => 'Wie eine Zahl oder ein Datum geschrieben wird', 'en_US' => 'How a number or a date is written' ] ],
	],
];
