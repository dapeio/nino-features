<?php
declare(strict_types=1);

// The Protected area feature's own workbench strings, merged into the workbench's fills while the feature is
// active (see the panel's text()) - same keys and shape the workbench's own text/<locale>.php has. The site's
// words are the other set, in features/ProtectedArea/install/text/
return [

	// The rail entry, named by Admin::nav() - and the name the head over the panel's screen shows
	'[[/_admin/nav/protected]]'							=> 'Geschützter Bereich',

	'[[/_admin/protected/label/area]]'					=> 'Geschützter Bereich',
	'[[/_admin/protected/hint/intro]]'					=> 'Die Pfade, die nach dem Passwort fragen, und das Passwort selbst. Es sind dieselben Einstellungen wie im Panel „Features“: Was Du hier änderst, ändert sich auch dort.',
	'[[/_admin/protected/label/paths]]'					=> 'Geschützte Pfade',
	'[[/_admin/protected/help/paths]]'					=> 'Ein Pfad pro Zeile, z. B. /intern, oder der Pfad einer Seite in einer Sprache, z. B. /members. Die Seite und alles darunter fragen dann unter jeder ihrer Adressen nach dem Passwort, also in jeder Sprache. Leer: Nichts ist geschützt.',
	'[[/_admin/protected/label/newpw]]'					=> 'Neues Passwort',
	'[[/_admin/protected/help/newpw]]'					=> 'Ein neues Passwort meldet alle ab: Wer den Bereich mit dem alten entsperrt hat, wird erneut gefragt. Mindestens %s Zeichen, zweimal eingegeben. Lass beide Felder leer, um das Passwort zu behalten. Es wird hier nie angezeigt.',
	'[[/_admin/protected/label/newpw2]]'				=> 'Neues Passwort wiederholen',
	'[[/_admin/protected/msg/haspw]]'					=> 'Ein Passwort ist gesetzt.',
	'[[/_admin/protected/msg/nopw]]'					=> 'Kein Passwort gesetzt. Deshalb ist noch nichts geschützt, egal welche Pfade eingetragen sind.',
	'[[/_admin/protected/error/mismatch]]'				=> 'Die beiden Passwörter stimmen nicht überein.',
	'[[/_admin/protected/msg/pwsaved]]'					=> 'Passwort geändert. Alle sind abgemeldet.',

	'[[/_admin/protected/label/signoutall]]'			=> 'Alle abmelden',
	'[[/_admin/protected/confirm/signout]]'				=> 'Alle abmelden? Wer den geschützten Bereich entsperrt hat, wird erneut nach dem Passwort gefragt.',
	'[[/_admin/protected/msg/signedout]]'				=> 'Alle sind abgemeldet.',

	// What the panel says of a failure the server gave no word for: the screen, which is the key
	// Nino.adminUi.panel() takes for a failed load, and the save
	'[[/_admin/protected/error/fields]]'					=> 'Prüf die markierten Felder.',
	'[[/_admin/protected/error/load]]'					=> 'Laden hat nicht geklappt. Versuch es gleich noch einmal.',
	'[[/_admin/protected/error/save]]'					=> 'Speichern hat nicht geklappt. Versuch es gleich noch einmal.',

	// The sentences of the codes the panel answers with (Admin::apiSave())
	'[[/_admin/error/protected_paths]]'					=> 'Die Pfade sind ungültig: erwartet wird ein Pfad pro Zeile.',
	'[[/_admin/error/protected_path]]'					=> '%s lässt sich nicht schützen: Ein Pfad beginnt mit genau einem Schrägstrich und darf kein Werkzeug oder Endpunkt von Nino sein.',
	'[[/_admin/error/protected_short]]'					=> 'Das Passwort ist zu kurz: erwartet werden mindestens %s Zeichen.',
	'[[/_admin/error/protected_long]]'					=> 'Das Passwort ist zu lang: erlaubt sind höchstens %s Zeichen.',
	'[[/_admin/error/protected_setting]]'				=> 'Die Einstellung wurde nicht gespeichert: %s',
];
