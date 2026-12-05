<?php
// The class is not declared here: the folder can only serve \Nino\Modules\CrmPortalBrand. A feature of the suite of the portal, made in the sandbox of the suite and never a feature of the catalogue: it puts a style sheet
// into the bundle of the site through the key 'assets' of its manifest, the way a feature does, and the suite writes the brand into it
return [
	'key'					=> 'crm-portal-brand',
	'name'				=> [ 'en_US' => 'CRM portal brand', 'de_DE' => 'CRM-Portal-Marke' ],
	'description'	=> [
		'en_US' => 'A style sheet in the bundle of the site, written by the suite of the portal, so that the suite can say which brand the pages load. Never a feature of the catalogue.',
		'de_DE' => 'Ein Stilblatt im Bündel der Website, von der Suite des Portals geschrieben, damit die Suite sagen kann, welche Marke die Seiten laden. Nie ein Feature des Katalogs.',
	],
	'manual'			=> [ 'shortcodes' => [], 'markup' => [], 'routes' => [], 'panel' => [], 'callbacks' => [], 'install' => [] ],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [],
	'data'				=> [],
	'settings'		=> [],
	'assets'			=> [ '/features/CrmPortalBrand/assets/brand.css' ],
];
