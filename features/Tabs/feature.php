<?php
// features/Tabs/feature.php - what the Features panel reads. The class is
// not declared here: features/Tabs/ can only ever serve
// \Nino\Modules\Tabs.
return [
	'key'					=> 'tabs',
	'name'				=> [ 'en_US' => 'Tabs', 'de_DE' => 'Reiter' ],
	'description'	=> [
		'en_US' => 'Tabs lets you put several fields of content on one page and show one of them at a time, chosen by a bar of labels. The bar is part of the page itself, so nothing moves when the script arrives. Without the script every field stands under its title. A link to a field opens it.',
		'de_DE' => 'Mit Reitern lassen sich mehrere Inhalte auf einer Seite unterbringen, von denen jeweils einer zu sehen ist, gewählt über eine Leiste mit Beschriftungen. Die Leiste gehört zur Seite selbst, deshalb springt nichts, wenn das Skript geladen wird. Ohne Skript steht jedes Feld unter seinem Titel. Ein Link auf ein Feld öffnet es.',
	],
	'manual'			=> [
		'shortcodes' => [
			'[tabs]...[/tabs]' => [
				'en_US' => 'A set of fields: its tabs, written or from a [collection] loop (title=".title"), give the titles the bar of labels is written from; an id on a tab in a loop is dropped.',
				'de_DE' => 'Eine Gruppe von Feldern: Ihre Reiter, geschrieben oder aus einer [collection]-Schleife (title=".title"), liefern die Titel für die Leiste; eine id an einem Reiter in einer Schleife entfällt.',
			],
			'[tab id="prices" title="Prices"]...[/tab]' => [
				'en_US' => 'One field of a set with its title, which is its label in the bar; without an id it takes tabs-<n>-<k>, which stays the same on every request.',
				'de_DE' => 'Ein Feld einer Gruppe mit seinem Titel, der seine Beschriftung in der Leiste ist; ohne id bekommt es tabs-<n>-<k>, was bei jeder Anfrage gleich bleibt.',
			],
		],
		'markup' => [
			'class="tabs-tab"' => [
				'en_US' => 'A label of the bar, a link to the id of its field; without a script the bar is a list of links to the fields, with it the labels are the tabs.',
				'de_DE' => 'Eine Beschriftung der Leiste, ein Link auf die id ihres Feldes; ohne Skript ist die Leiste eine Liste von Links auf die Felder, mit Skript sind die Beschriftungen die Reiter.',
			],
			'class="tab-title"' => [
				'en_US' => 'The title of a field, which stands in view where no script runs and is hidden from the eye where one does, because the bar says it.',
				'de_DE' => 'Der Titel eines Feldes, der sichtbar ist, wo kein Skript läuft, und fürs Auge verborgen, wo eines läuft, weil die Leiste ihn sagt.',
			],
			'tabs-is-ready' => [
				'en_US' => 'The class the script puts on a set it has taken over; a set that carries it is left alone when the script runs a second time.',
				'de_DE' => 'Die Klasse, die das Skript an eine Gruppe setzt, die es übernommen hat; eine Gruppe, die sie trägt, bleibt unberührt, wenn das Skript noch einmal läuft.',
			],
		],
		'routes' => [],
		'panel' => [
			'Tokens: tabs, tab' => [
				'en_US' => 'The tokens of tabs: gap, line, width, align; and of tab: pad, size, weight, radius.',
				'de_DE' => 'Die Tokens von tabs: gap, line, width, align; und von tab: pad, size, weight, radius.',
			],
		],
		'callbacks' => [],
		'install' => [
			'blocks/tabs-simple/' => [
				'en_US' => 'A block: two tabs with a text each.',
				'de_DE' => 'Ein Block: zwei Reiter mit je einem Text.',
			],
			'blocks/tabs-content/' => [
				'en_US' => 'A block: a headline, an introduction and four tabs, each with a text and a button.',
				'de_DE' => 'Ein Block: eine Überschrift, eine Einleitung und vier Reiter mit je einem Text und einem Button.',
			],
		],
	],
	// It changes how what is already on the page behaves and manages no content of its own - the Features panel files that with the sliders and the lightboxes
	'category'		=> 'ui',
	'version'			=> '1.2.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'basis' ],
	// Nothing under data/: what a tab holds is what stands between its tags
	'data'				=> [],
	// The script, into the site's script bundle; the look is the standard part of the group
	'assets'			=> [ '/features/Tabs/assets/tabs.js' ],
	/*	And no settings: which fields a set has and what they are called belong to the page the set is written on	*/
	'settings'		=> [],
];
