<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): the section of the privacy policy, the markup of the mail the owner's answer sends - the markup is the project's, so that it can look
// like the project - and the words of the three mails. No page and no route: the places of the core are registered by CrmMediareview::init()
return [
	'elements'	=> [ 'privacy' => 'elements/privacy.php' ],
	'templates'	=> [ 'mail/crm-mediareview-answer.tpl' ],
];
