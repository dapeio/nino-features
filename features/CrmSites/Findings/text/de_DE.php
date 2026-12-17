<?php
declare(strict_types=1);

// The sentences of the findings of the websites, in German: they stand in the report of the Sysadmin feature of this site, in the language of the site (see Findings). %host and %minutes are places for a value
return [
	'down' => 'Der Status der Webseite %host lässt sich seit mehr als %minutes Minuten nicht abrufen.',
	'network' => 'Der Status keiner der abgerufenen Webseiten lässt sich abrufen. Vermutlich hat das CRM keine Verbindung ins Internet.',
	'warning' => 'Die Webseite %host meldet selbst eine Warnung oder einen Fehler.',
];
