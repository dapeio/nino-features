<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()): merged into the workbench's fills while
// the feature is active, never into the project's text files. The site's words are the other set, in
// features/Sign/install/text/
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows, which is why the
	// screen draws no heading of its own
	'[[/_admin/sign/nav]]'						=> 'Signatures',

	// The Dashboard's tile (Admin::summary())
	'[[/_admin/sign/label/open]]'				=> 'Waiting for a signature',

	// What the screen says of itself
	'[[/_admin/sign/hint/intro]]'				=> 'Ask a member to sign a document from the PDF feature. The member gets a link by email, reads the document and signs it on a page of the website. Both PDFs are kept here, together with a record of the signing.',
	'[[/_admin/sign/hint/none]]'				=> 'No template to request a signature for yet. A template needs a field for a member and one of the tags from the "Tags of the templates" setting. Create one in the PDF panel.',
	'[[/_admin/sign/hint/members]]'			=> 'No active member to ask yet. Add one in the Members panel.',
	'[[/_admin/sign/hint/title]]'				=> 'If left empty, the template name is used as the title.',
	'[[/_admin/sign/hint/days]]'				=> 'The link is valid for %s days.',

	// The form for a new request
	'[[/_admin/sign/label/new]]'				=> 'Request signature',
	'[[/_admin/sign/label/account]]'			=> 'Member',
	'[[/_admin/sign/label/template]]'			=> 'Template',
	'[[/_admin/sign/label/choose]]'				=> 'Choose',
	'[[/_admin/sign/label/title]]'				=> 'Title',
	'[[/_admin/sign/label/ask]]'				=> 'Request signature',
	'[[/_admin/sign/msg/asked]]'				=> 'Request sent. The email is on its way.',
	'[[/_admin/sign/error/account]]'			=> 'Choose the member you want to ask.',
	'[[/_admin/sign/error/template]]'			=> 'Choose a template.',
	'[[/_admin/sign/error/input]]'				=> 'Fill in %s.',
	'[[/_admin/sign/error/ask]]'				=> 'The request couldn\'t be created.',

	// The list
	'[[/_admin/sign/empty]]'					=> 'No requests yet. Use "Request signature" to create the first one.',
	'[[/_admin/sign/state/requested]]'			=> 'Waiting',
	'[[/_admin/sign/state/viewed]]'				=> 'Opened',
	'[[/_admin/sign/state/signed]]'				=> 'Signed',
	'[[/_admin/sign/state/declined]]'			=> 'Declined',
	'[[/_admin/sign/state/cancelled]]'			=> 'Cancelled',
	'[[/_admin/sign/state/expired]]'			=> 'Expired',
	'[[/_admin/sign/state/changed]]'			=> 'Changed',
	'[[/_admin/sign/label/created]]'			=> 'Requested',
	'[[/_admin/sign/label/viewed]]'				=> 'Opened',
	'[[/_admin/sign/label/signed]]'				=> 'Signed',
	'[[/_admin/sign/label/declined]]'			=> 'Declined',
	'[[/_admin/sign/label/changed]]'			=> 'Changed',
	'[[/_admin/sign/label/again]]'			=> 'Ask again',
	'[[/_admin/sign/label/expires]]'			=> 'Link valid until',
	'[[/_admin/sign/label/member-gone]]'		=> 'Deleted member',

	// What a row does
	'[[/_admin/sign/label/shown]]'				=> 'Open document',
	'[[/_admin/sign/label/signed-document]]'	=> 'Open signed document',
	'[[/_admin/sign/label/remind]]'				=> 'Remind',
	'[[/_admin/sign/label/cancel]]'				=> 'Cancel',
	'[[/_admin/sign/label/delete]]'				=> 'Delete',
	'[[/_admin/sign/label/details]]'			=> 'Record',
	'[[/_admin/sign/label/hide]]'				=> 'Hide record',
	'[[/_admin/sign/msg/reminded]]'				=> 'The link was sent again, with a new deadline.',
	'[[/_admin/sign/msg/again]]'				=> 'New request sent. The email is on its way.',
	'[[/_admin/sign/label/notify]]'				=> 'Email the link to the member',
	'[[/_admin/sign/hint/notify]]'				=> 'Applies to requesting, reminding and requesting again. When unticked, nothing is sent and the link is shown to you once.',
	'[[/_admin/sign/label/link]]'				=> 'Link to sign',
	'[[/_admin/sign/hint/link-once]]'				=> 'This link is shown only now and not stored anywhere. Anyone who has it can sign as this member, so pass it on yourself. It is valid as long as a sent link. After a reminder, the old link stops working.',
	'[[/_admin/sign/label/copy]]'				=> 'Copy',
	'[[/_admin/sign/label/close-link]]'				=> 'Close',
	'[[/_admin/sign/msg/copied]]'				=> 'Copied.',
	'[[/_admin/sign/msg/selected]]'				=> 'Selected. Copy it with Ctrl+C.',
	'[[/_admin/sign/msg/asked-quiet]]'	=> 'Request created without email. The link is shown.',
	'[[/_admin/sign/msg/reminded-quiet]]'				=> 'The link was renewed without email, with a new deadline. The old link no longer works; the new one is below.',
	'[[/_admin/sign/msg/again-quiet]]'	=> 'New request created without email. The link is shown.',
	'[[/_admin/sign/confirm/cancel]]'			=> 'Cancel the request to %s? The link stops working.',
	'[[/_admin/sign/confirm/delete]]'			=> 'Delete the request to %s with its files? This can\'t be undone.',
	'[[/_admin/sign/error/remind]]'				=> 'The reminder couldn\'t be sent.',
	'[[/_admin/sign/error/cancel]]'				=> 'The request couldn\'t be cancelled.',
	'[[/_admin/sign/error/delete]]'				=> 'The request couldn\'t be deleted.',
	'[[/_admin/sign/error/again]]'			=> 'The request couldn\'t be sent again.',

	// The record of a signing, on a row
	'[[/_admin/sign/label/address]]'			=> 'Address',
	'[[/_admin/sign/label/agent]]'				=> 'Browser',
	'[[/_admin/sign/label/method]]'				=> 'Signature',
	'[[/_admin/sign/method/drawn]]'				=> 'Drawn on the page',
	'[[/_admin/sign/method/typed]]'				=> 'Typed name',
	'[[/_admin/sign/label/hash-shown]]'			=> 'SHA-256 of the document shown',
	'[[/_admin/sign/label/hash-signed]]'		=> 'SHA-256 of the signed document',
	'[[/_admin/sign/label/consent]]'			=> 'Consent',

	// What the panel says of a list that could not be loaded: the key Nino.adminUi.panel() takes for a failed load
	'[[/_admin/sign/error/load]]'				=> 'The requests couldn\'t be loaded.',

	// What the directory, its record and the view that asks say
	'[[/_admin/sign/bulk/remind]]'	=> 'Remind',
	'[[/_admin/sign/bulk/cancel]]'	=> 'Cancel requests',
	'[[/_admin/sign/bulk/delete]]'	=> 'Delete requests',
	'[[/_admin/sign/confirm/remind-many]]'	=> 'Send the link of the selected requests (%s) again, with a new deadline?',
	'[[/_admin/sign/confirm/cancel-many]]'	=> 'Cancel the selected requests (%s)? Their links stop working.',
	'[[/_admin/sign/confirm/delete-many]]'	=> 'Delete the selected requests (%s) with their files? This can\'t be undone.',
	'[[/_admin/sign/confirm/delete-title]]'	=> 'Delete request',
	'[[/_admin/sign/dialog/cancel]]'	=> 'Cancel request',
	'[[/_admin/sign/dialog/remind]]'	=> 'Remind',
	'[[/_admin/sign/dialog/again]]'	=> 'Ask again',
	'[[/_admin/sign/dialog/link]]'	=> 'Link to sign',
	'[[/_admin/sign/empty/filter]]'	=> 'No requests found.',
	'[[/_admin/sign/error/fields]]'	=> 'Some fields need your attention.',
	'[[/_admin/sign/label/document-shown]]'	=> 'Document as shown',
	'[[/_admin/sign/label/document-signed]]'	=> 'Signed document',
	'[[/_admin/sign/label/link-only]]'	=> 'Only show the link',
	'[[/_admin/sign/label/send-mail]]'	=> 'Send by email',
	'[[/_admin/sign/label/search]]'	=> 'Search requests',
	'[[/_admin/sign/label/state]]'	=> 'Status',
	'[[/_admin/sign/loading]]'	=> 'Loading requests ...',
	'[[/_admin/sign/missing]]'	=> 'This request doesn\'t exist anymore.',
	'[[/_admin/sign/msg/remind]]'	=> 'The link was sent again, with a new deadline.',
	'[[/_admin/sign/msg/remind-quiet]]'	=> 'The link was renewed without email, with a new deadline. The old link no longer works; the new one is shown.',
	'[[/_admin/sign/msg/remind-many]]'	=> 'Reminders sent: %s.',
	'[[/_admin/sign/msg/cancel-many]]'	=> 'Requests cancelled: %s.',
	'[[/_admin/sign/msg/delete-many]]'	=> 'Requests deleted: %s.',
	'[[/_admin/sign/row/delete]]'	=> 'Delete request %s',
	'[[/_admin/sign/row/open]]'	=> 'Open request %s',
	'[[/_admin/sign/row/remind]]'	=> 'Send reminder for request %s',
	'[[/_admin/sign/select/page]]'	=> 'Select all requests on this page',
	'[[/_admin/sign/select/row]]'	=> 'Select request %s',
	'[[/_admin/sign/sort/by]]'	=> 'Sort by',
	'[[/_admin/sign/sort/none]]'	=> 'List order',
	'[[/_admin/sign/sort/up]]'	=> '%s, ascending',
	'[[/_admin/sign/sort/down]]'	=> '%s, descending',
	'[[/_admin/sign/state/all]]'	=> 'All statuses',
	'[[/_admin/sign/state/waiting]]'	=> 'Waiting or expired',

	// The sentences of the codes the panel answers with
	'[[/_admin/error/sign_template]]'			=> 'This template doesn\'t exist anymore.',
	'[[/_admin/error/sign_member]]'				=> 'This template has no field for a member to sign.',
	'[[/_admin/error/sign_account]]'			=> 'This member doesn\'t exist, or their account is deactivated.',
	'[[/_admin/error/sign_input]]'				=> '%s is empty or longer than %s characters.',
	'[[/_admin/error/sign_long]]'				=> 'The title can have at most %s characters.',
	'[[/_admin/error/sign_unknown]]'			=> 'This request doesn\'t exist anymore.',
	'[[/_admin/error/sign_state]]'				=> 'The request is closed: it was signed, declined, cancelled or changed.',
	'[[/_admin/error/sign_mail]]'				=> 'The email couldn\'t be sent. The request is saved; use Remind to send it again.',
	'[[/_admin/error/sign_ratelimit]]'			=> 'The hourly mail limit has been reached. The request is saved; use Remind later.',
];
