<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): the markup of the mails the owner sets off - the markup is the project's, so that it can look like the project -,
// the part of them that lists the facts of an event, and the picture place of the icon of the app. The words of the mails come with the text files. No page and no route: the places of the core are registered by
// CrmWorkshops::init(). Nothing is filled at request time as a text key, so there is no blacklist
return [
	'templates'		=> [ 'mail/crm-workshops-confirmed.tpl', 'mail/crm-workshops-waiting.tpl', 'mail/crm-workshops-promoted.tpl', 'mail/crm-workshops-cancelled.tpl', 'mail/crm-workshops-message.tpl', 'mail/crm-workshops-facts.tpl' ],
	// The icon of the app, a square of 512 pixels the panel cuts the picture to; the app draws its own motif until the owner uploads one
	'imageSlots'	=> [
		'/icon/crm-workshops' => [ 'label' => [ 'en_US' => 'App icon workshops', 'de_DE' => 'App-Icon Workshops' ], 'width' => 512, 'height' => 512 ],
	],
];
