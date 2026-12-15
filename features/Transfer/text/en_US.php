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
];
