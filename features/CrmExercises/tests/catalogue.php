<?php
declare(strict_types=1);

/**
 *	Nino features
 *	catalogue.php	What the tests of the catalogue need to know about this feature (tests/declarations.php says the keys)
 */
return [
	// The range of its section of the privacy policy, the same as the other features of 800-899 (the shared range is the rule of tests/legal-smoke.php); the section stands at 895
	'legal' => [ 800, 899 ],
	// The page of the portal where a client reads the exercises of its plan, the words of its name, title and description come with the text files of the project
	'pages' => [ '/portal/exercises' => 'install/manifest.php' ],
];
