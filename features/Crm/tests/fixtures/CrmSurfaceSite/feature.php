<?php
// The class is not declared here: the folder can only serve \Nino\Modules\CrmSurfaceSite. A feature of the suite of the surface, made in the sandbox of the suite and never a feature of the catalogue: it answers two pages of a website - the start page and /hostpage -
// and draws the draft of a preview on them, the way a feature of the website does, so that the suite can see what the host of the CRM does with a request that asks for one
return [
	'key'					=> 'crm-surface-site',
	'name'				=> [ 'en_US' => 'CRM surface site', 'de_DE' => 'CRM-Oberflächen-Website' ],
	'description'	=> [
		'en_US' => 'Two pages of a website that draw the draft of a preview, for the suite of the surface. Never a feature of the catalogue.',
		'de_DE' => 'Zwei Seiten einer Website, die den Entwurf einer Vorschau zeichnen, für die Suite der Oberfläche. Nie ein Feature des Katalogs.',
	],
	'manual'			=> [ 'shortcodes' => [], 'markup' => [], 'routes' => [], 'panel' => [], 'callbacks' => [], 'install' => [] ],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [],
	'data'				=> [],
	'settings'		=> [],
];
