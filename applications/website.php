<?php
// An application: a named set of features that work together, and the place to start in. See README.md
return [
	'key'					=> 'website',
	'name'				=> [ 'en_US' => 'Website', 'de_DE' => 'Website' ],
	'description'	=> [
		'en_US' => 'A website you compose and style yourself, with a consent banner, forms, a dark mode and search engine settings.',
		'de_DE' => 'Eine Website, die Du selbst aufbaust und gestaltest, mit Einwilligungsbanner, Formularen, Dunkelmodus und Suchmaschineneinstellungen.',
	],
	'features'		=> [ 'basis', 'design', 'theme', 'builder', 'theme-catalogue', 'forms', 'consent', 'modeswitch', 'seo' ],
	'next'				=> '/_admin/#builder',
	'start'				=> 'own',
	'menu'				=> null,
];
