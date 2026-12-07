<?php
// The class is not declared here: the folder can only serve \Nino\Modules\CrmFilesWithheld. A package of the suite of CrmFiles, made in the sandbox of the suite and never a feature of the catalogue: it holds the files of the projects back the way a package with an offer to answer does
return [
	'key'					=> 'crm-files-withheld',
	'name'				=> [ 'en_US' => 'CRM files withheld', 'de_DE' => 'CRM-Dateien zurückgehalten' ],
	'description'	=> [
		'en_US' => 'A package that holds the files of the projects back where the suite says so in app data.',
		'de_DE' => 'Ein Paket, das die Dateien der Projekte zurückhält, wo die Suite es in den App-Daten sagt.',
	],
	'manual'			=> [ 'shortcodes' => [], 'markup' => [], 'routes' => [], 'panel' => [], 'callbacks' => [], 'install' => [] ],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'crm', 'crm-files', 'crm-portal' ],
	'data'				=> [],
	'settings'		=> [],
];
