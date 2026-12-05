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
		'shortcodes' => [],
		'markup' => [],
		'routes' => [
			'/crm/files.zip' => [
				'en_US' => 'The files that ?ids= names, as one ZIP of the folders of the clients, for the owner with the permissions of the CRM and of Files; the ZIP lives for the length of the request.',
				'de_DE' => 'Die Dateien, die ?ids= nennt, als ein ZIP der Ordner der Kunden, für den Inhaber mit den Rechten des CRM und der Dateien; das ZIP lebt so lange wie die Anfrage.',
			],
			'/crm/uploads.zip' => [
				'en_US' => 'The files of the upload folders that ?ids= names, as one ZIP, for the owner with the permissions of the CRM and of Files.',
				'de_DE' => 'Die Dateien der Upload-Ordner, die ?ids= nennt, als ein ZIP, für den Inhaber mit den Rechten des CRM und der Dateien.',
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
				'en_US' => 'Answers for Files whether a member may know of a folder: a folder that no project of the client opens, or that is being closed, is not listed, not read, not uploaded into and not mailed about.',
				'de_DE' => 'Antwortet für Dateien, ob ein Mitglied von einem Ordner wissen darf: Ein Ordner, den kein Projekt des Kunden öffnet oder der geschlossen wird, wird nicht gelistet, gelesen, beschickt oder erwähnt.',
			],
			'/crm/files/rows' => [
				'en_US' => 'Asked once for the whole list of files a screen draws; a package answers with a small value for each file it adds something to.',
				'de_DE' => 'Wird einmal für die ganze Liste gefragt, die ein Bildschirm zeichnet; ein Paket antwortet mit einem kleinen Wert für jede Datei, der es etwas hinzufügt.',
			],
			'/crm-files/page' => [
				'en_US' => 'Asked for the page of the portal a link for a customer to a file leads to.',
				'de_DE' => 'Wird nach der Seite des Portals gefragt, zu der ein Link für einen Kunden zu einer Datei führt.',
			],
			'/files/allowed' => [
				'en_US' => 'Narrows what a member of a client has: without the download of the project the files are played and shown but not saved, and a project whose offer waits for the order gives no file.',
				'de_DE' => 'Engt ein, was ein Mitglied eines Kunden hat: ohne Download des Projekts werden Dateien nur abgespielt und gezeigt, und ein Projekt, dessen Angebot auf die Bestellung wartet, gibt keine Datei.',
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
