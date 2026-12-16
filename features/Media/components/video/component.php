<?php
declare(strict_types=1);

return [
	'group'      => 'media',
	'label'      => [ 'de_DE' => 'Video', 'en_US' => 'Video' ],
	'icon'       => 'film',
	'in'         => [ 'flow' ],
	'source'     => 'none',
	'preview'    => 'block',
	'attributes' => [
		'file'     => [ 'type' => 'choice', 'options' => '\Nino\Modules\Media::videoOptions', 'default' => '', 'class' => false, 'label' => [ 'de_DE' => 'Datei', 'en_US' => 'File' ],
			'hint' => [ 'de_DE' => 'Die Filmdatei, die auf der Seite abgespielt wird. Ohne Wahl wird nichts angezeigt. Filmdateien lädst Du im Panel Medien hoch. MP4 (H.264 mit AAC) und WebM laufen in jedem Browser.', 'en_US' => 'The film file that is played on the page. Without a choice nothing is shown. You upload film files in the Media panel. MP4 (H.264 with AAC) and WebM play in every browser.' ] ],
		'poster'   => [ 'type' => 'image', 'default' => '', 'label' => [ 'de_DE' => 'Standbild', 'en_US' => 'Still' ],
			'hint' => [ 'de_DE' => 'Ein Bildplatz des Projekts. Das Bild steht auf dem Spieler, bis der Film startet. Ohne Bild bleibt die Fläche leer.', 'en_US' => 'A picture slot of the project. The picture is shown on the player until the film starts. Without one the surface stays empty.' ] ],
		'captions' => [ 'type' => 'choice', 'options' => '\Nino\Modules\Media::captionOptions', 'default' => '', 'class' => false, 'label' => [ 'de_DE' => 'Untertitel', 'en_US' => 'Subtitles' ],
			'hint' => [ 'de_DE' => 'Eine vtt-Datei aus dem Panel Medien. Sie gilt für alle Sprachen der Website, und der Browser kennzeichnet sie als Untertitel in der Hauptsprache. Ohne Wahl hat der Film keine Untertitel.', 'en_US' => 'A vtt file of the Media panel. It applies to every language of the website, and the browser marks it as subtitles in the main language. Without a choice the film has no subtitles.' ] ],
		'title'    => [ 'type' => 'text', 'default' => '', 'label' => [ 'de_DE' => 'Titel', 'en_US' => 'Title' ],
			'hint' => [ 'de_DE' => 'Der Name des Films für Screenreader. Ohne Eintrag wird der Titel der Datei in der Sprache der Seite verwendet, sonst ihr Dateiname.', 'en_US' => 'The name of the film for screen readers. Left empty, the title of the file in the language of the page is used, else its file name.' ] ],
		'ratio'    => [ 'type' => 'choice', 'options' => [ '16-9', '4-3', '1-1', '9-16' ], 'default' => '16-9', 'label' => [ 'de_DE' => 'Seitenverhältnis', 'en_US' => 'Ratio' ],
			'hint' => [ 'de_DE' => 'Die Form des Spielers. Sie steht fest, auch bevor der Film geladen ist.', 'en_US' => 'The shape of the player. It is fixed, also before the film is loaded.' ],
			'labels' => [ '16-9' => [ 'de_DE' => '16:9', 'en_US' => '16:9' ], '4-3' => [ 'de_DE' => '4:3', 'en_US' => '4:3' ], '1-1' => [ 'de_DE' => '1:1', 'en_US' => '1:1' ], '9-16' => [ 'de_DE' => '9:16', 'en_US' => '9:16' ] ] ],
	],
];
