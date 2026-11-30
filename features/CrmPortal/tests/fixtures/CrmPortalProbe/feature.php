<?php
// The class is not declared here: the folder can only serve \Nino\Modules\CrmPortalProbe. A package of the suite of the portal, made in the sandbox of the suite and never a feature of the catalogue: it docks to the places the portal
// offers to other packages - the condition of the data of a client, the paths of its endpoints, the rows of the card of the activity - and to the places of the core that the portal answers for it, to show that a package can, without the portal naming it
return [
	'key'					=> 'crm-portal-probe',
	'name'				=> [ 'en_US' => 'CRM portal probe', 'de_DE' => 'CRM-Portal-Probe' ],
	'description'	=> [
		'en_US' => 'A package that docks to the places of the portal: the condition of the data of a client, the paths its endpoints use and the rows of the activity of the portal.',
		'de_DE' => 'Ein Paket, das an den Stellen des Portals andockt: die Bedingung für die Daten eines Kunden, die Pfade seiner Endpunkte und die Zeilen der Aktivität des Portals.',
	],
	'manual'			=> [ 'shortcodes' => [], 'markup' => [], 'routes' => [], 'panel' => [], 'callbacks' => [], 'install' => [] ],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'crm', 'crm-portal' ],
	'data'				=> [],
	'settings'		=> [],
];
