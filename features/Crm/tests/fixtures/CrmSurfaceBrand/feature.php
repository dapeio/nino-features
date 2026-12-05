<?php
// The class is not declared here: the folder can only serve \Nino\Modules\CrmSurfaceBrand. A feature of the suite of the surface, made in the sandbox of the suite and never a feature of the catalogue: it puts two style sheets
// into the bundle of the site through the key 'assets' of its manifest, the way a feature does, and the suite writes the brand into them
return [
	'key'					=> 'crm-surface-brand',
	'name'				=> [ 'en_US' => 'CRM surface brand', 'de_DE' => 'CRM-Oberflächen-Marke' ],
	'description'	=> [
		'en_US' => 'Two style sheets in the bundle of the site, written by the suite of the surface, so that the suite can say which brand the pages load. Never a feature of the catalogue.',
		'de_DE' => 'Zwei Stilblätter im Bündel der Website, von der Suite der Oberfläche geschrieben, damit die Suite sagen kann, welche Marke die Seiten laden. Nie ein Feature des Katalogs.',
	],
	'manual'			=> [ 'shortcodes' => [], 'markup' => [], 'routes' => [], 'panel' => [], 'callbacks' => [], 'install' => [] ],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [],
	'data'				=> [],
	'settings'		=> [],
	'assets'			=> [ '/features/CrmSurfaceBrand/assets/brand.css', '/features/CrmSurfaceBrand/assets/over.css' ],
];
