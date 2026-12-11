<?php
declare(strict_types=1);

return [
	'group'      => 'icon',
	'label'      => [ 'de_DE' => 'Icon', 'en_US' => 'Icon' ],
	'icon'       => 'check',
	'in'         => [ 'flow' ],
	'preview'    => 'image',
	'attributes' => [
		'name'  => [ 'type' => 'choice', 'options' => '\\Nino\\Modules\\Basis::icons', 'default' => 'check', 'class' => false, 'label' => [ 'de_DE' => 'Symbol', 'en_US' => 'Symbol' ] ],
		'size'  => [ 'type' => 'choice', 'options' => [ 's', 'm', 'l', 'xl' ], 'labels' => [ 's' => [ 'de_DE' => 'Klein', 'en_US' => 'Small' ], 'm' => [ 'de_DE' => 'Mittel', 'en_US' => 'Medium' ], 'l' => [ 'de_DE' => 'Groß', 'en_US' => 'Large' ], 'xl' => [ 'de_DE' => 'Sehr groß', 'en_US' => 'Very large' ] ], 'default' => 'm', 'label' => [ 'de_DE' => 'Größe', 'en_US' => 'Size' ] ],
		'label' => [ 'type' => 'text', 'default' => '', 'label' => [ 'de_DE' => 'Beschriftung', 'en_US' => 'Label' ],
			'hint' => [ 'de_DE' => 'Wird Screenreadern vorgelesen. Ohne Beschriftung dient das Icon nur der Zierde und wird übergangen.', 'en_US' => 'Read out by screen readers. Without a label the icon is decoration and is skipped.' ] ],
	],
];
