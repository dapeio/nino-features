<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files - the words of the card and of the type of its sentences
// among them, since they are the workbench's too
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/greeting/nav]]'	=> 'Greeting',

	// The panel: the card as the Dashboard draws it, the sentence for a card with all three lines off, and what it says of a failure the server gave no word for
	'[[/_admin/greeting/empty]]'	=> 'All three lines of the card are turned off, so the Dashboard doesn\'t show the card.',
	'[[/_admin/greeting/error/load]]'	=> 'Couldn\'t load. Try again in a moment.',

	// The words of the card itself: the formula of the time of day, and the facts about the last visit
	'[[/_admin/greeting/hello/early]]'	=> 'Good morning',
	'[[/_admin/greeting/hello/morning]]'	=> 'Good morning',
	'[[/_admin/greeting/hello/noon]]'	=> 'Hello',
	'[[/_admin/greeting/hello/afternoon]]'	=> 'Good afternoon',
	'[[/_admin/greeting/hello/evening]]'	=> 'Good evening',
	'[[/_admin/greeting/hello/night]]'	=> 'Hello',
	'[[/_admin/greeting/fact/first]]'	=> 'Your first visit – welcome',
	'[[/_admin/greeting/fact/today]]'	=> 'You were last here earlier today',
	'[[/_admin/greeting/fact/yesterday]]'	=> 'You were last here yesterday',
	'[[/_admin/greeting/fact/days]]'	=> 'You were last here %s days ago',
	'[[/_admin/greeting/fact/activity]]'	=> 'Since your last visit there were %s entries in the log',
	'[[/_admin/greeting/fact/activity-one]]'	=> 'Since your last visit there was one entry in the log',
	'[[/_admin/greeting/fact/backup]]'	=> 'The last backup is %s days old',

	// The Elements panel's own words for the type of the sentences: its fields, the words of the options and a line under the list
	'[[/_admin/elements/type/greetings/hint]]'	=> 'The sentences the Dashboard picks its greeting from. Time of day, weekday and occasion decide when a sentence fits; "Any" always fits. %s stands for the account\'s name, and a sentence with %s is only shown to accounts that have a name.',
	'[[/_admin/elements/field/greetings/text]]'	=> 'Sentence',
	'[[/_admin/elements/field/greetings/phase]]'	=> 'Time of day',
	'[[/_admin/elements/field/greetings/day]]'	=> 'Weekday',
	'[[/_admin/elements/field/greetings/occasion]]'	=> 'Occasion',
	'[[/_admin/elements/field/greetings/hidden]]'	=> 'Hidden',
	'[[/_admin/elements/option/greetings/phase/any]]'	=> 'Any',
	'[[/_admin/elements/option/greetings/phase/early]]'	=> 'Early (5–7)',
	'[[/_admin/elements/option/greetings/phase/morning]]'	=> 'Morning (8–10)',
	'[[/_admin/elements/option/greetings/phase/noon]]'	=> 'Midday (11–13)',
	'[[/_admin/elements/option/greetings/phase/afternoon]]'	=> 'Afternoon (14–16)',
	'[[/_admin/elements/option/greetings/phase/evening]]'	=> 'Evening (17–21)',
	'[[/_admin/elements/option/greetings/phase/night]]'	=> 'Night (22–4)',
	'[[/_admin/elements/option/greetings/day/any]]'	=> 'Any',
	'[[/_admin/elements/option/greetings/day/monday]]'	=> 'Monday',
	'[[/_admin/elements/option/greetings/day/friday]]'	=> 'Friday',
	'[[/_admin/elements/option/greetings/day/weekend]]'	=> 'Weekend',
	'[[/_admin/elements/option/greetings/occasion/none]]'	=> 'None',
	'[[/_admin/elements/option/greetings/occasion/christmas]]'	=> 'Holidays (24–26 December)',
	'[[/_admin/elements/option/greetings/occasion/newyear]]'	=> 'New Year (31 December, 1 January)',
];
