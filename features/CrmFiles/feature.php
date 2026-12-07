<?php
// The class is not declared here: features/CrmFiles/ can only serve \Nino\Modules\CrmFiles
return [
	'key'					=> 'crm-files',
	'name'				=> [ 'en_US' => 'CRM files', 'de_DE' => 'CRM-Dateien' ],
	'description'	=> [
		'en_US' => 'The files of the clients in the CRM: the folders and files of the feature Files, seen as the folders of the clients - one for each project, one the customers upload into, and any others - with the download of a project for its client, the mark Final, the files the customers uploaded and the ZIP of a choice of them. The feature keeps three tables in the database of the CRM and nothing below the data folder; the files are Files\'. A package can keep a file or a folder from being deleted, removed from the server, moved, renamed or written over. The deletion of a client and the test phase delete the folders of the client with their files.',
		'de_DE' => 'Die Dateien der Kunden im CRM: die Ordner und Dateien des Features Dateien, gesehen als die Ordner der Kunden - einer je Projekt, einer, in den die Kunden hochladen, und beliebige weitere - mit dem Download eines Projekts für seinen Kunden, der Markierung Final, den Dateien, die Kunden hochgeladen haben, und dem ZIP einer Auswahl davon. Das Feature führt drei Tabellen in der Datenbank des CRM und nichts unter dem Datenordner; die Dateien sind die von Dateien. Ein Paket kann verhindern, dass eine Datei oder ein Ordner gelöscht, vom Server entfernt, verschoben, umbenannt oder überschrieben wird. Das Löschen eines Kunden und die Testphase löschen die Ordner des Kunden mit ihren Dateien.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [
			'crm-files-upload' => [
				'en_US' => 'The page where a customer sends files: the form of Files for the upload folder of the client, and under it the files the member may list; entered only while the portal is on.',
				'de_DE' => 'Die Seite, auf der ein Kunde Dateien sendet: das Formular von Dateien für den Upload-Ordner und darunter die Dateien, die das Mitglied listen darf; nur eingetragen, solange das Portal an ist.',
			],
		],
		'markup' => [
			'[[form]], [[list]], [[rows]], [[name]], [[size]], [[date]], [[view]], [[download]], [[new]]' => [
				'en_US' => 'The places in the templates crm-files-portal/*.tpl of the project that draw the page of the uploads, filled in one pass and escaped; the words in them are texts of the project.',
				'de_DE' => 'Die Plätze in den Vorlagen crm-files-portal/*.tpl des Projekts, die die Seite der Uploads zeichnen, in einem Durchgang und maskiert gefüllt; die Worte darin sind Texte des Projekts.',
			],
			'[[titles]], [[pane]], [[player]], [[after]], [[versions]], [[locked]], [[all]], [[fragment]], [[text]], [[why]]' => [
				'en_US' => 'The places in the templates project-*.tpl of crm-files-portal that draw the tabs and the download of a project, filled in one pass and escaped; the words in them are texts of the project.',
				'de_DE' => 'Die Plätze in den Vorlagen project-*.tpl von crm-files-portal, die die Tabs und den Download eines Projekts zeichnen, in einem Durchgang und maskiert gefüllt; die Worte darin sind Texte des Projekts.',
			],
		],
		'routes' => [
			'/portal/upload' => [
				'en_US' => 'The page of the portal where a customer sends files and sees what is in the folder; a link for a customer to a file of that folder leads here with ?file=.',
				'de_DE' => 'Die Seite des Portals, auf der ein Kunde Dateien sendet und sieht, was im Ordner liegt; ein Link für einen Kunden zu einer Datei dieses Ordners führt hierher mit ?file=.',
			],
			'/crm/files.zip' => [
				'en_US' => 'The files that ?ids= names, as one ZIP of the folders of the clients, for the owner with the permissions of the CRM and of Files; the ZIP lives for the length of the request.',
				'de_DE' => 'Die Dateien, die ?ids= nennt, als ein ZIP der Ordner der Kunden, für den Inhaber mit den Rechten des CRM und der Dateien; das ZIP lebt so lange wie die Anfrage.',
			],
			'/crm/uploads.zip' => [
				'en_US' => 'The files of the upload folders that ?ids= names, as one ZIP, for the owner with the permissions of the CRM and of Files.',
				'de_DE' => 'Die Dateien der Upload-Ordner, die ?ids= nennt, als ein ZIP, für den Inhaber mit den Rechten des CRM und der Dateien.',
			],
			'/.crm/files/final.zip' => [
				'en_US' => 'The final files of the project that ?project= names as one ZIP, for its client with the download open; the ZIP lives for the length of the request.',
				'de_DE' => 'Die Final-Dateien des Projekts, das ?project= nennt, als ein ZIP für seinen Kunden bei offenem Download; das ZIP lebt so lange wie die Anfrage.',
			],
			'/.files/*' => [
				'en_US' => 'The route of Files, shared with the host of the CRM, so that the owner opens and plays the files of the clients there.',
				'de_DE' => 'Die Route von Dateien, mit dem Host des CRM geteilt, damit der Inhaber die Dateien der Kunden dort öffnet und abspielt.',
			],
		],
		'panel' => [
			'crm-files/{tree,list,rename,delete,move,copy,read,write,create,zip}' => [
				'en_US' => 'The actions of the endpoint of the CRM that read and change the folders and files of the clients, for the owner; changes that take a file away or move it ask the packages first.',
				'de_DE' => 'Die Aktionen des Endpunkts des CRM, die die Ordner und Dateien der Kunden lesen und ändern, für den Inhaber; Änderungen, die eine Datei wegnehmen oder verschieben, fragen zuerst die Pakete.',
			],
			'crm-files/{project,download,final,uploads,overview}' => [
				'en_US' => 'The file half of the card of a project, the download of its files for its client, the mark Final, the list of the files the customers uploaded, and what Files lists of the group of a client.',
				'de_DE' => 'Die Dateihälfte der Karte eines Projekts, der Download seiner Dateien für den Kunden, die Markierung Final, die Uploads der Kunden und was Dateien von der Gruppe eines Kunden listet.',
			],
			'crm-files/{folder-make,folder-add,folder-rename,folder-delete,upload-folder}' => [
				'en_US' => 'The folders of the clients: the folder of a project, any other folder of the group of a client, the upload folder of a client.',
				'de_DE' => 'Die Ordner der Kunden: der Ordner eines Projekts, jeder weitere Ordner der Gruppe eines Kunden, der Upload-Ordner eines Kunden.',
			],
			'crm-files/{upload,change,notify,remove}' => [
				'en_US' => 'The owner\'s upload in chunks, the change of a file (visible, final, folder, name), the mail of Files to the group and the removal of the bytes of a file from the server.',
				'de_DE' => 'Der Upload des Inhabers in Teilen, die Änderung einer Datei (sichtbar, final, Ordner, Name), die Mail von Dateien an die Gruppe und das Entfernen der Bytes einer Datei vom Server.',
			],
			'crm-files/share' => [
				'en_US' => 'The page of the portal a link for the customer to a file leads to; entered only while the portal is on.',
				'de_DE' => 'Die Seite des Portals, zu der ein Link für den Kunden zu einer Datei führt; nur eingetragen, solange das Portal an ist.',
			],
			'files_folders, files_downloads, files_closing (tables)' => [
				'en_US' => 'Name the folder of a project, whether its client may download its files and the groups whose folders are being deleted; the database of the CRM and its backup carry them.',
				'de_DE' => 'Nennen den Ordner eines Projekts, ob sein Kunde die Dateien herunterladen darf und die Gruppen, deren Ordner gerade gelöscht werden; die Datenbank des CRM und ihre Sicherung tragen sie.',
			],
		],
		'callbacks' => [
			'/crm-files/held' => [
				'en_US' => 'Asked before a file or folder of a client is deleted, removed, moved, renamed or written over; a package answers held with a sentence and a code.',
				'de_DE' => 'Wird vor dem Löschen, Entfernen, Verschieben, Umbenennen und Überschreiben einer Datei oder eines Ordners gefragt; ein Paket antwortet mit held, Satz und Code.',
			],
			'/files/held' => [
				'en_US' => 'Answers for Files, under the lock of its index, whether a file or folder of a client is held, by asking the listeners of the hook of the packages above.',
				'de_DE' => 'Antwortet für Dateien unter der Sperre seines Index, ob eine Datei oder ein Ordner eines Kunden gehalten wird, und fragt dazu die Hörer des Hakens der Pakete oben.',
			],
			'/files/folder-allowed' => [
				'en_US' => 'Answers for Files whether a member may know of a folder: one that no project opens or that is being closed is not listed, read or uploaded into; a pending gate step keeps uploads and mails out.',
				'de_DE' => 'Antwortet für Dateien, ob ein Mitglied einen Ordner kennen darf: Einer ohne Projekt oder in Schließung wird nicht gelistet, gelesen oder beschickt; ein offener Schritt hält Uploads und Mails zurück.',
			],
			'/crm/files/rows' => [
				'en_US' => 'Asked once for the whole list of files a screen draws; a package answers with a small value for each file it adds something to.',
				'de_DE' => 'Wird einmal für die ganze Liste gefragt, die ein Bildschirm zeichnet; ein Paket antwortet mit einem kleinen Wert für jede Datei, der es etwas hinzufügt.',
			],
			'/crm-files/page' => [
				'en_US' => 'Asked for the page of the portal a link for a customer to a file leads to.',
				'de_DE' => 'Wird nach der Seite des Portals gefragt, zu der ein Link für einen Kunden zu einer Datei führt.',
			],
			'/crm-files/player' => [
				'en_US' => 'Asked for the player of a file: html (at most 64 KiB) replaces the player of the browser, after (at most 2 MiB) stands under it; one over its bound is left out.',
				'de_DE' => 'Fragt nach dem Player einer Datei: html (höchstens 64 KiB) ersetzt den Player des Browsers, after (höchstens 2 MiB) steht darunter; was die Grenze überschreitet, entfällt.',
			],
			'/files/granted' => [
				'en_US' => 'Gives a guest of a project that is released to the client of the account read access to the visible final files of the project\'s folder; entered only while the portal is on.',
				'de_DE' => 'Gibt einem Gast eines Projekts, das dem Kunden des Kontos freigegeben ist, Lesezugriff auf die sichtbaren Final-Dateien im Ordner des Projekts; nur eingetragen, solange das Portal an ist.',
			],
			'/files/allowed' => [
				'en_US' => 'Narrows what a member of a client has: files are only played without the download of the project, and with the portal on nothing is given to a group whose client has a step of the gate pending.',
				'de_DE' => 'Engt ein, was ein Mitglied eines Kunden hat: ohne Download des Projekts nur Abspielen, und bei laufendem Portal gibt es nichts, solange ein Schritt der Schranke des Kunden offen ist.',
			],
			'/files/opened' => [
				'en_US' => 'Gives an account at the workbench with the permission of the CRM and not that of Files the bytes of the files of the clients, as the owner has them: what the CRM shows it, and no other file.',
				'de_DE' => 'Gibt einem Konto der Workbench mit dem Recht des CRM und ohne das von Dateien die Bytes der Dateien der Kunden, wie der Inhaber sie hat: was das CRM ihm zeigt, und keine andere Datei.',
			],
			'/crm/project/added, /crm/project/removed, /crm/client/added' => [
				'en_US' => 'Makes the folder of a project or the upload folder of a client where the form asks for it, and takes the rows of a project that is gone, with its folder where that is empty.',
				'de_DE' => 'Legt den Ordner eines Projekts oder den Upload-Ordner eines Kunden an, wo das Formular es verlangt, und nimmt die Zeilen eines gelöschten Projekts, mit seinem Ordner, wenn der leer ist.',
			],
			'/crm/project/figures, /crm/overview, /crm/client/holds' => [
				'en_US' => 'Adds the files, folder and download to the project rows, the room the files take and what is to hand over to the first screen, and holds a client back while the index cannot be read.',
				'de_DE' => 'Fügt den Projektzeilen Dateien, Ordner und Download hinzu, der ersten Seite Platz und Übergabebedarf, und hält einen Kunden zurück, solange sich der Index nicht lesen lässt.',
			],
			'/crm-documents/released' => [
				'en_US' => 'Prepared and heard only where crm-documents is on: it fires the hook nowhere yet; a released document will open the download of its project in the same transaction.',
				'de_DE' => 'Vorbereitet, nur gehört, wo crm-documents an ist: Es feuert den Haken noch nirgends; ein freigegebener Beleg wird den Download seines Projekts in derselben Transaktion öffnen.',
			],
		],
		'install' => [
			'install/manifest.php' => [
				'en_US' => 'The route and the page of the uploads with their parts and the texts of the package in both languages, add-only; they are used only while the portal is on.',
				'de_DE' => 'Die Route und die Seite der Uploads mit ihren Teilen und die Texte des Pakets in beiden Sprachen, nur ergänzend; sie werden nur gebraucht, solange das Portal an ist.',
			],
			'install/elements/privacy.php' => [
				'en_US' => 'The section of the privacy policy that says what the package keeps and who sees it, add-only; a starting point and no legal advice.',
				'de_DE' => 'Der Abschnitt der Datenschutzerklärung, der sagt, was das Paket hält und wer es sieht, nur ergänzend; ein Ausgangspunkt und keine Rechtsberatung.',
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
