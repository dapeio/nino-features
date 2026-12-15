<?php
declare(strict_types=1);

// The sentences the preview of the Builder draws where a component has nothing to
// draw: a list with no folder or a folder with no file, an audio with no file or
// no sound, a video with no file or no film. The website draws nothing there. The word of the link that saves a
// sound file. Merged into the project's text/de_DE.php on every activation
// (add-only: a key the project has stays, one it lacks is added); editors keep
// them current in the Text panel from then on.
return [
	'[[/feature/media/downloads/no-folder]]'	=> 'Ohne Ordner. Lege im Panel „Medien“ einen Ordner an und wähle ihn bei dieser Komponente aus.',
	'[[/feature/media/downloads/no-files]]'		=> 'Ohne Dateien. Lade im Panel „Medien“ Dateien in diesen Ordner hoch.',
	'[[/feature/media/audio/no-file]]'				=> 'Ohne Datei. Lade im Panel „Medien“ eine Tondatei hoch und wähle sie bei dieser Komponente aus.',
	'[[/feature/media/audio/no-sound]]'				=> 'Datei fehlt. Die gewählte Tondatei ist auf dem Server nicht mehr vorhanden. Lade sie im Panel „Medien“ neu hoch oder wähle eine andere.',
	'[[/feature/media/video/no-file]]'				=> 'Ohne Datei. Lade im Panel „Medien“ eine Filmdatei hoch und wähle sie bei dieser Komponente aus.',
	'[[/feature/media/video/no-film]]'				=> 'Datei fehlt. Die gewählte Filmdatei ist auf dem Server nicht mehr vorhanden. Lade sie im Panel „Medien“ neu hoch oder wähle eine andere.',
	'[[/feature/media/audio/download]]'				=> 'Datei herunterladen',
];
