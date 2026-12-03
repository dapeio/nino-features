<?php
declare(strict_types=1);

/**
 *	Nino features
 *	catalogue.php	What the tests of the catalogue need to know about this feature (tests/declarations.php says the keys)
 */
return [
	// The range of its section of the privacy policy, the same as the other features of 800-899 (the shared range is the rule of tests/legal-smoke.php); the section stands at 890
	'legal' => [ 800, 899 ],
	// The pages of the portal, the words of their names, titles and descriptions come with the text files of the project
	'pages' => [ '/portal' => 'install/manifest.php', '/portal/projects' => 'install/manifest.php', '/portal/my-data' => 'install/manifest.php', '/portal/privacy' => 'install/manifest.php' ],
];
