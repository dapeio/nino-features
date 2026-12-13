<?php
declare(strict_types=1);

// The words the site says - merged into the project's own text/de_DE.php on every activation, add-only: a key the project already has stays. From then on an
// editor keeps them current in the Text panel and never opens a feature directory. The panel's own words are a different set, in features/Crm/text/.
return [

	// The test mail of the wordmark, mail-brand-test.tpl
	'[[/feature/crm/mail-brand/subject]]'	=> 'Testmail',
	'[[/feature/crm/mail-brand/title]]'		=> 'Testmail',
	'[[/feature/crm/mail-brand/intro]]'		=> 'Diese Mail zeigt den Kopfbereich mit Deiner Wortmarke so, wie Deine Kunden ihn in ihrem Mailprogramm sehen. Öffne sie in den Mailprogrammen, die Du prüfen willst.',
	'[[/feature/crm/mail-brand/notice]]'	=> 'Du hast diese Mail selbst ausgelöst. Sie geht an die E-Mail-Adresse in den Firmendaten.',

	// What the Elements panel, the Dashboard and the roles call the three types (the workbench's word: the unit's blacklist keeps it out of the Text panel)
	'[[/_admin/elements/type/crm-projects/title]]'	=> 'Projekte',
	'[[/_admin/elements/type/crm-divisions/title]]'	=> 'Sparten',
	'[[/_admin/elements/type/crm-phases/title]]'	=> 'Projektphasen',
];
