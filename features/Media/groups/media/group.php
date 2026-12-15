<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Medien', 'en_US' => 'Media' ],
	'tokens' => [
		'downloads.gap'  => [ 'token' => '--downloads-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Dateien', 'en_US' => 'Space between the files' ] ],
		'downloads.size' => [ 'token' => '--downloads-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße der Titel', 'en_US' => 'Size of the titles' ] ],
		'audio.gap'      => [ 'token' => '--audio-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand zwischen Spieler, Titel und Link', 'en_US' => 'Space between player, title and link' ] ],
		'video.radius'   => [ 'token' => '--video-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Ecken des Spielers', 'en_US' => 'Corners of the player' ] ],
	],
];
