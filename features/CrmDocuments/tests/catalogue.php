<?php
declare(strict_types=1);

/**
 *	Nino features
 *	catalogue.php	What the tests of the catalogue need to know about this feature (tests/declarations.php says the keys)
 */
return [
	// The section of the privacy policy of the features stands in 800-899: the range the features share
	'legal' => [ 800, 899 ],
	// The page of the portal where a customer reads the released documents, the words of its name, title and description come with the text files of the project
	'pages' => [ '/portal/documents' => 'install/manifest.php' ],
];
