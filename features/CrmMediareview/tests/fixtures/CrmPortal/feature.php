<?php
// The class is not declared here: the folder can only serve \Nino\Modules\CrmPortal. A package of the suite of CrmMediareview, made in the sandbox of the suite and never a feature of the catalogue: it stands for the portal, which the
// package asks about - whether it is on - and which answers the hook of the page a link for a customer to a file leads to
return [
	'key'					=> 'crm-portal',
	'name'				=> [ 'en_US' => 'CRM portal stand-in', 'de_DE' => 'CRM-Portal-Platzhalter' ],
	'description'	=> [
		'en_US' => 'A package that is on where the portal would be: it answers the hook of the page of a file by what the suite sets in app data.',
		'de_DE' => 'Ein Paket, das an ist, wo das Portal wäre: Es antwortet auf den Haken der Seite einer Datei in der Weise, die die Suite in den App-Daten setzt.',
	],
	'manual'			=> [ 'shortcodes' => [], 'markup' => [], 'routes' => [], 'panel' => [], 'callbacks' => [], 'install' => [] ],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'crm' ],
	'data'				=> [],
	'settings'		=> [],
];
