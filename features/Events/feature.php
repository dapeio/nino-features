<?php
// features/Events/feature.php - what the Features panel reads. The class is
// not declared: features/Events/ can only ever serve \Nino\Modules\Events.
return [
	'key'					=> 'events',
	'name'				=> [ 'en_US' => 'Events', 'de_DE' => 'Termine' ],
	'description'	=> [
		'en_US' => 'Events as elements of the project: a list component for what is coming up, a chip that shows a date in the language of the page, a link that adds an event to a calendar app, and a feed of the public events. The feed is public, and with the Members feature turned on it also carries the events of a member\'s group. Events are shown, not booked.',
		'de_DE' => 'Termine als Elemente des Projekts: eine Listen-Komponente für anstehende Termine, ein Chip, der ein Datum in der Sprache der Seite anzeigt, ein Link, der einen Termin in eine Kalender-App übernimmt, und ein Feed der öffentlichen Termine. Der Feed ist öffentlich; ist das Feature Mitglieder eingeschaltet, enthält er für ein Mitglied auch die Termine seiner Gruppe. Termine werden angezeigt, nicht gebucht.',
	],
	'manual'			=> [
		'shortcodes' => [
			'[events]…[/events]' => [
				'en_US' => 'Shows its content once for each upcoming event, soonest first, and a single line when there is none; an event with a group is listed for the members of that group only.',
				'de_DE' => 'Zeigt seinen Inhalt einmal je anstehendem Termin an, den nächsten zuerst, und eine einzelne Zeile, wenn es keinen gibt; ein Termin mit Gruppe erscheint nur für deren Mitglieder.',
			],
			'[events scope="past" order="desc"]' => [
				'en_US' => 'scope is upcoming (default), past or all; order asc starts with the event closest to now, desc reverses the order.',
				'de_DE' => 'scope ist upcoming (Standard), past oder all; order asc beginnt mit dem Termin, der am nächsten an heute liegt, desc kehrt die Reihenfolge um.',
			],
			'[events limit="3" offset="1" query="place=Hall"]' => [
				'en_US' => 'limit is the number of events (0 for all) and counts what this visitor can see; offset skips some, and query filters by a field.',
				'de_DE' => 'limit ist die Zahl der Termine (0 für alle) und zählt nur, was dieser Besucher sehen darf; offset überspringt einige, query filtert nach einem Feld.',
			],
			'[events][section-col][event-when .start end="end"][section-title .title][event-ics .slug][/section-col][/events]' => [
				'en_US' => 'Inside a list, the components of Basis read the fields of the event (.title, .place, .text, .link), and .date is its start for a block; a column inside is shown once for each event.',
				'de_DE' => 'In einer Liste lesen die Komponenten von Basis die Felder des Termins (.title, .place, .text, .link), und .date ist für einen Block sein Beginn; eine Spalte darin wird je Termin einmal angezeigt.',
			],
			'[elements /events]' => [
				'en_US' => 'Any other loop over /events shows every event, including those of a group, because it doesn\'t know about groups; only [events] limits them to the group\'s members.',
				'de_DE' => 'Jede andere Schleife über /events zeigt alle Termine an, auch die einer Gruppe, weil sie Gruppen nicht kennt; nur [events] zeigt sie ausschließlich den Mitgliedern der Gruppe.',
			],
			'[event-when .start end="end"]' => [
				'en_US' => 'The start of the event, or its range if end names the field with the end, as a time element in the language of the page, with Today and Tomorrow spelled out.',
				'de_DE' => 'Der Beginn des Termins, oder Beginn und Ende, wenn end auf das Feld mit dem Ende verweist, als time-Element in der Sprache der Seite, mit Heute und Morgen ausgeschrieben.',
			],
			'[event-when .start show="date"]' => [
				'en_US' => 'show is datetime (default), date (day only) or time (time only); an event at midnight with no end counts as a whole day and shows no time unless show is time.',
				'de_DE' => 'show ist datetime (Standard), date (nur der Tag) oder time (nur die Uhrzeit); ein Termin um Mitternacht ohne Ende gilt als ganzer Tag und zeigt keine Uhrzeit, außer bei show="time".',
			],
			'[event-ics .slug]' => [
				'en_US' => 'A link that adds one event to a calendar app, /.events/<slug>.ics; nothing is shown for an event the visitor may not see, for one that doesn\'t exist, or for a name that isn\'t a slug.',
				'de_DE' => 'Ein Link, der einen Termin in eine Kalender-App übernimmt, /.events/<slug>.ics; leer bei einem Termin, den der Besucher nicht sehen darf, den es nicht gibt oder dessen Name kein Slug ist.',
			],
			'[event-feed]' => [
				'en_US' => 'A link to the feed; for a signed-in member it carries their token, which adds the events of their group; nothing is shown while the Feed setting is off.',
				'de_DE' => 'Ein Link zum Feed; für ein angemeldetes Mitglied enthält er dessen Token, der die Termine seiner Gruppe hinzufügt; solange die Einstellung „Feed“ ausgeschaltet ist, wird nichts angezeigt.',
			],
		],
		'markup' => [
			'<time class="event-when">' => [
				'en_US' => 'The chip, with event-when--today and event-when--past, a datetime attribute and the text; the links are a.event-ics and a.event-feed, and the line for an empty list is p.events-empty.',
				'de_DE' => 'Der Chip, mit event-when--today und event-when--past, einem Attribut datetime und dem Text; die Links sind a.event-ics und a.event-feed, die Zeile für eine leere Liste ist p.events-empty.',
			],
			'Tokens: event-when' => [
				'en_US' => 'The tokens of event-when: space, radius.',
				'de_DE' => 'Die Tokens von event-when: space, radius.',
			],
			'Timezone' => [
				'en_US' => 'The times of an event are local times in the zone of the Timezone setting; the chip shows them in that zone, and the calendar files convert them to UTC.',
				'de_DE' => 'Die Zeiten eines Termins sind Ortszeiten in der Zone der Einstellung „Zeitzone“; der Chip zeigt sie in dieser Zone an, die Kalenderdateien rechnen sie in UTC um.',
			],
			'Restore' => [
				'en_US' => 'The index of feed tokens in /data/events.php can be regenerated and has no /nino/admin/restore callback; a link the restored file doesn\'t know opens the public feed.',
				'de_DE' => 'Der Index der Feed-Tokens in /data/events.php lässt sich neu erzeugen und hat keinen Restore-Callback; ein Link, den die wiederhergestellte Datei nicht kennt, öffnet den öffentlichen Feed.',
			],
			'Page cache' => [
				'en_US' => 'With the kernel\'s page cache turned on, a page with a list, a chip or a link is cached, so Today and the classes of the chip stay as they were when the page was rendered.',
				'de_DE' => 'Ist der Seiten-Cache des Kernels eingeschaltet, speichert er eine Seite mit Liste, Chip oder Link; „Heute“ und die Klassen des Chips bleiben dann so, wie sie beim Erzeugen der Seite waren.',
			],
			'No personal data' => [
				'en_US' => 'Nothing is stored about a visitor; the only thing the feature writes is the token of a member\'s feed link, a hash tied to the account, in /data/events.php.',
				'de_DE' => 'Über Besucher wird nichts gespeichert; das Feature schreibt nur den Token des Feed-Links eines Mitglieds, einen an das Konto gebundenen Hash, in /data/events.php.',
			],
		],
		'routes' => [
			'GET /.events.ics' => [
				'en_US' => 'The feed for a calendar app, text/calendar, cached for an hour: one VEVENT for each public event within Days ahead and Days back; answers 404 while the Feed setting is off.',
				'de_DE' => 'Der Feed für eine Kalender-App, text/calendar, eine Stunde gecacht: ein VEVENT je öffentlichem Termin innerhalb von „Tage voraus“ und „Tage zurück“; ist „Feed“ ausgeschaltet, antwortet er mit 404.',
			],
			'GET /.events.ics?k=<token>' => [
				'en_US' => 'The feed of a member: the public events plus those of the group of the token\'s account; an invalid token, or one whose account is gone, gets the public feed.',
				'de_DE' => 'Der Feed eines Mitglieds: die öffentlichen Termine und die der Gruppe des Kontos, zu dem der Token gehört; ein ungültiger Token oder einer, dessen Konto gelöscht ist, bekommt den öffentlichen Feed.',
			],
			'GET /.events/<slug>.ics' => [
				'en_US' => 'One event as a calendar file; the same 404 answers an event that doesn\'t exist and an event of a group the visitor isn\'t in.',
				'de_DE' => 'Ein Termin als Kalenderdatei; ein Termin, den es nicht gibt, und ein Termin einer Gruppe, zu der der Besucher nicht gehört, bekommen denselben 404.',
			],
		],
		'panel' => [
			'Elements: Events' => [
				'en_US' => 'The feature has no panel of its own; Events are elements of the type Events, entered in the Elements panel with a title, start, end, place, text, link and group.',
				'de_DE' => 'Das Feature hat kein eigenes Panel: Die Termine sind Elemente des Typs Events und werden im Panel Elemente erfasst, mit Titel, Beginn, Ende, Ort, Text, Link und Gruppe.',
			],
		],
		'callbacks' => [
			'/events/organizer' => [
				'en_US' => 'Called once per calendar file with name, email, phone, address, url and the account the file is for, to say who the events are with; a listener fills in what it knows.',
				'de_DE' => 'Wird je Kalenderdatei einmal aufgerufen, mit name, email, phone, address, url und dem Konto, für das die Datei ist, um anzugeben, bei wem die Termine sind; ein Listener füllt aus, was er weiß.',
			],
			'/nino/admin/dashboard/tiles' => [
				'en_US' => 'Offers the Dashboard the tile Dates, with the upcoming, the next and the past events of every group; it replaces the tile of the Elements panel.',
				'de_DE' => 'Bietet dem Dashboard die Kachel „Termine“ an, mit den kommenden, dem nächsten und den vergangenen Terminen jeder Gruppe; sie ersetzt die Kachel des Panels „Elemente“.',
			],
			'/members/removed' => [
				'en_US' => 'Listened to, so that the feed token of a deleted account is dropped and its link stops working.',
				'de_DE' => 'Reagiert auf das Löschen eines Kontos: Events verwirft dessen Feed-Token, und sein Link funktioniert nicht mehr.',
			],
		],
		'install' => [
			'events.php' => [
				'en_US' => 'The element type /events, if the project doesn\'t have one: title, start (required), end, place, text, link and group; nothing that exists is overwritten.',
				'de_DE' => 'Der Elementtyp /events, falls das Projekt noch keinen hat: title, start (Pflicht), end, place, text, link und group; Vorhandenes wird nicht überschrieben.',
			],
			'text/<locale>.php' => [
				'en_US' => 'The texts of the chip, the links, the calendar name, the organizer in a calendar file and the line of an empty list, added to the Texts panel.',
				'de_DE' => 'Die Texte des Chips, der Links, des Kalendernamens, des Veranstalters in einer Kalenderdatei und der Zeile einer leeren Liste, im Panel „Texte“.',
			],
			'blocks/events-list/' => [
				'en_US' => 'One block: a headline and the next three events as cards, each with chip, title and text, and the link to the calendar feed below.',
				'de_DE' => 'Ein Block: eine Überschrift und die nächsten drei Termine als Karten, je mit Chip, Titel und Text, und darunter der Link zum Kalender-Feed.',
			],
			'blocks/events-teaser/' => [
				'en_US' => 'A block: a headline, an introduction and the next three events with a button to all events.',
				'de_DE' => 'Ein Block: eine Überschrift, eine Einleitung und die nächsten drei Termine mit einem Button zu allen Terminen.',
			],
			'No privacy section' => [
				'en_US' => 'Not included, because the feature stores nothing about visitors.',
				'de_DE' => 'Nicht enthalten, weil das Feature nichts über Besucher speichert.',
			],
		],
	],
	'category'		=> 'content',
	'version'			=> '2.1.0',
	'nino'				=> '^2.0',
	'php'					=> [],
	// Basis: the cells of a list are columns and the fields of a date are drawn by its text and title
	'requires'		=> [ 'basis' ],
	// The feed tokens of members. The dates are ordinary elements and live in /elements/, where a backup finds them
	'data'				=> [ '/data/events.php' ],
	'assets'			=> [],
	'settings'		=> [
		'ahead' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Days ahead', 'de_DE' => 'Tage voraus' ],
			'hint'		=> [
				'en_US' => 'How far ahead the feed and the upcoming events of a list reach.',
				'de_DE' => 'Wie weit der Feed und die anstehenden Termine einer Liste in die Zukunft reichen.',
			],
			'min'			=> 1,
			'max'			=> 730,
			'unit'		=> 'days',
			'default'	=> 365,
		],
		'past' => [
			'type'		=> 'int',
			'label'		=> [ 'en_US' => 'Days back', 'de_DE' => 'Tage zurück' ],
			'hint'		=> [
				'en_US' => 'How far back the past events of a list and the feed reach, counted from the end of an event. For a list, 0 means no limit; the feed treats 0 as 365 days so it doesn\'t grow forever.',
				'de_DE' => 'Wie weit die vergangenen Termine einer Liste und der Feed zurückreichen, gerechnet vom Ende eines Termins. Bei einer Liste heißt 0 ohne Grenze; der Feed nimmt für 0 365 Tage, damit er nicht endlos wächst.',
			],
			'min'			=> 0,
			'max'			=> 3650,
			'unit'		=> 'days',
			'default'	=> 0,
		],
		'feed' => [
			'type'		=> 'bool',
			'label'		=> [ 'en_US' => 'Feed', 'de_DE' => 'Feed' ],
			'hint'		=> [
				'en_US' => 'Whether /.events.ics answers, for the public and for members. When off, it answers 404 and [event-feed] shows nothing; the file of a single event, /.events/<slug>.ics, still works.',
				'de_DE' => 'Ob /.events.ics antwortet, öffentlich und für Mitglieder. Ausgeschaltet antwortet die Adresse mit 404 und [event-feed] zeigt nichts an; die Datei eines einzelnen Termins, /.events/<slug>.ics, bleibt erreichbar.',
			],
			'default'	=> true,
		],
		'name' => [
			'type'		=> 'string',
			'label'		=> [ 'en_US' => 'Name of the calendar', 'de_DE' => 'Name des Kalenders' ],
			'hint'		=> [
				'en_US' => 'The name a calendar app shows for the feed. If empty, the company name is used.',
				'de_DE' => 'Der Name, unter dem eine Kalender-App den Feed anzeigt. Bleibt das Feld leer, wird der Name der Firma verwendet.',
			],
			'maxlength'	=> 80,
			'default'		=> '',
		],
		/*	The zone the dates are read in. 'server' is a value of its own rather than '': a select the Features panel has
			once filled cannot be emptied again. The map is built here without a variable, because Features::manifest(),
			bin/build.php and the tests all include() this file	*/
		'timezone' => [
			'type'			=> 'select',
			'label'			=> [ 'en_US' => 'Timezone', 'de_DE' => 'Zeitzone' ],
			'hint'			=> [
				'en_US' => 'The time zone of the events entered in the Elements panel. The feed converts from it to UTC, and the chip shows times in it. "As the server is set" is the zone PHP runs in.',
				'de_DE' => 'Die Zeitzone der Termine, die im Panel „Elemente“ erfasst werden. Der Feed rechnet von ihr in UTC um, der Chip zeigt die Zeiten in ihr an. „Wie der Server eingestellt ist“ ist die Zone, in der PHP läuft.',
			],
			'options'		=> [ 'server' => [ 'en_US' => 'As the server is set (PHP default)', 'de_DE' => 'Wie der Server eingestellt ist (PHP-Standard)' ] ]
				+ ( static fn( array $ids ): array => array_combine( $ids, $ids ) )( \DateTimeZone::listIdentifiers() ),
			'required'	=> true,
			'default'		=> 'server',
		],
	],
];
