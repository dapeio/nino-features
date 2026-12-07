<?php
declare(strict_types=1);

/**
 *	Nino features
 *	catalogue.php	What the tests of the catalogue need to know about this feature (tests/declarations.php says the keys)
 */
return [
	// The package stores nothing about a visitor (no section of the privacy policy) and has no panel of the workbench - its script is one of the surface of the CRM
	// The page of the portal where a customer reads its dates, the words of its name, title and description come with the text files of the project
	'pages' => [ '/portal/dates' => 'install/manifest.php' ],
];
