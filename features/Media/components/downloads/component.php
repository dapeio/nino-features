<?php
declare(strict_types=1);

return [
	'group'      => 'media',
	'label'      => [ 'de_DE' => 'Downloads', 'en_US' => 'Downloads' ],
	'icon'       => 'list',
	'in'         => [ 'flow' ],
	'source'     => 'none',
	'preview'    => 'block',
	'attributes' => [
		'folder' => [ 'type' => 'choice', 'options' => '\Nino\Modules\Media::folderOptions', 'default' => '', 'class' => false, 'label' => [ 'de_DE' => 'Ordner', 'en_US' => 'Folder' ],
			'hint' => [ 'de_DE' => 'Der Ordner, dessen Dateien als Liste angezeigt werden. Ohne Wahl wird nichts angezeigt. Ordner legst Du im Panel Medien an.', 'en_US' => 'The folder whose files are listed. Without a choice nothing is shown. You make folders in the Media panel.' ] ],
		'meta'   => [ 'type' => 'bool', 'default' => true, 'class' => false, 'label' => [ 'de_DE' => 'Art und Größe zeigen', 'en_US' => 'Show kind and size' ],
			'hint' => [ 'de_DE' => 'Schreibt hinter den Titel jeder Datei ihre Art und ihre Größe, zum Beispiel PDF, 240 KB.', 'en_US' => 'Writes the kind and the size of each file behind its title, for example PDF, 240 KB.' ] ],
	],
];
