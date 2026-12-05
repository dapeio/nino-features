<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/theme/nav]]'	=> 'Theme',

	// The sentence for a project whose folder of the working theme has no theme.json, and what it says of a failure the server gave no word for
	'[[/_admin/theme/empty]]'	=> 'Diese Website ist noch keine Theme-Website.',
	'[[/_admin/theme/error/load]]'	=> 'Das Theme konnte nicht geladen werden.',

	// The facts of the working theme
	'[[/_admin/theme/label/name]]'	=> 'Name',
	'[[/_admin/theme/label/version]]'	=> 'Version',
	'[[/_admin/theme/label/license]]'	=> 'Lizenz',
	'[[/_admin/theme/label/source]]'	=> 'Quelle',
	'[[/_admin/theme/label/built]]'	=> 'Zuletzt gebaut',
	'[[/_admin/theme/source/none]]'	=> 'Keine Quelle genannt',
	'[[/_admin/theme/source/of]]'	=> 'Übernommen aus %s, Version %s',

	// What the last build did not take
	'[[/_admin/theme/problem]]'	=> 'Die Datei %s macht den Ordner des Themes zu keinem Theme. Die Website zeigt den letzten guten Bau.',
	'[[/_admin/theme/problem/folder]]'	=> 'Der Ordner des Themes ist kein Theme. Die Website zeigt den letzten guten Bau.',
	'[[/_admin/theme/problem/unfinished]]'	=> 'Eine Änderung mehrerer Dateien des Themes ist nicht zu Ende gegangen. Es wird nichts gebaut, bis sie beendet ist. Das Stylesheet ist der letzte gute Bau; die Blocks sind die des Ordners, wie er liegt.',
	'[[/_admin/theme/problem/code]]'	=> 'Grund: %s',
	'[[/_admin/theme/why/unreadable]]'	=> 'Der Ordner des Themes kann nicht gelesen werden.',
	'[[/_admin/theme/why/empty]]'	=> 'Der Ordner des Themes enthält keine Datei.',
	'[[/_admin/theme/why/swap]]'	=> 'Die Datei der Ausgabe konnte nicht ersetzt werden.',
	'[[/_admin/theme/why/busy]]'	=> 'Eine andere Änderung des Arbeits-Themes läuft gerade.',
	'[[/_admin/theme/why/unfinished]]'	=> 'Der Ordner kann Dateien von zwei Themes enthalten. Eine ganze Aktivierung eines Themes beendet die Änderung.',
	'[[/_admin/theme/why/unlockable]]'	=> 'Das Arbeits-Theme kann nicht gesperrt werden.',
	'[[/_admin/theme/brand]]'	=> 'Design nimmt die Marke des Themes nicht: der Wert von %s ist falsch. Das Theme schlägt keine Marke vor.',
	'[[/_admin/theme/foreign]]'	=> 'Das Stylesheet des Themes wurde von Hand geändert und vom letzten Bau ersetzt. Eine eigene Regel gehört in die theme.css des Themes.',
	'[[/_admin/theme/section/resting]]'	=> 'Teile, die ruhen',
	'[[/_admin/theme/section/dropped]]'	=> 'Werte, die ausgelassen wurden',
	'[[/_admin/theme/section/absent]]'	=> 'Teile ohne Gruppe in diesem Projekt',
	'[[/_admin/theme/section/skipped]]'	=> 'Pfade, die kein Teil eines Themes nennt',
	'[[/_admin/theme/resting/feature]]'	=> 'Der Teil verlangt %s, das dieses Projekt nicht hat.',
	'[[/_admin/theme/resting/version]]'	=> 'Der Teil verlangt %s, und die vorhandene Version ist %s.',
	'[[/_admin/theme/dropped/token]]'	=> 'Die Gruppe hat dieses Token nicht.',
	'[[/_admin/theme/dropped/value]]'	=> 'Das Token nimmt diesen Wert nicht.',
	'[[/_admin/theme/dropped/standard]]'	=> 'Die Komponente hat diesen Stil nicht; ihr eigener Standard-Stil bleibt.',
	'[[/_admin/theme/more]]'	=> '%s weitere sind nicht aufgeführt.',
	'[[/_admin/theme/nothing]]'	=> 'Der letzte Bau hat nichts ausgelassen.',
];
