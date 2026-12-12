<?php
declare(strict_types=1);

// install/crm-exercises.php - the element type the exercises are kept in, copied to /elements/crm-exercises.php where the project has none (the unit's elementTypes, add-only: a type of this name that the project has stays as
// it is, whatever fields it changed). An exercise is an element of this type, entered in the exercises of the surface; the CRM serves the type with the actions elements/* of its endpoint (Values::addType()).
//
// The shape is the one \Nino\Elements::insertElementType() writes: the model, then one bucket per locale plus '*' for what is not translated, and the counter of a numbered type. An exercise has no short name a person would have
// to invent: it is numbered (00001, 00002 ...), and the number is text wherever it is kept. Empty - an exercise that was seeded is an exercise somebody has to find and delete.
//
// Nothing of an exercise is per language: it is written in the language of the project and has no 'locale'. The media (files, pictures, links) are no fields: a field of the kernel holds one picture and puts it below the public
// /images, so the media are rows of the package's own table (exercise_media) and files of Files. Hidden only takes the exercise out of the choice when it is assigned; an assignment that was made shows it all the same
return [
	'title' => 'CRM exercises',
	'autoincrement' => 1,
	'model' => [
		'title' => [
			'type'			=> 'string',
			'required'	=> true,
			'maxlength'	=> 200,
			'label'			=> [ 'en_US' => 'Name', 'de_DE' => 'Name' ],
		],
		'description' => [
			'type'			=> 'string',
			'breaks'		=> true,
			'inputsize'	=> 8,
			'maxlength'	=> 5000,
			'label'			=> [ 'en_US' => 'Description', 'de_DE' => 'Beschreibung' ],
		],
		'hidden' => [
			'type'			=> 'boolean',
			'label'			=> [ 'en_US' => 'Hidden', 'de_DE' => 'Ausgeblendet' ],
		],
	],
	'*' => [
		'*' => [ 'hidden' => false ],
	],
];
