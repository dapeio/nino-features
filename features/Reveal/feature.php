<?php
// features/Reveal/feature.php - what the Features panel reads. The class is
// not declared here: features/Reveal/ can only ever serve
// \Nino\Modules\Reveal.
$words = [
	'none'		=> [ 'de_DE' => 'Keine', 'en_US' => 'None' ],
	'fade'		=> [ 'de_DE' => 'Einblenden', 'en_US' => 'Fade' ],
	'rise'		=> [ 'de_DE' => 'Von unten', 'en_US' => 'Rise' ],
	'slide'		=> [ 'de_DE' => 'Von der Seite', 'en_US' => 'Slide' ],
	'unfold'	=> [ 'de_DE' => 'Aufziehen', 'en_US' => 'Unfold' ],
];
$drift = [
	'none'		=> [ 'de_DE' => 'Steht', 'en_US' => 'Still' ],
	'drift'		=> [ 'de_DE' => 'Wandert langsamer', 'en_US' => 'Drifts slower' ],
];
$header = [
	'none'		=> [ 'de_DE' => 'Bleibt', 'en_US' => 'Stays' ],
	'shrink'	=> [ 'de_DE' => 'Schrumpft', 'en_US' => 'Shrinks' ],
];
// What the Theme lab says behind the (?) of the two tokens whose value shows only as the preview scrolls
$scrolls = [ 'de_DE' => 'Zeigt sich beim Rollen der Vorschau', 'en_US' => 'Shows as the preview scrolls' ];
$top = [
	'none'		=> [ 'de_DE' => 'Kein', 'en_US' => 'None' ],
	'button'	=> [ 'de_DE' => 'Knopf', 'en_US' => 'Button' ],
];
$preload = [
	'none'		=> [ 'de_DE' => 'Keiner', 'en_US' => 'None' ],
	'veil'		=> [ 'de_DE' => 'Blende', 'en_US' => 'Veil' ],
	'pulse'		=> [ 'de_DE' => 'Logo', 'en_US' => 'Logo' ],
	'sweep'		=> [ 'de_DE' => 'Linie', 'en_US' => 'Line' ],
	'dots'		=> [ 'de_DE' => 'Punkte', 'en_US' => 'Dots' ],
];

