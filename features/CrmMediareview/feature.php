<?php
// The class is not declared here: features/CrmMediareview/ can only serve \Nino\Modules\CrmMediareview
return [
	'key'					=> 'crm-mediareview',
	'name'				=> [ 'en_US' => 'CRM media review', 'de_DE' => 'CRM-Medienabnahme' ],
	'description'	=> [
		'en_US' => 'Comments on client audio and video files in the CRM, and the approval of a version: a client comments on a specific second of a track, and the owner replies, marks the comment done or deletes it; a comment can also become a project task. A client approves a version of a title; the approved version takes no more comments, stays as it is and keeps its project from being deleted. The feature keeps one table in the CRM database and nothing in the data folder; the files come from CRM files, the approvals are CRM records, and deleting a client or the test phase deletes both. The owner gets an email for each comment, if the setting says so, and for every approval, reads the comments in the CRM wherever CRM files lists a file, plays the spot a comment refers to, and sees the approvals in the overview and in the project list.',
		'de_DE' => 'Kommentare zu den Audio- und Videodateien der Kunden im CRM und die Abnahme einer Version: Ein Kunde kommentiert eine bestimmte Sekunde eines Titels, der Inhaber antwortet darauf, markiert den Kommentar als erledigt oder löscht ihn; ein Kommentar kann auch zu einer Aufgabe des Projekts werden. Ein Kunde nimmt eine Version eines Titels ab; die abgenommene Version nimmt keine Kommentare mehr an, bleibt, wie sie ist, und schützt ihr Projekt vor dem Löschen. Das Feature legt eine Tabelle in der Datenbank des CRM an und nichts im Datenordner; die Dateien stammen aus CRM-Dateien, die Abnahmen sind Nachweise des CRM, und das Löschen eines Kunden oder die Testphase löscht beides mit. Der Inhaber bekommt eine Mail zu jedem Kommentar, wenn die Einstellung es vorsieht, und zu jeder Abnahme, liest die Kommentare im CRM überall dort, wo CRM-Dateien eine Datei auflistet, spielt die Stelle ab, auf die ein Kommentar verweist, und sieht die Abnahmen in der Übersicht und in der Projektliste.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [
			'POST /.crm/mediareview/comment' => [
				'en_US' => 'The form a signed-in client uses to write a comment; registered only while the portal is on; it responds with a redirect that includes the status.',
				'de_DE' => 'Das Formular, mit dem ein angemeldeter Kunde einen Kommentar schreibt; nur registriert, solange das Portal eingeschaltet ist; es antwortet mit einer Weiterleitung, die den Status enthält.',
			],
			'POST /.crm/mediareview/approve' => [
				'en_US' => 'The form a signed-in client uses to approve a version; registered only while the portal is on; it saves the approval, emails the owner and redirects with the status.',
				'de_DE' => 'Das Formular, mit dem ein angemeldeter Kunde eine Version abnimmt, nur bei eingeschaltetem Portal registriert; es speichert die Abnahme, schickt dem Inhaber eine Mail und leitet mit dem Status weiter.',
			],
		],
		'panel' => [
			'crm-mediareview/{comments,answer,done,delete,approvals}' => [
				'en_US' => 'The CRM endpoint actions that list, reply to, mark and delete the comments on a client file, and list the approvals of a project.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts, die Kommentare zu einer Datei eines Kunden auflisten, beantworten, markieren und löschen und die Abnahmen eines Projekts auflisten.',
			],
			'media_comments (table)' => [
				'en_US' => 'The comments with their replies, one row each; they are stored in the CRM database and included in its backup.',
				'de_DE' => 'Die Kommentare mit ihren Antworten, eine Zeile je Kommentar; sie liegen in der Datenbank des CRM und sind in deren Backup enthalten.',
			],
		],
		'callbacks' => [
			'/crm-files/held' => [
				'en_US' => 'Locks a file that a client approved: it can\'t be deleted, moved, renamed or overwritten, and the response says so; its content can still be removed from the server.',
				'de_DE' => 'Sperrt eine Datei, die ein Kunde abgenommen hat: Sie lässt sich nicht löschen, verschieben, umbenennen oder überschreiben, die Antwort nennt den Grund; ihr Inhalt lässt sich vom Server entfernen.',
			],
			'/crm/project/holds' => [
				'en_US' => 'Locks a project in which a client approved a version: it can\'t be deleted, and its client can\'t be changed.',
				'de_DE' => 'Sperrt ein Projekt, in dem ein Kunde eine Version abgenommen hat: Es lässt sich nicht löschen, und sein Kunde lässt sich nicht ändern.',
			],
			'/crm/overview, /crm/project/figures, /crm/files/rows' => [
				'en_US' => 'Adds the open comments and the approvals to the overview, the project rows and, per file, the file list of a folder.',
				'de_DE' => 'Ergänzt die offenen Kommentare und die Abnahmen in der Übersicht, in den Projektzeilen und, je Datei, in der Dateiliste eines Ordners.',
			],
			'/members/removed' => [
				'en_US' => 'Removes the account link from the comments of a deleted member; the comments stay as part of the project conversation.',
				'de_DE' => 'Löst die Kommentare eines gelöschten Mitglieds von seinem Konto; die Kommentare bleiben als Teil der Unterhaltung im Projekt erhalten.',
			],
			'/crm/client/holds' => [
				'en_US' => 'Blocks deleting a client while the member accounts can\'t be read, because it\'s then unclear which comments the members wrote.',
				'de_DE' => 'Verhindert das Löschen eines Kunden, solange sich die Konten der Mitglieder nicht lesen lassen, weil dann unklar ist, welche Kommentare die Mitglieder geschrieben haben.',
			],
			'/crm-files/player' => [
				'en_US' => 'Plays a file for a member of the client in the portal, with the form, the comments and the approval below it; everyone else gets the CRM files player.',
				'de_DE' => 'Spielt eine Datei für ein Mitglied des Kunden im Portal ab, mit Formular, Kommentaren und Abnahme darunter; alle anderen bekommen den Player von CRM-Dateien.',
			],
			'/files/delete' => [
				'en_US' => 'Deletes the comments on a file that the Files feature deleted.',
				'de_DE' => 'Löscht die Kommentare zu einer Datei, die das Feature Dateien gelöscht hat.',
			],
		],
		'install' => [
			'install/elements/privacy.php' => [
				'en_US' => 'The privacy policy section that says what a comment and an approval store and who reads them, added without overwriting; a starting point, not legal advice.',
				'de_DE' => 'Der Abschnitt der Datenschutzerklärung, der beschreibt, was ein Kommentar und eine Abnahme speichern und wer sie liest, nur ergänzend; ein Ausgangspunkt, keine Rechtsberatung.',
			],
			'install/templates/mail/crm-mediareview-answer.tpl' => [
				'en_US' => 'The markup of the email to a client whose comment the owner replied to; a project file that can be styled to match the project.',
				'de_DE' => 'Das Markup der Mail an einen Kunden, auf dessen Kommentar der Inhaber geantwortet hat; eine Datei des Projekts, die sich an dessen Gestaltung anpassen lässt.',
			],
			'install/templates/crm-mediareview-portal/*.tpl' => [
				'en_US' => 'The parts the portal player is built from; project files that can be styled to match the project.',
				'de_DE' => 'Die Teile, aus denen der Player des Portals aufgebaut ist; Dateien des Projekts, die sich an dessen Gestaltung anpassen lassen.',
			],
			'install/text/de_DE.php, install/text/en_US.php' => [
				'en_US' => 'The texts of the portal player and of the emails to the owner and the client, added to the project\'s text files without overwriting existing ones.',
				'de_DE' => 'Die Texte des Players im Portal und der Mails an den Inhaber und den Kunden; sie werden in die Textdateien des Projekts eingefügt, ohne vorhandene zu überschreiben.',
			],
		],
	],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'php'					=> [ 'ext' => [ 'pdo_sqlite', 'sqlite3' ] ],
	'requires'		=> [ 'crm-files' ],
	// The table is in the database of the CRM, which its backup carries whole
	'data'				=> [],
	'settings'		=> [],
];
