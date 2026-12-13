<?php
declare(strict_types=1);

// The words the site says - merged into the project's own text/en_US.php on every activation, add-only: a key the project already has stays. From then on an
// editor keeps them current in the Text panel and never opens a feature directory. The panel's own words are a different set, in features/Crm/text/.
return [

	// The test mail of the wordmark, mail-brand-test.tpl
	'[[/feature/crm/mail-brand/subject]]'	=> 'Test mail',
	'[[/feature/crm/mail-brand/title]]'		=> 'Test mail',
	'[[/feature/crm/mail-brand/intro]]'		=> 'This mail shows the header with your wordmark the way your clients see it in their mail app. Open it in the mail apps you want to check.',
	'[[/feature/crm/mail-brand/notice]]'	=> 'You sent this mail yourself. It goes to the email address in the company details.',

	// What the Elements panel, the Dashboard and the roles call the three types (the workbench's word: the unit's blacklist keeps it out of the Text panel)
	'[[/_admin/elements/type/crm-projects/title]]'	=> 'Projects',
	'[[/_admin/elements/type/crm-divisions/title]]'	=> 'Divisions',
	'[[/_admin/elements/type/crm-phases/title]]'	=> 'Project phases',
];
