<?php
// features/Sysadmin/feature.php - what the Features panel reads. The class is
// not declared here: features/Sysadmin/ can only ever serve \Nino\Modules\Sysadmin.
return [
	'key'					=> 'sysadmin',
	'name'				=> [ 'en_US' => 'Sysadmin', 'de_DE' => 'Sysadmin' ],
	'description'	=> [
		'en_US' => 'Sysadmin tells the person who looks after the site when something is wrong, by mail: a problem mail as soon as the Dashboard shows a notice that was not there before, the backup did not run, a feature was refused or the disk runs full, and a sign of life at a fixed rhythm that says all is well. A page request sets it off, so it needs no cron job. With a key from the CRM it also answers a signed request for its status, which holds numbers and keys of findings and no sentence of the site.',
		'de_DE' => 'Sysadmin sagt dem, der die Website betreut, per Mail Bescheid, wenn etwas nicht stimmt: eine Problem-Mail, sobald das Dashboard einen Hinweis zeigt, der vorher nicht da war, das Backup ausgeblieben ist, ein Feature abgelehnt wurde oder die Platte voll läuft, und ein Lebenszeichen in festem Rhythmus, das sagt, dass alles in Ordnung ist. Ein Seitenaufruf löst es aus, einen Cronjob braucht es nicht. Mit einem Schlüssel aus dem CRM beantwortet es außerdem einen signierten Abruf seines Status, der Zahlen und Schlüssel von Befunden enthält, aber keinen Satz der Webseite.',
	],
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [
			'/.sysadmin/status' => [
				'en_US' => 'Answers a request signed with the status key with the status of the website, in the format its docblock describes, and every other request as a page that is not there.',
				'de_DE' => 'Beantwortet eine mit dem Statusschlüssel signierte Anfrage mit dem Status der Webseite, im Format aus dem Docblock der Klasse Status, jede andere wie eine Seite, die es nicht gibt.',
			],
		],
		'panel' => [
			'Sysadmin' => [
				'en_US' => 'Lists who is told, the two clocks, the key of the status and when it was last read, and the findings, and sends a test mail; the errors and the settings have tabs of their own.',
				'de_DE' => 'Listet, wer Bescheid bekommt, die beiden Uhren, den Schlüssel und den letzten Abruf des Status und die Befunde, und schickt eine Testmail; Fehler und Einstellungen haben eigene Reiter.',
			],
			'Errors' => [
				'en_US' => 'Lists the entries of the error log, newest first, with time, kind, message and place, and only reads; the Dashboard shows the errors of the last day as a cell that leads here.',
				'de_DE' => 'Listet die Einträge des Fehlerprotokolls, die neuesten zuerst, mit Zeit, Art, Meldung und Ort, und liest nur; das Dashboard zeigt die Fehler des letzten Tages als Zelle, die hierher führt.',
			],
		],
		'callbacks' => [
			'/nino/admin/dashboard/state' => [
				'en_US' => 'Answered, so the state row of the Dashboard shows a cell with the number of errors of the last day, which leads to the Errors tab; a Nino that has no such row is not asked.',
				'de_DE' => 'Wird beantwortet, damit die Zeile Zustand des Dashboards eine Zelle mit der Zahl der Fehler des letzten Tages zeigt, die zum Reiter Fehler führt; ein Nino ohne diese Zeile fragt nicht.',
			],
		],
		'install' => [
			'text/<locale>.php' => [
				'en_US' => 'The words of the mail, under /feature/sysadmin, in the native language of the site; the project may change them.',
				'de_DE' => 'Die Worte der Mail unter /feature/sysadmin, in der Hauptsprache der Website; das Projekt darf sie ändern.',
			],
			'elements/privacy.php' => [
				'en_US' => 'Its section of the privacy policy for the Legal module; a website that has Sysadmin on keeps its section, and the operator adds the new sentence.',
				'de_DE' => 'Der Abschnitt der Datenschutzerklärung für das Modul Legal; eine Webseite, die Sysadmin schon an hat, behält ihren Abschnitt, der Betreiber ergänzt ihn selbst.',
			],
		],
	],
	'category'		=> 'system',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [],
	// What it remembers between two requests: when it last looked, what it told, what failed. No address of a
	// visitor and no message of the log - only keys of findings and times
	'data'				=> [ '/data/sysadmin.php' ],
	'settings'		=> [
		'to' => [
			'type'			=> 'string',
			'label'			=> [ 'en_US' => 'Recipients', 'de_DE' => 'Empfänger' ],
			'hint'			=> [
				'en_US' => 'One email address, or up to five separated by commas, in letters, digits and hyphens (an address with other letters is written in punycode). Without an address the feature does nothing.',
				'de_DE' => 'Eine E-Mail-Adresse oder bis zu fünf, durch Kommas getrennt, mit Buchstaben, Ziffern und Bindestrichen (eine Adresse mit anderen Buchstaben schreibt man in Punycode). Ohne Adresse tut das Feature nichts.',
			],
			'maxlength'	=> 400,
			'pattern'		=> '/^(?=[^@\s,]{1,64}@)[A-Za-z0-9!#$%&\'*+\/=?^_`{|}~-]+(?:\.[A-Za-z0-9!#$%&\'*+\/=?^_`{|}~-]+)*@[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?)+(?:\s*,\s*(?=[^@\s,]{1,64}@)[A-Za-z0-9!#$%&\'*+\/=?^_`{|}~-]+(?:\.[A-Za-z0-9!#$%&\'*+\/=?^_`{|}~-]+)*@[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?)+){0,4}$/D',
			'default'		=> '',
		],
		'problemGap' => [
			'type'			=> 'select',
			'label'			=> [ 'en_US' => 'Problem mail at most every', 'de_DE' => 'Problem-Mail höchstens alle' ],
			'hint'			=> [
				'en_US' => 'A problem mail is sent when a finding is new or has become worse, and never sooner than this after the last one.',
				'de_DE' => 'Eine Problem-Mail geht raus, wenn ein Befund neu ist oder sich verschärft hat, und nie früher als so lange nach der letzten.',
			],
			'options'		=> [
				'1'		=> [ 'en_US' => '1 hour', 'de_DE' => '1 Stunde' ],
				'6'		=> [ 'en_US' => '6 hours', 'de_DE' => '6 Stunden' ],
				'24'	=> [ 'en_US' => '24 hours', 'de_DE' => '24 Stunden' ],
				'72'	=> [ 'en_US' => '3 days', 'de_DE' => '3 Tage' ],
				'168'	=> [ 'en_US' => '7 days', 'de_DE' => '7 Tage' ],
			],
			'default'		=> '24',
		],
		'beat' => [
			'type'			=> 'select',
			'label'			=> [ 'en_US' => 'Sign of life', 'de_DE' => 'Lebenszeichen' ],
			'hint'			=> [
				'en_US' => 'A mail at a fixed rhythm that says the site is running, with everything the report finds. It goes out with the first page request after it is due.',
				'de_DE' => 'Eine Mail in festem Rhythmus, die sagt, dass die Website läuft, mit allem, was der Bericht findet. Sie geht mit dem ersten Seitenaufruf nach der Fälligkeit raus.',
			],
			'options'		=> [
				'off'				=> [ 'en_US' => 'Off', 'de_DE' => 'Aus' ],
				'daily'			=> [ 'en_US' => 'Daily', 'de_DE' => 'Täglich' ],
				'weekly'		=> [ 'en_US' => 'Weekly', 'de_DE' => 'Wöchentlich' ],
				'monthly'		=> [ 'en_US' => 'Monthly', 'de_DE' => 'Monatlich' ],
			],
			'default'		=> 'weekly',
		],
		'statusKey' => [
			'type'			=> 'secret',
			'label'			=> [ 'en_US' => 'Status key', 'de_DE' => 'Schlüssel für den Status' ],
			'hint'			=> [
				'en_US' => 'The 64 hexadecimal characters the CRM shows for this website. Only with this key can the status of the website be read. Without a key the status is off.',
				'de_DE' => 'Die 64 Zeichen (0–9, a–f), die das CRM für diese Webseite anzeigt. Nur damit lässt sich der Status der Webseite abrufen. Ohne Schlüssel ist der Status ausgeschaltet.',
			],
			// The kernel reads a pattern of a setting of the type 'string' only: what is not 64 hexadecimal characters is no key
			// and the status stays off (see \Nino\Modules\Sysadmin\Status::key())
			'maxlength'	=> 64,
		],
	],
];
