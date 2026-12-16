<?php
declare(strict_types=1);

return [
	'group'      => 'accordion',
	'label'      => [ 'de_DE' => 'Akkordeon', 'en_US' => 'Accordion' ],
	'icon'       => 'rows-2',
	'in'         => [ 'flow' ],
	'offers'     => [ 'accordion', 'loop' ],
	'children'   => 'nodes',
	'preview'    => 'block',
	'attributes' => [
		'id'     => [ 'type' => 'id', 'default' => '', 'label' => [ 'de_DE' => 'Id', 'en_US' => 'Id' ] ],
		'single' => [ 'type' => 'bool', 'default' => true, 'label' => [ 'de_DE' => 'Nur ein Eintrag offen', 'en_US' => 'Only one entry open' ] ],
		'open'   => [ 'type' => 'choice', 'options' => [ 'none', 'first' ], 'labels' => [ 'none' => [ 'de_DE' => 'Keiner', 'en_US' => 'None' ], 'first' => [ 'de_DE' => 'Der erste Eintrag', 'en_US' => 'The first entry' ] ], 'default' => 'none', 'label' => [ 'de_DE' => 'Anfangs offen', 'en_US' => 'Open at first' ] ],
	],
];
