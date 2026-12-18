<?php
// features/Counter/feature.php - what the Features panel reads. The class is
// not declared here: features/Counter/ can only ever serve
// \Nino\Modules\Counter.
return [
	'key'					=> 'counter',
	'name'				=> [ 'en_US' => 'Counter', 'de_DE' => 'Zähler' ],
	'description'	=> [
		'en_US' => 'Counter shows a number that counts up from zero once it comes into view, with a text before and after it and a label below. The final value is part of the page itself, written in the language of the page, so it stands there where no script runs. Visitors who asked for less motion see it at once, and a screen reader hears the final value only.',
		'de_DE' => 'Der Zähler zeigt eine Zahl, die von null hochzählt, sobald sie ins Bild kommt, mit einem Text davor und danach und einer Beschriftung darunter. Der Endwert gehört zur Seite selbst und steht in der Sprache der Seite, also auch dort, wo kein Skript läuft. Wer weniger Bewegung eingestellt hat, sieht ihn sofort, und ein Screenreader liest nur den Endwert vor.',
	],
	'manual'			=> [
		'shortcodes' => [
			'[counter to="1250.5"]' => [
				'en_US' => 'Counts up to that number: digits, an optional minus and a point as the decimal sign, no thousands sign (1250, -3.25); anything else is shown as written, not counted, and the log says so.',
				'de_DE' => 'Zählt bis zu dieser Zahl: Ziffern, optionales Minus, Punkt als Dezimalzeichen, kein Tausenderzeichen (1250, -3.25); sonst steht sie wie geschrieben da, ohne Zählen, und das Log sagt es.',
			],
			'[counter to="..." prefix="ca. " suffix=" m²" label="Fläche"]' => [
				'en_US' => 'Sets the text before and after the number, which the count leaves as it is, and the label below it.',
				'de_DE' => 'Setzt den Text vor und nach der Zahl, den das Zählen unberührt lässt, und die Beschriftung darunter.',
			],
			'[counter to="..." duration="long"]' => [
				'en_US' => 'The time the count takes: short, regular (the default) or long.',
				'de_DE' => 'Die Dauer des Zählens: short, regular (Standard) oder long.',
			],
		],
		'markup' => [
			'class="counter-number"' => [
				'en_US' => 'The number as the server writes it: the final value, with the decimal and the thousands sign of the language of the page, which is what stands there without a script and what the count ends on.',
				'de_DE' => 'Die Zahl, wie der Server sie schreibt: der Endwert mit Dezimal- und Tausenderzeichen der Sprache der Seite, so steht sie ohne Skript da, und dabei endet das Zählen.',
			],
			'class="counter-said"' => [
				'en_US' => 'The final value with its text before and after, hidden from the eye; the number in view is hidden from a screen reader, so that it never hears a figure from the middle of the count.',
				'de_DE' => 'Der Endwert mit seinem Text davor und danach, fürs Auge verborgen; die sichtbare Zahl ist vor einem Screenreader verborgen, damit er nie einen Zwischenwert hört.',
			],
			'counter-is-ready' => [
				'en_US' => 'The class the script puts on a counter it has taken over; a counter that carries it is left alone when the script runs a second time.',
				'de_DE' => 'Die Klasse, die das Skript an einen Zähler setzt, den es übernommen hat; ein Zähler, der sie hat, bleibt unberührt, wenn das Skript noch einmal läuft.',
			],
		],
		'routes' => [],
		'panel' => [
			'Tokens: counter' => [
				'en_US' => 'The tokens of counter: size, weight, colour, label-size, gap, order.',
				'de_DE' => 'Die Tokens von counter: size, weight, colour, label-size, gap, order.',
			],
		],
		'callbacks' => [],
		'install' => [
			'text/<locale>.php' => [
				'en_US' => 'Puts the decimal sign and the thousands sign of each language into the Text panel.',
				'de_DE' => 'Bringt Dezimal- und Tausenderzeichen jeder Sprache ins Panel Texte.',
			],
			'blocks/counter-row/' => [
				'en_US' => 'A block: three counters in a row, each with a label.',
				'de_DE' => 'Ein Block: drei Zähler in einer Reihe, jeder mit einer Beschriftung.',
			],
			'blocks/stats-counter/' => [
				'en_US' => 'A block: four key figures as counters under a headline, or three beside a short text.',
				'de_DE' => 'Ein Block: vier Kennzahlen als Zähler unter einer Überschrift oder drei neben einem kurzen Text.',
			],
		],
	],
	// It changes how something already on the page reads, over time, and manages no content of its own - the Features panel files that with the sliders and the lightboxes
	'category'		=> 'ui',
	'version'			=> '1.1.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'basis' ],
	// Nothing under data/: a counter holds what stands in its call
	'data'				=> [],
	// The script, into the site's script bundle; the look is the standard part of the group
	'assets'			=> [ '/features/Counter/assets/counter.js' ],
	/*	And no settings: the signs of the number are words of the Text panel, one pair for each language	*/
	'settings'		=> [],
];
