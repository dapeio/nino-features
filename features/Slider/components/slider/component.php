<?php
declare(strict_types=1);

return [
	'group'      => 'slider',
	'label'      => [ 'de_DE' => 'Slider', 'en_US' => 'Slider' ],
	'icon'       => 'columns-3',
	'in'         => [ 'flow' ],
	'offers'     => [ 'slider', 'loop' ],
	'children'   => 'nodes',
	'preview'    => 'block',
	'attributes' => [
		'id'     => [ 'type' => 'id', 'default' => '', 'label' => [ 'de_DE' => 'Id', 'en_US' => 'Id' ] ],
		'show'   => [ 'type' => 'choice', 'options' => [ '1', '2', '3', '4' ], 'responsive' => true, 'default' => '1', 'label' => [ 'de_DE' => 'Sichtbare Folien', 'en_US' => 'Visible slides' ] ],
		'gap'    => [ 'type' => 'choice', 'options' => [ '0', '1', '2', '3', '4' ], 'default' => '2', 'label' => [ 'de_DE' => 'Abstand', 'en_US' => 'Gap' ] ],
		'arrows' => [ 'type' => 'bool', 'default' => true, 'class' => false, 'label' => [ 'de_DE' => 'Pfeile', 'en_US' => 'Arrows' ] ],
		'points' => [ 'type' => 'bool', 'default' => true, 'class' => false, 'label' => [ 'de_DE' => 'Punkte', 'en_US' => 'Points' ] ],
		'loop'   => [ 'type' => 'bool', 'default' => false, 'class' => false, 'label' => [ 'de_DE' => 'Umlauf', 'en_US' => 'Loop' ] ],
		'label'  => [ 'type' => 'text', 'default' => '', 'label' => [ 'de_DE' => 'Beschriftung', 'en_US' => 'Label' ] ],
	],
];
