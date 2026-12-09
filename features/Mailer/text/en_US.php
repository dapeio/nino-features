<?php
// The Mailer feature's own workbench strings, merged into its fills while
// the feature is active (see the panel's text()) - same keys and shape the
// workbench's own text/<locale>.php has. The two "mail/*" keys are the test
// mail's subject and body - the only mail this feature ever composes itself.
return [
	'[[/_admin/nav/mailer]]'							=> 'Mailer',
	'[[/_admin/mailer/hint/intro]]'				=> 'Sends a test mail with the settings of this feature. It goes through the same transport and the same per-IP limit as every other email from the site.',
	'[[/_admin/mailer/label/status]]'		=> 'Sending through %s:%s (%s).',
	'[[/_admin/mailer/label/unconfigured]]'	=> 'Not set up yet. Emails still go out through the server\'s own mail(). Enter a host in the settings of this feature first.',
	'[[/_admin/mailer/label/to]]'					=> 'Recipient',
	'[[/_admin/mailer/label/test]]'				=> 'Test mail',
	'[[/_admin/mailer/help/to]]'				=> 'The address the test mail goes to. It starts out as your own account\'s address.',
	'[[/_admin/mailer/label/send]]'				=> 'Send test mail',
	'[[/_admin/mailer/msg/sending]]'			=> 'Sending ...',
	'[[/_admin/mailer/msg/sent]]'					=> 'Test mail sent.',
	'[[/_admin/mailer/label/errors]]'				=> 'Last errors',
	'[[/_admin/mailer/hint/errors-empty]]'			=> 'No failed sends recorded.',
	'[[/_admin/mailer/error/load]]'				=> 'Couldn\'t load the status. Try again in a moment.',
	'[[/_admin/mailer/encryption/starttls]]'	=> 'STARTTLS',
	'[[/_admin/mailer/encryption/tls]]'	=> 'TLS from the start',
	'[[/_admin/mailer/encryption/none]]'	=> 'None',
	'[[/_admin/mailer/error/send-reason]]'	=> 'The mail could not be sent: %s',
	'[[/_admin/mailer/error/send]]'				=> 'Couldn\'t send the test mail.',
	'[[/_admin/mailer/mail/subject]]'		=> 'Nino test mail',
	'[[/_admin/mailer/mail/body]]'				=> '<p>This is a test mail from your Nino installation, sent through the Mailer feature\'s SMTP settings.</p><p>If it arrived, the configured host, port, encryption and credentials all work.</p>',

	// The sentences of the codes the test mail answers with (Admin::apiSendTest())
	'[[/_admin/error/mailer_address]]'		=> 'This email address isn\'t valid.',
	'[[/_admin/error/mailer_ratelimit]]'	=> 'The hourly limit for emails from this IP address has been reached. Try again later.',
];
