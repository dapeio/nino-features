<?php
declare(strict_types=1);

return [
	'group'      => 'probe',
	'label'      => [ 'de_DE' => 'Kasten', 'en_US' => 'Box' ],
	'icon'       => 'columns-3',
	'in'         => [ 'flow' ],
	'offers'     => [ 'flow' ],
	'looks'      => [ 'soft' ],
	'labels'     => [ 'soft' => [ 'de_DE' => 'Weich', 'en_US' => 'Soft' ] ],
	'attributes' => [
		'id' => [ 'type' => 'id', 'default' => '', 'label' => [ 'de_DE' => 'Id', 'en_US' => 'Id' ] ],
	],
];
