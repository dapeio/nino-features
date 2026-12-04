<?php
declare(strict_types=1);

// This feature's section of the privacy policy, in German and English, added to the type 'privacy' of Nino's Legal module by \Nino\Features::activate() through the unit's 'elements' key, which only ever adds (see \Nino\Elements::seed()).
// 'order' is a position among the module's sections, further features stand in 800-899. The text carries no '&', no entity and no '['. It names what the code does: which comments and approvals are stored with which data, what a task and a mail carry,
// and when they are deleted.
return [
	'*' => [
		'crm-mediareview' => [
			'order' => 894,
		],
	],
	'de_DE' => [
		'crm-mediareview' => [
			'title' => 'Kommentare und Abnahmen zu Audio- und Videodateien',
			'text' 	=> '<p>Als Kunde kannst Du zu Audio- und Videodateien Deines Projekts Kommentare schreiben, auf Wunsch zu einer Stelle der Datei. Wir speichern den Text, die Stelle, den Zeitpunkt, die Datei, die Seite, von der aus Du geschrieben hast, und Dein Konto; unsere Antworten speichern wir ohne Konto. Zu Deinem Kommentar legen wir eine Aufgabe in unserem Projekt an, die Deinen Namen und den Text enthält, und wir können uns darüber per Mail benachrichtigen lassen; die Mail enthält den Text, den Namen der Datei und Deinen Namen. Antworten wir, können wir Dir den Text der Antwort per Mail schicken. Eine Mail, die noch im Postausgang wartet, wenn Dein Kundenkonto gelöscht wird, wird danach noch zugestellt. Zum Schutz vor Missbrauch zählen wir, wie oft eine Internetadresse in der Stunde einen Kommentar sendet; die Zählung enthält nur einen Hashwert der Adresse und läuft nach der Stunde ab.</p><p>Löschen wir eine Datei, löschen wir ihre Kommentare mit; entfernen wir Dein Konto, bleiben Deine Kommentare als Gespräch des Projekts stehen, ohne dass sie auf ein Konto verweisen; löschen wir Deinen Kunden, löschen wir Deine Kommentare und unsere Antworten darauf. Die Aufgabe bleibt, bis wir sie selbst löschen. Rechtsgrundlage ist unser Vertrag mit Dir (Art. 6 Abs. 1 lit. b DSGVO). Möchtest Du einen Kommentar löschen lassen, schreib uns: #/project/company/contact/email#</p><p>Nimmst Du eine Version einer Audio- oder Videodatei ab, halten wir als Nachweis fest, was Dir gezeigt wurde (Projekt, Titel, Version, Name und Prüfsumme der Datei), Deine Bemerkung, Dein Konto mit Namen und Mailadresse, den Zeitpunkt, Deine Internetadresse und den Namen Deines Browsers. Wir lassen uns die Abnahme per Mail melden; die Mail enthält Deinen Namen, Deine Mailadresse, die Version und Deine Bemerkung. Eine abgenommene Version löschen, verschieben und benennen wir nicht um, und Kommentare nehmen wir zu ihr nicht mehr an. Der Nachweis bleibt, bis wir Deinen Kunden löschen; mit ihm löschen wir den Nachweis. Rechtsgrundlage ist unser Vertrag mit Dir (Art. 6 Abs. 1 lit. b DSGVO) und unser berechtigtes Interesse, Abnahmen nachweisen zu können (Art. 6 Abs. 1 lit. f DSGVO).</p>',
		],
	],
	'en_US' => [
		'crm-mediareview' => [
			'title' => 'Comments and approvals on audio and video files',
			'text' 	=> '<p>As a client you can write comments on the audio and video files of your project, if you like on a point of the file. We store the text, the point, the time, the file, the page you wrote from and your account; our answers are stored without an account. For your comment we make a task in our project that holds your name and the text, and we can have ourselves notified by mail; the mail holds the text, the name of the file and your name. When we answer, we can send you the text of the answer by mail. A mail that is still waiting in the outbox when your client account is deleted is delivered after that. To guard against abuse we count how often an internet address sends a comment in an hour; the count holds only a hash of the address and expires after the hour.</p><p>If we delete a file, we delete its comments with it; if we remove your account, your comments stay as the conversation of the project, without a reference to an account; if we delete your client, we delete your comments and our answers to them. The task stays until we delete it ourselves. The legal basis is our contract with you (Art. 6(1)(b) GDPR). If you want a comment deleted, write to us: #/project/company/contact/email#</p><p>If you approve a version of an audio or video file, we keep as evidence what you were shown (project, title, version, name and checksum of the file), your note, your account with name and email address, the time, your internet address and the name of your browser. We have the approval reported to us by mail; the mail holds your name, your email address, the version and your note. We do not delete, move or rename an approved version, and we take no more comments on it. The evidence stays until we delete your client; we delete the evidence with it. The legal basis is our contract with you (Art. 6(1)(b) GDPR) and our legitimate interest in being able to prove approvals (Art. 6(1)(f) GDPR).</p>',
		],
	],
];
