<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Sektion', 'en_US' => 'Section' ],
	'tokens' => [
		'section-wrap.space' => [ 'token' => '--section-wrap-space', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand oben und unten', 'en_US' => 'Space above and below' ] ],
		'section-row.gap' => [ 'token' => '--section-row-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Lücke zwischen den Spalten', 'en_US' => 'Gap between the columns' ] ],
		'section-col.pad' => [ 'token' => '--section-col-pad', 'kind' => 'space', 'label' => [ 'de_DE' => 'Innenabstand der Karte', 'en_US' => 'Padding of the card' ] ],
		'section-col.radius' => [ 'token' => '--section-col-radius', 'kind' => 'length', 'label' => [ 'de_DE' => 'Rundung der Karte', 'en_US' => 'Radius of the card' ] ],
		'section-title.space' => [ 'token' => '--section-title-space', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand unter Titel und Text', 'en_US' => 'Space below title and text' ] ],
		'section-title.size-s' => [ 'token' => '--section-title-size-s', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße klein', 'en_US' => 'Font size, small' ] ],
		'section-title.size' => [ 'token' => '--section-title-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße', 'en_US' => 'Font size' ] ],
		'section-title.size-l' => [ 'token' => '--section-title-size-l', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße groß', 'en_US' => 'Font size, large' ] ],
		'section-title.size-xl' => [ 'token' => '--section-title-size-xl', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße sehr groß', 'en_US' => 'Font size, very large' ] ],
		'section-title.weight' => [ 'token' => '--section-title-weight', 'kind' => 'number', 'min' => 100, 'max' => 900, 'step' => 100, 'label' => [ 'de_DE' => 'Schriftstärke', 'en_US' => 'Font weight' ] ],
		'section-title.leading' => [ 'token' => '--section-title-leading', 'kind' => 'number', 'min' => 0.8, 'max' => 2.4, 'step' => 0.05, 'label' => [ 'de_DE' => 'Zeilenhöhe', 'en_US' => 'Line height' ] ],
		'section-title.transform' => [ 'token' => '--section-title-transform', 'kind' => 'choice', 'options' => [ 'none' => [ 'de_DE' => 'Wie geschrieben', 'en_US' => 'As written' ], 'uppercase' => [ 'de_DE' => 'Großbuchstaben', 'en_US' => 'Capital letters' ] ], 'label' => [ 'de_DE' => 'Schreibweise', 'en_US' => 'Letter case' ] ],
		'section-title.tracking' => [ 'token' => '--section-title-tracking', 'kind' => 'length', 'signed' => true, 'label' => [ 'de_DE' => 'Laufweite', 'en_US' => 'Letter spacing' ] ],
		'section-title.colour' => [ 'token' => '--section-title-colour', 'kind' => 'colour', 'label' => [ 'de_DE' => 'Farbe', 'en_US' => 'Colour' ] ],
		'section-title.rule' => [ 'token' => '--section-title-rule', 'kind' => 'length', 'label' => [ 'de_DE' => 'Linie unter dem Titel', 'en_US' => 'Rule below the title' ] ],
		'section-subtitle.size' => [ 'token' => '--section-subtitle-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße', 'en_US' => 'Font size' ] ],
		'section-subtitle.weight' => [ 'token' => '--section-subtitle-weight', 'kind' => 'number', 'min' => 100, 'max' => 900, 'step' => 100, 'label' => [ 'de_DE' => 'Schriftstärke', 'en_US' => 'Font weight' ] ],
		'section-subtitle.transform' => [ 'token' => '--section-subtitle-transform', 'kind' => 'choice', 'options' => [ 'none' => [ 'de_DE' => 'Wie geschrieben', 'en_US' => 'As written' ], 'uppercase' => [ 'de_DE' => 'Großbuchstaben', 'en_US' => 'Capital letters' ] ], 'label' => [ 'de_DE' => 'Schreibweise', 'en_US' => 'Letter case' ] ],
		'section-subtitle.tracking' => [ 'token' => '--section-subtitle-tracking', 'kind' => 'length', 'signed' => true, 'label' => [ 'de_DE' => 'Laufweite', 'en_US' => 'Letter spacing' ] ],
		'section-subtitle.colour' => [ 'token' => '--section-subtitle-colour', 'kind' => 'colour', 'label' => [ 'de_DE' => 'Farbe', 'en_US' => 'Colour' ] ],
		'section-row.narrow' => [ 'token' => '--section-row-narrow', 'kind' => 'length', 'label' => [ 'de_DE' => 'Breite einer schmalen Reihe', 'en_US' => 'Width of a narrow row' ] ],
		'section-row.wide' => [ 'token' => '--section-row-wide', 'kind' => 'length', 'label' => [ 'de_DE' => 'Breite einer breiten Reihe', 'en_US' => 'Width of a wide row' ] ],
		'section-col.line' => [ 'token' => '--section-col-line', 'kind' => 'length', 'label' => [ 'de_DE' => 'Stärke der Linie der Karte', 'en_US' => 'Width of the line of the card' ] ],
	],
];
