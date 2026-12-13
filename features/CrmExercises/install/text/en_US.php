<?php
declare(strict_types=1);

// The words the site says - merged into the project's own text/en_US.php on every activation, add-only: a key the project already has stays. From then on an
// editor keeps them current in the Text panel and never opens a feature directory. The panel's own words are a different set, in features/CrmExercises/Surface/text/.
return [

	// What the Elements panel, the Dashboard and the roles call the type (the workbench's word: the unit's blacklist keeps it out of the Text panel)
	'[[/_admin/elements/type/crm-exercises/title]]'	=> 'Exercises',

	// The page of the exercises in the portal and its parts
	'[[/_nino/webpage/portal/exercises/name]]' => 'Exercises',
	'[[/_nino/webpage/portal/exercises/title]]' => 'Exercises',
	'[[/_nino/webpage/portal/exercises/description]]' => 'Your exercises from {owner}, which you can mark as done.',
	'[[/feature/crm-exercises/portal/list]]' => 'Your exercises',
	'[[/feature/crm-exercises/portal/empty]]' => 'No exercises have been assigned to you right now. When {owner} assigns some, they will show up here.',
	'[[/feature/crm-exercises/portal/unavailable]]' => 'The exercises can\'t be loaded right now. Please try again later.',
	'[[/feature/crm-exercises/portal/done]]' => 'Done',
	'[[/feature/crm-exercises/portal/mark-done]]' => 'Mark as done',
	'[[/feature/crm-exercises/portal/take-back]]' => 'Take back mark',
	'[[/feature/crm-exercises/portal/media]]' => 'Files and links',
	'[[/feature/crm-exercises/portal/download]]' => 'Download',
	'[[/feature/crm-exercises/portal/new-tab]]' => '(opens in a new tab)',
	'[[/feature/crm-exercises/portal/gone]]' => 'This file is gone.',
	'[[/feature/crm-exercises/portal/files-unreadable]]' => 'The files can\'t be loaded right now. Please try again later.',
	'[[/feature/crm-exercises/portal/state-done]]' => 'Marked as done.',
	'[[/feature/crm-exercises/portal/state-undone]]' => 'Mark taken back.',
	'[[/feature/crm-exercises/portal/state-expired]]' => 'The page was open too long, so nothing was saved. Reload the page and try again.',
	'[[/feature/crm-exercises/portal/state-limit]]' => 'That was too many attempts in a short time. Wait a little and try again.',
	'[[/feature/crm-exercises/portal/state-invalid]]' => 'This exercise can\'t be marked that way. Reload the page.',
];
