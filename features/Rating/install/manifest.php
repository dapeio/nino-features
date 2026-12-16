<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only: a project that already has an element type called rating, or
// one of the labels, keeps every one of them.
return [

	// Copied to /elements/rating.php: the model, and no entry
	'elementTypes'	=> [ 'rating.php' ],

	// The Elements panel's labels for the type's fields - the workbench's words, not the site's, so the Text panel does not offer them
	'blacklist'			=> [
		'/_admin/elements/type/rating/title',
		'/_admin/elements/field/rating/title',
		'/_admin/elements/field/rating/score',
		'/_admin/elements/field/rating/text',
		'/_admin/elements/field/rating/label',
		'/_admin/elements/field/rating/link',
		'/_admin/elements/field/rating/date',
		'/_admin/elements/field/rating/count',
		'/_admin/elements/field/rating/order',
		'/_admin/elements/field/rating/hidden',
	],
];
