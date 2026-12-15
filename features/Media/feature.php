<?php
// features/Media/feature.php - what the Features panel reads. The class is
// not declared here: features/Media/ can only ever serve
// \Nino\Modules\Media.
return [
	'key'					=> 'media',
	'name'				=> [ 'en_US' => 'Media', 'de_DE' => 'Medien' ],
	'description'	=> [
		'en_US' => 'Media keeps files that every visitor may load: price lists, menus, statutes, and later sound and film. The files lie in folders, are uploaded in the workbench, and each has an address of its own that a button or a link can take. A component shows the files of a folder as a list on a page. Documents open or are saved by what they are, and nothing a browser could run is ever accepted.',
		'de_DE' => 'Medien verwaltet Dateien, die jeder Besucher laden darf, etwa Preislisten, Speisekarten oder Satzungen, später auch Ton und Film. Die Dateien liegen in Ordnern, werden in der Workbench hochgeladen und haben je eine eigene Adresse, die ein Button oder Link verwenden kann. Eine Komponente zeigt die Dateien eines Ordners als Liste auf einer Seite. Dokumente werden je nach Art geöffnet oder gespeichert, und nichts, was ein Browser ausführen könnte, wird angenommen.',
	],
	'manual'			=> [
		'shortcodes' => [
			'[downloads folder="forms"]' => [
				'en_US' => 'Lists the files of a folder as links, each with its title in the language of the page; with no folder chosen, or a folder that is gone or has no file, it draws nothing.',
				'de_DE' => 'Listet die Dateien eines Ordners als Links auf, jede mit ihrem Titel in der Sprache der Seite; ohne gewählten, mit gelöschtem oder leerem Ordner wird nichts angezeigt.',
			],
			'[downloads meta="0"]' => [
				'en_US' => 'Leaves out the kind and the size behind each title, which stand there by default as in PDF, 240 KB.',
				'de_DE' => 'Lässt Art und Größe hinter jedem Titel weg, die standardmäßig dort stehen, etwa PDF, 240 KB.',
			],
			'[audio file="0cf45840a2eb"]' => [
				'en_US' => 'Plays a sound file of the panel with the controls of the browser; with no file chosen, or a file that is gone, it draws nothing, and it never starts by itself.',
				'de_DE' => 'Spielt eine Tondatei aus dem Panel mit den Bedienelementen des Browsers ab und startet nie von selbst; ohne gewählte oder bei fehlender Datei wird nichts angezeigt.',
			],
			'[audio title="Interview"]' => [
				'en_US' => 'Writes the title above the player; left empty it is the title of the file in the language of the page, else its file name.',
				'de_DE' => 'Schreibt den Titel über den Spieler; ohne Eintrag ist es der Titel der Datei in der Sprache der Seite, sonst ihr Dateiname.',
			],
			'[audio link="1"]' => [
				'en_US' => 'Adds a link below the player with which a visitor saves the file.',
				'de_DE' => 'Fügt unter dem Spieler einen Link hinzu, mit dem Besucher die Datei speichern.',
			],
		],
		'markup' => [
			'class="downloads"' => [
				'en_US' => 'This is what the component writes: a list with one row for each file, its link, and its kind and size; it has no script.',
				'de_DE' => 'Das schreibt die Komponente: eine Liste mit einer Zeile je Datei, ihrem Link sowie Art und Größe; sie hat kein Skript.',
			],
			'class="audio"' => [
				'en_US' => 'This is what the component writes: a figure with the player of the browser, its title and, on request, a link to save the file; it has no script.',
				'de_DE' => 'Das schreibt die Komponente: eine Figur mit dem Spieler des Browsers, seinem Titel und auf Wunsch einem Link zum Speichern der Datei; sie hat kein Skript.',
			],
		],
		'routes' => [
			'GET /.media/<id>/<name>' => [
				'en_US' => 'A file for every visitor: pdf, sound and film open in the browser, everything else and every address with ?download=1 is saved; the kernel streams it, including ranges.',
				'de_DE' => 'Eine Datei für jeden Besucher: pdf, Ton und Film öffnen sich im Browser, alles andere und jede Adresse mit ?download=1 wird gespeichert; der Kernel streamt sie, auch mit Ranges.',
			],
			'GET /.media/<id>/<name> (anything else)' => [
				'en_US' => 'An unknown id, a name that is not the stored one and a file whose bytes are gone all get the 404 page of the website; the page cache and the statistics skip the address.',
				'de_DE' => 'Eine unbekannte ID, ein Name, der nicht der gespeicherte ist, und eine Datei ohne Inhalt bekommen alle die 404-Seite der Webseite; Seitencache und Statistik überspringen die Adresse.',
			],
		],
		'panel' => [
			'Media' => [
				'en_US' => 'Folders and their files: folders are made, renamed, ordered and deleted; files are uploaded one by one, replaced, renamed, titled per language, moved, ordered, deleted and copied by address.',
				'de_DE' => 'Ordner und ihre Dateien: Ordner anlegen, umbenennen, sortieren, löschen; Dateien einzeln hochladen, ersetzen, umbenennen, je Sprache betiteln, verschieben, sortieren, löschen, Adresse kopieren.',
			],
			'Tokens: media' => [
				'en_US' => 'The tokens of media: downloads.gap, downloads.size, audio.gap.',
				'de_DE' => 'Die Tokens von media: downloads.gap, downloads.size, audio.gap.',
			],
			'Media: uploads' => [
				'en_US' => 'Takes documents, sound and film of the allowed types, checked by their content; the types and the largest file stand over the field before a file is chosen; at most 50 folders, 200 files in a folder.',
				'de_DE' => 'Nimmt Dokumente, Ton und Film der erlaubten Typen an, geprüft am Inhalt; Typen und größte Datei stehen vor der Auswahl am Feld; höchstens 50 Ordner und 200 Dateien je Ordner.',
			],
		],
		'callbacks' => [],
		'install' => [
			'text/<locale>.php' => [
				'en_US' => 'Puts the sentences of a component with nothing to draw, as the Builder shows them, and the word of the download link of audio into the Text panel.',
				'de_DE' => 'Bringt die Sätze einer Komponente ohne Inhalt, wie der Builder sie zeigt, und das Wort des Download-Links von Audio ins Panel Texte.',
			],
			'blocks/media-downloads/' => [
				'en_US' => 'A block: a headline, a sentence and the list of the files of a folder.',
				'de_DE' => 'Ein Block: eine Überschrift, ein Satz und die Liste der Dateien eines Ordners.',
			],
		],
	],
	// It brings content an editor maintains, which is what puts it with the
	// other content features
	'category'		=> 'content',
	'version'			=> '1.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'basis' ],
	// The index of the folders and files, and the files themselves: the
	// daily backup carries both, and a restore puts both back from the same
	// archive, so it needs no callback
	'data'				=> [ '/data/media.php', '/data/media/' ],
	'settings'		=> [
		'types' => [
			'type'	=> 'lines',
			'label'	=> [ 'en_US' => 'File types', 'de_DE' => 'Dateitypen' ],
			'hint'	=> [
				'en_US' => 'The extensions that may be uploaded, one per line, without the dot, in lower case. Only extensions of this list are accepted, and the content of a file has to match its extension: pdf docx xlsx pptx odt ods odp txt csv zip mp3 m4a ogg opus wav flac aac mp4 m4v webm vtt. Files that are there stay available when an extension is taken off.',
				'de_DE' => 'Die Endungen, die hochgeladen werden dürfen, eine pro Zeile, ohne Punkt, kleingeschrieben. Angenommen werden nur Endungen dieser Liste, und der Inhalt einer Datei muss zu ihrer Endung passen: pdf docx xlsx pptx odt ods odp txt csv zip mp3 m4a ogg opus wav flac aac mp4 m4v webm vtt. Vorhandene Dateien bleiben abrufbar, auch wenn eine Endung aus der Liste genommen wird.',
			],
			'default'	=> [ 'pdf', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'txt', 'csv', 'zip', 'mp3', 'm4a', 'ogg', 'opus', 'wav', 'flac', 'aac', 'mp4', 'm4v', 'webm', 'vtt' ],
		],
		'maxSize' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Largest file', 'de_DE' => 'Größte Datei' ],
			'hint'		=> [
				'en_US' => 'How large one file may be, in megabytes. A file is sent in one request, so the server\'s own limit for an upload (upload_max_filesize and post_max_size) applies as well, and the smaller of the two counts. The panel names it before a file is chosen.',
				'de_DE' => 'Wie groß eine Datei sein darf, in Megabyte. Eine Datei wird in einer einzigen Anfrage gesendet, deshalb gilt zusätzlich die Grenze Deines Servers für Uploads (upload_max_filesize und post_max_size), und die kleinere von beiden zählt. Das Panel nennt sie, bevor Du eine Datei auswählst.',
			],
			'min'			=> 1,
			'max'			=> 4096,
			'unit'		=> 'megabytes',
			'default'	=> 32,
		],
		'quota' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Quota', 'de_DE' => 'Kontingent' ],
			'hint'		=> [
				'en_US' => 'How much space all files together may take up, in megabytes. Every daily backup carries all of them, so the backups take up many times this on the disk.',
				'de_DE' => 'Wie viel Platz alle Dateien zusammen belegen dürfen, in Megabyte. Jedes tägliche Backup enthält alle Dateien, die Backups belegen auf dem Server also ein Vielfaches davon.',
			],
			'min'			=> 1,
			'max'			=> 100000,
			'unit'		=> 'megabytes',
			'default'	=> 250,
		],
		'cache' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Time in the browser cache', 'de_DE' => 'Zeit im Cache des Browsers' ],
			'hint'		=> [
				'en_US' => 'How long a browser may keep a file, in seconds. The server cannot tell a browser that a file has not changed, so a short time makes a replaced file show up soon.',
				'de_DE' => 'Wie lange ein Browser eine Datei behalten darf, in Sekunden. Der Server kann einem Browser nicht sagen, dass eine Datei unverändert ist. Bei einer kurzen Zeit ist eine ersetzte Datei deshalb schnell zu sehen.',
			],
			'min'			=> 0,
			'max'			=> 86400,
			'unit'		=> 'seconds',
			'default'	=> 300,
		],
	],
];
