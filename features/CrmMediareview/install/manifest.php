<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): the section of the privacy policy, the markup of the mail the owner's answer sends - the markup is the project's, so that it can look
// like the project -, the parts the player of the portal is drawn from (files of the project, which the feature never reads from its own folder) and the words of the player and of the three mails. No page and no route: the places of the core are registered by CrmMediareview::init()
return [
	'elements'	=> [ 'privacy' => 'elements/privacy.php' ],
	'templates'	=> [
		'mail/crm-mediareview-answer.tpl',
		'crm-mediareview-portal/after.tpl', 'crm-mediareview-portal/answers.tpl', 'crm-mediareview-portal/approval-done.tpl', 'crm-mediareview-portal/approval-note.tpl', 'crm-mediareview-portal/approval-open.tpl', 'crm-mediareview-portal/at.tpl', 'crm-mediareview-portal/break.tpl', 'crm-mediareview-portal/closed.tpl', 'crm-mediareview-portal/comment.tpl', 'crm-mediareview-portal/comments.tpl', 'crm-mediareview-portal/cut.tpl', 'crm-mediareview-portal/done.tpl', 'crm-mediareview-portal/form.tpl', 'crm-mediareview-portal/lost.tpl', 'crm-mediareview-portal/media-audio.tpl', 'crm-mediareview-portal/media-video.tpl', 'crm-mediareview-portal/need.tpl', 'crm-mediareview-portal/none.tpl', 'crm-mediareview-portal/reply.tpl', 'crm-mediareview-portal/time.tpl',
	],
];
