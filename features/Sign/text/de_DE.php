<?php
declare(strict_types=1);

// Die eigenen Worte des Panels, eine Datei je Oberflächensprache (siehe Admin::text()): in die Fills der Workbench
// gemischt, solange das Feature aktiv ist, nie in die Textdateien des Projekts. Die Worte der Website sind der
// andere Satz, in features/Sign/install/text/
return [

	// Der Eintrag in der Navigation, benannt von Admin::nav() - und der Name, den der Kopf über dem Panel zeigt;
	// deshalb zeichnet der Schirm keine eigene Überschrift
	'[[/_admin/sign/nav]]'						=> 'Unterschriften',

	// Die Kachel des Dashboards (Admin::summary())
	'[[/_admin/sign/label/open]]'				=> 'Wartet auf Unterschrift',

	// Was der Schirm über sich sagt
	'[[/_admin/sign/hint/intro]]'				=> 'Bitte ein Mitglied, ein Dokument des Features PDF zu unterschreiben. Das Mitglied bekommt einen Link per E-Mail, liest das Dokument und unterschreibt es auf einer Seite der Website. Beide PDFs bleiben hier gespeichert, zusammen mit einem Nachweis der Unterzeichnung.',
	'[[/_admin/sign/hint/none]]'				=> 'Noch keine Vorlage, für die sich eine Unterschrift anfragen lässt. Eine Vorlage braucht dafür ein Feld für ein Mitglied und einen der Tags aus der Einstellung „Tags der Vorlagen“. Leg sie im Panel „PDF“ an.',
	'[[/_admin/sign/hint/members]]'			=> 'Noch kein aktives Mitglied, das Du fragen kannst. Leg eines im Panel „Mitglieder“ an.',
	'[[/_admin/sign/hint/title]]'				=> 'Bleibt das Feld leer, wird der Name der Vorlage als Titel verwendet.',
	'[[/_admin/sign/hint/days]]'				=> 'Der Link ist %s Tage gültig.',

	// Das Formular für eine neue Anfrage
	'[[/_admin/sign/label/new]]'				=> 'Unterschrift anfragen',
	'[[/_admin/sign/label/account]]'			=> 'Mitglied',
	'[[/_admin/sign/label/template]]'			=> 'Vorlage',
	'[[/_admin/sign/label/choose]]'				=> 'Auswählen',
	'[[/_admin/sign/label/title]]'				=> 'Titel',
	'[[/_admin/sign/label/ask]]'				=> 'Unterschrift anfragen',
	'[[/_admin/sign/msg/asked]]'				=> 'Die Anfrage wurde gestellt, die E-Mail ist unterwegs.',
	'[[/_admin/sign/error/account]]'			=> 'Wähl das Mitglied aus, das Du fragen willst.',
	'[[/_admin/sign/error/template]]'			=> 'Wähl eine Vorlage aus.',
	'[[/_admin/sign/error/input]]'				=> 'Füll %s aus.',
	'[[/_admin/sign/error/ask]]'				=> 'Die Anfrage konnte nicht gestellt werden.',

	// Die Liste
	'[[/_admin/sign/empty]]'					=> 'Noch keine Anfragen. Mit „Unterschrift anfragen“ stellst Du die erste.',
	'[[/_admin/sign/state/requested]]'			=> 'Wartet',
	'[[/_admin/sign/state/viewed]]'				=> 'Geöffnet',
	'[[/_admin/sign/state/signed]]'				=> 'Unterschrieben',
	'[[/_admin/sign/state/declined]]'			=> 'Abgelehnt',
	'[[/_admin/sign/state/cancelled]]'			=> 'Zurückgezogen',
	'[[/_admin/sign/state/expired]]'			=> 'Abgelaufen',
	'[[/_admin/sign/state/changed]]'			=> 'Geändert',
	'[[/_admin/sign/label/created]]'			=> 'Angefragt',
	'[[/_admin/sign/label/viewed]]'				=> 'Geöffnet',
	'[[/_admin/sign/label/signed]]'				=> 'Unterschrieben',
	'[[/_admin/sign/label/declined]]'			=> 'Abgelehnt',
	'[[/_admin/sign/label/changed]]'			=> 'Geändert',
	'[[/_admin/sign/label/again]]'			=> 'Erneut anfragen',
	'[[/_admin/sign/label/expires]]'			=> 'Link gültig bis',
	'[[/_admin/sign/label/member-gone]]'		=> 'Gelöschtes Mitglied',

	// Was eine Zeile tut
	'[[/_admin/sign/label/shown]]'				=> 'Dokument öffnen',
	'[[/_admin/sign/label/signed-document]]'	=> 'Unterschriebenes Dokument öffnen',
	'[[/_admin/sign/label/remind]]'				=> 'Erinnern',
	'[[/_admin/sign/label/cancel]]'				=> 'Zurückziehen',
	'[[/_admin/sign/label/delete]]'				=> 'Löschen',
	'[[/_admin/sign/label/details]]'			=> 'Nachweis',
	'[[/_admin/sign/label/hide]]'				=> 'Nachweis ausblenden',
	'[[/_admin/sign/msg/reminded]]'				=> 'Der Link wurde noch einmal gesendet, mit neuer Frist.',
	'[[/_admin/sign/msg/again]]'				=> 'Eine neue Anfrage wurde gestellt, die E-Mail ist unterwegs.',
	'[[/_admin/sign/label/notify]]'				=> 'Link per E-Mail an das Mitglied senden',
	'[[/_admin/sign/hint/notify]]'				=> 'Gilt für Anfragen, Erinnern und erneutes Anfragen. Ohne Häkchen wird nichts gesendet, und der Link wird Dir einmal angezeigt.',
	'[[/_admin/sign/label/link]]'				=> 'Link zum Unterschreiben',
	'[[/_admin/sign/hint/link-once]]'				=> 'Dieser Link wird nur jetzt angezeigt und nirgends gespeichert. Wer ihn hat, kann als dieses Mitglied unterschreiben – gib ihn also selbst weiter. Er gilt so lange wie ein gesendeter Link. Nach einer Erinnerung funktioniert der alte Link nicht mehr.',
	'[[/_admin/sign/label/copy]]'				=> 'Kopieren',
	'[[/_admin/sign/label/close-link]]'				=> 'Schließen',
	'[[/_admin/sign/msg/copied]]'				=> 'Kopiert.',
	'[[/_admin/sign/msg/selected]]'				=> 'Markiert. Kopier ihn mit Strg+C.',
	'[[/_admin/sign/msg/asked-quiet]]'	=> 'Die Anfrage wurde ohne E-Mail gestellt. Der Link wird angezeigt.',
	'[[/_admin/sign/msg/reminded-quiet]]'				=> 'Der Link wurde ohne E-Mail erneuert, mit neuer Frist. Der alte Link funktioniert nicht mehr, der neue steht unten.',
	'[[/_admin/sign/msg/again-quiet]]'	=> 'Eine neue Anfrage wurde ohne E-Mail gestellt. Der Link wird angezeigt.',
	'[[/_admin/sign/confirm/cancel]]'			=> 'Anfrage an %s zurückziehen? Der Link funktioniert danach nicht mehr.',
	'[[/_admin/sign/confirm/delete]]'			=> 'Anfrage an %s mit ihren Dateien löschen? Das lässt sich nicht rückgängig machen.',
	'[[/_admin/sign/error/remind]]'				=> 'Die Erinnerung konnte nicht gesendet werden.',
	'[[/_admin/sign/error/cancel]]'				=> 'Die Anfrage konnte nicht zurückgezogen werden.',
	'[[/_admin/sign/error/delete]]'				=> 'Die Anfrage konnte nicht gelöscht werden.',
	'[[/_admin/sign/error/again]]'			=> 'Die Anfrage konnte nicht noch einmal gestellt werden.',

	// Der Beleg einer Unterzeichnung, in einer Zeile
	'[[/_admin/sign/label/address]]'			=> 'Adresse',
	'[[/_admin/sign/label/agent]]'				=> 'Browser',
	'[[/_admin/sign/label/method]]'				=> 'Unterschrift',
	'[[/_admin/sign/method/drawn]]'				=> 'Auf der Seite gezeichnet',
	'[[/_admin/sign/method/typed]]'				=> 'Getippter Name',
	'[[/_admin/sign/label/hash-shown]]'			=> 'SHA-256 des angezeigten Dokuments',
	'[[/_admin/sign/label/hash-signed]]'		=> 'SHA-256 des unterschriebenen Dokuments',
	'[[/_admin/sign/label/consent]]'			=> 'Zustimmung',

	// Was das Panel zu einer Liste sagt, die nicht geladen werden konnte: der Schlüssel, den Nino.adminUi.panel() für ein misslungenes Laden nimmt
	'[[/_admin/sign/error/load]]'				=> 'Die Anfragen konnten nicht geladen werden.',

	// Was das Verzeichnis, sein Eintrag und die Ansicht zum Anfragen sagen
	'[[/_admin/sign/bulk/remind]]'	=> 'Erinnern',
	'[[/_admin/sign/bulk/cancel]]'	=> 'Anfragen zurückziehen',
	'[[/_admin/sign/bulk/delete]]'	=> 'Anfragen löschen',
	'[[/_admin/sign/confirm/remind-many]]'	=> 'Den Link der ausgewählten Anfragen (%s) mit neuer Frist noch einmal senden?',
	'[[/_admin/sign/confirm/cancel-many]]'	=> 'Ausgewählte Anfragen zurückziehen (%s)? Ihre Links funktionieren danach nicht mehr.',
	'[[/_admin/sign/confirm/delete-many]]'	=> 'Ausgewählte Anfragen mit ihren Dateien löschen (%s)? Das lässt sich nicht rückgängig machen.',
	'[[/_admin/sign/confirm/delete-title]]'	=> 'Anfrage löschen',
	'[[/_admin/sign/dialog/cancel]]'	=> 'Anfrage zurückziehen',
	'[[/_admin/sign/dialog/remind]]'	=> 'Erinnern',
	'[[/_admin/sign/dialog/again]]'	=> 'Erneut anfragen',
	'[[/_admin/sign/dialog/link]]'	=> 'Link zum Unterschreiben',
	'[[/_admin/sign/empty/filter]]'	=> 'Keine Anfragen gefunden.',
	'[[/_admin/sign/error/fields]]'	=> 'Einige Felder brauchen Deine Aufmerksamkeit.',
	'[[/_admin/sign/label/document-shown]]'	=> 'Dokument, wie angezeigt',
	'[[/_admin/sign/label/document-signed]]'	=> 'Unterschriebenes Dokument',
	'[[/_admin/sign/label/link-only]]'	=> 'Nur den Link zeigen',
	'[[/_admin/sign/label/send-mail]]'	=> 'Per E-Mail senden',
	'[[/_admin/sign/label/search]]'	=> 'Anfragen suchen',
	'[[/_admin/sign/label/state]]'	=> 'Status',
	'[[/_admin/sign/loading]]'	=> 'Anfragen werden geladen ...',
	'[[/_admin/sign/missing]]'	=> 'Diese Anfrage gibt es nicht mehr.',
	'[[/_admin/sign/msg/remind]]'	=> 'Der Link wurde noch einmal gesendet, mit neuer Frist.',
	'[[/_admin/sign/msg/remind-quiet]]'	=> 'Der Link wurde ohne E-Mail erneuert, mit neuer Frist. Der alte Link funktioniert nicht mehr, der neue wird angezeigt.',
	'[[/_admin/sign/msg/remind-many]]'	=> 'Erinnerungen gesendet: %s.',
	'[[/_admin/sign/msg/cancel-many]]'	=> 'Anfragen zurückgezogen: %s.',
	'[[/_admin/sign/msg/delete-many]]'	=> 'Anfragen gelöscht: %s.',
	'[[/_admin/sign/row/delete]]'	=> 'Anfrage %s löschen',
	'[[/_admin/sign/row/open]]'	=> 'Anfrage %s öffnen',
	'[[/_admin/sign/row/remind]]'	=> 'An Anfrage %s erinnern',
	'[[/_admin/sign/select/page]]'	=> 'Alle Anfragen dieser Seite auswählen',
	'[[/_admin/sign/select/row]]'	=> 'Anfrage %s auswählen',
	'[[/_admin/sign/sort/by]]'	=> 'Sortieren nach',
	'[[/_admin/sign/sort/none]]'	=> 'Reihenfolge der Liste',
	'[[/_admin/sign/sort/up]]'	=> '%s, aufsteigend',
	'[[/_admin/sign/sort/down]]'	=> '%s, absteigend',
	'[[/_admin/sign/state/all]]'	=> 'Alle Status',
	'[[/_admin/sign/state/waiting]]'	=> 'Wartend oder abgelaufen',

	// Die Sätze der Codes, mit denen das Panel antwortet
	'[[/_admin/error/sign_template]]'			=> 'Diese Vorlage gibt es nicht mehr.',
	'[[/_admin/error/sign_member]]'				=> 'Diese Vorlage hat kein Feld, auf dem ein Mitglied unterschreiben könnte.',
	'[[/_admin/error/sign_account]]'			=> 'Dieses Mitglied gibt es nicht, oder sein Konto ist deaktiviert.',
	'[[/_admin/error/sign_input]]'				=> '%s ist leer oder länger als %s Zeichen.',
	'[[/_admin/error/sign_long]]'				=> 'Der Titel darf höchstens %s Zeichen haben.',
	'[[/_admin/error/sign_unknown]]'			=> 'Diese Anfrage gibt es nicht mehr.',
	'[[/_admin/error/sign_state]]'				=> 'Die Anfrage ist abgeschlossen: Sie wurde unterschrieben, abgelehnt, zurückgezogen oder geändert.',
	'[[/_admin/error/sign_mail]]'				=> 'Die E-Mail konnte nicht gesendet werden. Die Anfrage ist gespeichert; mit „Erinnern“ sendest Du sie noch einmal.',
	'[[/_admin/error/sign_ratelimit]]'			=> 'Das Mail-Limit pro Stunde ist erreicht. Die Anfrage ist gespeichert; versuch es später mit „Erinnern“.',
];
