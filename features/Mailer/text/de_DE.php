<?php
// Die eigenen Workbench-Texte des Mailer-Features, in seine Fills gemischt,
// solange das Feature aktiv ist (siehe text() des Panels) - dieselben
// Schlüssel und dieselbe Form wie text/<locale>.php der Workbench. Die
// beiden "mail/*"-Schlüssel sind Betreff und Text der Testmail - der
// einzigen Mail, die dieses Feature selbst verfasst.
return [
	'[[/_admin/nav/mailer]]'							=> 'Mailer',
	'[[/_admin/mailer/hint/intro]]'				=> 'Sendet eine Testmail mit den Einstellungen dieses Features. Sie läuft über denselben Versandweg und dasselbe Limit je IP-Adresse wie jede andere E-Mail der Website.',
	'[[/_admin/mailer/label/status]]'		=> 'Versand über %s:%s (%s).',
	'[[/_admin/mailer/label/unconfigured]]'	=> 'Noch nicht eingerichtet. E-Mails gehen weiter über die mail()-Funktion des Servers. Trag zuerst einen Host in den Einstellungen dieses Features ein.',
	'[[/_admin/mailer/label/to]]'					=> 'Empfänger',
	'[[/_admin/mailer/label/test]]'				=> 'Testmail',
	'[[/_admin/mailer/help/to]]'				=> 'An diese Adresse geht die Testmail. Vorausgefüllt ist die Adresse Deines Kontos.',
	'[[/_admin/mailer/label/send]]'				=> 'Testmail senden',
	'[[/_admin/mailer/msg/sending]]'			=> 'Wird gesendet ...',
	'[[/_admin/mailer/msg/sent]]'					=> 'Testmail gesendet.',
	'[[/_admin/mailer/label/errors]]'				=> 'Letzte Fehler',
	'[[/_admin/mailer/hint/errors-empty]]'			=> 'Bisher kein fehlgeschlagener Versand.',
	'[[/_admin/mailer/error/load]]'				=> 'Der Status konnte nicht geladen werden. Versuch es gleich noch einmal.',
	'[[/_admin/mailer/encryption/starttls]]'	=> 'STARTTLS',
	'[[/_admin/mailer/encryption/tls]]'	=> 'TLS von Anfang an',
	'[[/_admin/mailer/encryption/none]]'	=> 'Keine',
	'[[/_admin/mailer/error/send-reason]]'	=> 'Die Mail konnte nicht gesendet werden: %s',
	'[[/_admin/mailer/error/send]]'				=> 'Die Testmail konnte nicht gesendet werden.',
	'[[/_admin/mailer/mail/subject]]'		=> 'Nino-Testmail',
	'[[/_admin/mailer/mail/body]]'				=> '<p>Das ist eine Testmail Deiner Nino-Installation, gesendet mit den SMTP-Einstellungen des Features Mailer.</p><p>Wenn sie angekommen ist, funktionieren Host, Port, Verschlüsselung und Zugangsdaten.</p>',

	// Die Sätze zu den Codes, mit denen die Testmail antwortet (Admin::apiSendTest())
	'[[/_admin/error/mailer_address]]'		=> 'Die E-Mail-Adresse ist ungültig.',
	'[[/_admin/error/mailer_ratelimit]]'	=> 'Das Limit für E-Mails pro Stunde von dieser IP-Adresse ist erreicht. Versuch es später noch einmal.',
];
