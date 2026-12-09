<?php
// The class is not declared here: features/CrmFiles/ can only serve \Nino\Modules\CrmFiles
return [
	'key'					=> 'crm-files',
	'name'				=> [ 'en_US' => 'CRM files', 'de_DE' => 'CRM-Dateien' ],
	'description'	=> [
		'en_US' => 'Client files in the CRM: the folders and files of the Files feature, shown as client folders (one per project, one the clients upload into, and any others), with project downloads for the client, the Final mark, client uploads and ZIPs of selected files. The feature keeps three tables in the CRM database and nothing in the data folder; the files belong to Files. A package can prevent a file or folder from being deleted, removed from the server, moved, renamed or overwritten. Deleting a client and the test phase delete the client\'s folders with their files.',
		'de_DE' => 'Die Dateien der Kunden im CRM: die Ordner und Dateien des Features Dateien, dargestellt als Ordner der Kunden – einer je Projekt, einer für Uploads der Kunden und beliebige weitere –, mit dem Download eines Projekts für seinen Kunden, der Markierung „Final“, den Uploads der Kunden und dem ZIP ausgewählter Dateien. Das Feature legt drei Tabellen in der Datenbank des CRM an und nichts im Datenordner; die Dateien selbst gehören zu Dateien. Ein Paket kann verhindern, dass eine Datei oder ein Ordner gelöscht, vom Server entfernt, verschoben, umbenannt oder überschrieben wird. Das Löschen eines Kunden und die Testphase löschen die Ordner des Kunden mit ihren Dateien.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [
			'crm-files-upload' => [
				'en_US' => 'The page where a client sends files: the Files form for the client\'s upload folder, and below it the files the member may see; registered only while the portal is on.',
				'de_DE' => 'Die Seite, auf der ein Kunde Dateien sendet: das Formular von Dateien für den Upload-Ordner, darunter die Dateien, die das Mitglied sehen darf; nur bei eingeschaltetem Portal registriert.',
			],
		],
		'markup' => [
			'[[form]], [[list]], [[rows]], [[name]], [[size]], [[date]], [[view]], [[download]], [[new]]' => [
				'en_US' => 'The placeholders in the project\'s crm-files-portal/*.tpl templates that render the uploads page, filled in one pass and escaped; the words in them are project texts.',
				'de_DE' => 'Die Platzhalter in den Vorlagen crm-files-portal/*.tpl des Projekts, aus denen die Seite der Uploads entsteht, in einem Durchgang und maskiert gefüllt; die Wörter darin sind Texte des Projekts.',
			],
			'[[titles]], [[pane]], [[player]], [[after]], [[versions]], [[locked]], [[all]], [[fragment]], [[text]], [[why]]' => [
				'en_US' => 'The placeholders in the project-*.tpl templates of crm-files-portal that render a project\'s tabs and download, filled in one pass and escaped; the words in them are project texts.',
				'de_DE' => 'Die Platzhalter der Vorlagen project-*.tpl von crm-files-portal für die Reiter und den Download eines Projekts, in einem Durchgang maskiert gefüllt; die Wörter darin sind Texte des Projekts.',
			],
		],
		'routes' => [
			'/portal/upload' => [
				'en_US' => 'The portal page where a client sends files and sees what is in the folder; a link for a client to a file in that folder leads here with ?file=.',
				'de_DE' => 'Die Seite des Portals, auf der ein Kunde Dateien sendet und sieht, was im Ordner liegt; ein Link für einen Kunden zu einer Datei dieses Ordners führt hierher mit ?file=.',
			],
			'/crm/files.zip' => [
				'en_US' => 'The files listed in ?ids=, from the client folders, as one ZIP, for the owner with the CRM and Files permissions; the ZIP exists only for the duration of the request.',
				'de_DE' => 'Die Dateien aus ?ids=, aus den Ordnern der Kunden, als ein ZIP, für den Inhaber mit den Rechten des CRM und der Dateien; das ZIP existiert nur für die Dauer der Anfrage.',
			],
			'/crm/uploads.zip' => [
				'en_US' => 'The files from the upload folders listed in ?ids=, as one ZIP, for the owner with the CRM and Files permissions.',
				'de_DE' => 'Die Dateien der Upload-Ordner aus ?ids=, als ein ZIP, für den Inhaber mit den Rechten des CRM und der Dateien.',
			],
			'/.crm/files/final.zip' => [
				'en_US' => 'The final files of the project in ?project= as one ZIP, for its client once the download is released; the ZIP exists only for the duration of the request.',
				'de_DE' => 'Die finalen Dateien des Projekts aus ?project= als ein ZIP, für seinen Kunden, sobald der Download freigegeben ist; das ZIP existiert nur für die Dauer der Anfrage.',
			],
			'/.files/*' => [
				'en_US' => 'The Files route, shared with the CRM host, so the owner can open and play client files there.',
				'de_DE' => 'Die Route von Dateien, mit dem Host des CRM geteilt, damit der Inhaber die Dateien der Kunden dort öffnen und abspielen kann.',
			],
		],
		'panel' => [
			'crm-files/{tree,list,rename,delete,move,copy,read,write,create,zip}' => [
				'en_US' => 'The CRM endpoint actions that read and change client folders and files, for the owner; changes that take a file away or move it ask the packages first.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts, die die Ordner und Dateien der Kunden lesen und ändern, für den Inhaber; bei Änderungen, die eine Datei entfernen oder verschieben, werden zuerst die Pakete gefragt.',
			],
			'crm-files/{project,download,final,uploads,overview}' => [
				'en_US' => 'The files half of a project card, the download of its files for the client, the Final mark, the list of client uploads, and what Files lists for a client\'s group.',
				'de_DE' => 'Die Dateihälfte der Karte eines Projekts, der Download seiner Dateien für den Kunden, die Markierung „Final“, die Uploads der Kunden und was Dateien für die Gruppe eines Kunden auflistet.',
			],
			'crm-files/{folder-make,folder-add,folder-rename,folder-delete,upload-folder}' => [
				'en_US' => 'The client folders: a project\'s folder, any other folder in a client\'s group, and a client\'s upload folder.',
				'de_DE' => 'Die Ordner der Kunden: der Ordner eines Projekts, jeder weitere Ordner der Gruppe eines Kunden, der Upload-Ordner eines Kunden.',
			],
			'crm-files/{upload,change,notify,remove}' => [
				'en_US' => 'The owner\'s chunked upload, changing a file (visible, final, folder, name), the Files email to the group, and removing a file\'s content from the server.',
				'de_DE' => 'Der Upload des Inhabers in Teilen, die Änderung einer Datei (sichtbar, final, Ordner, Name), die E-Mail von Dateien an die Gruppe und das Entfernen des Inhalts einer Datei vom Server.',
			],
			'crm-files/share' => [
				'en_US' => 'The portal page a link for the client to a file leads to; registered only while the portal is on.',
				'de_DE' => 'Die Seite des Portals, zu der ein Link für den Kunden zu einer Datei führt; nur eingetragen, solange das Portal eingeschaltet ist.',
			],
			'files_folders, files_downloads, files_closing (tables)' => [
				'en_US' => 'Store a project\'s folder, whether its client may download its files, and the groups whose folders are being deleted; they are in the CRM database and its backup.',
				'de_DE' => 'Speichern den Ordner eines Projekts, ob sein Kunde die Dateien herunterladen darf, und die Gruppen, deren Ordner gerade gelöscht werden; sie liegen in der Datenbank des CRM und in ihrem Backup.',
			],
		],
		'callbacks' => [
			'/crm-files/held' => [
				'en_US' => 'Called before a client file or folder is deleted, removed, moved, renamed or overwritten; a package answers held with a message and a code.',
				'de_DE' => 'Wird vor dem Löschen, Entfernen, Verschieben, Umbenennen und Überschreiben einer Datei oder eines Ordners aufgerufen; ein Paket antwortet mit held, einer Meldung und einem Code.',
			],
			'/files/held' => [
				'en_US' => 'Answers for Files, under the lock of its index, whether a client file or folder is locked, by asking the listeners of the package hook above.',
				'de_DE' => 'Antwortet für Dateien unter der Sperre seines Index, ob eine Datei oder ein Ordner eines Kunden gesperrt ist, und fragt dazu die Listener des Hooks der Pakete oben.',
			],
			'/files/folder-allowed' => [
				'en_US' => 'Answers for Files whether a member may see a folder; a folder no project opens, or one being closed, is not listed, read or uploaded into; a pending gate step blocks uploads and emails.',
				'de_DE' => 'Antwortet für Dateien, ob ein Mitglied einen Ordner sehen darf; Ordner ohne Projekt oder in Schließung bleiben verborgen, steht ein Schritt der Zugangskontrolle an, sind Uploads und Mails gesperrt.',
			],
			'/crm/files/rows' => [
				'en_US' => 'Called once for the whole list of files a screen shows; a package answers with a small value for each file it adds something to.',
				'de_DE' => 'Wird einmal für die ganze Liste aufgerufen, die ein Bildschirm anzeigt; ein Paket antwortet mit einem kleinen Wert für jede Datei, der es etwas hinzufügt.',
			],
			'/crm-files/page' => [
				'en_US' => 'Asks for the portal page a link for a client to a file leads to.',
				'de_DE' => 'Fragt nach der Seite des Portals, zu der ein Link für einen Kunden zu einer Datei führt.',
			],
			'/crm-files/player' => [
				'en_US' => 'Asks for the player of a file: html (at most 64 KiB) replaces the browser\'s player, after (at most 2 MiB) is shown below it; anything over its limit is left out.',
				'de_DE' => 'Fragt nach dem Player einer Datei: html (höchstens 64 KiB) ersetzt den Player des Browsers, after (höchstens 2 MiB) steht darunter; was das Limit überschreitet, entfällt.',
			],
			'/files/granted' => [
				'en_US' => 'Gives a guest of a project released to the account\'s client read access to the visible final files in the project folder; registered only while the portal is on.',
				'de_DE' => 'Gibt einem Gast eines Projekts, das für den Kunden des Kontos freigegeben ist, Lesezugriff auf die sichtbaren finalen Dateien des Projektordners; nur bei eingeschaltetem Portal registriert.',
			],
			'/files/allowed' => [
				'en_US' => 'Restricts what a client\'s member gets: without the project download, files can only be played; with the portal on, nothing is given to a group whose client has a pending gate step.',
				'de_DE' => 'Schränkt ein, was ein Mitglied eines Kunden bekommt: Ohne Download des Projekts nur Abspielen; bei eingeschaltetem Portal nichts, solange beim Kunden ein Schritt der Zugangskontrolle ansteht.',
			],
			'/files/opened' => [
				'en_US' => 'Gives a workbench account with the CRM permission but not the Files permission the client files, as the owner has them: what the CRM shows it, and no other file.',
				'de_DE' => 'Gibt einem Konto der Workbench mit dem Recht des CRM, aber ohne das von Dateien, die Dateien der Kunden, wie der Inhaber sie hat: was das CRM ihm zeigt, und keine andere Datei.',
			],
			'/crm/project/added, /crm/project/removed, /crm/client/added' => [
				'en_US' => 'Creates a project folder or a client\'s upload folder where the form asks for it, and removes the rows of a deleted project, along with its folder if that is empty.',
				'de_DE' => 'Legt den Ordner eines Projekts oder den Upload-Ordner eines Kunden an, wo das Formular es verlangt, und löscht die Zeilen eines gelöschten Projekts, mit seinem Ordner, wenn er leer ist.',
			],
			'/crm/project/figures, /crm/overview, /crm/client/holds' => [
				'en_US' => 'Adds files, folder and download to the project rows, and storage used and pending handovers to the overview; holds a client back while the index can\'t be read.',
				'de_DE' => 'Fügt den Projektzeilen Dateien, Ordner und Download hinzu und der Übersicht den belegten Speicher und offene Übergaben; hält einen Kunden zurück, solange sich der Index nicht lesen lässt.',
			],
			'/crm-documents/released' => [
				'en_US' => 'Listened to only while crm-documents is on: a released invoice releases its project\'s download in the same transaction, if the owner asked for it.',
				'de_DE' => 'Reagiert nur bei eingeschaltetem crm-documents: Eine freigegebene Rechnung gibt in derselben Transaktion den Download ihres Projekts frei, wenn der Inhaber das verlangt hat.',
			],
		],
		'install' => [
			'install/manifest.php' => [
				'en_US' => 'The route and the uploads page with its parts, and the package texts in both languages, added without overwriting; they are only used while the portal is on.',
				'de_DE' => 'Die Route und die Seite der Uploads mit ihren Teilen und die Texte des Pakets in beiden Sprachen, nur ergänzend; sie werden nur gebraucht, solange das Portal eingeschaltet ist.',
			],
			'install/elements/privacy.php' => [
				'en_US' => 'The privacy policy section that says what the package stores and who sees it, added without overwriting; a starting point, not legal advice.',
				'de_DE' => 'Der Abschnitt der Datenschutzerklärung, der beschreibt, was das Paket speichert und wer es sieht, nur ergänzend; ein Ausgangspunkt, keine Rechtsberatung.',
			],
		],
	],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	// ZipArchive makes the ZIP of a choice; the package asks for it itself, so that a server without it still runs the feature
	'php'					=> [ 'ext' => [ 'pdo_sqlite', 'sqlite3' ] ],
	'requires'		=> [ 'crm', 'files' ],
	// The tables are in the database of the CRM, which its backup carries whole; the index of the files and their bytes are Files' own
	'data'				=> [],
	'settings'		=> [],
];
