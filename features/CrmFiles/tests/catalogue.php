<?php
declare(strict_types=1);

/**
 *	Nino features
 *	catalogue.php	What the tests of the catalogue need to know about this feature (tests/declarations.php says the keys)
 */
return [
	// The section of the privacy policy stands at 892: the range of the features of 800-899 that the other features share
	'legal' => [ 800, 899 ],
	// The page of the portal where a customer sends files, the words of its name, title and description come with the text files of the project
	'pages' => [ '/portal/upload' => 'install/manifest.php' ],
];
