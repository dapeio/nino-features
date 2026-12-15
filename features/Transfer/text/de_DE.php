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
	'[[/_admin/error/transfer_batch]]'	=> 'Eine Anfrage nimmt höchstens %s Zeilen auf. Lade das Panel neu und versuch es noch einmal.',
	'[[/_admin/error/transfer_columns]]'	=> 'Die Spalten passen nicht zur Datei: Es braucht eine Spalte „uri“, jede Spalte darf nur einmal vorkommen, und jede Zeile braucht so viele Zellen, wie es Spalten gibt.',
	'[[/_admin/error/transfer_value]]'	=> 'Der Wert in „%s“ ist ungültig: erwartet wird z. B. %s.',
	'[[/_admin/error/transfer_reference]]'	=> 'In „%s“ steht ein Element, das es nicht gibt: %s. Lege es zuerst an.',
	'[[/_admin/error/transfer_uri]]'	=> 'Die Element-URI ist ungültig: Ein neuer Name besteht aus Buchstaben, Ziffern, Bindestrichen und Unterstrichen und beginnt mit einem Buchstaben oder einer Ziffer. Ein Typ mit Nummern vergibt den Namen selbst: Lass die Zelle leer oder nenne ein Element, das es gibt.',
	'[[/_admin/error/transfer_duplicate]]'	=> 'Die Element-URI „%s“ steht in der Datei mehrmals. Nur die erste Zeile mit diesem Namen wird bearbeitet.',
	'[[/_admin/error/transfer_stamp]]'	=> 'Zu dieser Zeile fehlt die Vorschau. Prüfe die Datei zuerst und importiere sie danach.',
];
