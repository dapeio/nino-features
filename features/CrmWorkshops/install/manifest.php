<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): the markup of the mails the owner sets off and of the mails the visitor sets off - the markup is the project's, so that it can look like the project -,
// the part of them that lists the facts of an event, the page every public page of an event is drawn in and the parts of that page, the section of the privacy policy and the words. The page and its parts are of use where the portal is on: a project without it
// has files nothing reads. The places of the package in the core and in the portal are entered by CrmWorkshops::init().
return [
	'templates'		=> [
		'mail/crm-workshops-confirmed.tpl', 'mail/crm-workshops-waiting.tpl', 'mail/crm-workshops-promoted.tpl', 'mail/crm-workshops-cancelled.tpl', 'mail/crm-workshops-message.tpl', 'mail/crm-workshops-facts.tpl',
		'mail/crm-workshops-link.tpl', 'mail/crm-workshops-status.tpl', 'mail/crm-workshops-note.tpl',
		'mail/crm-workshops-confirmed-button.tpl', 'mail/crm-workshops-waiting-button.tpl', 'mail/crm-workshops-promoted-button.tpl', 'mail/crm-workshops-cancelled-button.tpl',
		'page-workshops-card.tpl',
		'crm-workshops/call-action.tpl', 'crm-workshops/call-facts.tpl', 'crm-workshops/call-head.tpl', 'crm-workshops/call-text.tpl', 'crm-workshops/block-agree.tpl', 'crm-workshops/block-aside.tpl', 'crm-workshops/block-badge.tpl', 'crm-workshops/block-banner.tpl', 'crm-workshops/block-cancel.tpl', 'crm-workshops/block-error.tpl', 'crm-workshops/block-fact.tpl', 'crm-workshops/block-facts.tpl',
		'crm-workshops/block-field.tpl', 'crm-workshops/block-form.tpl', 'crm-workshops/block-head.tpl', 'crm-workshops/block-invalid.tpl', 'crm-workshops/block-join-known.tpl', 'crm-workshops/block-join-new.tpl', 'crm-workshops/block-note.tpl', 'crm-workshops/block-option.tpl',
		'crm-workshops/block-select.tpl', 'crm-workshops/block-sent.tpl', 'crm-workshops/block-status.tpl', 'crm-workshops/block-text-part.tpl', 'crm-workshops/block-text.tpl',
	],
	// The section of the privacy policy of the Legal module: added, never replacing one an editor changed
	'elements'		=> [ 'privacy' => 'elements/privacy.php' ],
	// The icon of the app, a square of 512 pixels the panel cuts the picture to; the app draws its own motif until the owner uploads one
	'imageSlots'	=> [
		'/icon/crm-workshops' => [ 'label' => [ 'en_US' => 'App icon workshops', 'de_DE' => 'App-Icon Workshops' ], 'width' => 512, 'height' => 512 ],
	],
];
