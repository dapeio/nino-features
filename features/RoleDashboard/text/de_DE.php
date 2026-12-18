<?php
declare(strict_types=1);

// The panel's own words, one file per interface language (see Admin::text()):
// merged into the workbench's fills while the feature is active, never into the
// project's text files - the label of the view the Dashboard shows among them,
// since the Dashboard reads it as a key
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/role-dashboard/nav]]'	=> 'Dashboard je Rolle',

	// The view of the Dashboard: the label of its tab, which the server names in the answer of the Dashboard
	'[[/_admin/role-dashboard/view/label]]'	=> 'Redaktion',

	// The choice of the role: its name, what it does, one entry (the role and the number of its blocks) and the number of blocks
	'[[/_admin/role-dashboard/label/role]]'	=> 'Rolle',
	'[[/_admin/role-dashboard/hint/role]]'	=> 'Konten mit dieser Rolle sehen die Seite, wenn sie das Dashboard öffnen. Eine Rolle ohne Blöcke bekommt keine eigene Seite.',
	'[[/_admin/role-dashboard/label/role-option]]'	=> '%s (%s)',
	'[[/_admin/role-dashboard/count/none]]'	=> 'noch kein Block',
	'[[/_admin/role-dashboard/count/one]]'	=> '1 Block',
	'[[/_admin/role-dashboard/count/many]]'	=> '%s Blöcke',

	// The list of blocks: its name, what it says where it is empty, and where there is no role at all
	'[[/_admin/role-dashboard/list/label]]'	=> 'Blöcke der Seite',
	'[[/_admin/role-dashboard/empty/list]]'	=> 'Diese Rolle hat noch keine Blöcke. Lege mit „Block hinzufügen“ den ersten an.',
	'[[/_admin/role-dashboard/empty/roles]]'	=> 'Es gibt noch keine Rolle. Lege im Panel „Nutzer“ eine an.',

	// The kinds of block, and what a tile is by its kind
	'[[/_admin/role-dashboard/art/actions]]'	=> 'Kleine Aktionen',
	'[[/_admin/role-dashboard/art/note]]'	=> 'Hinweis',
	'[[/_admin/role-dashboard/kind/stock]]'	=> 'Bestand',
	'[[/_admin/role-dashboard/kind/todo]]'	=> 'Zu tun',

	// The line under the title of a block
	'[[/_admin/role-dashboard/row/big]]'	=> 'große Aktion',
	'[[/_admin/role-dashboard/row/unseen]]'	=> 'Dein Konto sieht diese Kachel nicht. Sie bleibt in der Liste gespeichert.',
	'[[/_admin/role-dashboard/row/actions-none]]'	=> 'Noch keine Aktion',
	'[[/_admin/role-dashboard/row/note-empty]]'	=> 'Noch kein Text',

	// The buttons of a block and of its actions: %s is the name of the block, or the number of the action
	'[[/_admin/role-dashboard/label/move-up]]'	=> '%s nach oben',
	'[[/_admin/role-dashboard/label/move-down]]'	=> '%s nach unten',
	'[[/_admin/role-dashboard/label/remove]]'	=> '%s entfernen',
	'[[/_admin/role-dashboard/label/action-n]]'	=> 'Aktion %s',
	'[[/_admin/role-dashboard/label/action-add]]'	=> 'Aktion hinzufügen',
	'[[/_admin/role-dashboard/label/action-remove]]'	=> 'Aktion %s entfernen',
	'[[/_admin/role-dashboard/label/test]]'	=> 'Testen',

	// The fields of a block, each with what it does
	'[[/_admin/role-dashboard/field/word]]'	=> 'Wort am Knopf',
	'[[/_admin/role-dashboard/hint/word]]'	=> 'Steht auf dem Knopf der Kachel statt ihres eigenen Wortes. Leer lassen, wenn das Wort der Kachel bleiben soll. Eine Kachel ohne Knopf zeigt es nicht.',
	'[[/_admin/role-dashboard/field/big]]'	=> 'Große Aktion',
	'[[/_admin/role-dashboard/hint/big]]'	=> 'Zeigt den Knopf der Kachel groß über die ganze Breite.',
	'[[/_admin/role-dashboard/field/note]]'	=> 'Text',
	'[[/_admin/role-dashboard/hint/note]]'	=> 'Der Hinweis erscheint als Karte auf der Seite. Er wird als einfacher Text angezeigt.',
	'[[/_admin/role-dashboard/field/action-word]]'	=> 'Wort',
	'[[/_admin/role-dashboard/field/address]]'	=> 'Adresse',
	'[[/_admin/role-dashboard/hint/address]]'	=> 'Öffne die Ansicht, zu der der Knopf führen soll, und füge ihre Adresse aus der Adresszeile hier ein. „Testen“ öffnet sie in einem neuen Tab.',

	// Adding a block: the button, the dialog with its search and its groups, and what it says where the list is full
	'[[/_admin/role-dashboard/label/add]]'	=> 'Block hinzufügen',
	'[[/_admin/role-dashboard/title/add]]'	=> 'Block hinzufügen',
	'[[/_admin/role-dashboard/search/add]]'	=> 'Blöcke suchen',
	'[[/_admin/role-dashboard/empty/add]]'	=> 'Nichts gefunden.',
	'[[/_admin/role-dashboard/group/own]]'	=> 'Eigene Blöcke',
	'[[/_admin/role-dashboard/group/elements]]'	=> 'Elementtypen',
	'[[/_admin/role-dashboard/group/other]]'	=> 'Weitere',
	'[[/_admin/role-dashboard/desc/actions]]'	=> 'Eine Reihe von Knöpfen, die zu Bereichen der Workbench führen.',
	'[[/_admin/role-dashboard/desc/note]]'	=> 'Ein Text für die Redaktion, als Karte.',
	'[[/_admin/role-dashboard/desc/tile]]'	=> 'Kachel · %s',
	'[[/_admin/role-dashboard/msg/full]]'	=> 'Die Seite hat schon %s Blöcke. Mehr passen nicht darauf.',
	'[[/_admin/role-dashboard/msg/actions-full]]'	=> 'Eine Reihe hat höchstens %s Aktionen.',

	// The draft as a page, and what the panel says of its own doing
	'[[/_admin/role-dashboard/preview/empty]]'	=> 'Hier erscheint die Seite, sobald sie einen Block hat.',
	'[[/_admin/role-dashboard/preview/head]]'	=> 'Die Vorschau zeigt, was Dein Konto sehen darf – auch wenn die Rolle mehr darf.',
	'[[/_admin/role-dashboard/preview/hidden]]'	=> 'Dein Konto sieht diese Kachel nicht. Die Vorschau zeigt keine Daten dieser Kachel.',
	'[[/_admin/role-dashboard/preview/none]]'	=> 'Dein Konto sieht von diesen Blöcken keinen.',
	'[[/_admin/role-dashboard/preview/failed]]'	=> 'Die Vorschau konnte nicht aktualisiert werden. Sie zeigt den letzten Stand und versucht es nach Deiner nächsten Änderung noch einmal.',
	'[[/_admin/role-dashboard/msg/lacks]]'	=> 'Die Rolle %s sieht diesen Block nicht. Ihr fehlt das Recht auf %s.',
	'[[/_admin/role-dashboard/msg/lacks-action]]'	=> 'Die Rolle %s sieht die Aktion „%s“ nicht. Ihr fehlt das Recht auf %s.',
	'[[/_admin/role-dashboard/msg/hidden]]'	=> 'Dein Konto sieht diese Kachel nicht. In der Vorschau steht nur ihr Titel.',
	'[[/_admin/role-dashboard/msg/twice]]'	=> 'Diese Kachel steht schon weiter oben. Die Seite zeigt sie nur einmal.',
	'[[/_admin/role-dashboard/msg/empty]]'	=> 'Dein Konto darf keine dieser Aktionen öffnen. Die Vorschau zeigt den Block nicht.',
	'[[/_admin/role-dashboard/label/roles]]'	=> 'Rollen öffnen',
	'[[/_admin/role-dashboard/msg/reloaded]]'	=> 'Die Liste wurde neu geladen.',
	'[[/_admin/role-dashboard/error/load]]'	=> 'Laden hat nicht geklappt. Versuch es gleich noch einmal.',
	'[[/_admin/role-dashboard/error/save]]'	=> 'Speichern hat nicht geklappt. Versuch es gleich noch einmal.',
	'[[/_admin/role-dashboard/error/fix]]'	=> 'Speichern hat nicht geklappt. Prüf die markierten Felder.',
	'[[/_admin/role-dashboard/error/address]]'	=> 'Adresse ist ungültig: erwartet wird eine Adresse aus der Adresszeile der Workbench.',

	// What the server refuses a list for, by the code it sends (\Nino\Http::fail())
	'[[/_admin/error/role_dashboard_role]]'	=> 'Diese Rolle gibt es nicht.',
	'[[/_admin/error/role_dashboard_blocks]]'	=> 'Die Liste ist ungültig: erwartet werden höchstens %s Blöcke.',
	'[[/_admin/error/role_dashboard_block]]'	=> 'Der Block ist ungültig.',
	'[[/_admin/error/role_dashboard_tile]]'	=> 'Diese Kachel gibt es auf dieser Website nicht.',
	'[[/_admin/error/role_dashboard_option]]'	=> 'Die Einstellungen der Kachel sind ungültig.',
	'[[/_admin/error/role_dashboard_word]]'	=> 'Das Wort ist ungültig: erwartet werden 1 bis %s Zeichen, die nicht mit „/“ beginnen.',
	'[[/_admin/error/role_dashboard_note]]'	=> 'Der Text ist ungültig: erwartet werden 1 bis %s Zeichen in einer Zeile.',
	'[[/_admin/error/role_dashboard_items]]'	=> 'Die Aktionen sind ungültig: erwartet werden 1 bis %s Aktionen.',
	'[[/_admin/error/role_dashboard_address]]'	=> 'Adresse ist ungültig: erwartet wird ein Bereich dieser Workbench.',
	'[[/_admin/error/role_dashboard_changed]]'	=> 'Die Liste dieser Rolle wurde geändert, seit Du sie geöffnet hast.',
	'[[/_admin/error/role_dashboard_stored]]'	=> 'Die gespeicherten Listen lassen sich nicht lesen. Die Liste wurde nicht gespeichert.',
	'[[/_admin/error/role_dashboard_write]]'	=> 'Die Liste konnte nicht geschrieben werden. Versuch es gleich noch einmal.',

	// Filling the list from a template: the button, its dialog, the templates, the one question where the draft has blocks, and the words of the actions a template brings
	'[[/_admin/role-dashboard/label/template]]'	=> 'Aus Vorlage füllen',
	'[[/_admin/role-dashboard/title/template]]'	=> 'Aus Vorlage füllen',
	'[[/_admin/role-dashboard/search/template]]'	=> 'Vorlagen suchen',
	'[[/_admin/role-dashboard/empty/template]]'	=> 'Keine Vorlage gefunden.',
	'[[/_admin/role-dashboard/template/blog]]'	=> 'Blog',
	'[[/_admin/role-dashboard/template/blog-desc]]'	=> 'Der Bereich der Beiträge mit seiner großen Aktion und die neuesten Anfragen.',
	'[[/_admin/role-dashboard/template/website]]'	=> 'Website',
	'[[/_admin/role-dashboard/template/website-desc]]'	=> 'Die neuesten Anfragen und Aktionen für Öffnungszeiten, Seiten und das Titelbild.',
	'[[/_admin/role-dashboard/confirm/template-title]]'	=> 'Liste ersetzen',
	'[[/_admin/role-dashboard/confirm/template]]'	=> 'Die Vorlage "%s" ersetzt die Blöcke, die Du gerade bearbeitest. Gespeichert wird erst, wenn Du auf Speichern klickst.',
	'[[/_admin/role-dashboard/template/action/hours]]'	=> 'Öffnungszeiten',
	'[[/_admin/role-dashboard/template/action/pages]]'	=> 'Seiten',
	'[[/_admin/role-dashboard/template/action/image]]'	=> 'Titelbild',
];
