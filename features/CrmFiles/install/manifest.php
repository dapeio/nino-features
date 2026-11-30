<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): the section of the privacy policy and nothing else. No page, no route and no template: the places of the package
// are registered by CrmFiles::init(), and the words it says are those of the surface
return [
	'elements' => [ 'privacy' => 'elements/privacy.php' ],
];
