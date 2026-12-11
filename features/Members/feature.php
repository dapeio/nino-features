<?php
// The class is not declared here: features/Members/ can only serve \Nino\Modules\Members
return [
	'key'					=> 'members',
	'name'				=> [ 'en_US' => 'Members', 'de_DE' => 'Mitglieder' ],
	'description'	=> [
		'en_US' => 'Members gives visitors of the website accounts without passwords: a member signs in with a code or a link sent by email. Pages can be put behind the sign-in, and a panel manages the accounts. The sign-in form, the sign-out button and the member\'s name are components, and the sign-in pages are built from components.',
		'de_DE' => 'Mitglieder gibt Besuchern der Website Konten ohne Passwort: Ein Mitglied meldet sich mit einem Code oder einem Link an, der per E-Mail kommt. Seiten lassen sich hinter die Anmeldung legen, und ein Panel verwaltet die Konten. Anmeldeformular, Abmelde-Button und Name des Mitglieds sind Komponenten, und auch die Anmeldeseiten bestehen aus Komponenten.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [
			'[members-login]' => [
				'en_US' => 'The sign-in form in two steps, first the address, then the six digits of the code; for a signed-in member it shows the name and a button to sign out.',
				'de_DE' => 'Das Anmeldeformular in zwei Schritten, erst die Adresse, dann die sechs Ziffern des Codes; für ein angemeldetes Mitglied zeigt es den Namen und einen Button zum Abmelden.',
			],
			'[members-login inline]' => [
				'en_US' => 'Field and button of the first step on one line, with the label for screen readers only; the second step is never shown on one line.',
				'de_DE' => 'Feld und Button des ersten Schritts in einer Zeile, die Beschriftung nur für Screenreader; der zweite Schritt wird nie in einer Zeile angezeigt.',
			],
			'[members-logout]' => [
				'en_US' => 'A button in a form with the session token that signs the member out; it shows nothing for visitors, so a header can include it for everyone.',
				'de_DE' => 'Ein Button in einem Formular mit dem Token der Sitzung, der das Mitglied abmeldet; für Besucher zeigt er nichts an, ein Kopfbereich kann ihn also für alle enthalten.',
			],
			'[members-name]' => [
				'en_US' => 'The name of the signed-in member, or the address if the account has no name; it shows nothing for visitors.',
				'de_DE' => 'Der Name des angemeldeten Mitglieds oder, wenn das Konto keinen Namen hat, die Adresse; für Besucher wird nichts angezeigt.',
			],
			'[members-confirm]' => [
				'en_US' => 'The button on the page a link in the email opens: the name of the account the link signs in, and one button that does it; on any other page it shows nothing.',
				'de_DE' => 'Der Button der Seite, die ein Link aus der E-Mail öffnet: der Name des Kontos, das der Link anmeldet, und ein Button, der die Anmeldung ausführt; auf jeder anderen Seite wird nichts angezeigt.',
			],
		],
		'markup' => [
			'.members-login, .members-confirm' => [
				'en_US' => 'The classes of the forms, with -label, -input, -button, -state, -intro, -email and -again for their parts and --code, --signed and --inline for their shapes.',
				'de_DE' => 'Die Klassen der Formulare, mit -label, -input, -button, -state, -intro, -email und -again für ihre Teile und --code, --signed und --inline für ihre Formen.',
			],
			'Tokens: members-login' => [
				'en_US' => 'The tokens of members-login: space, radius.',
				'de_DE' => 'Die Tokens von members-login: space, radius.',
			],
			'[[message]] (mail-invite.tpl, mail-send.tpl)' => [
				'en_US' => 'Where the owner\'s message goes in the email of an invitation or of a link the owner sends; without a message it stays empty, and the message is inserted as plain text.',
				'de_DE' => 'Die Stelle für die Nachricht des Inhabers in der E-Mail einer Einladung oder eines Links, den der Inhaber schickt; ohne Nachricht bleibt sie leer; die Nachricht wird als reiner Text eingesetzt.',
			],
			'[mail-head]' => [
				'en_US' => 'The first line of every email, a band that a module of the project may fill; if none does, it stays empty.',
				'de_DE' => 'Die erste Zeile jeder E-Mail, ein Band, das ein Modul des Projekts füllen darf; füllt keines es, bleibt sie leer.',
			],
		],
		'routes' => [
			'POST /.members/login' => [
				'en_US' => 'Requests a code: counts the sender and the address, checks the outbox, queues the email the same way for every address (to nobody without an account) and answers all of them with the same redirect.',
				'de_DE' => 'Fordert einen Code an: Zählt Absender und Adresse, prüft den Postausgang, reiht die E-Mail für jede Adresse gleich ein (ohne Konto an niemanden) und antwortet allen mit derselben Weiterleitung.',
			],
			'POST /.members/login, the server' => [
				'en_US' => 'The form hides which addresses have an account only if the server responds before finishing the remaining work (php-fpm, LiteSpeed) and has a free worker; the panel shows whether it does.',
				'de_DE' => 'Das Formular verbirgt, welche Adressen ein Konto haben, nur, wenn der Server vor der restlichen Arbeit antwortet (php-fpm, LiteSpeed) und einen freien Worker hat; ob das so ist, zeigt das Panel.',
			],
			'POST /.members/login, the outbox' => [
				'en_US' => 'The email with a code waits readable in the outbox and expires with the code: after that it is not delivered, and its text is gone once an outbox run clears it; without a run, it stays there.',
				'de_DE' => 'Die E-Mail mit einem Code liegt lesbar im Postausgang und verfällt mit dem Code: Danach wird sie nicht mehr zugestellt, und ein Lauf des Postausgangs löscht ihren Text; ohne Lauf bleibt sie liegen.',
			],
			'POST /.members/login, what stays open' => [
				'en_US' => 'A failing mail transport shows in the response time even if the server responds first; if it doesn\'t, the response time and the next request reveal an address with an account.',
				'de_DE' => 'Ein ausfallender Mailversand zeigt sich an der Antwortzeit, auch wenn der Server zuerst antwortet; sonst verraten Antwortzeit und nächste Anfrage eine Adresse mit Konto.',
			],
			'POST /.members/login, after a refusal' => [
				'en_US' => 'If a transport refused an email that then expired, the run that clears it differs for an address with an account: file operations, a log line, a failure count; this is up to the kernel.',
				'de_DE' => 'Lehnt der Mailversand eine E-Mail ab und verfällt sie danach, unterscheidet sich der Lauf, der sie löscht, bei einer Adresse mit Konto: Dateioperationen, Logzeile, Fehlerzähler; das liegt beim Kernel.',
			],
			'POST /.members/code' => [
				'en_US' => 'Checks the code: a correct one signs the member in and redirects, a wrong one counts as an attempt, and the fifth wrong one ends the request.',
				'de_DE' => 'Prüft den Code: Ein richtiger meldet das Mitglied an und leitet weiter, ein falscher zählt als Versuch, und der fünfte falsche beendet die Anforderung.',
			],
			'/.members/login?t=<token>' => [
				'en_US' => 'The link of an invitation or of a link the owner sends; it changes nothing and opens a page with one button, or the sign-in page if the link isn\'t valid.',
				'de_DE' => 'Der Link einer Einladung oder eines Links, den der Inhaber schickt; er ändert nichts und öffnet eine Seite mit einem Button, bei einem ungültigen Link die Anmeldeseite.',
			],
			'POST /.members/confirm' => [
				'en_US' => 'The button on that page: the token is used up right away, and the member is signed in and sent to the page that required the sign-in, or to the start page.',
				'de_DE' => 'Der Button dieser Seite: Der Token wird sofort verbraucht, das Mitglied angemeldet und auf die Seite weitergeleitet, die die Anmeldung verlangt hat, sonst auf die Startseite.',
			],
			'POST /.members/logout' => [
				'en_US' => 'Signs the member and the device out and goes to the start page; a GET is answered with 405 and signs nobody out.',
				'de_DE' => 'Meldet das Mitglied und sein Gerät ab und leitet zur Startseite weiter; ein GET wird mit 405 beantwortet und meldet niemanden ab.',
			],
		],
		'panel' => [
			'Members' => [
				'en_US' => 'The accounts as a table with search, group and status; each opens in a record with name, group, status, sign-in link, sign out everywhere and delete; selected rows can be deleted together.',
				'de_DE' => 'Die Konten als Tabelle mit Suche, Gruppe und Status; jedes öffnet sich mit Name, Gruppe, Status, Anmelde-Link, „Überall abmelden“ und Löschen; ausgewählte Zeilen lassen sich gemeinsam löschen.',
			],
			'Notice about the server' => [
				'en_US' => 'A notice above the table if the server doesn\'t respond before finishing the remaining work; then the sign-in form can\'t hide which addresses have an account.',
				'de_DE' => 'Ein Hinweis über der Tabelle, wenn der Server nicht vor der restlichen Arbeit antwortet; dann kann das Anmeldeformular nicht verbergen, welche Adressen ein Konto haben.',
			],
			'Notice about the brakes' => [
				'en_US' => 'Above the table: how far the sign-in form\'s promise holds, that no sign-in email is queued while emails are waiting, and a setting above the mail limit.',
				'de_DE' => 'Über der Tabelle: wie weit das Versprechen des Anmeldeformulars reicht, dass keine Anmelde-Mail eingereiht wird, solange Mails warten, und eine Einstellung über dem Mail-Limit.',
			],
			'Sign everybody out' => [
				'en_US' => 'A button below the table signs out all members at once, including remembered devices.',
				'de_DE' => 'Ein Button unter der Tabelle meldet alle Mitglieder auf einmal ab, auch auf gemerkten Geräten.',
			],
		],
		'callbacks' => [
			'/nino/http/response' => [
				'en_US' => 'The gate: for a visitor who isn\'t signed in, a protected path is answered with the sign-in page and status 401, at every address and in every spelling.',
				'de_DE' => 'Der Zugangsschutz: Ist der Besucher nicht angemeldet, wird ein geschützter Pfad an jeder Adresse und in jeder Schreibweise mit der Anmeldeseite und Status 401 beantwortet.',
			],
			'/nino/http/response + Protected area' => [
				'en_US' => 'If Protected area also locks the same path, both gates must be passed; a visitor who has passed neither sees the form of the module listed last in /nino/modules.',
				'de_DE' => 'Schützt auch „Geschützter Bereich“ denselben Pfad, muss der Besucher bei beiden angemeldet sein; wer bei keinem angemeldet ist, sieht das Formular des Moduls, das in /nino/modules zuletzt steht.',
			],
			'/seo/exclude' => [
				'en_US' => 'Tells the SEO feature, if installed, to keep the protected paths out of the sitemap and llms.txt.',
				'de_DE' => 'Sorgt dafür, dass das Feature SEO, wenn es installiert ist, die geschützten Pfade nicht in die Sitemap und in llms.txt aufnimmt.',
			],
			'/members/login' => [
				'en_US' => 'Fired when a member has signed in, with a code, a link or the cookie of a remembered device, with the account as the argument.',
				'de_DE' => 'Wird ausgelöst, wenn sich ein Mitglied angemeldet hat, per Code, Link oder Cookie eines gemerkten Geräts, mit dem Konto als Argument.',
			],
			'/members/logout' => [
				'en_US' => 'Fired when a signed-in member signs out, with the same account as the argument.',
				'de_DE' => 'Wird ausgelöst, wenn sich ein angemeldetes Mitglied abmeldet, mit demselben Konto als Argument.',
			],
			'/members/start' => [
				'en_US' => 'Fired before a sign-in redirects, with the account, the target and to, which a callback may set to a path of this site.',
				'de_DE' => 'Wird ausgelöst, bevor eine Anmeldung weiterleitet, mit dem Konto, dem Ziel und to, das ein Callback auf einen Pfad dieser Website setzen darf.',
			],
			'/members/farewell' => [
				'en_US' => 'Fired when a member signs out, before the account is signed out, with the account and to, which a callback may set to a path of this site.',
				'de_DE' => 'Wird ausgelöst, wenn sich ein Mitglied abmeldet, bevor das Konto abgemeldet ist, mit dem Konto und to, das ein Callback auf einen Pfad dieser Website setzen darf.',
			],
			'/members/login-form' => [
				'en_US' => 'Fired when the form that requests a code is rendered, with return and note, which a callback sets to finished markup; it is output as is and never parsed, so a fill or call in it stays text.',
				'de_DE' => 'Wird beim Anzeigen des Code-Formulars ausgelöst, mit return und note, die ein Callback auf fertiges Markup setzt; es wird unverändert ausgegeben und nicht weiter ausgewertet.',
			],
			'/members/open' => [
				'en_US' => 'Asks for the paths a feature opens under a protected prefix, such as the manifest of a web app; a callback adds the URIs of its routes to the list.',
				'de_DE' => 'Fragt nach den Pfaden, die ein Feature unter einem geschützten Präfix freigibt, etwa das Manifest einer Web-App; ein Callback fügt der Liste die URIs seiner Routen hinzu.',
			],
			'/members/changed' => [
				'en_US' => 'Fired after the address of an account has changed, with the account, the old address and who changed it, once every link, code and device of the account has been dropped.',
				'de_DE' => 'Wird ausgelöst, nachdem die Adresse eines Kontos geändert wurde, mit dem Konto, der alten Adresse und wer sie geändert hat; alle Links, Codes und Geräte des Kontos sind dann schon verworfen.',
			],
			'/members/removed' => [
				'en_US' => 'Fired for every deleted account after it is written, with its ID, address and group, so that others can delete what they store about it.',
				'de_DE' => 'Wird für jedes gelöschte Konto nach dem Schreiben ausgelöst, mit ID, Adresse und Gruppe, damit andere löschen können, was sie dazu speichern.',
			],
			'/members/language' => [
				'en_US' => 'Asks for the language of an email to an account; a callback may return a locale of the site.',
				'de_DE' => 'Fragt nach der Sprache einer E-Mail an ein Konto; ein Callback darf eine Sprache der Website zurückgeben.',
			],
		],
		'install' => [
			'templates/page-members-login.tpl' => [
				'en_US' => 'The sign-in page the gate answers with, built from components and the site\'s header and footer.',
				'de_DE' => 'Die Anmeldeseite, mit der der Zugangsschutz antwortet, aus Komponenten und dem Kopf- und Fußbereich der Website.',
			],
			'templates/page-members-confirm.tpl' => [
				'en_US' => 'The page a link in the email opens, with the one button that signs the member in; nothing is used up before it is clicked.',
				'de_DE' => 'Die Seite, die ein Link aus der E-Mail öffnet, mit dem einen Button, der das Mitglied anmeldet; vor dem Klick wird nichts verbraucht.',
			],
			'text/<locale>.php' => [
				'en_US' => 'Adds the texts of the pages, the forms and the six emails to the Texts panel, where the project maintains them.',
				'de_DE' => 'Legt die Texte der Seiten, der Formulare und der sechs E-Mails im Panel „Texte“ an, wo das Projekt sie pflegt.',
			],
			'blocks/members-login/' => [
				'en_US' => 'A block: a headline, a line of text and the sign-in form.',
				'de_DE' => 'Ein Block: eine Überschrift, eine Zeile Text und das Anmeldeformular.',
			],
			'/data/members.php' => [
				'en_US' => 'The accounts with their groups and the tokens of remembered devices, included in backups.',
				'de_DE' => 'Die Konten mit ihren Gruppen und den Tokens der gemerkten Geräte; ein Backup enthält sie.',
			],
			'/data/members-tokens.php' => [
				'en_US' => 'The open links and codes, stored as hashes, included in backups.',
				'de_DE' => 'Die offenen Links und Codes, als Hashwerte gespeichert; ein Backup enthält sie.',
			],
			'/data/members-mails.php' => [
				'en_US' => 'The keys of the mails of codes that wait in the outbox, which hold the sign-in back; like the outbox, not in backups.',
				'de_DE' => 'Die Schlüssel der Code-Mails im Postausgang, die die Anmeldung bremsen; wie der Postausgang nicht in einem Backup.',
			],
			'/data/members-session.php' => [
				'en_US' => 'The session epoch that "Sign out all" replaces, included in backups.',
				'de_DE' => 'Die Sitzungsepoche, die „Alle abmelden“ ersetzt; ein Backup enthält sie.',
			],
			'elements/privacy.php' => [
				'en_US' => 'Includes its section of the privacy policy for the Legal module, as a starting point, not legal advice; a project that already has the section copies changed wording by hand.',
				'de_DE' => 'Bringt seinen Abschnitt der Datenschutzerklärung für das Modul Legal mit, als Ausgangspunkt, nicht als Rechtsberatung; hat ein Projekt den Abschnitt schon, übernimmt es Änderungen von Hand.',
			],
		],
	],
	'category'		=> 'security',
	// The kernel whose outbox takes the field 'expires' of a mail (\Nino\Mail::queue()): the mail of a code lapses with the code only there. A kernel without the field - the constraint cannot tell the two
	// apart - ignores it, and the mail then waits in the outbox as any mail does, up to two days; sign-in works the same and nothing tells a member from a stranger, but the section of the privacy policy is untrue for it
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'basis' ],
	// The accounts, the links that are out and the session epoch - what a backup carries. A restore replaces the three whole, and an epoch
	// from the backup ends every session of the day, which is right. The counter of the requests for a code is the kernel's (the folder .counters/members-tries) and stays
	// out of a backup: it is an hour long
	'data'				=> [ '/data/members.php', '/data/members-tokens.php', '/data/members-session.php' ],
	'settings'		=> [
		'paths' => [
			'type'	=> 'lines',
			'label'	=> [ 'en_US' => 'Protected paths', 'de_DE' => 'Geschützte Pfade' ],
			'hint'	=> [
				'en_US' => 'One URI prefix per line, e.g. /club. Protects that page and everything below it, in every spelling of the address: only signed-in members see it, everyone else gets the sign-in page. A page with a route for each language is locked in all of them if its URI is listed here. Leave empty to protect nothing.',
				'de_DE' => 'Ein URI-Präfix pro Zeile, z. B. /club. Schützt diese Seite und alles darunter, in jeder Schreibweise der Adresse: Nur angemeldete Mitglieder sehen sie, alle anderen bekommen die Anmeldeseite. Eine Seite mit einer Route je Sprache ist in allen Sprachen gesperrt, wenn hier ihre URI steht. Leer lassen, um nichts zu schützen.',
			],
		],
		'start' => [
			'type'			=> 'string',
			'label'			=> [ 'en_US' => 'Start page', 'de_DE' => 'Startseite' ],
			'hint'			=> [
				'en_US' => 'The page a member is sent to after signing out, and after signing in if no page required the sign-in (a link requested from a public page). A path of this site, e.g. /club.',
				'de_DE' => 'Die Seite, auf die ein Mitglied nach dem Abmelden weitergeleitet wird, und nach der Anmeldung, wenn keine Seite die Anmeldung verlangt hat (ein Link, der von einer öffentlichen Seite angefordert wurde). Ein Pfad dieser Website, z. B. /club.',
			],
			'default'		=> '/',
			'maxlength'	=> 200,
			'pattern'		=> '~^/(?![/\\\\])(?![^/]*:)[^\s\x00-\x1f\x7f?#]*$~D',
		],
		'linkMinutes' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Code valid for', 'de_DE' => 'Code gültig für' ],
			'hint'		=> [
				'en_US' => 'How long a requested code can be used, once: the sign-in code and the code for a new sign-in address alike. A link the owner sends from the panel is valid just as long, and an email with a code expires after the same time. The privacy policy section says fifteen minutes, so update it when you change this.',
				'de_DE' => 'Wie lange ein angeforderter Code einmal verwendet werden kann, zum Anmelden ebenso wie für eine neue Anmeldeadresse. Ein Link, den der Inhaber im Panel schickt, gilt ebenso lange, und eine E-Mail mit Code verfällt nach derselben Zeit. Im Abschnitt der Datenschutzerklärung stehen fünfzehn Minuten – pass ihn an, wenn Du das änderst.',
			],
			'min'			=> 5,
			'max'			=> 1440,
			'unit'		=> 'minutes',
			'default'	=> 15,
		],
		'inviteDays' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Invitation valid for', 'de_DE' => 'Einladung gültig für' ],
			'hint'		=> [
				'en_US' => 'How long the link of an invitation can be used, once. The privacy policy section says seven days, so update it when you change this.',
				'de_DE' => 'Wie lange der Link einer Einladung einmal verwendet werden kann. Im Abschnitt der Datenschutzerklärung stehen sieben Tage – pass ihn an, wenn Du das änderst.',
			],
			'min'			=> 1,
			'max'			=> 30,
			'unit'		=> 'days',
			'default'	=> 7,
		],
		'attempts' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Requests', 'de_DE' => 'Anforderungen' ],
			'hint'		=> [
				'en_US' => 'How many codes one visitor may request per hour before the form refuses for the rest of the hour, for signing in and for a new sign-in address alike; at most 10. If the kernel\'s mail limit per visitor (/nino/mail/cap, 5 by default) is lower, it applies first and is shared with other features\' emails. Also, one address gets at most 3 codes per hour, whoever asks, and no sign-in email is queued while 30 emails wait in the outbox.',
				'de_DE' => 'Wie viele Codes ein Besucher pro Stunde anfordern darf, bevor das Formular für den Rest der Stunde ablehnt, zum Anmelden ebenso wie für eine neue Anmeldeadresse; höchstens 10. Ist das Mail-Limit des Kernels je Besucher (/nino/mail/cap, standardmäßig 5) niedriger, greift es zuerst und gilt auch für die E-Mails anderer Features. Außerdem bekommt eine Adresse höchstens 3 Codes pro Stunde, egal wer anfragt, und solange 30 Mails im Postausgang warten, wird keine Anmelde-Mail eingereiht.',
			],
			'min'			=> 1,
			'max'			=> 10,
			'unit'		=> 'per-hour',
			'default'	=> 5,
		],
		'rememberDays' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Stay signed in for', 'de_DE' => 'Angemeldet bleiben für' ],
			'hint'		=> [
				'en_US' => 'How long a device stays signed in after a member ticked the box in the code form, counted from the last visit; the cookie nino_remember is renewed on each one. Changing an account\'s email address, deactivating it or signing it out everywhere ends all its devices at once.',
				'de_DE' => 'Wie lange ein Gerät angemeldet bleibt, nachdem ein Mitglied im Code-Formular das Kästchen angehakt hat, gezählt ab dem letzten Besuch; das Cookie nino_remember wird bei jedem Besuch erneuert. Wird die E-Mail-Adresse eines Kontos geändert, das Konto deaktiviert oder überall abgemeldet, endet die Anmeldung auf allen seinen Geräten sofort.',
			],
			'min'			=> 1,
			'max'			=> 365,
			'unit'		=> 'days',
			'default'	=> 90,
		],
	],
];
