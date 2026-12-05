<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/theme-catalogue/nav]]'	=> 'Theme-Katalog',

	// The list: what stands where there is nothing to show or the list could not be had
	'[[/_admin/theme-catalogue/empty]]'	=> 'Es gibt keine Themes.',
	'[[/_admin/theme-catalogue/error/load]]'	=> 'Die Themes konnten nicht geladen werden.',
	'[[/_admin/theme-catalogue/list]]'	=> 'Themes',

	// A card: where the theme comes from, what the badges say and the one button
	'[[/_admin/theme-catalogue/origin/shipped]]'	=> 'Ausgeliefert',
	'[[/_admin/theme-catalogue/origin/installed]]'	=> 'Katalog',
	'[[/_admin/theme-catalogue/origin/own]]'	=> 'Eigener Bestand',
	'[[/_admin/theme-catalogue/working]]'	=> 'Aktiv',
	'[[/_admin/theme-catalogue/version]]'	=> 'Version %s',
	'[[/_admin/theme-catalogue/license]]'	=> 'Lizenz %s',
	'[[/_admin/theme-catalogue/activate]]'	=> 'Aktivieren',

	// The buttons of a card that holds a theme of the own themes, and what the errors of the three actions say where the server has no sentence of its own
	'[[/_admin/theme-catalogue/download]]'	=> 'Herunterladen',
	'[[/_admin/theme-catalogue/error/download]]'	=> 'Die Theme-Datei konnte nicht heruntergeladen werden.',
	'[[/_admin/theme-catalogue/error/upload]]'	=> 'Die Theme-Datei konnte nicht übernommen werden.',
	'[[/_admin/theme-catalogue/error/delete]]'	=> 'Das Theme konnte nicht gelöscht werden.',

	// A theme file is chosen above the list and shown before it is kept: the field, the dialog, what its key asks and what is said afterwards
	'[[/_admin/theme-catalogue/upload/label]]'	=> 'Theme-Datei',
	'[[/_admin/theme-catalogue/upload/button]]'	=> 'Theme hochladen',
	'[[/_admin/theme-catalogue/upload/note]]'	=> 'Eine Theme-Datei (.tar.gz) bis %s MB. Sie wird zuerst gezeigt und erst übernommen, wenn Du es sagst.',
	'[[/_admin/theme-catalogue/upload/title]]'	=> 'Theme übernehmen',
	'[[/_admin/theme-catalogue/upload/counts]]'	=> 'Dateien: %s, Teile: %s, Looks: %s, Blöcke: %s',
	'[[/_admin/theme-catalogue/upload/groups]]'	=> 'Teile für Gruppen, die dieses Projekt nicht hat: %s',
	'[[/_admin/theme-catalogue/upload/none]]'	=> 'keine',
	'[[/_admin/theme-catalogue/upload/keep]]'	=> 'Theme übernehmen',
	'[[/_admin/theme-catalogue/upload/taken]]'	=> 'Die eigenen Themes haben schon ein Theme mit dem Schlüssel %s: Version %s vom %s. Diese Datei ist Version %s vom %s.',
	'[[/_admin/theme-catalogue/upload/both-help]]'	=> 'Beide behalten übernimmt diese Datei unter dem Schlüssel %s.',
	'[[/_admin/theme-catalogue/upload/replace-help]]'	=> 'Ersetzen entfernt den Ordner dort samt allem, was darin liegt, auch Notizen und andere Dateien.',
	'[[/_admin/theme-catalogue/upload/replace]]'	=> 'Ersetzen',
	'[[/_admin/theme-catalogue/upload/both]]'	=> 'Beide behalten',
	'[[/_admin/theme-catalogue/upload/other]]'	=> 'Ein mitgeliefertes oder ein installiertes Theme hat den Schlüssel %s. Dieses Theme wird unter dem Schlüssel %s übernommen; das andere bleibt, wie es ist.',
	'[[/_admin/theme-catalogue/upload/kept]]'	=> 'Das Theme %s ist übernommen.',
	'[[/_admin/theme-catalogue/upload/kept-as]]'	=> 'Das Theme %s ist unter dem Schlüssel %s übernommen.',
	'[[/_admin/theme-catalogue/upload/replaced]]'	=> 'Das Theme %s ist ersetzt.',

	// A theme of the own themes is deleted
	'[[/_admin/theme-catalogue/delete/title]]'	=> 'Theme löschen',
	'[[/_admin/theme-catalogue/delete/message]]'	=> 'Das Theme %s wird samt allen Dateien gelöscht. Das Arbeits-Theme und die Website bleiben, wie sie sind. Lade es vorher herunter, wenn Du eine Kopie behalten willst.',
	'[[/_admin/theme-catalogue/delete/done]]'	=> 'Das Theme %s ist gelöscht.',

	// A website that is no theme website: the sentence over the list, the link in it, and what the refusal of an activation says
	'[[/_admin/theme-catalogue/no-theme]]'	=> 'Diese Website ist noch keine Theme-Website. Ein Theme lässt sich aktivieren, sobald die Website umgestiegen ist.',
	'[[/_admin/theme-catalogue/no-theme/link]]'	=> 'Zum Umstieg im Panel Theme',
	'[[/_admin/error/theme-catalogue_no_theme]]'	=> 'Diese Website ist noch keine Theme-Website. Steige zuerst im Panel Theme um. Nichts wurde geändert.',

	// The catalogue on the net: the button above the list, the dialog with what it offers, and what is said of an offer
	'[[/_admin/theme-catalogue/net/button]]'	=> 'Aus dem Katalog',
	'[[/_admin/theme-catalogue/net/reading]]'	=> 'Der Katalog wird gelesen.',
	'[[/_admin/theme-catalogue/net/title]]'	=> 'Themes des Katalogs',
	'[[/_admin/theme-catalogue/net/empty]]'	=> 'Der Katalog bietet keine Themes an.',
	'[[/_admin/theme-catalogue/net/state/available]]'	=> 'Nicht installiert',
	'[[/_admin/theme-catalogue/net/state/current]]'	=> 'Installiert',
	'[[/_admin/theme-catalogue/net/state/upgrade]]'	=> 'Aktualisierung verfügbar',
	'[[/_admin/theme-catalogue/net/state/incompatible]]'	=> 'Hier nicht installierbar',
	'[[/_admin/theme-catalogue/net/local]]'	=> 'Installiert: Version %s',
	'[[/_admin/theme-catalogue/net/features]]'	=> 'Kommt mit den Features: %s',
	'[[/_admin/theme-catalogue/net/fonts]]'	=> 'Nutzt Schriften, die dieses Projekt nicht hat: %s. Sie werden nicht mit installiert.',
	'[[/_admin/theme-catalogue/net/blocked]]'	=> 'Braucht Features, die der Katalog nicht liefern kann: %s',
	'[[/_admin/theme-catalogue/net/nino]]'	=> 'Geschrieben für Nino %s, das dieses Projekt nicht ist.',
	'[[/_admin/theme-catalogue/net/install]]'	=> 'Installieren',
	'[[/_admin/theme-catalogue/net/update]]'	=> 'Aktualisieren',
	'[[/_admin/theme-catalogue/net/install/title]]'	=> 'Theme installieren',
	'[[/_admin/theme-catalogue/net/update/title]]'	=> 'Theme aktualisieren',
	'[[/_admin/theme-catalogue/net/install/message]]'	=> 'Das Theme %s, Version %s, wird aus dem Katalog installiert. Die Website bleibt, wie sie ist, bis das Theme aktiviert wird.',
	'[[/_admin/theme-catalogue/net/update/message]]'	=> 'Das installierte Theme %s wird auf Version %s aktualisiert. Die Website bleibt, wie sie ist, auch wo dieses Theme das Arbeits-Theme ist.',
	'[[/_admin/theme-catalogue/net/install/features]]'	=> 'Diese Features werden mit installiert und eingeschaltet:',
	'[[/_admin/theme-catalogue/net/install/done]]'	=> 'Das Theme %s, Version %s, ist installiert.',
	'[[/_admin/theme-catalogue/net/update/done]]'	=> 'Das Theme %s ist auf Version %s aktualisiert.',
	'[[/_admin/theme-catalogue/net/install/switched]]'	=> 'Mit eingeschaltet: %s.',
	'[[/_admin/theme-catalogue/net/error/offers]]'	=> 'Der Katalog konnte nicht gelesen werden.',
	'[[/_admin/theme-catalogue/net/error/install]]'	=> 'Das Theme konnte nicht installiert werden.',
	'[[/_admin/theme-catalogue/net/error/remove]]'	=> 'Das Theme konnte nicht gelöscht werden.',

	// An installed theme is deleted from its card
	'[[/_admin/theme-catalogue/net/remove/message]]'	=> 'Das installierte Theme %s wird samt allen Dateien gelöscht. Das Arbeits-Theme und die Website bleiben, wie sie sind. Es lässt sich aus dem Katalog wieder installieren.',
	'[[/_admin/theme-catalogue/net/remove/done]]'	=> 'Das installierte Theme %s ist gelöscht.',

	// What the refusals of the catalogue on the net say that the panel of the features has no words for
	'[[/_admin/error/theme-catalogue_catalogue]]'	=> 'Der Katalog konnte nicht gelesen werden: %s',
	'[[/_admin/error/theme-catalogue_catalogue_off]]'	=> 'Der Katalog ist ausgeschaltet: /nino/catalogue/url in config.php ist leer.',
	'[[/_admin/error/theme-catalogue_offer]]'	=> 'Das Theme %s ist im Katalog nicht zu installieren: es ist in dieser oder einer neueren Version da, oder es passt nicht zu diesem Nino.',
	'[[/_admin/error/theme-catalogue_changed]]'	=> 'Das Angebot von %s hat sich geändert, seit es gezeigt wurde (jetzt Version %s). Lies den Katalog neu und frage noch einmal.',
];
