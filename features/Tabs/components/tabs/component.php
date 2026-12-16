<?php
declare(strict_types=1);

return [
	'group'      => 'tabs',
	'label'      => [ 'de_DE' => 'Reiter', 'en_US' => 'Tabs' ],
	'icon'       => 'panels-top-left',
	'in'         => [ 'flow' ],
	'offers'     => [ 'tabs', 'loop' ],
	'children'   => 'nodes',
	'preview'    => 'block',
	'attributes' => [
		'id' => [ 'type' => 'id', 'default' => '', 'label' => [ 'de_DE' => 'Id', 'en_US' => 'Id' ] ],
	],
];
