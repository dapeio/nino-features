<?php
declare(strict_types=1);

// The two sentences the preview of the Builder draws where a list of files has
// nothing to list: no folder, or a folder with no file. The website draws
// nothing there. Merged into the project's text/en_US.php on every activation
// (add-only: a key the project has stays, one it lacks is added); editors keep
// them current in the Text panel from then on.
return [
	'[[/feature/media/downloads/no-folder]]'	=> 'No folder. Create a folder in the Media panel and choose it in this component.',
	'[[/feature/media/downloads/no-files]]'		=> 'No files. Upload files to this folder in the Media panel.',
];
