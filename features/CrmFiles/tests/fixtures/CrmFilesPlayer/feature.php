<?php
// The class is not declared here: the folder can only serve \Nino\Modules\CrmFilesPlayer. A package of the suite of CrmFiles, made in the sandbox of the suite and never a feature of the catalogue: it answers the hook of the player the way a package that plays files would
return [
	'key'					=> 'crm-files-player',
	'name'				=> [ 'en_US' => 'CRM files player', 'de_DE' => 'CRM-Dateien-Player' ],
	'description'	=> [
		'en_US' => 'A package that plays files: it answers the hook of the player with the markup the suite sets in app data.',
		'de_DE' => 'Ein Paket, das Dateien abspielt: Es antwortet auf den Haken des Players mit dem Markup, das die Suite in den App-Daten setzt.',
	],
	'manual'			=> [ 'shortcodes' => [], 'markup' => [], 'routes' => [], 'panel' => [], 'callbacks' => [], 'install' => [] ],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'crm', 'crm-files', 'crm-portal' ],
	'data'				=> [],
	'settings'		=> [],
];
