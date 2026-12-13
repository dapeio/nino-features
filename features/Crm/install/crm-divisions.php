<?php
declare(strict_types=1);

// features/Crm/install/crm-divisions.php - the element type the divisions of the business are kept in, copied to /elements/crm-divisions.php where the project has none (add-only). A division is an element of this type, entered in the screen of the values
// of the surface or in the Elements panel; Divisions reads them, the rows of a client and of a project (the column division of clients and of project_states) hold the name of the element.
//
// The name of an element - the last part of its uri, lower-case words divided by hyphens, at most thirty characters - is the key the division has in those rows and does not change once the division is made. The title is per language;
// the order is a whole number and decides where the division stands among the others. The unit brings no division: the type is empty, and a project without a division works as one that never had the type
return [
	'title' => 'CRM divisions',
	'model' => [
		'title' => [
			'type'			=> 'string',
			'locale'		=> true,
			'required'	=> true,
			'maxlength'	=> 60,
			'label'			=> [ 'en_US' => 'Title', 'de_DE' => 'Titel' ],
		],
		// Where the division stands among the others: the lower number comes first
		'order' => [
			'type'			=> 'integer',
			'label'			=> [ 'en_US' => 'Order', 'de_DE' => 'Reihenfolge' ],
		],
	],
	'*' => [
		'*' => [],
	],
];
