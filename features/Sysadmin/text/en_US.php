<?php
declare(strict_types=1);

// The Sysadmin feature's own workbench words, merged into the workbench's fills while the feature is on
// (see the panel's text()) and never copied into a project. The words of the mail are another matter: they are
// the project's, and come with the install unit (install/text)
return [
	'[[/_admin/sysadmin/nav]]'								=> 'Sysadmin',
	'[[/_admin/sysadmin/hint/intro]]'					=> 'Emails you when something is wrong with the site, and at regular intervals that all is well. Page requests trigger it, so no cron job is needed. Set the recipients, the minimum gap between two problem mails and the interval on the Settings tab.',
	'[[/_admin/sysadmin/hint/none]]'					=> 'No address yet, so nothing is sent.',
	'[[/_admin/sysadmin/hint/findings-empty]]'	=> 'The report finds no problems.',
	'[[/_admin/sysadmin/label/settings]]'			=> 'Open the settings',
	'[[/_admin/sysadmin/label/recipients]]'		=> 'Recipients',
	'[[/_admin/sysadmin/label/nobody]]'				=> 'nobody',
	'[[/_admin/sysadmin/label/gap]]'					=> 'Problem mail at most every',
	'[[/_admin/sysadmin/label/hour]]'				=> '1 hour',
	'[[/_admin/sysadmin/label/aborted]]'			=> 'Aborted runs',
	'[[/_admin/sysadmin/label/hours]]'				=> '%s hours',
	'[[/_admin/sysadmin/label/last-problem]]'	=> 'Last problem mail',
	'[[/_admin/sysadmin/label/beat]]'					=> 'Sign of life',
	'[[/_admin/sysadmin/label/last-beat]]'		=> 'Last email (any kind)',
	'[[/_admin/sysadmin/label/next-beat]]'		=> 'Sign of life due',
	'[[/_admin/sysadmin/label/status]]'				=> 'Status',
	'[[/_admin/sysadmin/label/status-asked]]'	=> 'Last request: %s',
	'[[/_admin/sysadmin/status/set]]'					=> 'Key set',
	'[[/_admin/sysadmin/status/off]]'					=> 'No key – the status is off',
	'[[/_admin/sysadmin/label/failed]]'				=> 'Last failed send',
	'[[/_admin/sysadmin/label/failed-value]]'	=> '%s (failed attempts in a row: %s)',
	'[[/_admin/sysadmin/label/never]]'				=> 'never',
	'[[/_admin/sysadmin/label/state]]'					=> 'State',
	'[[/_admin/sysadmin/label/findings]]'			=> 'Current findings',
	'[[/_admin/sysadmin/label/send]]'					=> 'Send test mail',
	'[[/_admin/sysadmin/beat/off]]'						=> 'off',
	'[[/_admin/sysadmin/beat/daily]]'					=> 'daily',
	'[[/_admin/sysadmin/beat/weekly]]'				=> 'weekly',
	'[[/_admin/sysadmin/beat/monthly]]'				=> 'monthly',
	'[[/_admin/sysadmin/rank/notice]]'							=> 'Notice',
	'[[/_admin/sysadmin/rank/warning]]'							=> 'Warning',
	'[[/_admin/sysadmin/rank/error]]'							=> 'Error',
	'[[/_admin/sysadmin/msg/sending]]'				=> 'Sending ...',
	'[[/_admin/sysadmin/msg/sent]]'						=> 'Test mail sent to %s.',
	'[[/_admin/sysadmin/confirm/test]]'				=> 'Send a test mail with the report to %s?',
	'[[/_admin/sysadmin/error/load]]'					=> 'Couldn\'t load the report. Try again in a moment.',
	'[[/_admin/sysadmin/error/send]]'					=> 'Couldn\'t send the test mail.',

	// The sentences of the codes the actions answer with
	'[[/_admin/error/sysadmin_none]]'					=> 'There is no recipient address. Enter one on the Settings tab.',
	'[[/_admin/error/sysadmin_wait]]'					=> 'A test mail went out a moment ago. Try again in %s seconds.',
	'[[/_admin/error/sysadmin_ratelimit]]'		=> 'The hourly limit for test mails has been reached. Try again later.',
	'[[/_admin/error/sysadmin_failed]]'				=> 'The mail server didn\'t accept the email. The Dashboard shows since when sending has been failing.',
];
