<?php
// The class is not declared here: the folder can only serve \Nino\Modules\CrmFilesHold. A package of the suite of CrmFiles, made in the sandbox of the suite and never a feature of the catalogue: it is the package that
// listens to the hook that keeps a file or a folder from being deleted, removed from the server or moved, the way a package that has approvals would
return [
	'key'					=> 'crm-files-hold',
	'name'				=> [ 'en_US' => 'CRM files hold', 'de_DE' => 'CRM-Dateien-Halt' ],
	'description'	=> [
		'en_US' => 'A package that holds files: it answers the hook of CrmFiles by the mode the suite sets in app data.',
		'de_DE' => 'Ein Paket, das Dateien hält: Es antwortet auf den Haken von CrmFiles in der Weise, die die Suite in den App-Daten setzt.',
	],
	'manual'			=> [ 'shortcodes' => [], 'markup' => [], 'routes' => [], 'panel' => [], 'callbacks' => [], 'install' => [] ],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'crm', 'crm-files' ],
	'data'				=> [],
	'settings'		=> [],
];
