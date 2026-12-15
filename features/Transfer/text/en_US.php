<?php
declare(strict_types=1);

// The workbench words of the panel Import & export, mixed into the workbench's fills while the feature is active (see text() of the panel). A %s is filled by the script
return [
	'[[/_admin/transfer/nav]]'	=> 'Import & export',
	'[[/_admin/transfer/label/type]]'	=> 'Element type',
	'[[/_admin/transfer/label/count]]'	=> 'Elements',
	'[[/_admin/transfer/label/search]]'	=> 'Search types',
	'[[/_admin/transfer/label/export]]'	=> 'Export',
	'[[/_admin/transfer/label/export-of]]'	=> 'Export "%s"',
	'[[/_admin/transfer/empty/types]]'	=> 'No element types yet. Add them in the Elements panel.',
	'[[/_admin/transfer/empty/nomatch]]'	=> 'No element types found.',
	'[[/_admin/transfer/msg/exported]]'	=> 'The file %s is downloading.',
	'[[/_admin/transfer/error/load]]'	=> 'Couldn\'t load the element types. Try again in a moment.',
	'[[/_admin/transfer/error/export]]'	=> 'The export didn\'t work. Try again in a moment.',
	'[[/_admin/error/transfer_type]]'	=> 'This element type doesn\'t exist. Reload the panel and try again.',
	'[[/_admin/error/transfer_keys]]'	=> 'This element type can\'t be exported because a field is called "uri" or its key is made of digits only. Rename the field key in the type and try again.',
	'[[/_admin/error/transfer_batch]]'	=> 'A request takes at most %s rows. Reload the panel and try again.',
	'[[/_admin/error/transfer_columns]]'	=> 'The columns don\'t fit the file: the file needs a column "uri", each column may appear only once, and each row needs as many cells as there are columns.',
	'[[/_admin/error/transfer_value]]'	=> 'The value in "%s" isn\'t valid: expected e.g. %s.',
	'[[/_admin/error/transfer_reference]]'	=> '"%s" names an element that doesn\'t exist: %s. Create it first.',
	'[[/_admin/error/transfer_uri]]'	=> 'The element URI isn\'t valid: a new name is made of letters, digits, hyphens and underscores and starts with a letter or a digit. A type with numbers assigns the name itself: leave the cell empty or name an element that exists.',
	'[[/_admin/error/transfer_duplicate]]'	=> 'The element URI "%s" appears more than once in the file. Only the first row with this name is processed.',
	'[[/_admin/error/transfer_stamp]]'	=> 'This row has no preview. Check the file first, then import it.',
];
