<?php
// The class is not declared here: features/Sign/ can only serve \Nino\Modules\Sign
return [
	'key'					=> 'sign',
	'name'				=> [ 'en_US' => 'Signature', 'de_DE' => 'Unterschrift' ],
	'description'	=> [
		'en_US' => 'A member signs a document from the PDF feature on a page of the website. The owner sends the request from the panel or from code; the member gets a link by email, reads the document, agrees and signs by drawing or typing their name. The document is generated again with the signature and a final page that records who signed it, when, from where, and which document by its hash; both PDFs are kept. A simple electronic signature, nothing more.',
		'de_DE' => 'Ein Mitglied unterschreibt ein Dokument des Features PDF auf einer Seite der Website. Der Inhaber fragt im Panel oder aus dem Code an; das Mitglied bekommt einen Link per E-Mail, liest das Dokument, stimmt zu und unterschreibt, indem es zeichnet oder seinen Namen tippt. Das Dokument wird mit der Unterschrift und einer letzten Seite neu erzeugt, die festhält, wer wann von wo unterschrieben hat und welches Dokument (anhand seines Hashs); beide PDFs werden aufbewahrt. Eine einfache elektronische Signatur, nicht mehr.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [
			'[sign-form]' => [
				'en_US' => 'The form of the signing page: the document to read, the statement to agree to, a pad to draw on, a field to type a name, and the Sign and Decline buttons.',
				'de_DE' => 'Das Formular der Unterschriftsseite: das Dokument zum Lesen, die Erklärung zum Zustimmen, ein Feld zum Zeichnen, eines zum Tippen des Namens und die Buttons „Unterschreiben“ und „Ablehnen“.',
			],
			'[sign-list]' => [
				'en_US' => 'The requests to the signed-in member, newest first, each with a link to its page and to the signed document; it shows nothing for visitors.',
				'de_DE' => 'Die Anfragen an das angemeldete Mitglied, die neueste zuerst, jeweils mit Link zur Seite und zum unterschriebenen Dokument; für Besucher wird nichts angezeigt.',
			],
			'[sign-list open="0"]' => [
				'en_US' => 'With open off, signed requests are listed too; with open on (the default), the list shows what is still waiting or was declined, cancelled or expired.',
				'de_DE' => 'Ist open aus, stehen auch die unterschriebenen Anfragen in der Liste; ist open an (Standard), zeigt sie, was noch wartet oder abgelehnt, zurückgezogen oder abgelaufen ist.',
			],
			'[sign-form sample]' => [
				'en_US' => 'Shows the form, or the list with sample, without a real request and with disabled buttons, for a tool that previews what the tokens of the group do.',
				'de_DE' => 'Zeigt das Formular oder, mit sample, die Liste ohne echte Anfrage und mit deaktivierten Buttons an, für ein Werkzeug, das zeigt, was die Tokens der Gruppe bewirken.',
			],
		],
		'markup' => [
			'.sign-form, .sign-pad, .sign-list' => [
				'en_US' => 'The classes of the markup, with -title, -intro, -input, -button and -state for the parts of the form and -row, -title, -state and -date for the list.',
				'de_DE' => 'Die Klassen des Markups, mit -title, -intro, -input, -button und -state für die Teile des Formulars und -row, -title, -state und -date für die Liste.',
			],
			'data-sign-pad, data-sign-clear, data-sign-name' => [
				'en_US' => 'What sign.js looks for in the form; typing the name is as valid as drawing on the pad, and works without the script, with the keyboard alone.',
				'de_DE' => 'Wonach sign.js im Formular sucht; der getippte Name gilt als Unterschrift genauso wie das gezeichnete Feld und funktioniert ohne Skript, allein mit der Tastatur.',
			],
			'Tokens: sign-form' => [
				'en_US' => 'The tokens of sign-form: space, radius.',
				'de_DE' => 'Die Tokens von sign-form: space, radius.',
			],
			'templates/record.tpl' => [
				'en_US' => 'The record of a signing, the page appended to the signed PDF: who, when, from which address and browser, the hash of the shown document, how, and the statement agreed to.',
				'de_DE' => 'Der Nachweis, die letzte Seite des unterschriebenen PDF: wer, wann, mit welcher Adresse und welchem Browser, der Hash des angezeigten Dokuments, die Art der Unterschrift und die Erklärung.',
			],
		],
		'routes' => [
			'GET /.sign?t=<token>' => [
				'en_US' => 'The link in the email: it only marks the request as viewed and shows the form or the status of a closed request; unknown tokens, and members signed in as someone else, get a 404.',
				'de_DE' => 'Der Link aus der E-Mail: Er markiert die Anfrage nur als geöffnet und zeigt Formular oder Status; 404 für unbekannte Token und ein anderes angemeldetes Mitglied, Besucher kommen mit Token hinein.',
			],
			'GET /.sign?r=<id>' => [
				'en_US' => 'The same page for the signed-in member the request is for; an unknown ID, another member\'s ID and a visitor all get the same 404.',
				'de_DE' => 'Dieselbe Seite für das angemeldete Mitglied, an das die Anfrage geht; eine unbekannte ID, die ID eines anderen Mitglieds und ein Besucher bekommen alle dieselbe 404.',
			],
			'POST /.sign' => [
				'en_US' => 'Signs or declines: the submission is counted per visitor and hour, the box has to be ticked, the regenerated document has to match the shown one, and the response is a redirect.',
				'de_DE' => 'Unterschreibt oder lehnt ab: Die Absendung wird je Besucher und Stunde gezählt, das Kästchen muss angehakt sein, das neu erzeugte Dokument muss dem angezeigten gleichen; es folgt eine Weiterleitung.',
			],
			'GET /.sign/pdf?t=|r=&kind=shown|signed' => [
				'en_US' => 'A PDF of a request, shown in the browser with nosniff and a sandbox policy, to a visitor with the token, the member it is for and the owner; everyone else gets the same 404.',
				'de_DE' => 'Ein PDF einer Anfrage, im Browser mit nosniff und Sandbox-Richtlinie angezeigt, für Besucher mit dem Token, das angefragte Mitglied und den Inhaber; alle anderen bekommen dieselbe 404.',
			],
			'POST /.sign: the notice to the owner' => [
				'en_US' => 'A notification to the owner counts toward the site\'s limit of 12 emails an hour; anything over it waits in the outbox for up to two days; a full outbox refuses it with a warning in the log.',
				'de_DE' => 'Eine Benachrichtigung an den Inhaber zählt auf das Limit der Website von 12 Mails pro Stunde; was darüber liegt, wartet bis zu zwei Tage im Postausgang, ein voller lehnt sie mit Warnung im Log ab.',
			],
			'POST /.sign: the confirmation to the member' => [
				'en_US' => 'The confirmation to the member counts toward the visitor\'s hourly mail limit (5 by default, /nino/mail/cap) with their other emails; a refused one logs a warning, and the signature stays valid.',
				'de_DE' => 'Die Bestätigung an das Mitglied zählt mit seinen anderen Mails auf das stündliche Mail-Limit des Besuchers (Standard 5, /nino/mail/cap); abgelehnt gibt sie eine Warnung im Log, die Unterschrift gilt.',
			],
		],
		'panel' => [
			'Signatures' => [
				'en_US' => 'The requests as a table with search and status; each opens in a record with the signing record, the PDFs, Remind, Cancel and Delete; selected rows can be handled together.',
				'de_DE' => 'Die Anfragen als Tabelle mit Suche und Status; jede öffnet sich in einem Eintrag mit Nachweis, PDFs, Erinnern, Zurückziehen und Löschen; ausgewählte Zeilen lassen sich gemeinsam bearbeiten.',
			],
			'Ask for a signature' => [
				'en_US' => 'A view of its own at #sign/sign/@new: the member, a template and its free texts, a title, and whether the member gets an email or the link is shown once.',
				'de_DE' => 'Eine eigene Ansicht unter #sign/sign/@new: das Mitglied, eine Vorlage mit ihren Freitexten, ein Titel und ob das Mitglied eine E-Mail bekommt oder der Link einmal angezeigt wird.',
			],
			'Backup' => [
				'en_US' => 'The daily backup includes all of /data/sign; a signed document is about 400 KB with a photo-like logo and a few KB with a flat logo.',
				'de_DE' => 'Das tägliche Backup enthält /data/sign vollständig; ein unterschriebenes Dokument ist mit fotoähnlichem Logo etwa 400 KB groß, mit flachem Logo wenige KB.',
			],
			'Backup size' => [
				'en_US' => 'With 128 MB of memory, the daily backup holds about 52 MB in total; around 65 signed requests with a photo-like logo, each with two PDFs, fill it; beyond that, the PDFs need a server backup.',
				'de_DE' => 'Bei 128 MB Arbeitsspeicher fasst das tägliche Backup etwa 52 MB, rund 65 unterschriebene Anfragen mit fotoähnlichem Logo und je zwei PDFs; darüber hinaus brauchen die PDFs ein Backup des Servers.',
			],
		],
		'callbacks' => [
			'/sign/signed' => [
				'en_US' => 'Fired when a member has signed, with the request as the argument, for the features that build on it.',
				'de_DE' => 'Wird ausgelöst, wenn ein Mitglied unterschrieben hat, mit der Anfrage als Argument, für die Features, die darauf aufbauen.',
			],
			'/sign/declined' => [
				'en_US' => 'Fired when a member declined, with the same request as the argument.',
				'de_DE' => 'Wird ausgelöst, wenn ein Mitglied abgelehnt hat, mit derselben Anfrage als Argument.',
			],
			'/sign/page' => [
				'en_US' => 'Fired when the signing page is answered, with the request and a body; a listener may set body to a project template, as [template /templates/<path>], to render the page with it.',
				'de_DE' => 'Wird ausgelöst, wenn die Unterschriftsseite beantwortet wird, mit der Anfrage und einem body; ein Listener darf dort eine Vorlage des Projekts als [template /templates/<pfad>] setzen.',
			],
			'/pdf/template/uses' => [
				'en_US' => 'Listened to: every request still waiting for a signature counts as a use of its template, so a template with an open request isn\'t deleted.',
				'de_DE' => 'Abgefragt: Jede Anfrage, die noch auf eine Unterschrift wartet, zählt als Verwendung ihrer Vorlage, damit eine Vorlage mit offener Anfrage nicht gelöscht wird.',
			],
			'/members/removed' => [
				'en_US' => 'Listened to: for a deleted account, every unsigned request is deleted with its files; a signed one stays untouched as the owner\'s record until the owner deletes it in the panel.',
				'de_DE' => 'Reagiert auf das Löschen eines Kontos: Jede nicht unterschriebene Anfrage wird samt Dateien gelöscht; eine unterschriebene bleibt als Nachweis des Inhabers erhalten, bis er sie im Panel löscht.',
			],
			'/nino/admin/restore' => [
				'en_US' => 'A restore drops requests from the index whose shown.pdf is neither in the backup nor on disk, so nobody is offered a document that doesn\'t exist.',
				'de_DE' => 'Eine Wiederherstellung lässt Anfragen aus dem Index weg, deren shown.pdf weder im Backup noch auf der Festplatte liegt, damit niemandem ein fehlendes Dokument angeboten wird.',
			],
		],
		'install' => [
			'templates/page-sign.tpl' => [
				'en_US' => 'The signing page: the site\'s header and footer, a title and [sign-form]; the route /.sign renders it in place for the link in an email.',
				'de_DE' => 'Die Unterschriftsseite: Kopf- und Fußbereich der Website, ein Titel und [sign-form]; die Route /.sign zeigt sie direkt für den Link aus einer E-Mail an.',
			],
			'blocks/sign-list/' => [
				'en_US' => 'A block: a headline, a line of text and the list of the documents a signed-in member is to sign.',
				'de_DE' => 'Ein Block: eine Überschrift, eine Zeile Text und die Liste der Dokumente, die ein angemeldetes Mitglied unterschreiben soll.',
			],
			'text/<locale>.php' => [
				'en_US' => 'Adds the texts of the page, the form, the list, the record and the three emails to the Texts panel, including the statement the member agrees to.',
				'de_DE' => 'Legt die Texte der Seite, des Formulars, der Liste, des Nachweises und der drei E-Mails im Panel „Texte“ an, auch die Erklärung, der das Mitglied zustimmt.',
			],
			'elements/privacy.php' => [
				'en_US' => 'Includes its section of the privacy policy for the Legal module, as a starting point, not legal advice.',
				'de_DE' => 'Bringt seinen Abschnitt der Datenschutzerklärung für das Modul Legal mit, als Ausgangspunkt, nicht als Rechtsberatung.',
			],
			'/data/sign' => [
				'en_US' => 'The index requests.php and a folder for each request with shown.pdf, signature.png and signed.pdf, included in backups.',
				'de_DE' => 'Der Index requests.php und je Anfrage ein Ordner mit shown.pdf, signature.png und signed.pdf; ein Backup enthält sie.',
			],
		],
	],
	'category'		=> 'communication',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'php'					=> [ 'ext' => [ 'gd' ] ],
	'requires'		=> [ 'basis', 'pdf', 'members' ],
	// The index and one directory for each request with its PDFs and the picture of the signature. The counter of the posts is the kernel's (the folder .counters/sign-tries) and stays out of a backup: it is an hour long
	'data'				=> [ '/data/sign' ],
	'answers'		=> [ '/nino/admin/restore' ],
	// The script of the pad: the look is the standard part of the group
	'assets'			=> [ '/features/Sign/assets/sign.js' ],
	'settings'		=> [
		'days' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Link valid for', 'de_DE' => 'Link gültig für' ],
			'hint'		=> [
				'en_US' => 'How long the link of a request can be used, in days. Until then, the member can read and sign, and a reminder restarts this period. The privacy policy section says fourteen days, so update it when you change this.',
				'de_DE' => 'Wie lange der Link einer Anfrage verwendet werden kann, in Tagen. Bis dahin kann das Mitglied lesen und unterschreiben, und eine Erinnerung startet diese Frist neu. Im Abschnitt der Datenschutzerklärung stehen vierzehn Tage – pass ihn an, wenn Du das änderst.',
			],
			'min'			=> 1,
			'max'			=> 90,
			'unit'		=> 'days',
			'default'	=> 14,
		],
		'notifyOwner' => [
			'type'		=> 'bool',
			'label'		=> [ 'en_US' => 'Mail the owner', 'de_DE' => 'Inhaber benachrichtigen' ],
			'hint'		=> [
				'en_US' => 'Email the website\'s contact address when a member signs or declines, one email each time.',
				'de_DE' => 'Die Kontaktadresse der Website bekommt eine E-Mail, wenn ein Mitglied unterschreibt oder ablehnt, jedes Mal eine.',
			],
			'default'	=> true,
		],
		'attempts' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Posts', 'de_DE' => 'Absendungen' ],
			'hint'		=> [
				'en_US' => 'How many submissions of the signing page one visitor may send per hour (signing and declining, refused ones included) before the page refuses for the rest of the hour. The visitor\'s address is counted as a hash.',
				'de_DE' => 'Wie oft ein Besucher die Unterschriftsseite pro Stunde absenden darf (Unterschreiben und Ablehnen, auch abgewiesene Versuche), bevor die Seite für den Rest der Stunde ablehnt. Die Adresse des Besuchers wird als Hash gezählt.',
			],
			'min'			=> 1,
			'max'			=> 100,
			'unit'		=> 'per-hour',
			'default'	=> 20,
		],
		'tags' => [
			'type'		=> 'lines',
			'label'		=> [ 'en_US' => 'Tags of the templates', 'de_DE' => 'Tags der Vorlagen' ],
			'hint'		=> [
				'en_US' => 'The PDF feature tags whose templates the panel offers for signature requests, one per line: lower-case letters, digits and hyphens. If empty, the panel offers every template with a field for a member. Templates with other tags can still be requested from code with Sign::request().',
				'de_DE' => 'Die Tags des Features PDF, deren Vorlagen das Panel für eine Unterschriftsanfrage anbietet, ein Tag pro Zeile: Kleinbuchstaben, Ziffern und Bindestriche. Bleibt das Feld leer, bietet das Panel jede Vorlage mit einem Feld für ein Mitglied an. Vorlagen mit anderen Tags lassen sich weiterhin aus dem Code anfragen, mit Sign::request().',
			],
			'default'	=> [],
		],
	],
];
