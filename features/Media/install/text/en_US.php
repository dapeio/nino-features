<?php
declare(strict_types=1);

// The sentences the preview of the Builder draws where a component has nothing to
// draw: a list with no folder or a folder with no file, an audio with no file or
// no sound, a video with no file or no film. The website draws nothing there. The word of the link that saves a
// sound file. Merged into the project's text/en_US.php on every activation
// (add-only: a key the project has stays, one it lacks is added); editors keep
// them current in the Text panel from then on.
return [
	'[[/feature/media/downloads/no-folder]]'	=> 'No folder. Create a folder in the Media panel and choose it in this component.',
	'[[/feature/media/downloads/no-files]]'		=> 'No files. Upload files to this folder in the Media panel.',
	'[[/feature/media/audio/no-file]]'				=> 'No file. Upload a sound file in the Media panel and choose it in this component.',
	'[[/feature/media/audio/no-sound]]'				=> 'File missing. The chosen sound file is no longer on the server. Upload it again in the Media panel or choose another.',
	'[[/feature/media/video/no-file]]'				=> 'No file. Upload a film file in the Media panel and choose it in this component.',
	'[[/feature/media/video/no-film]]'				=> 'File missing. The chosen film file is no longer on the server. Upload it again in the Media panel or choose another.',
	'[[/feature/media/audio/download]]'				=> 'Download file',
];
