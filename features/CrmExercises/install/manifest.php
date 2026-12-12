<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see docs/features.md, "The install unit"): the element type the exercises are kept in, the section of the privacy policy and the words of the type. The title of the type is a word of the
// workbench and not the site's: the blacklist keeps it out of the Text panel. No page and no route: the places of the package are entered by CrmExercises::init()
return [
	'elements'		=> [ 'privacy' => 'elements/privacy.php' ],
	'elementTypes'	=> [ 'crm-exercises.php' ],
	'blacklist'		=> [ '/_admin/elements/type/crm-exercises/title' ],
];
