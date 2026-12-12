<?php
declare(strict_types=1);

return [
	'group'      => 'tabs',
	'label'      => [ 'de_DE' => 'Reiterfeld', 'en_US' => 'Tab' ],
	'icon'       => 'panel-top',
	'in'         => [ 'tabs' ],
	'offers'     => [ 'flow' ],
	'attributes' => [
		'id'    => [ 'type' => 'id', 'default' => '', 'label' => [ 'de_DE' => 'Id', 'en_US' => 'Id' ] ],
		'title' => [ 'type' => 'text', 'default' => '', 'label' => [ 'de_DE' => 'Titel', 'en_US' => 'Title' ] ],
	],
];