return [
	'key'					=> 'reveal',
	'name'				=> [ 'en_US' => 'Reveal', 'de_DE' => 'Bewegung' ],
	'description'	=> [
		'en_US' => 'Reveal moves the images, the columns and the titles of sections into view as the page scrolls, lets the picture of a section drift slower than the page and lets a header that stays at the top shrink as the page scrolls. A button can take the visitor back to the top of the page, an arrow at the foot of a section leads to the next one, and a veil can cover the page until it has loaded, for a moment at most. The movement, its pace and the delay between columns are tokens of the page, so a theme sets them and each can be switched off. Nothing fades in on the first screen, and everything stands still for a visitor who asked for less motion or prints the page.',
		'de_DE' => 'Bewegung lässt Bilder, Spalten und Titel von Abschnitten ins Bild kommen, während die Seite gerollt wird, das Bild eines Abschnitts langsamer wandern als die Seite und einen Kopf, der oben bleibt, beim Rollen schrumpfen. Ein Knopf kann die Besucher zurück an den Anfang der Seite bringen, ein Pfeil am Fuß eines Abschnitts führt zum nächsten, und eine Blende kann die Seite verdecken, bis sie geladen ist, höchstens aber einen Augenblick lang. Die Bewegung, ihr Tempo und der Abstand zwischen den Spalten sind Tokens der Seite, ein Theme stellt sie also ein, und jede lässt sich ausschalten. Auf dem ersten Bildschirm wird nichts eingeblendet, und alles steht still bei Besuchern, die weniger Bewegung eingestellt haben oder die Seite drucken.',
	],
	'manual'			=> [
		'shortcodes' => [
			'[reveal-next]' => [
				'en_US' => 'An arrow at the foot of a section that leads to the next section; it stays hidden where JavaScript does not run and in the last section of the page.',
				'de_DE' => 'Ein Pfeil am Fuß eines Abschnitts, der zum nächsten Abschnitt führt; er bleibt verborgen, wo JavaScript nicht läuft und im letzten Abschnitt der Seite.',
			],
		],
		'markup' => [
			'reveal-item' => [
				'en_US' => 'The class the script puts on an image, a column or a title below the first screen: only an element with it is hidden until it is in view, so a page without the script shows everything.',
				'de_DE' => 'Die Klasse, die das Skript an Bilder, Spalten und Titel unterhalb des ersten Bildschirms setzt: nur ein Element mit ihr bleibt verborgen, bis es im Bild ist, eine Seite ohne Skript zeigt also alles.',
			],
			'reveal-image, reveal-column, reveal-title' => [
				'en_US' => 'The class that says which kind an element is, and with it which token of the page gives its movement: the word of the token is the name of the animation.',
				'de_DE' => 'Die Klasse, die sagt, welche Art ein Element ist und damit, welches Token der Seite seine Bewegung vorgibt: Das Wort des Tokens ist der Name der Animation.',
			],
			'reveal-in' => [
				'en_US' => 'The class the script adds once the element is in view, which starts its movement.',
				'de_DE' => 'Die Klasse, die das Skript ergänzt, sobald das Element im Bild ist; damit beginnt die Bewegung.',
			],
			'reveal-now' => [
				'en_US' => 'The class that shows an element at once, with no movement: for a focus inside it, a jump to an anchor, a page that is printed and a page restored by the back button.',
				'de_DE' => 'Die Klasse, die ein Element sofort und ohne Bewegung zeigt: bei Fokus darin, bei einem Sprung zu einem Anker, beim Drucken und wenn die Seite mit „Zurück“ erneut angezeigt wird.',
			],
			'reveal-top' => [
				'en_US' => 'The class of the button the script adds for the token reveal-top: a real button at the bottom right, shown below the first screen, that takes the visitor back to the top.',
				'de_DE' => 'Die Klasse des Knopfs, den das Skript für das Token reveal-top ergänzt: ein echter Knopf unten rechts, unterhalb des ersten Bildschirms sichtbar, der die Besucher zurück nach oben bringt.',
			],
			'reveal-loaded' => [
				'en_US' => 'The class the script puts on the root of the page once it has loaded, which fades the veil of the token reveal-preload out at once.',
				'de_DE' => 'Die Klasse, die das Skript an die Wurzel der Seite setzt, sobald sie geladen ist; damit blendet sich die Blende des Tokens reveal-preload sofort aus.',
			],
			'reveal-play' => [
				'en_US' => 'The class the script puts on the root of the page in the preview of the Theme lab, so that the veil plays once for a changed value.',
				'de_DE' => 'Die Klasse, die das Skript in der Vorschau des Theme-Labs an die Wurzel der Seite setzt, damit die Blende bei geändertem Wert einmal abgespielt wird.',
			],
			'--reveal-logo' => [
				'en_US' => 'The custom property the script sets on the root of the page for the word pulse: the picture of the logo of the header, which the stylesheet draws in the middle of the veil.',
				'de_DE' => 'Die Eigenschaft, die das Skript beim Wort pulse an die Wurzel der Seite setzt: das Bild des Logos im Kopf, das das Stylesheet in der Mitte der Blende zeigt.',
			],
			'reveal-next' => [
				'en_US' => 'The class of the arrow of the component reveal-next: a link the script points at the next section and shows, hopping twice unless the visitor asked for less motion.',
				'de_DE' => 'Die Klasse des Pfeils der Komponente reveal-next: ein Link, den das Skript auf den nächsten Abschnitt richtet und zeigt; er hüpft zweimal, außer bei Besuchern, die weniger Bewegung eingestellt haben.',
			],
		],
		'routes' => [],
		'panel' => [
			'Tokens: page' => [
				'en_US' => 'The tokens of the page: reveal-image, reveal-column and reveal-title choose none, fade, rise, slide or unfold, reveal-pace the speed and reveal-stagger the delay between columns.',
				'de_DE' => 'Die Tokens der Seite: reveal-image, reveal-column und reveal-title wählen none, fade, rise, slide oder unfold, reveal-pace das Tempo und reveal-stagger den Abstand zwischen den Spalten.',
			],
			'Tokens: section picture' => [
				'en_US' => 'The token reveal-drift chooses none or drift: with drift the picture of a section moves slower than the page.',
				'de_DE' => 'Das Token reveal-drift wählt none oder drift: Mit drift wandert das Bild eines Abschnitts langsamer als die Seite.',
			],
			'Tokens: header' => [
				'en_US' => 'The token reveal-header chooses none or shrink: with shrink a header that stays at the top gets flatter and its logo smaller as the page scrolls.',
				'de_DE' => 'Das Token reveal-header wählt none oder shrink: Mit shrink wird ein Kopf, der oben bleibt, beim Rollen flacher und sein Logo kleiner.',
			],
			'Tokens: back to top' => [
				'en_US' => 'The token reveal-top chooses none or button: with button a button at the bottom right takes the visitor back to the top of the page.',
				'de_DE' => 'Das Token reveal-top wählt none oder button: Mit button bringt ein Knopf unten rechts die Besucher zurück an den Anfang der Seite.',
			],
			'Tokens: loading screen' => [
				'en_US' => 'The token reveal-preload chooses none, veil, pulse, sweep or dots: the page is covered by its background until it has loaded, for 1.5 seconds at most, with the logo, a line or three dots on it.',
				'de_DE' => 'Das Token reveal-preload wählt none, veil, pulse, sweep oder dots: Der Hintergrund verdeckt die Seite bis zum Laden, höchstens 1,5 Sekunden lang, mit Logo, Linie oder drei Punkten darauf.',
			],
		],
		'callbacks' => [],
		'install' => [
			'text/<locale>.php' => [
				'en_US' => 'Puts the name of the button, [[/feature/reveal/top/label]], and the name of the arrow, [[/feature/reveal/next/label]], into the Text panel.',
				'de_DE' => 'Bringt den Namen des Knopfs, [[/feature/reveal/top/label]], und den Namen des Pfeils, [[/feature/reveal/next/label]], ins Panel Texte.',
			],
			'blocks/reveal-hero/' => [
				'en_US' => 'A block: a hero that fills the screen, with the arrow at its foot.',
				'de_DE' => 'Ein Block: ein Hero über die ganze Höhe, am Fuß mit dem Pfeil.',
			],
		],
	],
	// It changes how something already on the page appears, and manages no content of its own - the Features panel files that with the counters and the sliders
	'category'		=> 'ui',
	'version'			=> '1.0.3',
	'nino'				=> '^2.0',
	'requires'		=> [ 'basis' ],
	// Nothing under data/: the feature keeps no record
	'data'				=> [],
	// The stylesheet and the script, into the bundles of the site
	'assets'			=> [ '/features/Reveal/assets/reveal.css', '/features/Reveal/assets/reveal.js' ],
	// The nine tokens of the page, named without the key (the two that show only on scroll carry a hint): the page has them as --page-reveal-<name> while the feature is on, and the kernel writes their defaults
	'page'				=> [
		'image'		=> [ 'kind' => 'choice', 'label' => [ 'de_DE' => 'Bilder', 'en_US' => 'Images' ], 'value' => 'rise', 'options' => $words ],
		'column'	=> [ 'kind' => 'choice', 'label' => [ 'de_DE' => 'Spalten', 'en_US' => 'Columns' ], 'value' => 'rise', 'options' => $words ],
		'title'		=> [ 'kind' => 'choice', 'label' => [ 'de_DE' => 'Titel der Abschnitte', 'en_US' => 'Section titles' ], 'value' => 'fade', 'options' => $words ],
		'pace'		=> [ 'kind' => 'number', 'label' => [ 'de_DE' => 'Tempo', 'en_US' => 'Pace' ], 'value' => '4', 'min' => 1, 'max' => 8, 'step' => .5 ],
		'stagger'	=> [ 'kind' => 'number', 'label' => [ 'de_DE' => 'Spalten nacheinander', 'en_US' => 'Columns one after another' ], 'value' => '1', 'min' => 0, 'max' => 3, 'step' => .5 ],
		'drift'		=> [ 'kind' => 'choice', 'label' => [ 'de_DE' => 'Bild des Abschnitts', 'en_US' => 'Section picture' ], 'value' => 'none', 'options' => $drift, 'hint' => $scrolls ],
		'header'	=> [ 'kind' => 'choice', 'label' => [ 'de_DE' => 'Kopf beim Rollen', 'en_US' => 'Header on scroll' ], 'value' => 'none', 'options' => $header, 'hint' => $scrolls ],
		'top'		=> [ 'kind' => 'choice', 'label' => [ 'de_DE' => 'Nach oben', 'en_US' => 'Back to top' ], 'value' => 'none', 'options' => $top ],
		'preload'	=> [ 'kind' => 'choice', 'label' => [ 'de_DE' => 'Ladeanzeige', 'en_US' => 'Loading screen' ], 'value' => 'none', 'options' => $preload ],
	],
	'settings'		=> [],
];
