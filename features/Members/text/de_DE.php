<?php
declare(strict_types=1);

// Die Worte des Panels, eine Datei je Oberflächensprache (siehe Admin::text()): Sie werden in die Fills der Werkbank gemischt, solange das
// Feature aktiv ist, nie in die Textdateien des Projekts. Die Worte der Website sind der andere Satz, in features/Members/install/text/
return [

	// Der Eintrag im Rail, von Admin::nav() genannt - und der Name, den der Kopf über dem Bildschirm des Panels zeigt
	'[[/_admin/members/nav]]'					=> 'Mitglieder',

	// Die Kachel des Dashboards (Admin::summary())
	'[[/_admin/members/label/count]]'			=> 'Mitglieder',

	// Das Verzeichnis: was es eingrenzt, wie seine Spalten heißen, was es sagt, wo es leer ist
	'[[/_admin/members/label/search]]'			=> 'Mitglieder suchen',
	'[[/_admin/members/label/filter]]'			=> 'Gruppe',
	'[[/_admin/members/filter/all]]'			=> 'Alle Gruppen',
	'[[/_admin/members/filter/none]]'			=> 'Keine Gruppe',
	'[[/_admin/members/label/name]]'			=> 'Name',
	'[[/_admin/members/label/state]]'			=> 'Status',
	'[[/_admin/members/label/active]]'			=> 'Aktiv',
	'[[/_admin/members/label/login]]'			=> 'Letzte Anmeldung',
	'[[/_admin/members/state/active]]'			=> 'Aktiv',
	'[[/_admin/members/state/inactive]]'		=> 'Inaktiv',
	'[[/_admin/members/empty]]'					=> 'Noch keine Mitglieder.',
	'[[/_admin/members/empty/filter]]'			=> 'Keine Mitglieder gefunden.',

	// Die Leiste der Liste und die Knöpfe einer Zeile
	'[[/_admin/members/label/new]]'				=> 'Neues Mitglied',
	'[[/_admin/members/label/signout]]'			=> 'Alle abmelden',
	'[[/_admin/members/label/link]]'			=> 'Link senden',

	// Der Dialog eines neuen Mitglieds
	'[[/_admin/members/dialog/new]]'			=> 'Mitglied anlegen',
	'[[/_admin/members/label/create]]'			=> 'Mitglied anlegen',
	'[[/_admin/members/label/email]]'			=> 'E-Mail-Adresse',
	'[[/_admin/members/label/group]]'			=> 'Gruppe',
	'[[/_admin/members/hint/group]]'			=> 'Ein Wort, z. B. premium. Leer lassen für keine Gruppe.',
	'[[/_admin/members/label/invite]]'			=> 'Einladung',
	'[[/_admin/members/hint/invite]]'			=> 'Das Mitglied bekommt einen Link für die erste Anmeldung. Ohne E-Mail wird Dir der Link einmal angezeigt und nirgends gespeichert.',
	'[[/_admin/members/invite/mail]]'			=> 'Per E-Mail senden',
	'[[/_admin/members/invite/link]]'			=> 'Nur Link erstellen, ohne E-Mail',
	'[[/_admin/members/invite/none]]'			=> 'Keine Einladung',
	'[[/_admin/members/msg/added]]'				=> 'Mitglied angelegt.',
	'[[/_admin/members/msg/invited]]'			=> 'Mitglied angelegt, Einladung gesendet.',
	'[[/_admin/members/msg/invited-quiet]]'		=> 'Mitglied angelegt, Einladungslink ohne E-Mail erstellt.',

	// Der Dialog einer Änderung
	'[[/_admin/members/dialog/edit]]'			=> 'Mitglied bearbeiten',
	'[[/_admin/members/hint/active]]'			=> 'Ein inaktives Mitglied kann sich nicht anmelden und wird sofort abgemeldet.',

	// Ein Link zum Anmelden, aus einer Zeile gesendet, und der Link, der einmal gezeigt wird
	'[[/_admin/members/dialog/link-send]]'		=> 'Link senden',
	'[[/_admin/members/hint/notify]]'			=> 'Der Link gilt einmal und so lange wie ein Anmeldecode. Ohne E-Mail wird er Dir einmal angezeigt und nirgends gespeichert. Wer ihn hat, kann sich als dieses Mitglied anmelden.',
	'[[/_admin/members/invite/link-only]]'		=> 'Nur Link erstellen, ohne E-Mail',
	'[[/_admin/members/msg/sent]]'				=> 'Link gesendet.',
	'[[/_admin/members/msg/sent-quiet]]'		=> 'Link ohne E-Mail erstellt.',
	'[[/_admin/members/dialog/link]]'			=> 'Link zum Anmelden',
	'[[/_admin/members/label/the-link]]'		=> 'Link',
	'[[/_admin/members/hint/link-once]]'		=> 'Dieser Link wird nur jetzt angezeigt und nirgends gespeichert. Wer ihn hat, kann sich als dieses Mitglied anmelden – gib ihn also selbst weiter.',
	'[[/_admin/members/label/copy]]'			=> 'Link kopieren',
	'[[/_admin/members/msg/copied]]'			=> 'Link kopiert.',

	// Die Fragen
	'[[/_admin/members/confirm/delete-title]]'	=> 'Mitglied löschen',
	'[[/_admin/members/confirm/delete]]'		=> '%s löschen? Das Konto wird gelöscht. Das lässt sich nicht rückgängig machen.',
	'[[/_admin/members/confirm/signout]]'		=> 'Alle Mitglieder abmelden? Sie werden auf allen Geräten abgemeldet, auch auf gemerkten, und müssen einen neuen Link oder Code anfordern.',
	'[[/_admin/members/msg/signedout]]'			=> 'Alle Mitglieder wurden abgemeldet.',

	'[[/_admin/members/loading]]'				=> 'Mitglieder werden geladen ...',
	'[[/_admin/members/state/all]]'				=> 'Alle Status',
	'[[/_admin/members/row/open]]'				=> '%s öffnen',
	'[[/_admin/members/row/link]]'				=> '%s einen Link senden',
	'[[/_admin/members/row/delete]]'			=> '%s löschen',
	'[[/_admin/members/select/page]]'			=> 'Alle Mitglieder dieser Seite auswählen',
	'[[/_admin/members/select/row]]'			=> '%s auswählen',
	'[[/_admin/members/confirm/delete-many-title]]'	=> 'Mitglieder löschen',
	'[[/_admin/members/sort/by]]'				=> 'Mitglieder sortieren nach',
	'[[/_admin/members/sort/none]]'				=> 'Reihenfolge der Mitglieder',
	'[[/_admin/members/sort/up]]'				=> '%s, aufsteigend',
	'[[/_admin/members/sort/down]]'				=> '%s, absteigend',
	'[[/_admin/members/confirm/delete-many]]'	=> 'Ausgewählte Mitglieder löschen (%s)? Die Konten werden gelöscht. Das lässt sich nicht rückgängig machen.',
	'[[/_admin/members/msg/deleted-many]]'		=> 'Gelöschte Mitglieder: %s.',
	'[[/_admin/members/label/signout-one]]'		=> 'Überall abmelden',
	'[[/_admin/members/confirm/signout-one]]'	=> '%s auf allen Geräten abmelden? Danach muss das Mitglied einen neuen Link oder Code anfordern.',
	'[[/_admin/members/msg/signedout-one]]'		=> 'Das Mitglied wurde abgemeldet.',
	'[[/_admin/members/missing]]'				=> 'Dieses Mitglied gibt es nicht mehr.',

	// Der Hinweis über der Tabelle, wo der Server den Client nicht vor der Arbeit nach der Antwort entlässt (Admin::apiList())
	'[[/_admin/members/note/server]]'			=> 'Auf diesem Server verrät das Anmeldeformular, ob es zu einer Adresse ein Konto gibt: Mit Konto dauert die Antwort länger. Server, die vor der restlichen Arbeit antworten (php-fpm, LiteSpeed), verbergen das. Auch dort kann ein ausgelasteter Server die nächste Anfrage verzögern, und ein ausfallender Mailversand fällt auf.',
	'[[/_admin/members/note/braked]]'			=> 'Anmeldungen sind gebremst: Im Postausgang warten noch Mails. Bis sie zugestellt sind, wird keine neue Anmelde-Mail eingereiht.',
	'[[/_admin/members/note/server-ok]]'		=> 'Das Anmeldeformular verrät nicht, welche Adressen ein Konto haben, weil dieser Server antwortet, bevor er die restliche Arbeit erledigt. Zwei Grenzen bleiben: Ein ausgelasteter Server kann die nächste Anfrage verzögern, und ein ausfallender Mailversand fällt auf.',
	'[[/_admin/members/note/cap]]'				=> 'Die Einstellung „Anforderungen“ erlaubt mehr, als das Mail-Limit des Kernels je Besucher zulässt (%s pro Stunde, /nino/mail/cap). Das Limit greift zuerst und gilt auch für die Mails der anderen Features.',

	// Was das Panel zu einer Anfrage sagt, zu der der Server kein Wort gab
	'[[/_admin/members/error/load]]'			=> 'Die Mitglieder konnten nicht geladen werden.',
	'[[/_admin/members/error/add]]'				=> 'Das Mitglied konnte nicht angelegt werden.',
	'[[/_admin/members/error/save]]'			=> 'Die Änderung konnte nicht gespeichert werden.',
	'[[/_admin/members/error/link]]'			=> 'Der Link konnte nicht gesendet werden.',
	'[[/_admin/members/error/delete]]'			=> 'Das Mitglied konnte nicht gelöscht werden.',
	'[[/_admin/members/error/signout]]'			=> 'Die Abmeldung hat nicht geklappt.',

	// Die Sätze der Codes, mit denen das Panel antwortet (Admin::_failed(), apiAdd(), apiLink())
	'[[/_admin/error/members_invalid]]'			=> 'E-Mail-Adresse ist ungültig: erwartet wird eine Adresse wie name@example.org.',
	'[[/_admin/error/members_taken]]'			=> 'Diese E-Mail-Adresse ist bereits vergeben.',
	'[[/_admin/error/members_long]]'			=> 'Der Name darf höchstens %s Zeichen haben.',
	'[[/_admin/error/members_unknown]]'			=> 'Dieses Mitglied gibt es nicht mehr.',
	'[[/_admin/error/members_inactive]]'		=> 'Einem inaktiven Mitglied kann kein Link gesendet werden.',
	'[[/_admin/error/members_mail]]'			=> 'Die E-Mail konnte nicht gesendet werden. Prüfe die Mail-Einstellungen und die Adresse der Website und versuch es dann noch einmal.',
	'[[/_admin/error/members_ratelimit]]'		=> 'Von Deiner IP-Adresse wurden in dieser Stunde schon so viele Mails versendet, wie das Mail-Limit erlaubt. Versuch es später noch einmal.',
];
