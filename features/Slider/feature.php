<?php
// features/Slider/feature.php - what the Features panel reads. The class is
// not declared here: features/Slider/ can only ever serve
// \Nino\Modules\Slider.
return [
	'key'					=> 'slider',
	'name'				=> [ 'en_US' => 'Slider', 'de_DE' => 'Slider' ],
	'description'	=> [
		'en_US' => 'Slider puts several slides in a row of which one or more show at a time, and the visitor rolls the row sideways. Swiping, a trackpad and the arrow keys roll it with no script and always end on a slide. The script adds buttons and points, and an option lets the row start over at its end. Nothing moves on its own.',
		'de_DE' => 'Der Slider stellt mehrere Folien in eine Reihe, von der jeweils eine oder mehrere zu sehen sind, und die Besucher rollen die Reihe zur Seite. Wischen, Trackpad und Pfeiltasten rollen sie ohne Skript und enden immer auf einer Folie. Das Skript ergänzt Pfeile und Punkte, und eine Option lässt die Reihe an ihrem Ende von vorn beginnen. Nichts bewegt sich von selbst.',
	],
	'manual'			=> [
		'shortcodes' => [
			'[slider show="1 m:2 l:3" gap="2" label="Our work"]...[/slider]' => [
				'en_US' => 'A row of slides: show is how many are in view at each width, gap the space between them, arrows, points and loop switch the buttons, points and the start over, label names the row.',
				'de_DE' => 'Eine Reihe von Folien: show ist die Zahl der sichtbaren Folien je Breite, gap der Abstand, arrows, points und loop schalten Pfeile, Punkte und Neubeginn, label benennt die Reihe.',
			],
			'[slider][collection /type][slide]...[/slide][/collection][/slider]' => [
				'en_US' => 'A row whose slides come from a loop, one for each element: an id on the slide is dropped there, and the limit of the loop bounds the points.',
				'de_DE' => 'Eine Reihe, deren Folien aus einer Schleife kommen, eine je Element: eine id an der Folie entfällt dort, und das limit der Schleife begrenzt die Punkte.',
			],
			'[slide id="first"]...[/slide]' => [
				'en_US' => 'One slide of a row, with whatever stands between its tags; without an id it takes slider-<n>-<k>, which stays the same on every request.',
				'de_DE' => 'Eine Folie einer Reihe mit allem, was zwischen ihren Tags steht; ohne id bekommt sie slider-<n>-<k>, was bei jeder Anfrage gleich bleibt.',
			],
		],
		'markup' => [
			'class="slider-track"' => [
				'en_US' => 'The row the slides stand in: it scrolls sideways and snaps to a slide, and it can take the focus, so the arrow keys roll it where no script runs.',
				'de_DE' => 'Die Reihe, in der die Folien stehen: Sie rollt zur Seite und rastet auf einer Folie ein und kann den Fokus bekommen, damit die Pfeiltasten sie auch ohne Skript rollen.',
			],
			'class="slider-controls"' => [
				'en_US' => 'The two buttons and the points; they are hidden in the markup and the script shows them, and only where not every slide is in view.',
				'de_DE' => 'Die zwei Pfeile und die Punkte; im Markup sind sie verborgen, und das Skript zeigt sie, und nur dort, wo nicht jede Folie zu sehen ist.',
			],
			'slider-is-ready' => [
				'en_US' => 'The class the script puts on a slider it has taken over; a slider that carries it is left alone when the script runs a second time.',
				'de_DE' => 'Die Klasse, die das Skript an einen Slider setzt, den es übernommen hat; ein Slider, der sie trägt, bleibt unberührt, wenn das Skript noch einmal läuft.',
			],
			'slider-point-is-current' => [
				'en_US' => 'The class of the point that belongs to the slide in view; the same point carries aria-current.',
				'de_DE' => 'Die Klasse des Punkts, der zur sichtbaren Folie gehört; derselbe Punkt trägt aria-current.',
			],
		],
		'routes' => [],
		'panel' => [
			'Tokens: slider' => [
				'en_US' => 'The tokens of slider: gap, radius, arrow-size, point-size.',
				'de_DE' => 'Die Tokens von slider: gap, radius, arrow-size, point-size.',
			],
		],
		'callbacks' => [],
		'install' => [
			'blocks/slider-cards/' => [
				'en_US' => 'A block: a row of three slides with a heading and a text each.',
				'de_DE' => 'Ein Block: eine Reihe aus drei Folien mit je einer Überschrift und einem Text.',
			],
			'blocks/hero-slides/' => [
				'en_US' => 'A block: an opening section with three slides across the width, a text beside three rolling pictures, or one slide for each element of a type.',
				'de_DE' => 'Ein Block: ein Einstieg mit drei Folien über die ganze Breite, ein Text neben drei wechselnden Bildern oder eine Folie je Element eines Typs.',
			],
			'blocks/logo-slider/' => [
				'en_US' => 'A block: a headline and eight logos of partners in a row that slides sideways.',
				'de_DE' => 'Ein Block: eine Überschrift und acht Logos von Partnern in einer Reihe, die seitlich gleitet.',
			],
			'blocks/slider-split/' => [
				'en_US' => 'A block: a slider with four pictures beside a headline, a text and a button.',
				'de_DE' => 'Ein Block: ein Slider mit vier Bildern neben Überschrift, Text und Button.',
			],
			'blocks/testimonial-slider/' => [
				'en_US' => 'A block: a headline and voices of customers to slide through, one at a time, as cards or one for each element of a type.',
				'de_DE' => 'Ein Block: eine Überschrift und Stimmen von Kunden zum Durchblättern, einzeln, als Karten oder eine je Element eines Typs.',
			],
			'install/text/' => [
				'en_US' => 'The words of the buttons, of the points and of the row for a screen reader, in both languages.',
				'de_DE' => 'Die Wörter der Pfeile, der Punkte und der Reihe für Vorleser in beiden Sprachen.',
			],
		],
	],
	// It changes how what is already on the page behaves and manages no content of its own - the Features panel files that with the tabs and the lightboxes
	'category'		=> 'ui',
	'version'			=> '1.4.0',
	'nino'				=> '^2.0',
	'requires'		=> [ 'basis' ],
	// Nothing under data/: what a slide holds is what stands between its tags
	'data'				=> [],
	// The script, into the site's script bundle; the look is the standard part of the group
	'assets'			=> [ '/features/Slider/assets/slider.js' ],
	/*	And no settings: which slides a row has and how it behaves belong to the page the row is written on	*/
	'settings'		=> [],
];
