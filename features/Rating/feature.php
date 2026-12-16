<?php
// features/Rating/feature.php - what the Features panel reads. The class is
// not declared here: features/Rating/ can only ever serve \Nino\Modules\Rating.
return [
	'key'					=> 'rating',
	'name'				=> [ 'en_US' => 'Rating', 'de_DE' => 'Bewertung' ],
	'description'	=> [
		'en_US' => 'Rating shows a score from 0 to 5 as five stars, with the number of votes and the source beside it. A rating is typed into the call or kept as an entry of the element type Ratings, and a page draws one entry (rating-entry) or a list of them (ratings), sorted or at random. Nothing is loaded from anywhere and no structured data is written. The sentence with the score is always there for a screen reader.',
		'de_DE' => 'Die Bewertung zeigt eine Zahl von 0 bis 5 als fünf Sterne, daneben die Zahl der Stimmen und die Quelle. Eine Bewertung wird im Aufruf eingetragen oder als Eintrag des Elementtyps Bewertungen gepflegt, und eine Seite zeigt einen Eintrag (rating-entry) oder eine Liste davon (ratings), sortiert oder zufällig. Geladen wird nichts, und strukturierte Daten entstehen nicht. Der Satz mit der Zahl steht immer für einen Screenreader da.',
	],
	'manual'			=> [
		'shortcodes' => [
			'[rating score="4.8"]' => [
				'en_US' => 'Five stars rounded to halves and the sentence "4.8 out of 5 stars", for a score from 0 to 5 with at most one decimal and a point - without a valid score the website shows nothing.',
				'de_DE' => 'Fünf Sterne, auf halbe gerundet, und der Satz „4,8 von 5 Sternen“ für eine Zahl von 0 bis 5 mit höchstens einer Nachkommastelle und Punkt - ohne gültige Zahl zeigt die Website nichts an.',
			],
			'[rating score="4.8" count="127" label="bei Google" href="https://example.com"]' => [
				'en_US' => 'Number of votes (0 shows none), source and link (no source, no link) - the figures must be true, and whoever shows consumer ratings says whether and how they are checked (§ 5b (3) UWG).',
				'de_DE' => 'Stimmen (0 zeigt keine), Quelle und Link (ohne Quelle kein Link): Die Zahlen müssen stimmen, und wer Verbraucherbewertungen zeigt, sagt, ob und wie er sie prüft (§ 5b Absatz 3 UWG).',
			],
			'[rating score="4.8" show="stars"]' => [
				'en_US' => 'What is shown: stars, both (the default) or value - with stars the sentence stays on the page for a screen reader.',
				'de_DE' => 'Was angezeigt wird: stars, both (Standard) oder value - bei stars bleibt der Satz für einen Screenreader auf der Seite.',
			],
			'[rating-entry entry="anna" show="both"]' => [
				'en_US' => 'Draws one entry of the type Ratings; random takes any visible entry, so no entry can have the id random, and an entry that is gone or hidden draws nothing.',
				'de_DE' => 'Zeigt einen Eintrag des Typs Bewertungen; random nimmt einen sichtbaren Eintrag, darum kann kein Eintrag random heißen, und ein gelöschter oder ausgeblendeter Eintrag zeigt nichts.',
			],
			'[rating score="[[score]]"]' => [
				'en_US' => 'In a loop over /rating, [[score]] is the score of the round and not .score; votes cannot be filled in, and rating-entry draws the whole entry.',
				'de_DE' => 'In einer Schleife über /rating gilt [[score]] für die Bewertung der Runde und nicht als .score; Stimmen lassen sich nicht einfüllen, den ganzen Eintrag zeigt rating-entry.',
			],
			'[ratings sort="score" limit="3" show="both"]' => [
				'en_US' => 'A list of entries, sorted by order, date, score or random, with at most limit of them (0 is all, 100 the highest number); hidden entries and invalid ones stay out.',
				'de_DE' => 'Eine Liste der Einträge, sortiert nach order, date, score oder random, mit höchstens limit davon (0 sind alle, 100 die höchste Zahl); ausgeblendete und ungültige Einträge fehlen.',
			],
		],
		'markup' => [
			'class="rating-star rating-star--full"' => [
				'en_US' => 'One star: full, half or empty as the second class says, hidden from a screen reader together with the others.',
				'de_DE' => 'Ein Stern: voll, halb oder leer, wie es die zweite Klasse sagt, mit den anderen vor einem Screenreader verborgen.',
			],
			'class="ratings-item"' => [
				'en_US' => 'One entry of a list, which is a grid that has one column where the line is narrow.',
				'de_DE' => 'Ein Eintrag einer Liste; die Liste ist ein Raster, das bei schmaler Zeile einspaltig wird.',
			],
			'sort="random"' => [
				'en_US' => 'The choice is made each time the page is drawn; where the page cache is on, it stays until the page is rebuilt, and an edit of an entry in the workbench drops the cache.',
				'de_DE' => 'Die Wahl fällt bei jeder Zeichnung der Seite; ist der Seiten-Cache an, bleibt sie, bis die Seite neu erzeugt wird, und eine Änderung eines Eintrags in der Werkstatt leert den Cache.',
			],
		],
		'routes' => [],
		'panel' => [
			'Elements: Ratings' => [
				'en_US' => 'The entries are elements of the type Ratings with name, score, text per language, source, link, date, votes, position and a switch to hide; the type has no entry to start from.',
				'de_DE' => 'Die Einträge sind Elemente des Typs Bewertungen mit Name, Bewertung, Text je Sprache, Quelle, Link, Datum, Stimmen, Position und einem Schalter zum Ausblenden; der Typ hat keinen Eintrag zum Starten.',
			],
			'Tokens: rating' => [
				'en_US' => 'The tokens of rating: size, colour, gap.',
				'de_DE' => 'Die Tokens von rating: size, colour, gap.',
			],
		],
		'callbacks' => [],
		'install' => [
			'elements/rating.php' => [
				'en_US' => 'The element type Ratings without an entry, under Elements; a type of the project with that name is left as it is, and it stays when the feature is switched off.',
				'de_DE' => 'Der Elementtyp Bewertungen ohne Eintrag, unter Elemente; ein Typ gleichen Namens im Projekt bleibt, wie er ist, und er bleibt auch, wenn das Feature ausgeschaltet wird.',
			],
			'text/<locale>.php' => [
				'en_US' => 'Puts the labels of the type\'s fields into the Elements panel and the sentence with the score, the notes and the words of the votes into the Text panel.',
				'de_DE' => 'Bringt die Beschriftungen der Typfelder ins Panel Elemente und den Satz mit der Zahl, die Hinweise und die Wörter der Stimmen ins Panel Texte.',
			],
		],
	],
	// A component set on a page that manages no content of its own
	'category'		=> 'ui',
	'version'			=> '1.0.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'basis' ],
	// The entries are elements, in /elements/rating.php - the project's own type file, which a backup carries like every other
	'data'				=> [],
	// No script: the look is the standard part of the group
	'assets'			=> [],
	'settings'		=> [],
];
