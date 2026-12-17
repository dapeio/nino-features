<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files - the label of the view the Dashboard shows among them,
// since the Dashboard reads it as a key
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/role-dashboard/nav]]'	=> 'Role Dashboard',

	// The view of the Dashboard: the label of its tab, which the server names in the answer of the Dashboard
	'[[/_admin/role-dashboard/view/label]]'	=> 'Editorial',

	// The panel: the name of the list of roles, a sentence for no role with a list, the number of blocks of a list, and what it says of a failure the server gave no word for
	'[[/_admin/role-dashboard/list/label]]'	=> 'Roles with a list',
	'[[/_admin/role-dashboard/empty]]'	=> 'No role has a list.',
	'[[/_admin/role-dashboard/count/one]]'	=> '1 block',
	'[[/_admin/role-dashboard/count/many]]'	=> '%s blocks',
	'[[/_admin/role-dashboard/error/load]]'	=> 'Couldn\'t load. Try again in a moment.',
];
