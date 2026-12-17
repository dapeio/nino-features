<?php
// features/RoleDashboard/feature.php - what the Features panel reads. The class is
// not declared here: features/RoleDashboard/ can only ever serve \Nino\Modules\RoleDashboard.
return [
	'key'					=> 'role-dashboard',
	'name'				=> [ 'en_US' => 'Role Dashboard', 'de_DE' => 'Dashboard je Rolle' ],
	'description'	=> [
		'en_US' => 'Role Dashboard keeps for each role of the website an ordered list of blocks for the Dashboard: tiles of the workbench, a row of up to six actions and notes in the words of the administrator. The lists are stored in one file that the backup carries, and a role without a list gets nothing from it. A block that is broken or of a kind this version does not know is left out when a list is read.',
		'de_DE' => 'Dashboard je Rolle speichert für jede Rolle der Website eine geordnete Liste von Blöcken für das Dashboard: Kacheln der Workbench, eine Reihe von bis zu sechs Aktionen und Hinweise in den Worten der Administration. Die Listen liegen in einer Datei, die das Backup enthält, und eine Rolle ohne Liste bekommt nichts davon. Ein Block, der fehlerhaft ist oder von einer Art, die diese Version nicht kennt, wird beim Lesen der Liste ausgelassen.',
	],
	// All six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [],
		'panel' => [],
		'callbacks' => [],
		'install' => [
			'/data/pages.php' => [
				'en_US' => 'The list of blocks of each role, kept in one file that the backup carries; it is written whole and under a lock, one role at a time.',
				'de_DE' => 'Die Liste der Blöcke jeder Rolle, in einer Datei, die das Backup enthält; sie wird immer ganz und unter Sperre geschrieben, jeweils für eine Rolle.',
			],
		],
	],
	'category'		=> 'system',
	'version'			=> '2.0.0',
	// The kernel with the tiles of the Dashboard (\Nino\Modules\Dashboard\Admin::offer()) and the permission of each screen of the workbench
	'nino'				=> '^2.0',
	'requires'		=> [],
	'data'				=> [ '/data/pages.php' ],
	'settings'		=> [],
];
