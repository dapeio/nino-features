<?php
// features/RoleDashboard/feature.php - what the Features panel reads. The class is
// not declared here: features/RoleDashboard/ can only ever serve \Nino\Modules\RoleDashboard.
return [
	'key'					=> 'role-dashboard',
	'name'				=> [ 'en_US' => 'Role Dashboard', 'de_DE' => 'Dashboard je Rolle' ],
	'description'	=> [
		'en_US' => 'Role Dashboard keeps for each role of the website an ordered list of blocks for the Dashboard: tiles of the workbench, a row of up to six actions and notes in the words of the administrator. An administrator sets the lists up in its panel and saves each one as a whole; they are kept in one file that the backup carries. The Dashboard opens with the page of the role of the account: the blocks of its list that the account may see, in the order of the list - tiles, a row of buttons for the actions of the account that it may open, and notes. A role without a list gets nothing from it, and a block that is broken or of a kind this version does not know is left out when a list is read.',
		'de_DE' => 'Dashboard je Rolle speichert für jede Rolle der Website eine geordnete Liste von Blöcken für das Dashboard: Kacheln der Workbench, eine Reihe von bis zu sechs Aktionen und Hinweise in den Worten der Administration. Im Panel werden die Listen eingerichtet und jede als Ganzes gespeichert; sie liegen in einer Datei, die das Backup enthält. Das Dashboard beginnt mit der Seite der Rolle des Kontos: den Blöcken seiner Liste, die das Konto sehen darf, in der Folge der Liste – Kacheln, eine Reihe von Knöpfen für die Aktionen, die das Konto öffnen darf, und Hinweise. Eine Rolle ohne Liste bekommt nichts davon, und ein Block, der fehlerhaft ist oder von einer Art, die diese Version nicht kennt, wird beim Lesen der Liste ausgelassen.',
	],
	// All six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [],
		'panel' => [
			'Role Dashboard' => [
				'en_US' => 'Sets up the blocks of each role - tiles, quick actions, notes - from a template or by hand, with a preview as your account sees it, and saves them as a whole, behind /_admin/role-dashboard/manage.',
				'de_DE' => 'Richtet die Blöcke jeder Rolle ein – Kacheln, Aktionen, Hinweise – aus einer Vorlage oder von Hand, mit Vorschau Deiner Sicht, und speichert sie als Ganzes, hinter /_admin/role-dashboard/manage.',
			],
		],
		'callbacks' => [
			'/nino/admin/dashboard/views' => [
				'en_US' => 'Gives the Dashboard the page of the role of the account as its first view: the tiles, action buttons and notes of its list that the account may see, and none for an account that may see nothing.',
				'de_DE' => 'Gibt dem Dashboard die Seite der Rolle des Kontos als erste Ansicht: die Kacheln, Aktionsknöpfe und Hinweise ihrer Liste, die das Konto sehen darf, und keine für ein Konto, das nichts sehen darf.',
			],
		],
		'install' => [
			'/data/pages.php' => [
				'en_US' => 'The list of blocks of each role, kept in one file that the backup carries; it is written whole and under a lock, one role at a time, and only on the list that was opened.',
				'de_DE' => 'Die Liste der Blöcke jeder Rolle, in einer Datei, die das Backup enthält; sie wird immer ganz und unter Sperre geschrieben, jeweils für eine Rolle und nur auf die Liste, die geöffnet wurde.',
			],
		],
	],
	'category'		=> 'system',
	'version'			=> '2.0.0',
	// The kernel with the tiles of the Dashboard (\Nino\Modules\Dashboard\Admin::offer(), ::tiles()) and the permission of each screen of the workbench. A kernel without the views of the Dashboard
	// never fires the callback and the script registers no view: the feature gives such a Dashboard nothing and breaks nothing
	'nino'				=> '^2.0',
	'requires'		=> [],
	'data'				=> [ '/data/pages.php' ],
	'settings'		=> [],
];
