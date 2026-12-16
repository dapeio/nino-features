<?php
declare(strict_types=1);

return [
	'group'      => 'media',
	'label'      => [ 'de_DE' => 'Audio', 'en_US' => 'Audio' ],
	'icon'       => 'music',
	'in'         => [ 'flow' ],
	'source'     => 'none',
	'preview'    => 'block',
	'attributes' => [
		'file'  => [ 'type' => 'choice', 'options' => '\Nino\Modules\Media::audioOptions', 'default' => '', 'class' => false, 'label' => [ 'de_DE' => 'Datei', 'en_US' => 'File' ],
			'hint' => [ 'de_DE' => 'Die Tondatei, die auf der Seite abgespielt wird. Ohne Wahl wird nichts angezeigt. Tondateien lädst Du im Panel Medien hoch.', 'en_US' => 'The sound file that is played on the page. Without a choice nothing is shown. You upload sound files in the Media panel.' ] ],
		'title' => [ 'type' => 'text', 'default' => '', 'label' => [ 'de_DE' => 'Titel', 'en_US' => 'Title' ],
			'hint' => [ 'de_DE' => 'Steht über dem Spieler. Ohne Eintrag wird der Titel der Datei in der Sprache der Seite angezeigt, sonst ihr Dateiname.', 'en_US' => 'Stands above the player. Left empty, the title of the file in the language of the page is shown, else its file name.' ] ],
		'link'  => [ 'type' => 'bool', 'default' => false, 'class' => false, 'label' => [ 'de_DE' => 'Link zum Herunterladen', 'en_US' => 'Download link' ],
			'hint' => [ 'de_DE' => 'Schreibt unter den Spieler einen Link, mit dem Besucher die Datei herunterladen können.', 'en_US' => 'Writes a link below the player with which visitors can download the file.' ] ],
	],
];
