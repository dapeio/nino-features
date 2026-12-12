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
		'shortcodes' => [],
		'markup' => [],
		'routes' => [],
		'panel' => [
			'elements/types, elements/list, elements/get, elements/save, elements/delete' => [
				'en_US' => 'The CRM endpoint actions of the Elements panel, which also serve the exercises of the type crm-exercises: name, description and hidden.',
				'de_DE' => 'Die Aktionen des CRM-Endpunkts für Elemente, die auch die Übungen des Typs crm-exercises bedienen: Name, Beschreibung und Ausgeblendet.',
			],
			'exercise_* (tables)' => [
				'en_US' => 'Stores the media of an exercise, their links, the plan and the assignments of a client, what a client ticked off and the standard plans in the CRM database, which its backup carries.',
				'de_DE' => 'Speichert die Medien einer Übung, ihre Links, den Plan und die Zuweisungen eines Kunden, was ein Kunde abgehakt hat und die Standardpläne in der Datenbank des CRM, die ihr Backup enthält.',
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
		'callbacks' => [],
		'install' => [
			'install/crm-exercises.php' => [
				'en_US' => 'The element type of the exercises with the fields name, description and hidden, added only where the project has no type of that name.',
				'de_DE' => 'Der Elementtyp der Übungen mit den Feldern Name, Beschreibung und Ausgeblendet, nur ergänzend, wo das Projekt keinen Typ dieses Namens hat.',
			],
			'elements/privacy.php' => [
				'en_US' => 'The section of the privacy policy at position 895: which exercise an account marked as done on which day, and when; a starting point, not legal advice.',
				'de_DE' => 'Der Abschnitt der Datenschutzerklärung an Position 895: welche Übung ein Konto an welchem Tag als erledigt markiert hat und wann; ein Ausgangspunkt, keine Rechtsberatung.',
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
