<?php
// The class is not declared here: features/CrmExercises/ can only serve \Nino\Modules\CrmExercises
return [
	'key'					=> 'crm-exercises',
	'name'				=> [ 'en_US' => 'CRM exercises', 'de_DE' => 'CRM-Übungen' ],
	'description'	=> [
		'en_US' => 'Exercises for the clients of the CRM: a library of exercises, each with a name and a description, kept as elements of its own type. The owner assigns exercises to a client as a plan that the client reads in the portal and ticks off there. The files and links of an exercise are kept in a folder of the Files feature.',
		'de_DE' => 'Übungen für die Kunden des CRM: eine Bibliothek von Übungen mit Name und Beschreibung, abgelegt als Elemente eines eigenen Typs. Der Inhaber weist einem Kunden Übungen als Plan zu, den der Kunde im Portal liest und dort abhakt. Die Dateien und Links einer Übung liegen in einem Ordner des Features Dateien.',
	],
	'manual'			=> [
		'shortcodes' => [
			'crm-exercises-portal' => [
				'en_US' => 'The page where a client sees the exercises of its plan as a list or as a calendar and marks them as done, shown only while the portal is turned on.',
				'de_DE' => 'Die Seite, auf der ein Kunde die Übungen seines Plans als Liste oder Kalender sieht und als erledigt markiert, angezeigt nur, solange das Portal eingeschaltet ist.',
			],
		],
		'markup' => [
			'[[rows]], [[card]], [[title]], [[text]], [[description]], [[media]], [[images]], [[files]], [[form]]' => [
				'en_US' => 'The placeholders in the project\'s templates crm-exercises-portal/*.tpl that render the exercises page, filled in one pass and escaped; whatever is typed stays text.',
				'de_DE' => 'Die Platzhalter in den Vorlagen crm-exercises-portal/*.tpl des Projekts, aus denen die Übungsseite besteht, in einem Durchgang und maskiert gefüllt; Getipptes bleibt Text.',
			],
		],
		'routes' => [
			'/portal/exercises' => [
				'en_US' => 'The portal page of the exercises of a client as a list or a calendar (?show=week|month|list&from=&day=); it answers 404 while the portal is turned off.',
				'de_DE' => 'Die Portalseite mit den Übungen eines Kunden als Liste oder Kalender (?show=week|month|list&from=&day=); sie antwortet mit 404, solange das Portal ausgeschaltet ist.',
			],
			'POST /.crm/exercises/done' => [
				'en_US' => 'The form of the portal that marks an assignment as done for a day or as a whole and takes the mark back; a day with no occurrence is refused, every foreign request gets the same 404.',
				'de_DE' => 'Das Formular des Portals, das eine Zuweisung für einen Tag oder ganz als erledigt markiert und zurücknimmt; ein Tag ohne Vorkommen wird abgelehnt, jede fremde Anfrage bekommt dieselbe 404.',
			],
			'/.crm/exercises/file/<id>' => [
				'en_US' => 'The file of a medium for the owner and for a client whose plan has the exercise; every other request gets the same 404.',
				'de_DE' => 'Die Datei eines Mediums für den Inhaber und für einen Kunden, dessen Plan die Übung enthält; jede andere Anfrage bekommt dieselbe 404.',
			],
			'/.crm/exercises/shared/<token>' => [
				'en_US' => 'The raw file of a medium for anyone who has its link, until the owner takes the link back; the fetches an hour from one address are counted, and over the number the answer is the same 404.',
				'de_DE' => 'Die rohe Datei eines Mediums für jeden, der ihren Link hat, bis der Inhaber den Link zurückzieht; die Abrufe je Stunde von einer Adresse werden gezählt, darüber kommt dieselbe 404.',
			],
		],
		'panel' => [
			'/crm page Exercises (#exercises)' => [
				'en_US' => 'The page Exercises of the CRM: the library with a search and a switch for hidden exercises, and for each exercise its media, their links to share and the plans it is assigned to.',
				'de_DE' => 'Die Seite Übungen im CRM: die Bibliothek mit Suche und einem Schalter für ausgeblendete Übungen, und je Übung ihre Medien, deren Links zum Teilen und die Pläne, denen sie zugewiesen ist.',
			],
			'elements/types, elements/list, elements/get, elements/save, elements/delete' => [
				'en_US' => 'The CRM endpoint actions of the Elements panel, which also serve the exercises of the type crm-exercises: name, description and hidden.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts für Elemente, die auch die Übungen des Typs crm-exercises bedienen: Name, Beschreibung und Ausgeblendet.',
			],
			'crm-exercises/{library,media}' => [
				'en_US' => 'The CRM endpoint actions that read the exercises with the numbers of their media, assignments and standard plans, and the media of one exercise.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts, die die Übungen mit den Zahlen ihrer Medien, Zuweisungen und Standardpläne lesen und die Medien einer Übung.',
			],
			'crm-exercises/{media-upload,media-link,media-label,media-move,media-delete}' => [
				'en_US' => 'The owner\'s chunked upload of a file to an exercise, adding a link, naming a medium, putting the media in order and deleting a medium; they need the permission of the Files panel as well.',
				'de_DE' => 'Upload in Teilen, Link hinzufügen, Bezeichnung, Reihenfolge und Löschen eines Mediums, für den Inhaber; sie brauchen auch das Recht des Panels Dateien.',
			],
			'crm-exercises/{share-make,share-revoke}' => [
				'en_US' => 'Create the link of a file of a medium, or give the one it has, and take the link back; a new link has a new token.',
				'de_DE' => 'Erstellen den Link zu einer Datei eines Mediums oder geben den vorhandenen und ziehen den Link zurück; ein neuer Link hat ein neues Token.',
			],
			'crm-exercises/plan' => [
				'en_US' => 'The plan of a client for the owner: view, text, the assignments in order and the stand of each account of the client; it works where Files is off.',
				'de_DE' => 'Der Plan eines Kunden für den Inhaber: Ansicht, Text, die Zuweisungen in Reihenfolge und der Stand je Konto des Kunden; er geht auch, wenn die Dateien aus sind.',
			],
			'crm-exercises/{plan-save,item-add,item-save,item-move,item-remove}' => [
				'en_US' => 'Save the view and text of a plan, add exercises at its end, change or move assignments and take one out; a window that read an older state gets a 409 with the stored plan.',
				'de_DE' => 'Speichern Ansicht und Text eines Plans, fügen Übungen ans Ende an, ändern und verschieben Zuweisungen und nehmen eine heraus; ein Fenster mit älterem Stand bekommt 409 und den gespeicherten Plan.',
			],
			'crm-exercises/templates' => [
				'en_US' => 'The standard plans for the owner: all of them with the number of their lines and one of them whole, with the lines in order; it works where Files is off.',
				'de_DE' => 'Die Standardpläne für den Inhaber: alle mit der Zahl ihrer Zeilen und einer ganz, mit den Zeilen in Reihenfolge; es geht auch, wenn die Dateien aus sind.',
			],
			'crm-exercises/template-{save,delete,item-add,item-save,item-move,item-remove}' => [
				'en_US' => 'Make, rename and delete a standard plan, add exercises, change a line with a distance in days, move and take out lines; a window that read an older state gets a 409 with the stored plan.',
				'de_DE' => 'Legen Standardpläne an, benennen und löschen sie, fügen Übungen hinzu, ändern, verschieben und entfernen Zeilen mit Abstand in Tagen; ein Fenster mit älterem Stand bekommt 409 und den Plan.',
			],
			'crm-exercises/plan-apply' => [
				'en_US' => 'Copies the lines of a standard plan to the end of the plan of a client from a start day, as assignments of their own; lines whose exercise is gone are named and left out.',
				'de_DE' => 'Kopiert die Zeilen eines Standardplans ab einem Starttag ans Ende des Plans eines Kunden, als eigene Zuweisungen; Zeilen, deren Übung fehlt, werden genannt und ausgelassen.',
			],
			'/crm page Exercises, tab Standard plans' => [
				'en_US' => 'The second tab of the page Exercises: the standard plans with their lines, and in the tab Exercises of a client the button that adds one to the plan from a start day.',
				'de_DE' => 'Der zweite Reiter der Seite Übungen: die Standardpläne mit ihren Zeilen, und im Reiter Übungen eines Kunden die Schaltfläche, die einen davon ab einem Starttag an den Plan anfügt.',
			],
			'plan-applied (logbook)' => [
				'en_US' => 'A kind of the logbook of a client: one line when a standard plan is added to its plan, with the title of the standard plan and the number of assignments made.',
				'de_DE' => 'Eine Art im Logbuch eines Kunden: eine Zeile, wenn ein Standardplan an den Plan angefügt wird, mit dem Titel des Standardplans und der Zahl der angelegten Zuweisungen.',
			],
			'/portal start page: card, key figure and news of the exercises' => [
				'en_US' => 'The start page shows the card of the exercises of today (calendar) or those to do (list), a key figure and the news; all stay silent without a plan or where the exercises cannot be read.',
				'de_DE' => 'Die Startseite zeigt die Karte mit den Übungen von heute (Kalender) oder den offenen (Liste), eine Kennzahl und die Neuigkeiten; ohne Plan oder bei unlesbaren Übungen schweigen alle.',
			],
			'assets/portal-exercises.js (portal script)' => [
				'en_US' => 'Marks an exercise and takes the mark back without a reload, changing the page only for an answer the server confirmed; every refusal is said in the card, and the form also works as a plain post.',
				'de_DE' => 'Markiert eine Übung und nimmt die Markierung ohne Neuladen zurück und ändert die Seite nur für eine bestätigte Antwort; jede Ablehnung steht in der Karte, das Formular geht auch als normaler Post.',
			],
			'exercises_done_attempts, exercises_done_logged (settings)' => [
				'en_US' => 'How many times an hour one address may post the form of a mark, 300 by default, and whether marks are written into the logbook, on by default; set in the tab Exercises of the settings.',
				'de_DE' => 'Wie oft eine Adresse das Formular einer Markierung je Stunde senden darf, Vorgabe 300, und ob Markierungen ins Logbuch geschrieben werden, Vorgabe an; beides im Reiter Übungen der Einstellungen.',
			],
			'exercises_share_hits (setting)' => [
				'en_US' => 'How many times an hour one network address may fetch links to files; 600 by default, set in the tab Exercises of the settings.',
				'de_DE' => 'Wie oft eine Netzadresse Links zu Dateien je Stunde abrufen darf; Vorgabe 600, im Reiter Übungen der Einstellungen.',
			],
			'assets/crm-exercises-settings.js (settings script)' => [
				'en_US' => 'Shows the tab Exercises of the settings with a field for each setting of the package, also where Files is off, where the fetches of links have no field.',
				'de_DE' => 'Zeigt den Reiter Übungen der Einstellungen mit einem Feld je Einstellung des Pakets, auch ohne Dateien, wo die Abrufe der Links kein Feld haben.',
			],
			'exercise_* (tables)' => [
				'en_US' => 'Stores the media of an exercise, their links, the plan and the assignments of a client, what a client ticked off and the standard plans in the CRM database, which its backup carries.',
				'de_DE' => 'Speichert die Medien einer Übung, ihre Links, den Plan und die Zuweisungen eines Kunden, was ein Kunde abgehakt hat und die Standardpläne in der Datenbank des CRM, die ihr Backup enthält.',
			],
			'/crm status lines exercises-files, exercises-lost' => [
				'en_US' => 'Two hints of the CRM status: files in the folder of the exercises that no medium names, and media whose file is not on the server; neither is deleted or fixed by itself.',
				'de_DE' => 'Zwei Hinweise im Status des CRM: Dateien im Ordner der Übungen, die zu keinem Medium gehören, und Medien, deren Datei nicht auf dem Server liegt; nichts davon wird von selbst gelöscht oder behoben.',
			],
			'/crm status line exercises-missing' => [
				'en_US' => 'A hint of the CRM status: the assignments of clients whose exercise is gone from the type; the owner takes them out in the plan of the client.',
				'de_DE' => 'Ein Hinweis im Status des CRM: die Zuweisungen von Kunden, deren Übung im Typ fehlt; der Inhaber nimmt sie im Plan des Kunden heraus.',
			],
			'exercise-assigned, exercise-removed (logbook)' => [
				'en_US' => 'Two kinds of the logbook of a client, one line for each assignment that is added or taken out, with the title of the exercise; text, day and order write none.',
				'de_DE' => 'Zwei Arten im Logbuch eines Kunden, je eine Zeile für jede angefügte oder entfernte Zuweisung, mit dem Titel der Übung; Text, Datum und Reihenfolge schreiben keine.',
			],
			'exercise-done, exercise-undone (logbook)' => [
				'en_US' => 'Two kinds of the logbook of a client: one line when an account marks an assignment as done or takes the mark back, with the title and the address of the account.',
				'de_DE' => 'Zwei Arten im Logbuch eines Kunden: eine Zeile, wenn ein Konto eine Zuweisung als erledigt markiert oder die Markierung zurücknimmt, mit Titel und Adresse des Kontos.',
			],
			'/crm status lines exercises-type, exercises-library' => [
				'en_US' => 'The status of the CRM says whether the element type of the exercises is whole and whether the folder for their files exists; Fix creates the folder in Files.',
				'de_DE' => 'Der Status des CRM zeigt, ob der Elementtyp der Übungen vollständig ist und ob der Ordner für ihre Dateien vorhanden ist; „Beheben“ legt den Ordner in den Dateien an.',
			],
			'Files group crm-exercises (folder)' => [
				'en_US' => 'The files of the media lie in a folder of Files in the reserved group crm-exercises; their bytes are not in the daily backup, only the index is, so the server has to save them.',
				'de_DE' => 'Die Dateien der Medien liegen in einem Ordner der Dateien in der reservierten Gruppe crm-exercises; ihre Bytes sind nicht in der täglichen Sicherung, nur der Index, der Server muss sie also sichern.',
			],
		],
		'callbacks' => [
			'/files/folder-allowed' => [
				'en_US' => 'Withholds every folder of the group crm-exercises from every member for every purpose, also from an account that was put in the group by hand.',
				'de_DE' => 'Hält jeden Ordner der Gruppe crm-exercises für jedes Mitglied und jeden Zweck zurück, auch für ein Konto, das von Hand in die Gruppe gesetzt wurde.',
			],
			'/files/held' => [
				'en_US' => 'Holds deleting, removing, moving and overwriting a file that a medium names, and moving the folder of the library, with a message; renaming stays free.',
				'de_DE' => 'Sperrt das Löschen, Entfernen, Verschieben und Überschreiben einer Datei, die ein Medium verwendet, und das Verschieben des Ordners der Bibliothek, mit einer Meldung; Umbenennen bleibt frei.',
			],
			'/nino/elements/delete/crm-exercises' => [
				'en_US' => 'Vetoes the deletion of an exercise that an assignment or a standard plan has, in the surface and in the Elements panel alike.',
				'de_DE' => 'Verhindert das Löschen einer Übung, die eine Zuweisung oder ein Standardplan enthält, in der Oberfläche wie im Panel Elemente.',
			],
			'/members/removed' => [
				'en_US' => 'Deletes the ticks of an account that was deleted, in a transaction of its own or in the one that deletes the account.',
				'de_DE' => 'Löscht die Haken eines gelöschten Kontos, in einer eigenen Transaktion oder in der, die das Konto löscht.',
			],
			'/nino/elements/committed' => [
				'en_US' => 'Deletes the media and links of an exercise that was deleted, and then their files from Files.',
				'de_DE' => 'Löscht die Medien und Links einer gelöschten Übung und danach ihre Dateien aus den Dateien.',
			],
		],
		'install' => [
			'install/manifest.php' => [
				'en_US' => 'The route and the page of the exercises in the portal with their parts, and the texts of the page in both languages, add-only; they are used only while the portal is turned on.',
				'de_DE' => 'Die Route und die Seite der Übungen im Portal mit ihren Teilen und die Texte der Seite in beiden Sprachen, nur ergänzend; sie werden nur gebraucht, solange das Portal eingeschaltet ist.',
			],
			'install/crm-exercises.php' => [
				'en_US' => 'The element type of the exercises with the fields name, description and hidden, added only where the project has no type of that name.',
				'de_DE' => 'Der Elementtyp der Übungen mit den Feldern Name, Beschreibung und Ausgeblendet, nur ergänzend, wo das Projekt keinen Typ dieses Namens hat.',
			],
			'elements/privacy.php' => [
				'en_US' => 'The section of the privacy policy at position 895: which exercise an account marked as done on which day, deleted with the account or the client; a starting point, not legal advice.',
				'de_DE' => 'Der Abschnitt der Datenschutzerklärung an Position 895: welche Übung ein Konto an welchem Tag als erledigt markiert hat, gelöscht mit Konto oder Kunde; ein Ausgangspunkt, keine Rechtsberatung.',
			],
		],
	],
	'category'		=> 'business',
	'version'			=> '2.0.0',
	'nino'				=> '^2.0',
	'php'					=> [ 'ext' => [ 'pdo_sqlite', 'sqlite3' ] ],
	'requires'		=> [ 'crm', 'crm-portal', 'files' ],
	// The tables are in the database of the CRM, which its backup carries; the files of the media are Files' (its index is in its backup, the bytes are not) and the exercises are elements, which the backup of the project carries
	'data'				=> [],
	'assets'			=> [],
	'settings'		=> [],
];
