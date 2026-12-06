<?php
declare(strict_types=1);

/**
 *	Nino features
 *	catalogue.php	What the tests of the catalogue need to know about this feature (tests/declarations.php says the keys)
 */
return [
	// The section of the privacy policy stands at 893: the range of the features of 800-899 that the other features share
	'legal' => [ 800, 899 ],
	// The page of an event is no page with a name of its own in the text files: its route is a pattern (/<path>/*), and the title of the page is the title of the event, put in when the page is drawn
];
