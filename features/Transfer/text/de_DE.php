<?php
declare(strict_types=1);

// Die Workbench-Texte des Panels Import & Export, in die Fills der Workbench gemischt, solange das Feature aktiv ist (siehe text() des Panels). Ein %s füllt das Skript
return [
	'[[/_admin/transfer/nav]]'	=> 'Import & Export',
	'[[/_admin/transfer/label/type]]'	=> 'Elementtyp',
	'[[/_admin/transfer/label/count]]'	=> 'Elemente',
	'[[/_admin/transfer/label/search]]'	=> 'Typen suchen',
	'[[/_admin/transfer/label/export]]'	=> 'Exportieren',
	'[[/_admin/transfer/label/export-of]]'	=> '„%s“ exportieren',
	'[[/_admin/transfer/empty/types]]'	=> 'Noch keine Elementtypen. Leg sie im Panel „Elemente“ an.',
	'[[/_admin/transfer/empty/nomatch]]'	=> 'Keine Elementtypen gefunden.',
	'[[/_admin/transfer/msg/exported]]'	=> 'Die Datei %s wird heruntergeladen.',
	'[[/_admin/transfer/error/load]]'	=> 'Die Elementtypen konnten nicht geladen werden. Versuch es gleich noch einmal.',
	'[[/_admin/transfer/error/export]]'	=> 'Der Export hat nicht geklappt. Versuch es gleich noch einmal.',
	'[[/_admin/error/transfer_type]]'	=> 'Diesen Elementtyp gibt es nicht. Lade das Panel neu und versuch es noch einmal.',
	'[[/_admin/error/transfer_keys]]'	=> 'Dieser Elementtyp lässt sich nicht exportieren, weil ein Feld „uri“ heißt oder sein Schlüssel nur aus Ziffern besteht. Benenne den Feldschlüssel im Typ um und versuch es noch einmal.',
];
