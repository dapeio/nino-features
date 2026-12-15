<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Reiter', 'en_US' => 'Tabs' ],
	'tokens' => [
		'tabs.gap' => [ 'token' => '--tabs-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand zwischen Leiste und Feldern', 'en_US' => 'Space between the bar and the fields' ] ],
		'tabs.line' => [ 'token' => '--tabs-line', 'kind' => 'length', 'label' => [ 'de_DE' => 'Stärke der Linie', 'en_US' => 'Width of the line' ] ],
		'tabs.width' => [ 'token' => '--tabs-width', 'kind' => 'choice', 'options' => [ 'auto' => [ 'de_DE' => 'So breit wie die Beschriftung', 'en_US' => 'As wide as the label' ], 'equal' => [ 'de_DE' => 'Gleich breit', 'en_US' => 'Equal' ] ], 'label' => [ 'de_DE' => 'Breite der Reiter', 'en_US' => 'Width of the tabs' ] ],
		'tabs.align' => [ 'token' => '--tabs-align', 'kind' => 'choice', 'options' => [ 'start' => [ 'de_DE' => 'Am Anfang', 'en_US' => 'At the start' ], 'center' => [ 'de_DE' => 'Mittig', 'en_US' => 'Centred' ] ], 'label' => [ 'de_DE' => 'Ausrichtung der Leiste', 'en_US' => 'Alignment of the bar' ] ],
		'tab.pad' => [ 'token' => '--tab-pad', 'kind' => 'space', 'label' => [ 'de_DE' => 'Innenabstand', 'en_US' => 'Padding' ] ],
		'tab.size' => [ 'token' => '--tab-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße', 'en_US' => 'Font size' ] ],
		'tab.weight' => [ 'token' => '--tab-weight', 'kind' => 'number', 'min' => 100, 'max' => 900, 'step' => 100, 'label' => [ 'de_DE' => 'Schriftstärke', 'en_US' => 'Font weight' ] ],
		'tab.radius' => [ 'token' => '--tab-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Rundung', 'en_US' => 'Radius' ] ],
	],
];
