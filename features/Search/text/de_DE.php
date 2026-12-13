<?php
declare(strict_types=1);

// Die eigenen Worte des Panels, eine Datei je Oberflächensprache (siehe
// Admin::text()): in die Fills der Workbench gemischt, solange das Feature
// aktiv ist, nie in die Textdateien des Projekts. Die Worte der Seite - des
// Suchfelds und der Trefferliste - sind der andere Satz, in
// features/Search/install/text/. Ein %s, %d und %n füllt das Skript
return [

	// Der Eintrag in der Navigation und der Name über dem Panel
	'[[/_admin/nav/search]]'								=> 'Suche',

	'[[/_admin/search/label/tile]]'					=> 'Elemente durchsuchbar',
	'[[/_admin/search/label/tile-stale]]'		=> 'Durchsuchbar (Index veraltet)',

	// Die drei Reiter
	'[[/_admin/search/tab/index]]'						=> 'Index',
	'[[/_admin/search/tab/types]]'						=> 'Typen',
	'[[/_admin/search/tab/probe]]'						=> 'Ausprobieren',

	// Die Hilfe hinter dem (?) der Abschnitte
	'[[/_admin/search/hint/index]]'						=> 'Eine Zeile je Elementtyp des Projekts. Die Suche findet nur, was indiziert ist, auch wenn anderes auf der Seite steht. Der Index wird bei jedem Speichern eines Elements automatisch neu aufgebaut. Hier baust Du ihn von Hand neu auf.',
	'[[/_admin/search/hint/types]]'						=> 'Welche Felder eines Typs in den Index kommen. Ein Typ ohne Felder wird nicht indiziert.',
	'[[/_admin/search/hint/fields]]'						=> 'Bis zu vier Felder, das wichtigste zuerst. In der Reihenfolge, in der Du sie ankreuzt, zählen sie 1,00, 0,70, 0,45 und 0,25. Die Gewichtung bestimmt die Reihenfolge der Treffer, nicht ob ein Wort gefunden wird. Zur Wahl stehen Felder mit Text; Bilder, Verweise und Ja/Nein-Felder lassen sich nicht durchsuchen.',
	'[[/_admin/search/hint/stale]]'						=> 'Der Index ist älter als der Typ, wurde aus anderen Feldern aufgebaut, als hier ausgewählt sind, oder stammt aus einer früheren Version des Features, die Wörter und Sprachen anders verarbeitet hat. Speichere und bau ihn neu auf.',
	'[[/_admin/search/hint/probe]]'						=> 'Sucht genau wie die Suche auf der Website, mit dem aktuellen Index und in der Sprache, in der Du gerade arbeitest. Wenn Du Felder änderst, siehst Du hier sofort, wie sich die Reihenfolge verschiebt.',
	'[[/_admin/search/hint/probe-limit]]'			=> 'Die besten %d Treffer.',

	'[[/_admin/search/label/type]]'					=> 'Typ',
	'[[/_admin/search/label/fields]]'				=> 'Indizierte Felder',
	'[[/_admin/search/label/index]]'					=> 'Suchindex',
	'[[/_admin/search/label/elements]]'			=> 'Elemente',
	'[[/_admin/search/label/state]]'					=> 'Zustand',
	'[[/_admin/search/label/edit]]'					=> 'Bearbeiten',
	'[[/_admin/search/label/edit-of]]'					=> '„%s“ bearbeiten',
	'[[/_admin/search/label/rebuild]]'				=> 'Neu aufbauen',
	'[[/_admin/search/label/rebuild-all]]'		=> 'Alle neu aufbauen',
	'[[/_admin/search/label/search]]'				=> 'Typen suchen',
	'[[/_admin/search/label/search-hits]]'		=> 'Treffer suchen',
	'[[/_admin/search/label/uri]]'						=> 'Adresse des Elements',
	'[[/_admin/search/label/slot]]'						=> 'Priorität %d, zählt %s',
	'[[/_admin/search/label/saveandbuild]]'	=> 'Speichern und aufbauen',

	'[[/_admin/search/label/query]]'					=> 'Suchbegriff',
	'[[/_admin/search/label/probe-types]]'		=> 'Typen durchsuchen',
	'[[/_admin/search/label/run]]'						=> 'Suchen',
	'[[/_admin/search/label/hit]]'						=> 'Treffer',
	'[[/_admin/search/label/score]]'					=> 'Score',
	'[[/_admin/search/label/coverage]]'			=> 'Abdeckung',
	'[[/_admin/search/label/matched]]'				=> 'gefunden in',

	'[[/_admin/search/empty/types]]'					=> 'Noch keine Elementtypen. Leg im Panel „Elementtypen“ einen an, dann kannst Du ihn hier indizieren.',
	'[[/_admin/search/empty/nomatch]]'				=> 'Keine Typen gefunden.',
	'[[/_admin/search/empty/probe]]'					=> 'Keine Treffer.',
	'[[/_admin/search/empty/probe-types]]'		=> 'Noch kein Typ ist indiziert. Kreuz im Reiter „Typen“ die Felder eines Typs an.',

	'[[/_admin/search/state/current]]'				=> 'aktuell',
	'[[/_admin/search/state/stale]]'					=> 'veraltet',
	'[[/_admin/search/state/missing]]'				=> 'nicht aufgebaut',
	'[[/_admin/search/state/off]]'						=> 'nicht indiziert',
	'[[/_admin/search/state/broken]]'					=> 'fehlerhaft',
	'[[/_admin/search/state/built]]'					=> 'aufgebaut: %s',

	'[[/_admin/search/msg/none]]'						=> 'Kein Typ ist zum Indizieren eingerichtet.',
	'[[/_admin/search/msg/created]]'					=> '%d Suchindex für %n Elemente erstellt.',
	'[[/_admin/search/msg/created-plural]]'	=> '%d Suchindexe für %n Elemente erstellt.',
	'[[/_admin/search/msg/removed]]'					=> 'Gespeichert. Der Typ wird nicht mehr indiziert, sein Index wurde gelöscht.',
	'[[/_admin/search/msg/rebuild]]'					=> 'Gespeichert. Bis der Index neu aufgebaut ist, werden nur die Felder durchsucht, die in alter und neuer Auswahl vorkommen.',

	// Was an der Konfiguration in der config.php nicht stimmt, in den Worten der Oberfläche; %s füllt das Skript
	'[[/_admin/search/issue/name]]'					=> 'Das ist kein gültiger Name eines Elementtyps.',
	'[[/_admin/search/issue/list]]'					=> 'Der Eintrag ist keine Liste von Feldern.',
	'[[/_admin/search/issue/notype]]'					=> 'Einen Elementtyp „%s“ gibt es nicht.',
	'[[/_admin/search/issue/priority]]'				=> 'Die Priorität „%s“ gibt es nicht. Erlaubt sind 0, 1, 2 und 3.',
	'[[/_admin/search/issue/noname]]'					=> 'Für Priorität %s ist kein Feld angegeben.',
	'[[/_admin/search/issue/nofield]]'				=> 'Der Elementtyp „%s“ hat kein Feld „%s“.',
	'[[/_admin/search/issue/none]]'					=> 'Es ist kein Feld angegeben.',

	'[[/_admin/search/error/create]]'				=> 'Die Suchindexe konnten nicht erstellt werden. Versuch es gleich noch einmal.',
	'[[/_admin/search/error/save]]'					=> 'Die Einstellungen konnten nicht gespeichert werden. Versuch es gleich noch einmal.',
	'[[/_admin/search/error/probe]]'					=> 'Die Suche konnte nicht ausgeführt werden. Versuch es gleich noch einmal.',

	// Die Sätze zu den Codes, die Admin::apiSave() nennt
	'[[/_admin/error/search_type]]'					=> 'Das ist kein gültiger Name eines Elementtyps.',
	'[[/_admin/error/search_notype]]'				=> 'Einen Elementtyp „%s“ gibt es nicht.',
	'[[/_admin/error/search_fields]]'				=> 'Die Prioritäten sind ungültig: erwartet werden Feldnamen.',
	'[[/_admin/error/search_priority]]'			=> 'Die Priorität %s gibt es nicht. Erlaubt sind 0, 1, 2 und 3.',
	'[[/_admin/error/search_field]]'					=> 'Der Elementtyp „%s“ hat kein Feld „%s“.',
	'[[/_admin/error/search_text]]'					=> 'Das Feld „%s“ enthält keinen durchsuchbaren Text.',
];
