<?php
declare(strict_types=1);

return [
	'group'      => 'quote',
	'label'      => [ 'de_DE' => 'Zitat', 'en_US' => 'Quote' ],
	'icon'       => 'quote',
	'in'         => [ 'flow' ],
	'source'     => 'text',
	'format'     => 'lines',
	'preview'    => 'text',
	'attributes' => [
		'name'  => [ 'type' => 'text', 'default' => '', 'label' => [ 'de_DE' => 'Name', 'en_US' => 'Name' ] ],
		'role'  => [ 'type' => 'text', 'default' => '', 'label' => [ 'de_DE' => 'Rolle', 'en_US' => 'Role' ] ],
		'image' => [ 'type' => 'image', 'default' => '', 'label' => [ 'de_DE' => 'Porträt', 'en_US' => 'Portrait' ] ],
		'href'  => [ 'type' => 'link', 'default' => '', 'label' => [ 'de_DE' => 'Quelle', 'en_US' => 'Source' ] ],
	],
];
