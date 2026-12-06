<?php
// The class is not declared here: the folder can only serve \Nino\Modules\CrmPageProbe. A package of the suite of CrmMediareview, made in the sandbox of the suite and never a feature of the catalogue: it answers the hook of the page
// of a file with the text the suite sets in app data, so that the answers the package must not trust can be given
return [
	'key'					=> 'crm-page-probe',
	'name'				=> [ 'en_US' => 'CRM page probe', 'de_DE' => 'CRM-Seitenprobe' ],
	'description'	=> [
		'en_US' => 'A package that answers the hook of the page of a file with what the suite sets in app data.',
		'de_DE' => 'Ein Paket, das auf den Haken der Seite einer Datei mit dem antwortet, was die Suite in den App-Daten setzt.',
	],
	'manual'			=> [ 'shortcodes' => [], 'markup' => [], 'routes' => [], 'panel' => [], 'callbacks' => [], 'install' => [] ],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'crm' ],
	'data'				=> [],
	'settings'		=> [],
];
