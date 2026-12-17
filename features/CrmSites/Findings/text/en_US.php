<?php
declare(strict_types=1);

// The sentences of the findings of the websites, in English: they stand in the report of the Sysadmin feature of this site, in the language of the site (see Findings). %host and %minutes are places for a value
return [
	'down' => 'The status of the website %host could not be fetched for more than %minutes minutes.',
	'network' => 'The status of none of the websites that were asked could be fetched. The CRM probably has no connection to the internet.',
	'warning' => 'The website %host reports a warning or an error itself.',
];
