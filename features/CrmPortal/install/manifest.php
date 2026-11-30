<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): the section of the privacy policy of the website for what the portal keeps. The words of the three mails to the owner come with the
// text files. No page and no route: the pages of the portal are another part of the package, and the routes of the forms are registered by CrmPortal::init(). Nothing is filled at request time as a text key, so there is no blacklist
return [
	'elements' => [ 'privacy' => 'elements/privacy.php' ],
];
