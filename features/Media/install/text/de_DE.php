<?php
declare(strict_types=1);

// The two sentences the preview of the Builder draws where a list of files has
// nothing to list: no folder, or a folder with no file. The website draws
// nothing there. Merged into the project's text/de_DE.php on every activation
// (add-only: a key the project has stays, one it lacks is added); editors keep
// them current in the Text panel from then on.
return [
	'[[/feature/media/downloads/no-folder]]'	=> 'Ohne Ordner. Lege im Panel „Medien“ einen Ordner an und wähle ihn bei dieser Komponente aus.',
	'[[/feature/media/downloads/no-files]]'		=> 'Ohne Dateien. Lade im Panel „Medien“ Dateien in diesen Ordner hoch.',
];
