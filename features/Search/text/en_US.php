<?php
declare(strict_types=1);

// The panel's own words, one file for each interface language (see
// Admin::text()): mixed into the fills of the workbench while the feature is
// active, never into the text files of the project. The words of the page - of
// the search field and of the list of hits - are the other set, in
// features/Search/install/text/. A %s, %d and %n is filled by the script
return [

	// The entry in the navigation and the name over the panel
	'[[/_admin/nav/search]]'								=> 'Search',

	'[[/_admin/search/label/tile]]'					=> 'Elements searchable',
	'[[/_admin/search/label/tile-stale]]'		=> 'Searchable (index stale)',

	// The three tabs
	'[[/_admin/search/tab/index]]'						=> 'Index',
	'[[/_admin/search/tab/types]]'						=> 'Types',
	'[[/_admin/search/tab/probe]]'						=> 'Try it',

	// The help behind the (?) of the sections
	'[[/_admin/search/hint/index]]'						=> 'One row for each element type of the project. The search only finds what is indexed, even if other content is on the page. The index is rebuilt automatically whenever an element is saved. Here you can rebuild it by hand.',
	'[[/_admin/search/hint/types]]'						=> 'Which fields of a type go into the index. A type without fields isn\'t indexed.',
	'[[/_admin/search/hint/fields]]'						=> 'Up to four fields, the most important first. In the order you tick them, they count 1.00, 0.70, 0.45 and 0.25. The weight decides the order of the hits, not whether a word is found. Only fields with text are offered; images, references and yes/no fields can\'t be searched.',
	'[[/_admin/search/hint/stale]]'						=> 'The index is older than the type, was built from other fields than the ones selected here, or comes from an earlier version of the feature that handled words and languages differently. Save and rebuild it.',
	'[[/_admin/search/hint/probe]]'						=> 'Searches exactly like the search on the website, with the current index and in the language you are working in. When you change the fields, you see right away how the order shifts.',
	'[[/_admin/search/hint/probe-limit]]'			=> 'The best %d hits.',

	'[[/_admin/search/label/type]]'					=> 'Type',
	'[[/_admin/search/label/fields]]'				=> 'Indexed fields',
	'[[/_admin/search/label/index]]'					=> 'Search index',
	'[[/_admin/search/label/elements]]'			=> 'Elements',
	'[[/_admin/search/label/state]]'					=> 'State',
	'[[/_admin/search/label/edit]]'					=> 'Edit',
	'[[/_admin/search/label/edit-of]]'					=> 'Edit "%s"',
	'[[/_admin/search/label/rebuild]]'				=> 'Rebuild',
	'[[/_admin/search/label/rebuild-all]]'		=> 'Rebuild all',
	'[[/_admin/search/label/search]]'				=> 'Search types',
	'[[/_admin/search/label/search-hits]]'		=> 'Search hits',
	'[[/_admin/search/label/uri]]'						=> 'Address of the element',
	'[[/_admin/search/label/slot]]'						=> 'Priority %d, counts %s',
	'[[/_admin/search/label/saveandbuild]]'	=> 'Save and build',

	'[[/_admin/search/label/query]]'					=> 'Search term',
	'[[/_admin/search/label/probe-types]]'		=> 'Search types',
	'[[/_admin/search/label/run]]'						=> 'Search',
	'[[/_admin/search/label/hit]]'						=> 'Hit',
	'[[/_admin/search/label/score]]'					=> 'Score',
	'[[/_admin/search/label/coverage]]'			=> 'Coverage',
	'[[/_admin/search/label/matched]]'				=> 'found in',

	'[[/_admin/search/empty/types]]'					=> 'No element types yet. Create one in the Element Types panel, then you can index it here.',
	'[[/_admin/search/empty/nomatch]]'				=> 'No types found.',
	'[[/_admin/search/empty/probe]]'					=> 'No hits.',
	'[[/_admin/search/empty/probe-types]]'		=> 'No type is indexed yet. Tick the fields of a type in the Types tab.',

	'[[/_admin/search/state/current]]'				=> 'current',
	'[[/_admin/search/state/stale]]'					=> 'stale',
	'[[/_admin/search/state/missing]]'				=> 'not built',
	'[[/_admin/search/state/off]]'						=> 'not indexed',
	'[[/_admin/search/state/broken]]'					=> 'broken',
	'[[/_admin/search/state/built]]'					=> 'built: %s',

	'[[/_admin/search/msg/none]]'						=> 'No type is set up for indexing.',
	'[[/_admin/search/msg/created]]'					=> '%d search index created for %n elements.',
	'[[/_admin/search/msg/created-plural]]'	=> '%d search indexes created for %n elements.',
	'[[/_admin/search/msg/removed]]'					=> 'Saved. The type isn\'t indexed any more, and its index was deleted.',
	'[[/_admin/search/msg/rebuild]]'					=> 'Saved. Until the index is rebuilt, only the fields in both the old and the new selection are searched.',

	// What is wrong with the configuration in config.php, in the words of the interface; the script fills the %s
	'[[/_admin/search/issue/name]]'					=> 'That isn\'t a valid element type name.',
	'[[/_admin/search/issue/list]]'					=> 'The entry is not a list of fields.',
	'[[/_admin/search/issue/notype]]'					=> 'There is no element type "%s".',
	'[[/_admin/search/issue/priority]]'				=> 'Priority "%s" doesn\'t exist. Use 0, 1, 2 or 3.',
	'[[/_admin/search/issue/noname]]'					=> 'Priority %s has no field.',
	'[[/_admin/search/issue/nofield]]'				=> 'The element type "%s" has no field "%s".',
	'[[/_admin/search/issue/none]]'					=> 'No field is given.',

	'[[/_admin/search/error/create]]'				=> 'Couldn\'t create the search indexes. Try again in a moment.',
	'[[/_admin/search/error/save]]'					=> 'Couldn\'t save the settings. Try again in a moment.',
	'[[/_admin/search/error/probe]]'					=> 'Couldn\'t run the search. Try again in a moment.',

	// The sentences for the codes Admin::apiSave() names
	'[[/_admin/error/search_type]]'					=> 'That isn\'t a valid element type name.',
	'[[/_admin/error/search_notype]]'				=> 'There is no element type "%s".',
	'[[/_admin/error/search_fields]]'				=> 'The priorities aren\'t valid: field names are expected.',
	'[[/_admin/error/search_priority]]'			=> 'Priority %s doesn\'t exist. Use 0, 1, 2 or 3.',
	'[[/_admin/error/search_field]]'					=> 'The element type "%s" has no field "%s".',
	'[[/_admin/error/search_text]]'					=> 'The field "%s" has no text that can be searched.',
];
