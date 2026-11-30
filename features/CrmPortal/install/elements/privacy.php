<?php
declare(strict_types=1);

// This feature's section of the privacy policy, in German and English, written for it. Added to the type 'privacy' of Nino's Legal
// module by \Nino\Features::activate() through the unit's 'elements' key, which only ever adds (see \Nino\Elements::seed()): a section
// an editor changed or deleted is not touched again, and a Nino without the module ignores the key. There is no 'model' on purpose -
// the type is the module's and never created from here.
//
// 'order' is the position among the module's sections, further features stand in 800-899. The text is in the form the sanitizer
// gives a field with 'blocks' and carries no '&', no entity and no '['. It names what the code does: the account in Members and what
// the portal adds to it (the language, the time of the sign-ins, whether the welcome was closed), the proof that a client took note
// of the privacy text or gave and took back a consent (the text it was shown, its hash, the account, the time, the IP address and the
// name of the browser), the messages of the owner and the ones a member put away, the reports of a problem, the mails that tell the
// owner what a client did, and that nothing of it is passed on.
return [
	'*' => [
		'crm-portal' => [
			'order' => 890,
		],
	],
	'de_DE' => [
		'crm-portal' => [
			'title' => 'Kundenportal',
			'text' 	=> '<p>Unsere Kunden haben ein Portal, in dem sie ihre Projekte und Daten sehen. Wer dort ein Konto hat, meldet sich mit seiner E-Mail-Adresse an, ohne Passwort, mit einem Link oder einem Code, den wir an diese Adresse schicken; das Konto (Adresse, Name, die Gruppe des Kunden, wann es angelegt wurde und wann es sich zuletzt angemeldet hat) liegt bei der Mitgliederverwaltung der Website. Dazu merkt sich das Portal je Konto die Sprache, die Du gewählt hast, den Zeitpunkt der letzten beiden Anmeldungen, damit wir Dir sagen können, was seitdem neu ist, und ob Du das Willkommensfenster schon geschlossen hast.</p><p>Wenn Du einen Datenschutztext zur Kenntnis nimmst oder eine Einwilligung gibst, speichern wir das als Nachweis: den Text, den Du gesehen hast, seinen Hashwert (SHA-256), Dein Konto mit Namen und Adresse, den Zeitpunkt, Deine IP-Adresse und den Namen Deines Browsers. Widerrufst Du eine Einwilligung, speichern wir den Widerruf ebenso; er gilt für die Zukunft, und wir bekommen eine E-Mail darüber. Ändert ein Kunde seine Daten im Portal oder seine Anmeldeadresse, bekommen wir ebenfalls eine E-Mail, die nennt, was vorher und was nachher dort stand.</p><p>Nachrichten, die wir einem Kunden oder allen Kunden schreiben, zeigt das Portal über den Seiten an; legt ein Mitglied eine Nachricht weg, speichern wir nur einen Hashwert des Textes, die Kennung seines Kontos und die Zeit, und niemand sonst sieht das. Meldest Du ein Problem im Portal, speichern wir Deinen Text, die Seite, auf der Du warst, den Namen Deines Browsers, die Zeit und Dein Konto und schicken uns die Meldung per E-Mail, mit Deiner Adresse als Antwortadresse.</p><p>Im Logbuch des Kunden steht zu einer Zustimmung, einem Widerruf oder einer Problemmeldung eine Zeile mit der Zeit und, wer es getan hat, der E-Mail-Adresse des Kontos. Das Portal setzt kein Cookie, das nicht schon die Mitgliederverwaltung setzt, und gibt nichts an Dritte weiter. Alles bleibt, bis wir den Kunden mit seinen Daten löschen; der Nachweis einer Einwilligung wird mit dem Kunden gelöscht, nicht früher. Rechtsgrundlage ist der Vertrag mit Dir (Art. 6 Abs. 1 lit. b DSGVO), bei den Nachweisen unser berechtigtes Interesse, nachweisen zu können, wozu Du zugestimmt hast (Art. 6 Abs. 1 lit. f DSGVO), und bei einer Einwilligung diese selbst (Art. 6 Abs. 1 lit. a DSGVO). Fragen dazu: #/project/company/contact/email#</p>',
		],
	],
	'en_US' => [
		'crm-portal' => [
			'title' => 'Client portal',
			'text' 	=> '<p>Our clients have a portal in which they see their projects and data. Whoever has an account there signs in with an email address, without a password, with a link or a code that we send to that address; the account (address, name, the group of the client, when it was made and when it last signed in) is kept by the member management of the website. On top of that the portal remembers for each account the language you chose, the time of the last two sign-ins, so that we can tell you what is new since, and whether you have closed the welcome window.</p><p>When you take note of a privacy text or give a consent, we keep that as proof: the text you saw, its hash (SHA-256), your account with its name and address, the time, your IP address and the name of your browser. If you withdraw a consent, we keep the withdrawal in the same way; it applies to the future, and we receive an email about it. If a client changes their data in the portal or their sign-in address, we receive an email as well that says what stood there before and what stands there now.</p><p>Messages that we write to one client or to all clients are shown by the portal over the pages; if a member puts a message away, we keep only a hash of the text, the identifier of its account and the time, and nobody else sees it. If you report a problem in the portal, we keep your text, the page you were on, the name of your browser, the time and your account, and the report is sent to us by email, with your address as the reply address.</p><p>The logbook of the client holds a line with the time for a consent, a withdrawal or a report of a problem and, as the one who did it, the email address of the account. The portal sets no cookie that the member management does not set already, and passes nothing on to third parties. Everything stays until we delete the client with its data; the proof of a consent is deleted with the client, not earlier. The legal basis is the contract with you (Art. 6(1)(b) GDPR), for the proof our legitimate interest in being able to show what you agreed to (Art. 6(1)(f) GDPR), and for a consent the consent itself (Art. 6(1)(a) GDPR). Questions about this: #/project/company/contact/email#</p>',
		],
	],
];
