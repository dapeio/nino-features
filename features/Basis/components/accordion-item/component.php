<?php
declare(strict_types=1);

return [
	'group'      => 'accordion',
	'label'      => [ 'de_DE' => 'Eintrag', 'en_US' => 'Entry' ],
	'icon'       => 'chevron-down',
	'in'         => [ 'accordion' ],
	'offers'     => [ 'flow' ],
	'attributes' => [
		'id'    => [ 'type' => 'id', 'default' => '', 'label' => [ 'de_DE' => 'Id', 'en_US' => 'Id' ] ],
		'title' => [ 'type' => 'text', 'default' => '', 'label' => [ 'de_DE' => 'Titel', 'en_US' => 'Title' ] ],
		'tag'   => [ 'type' => 'choice', 'options' => [ 'div', 'h2', 'h3', 'h4' ], 'labels' => [ 'div' => [ 'de_DE' => 'Ohne Überschrift', 'en_US' => 'No heading' ], 'h2' => [ 'de_DE' => 'Überschrift 2', 'en_US' => 'Heading 2' ], 'h3' => [ 'de_DE' => 'Überschrift 3', 'en_US' => 'Heading 3' ], 'h4' => [ 'de_DE' => 'Überschrift 4', 'en_US' => 'Heading 4' ] ], 'default' => 'h3', 'class' => false, 'label' => [ 'de_DE' => 'Element', 'en_US' => 'Element' ] ],
	],
];
