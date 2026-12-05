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

	// The states: what the website was before a hard change
	'[[/_admin/theme/states/title]]'	=> 'Stände',
	'[[/_admin/theme/states/hint]]'	=> 'Vor jeder harten Änderung sichert Theme einen Stand: das Arbeits-Theme und die Farben, Schriften und Größen des Projekts. Es bleiben die %s jüngsten.',
	'[[/_admin/theme/states/empty]]'	=> 'Noch keine Stände.',
	'[[/_admin/theme/error/states]]'	=> 'Die Stände konnten nicht geladen werden.',
	'[[/_admin/theme/occasion/activate]]'	=> 'Vor dem Aktivieren von %s',
	'[[/_admin/theme/occasion/restore]]'	=> 'Vor dem Wiederherstellen des Standes vom %s',
	'[[/_admin/theme/state/design-only]]'	=> 'Nur Farben, Schriften und Größen, kein Theme',
	'[[/_admin/theme/state/unfinished]]'	=> 'Unfertig',
	'[[/_admin/theme/state/keep]]'	=> 'In den Bestand übernehmen',
	'[[/_admin/theme/kept]]'	=> 'Das Theme %s ist im eigenen Bestand.',
	'[[/_admin/theme/error/keep]]'	=> 'Das Theme des Standes konnte nicht in den Bestand übernommen werden.',

	// Restoring a state: the question, and what the answer tells
	'[[/_admin/theme/restore/title]]'	=> 'Stand wiederherstellen',
	'[[/_admin/theme/restore/message]]'	=> 'Das Arbeits-Theme wird durch das Theme des Standes vom %s ersetzt. Vorher wird ein Stand der Website gesichert, so dass sich auch das zurücknehmen lässt.',
	'[[/_admin/theme/restore/design]]'	=> 'auch Farben, Schriften und Größen von damals',
	'[[/_admin/theme/restore/design-help]]'	=> 'Ohne das Kreuz bleiben die Farben, Schriften und Größen des Projekts, wie sie sind.',
	'[[/_admin/theme/restored]]'	=> 'Der Stand ist wiederhergestellt.',
	'[[/_admin/theme/restored/maintenance]]'	=> 'Der Wartungsmodus konnte nicht eingeschaltet werden. Der Stand ist trotzdem wiederhergestellt.',
	'[[/_admin/theme/restored/design]]'	=> 'Die Farben, Schriften und Größen von damals konnten nicht zurückgeholt werden. Das Theme ist wiederhergestellt.',
	'[[/_admin/theme/restored/unfinished]]'	=> 'Der Stand wurde aus einer Änderung gesichert, die nicht zu Ende ging. Das Theme ist so zurückgeholt, wie er es hielt, und gebaut wird nicht, bis ein ganzes Theme aktiviert oder ein ganzer Stand wiederhergestellt ist.',
	'[[/_admin/theme/error/restore]]'	=> 'Der Stand konnte nicht wiederhergestellt werden.',
	'[[/_admin/theme/delete/title]]'	=> 'Stand löschen',
	'[[/_admin/theme/delete/message]]'	=> 'Der Stand vom %s wird gelöscht. Das Arbeits-Theme und die Website bleiben, wie sie sind.',
	'[[/_admin/theme/deleted]]'	=> 'Der Stand ist gelöscht.',
	'[[/_admin/theme/error/delete]]'	=> 'Der Stand konnte nicht gelöscht werden.',

	// The maintenance mode, which a hard change can switch on and which stays on until somebody ends it
	'[[/_admin/theme/maintenance/label]]'	=> 'Website solange in den Wartungsmodus',
	'[[/_admin/theme/maintenance/help]]'	=> 'Besucher sehen die Wartungsseite, bis Du den Wartungsmodus ausschaltest, hier oder im Panel Wartung. Ein angemeldetes Konto sieht die Website wie sonst.',
	'[[/_admin/theme/maintenance/on]]'	=> 'Die Website zeigt Besuchern die Wartungsseite.',
	'[[/_admin/theme/maintenance/off]]'	=> 'Wartungsmodus ausschalten',
	'[[/_admin/theme/maintenance/ended]]'	=> 'Der Wartungsmodus ist aus.',
	'[[/_admin/theme/error/maintenance]]'	=> 'Der Wartungsmodus konnte nicht geschaltet werden.',

	// What a change that was refused says (the codes of /_admin/error/theme_<code> are the ones the panel's actions send)
	'[[/_admin/error/theme_busy]]'	=> 'Eine andere Änderung des Arbeits-Themes läuft gerade. Versuche es in einem Augenblick.',
	'[[/_admin/error/theme_unlockable]]'	=> 'Das Arbeits-Theme kann nicht gesperrt werden.',
	'[[/_admin/error/theme_changed]]'	=> 'Das Arbeits-Theme wurde geändert, seit Du das Panel geöffnet hast. Das Panel wird neu geladen.',
	'[[/_admin/error/theme_state]]'	=> 'Ein Stand konnte nicht gesichert werden (%s). Es wurde nichts geändert.',
	'[[/_admin/error/theme_nostate]]'	=> 'Es gibt keinen Stand %s.',
	'[[/_admin/error/theme_notheme]]'	=> 'Der Stand %s enthält kein Theme, nur Farben, Schriften und Größen.',
	'[[/_admin/error/theme_exists]]'	=> 'Im eigenen Bestand liegt schon ein Theme mit dem Schlüssel %s.',
	'[[/_admin/error/theme_write]]'	=> 'Das Arbeits-Theme konnte nicht geschrieben werden (Datei: %s).',
	'[[/_admin/error/theme_remove]]'	=> 'Das Arbeits-Theme konnte nicht geändert werden: die Datei %s lässt sich nicht entfernen.',
	'[[/_admin/error/theme_swap]]'	=> 'Die Ausgabe des Themes konnte nicht getauscht werden.',
	'[[/_admin/error/theme_keepwrite]]'	=> 'Der eigene Bestand konnte nicht geschrieben werden (Datei: %s).',
	'[[/_admin/error/theme_mark]]'	=> 'Die Markierung einer nicht beendeten Änderung ist keine Datei (%s). Sie muss von Hand entfernt werden.',
	'[[/_admin/error/theme_unfinished]]'	=> 'Eine Änderung mehrerer Dateien wurde nicht beendet. Nur eine ganze Aktivierung oder das Wiederherstellen eines Standes macht weiter.',
	'[[/_admin/error/theme_fault]]'	=> 'Die Dateien sind kein Theme in der vorgesehenen Form (Datei: %s, Code: %s).',
	'[[/_admin/theme/keep/title]]'	=> 'In den Bestand übernehmen',
	'[[/_admin/theme/keep/taken]]'	=> 'Im eigenen Bestand liegt schon ein Theme mit dem Schlüssel %s: Version %s, vom %s. Der Stand enthält Version %s, vom %s. Was soll damit geschehen?',
	'[[/_admin/theme/keep/replace]]'	=> 'Ersetzen',
	'[[/_admin/theme/keep/both]]'	=> 'Beide behalten',
	'[[/_admin/theme/keep/both-help]]'	=> 'Beide bleiben im eigenen Bestand, das aus dem Stand unter dem Schlüssel %s.',
	'[[/_admin/theme/keep/replace-help]]'	=> 'Ersetzen entfernt den Ordner dort mit allem, was darin liegt, auch Notizen und andere Dateien.',
	'[[/_admin/theme/kept/replaced]]'	=> 'Das Theme %s im eigenen Bestand ist ersetzt.',
	'[[/_admin/theme/kept/as]]'	=> 'Der Schlüssel %s ist vergeben: das Theme liegt unter %s.',
	'[[/_admin/theme/version/none]]'	=> 'keine Version',
	'[[/_admin/error/theme_maintenance]]'	=> 'Der Wartungsmodus konnte nicht geschaltet werden.',
];
