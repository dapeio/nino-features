<?php
// The Newsletter feature's own workbench strings, merged into its fills
// while the feature is active (see the panel's text()) - same keys and
// shape the editor's own text/<locale>.php has
return [
	'[[/_admin/nav/newsletter]]'							=> 'Newsletter',
	'[[/_admin/dashboard/label/newsletter]]'	=> 'Newsletter-Abonnenten',

	'[[/_admin/newsletter/error/load]]'				=> 'Die Abonnenten konnten nicht geladen werden. Versuch es gleich noch einmal.',
	'[[/_admin/newsletter/error/delete]]'			=> 'Die Adresse konnte nicht gelöscht werden. Versuch es gleich noch einmal.',
	'[[/_admin/error/newsletter_copy]]'				=> 'Die BCC-Zeile konnte nicht kopiert werden. Markiere die Adressen und kopiere sie mit der Tastatur.',
	'[[/_admin/newsletter/empty]]'						=> 'Noch keine Anmeldungen.',
	'[[/_admin/newsletter/emptyfilter]]'			=> 'Keine Anmeldungen mit diesem Status.',
	'[[/_admin/newsletter/nomatch]]'					=> 'Keine Anmeldungen gefunden.',

	'[[/_admin/newsletter/label/subscribers]]'	=> 'Abonnenten',
	'[[/_admin/newsletter/label/waiting]]'	=> 'Wartet auf Bestätigung',
	'[[/_admin/newsletter/label/last]]'	=> 'Letzte Anmeldung',
	'[[/_admin/newsletter/label/search]]'			=> 'Abonnenten suchen',
	'[[/_admin/newsletter/label/mail]]'				=> 'E-Mail',
	'[[/_admin/newsletter/label/delete-of]]'				=> '„%s“ löschen',
	'[[/_admin/newsletter/label/status]]'			=> 'Status',
	'[[/_admin/newsletter/label/date]]'				=> 'Datum',
	'[[/_admin/newsletter/label/copy-bcc]]'		=> 'BCC-Zeile kopieren',
	'[[/_admin/newsletter/label/export]]'			=> 'Als CSV exportieren',
	'[[/_admin/newsletter/label/filename]]'		=> 'newsletter.csv',
	'[[/_admin/newsletter/status/subscribed]]'	=> 'Bestätigt',
	'[[/_admin/newsletter/status/pending]]'		=> 'Ausstehend',

	'[[/_admin/newsletter/confirm/delete-title]]'	=> 'Abonnent löschen',
	'[[/_admin/newsletter/confirm/delete]]'		=> '%s aus dem Newsletter löschen? Die Adresse bleibt auch dann gelöscht, wenn ein Backup wiederhergestellt wird.',
	'[[/_admin/newsletter/msg/bcc-one]]'			=> 'BCC-Zeile mit 1 Adresse kopiert.',
	'[[/_admin/newsletter/msg/bcc-many]]'			=> 'BCC-Zeile mit %s Adressen kopiert.',
	'[[/_admin/newsletter/hint/unsubscribe]]'	=> 'Unter dieser Adresse fordern Abonnenten ohne persönlichen Link einen Link zum Abmelden an. Gib sie in jeder Mail an, die Du per BCC versendest: %s',

	// The sentence of the code newsletter_unknown (Admin::apiDelete())
	'[[/_admin/error/newsletter_unknown]]'		=> 'Diese Adresse steht nicht auf der Liste.',
];
