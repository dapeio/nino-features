<?php
// The class is not declared here: features/Files/ can only serve \Nino\Modules\Files
return [
	'key'					=> 'files',
	'name'				=> [ 'en_US' => 'Files', 'de_DE' => 'Dateien' ],
	'description'	=> [
		'en_US' => 'Files gives each group of the Members feature its own folders. The owner adds files in the panel; a member sees the folders of their group, downloads what is visible to them and, where a folder allows it, uploads in chunks. The file browser and the upload form are components, the website\'s server delivers each file, and an email tells a group about new files.',
		'de_DE' => 'Dateien gibt jeder Gruppe des Features Mitglieder eigene Ordner. Der Inhaber legt im Panel Dateien hinein; ein Mitglied sieht die Ordner seiner Gruppe, lädt herunter, was für es sichtbar ist, und lädt – wo ein Ordner es erlaubt – in Teilen hoch. Dateibrowser und Upload-Formular sind Komponenten, jede Datei liefert der Server der Website aus, und eine E-Mail informiert eine Gruppe über neue Dateien.',
	],
	// What the Description tab shows: all six sections, the empty ones too
	'manual'			=> [
		'shortcodes' => [
			'[files-browser]' => [
				'en_US' => 'The folders of the signed-in member\'s group, each with the files visible to them: name as a link, size, day and a download link; nothing is shown for visitors.',
				'de_DE' => 'Die Ordner der Gruppe des angemeldeten Mitglieds, jeweils mit den für es sichtbaren Dateien: Name als Link, Größe, Tag und ein Link zum Herunterladen; für Besucher wird nichts angezeigt.',
			],
			'[files-browser downloads="0"]' => [
				'en_US' => 'Without the download link next to the name; the name still links to the file.',
				'de_DE' => 'Ohne den Link zum Herunterladen neben dem Namen; der Name bleibt trotzdem ein Link zur Datei.',
			],
			'[files-upload]' => [
				'en_US' => 'The upload form for a member whose group has an upload folder: a file field, a button and a progress list; nothing is shown for visitors or for groups without an upload folder.',
				'de_DE' => 'Das Upload-Formular für ein Mitglied, dessen Gruppe einen Upload-Ordner hat: ein Dateifeld, ein Button und eine Fortschrittsliste; für Besucher und Gruppen ohne Upload-Ordner wird nichts angezeigt.',
			],
			'[files-upload multiple="0"]' => [
				'en_US' => 'One file at a time: the script doesn\'t let a member choose several at once, and without the script the form takes only one anyway.',
				'de_DE' => 'Eine Datei nach der anderen: Mit dem Skript kann ein Mitglied nicht mehrere auf einmal auswählen, und ohne Skript nimmt das Formular ohnehin nur eine.',
			],
		],
		'markup' => [
			'Tokens: files-browser' => [
				'en_US' => 'The tokens of files-browser: space, radius.',
				'de_DE' => 'Die Tokens von files-browser: space, radius.',
			],
			'Tokens: files-upload' => [
				'en_US' => 'The tokens of files-upload: space, radius.',
				'de_DE' => 'Die Tokens von files-upload: space, radius.',
			],
			'.files-browser, .files-upload' => [
				'en_US' => 'The classes of the two components, with -folder, -title, -list, -row, -link, -size, -date and -download for the browser and -label, -input, -hint, -state, -list and -button for the form.',
				'de_DE' => 'Die Klassen der beiden Komponenten, mit -folder, -title, -list, -row, -link, -size, -date und -download für den Browser und -label, -input, -hint, -state, -list und -button für das Formular.',
			],
			'data-files-id, data-files-mime' => [
				'en_US' => 'On a row of the browser: the ID and MIME type of its file, for features and scripts that build on it.',
				'de_DE' => 'An einer Zeile des Browsers: ID und MIME-Typ ihrer Datei, für Features und Skripte, die darauf aufbauen.',
			],
			'data-files-chunk, data-files-max' => [
				'en_US' => 'On the form: the chunk size of an upload and the largest file size in bytes, read by files.js; if the web server accepts less, the script halves the chunk.',
				'de_DE' => 'Am Formular: die Größe eines Upload-Teils und der größten Datei in Byte, die files.js ausliest; nimmt der Webserver weniger an, halbiert das Skript die Teile.',
			],
			'Title.03.ext' => [
				'en_US' => 'A name with a version: the title, a dot, one to three digits, a dot and the extension; files in a folder with the same title and extension are versions of one title.',
				'de_DE' => 'Ein Name mit Version: der Titel, ein Punkt, ein bis drei Ziffern, ein Punkt und die Endung; Dateien eines Ordners mit gleichem Titel und gleicher Endung sind Versionen eines Titels.',
			],
			'Files::version( $name )' => [
				'en_US' => 'Reads the title and version from a name, without looking anything up; a name without a version is a title of its own.',
				'de_DE' => 'Liest aus einem Namen Titel und Version, ohne etwas nachzuschlagen; ein Name ohne Version ist ein eigener Titel.',
			],
			'Files::grouped( $files )' => [
				'en_US' => 'Groups the files of a folder as titles with their versions: versions from the highest number down, titles by the day of the version they show.',
				'de_DE' => 'Fasst die Dateien eines Ordners als Titel mit ihren Versionen zusammen: die Versionen von der höchsten Nummer abwärts, die Titel nach dem Tag der angezeigten Version.',
			],
		],
		'routes' => [
			'GET /.files/<id>' => [
				'en_US' => 'A file, for members of its folder\'s group if it is visible, for the member who uploaded it, and for the owner in the workbench; the kernel streams it, including ranges.',
				'de_DE' => 'Eine Datei, für Mitglieder der Gruppe ihres Ordners, wenn sie sichtbar ist, für das Mitglied, das sie hochgeladen hat, und für den Inhaber in der Workbench; der Kernel streamt sie, auch mit Ranges.',
			],
			'GET /.files/<id> (everybody else)' => [
				'en_US' => 'A visitor, a member of another group, a deactivated account and an unknown ID all get the same 404 with a plain body; a file removed from the server is a 410 for those allowed to see it.',
				'de_DE' => 'Besucher, Mitglied einer anderen Gruppe, deaktiviertes Konto und unbekannte ID bekommen alle dieselbe 404 mit schlichtem Text; eine vom Server entfernte Datei ist für Berechtigte eine 410.',
			],
			'GET /.files/<id>?download=1' => [
				'en_US' => 'Always downloadable under the cleaned name; otherwise shown in the browser only for audio, video, images and PDF, never for anything a browser runs, with nosniff and no cache except the browser\'s own.',
				'de_DE' => 'Immer unter dem bereinigten Namen herunterladbar; im Browser angezeigt nur Audio, Video, Bilder und PDF, nie etwas, das ein Browser ausführt, mit nosniff und ohne Cache außer dem des Browsers.',
			],
			'POST /.files/upload' => [
				'en_US' => 'One chunk of a member\'s upload with the form token: from a signed-in member of the upload folder\'s group, chunks in order, the last one assembles the file; refusals are files_* codes.',
				'de_DE' => 'Ein Teil des Uploads eines angemeldeten Mitglieds der Gruppe des Upload-Ordners, mit dem Token des Formulars; die Teile kommen der Reihe nach, der letzte setzt die Datei zusammen, Fehler: files_*.',
			],
			'POST /.files/upload (a plain form)' => [
				'en_US' => 'The same request without the script: one chunk that is the whole file, answered with a redirect to the form\'s page with ?files=sent or ?files=<code>.',
				'de_DE' => 'Dieselbe Anfrage ohne Skript: ein einziger Teil mit der ganzen Datei, beantwortet mit einer Weiterleitung auf die Seite des Formulars mit ?files=sent oder ?files=<Code>.',
			],
		],
		'panel' => [
			'Files' => [
				'en_US' => 'The folders of all groups as a table filtered by group, with dialogs to create a folder, rename it, set it as its group\'s upload folder and delete it.',
				'de_DE' => 'Die Ordner aller Gruppen als Tabelle, nach Gruppe gefiltert, mit Dialogen, um einen Ordner anzulegen, umzubenennen, als Upload-Ordner seiner Gruppe festzulegen und zu löschen.',
			],
			'Folder' => [
				'en_US' => 'A folder in its own view: its files as a table with selection, the upload in chunks, and a download link for each file.',
				'de_DE' => 'Ein Ordner als eigene Ansicht: seine Dateien als Tabelle mit Auswahl, der Upload in Teilen und für jede Datei ein Link zum Herunterladen.',
			],
			'Files of a folder' => [
				'en_US' => 'Show to members or hide, move to another folder of the group, remove from the server (the row stays, with the day of removal), or delete; for one file or a selection.',
				'de_DE' => 'Für Mitglieder anzeigen oder verbergen, in einen anderen Ordner der Gruppe verschieben, vom Server entfernen (die Zeile bleibt, mit dem Tag der Entfernung) oder löschen; einzeln oder für eine Auswahl.',
			],
			'The upload and its limits' => [
				'en_US' => 'A file is split into chunks of the "Size of a chunk" setting, never larger than PHP and the web server accept in one request; the largest file is set by "Largest file".',
				'de_DE' => 'Eine Datei wird in Teile der Größe aus der Einstellung „Größe eines Teils“ aufgeteilt, nie größer, als PHP und der Webserver in einer Anfrage annehmen; die größte Datei legt „Größte Datei“ fest.',
			],
			'The quota and unfinished uploads' => [
				'en_US' => 'A file being uploaded takes up its declared size in the quota until it is complete or no chunk has arrived for 15 minutes.',
				'de_DE' => 'Eine Datei, die gerade hochgeladen wird, belegt ihre angegebene Größe im Kontingent, bis sie fertig ist oder 15 Minuten lang kein Teil ankam.',
			],
			'The mail to the owner about an upload' => [
				'en_US' => 'With "Mail the owner" turned on, a member\'s upload queues one email to the contact address in the kernel\'s outbox, which delivers it after the response.',
				'de_DE' => 'Ist „Inhaber benachrichtigen“ eingeschaltet, legt der Upload eines Mitglieds eine E-Mail an die Kontaktadresse in den Postausgang des Kernels, der sie nach der Antwort zustellt.',
			],
			'The mail to the group: the page it links' => [
				'en_US' => 'The actions files/upload, files/save and files/notify use the field page, a path of this site, as the page the email to the group links to; otherwise it links to the page members land on.',
				'de_DE' => 'Die Aktionen files/upload, files/save und files/notify verwenden das Feld page, einen Pfad der Website, als Ziel des Links in der E-Mail an die Gruppe; sonst führt er zur Startseite der Mitglieder.',
			],
			'The mail to the group: one mail for an upload' => [
				'en_US' => 'The files of one upload are added with notify false, and the action files/notify tells the group about all of them in one email; ids is a list of at most 200 files of one folder.',
				'de_DE' => 'Die Dateien eines Uploads werden mit notify false hinzugefügt, und die Aktion files/notify informiert die Gruppe über alle in einer E-Mail; ids ist eine Liste von höchstens 200 Dateien eines Ordners.',
			],
		],
		'callbacks' => [
			'/files/upload' => [
				'en_US' => 'Fired when a member\'s upload is complete, with the entry of the file: id, folder, name, ext, size, mime, sha256, by (kind and id), visible, final and created.',
				'de_DE' => 'Wird ausgelöst, wenn der Upload eines Mitglieds vollständig ist, mit dem Eintrag der Datei: id, folder, name, ext, size, mime, sha256, by (kind und id), visible, final und created.',
			],
			'/files/add' => [
				'en_US' => 'Fired when the owner\'s upload in the panel is complete, with the same entry as the argument.',
				'de_DE' => 'Wird ausgelöst, wenn der Upload des Inhabers im Panel vollständig ist, mit demselben Eintrag als Argument.',
			],
			'/files/delete' => [
				'en_US' => 'Fired when a file is deleted, and for each file of a folder deleted with its files, with the entry as it was.',
				'de_DE' => 'Wird ausgelöst, wenn eine Datei gelöscht wird, und für jede Datei eines Ordners, der mit seinen Dateien gelöscht wird, mit dem Eintrag, wie er war.',
			],
			'/files/granted' => [
				'en_US' => 'Called by allowed() when its rule denies a visible file, with file, member, download, listing and granted; a callback that sets granted to true gives that member read access.',
				'de_DE' => 'Wird von allowed() aufgerufen, wenn die Regel eine sichtbare Datei verweigert, mit file, member, download, listing und granted; ein Callback, der granted auf true setzt, gibt dem Mitglied Lesezugriff.',
			],
			'/files/allowed' => [
				'en_US' => 'Called by allowed() when the rule would allow access, with file, member, download and allowed; a callback may set allowed to false to withhold the file, but can never grant one.',
				'de_DE' => 'Wird von allowed() aufgerufen, wenn die Regel den Zugriff erlauben würde, mit file, member, download und allowed; ein Callback darf allowed auf false setzen, aber nie eine Datei freigeben.',
			],
			'/files/opened' => [
				'en_US' => 'Called by the route when the rule and the panel permission both deny a file, with file, download and opened; a callback that sets opened to true gives the workbench account the file.',
				'de_DE' => 'Wird von der Route aufgerufen, wenn Regel und Recht des Panels eine Datei verweigern, mit file, download und opened; ein Callback, der opened auf true setzt, gibt dem Konto in der Workbench die Datei.',
			],
			'/files/folder-allowed' => [
				'en_US' => 'Called for every folder a member would see or write into, with group, folder, member, purpose and allowed; a callback that sets allowed to false makes the folder behave as if it didn\'t exist.',
				'de_DE' => 'Wird für jeden Ordner aufgerufen, den ein Mitglied sehen oder in den es hochladen würde, mit group, folder, member, purpose und allowed; setzt ein Callback allowed auf false, fehlt der Ordner.',
			],
			'/files/held' => [
				'en_US' => 'Called inside the write of a delete, remove, move, rename, write or folder change, with op, file, folder, to, name, held and why; held true stops it, and why is the message shown.',
				'de_DE' => 'Wird im Schreibvorgang vor Löschen, Entfernen, Verschieben, Umbenennen, Überschreiben und Ordneränderungen aufgerufen, mit op, file, folder, to, name, held, why; held true stoppt, why ist die Meldung.',
			],
			'/members/removed' => [
				'en_US' => 'Listened to for every account Members deletes: its uploads stay in their folders, and their sender becomes a member without an ID.',
				'de_DE' => 'Wird für jedes Konto ausgelöst, das Mitglieder löscht: Seine Uploads bleiben in ihren Ordnern, und als Absender steht dann ein Mitglied ohne ID.',
			],
			'/nino/admin/restore' => [
				'en_US' => 'A restore keeps the index from the backup; a file whose content isn\'t on the server is shown as removed, as is anything the live index has removed since.',
				'de_DE' => 'Eine Wiederherstellung übernimmt den Index aus dem Backup; eine Datei, deren Inhalt nicht auf dem Server liegt, wird als entfernt angezeigt, ebenso alles, was der aktuelle Index seitdem entfernt hat.',
			],
			'For other features: \Nino\Modules\Files, read' => [
				'en_US' => 'Read: folders, files, file, path, allowed, folderAllowed, url, version, grouped, disposition, veto and indexState.',
				'de_DE' => 'Lesen: folders, files, file, path, allowed, folderAllowed, url, version, grouped, disposition, veto und indexState.',
			],
			'For other features: \Nino\Modules\Files, tell' => [
				'en_US' => 'Tell: page, notifyOwner and notifyMembers.',
				'de_DE' => 'Melden: page, notifyOwner und notifyMembers.',
			],
			'For other features: \Nino\Modules\Files, the owner\'s operations' => [
				'en_US' => 'The owner\'s operations: overview, createFolder, renameFolder, moveFolder, markFolder, deleteFolder, upload, change and notify.',
				'de_DE' => 'Die Operationen des Inhabers: overview, createFolder, renameFolder, moveFolder, markFolder, deleteFolder, upload, change und notify.',
			],
			'For other features: \Nino\Modules\Files, the owner\'s file operations' => [
				'en_US' => 'The owner\'s file operations: deleteFile, removeFile, moveFile, copyFile, renameFile, writeFile and createTextFile; dropParts and forgetSender, which ask no one.',
				'de_DE' => 'Die Dateioperationen des Inhabers: deleteFile, removeFile, moveFile, copyFile, renameFile, writeFile und createTextFile; dropParts und forgetSender, die niemanden fragen.',
			],
			'For other features: the owner\'s operations check for themselves' => [
				'en_US' => 'Each checks the panel permission itself and validates its inputs; the panel\'s actions are built from them.',
				'de_DE' => 'Jede prüft das Recht des Panels selbst und prüft ihre Eingaben; die Aktionen des Panels bestehen aus ihnen.',
			],
			'For other features: the kernel\'s methods' => [
				'en_US' => 'init, adminPanels, doShortcodeMailHead, the callbacks and the two components belong to the kernel and are not an interface.',
				'de_DE' => 'init, adminPanels, doShortcodeMailHead, die Callbacks und die beiden Komponenten gehören dem Kernel und sind keine Schnittstelle.',
			],
			'For other features: \Nino\Modules\Files\Store, data' => [
				'en_US' => 'The data layer asks no permission and no listener: parse, read, state, folders, folder, files, file, bytes, path, addFolder, renameFolder, moveFolder, markUpload, deleteFolder and wipeGroups.',
				'de_DE' => 'Die Datenschicht prüft keine Rechte und fragt keine Listener: parse, read, state, folders, folder, files, file, bytes, path, addFolder, renameFolder, moveFolder, markUpload, deleteFolder, wipeGroups.',
			],
			'For other features: \Nino\Modules\Files\Store, files' => [
				'en_US' => 'The files of the data layer: addFile, createText, changeFile, moveFile, copyFile, writeBytes, renameFile, deleteFile, removeBytes, forgetSender, reserve and reservation.',
				'de_DE' => 'Die Dateien der Datenschicht: addFile, createText, changeFile, moveFile, copyFile, writeBytes, renameFile, deleteFile, removeBytes, forgetSender, reserve und reservation.',
			],
			'For other features: \Nino\Modules\Files\Store, rules' => [
				'en_US' => 'The rules of the data layer: used, held, types, cleanName, cleanFolder, sniff, inline, chunkBytes, clamp, maxBytes, quotaBytes, size, sweep, dropParts and dropPartsOf.',
				'de_DE' => 'Die Regeln der Datenschicht: used, held, types, cleanName, cleanFolder, sniff, inline, chunkBytes, clamp, maxBytes, quotaBytes, size, sweep, dropParts und dropPartsOf.',
			],
		],
		'install' => [
			'text/<locale>.php' => [
				'en_US' => 'Its texts are added to the Texts panel: size units, the form\'s messages and upload refusals, the script\'s texts and the two emails.',
				'de_DE' => 'Seine Texte kommen ins Panel „Texte“: die Größeneinheiten, die Meldungen des Formulars und die Ablehnungen eines Uploads, die Texte des Skripts und die beiden E-Mails.',
			],
			'blocks/files-library/' => [
				'en_US' => 'A block: a headline, a line of text, the files of the member\'s group and the upload form.',
				'de_DE' => 'Ein Block: eine Überschrift, eine Zeile Text, die Dateien der Gruppe des Mitglieds und das Formular zum Hochladen.',
			],
			'/data/files.php' => [
				'en_US' => 'The index of folders and files, included in the daily backup; the format is a plain PHP file.',
				'de_DE' => 'Der Index der Ordner und Dateien, im täglichen Backup enthalten; das Format ist eine einfache PHP-Datei.',
			],
			'/data/files/' => [
				'en_US' => 'The content of the files, one file per ID; the daily backup leaves them out, so the operator backs up data/files with the server.',
				'de_DE' => 'Der Inhalt der Dateien, eine Datei je ID; das tägliche Backup lässt sie aus; die Dateien unter data/files sichert der Betreiber mit dem Server.',
			],
			'elements/privacy.php' => [
				'en_US' => 'Includes its section of the privacy policy for the Legal module, as a starting point, not legal advice.',
				'de_DE' => 'Bringt seinen Abschnitt der Datenschutzerklärung für das Modul Legal mit, als Ausgangspunkt, nicht als Rechtsberatung.',
			],
		],
	],
	'category'		=> 'content',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'php'					=> [ 'ext' => [ 'fileinfo' ] ],
	'requires'		=> [ 'members', 'basis' ],
	// The index only. The daily backup of the kernel reads its whole archive into memory, so the bytes of the files (up to the setting maxSize each) stay out of it and the operator saves /data/files
	// with the server; the counter of the chunk requests (the folder .counters/files-tries) is an hour long and stays out as well
	'data'				=> [ '/data/files.php' ],
	'answers'		=> [ '/nino/admin/restore' ],
	'assets'			=> [ '/features/Files/assets/files.js' ],
	'settings'		=> [
		'types' => [
			'type'	=> 'lines',
			'label'	=> [ 'en_US' => 'File types', 'de_DE' => 'Dateitypen' ],
			'hint'	=> [
				'en_US' => 'The extensions that may be uploaded, one per line, without the dot, in lower case. Only extensions the feature knows are accepted, and a file\'s content has to match its extension: jpg jpeg png gif webp pdf docx xlsx pptx odt ods odp txt md csv zip mp3 wav flac aiff aif m4a ogg opus aac mp4 m4v mov webm.',
				'de_DE' => 'Die Endungen, die hochgeladen werden dürfen, eine pro Zeile, ohne Punkt, kleingeschrieben. Angenommen werden nur Endungen, die das Feature kennt, und der Inhalt einer Datei muss zu ihrer Endung passen: jpg jpeg png gif webp pdf docx xlsx pptx odt ods odp txt md csv zip mp3 wav flac aiff aif m4a ogg opus aac mp4 m4v mov webm.',
			],
			'default'	=> [ 'jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'txt', 'md', 'csv', 'zip', 'mp3', 'wav', 'm4a', 'ogg', 'mp4', 'webm', 'mov' ],
		],
		'maxSize' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Largest file', 'de_DE' => 'Größte Datei' ],
			'hint'		=> [
				'en_US' => 'How large one file may be, in megabytes. Files are split into chunks, so the server\'s maximum upload size doesn\'t limit them.',
				'de_DE' => 'Wie groß eine Datei sein darf, in Megabyte. Dateien werden in Teilen hochgeladen, die maximale Upload-Größe des Servers begrenzt sie also nicht.',
			],
			'min'			=> 1,
			'max'			=> 4096,
			'unit'		=> 'megabytes',
			'default'	=> 500,
		],
		'chunk' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Size of a chunk', 'de_DE' => 'Größe eines Teils' ],
			'hint'		=> [
				'en_US' => 'How much of a file one request carries, in megabytes. It has to stay below the server\'s upload_max_filesize and post_max_size, which the panel shows; a larger value is capped below them. PHP can\'t see a lower web server limit (client_max_body_size in nginx, LimitRequestBody in Apache, a proxy of the host): the upload detects it and halves its chunks when the server answers 413. Each halving doubles the requests, which count against the hourly limit.',
				'de_DE' => 'Wie viel von einer Datei eine Anfrage überträgt, in Megabyte. Der Wert muss unter upload_max_filesize und post_max_size des Servers bleiben, die das Panel anzeigt; ein größerer Wert wird darauf begrenzt. Ein niedrigeres Limit des Webservers (client_max_body_size bei nginx, LimitRequestBody bei Apache, ein Proxy des Hosters) sieht PHP nicht: Der Upload erkennt es selbst und halbiert seine Teile, wenn der Server mit 413 antwortet. Jede Halbierung verdoppelt die Anfragen, die auf das Limit pro Stunde zählen.',
			],
			'min'			=> 1,
			'max'			=> 32,
			'unit'		=> 'megabytes',
			'default'	=> 4,
		],
		'quota' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Quota per group', 'de_DE' => 'Kontingent je Gruppe' ],
			'hint'		=> [
				'en_US' => 'How much space the files of one group may take up together, in megabytes. 0 means no limit.',
				'de_DE' => 'Wie viel die Dateien einer Gruppe zusammen belegen dürfen, in Megabyte. 0 heißt unbegrenzt.',
			],
			'min'			=> 0,
			'max'			=> 100000,
			'unit'		=> 'megabytes',
			'default'	=> 0,
		],
		'attempts' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Requests', 'de_DE' => 'Anfragen' ],
			'hint'		=> [
				'en_US' => 'How many chunk requests one visitor may send per hour before uploads are refused for the rest of the hour. The visitor\'s address is counted as a hash. Set it so a file of the largest size, in chunks of the size above, fits within this number.',
				'de_DE' => 'Wie viele Anfragen mit Teilen ein Besucher pro Stunde senden darf, bevor Uploads für den Rest der Stunde abgelehnt werden. Die Adresse des Besuchers wird als Hash gezählt. Stell den Wert so ein, dass eine Datei der größten Größe in Teilen der oben eingestellten Größe hineinpasst.',
			],
			'min'			=> 1,
			'max'			=> 1000,
			'unit'		=> 'per-hour',
			'default'	=> 300,
		],
		'notifyMembers' => [
			'type'		=> 'bool',
			'label'		=> [ 'en_US' => 'Mail the group', 'de_DE' => 'Gruppe benachrichtigen' ],
			'hint'		=> [
				'en_US' => 'Email every active member of a group when the owner uploads a visible file or makes one visible. The files of one request in the panel go out as one email.',
				'de_DE' => 'Jedes aktive Mitglied einer Gruppe bekommt eine E-Mail, wenn der Inhaber eine sichtbare Datei hochlädt oder eine Datei sichtbar macht. Die Dateien einer Anfrage im Panel kommen in einer E-Mail.',
			],
			'default'	=> false,
		],
		'notifyOwner' => [
			'type'		=> 'bool',
			'label'		=> [ 'en_US' => 'Mail the owner', 'de_DE' => 'Inhaber benachrichtigen' ],
			'hint'		=> [
				'en_US' => 'Email the website\'s contact address when a member uploads a file: one email per upload, sent after the member has received the response.',
				'de_DE' => 'Die Kontaktadresse der Website bekommt eine E-Mail, wenn ein Mitglied eine Datei hochlädt: eine E-Mail je Upload, gesendet, nachdem das Mitglied die Antwort erhalten hat.',
			],
			'default'	=> false,
		],
	],
];
