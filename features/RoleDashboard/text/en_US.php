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

	// The choice of the role: its name, what it does, one entry (the role and the number of its blocks) and the number of blocks
	'[[/_admin/role-dashboard/label/role]]'	=> 'Role',
	'[[/_admin/role-dashboard/hint/role]]'	=> 'Accounts with this role see the page when they open the Dashboard. A role with no blocks gets no page of its own.',
	'[[/_admin/role-dashboard/label/role-option]]'	=> '%s (%s)',
	'[[/_admin/role-dashboard/count/none]]'	=> 'no blocks yet',
	'[[/_admin/role-dashboard/count/one]]'	=> '1 block',
	'[[/_admin/role-dashboard/count/many]]'	=> '%s blocks',

	// The list of blocks: its name, what it says where it is empty, and where there is no role at all
	'[[/_admin/role-dashboard/list/label]]'	=> 'Blocks of the page',
	'[[/_admin/role-dashboard/empty/list]]'	=> 'This role has no blocks yet. Add the first one with "Add block".',
	'[[/_admin/role-dashboard/empty/roles]]'	=> 'There is no role yet. Create one in the Users panel.',

	// The kinds of block, and what a tile is by its kind
	'[[/_admin/role-dashboard/art/actions]]'	=> 'Quick actions',
	'[[/_admin/role-dashboard/art/note]]'	=> 'Note',
	'[[/_admin/role-dashboard/kind/stock]]'	=> 'Inventory',
	'[[/_admin/role-dashboard/kind/todo]]'	=> 'To do',

	// The line under the title of a block
	'[[/_admin/role-dashboard/row/big]]'	=> 'large action',
	'[[/_admin/role-dashboard/row/unseen]]'	=> 'Your account can\'t see this tile. It stays in the list as it is saved.',
	'[[/_admin/role-dashboard/row/actions-none]]'	=> 'No action yet',
	'[[/_admin/role-dashboard/row/note-empty]]'	=> 'No text yet',

	// The buttons of a block and of its actions: %s is the name of the block, or the number of the action
	'[[/_admin/role-dashboard/label/move-up]]'	=> 'Move %s up',
	'[[/_admin/role-dashboard/label/move-down]]'	=> 'Move %s down',
	'[[/_admin/role-dashboard/label/remove]]'	=> 'Remove %s',
	'[[/_admin/role-dashboard/label/action-n]]'	=> 'Action %s',
	'[[/_admin/role-dashboard/label/action-add]]'	=> 'Add action',
	'[[/_admin/role-dashboard/label/action-remove]]'	=> 'Remove action %s',
	'[[/_admin/role-dashboard/label/test]]'	=> 'Test',

	// The fields of a block, each with what it does
	'[[/_admin/role-dashboard/field/word]]'	=> 'Word on the button',
	'[[/_admin/role-dashboard/hint/word]]'	=> 'Stands on the button of the tile in place of its own word. Leave it empty to keep the tile\'s word. A tile with no button does not show it.',
	'[[/_admin/role-dashboard/field/big]]'	=> 'Large action',
	'[[/_admin/role-dashboard/hint/big]]'	=> 'Shows the button of the tile large, across its whole width.',
	'[[/_admin/role-dashboard/field/note]]'	=> 'Text',
	'[[/_admin/role-dashboard/hint/note]]'	=> 'The note appears as a card on the page. It is shown as plain text.',
	'[[/_admin/role-dashboard/field/action-word]]'	=> 'Word',
	'[[/_admin/role-dashboard/field/address]]'	=> 'Address',
	'[[/_admin/role-dashboard/hint/address]]'	=> 'Open the screen the button should lead to and paste its address from the address bar here. "Test" opens it in a new tab.',

	// Adding a block: the button, the dialog with its search and its groups, and what it says where the list is full
	'[[/_admin/role-dashboard/label/add]]'	=> 'Add block',
	'[[/_admin/role-dashboard/title/add]]'	=> 'Add block',
	'[[/_admin/role-dashboard/search/add]]'	=> 'Search blocks',
	'[[/_admin/role-dashboard/empty/add]]'	=> 'Nothing found.',
	'[[/_admin/role-dashboard/group/own]]'	=> 'Your own blocks',
	'[[/_admin/role-dashboard/group/elements]]'	=> 'Element types',
	'[[/_admin/role-dashboard/group/other]]'	=> 'Other',
	'[[/_admin/role-dashboard/desc/actions]]'	=> 'A row of buttons that lead to screens of the workbench.',
	'[[/_admin/role-dashboard/desc/note]]'	=> 'A text for the team, shown as a card.',
	'[[/_admin/role-dashboard/desc/tile]]'	=> 'Tile · %s',
	'[[/_admin/role-dashboard/msg/full]]'	=> 'The page has %s blocks already. There is no room for more.',
	'[[/_admin/role-dashboard/msg/actions-full]]'	=> 'A row has %s actions at the most.',

	// The draft as a page, and what the panel says of its own doing
	'[[/_admin/role-dashboard/preview/empty]]'	=> 'The page appears here as soon as it has a block.',
	'[[/_admin/role-dashboard/preview/head]]'	=> 'The preview shows what your account may see, even where the role may see more.',
	'[[/_admin/role-dashboard/preview/hidden]]'	=> 'Your account doesn\'t see this tile. The preview shows no data of this tile.',
	'[[/_admin/role-dashboard/preview/none]]'	=> 'Your account sees none of these blocks.',
	'[[/_admin/role-dashboard/preview/failed]]'	=> 'The preview couldn\'t be updated. It shows the last state and tries again after your next change.',
	'[[/_admin/role-dashboard/msg/lacks]]'	=> 'The role %s doesn\'t see this block. It lacks the right to %s.',
	'[[/_admin/role-dashboard/msg/lacks-action]]'	=> 'The role %s doesn\'t see the action "%s". It lacks the right to %s.',
	'[[/_admin/role-dashboard/msg/hidden]]'	=> 'Your account doesn\'t see this tile. The preview shows only its title.',
	'[[/_admin/role-dashboard/msg/twice]]'	=> 'This tile is already further up the page. The page shows it only once.',
	'[[/_admin/role-dashboard/msg/empty]]'	=> 'Your account may open none of these actions. The preview doesn\'t show the block.',
	'[[/_admin/role-dashboard/label/roles]]'	=> 'Open roles',
	'[[/_admin/role-dashboard/msg/reloaded]]'	=> 'The list was reloaded.',
	'[[/_admin/role-dashboard/error/load]]'	=> 'Couldn\'t load. Try again in a moment.',
	'[[/_admin/role-dashboard/error/save]]'	=> 'Couldn\'t save. Try again in a moment.',
	'[[/_admin/role-dashboard/error/fix]]'	=> 'Couldn\'t save. Check the marked fields.',
	'[[/_admin/role-dashboard/error/address]]'	=> 'Address isn\'t valid: expected an address from the address bar of the workbench.',

	// What the server refuses a list for, by the code it sends (\Nino\Http::fail())
	'[[/_admin/error/role_dashboard_role]]'	=> 'There is no such role.',
	'[[/_admin/error/role_dashboard_blocks]]'	=> 'The list isn\'t valid: expected %s blocks at the most.',
	'[[/_admin/error/role_dashboard_block]]'	=> 'The block isn\'t valid.',
	'[[/_admin/error/role_dashboard_tile]]'	=> 'This website has no such tile.',
	'[[/_admin/error/role_dashboard_option]]'	=> 'The settings of the tile aren\'t valid.',
	'[[/_admin/error/role_dashboard_word]]'	=> 'The word isn\'t valid: expected 1 to %s characters that don\'t start with "/".',
	'[[/_admin/error/role_dashboard_note]]'	=> 'The text isn\'t valid: expected 1 to %s characters in one line.',
	'[[/_admin/error/role_dashboard_items]]'	=> 'The actions aren\'t valid: expected 1 to %s actions.',
	'[[/_admin/error/role_dashboard_address]]'	=> 'Address isn\'t valid: expected a screen of this workbench.',
	'[[/_admin/error/role_dashboard_changed]]'	=> 'The list of this role has changed since you opened it.',
	'[[/_admin/error/role_dashboard_stored]]'	=> 'The saved lists can\'t be read. The list was not saved.',
	'[[/_admin/error/role_dashboard_write]]'	=> 'The list couldn\'t be written. Try again in a moment.',

	// Filling the list from a template: the button, its dialog, the templates, the one question where the draft has blocks, and the words of the actions a template brings
	'[[/_admin/role-dashboard/label/template]]'	=> 'Fill from template',
	'[[/_admin/role-dashboard/title/template]]'	=> 'Fill from template',
	'[[/_admin/role-dashboard/search/template]]'	=> 'Search templates',
	'[[/_admin/role-dashboard/empty/template]]'	=> 'No template found.',
	'[[/_admin/role-dashboard/template/blog]]'	=> 'Blog',
	'[[/_admin/role-dashboard/template/blog-desc]]'	=> 'The section of the posts with its big action, and the latest requests.',
	'[[/_admin/role-dashboard/template/website]]'	=> 'Website',
	'[[/_admin/role-dashboard/template/website-desc]]'	=> 'The latest requests, and actions for opening hours, pages and the title image.',
	'[[/_admin/role-dashboard/confirm/template-title]]'	=> 'Replace list',
	'[[/_admin/role-dashboard/confirm/template]]'	=> 'The template "%s" replaces the blocks you are editing. Nothing is saved until you click Save.',
	'[[/_admin/role-dashboard/template/action/hours]]'	=> 'Opening hours',
	'[[/_admin/role-dashboard/template/action/pages]]'	=> 'Pages',
	'[[/_admin/role-dashboard/template/action/image]]'	=> 'Title image',
];
