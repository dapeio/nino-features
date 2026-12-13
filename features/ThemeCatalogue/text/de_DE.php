<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/theme-catalogue/nav]]'	=> 'Theme-Katalog',

	// The list: what stands where there is nothing to show or the list could not be had
	'[[/_admin/theme-catalogue/empty]]'	=> 'Noch keine Themes.',
	'[[/_admin/theme-catalogue/error/load]]'	=> 'Die Themes konnten nicht geladen werden.',
	'[[/_admin/theme-catalogue/list]]'	=> 'Themes',

	// A card: where the theme comes from, what the badges say and the one button
	'[[/_admin/theme-catalogue/origin/shipped]]'	=> 'Ausgeliefert',
	'[[/_admin/theme-catalogue/origin/installed]]'	=> 'Katalog',
	'[[/_admin/theme-catalogue/origin/own]]'	=> 'Eigene Themes',
	'[[/_admin/theme-catalogue/working]]'	=> 'Aktiv',
	'[[/_admin/theme-catalogue/version]]'	=> 'Version %s',
	'[[/_admin/theme-catalogue/license]]'	=> 'Lizenz %s',
	'[[/_admin/theme-catalogue/activate]]'	=> 'Aktivieren',

	// The buttons of a card that holds a theme of the own themes, and what the errors of the three actions say where the server has no sentence of its own
	'[[/_admin/theme-catalogue/download]]'	=> 'Herunterladen',
	'[[/_admin/theme-catalogue/error/download]]'	=> 'Die Theme-Datei konnte nicht heruntergeladen werden.',
	'[[/_admin/theme-catalogue/error/upload]]'	=> 'Die Theme-Datei konnte nicht gespeichert werden.',
	'[[/_admin/theme-catalogue/error/delete]]'	=> 'Das Theme konnte nicht gelöscht werden.',

	// A theme file is chosen above the list and shown before it is kept: the field, the dialog, what its key asks and what is said afterwards
	'[[/_admin/theme-catalogue/upload/label]]'	=> 'Theme-Datei',
	'[[/_admin/theme-catalogue/upload/button]]'	=> 'Theme hochladen',
	'[[/_admin/theme-catalogue/upload/note]]'	=> 'Eine Theme-Datei (.tar.gz) bis %s MB. Du siehst sie Dir zuerst an, gespeichert wird sie erst nach Deiner Bestätigung.',
	'[[/_admin/theme-catalogue/upload/title]]'	=> 'Theme übernehmen',
	'[[/_admin/theme-catalogue/upload/counts]]'	=> 'Dateien: %s, Teile: %s, Stile: %s, Blocks: %s',
	'[[/_admin/theme-catalogue/upload/groups]]'	=> 'Teile für Gruppen, die dieses Projekt nicht hat: %s',
	'[[/_admin/theme-catalogue/upload/none]]'	=> 'keine',
	'[[/_admin/theme-catalogue/upload/keep]]'	=> 'Theme übernehmen',
	'[[/_admin/theme-catalogue/upload/taken]]'	=> 'Unter den eigenen Themes gibt es bereits ein Theme mit dem Schlüssel %s: Version %s vom %s. Diese Datei enthält Version %s vom %s.',
	'[[/_admin/theme-catalogue/upload/both-help]]'	=> 'Mit „Beide behalten“ wird diese Datei unter dem Schlüssel %s gespeichert.',
	'[[/_admin/theme-catalogue/upload/replace-help]]'	=> 'Beim Ersetzen wird der vorhandene Ordner mit allem darin gelöscht, auch mit Notizen und anderen Dateien.',
	'[[/_admin/theme-catalogue/upload/replace]]'	=> 'Ersetzen',
	'[[/_admin/theme-catalogue/upload/both]]'	=> 'Beide behalten',
	'[[/_admin/theme-catalogue/upload/other]]'	=> 'Ein mitgeliefertes oder installiertes Theme hat bereits den Schlüssel %s. Dieses Theme wird deshalb unter dem Schlüssel %s gespeichert, das andere bleibt unverändert.',
	'[[/_admin/theme-catalogue/upload/kept]]'	=> 'Theme %s wurde gespeichert.',
	'[[/_admin/theme-catalogue/upload/kept-as]]'	=> 'Theme %s wurde unter dem Schlüssel %s gespeichert.',
	'[[/_admin/theme-catalogue/upload/replaced]]'	=> 'Theme %s wurde ersetzt.',

	// A theme of the own themes is deleted
	'[[/_admin/theme-catalogue/delete/title]]'	=> 'Theme löschen',
	'[[/_admin/theme-catalogue/delete-of]]'	=> '„%s“ löschen',
	'[[/_admin/theme-catalogue/delete/message]]'	=> 'Theme %s mit allen Dateien löschen? Das lässt sich nicht rückgängig machen. Das Arbeits-Theme und die Website bleiben, wie sie sind. Lade das Theme vorher herunter, wenn Du eine Kopie behalten willst.',
	'[[/_admin/theme-catalogue/delete/done]]'	=> 'Theme %s wurde gelöscht.',

	// A website that is no theme website: the sentence over the list, the link in it, and what the refusal of an activation says
	'[[/_admin/theme-catalogue/no-theme]]'	=> 'Diese Website verwendet noch kein Theme. Ein Theme kannst Du aktivieren, sobald die Website umgestellt ist.',
	'[[/_admin/theme-catalogue/no-theme/link]]'	=> 'Im Panel „Theme“ umstellen',
	'[[/_admin/error/theme-catalogue_no_theme]]'	=> 'Diese Website verwendet noch kein Theme. Stelle sie zuerst im Panel „Theme“ um. Es wurde nichts geändert.',

	// The catalogue on the net: the button above the list, the dialog with what it offers, and what is said of an offer
	'[[/_admin/theme-catalogue/net/button]]'	=> 'Aus dem Katalog',
	'[[/_admin/theme-catalogue/net/reading]]'	=> 'Katalog wird geladen …',
	'[[/_admin/theme-catalogue/net/title]]'	=> 'Themes aus dem Katalog',
	'[[/_admin/theme-catalogue/net/empty]]'	=> 'Im Katalog gibt es keine Themes.',
	'[[/_admin/theme-catalogue/net/state/available]]'	=> 'Nicht installiert',
	'[[/_admin/theme-catalogue/net/state/current]]'	=> 'Installiert',
	'[[/_admin/theme-catalogue/net/state/upgrade]]'	=> 'Aktualisierung verfügbar',
	'[[/_admin/theme-catalogue/net/state/incompatible]]'	=> 'Hier nicht installierbar',
	'[[/_admin/theme-catalogue/net/local]]'	=> 'Installiert: Version %s',
	'[[/_admin/theme-catalogue/net/features]]'	=> 'Bringt diese Features mit: %s',
	'[[/_admin/theme-catalogue/net/fonts]]'	=> 'Verwendet Schriften, die in diesem Projekt fehlen: %s. Sie werden nicht mitinstalliert.',
	'[[/_admin/theme-catalogue/net/blocked]]'	=> 'Benötigt Features, die der Katalog nicht bereitstellen kann: %s',
	'[[/_admin/theme-catalogue/net/nino]]'	=> 'Benötigt Nino %s. Dieses Projekt hat eine andere Version.',
	'[[/_admin/theme-catalogue/net/install]]'	=> 'Installieren',
	'[[/_admin/theme-catalogue/net/update]]'	=> 'Aktualisieren',
	'[[/_admin/theme-catalogue/net/install/title]]'	=> 'Theme installieren',
	'[[/_admin/theme-catalogue/net/update/title]]'	=> 'Theme aktualisieren',
	'[[/_admin/theme-catalogue/net/install/message]]'	=> 'Theme %s in Version %s aus dem Katalog installieren? Die Website bleibt unverändert, bis Du das Theme aktivierst.',
	'[[/_admin/theme-catalogue/net/update/message]]'	=> 'Installiertes Theme %s auf Version %s aktualisieren? Die Website bleibt unverändert, auch wenn dieses Theme das Arbeits-Theme ist.',
	'[[/_admin/theme-catalogue/net/install/features]]'	=> 'Diese Features werden mitinstalliert und eingeschaltet:',
	'[[/_admin/theme-catalogue/net/install/done]]'	=> 'Theme %s in Version %s wurde installiert.',
	'[[/_admin/theme-catalogue/net/update/done]]'	=> 'Theme %s wurde auf Version %s aktualisiert.',
	'[[/_admin/theme-catalogue/net/install/switched]]'	=> 'Ebenfalls eingeschaltet: %s.',
	'[[/_admin/theme-catalogue/net/error/offers]]'	=> 'Der Katalog konnte nicht geladen werden.',
	'[[/_admin/theme-catalogue/net/error/install]]'	=> 'Das Theme konnte nicht installiert werden.',
	'[[/_admin/theme-catalogue/net/error/remove]]'	=> 'Das Theme konnte nicht gelöscht werden.',

	// An installed theme is deleted from its card
	'[[/_admin/theme-catalogue/net/remove/message]]'	=> 'Installiertes Theme %s mit allen Dateien löschen? Das Arbeits-Theme und die Website bleiben, wie sie sind. Du kannst das Theme später wieder aus dem Katalog installieren.',
	'[[/_admin/theme-catalogue/net/remove/done]]'	=> 'Installiertes Theme %s wurde gelöscht.',

	// What the refusals of the catalogue on the net say that the panel of the features has no words for
	'[[/_admin/error/theme-catalogue_catalogue]]'	=> 'Der Katalog konnte nicht geladen werden: %s',
	'[[/_admin/error/theme-catalogue_catalogue_off]]'	=> 'Der Katalog ist ausgeschaltet, weil /nino/catalogue/url in config.php leer ist.',
	'[[/_admin/error/theme-catalogue_offer]]'	=> 'Das Theme %s kann nicht aus dem Katalog installiert werden. Entweder ist diese oder eine neuere Version schon installiert, oder es passt nicht zu dieser Nino-Version.',
	'[[/_admin/error/theme-catalogue_changed]]'	=> 'Das Angebot für %s hat sich geändert, seit es angezeigt wurde (jetzt Version %s). Lade den Katalog neu und versuch es noch einmal.',
];
