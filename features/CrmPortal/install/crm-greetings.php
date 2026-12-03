<?php
declare(strict_types=1);

// install/crm-greetings.php - the element type the sentences of the greeting on the start page of the portal are kept in, copied to /elements/crm-greetings.php where the project has none (the unit's elementTypes, add-only: a type
// of this name that the project has stays as it is, whatever fields it changed). A sentence is an element of this type, entered in the screen Values of the surface or in the Elements panel; CrmPortal\Greeting reads them and draws
// one of those that fit the hour, the weekday and the day of the year. The sentences themselves come as elements through the unit's elements key (elements/crm-greetings.php), not in this file: the type is empty.
// The prefix crm- is there because a type of a unit is add-only: a site's own type called greetings is the website's, and the catalogue has a feature of that name.
//
// The text is per language and may carry %s, which stands for the name of the account; a sentence with %s is not drawn for an account that has no name. The three fields after it say when the sentence fits: the hour of the day
// (daytime: early 5-7, morning 8-10, noon 11-13, afternoon 14-16, evening 17-21, night 22-4), the weekday (weekday: monday, friday, weekend) and a day of the year (occasion: christmas 24-26 December, new-year 31 December and
// 1 January). 'any' and 'none' fit always; on a day with an occasion only the sentences of the occasion are drawn. Hidden takes a sentence out of the draw without deleting it
return [
	'title' => 'CRM greetings',
	'model' => [
		'text' => [
			'type'			=> 'string',
			'locale'		=> true,
			'required'	=> true,
			'maxlength'	=> 200,
			'label'			=> [ 'en_US' => 'Sentence', 'de_DE' => 'Satz' ],
		],
		'daytime' => [
			'type'			=> 'string',
			'default'		=> 'any',
			'options'		=> [ 'any', 'early', 'morning', 'noon', 'afternoon', 'evening', 'night' ],
			'label'			=> [ 'en_US' => 'Time of day', 'de_DE' => 'Tageszeit' ],
		],
		'weekday' => [
			'type'			=> 'string',
			'default'		=> 'any',
			'options'		=> [ 'any', 'monday', 'friday', 'weekend' ],
			'label'			=> [ 'en_US' => 'Weekday', 'de_DE' => 'Wochentag' ],
		],
		'occasion' => [
			'type'			=> 'string',
			'default'		=> 'none',
			'options'		=> [ 'none', 'christmas', 'new-year' ],
			'label'			=> [ 'en_US' => 'Occasion', 'de_DE' => 'Anlass' ],
		],
		// Off is the usual case: a sentence is drawn without anybody touching the switch (the element form starts a boolean at No, which is why the field says "hidden" and not "active")
		'hidden' => [
			'type'			=> 'boolean',
			'label'			=> [ 'en_US' => 'Hidden', 'de_DE' => 'Ausgeblendet' ],
		],
	],
	'*' => [
		'*' => [ 'daytime' => 'any', 'weekday' => 'any', 'occasion' => 'none', 'hidden' => false ],
	],
];
