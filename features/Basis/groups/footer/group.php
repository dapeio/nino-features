<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Fußbereich', 'en_US' => 'Footer' ],
	'tokens' => [
		'footer-wrap.space' => [ 'token' => '--footer-wrap-space', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand oben und unten', 'en_US' => 'Space above and below' ] ],
		'footer-col.gap' => [ 'token' => '--footer-col-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Lücke zwischen den Spalten', 'en_US' => 'Gap between the columns' ] ],
		'footer-wrap.size' => [ 'token' => '--footer-wrap-size', 'kind' => 'text', 'label' => [ 'de_DE' => 'Schriftgröße', 'en_US' => 'Font size' ] ],
		'footer-logo.height' => [ 'token' => '--footer-logo-height', 'kind' => 'length', 'label' => [ 'de_DE' => 'Höhe des Logos', 'en_US' => 'Height of the logo' ] ],
		'footer-wrap.line' => [ 'token' => '--footer-wrap-line', 'kind' => 'length', 'label' => [ 'de_DE' => 'Stärke der Linie über dem Fußbereich', 'en_US' => 'Width of the line above the footer' ] ],
		'footer-legal.direction' => [ 'token' => '--footer-legal-direction', 'kind' => 'choice', 'options' => [ 'row' => [ 'de_DE' => 'In einer Zeile', 'en_US' => 'In one line' ], 'column' => [ 'de_DE' => 'Untereinander und mittig', 'en_US' => 'Stacked and centred' ] ], 'label' => [ 'de_DE' => 'Anordnung', 'en_US' => 'Arrangement' ] ],
		'footer-nav.direction' => [ 'token' => '--footer-nav-direction', 'kind' => 'choice', 'options' => [ 'row' => [ 'de_DE' => 'Nebeneinander', 'en_US' => 'Side by side' ], 'column' => [ 'de_DE' => 'Untereinander', 'en_US' => 'Stacked' ] ], 'label' => [ 'de_DE' => 'Richtung', 'en_US' => 'Direction' ] ],
		'footer-logo.grayscale' => [ 'token' => '--footer-logo-grayscale', 'kind' => 'number', 'min' => 0, 'max' => 1, 'step' => 0.05, 'label' => [ 'de_DE' => 'Graustufen', 'en_US' => 'Greyscale' ] ],
		'footer-logo.opacity' => [ 'token' => '--footer-logo-opacity', 'kind' => 'number', 'min' => 0.5, 'max' => 1, 'step' => 0.05, 'label' => [ 'de_DE' => 'Deckkraft', 'en_US' => 'Opacity' ] ],
	],
];
