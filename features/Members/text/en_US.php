<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()): merged into the workbench's fills while the feature is
// active, never into the project's text files. The site's words are the other set, in features/Members/install/text/
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/members/nav]]'					=> 'Members',

	// The Dashboard's tile (Admin::summary())
	'[[/_admin/members/label/count]]'			=> 'Members',

	// The directory: what narrows it, what its columns are called, what it says where it is empty
	'[[/_admin/members/label/search]]'			=> 'Search members',
	'[[/_admin/members/label/filter]]'			=> 'Group',
	'[[/_admin/members/filter/all]]'			=> 'All groups',
	'[[/_admin/members/filter/none]]'			=> 'No group',
	'[[/_admin/members/label/name]]'			=> 'Name',
	'[[/_admin/members/label/state]]'			=> 'Status',
	'[[/_admin/members/label/active]]'			=> 'Active',
	'[[/_admin/members/label/login]]'			=> 'Last sign-in',
	'[[/_admin/members/state/active]]'			=> 'Active',
	'[[/_admin/members/state/inactive]]'		=> 'Inactive',
	'[[/_admin/members/empty]]'					=> 'No members yet.',
	'[[/_admin/members/empty/filter]]'			=> 'No members found.',

	// The bar of the list and the buttons of a row
	'[[/_admin/members/label/new]]'				=> 'New member',
	'[[/_admin/members/label/signout]]'			=> 'Sign out all',
	'[[/_admin/members/label/link]]'			=> 'Send link',

	// The dialog of a new member
	'[[/_admin/members/dialog/new]]'			=> 'Create member',
	'[[/_admin/members/label/create]]'			=> 'Create member',
	'[[/_admin/members/label/email]]'			=> 'Email address',
	'[[/_admin/members/label/group]]'			=> 'Group',
	'[[/_admin/members/hint/group]]'			=> 'One word, e.g. premium. Leave empty for no group.',
	'[[/_admin/members/label/invite]]'			=> 'Invitation',
	'[[/_admin/members/hint/invite]]'			=> 'The member gets a link to sign in for the first time. Without email, the link is shown to you once and not stored anywhere.',
	'[[/_admin/members/invite/mail]]'			=> 'Send by email',
	'[[/_admin/members/invite/link]]'			=> 'Create link only, no email',
	'[[/_admin/members/invite/none]]'			=> 'No invitation',
	'[[/_admin/members/msg/added]]'				=> 'Member created.',
	'[[/_admin/members/msg/invited]]'			=> 'Member created, invitation sent.',
	'[[/_admin/members/msg/invited-quiet]]'		=> 'Member created, invitation link created without email.',

	// The dialog of a change
	'[[/_admin/members/dialog/edit]]'			=> 'Edit member',
	'[[/_admin/members/hint/active]]'			=> 'An inactive member can\'t sign in and is signed out right away.',

	// A link to sign in, sent from a row, and the link that is shown once
	'[[/_admin/members/dialog/link-send]]'		=> 'Send link',
	'[[/_admin/members/hint/notify]]'			=> 'The link works once and for as long as a sign-in code. Without email, it is shown to you once and not stored anywhere. Anyone who has it can sign in as this member.',
	'[[/_admin/members/invite/link-only]]'		=> 'Create link only, no email',
	'[[/_admin/members/msg/sent]]'				=> 'Link sent.',
	'[[/_admin/members/msg/sent-quiet]]'		=> 'Link created without email.',
	'[[/_admin/members/dialog/link]]'			=> 'Sign-in link',
	'[[/_admin/members/label/the-link]]'		=> 'Link',
	'[[/_admin/members/hint/link-once]]'		=> 'This link is shown only now and not stored anywhere. Anyone who has it can sign in as this member, so pass it on yourself.',
	'[[/_admin/members/label/copy]]'			=> 'Copy link',
	'[[/_admin/members/msg/copied]]'			=> 'Link copied.',

	// The questions
	'[[/_admin/members/confirm/delete-title]]'	=> 'Delete member',
	'[[/_admin/members/confirm/delete]]'		=> 'Delete %s? The account will be deleted. This can\'t be undone.',
	'[[/_admin/members/confirm/signout]]'		=> 'Sign out all members? They are signed out on every device, including remembered ones, and need to request a new link or code.',
	'[[/_admin/members/msg/signedout]]'			=> 'All members signed out.',

	'[[/_admin/members/loading]]'				=> 'Loading members ...',
	'[[/_admin/members/state/all]]'				=> 'All statuses',
	'[[/_admin/members/row/open]]'				=> 'Open %s',
	'[[/_admin/members/row/link]]'				=> 'Send a link to %s',
	'[[/_admin/members/row/delete]]'			=> 'Delete %s',
	'[[/_admin/members/select/page]]'			=> 'Select all members on this page',
	'[[/_admin/members/select/row]]'			=> 'Select %s',
	'[[/_admin/members/confirm/delete-many-title]]'	=> 'Delete members',
	'[[/_admin/members/sort/by]]'				=> 'Sort members by',
	'[[/_admin/members/sort/none]]'				=> 'Member order',
	'[[/_admin/members/sort/up]]'				=> '%s, ascending',
	'[[/_admin/members/sort/down]]'				=> '%s, descending',
	'[[/_admin/members/confirm/delete-many]]'	=> 'Delete selected members (%s)? The accounts will be deleted. This can\'t be undone.',
	'[[/_admin/members/msg/deleted-many]]'		=> 'Members deleted: %s.',
	'[[/_admin/members/label/signout-one]]'		=> 'Sign out everywhere',
	'[[/_admin/members/confirm/signout-one]]'	=> 'Sign out %s on every device? The member then needs to request a new link or code.',
	'[[/_admin/members/msg/signedout-one]]'		=> 'Member signed out.',
	'[[/_admin/members/missing]]'				=> 'This member doesn\'t exist anymore.',

	// The notice over the table where the server cannot let the client go before the work after the answer (Admin::apiList())
	'[[/_admin/members/note/server]]'			=> 'On this server, the sign-in form reveals whether an address has an account: with an account, the response takes longer. Servers that respond before finishing the remaining work (php-fpm, LiteSpeed) hide this. Even there, a busy server can delay the next request, and a failing mail transport is noticeable.',
	'[[/_admin/members/note/braked]]'			=> 'Sign-ins are throttled: mails are still waiting in the outbox. No new sign-in mail is queued until they are delivered.',
	'[[/_admin/members/note/server-ok]]'		=> 'The sign-in form doesn\'t reveal which addresses have an account, because this server responds before finishing the remaining work. Two limits remain: a busy server can delay the next request, and a failing mail transport is noticeable.',
	'[[/_admin/members/note/cap]]'				=> 'The Requests setting allows more than the kernel\'s mail limit per visitor (%s an hour, /nino/mail/cap). That limit applies first and is shared with the mails of other features.',

	// What the panel says of a request the server gave no word for
	'[[/_admin/members/error/load]]'			=> 'The members could not be loaded.',
	'[[/_admin/members/error/add]]'				=> 'The member could not be created.',
	'[[/_admin/members/error/save]]'			=> 'The change could not be saved.',
	'[[/_admin/members/error/link]]'			=> 'The link could not be sent.',
	'[[/_admin/members/error/delete]]'			=> 'The member could not be deleted.',
	'[[/_admin/members/error/signout]]'			=> 'Signing out didn\'t work.',

	// The sentences of the codes the panel answers with (Admin::_failed(), apiAdd(), apiLink())
	'[[/_admin/error/members_invalid]]'			=> 'Email address is invalid: expected an address like name@example.org.',
	'[[/_admin/error/members_taken]]'			=> 'This email address is already taken.',
	'[[/_admin/error/members_long]]'			=> 'The name can have at most %s characters.',
	'[[/_admin/error/members_unknown]]'			=> 'This member doesn\'t exist anymore.',
	'[[/_admin/error/members_inactive]]'		=> 'An inactive member can\'t be sent a link.',
	'[[/_admin/error/members_mail]]'			=> 'The email couldn\'t be sent. Check the mail settings and the website address, then try again.',
	'[[/_admin/error/members_ratelimit]]'		=> 'Your IP address has reached the hourly mail limit. Try again later.',
];
