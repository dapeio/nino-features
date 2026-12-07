<?php
// The class is not declared here: features/CrmMediareview/ can only serve \Nino\Modules\CrmMediareview
return [
	'key'					=> 'crm-mediareview',
	'name'				=> [ 'en_US' => 'CRM media review', 'de_DE' => 'CRM-Medienabnahme' ],
	'description'	=> [
		'en_US' => 'The comments on the audio and video files of the clients in the CRM and the approval of a version: a customer writes a comment at a second of a track, the owner answers it, marks it done and deletes it, and a comment can become a task of the project; a customer approves a version of a title, and the approved version takes no comment, stays as it is and keeps its project. The feature keeps one table in the database of the CRM and nothing below the data folder; the files are the ones of CRM files, the approvals are records of the CRM. The deletion of a client and the test phase delete the comments and the approvals with it, and the owner is mailed of a comment where the setting says so and of every approval. The owner reads the comments on the surface of the CRM where CRM files lists a file, hears the place a comment names, and sees the approvals on the first screen and in the list of the projects.',
		'de_DE' => 'Die Kommentare zu den Audio- und Videodateien der Kunden im CRM und die Abnahme einer Version: Ein Kunde schreibt einen Kommentar zu einer Sekunde eines Titels, der Inhaber antwortet darauf, setzt ihn auf erledigt und löscht ihn, und ein Kommentar kann eine Aufgabe des Projekts werden; ein Kunde nimmt eine Version eines Titels ab, und die abgenommene Version nimmt keine Kommentare mehr an, bleibt, wie sie ist, und hält ihr Projekt fest. Das Feature führt eine Tabelle in der Datenbank des CRM und nichts unter dem Datenordner; die Dateien sind die von CRM-Dateien, die Abnahmen sind Nachweise des CRM. Das Löschen eines Kunden und die Testphase löschen die Kommentare und die Abnahmen mit, und der Inhaber bekommt eine Mail zu einem Kommentar, wo die Einstellung es sagt, und zu jeder Abnahme. Der Inhaber liest die Kommentare auf der Oberfläche des CRM dort, wo CRM-Dateien eine Datei aufführt, hört die Stelle, die ein Kommentar nennt, und sieht die Abnahmen auf der ersten Seite und in der Projektliste.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [],
		'markup' => [],
		'routes' => [
			'POST /.crm/mediareview/comment' => [
				'en_US' => 'The form a signed-in customer writes a comment with, entered only while the portal is on; it answers with a redirect that carries the state.',
				'de_DE' => 'Das Formular, mit dem ein angemeldeter Kunde einen Kommentar schreibt, nur eingetragen, solange das Portal an ist; es antwortet mit einer Weiterleitung, die den Zustand trägt.',
			],
			'POST /.crm/mediareview/approve' => [
				'en_US' => 'The form a signed-in customer approves a version with, entered only while the portal is on; it keeps the approval, mails the owner and redirects with the state.',
				'de_DE' => 'Das Formular, mit dem ein angemeldeter Kunde eine Version abnimmt, nur eingetragen, solange das Portal an ist; es hält die Abnahme fest, mailt dem Inhaber und leitet mit dem Zustand weiter.',
			],
		],
		'panel' => [
			'crm-mediareview/{comments,answer,done,delete,approvals}' => [
				'en_US' => 'The actions of the CRM endpoint that list, answer, mark and delete the comments on a file of a client, and list the approvals of a project.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts, die die Kommentare zu einer Datei eines Kunden listen, beantworten, markieren und löschen, und die Abnahmen eines Projekts listen.',
			],
			'media_comments (table)' => [
				'en_US' => 'The comments with their answers, one row each; the database of the CRM and its backup carry them.',
				'de_DE' => 'Die Kommentare mit ihren Antworten, eine Zeile je Kommentar; die Datenbank des CRM und ihre Sicherung tragen sie.',
			],
		],
		'callbacks' => [
			'/crm-files/held' => [
				'en_US' => 'Holds a file that a customer approved: it is not deleted, moved, renamed or written over, and the answer says so; its bytes can still be removed from the server.',
				'de_DE' => 'Hält eine Datei fest, die ein Kunde abgenommen hat: Sie wird nicht gelöscht, verschoben, umbenannt oder überschrieben, und die Antwort sagt es; ihre Bytes lassen sich vom Server entfernen.',
			],
			'/crm/project/holds' => [
				'en_US' => 'Holds a project in which a customer approved a version: it is not deleted and its client does not change.',
				'de_DE' => 'Hält ein Projekt fest, in dem ein Kunde eine Version abgenommen hat: Es wird nicht gelöscht, und sein Kunde wechselt nicht.',
			],
			'/crm/overview, /crm/project/figures, /crm/files/rows' => [
				'en_US' => 'Adds the open comments and the approvals to the first screen, the rows of the projects and, for each file, the list of the files of a folder.',
				'de_DE' => 'Fügt die offenen Kommentare und die Abnahmen der ersten Seite, den Projektzeilen und, je Datei, der Liste der Dateien eines Ordners hinzu.',
			],
			'/members/removed' => [
				'en_US' => 'Takes the account from the comments of a member that was deleted; the comments stay, as part of the conversation of the project.',
				'de_DE' => 'Nimmt den Zugang von den Kommentaren eines gelöschten Mitglieds; die Kommentare bleiben, als Teil des Gesprächs des Projekts.',
			],
			'/crm/client/holds' => [
				'en_US' => 'Holds the deletion of a client while the accounts of the members cannot be read: which comments the members wrote is not known then.',
				'de_DE' => 'Hält die Löschung eines Kunden an, solange die Konten der Mitglieder nicht lesbar sind: welche Kommentare die Mitglieder schrieben, ist dann nicht bekannt.',
			],
			'/crm-files/player' => [
				'en_US' => 'Plays a file for a member of the client in the portal, with the form, the thread and the approval under it; others get the player of CRM files.',
				'de_DE' => 'Spielt eine Datei für ein Mitglied des Kunden im Portal, mit Formular, Kommentaren und Abnahme darunter; andere bekommen den Player von CRM-Dateien.',
			],
			'/files/delete' => [
				'en_US' => 'Deletes the comments on a file that Files deleted.',
				'de_DE' => 'Löscht die Kommentare zu einer Datei, die Dateien gelöscht hat.',
			],
		],
		'install' => [
			'install/elements/privacy.php' => [
				'en_US' => 'The section of the privacy policy that says what a comment and an approval keep and who reads them, add-only; a starting point and no legal advice.',
				'de_DE' => 'Der Abschnitt der Datenschutzerklärung, der sagt, was ein Kommentar und eine Abnahme festhalten und wer sie liest, nur ergänzend; ein Ausgangspunkt und keine Rechtsberatung.',
			],
			'install/templates/mail/crm-mediareview-answer.tpl' => [
				'en_US' => 'The markup of the mail to a customer whose comment the owner answered, a file of the project that can look like the project.',
				'de_DE' => 'Das Markup der Mail an einen Kunden, auf dessen Kommentar der Inhaber geantwortet hat, eine Datei des Projekts, die wie das Projekt aussehen kann.',
			],
			'install/templates/crm-mediareview-portal/*.tpl' => [
				'en_US' => 'The parts the player of the portal is drawn from, files of the project that can look like the project.',
				'de_DE' => 'Die Teile, aus denen der Player des Portals gezeichnet wird, Dateien des Projekts, die wie das Projekt aussehen können.',
			],
			'install/text/de_DE.php, install/text/en_US.php' => [
				'en_US' => 'The words of the player in the portal and of the mails to the owner and to the customer, merged add-only into the text files of the project.',
				'de_DE' => 'Die Worte des Players im Portal und der Mails an den Inhaber und an den Kunden, ergänzend in die Textdateien des Projekts eingefügt.',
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
