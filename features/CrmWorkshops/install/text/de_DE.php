<?php
declare(strict_types=1);

// The words of the mails the owner sets off - a seat given, a seat given back, a person moved up, a message - in this language. Merged into the project's own text/de_DE.php at every activation, add-only: a key the
// project has stays. After that an editor keeps them in the Texts panel and never opens a feature directory. The words of the page of the owner are another set, in features/CrmWorkshops/Surface/text/.
// {name}, {title}, {date}, {owner} and {subject} are places for values: the mail fills them after the word is written.
return [

	'[[/feature/crm-workshops/mail/greeting]]'	=> 'Hallo,',
	'[[/feature/crm-workshops/mail/greeting-name]]'	=> 'Hallo {name},',
	'[[/feature/crm-workshops/mail/closing]]'	=> 'Viele Grüße',
	'[[/feature/crm-workshops/mail/notice]]'	=> 'Du bekommst diese Mail, weil diese Adresse bei der Anmeldung zu einem Event angegeben wurde. Warst Du das nicht, kannst Du sie ignorieren.',
	'[[/feature/crm-workshops/mail/label-date]]'	=> 'Wann:',
	'[[/feature/crm-workshops/mail/label-place]]'	=> 'Wo:',
	'[[/feature/crm-workshops/mail/label-price]]'	=> 'Preis:',
	'[[/feature/crm-workshops/mail/confirmed-subject]]'	=> 'Du bist dabei: {title}',
	'[[/feature/crm-workshops/mail/confirmed-title]]'	=> 'Du bist dabei',
	'[[/feature/crm-workshops/mail/confirmed-intro]]'	=> 'Dein Platz bei {title} ist bestätigt. Wir freuen uns auf Dich.',
	'[[/feature/crm-workshops/mail/waiting-subject]]'	=> 'Warteliste: {title}',
	'[[/feature/crm-workshops/mail/waiting-title]]'	=> 'Du stehst auf der Warteliste',
	'[[/feature/crm-workshops/mail/waiting-intro]]'	=> 'Für {title} sind alle Plätze vergeben. Du stehst auf der Warteliste und bekommst eine Mail, sobald ein Platz frei wird.',
	'[[/feature/crm-workshops/mail/promoted-subject]]'	=> 'Du bist dabei: {title}',
	'[[/feature/crm-workshops/mail/promoted-title]]'	=> 'Ein Platz ist frei geworden',
	'[[/feature/crm-workshops/mail/promoted-intro]]'	=> 'Gute Nachrichten: Du bist bei {title} nachgerückt und hast jetzt einen Platz.',
	'[[/feature/crm-workshops/mail/cancelled-subject]]'	=> 'Abgesagt: {title}',
	'[[/feature/crm-workshops/mail/cancelled-title]]'	=> 'Anmeldung abgesagt',
	'[[/feature/crm-workshops/mail/cancelled-intro]]'	=> 'Die Anmeldung zu {title} ist abgesagt.',
	'[[/feature/crm-workshops/mail/cancelled-owner]]'	=> 'Wir mussten Deine Anmeldung leider absagen. Bei Fragen melde Dich gern bei {owner}.',
	'[[/feature/crm-workshops/mail/message-subject]]'	=> '{title}: {subject}',
	'[[/feature/crm-workshops/mail/message-title]]'	=> 'Neues zu {title}',
	'[[/feature/crm-workshops/mail/message-notice]]'	=> 'Du bekommst diese Mail, weil Du für {title} angemeldet bist.',
];
