<?php
declare(strict_types=1);

return [
	'group'      => 'social',
	'label'      => [ 'de_DE' => 'Social-Links', 'en_US' => 'Social links' ],
	'icon'       => 'share-2',
	'in'         => [ 'flow', 'footer-col', 'header-actions' ],
	'preview'    => 'block',
	'looks'      => [ 'badges', 'outline' ],
	'labels'     => [
		'regular' => [ 'de_DE' => 'Schlicht', 'en_US' => 'Plain' ],
		'badges'  => [ 'de_DE' => 'Plaketten', 'en_US' => 'Badges' ],
		'outline' => [ 'de_DE' => 'Umriss', 'en_US' => 'Outline' ],
	],
	'attributes' => [
		'only'    => [ 'type' => 'string', 'default' => '', 'label' => [ 'de_DE' => 'Nur diese', 'en_US' => 'Only these' ], 'hint' => [ 'de_DE' => 'Element-IDs mit Komma, etwa instagram,youtube. Die Reihenfolge bleibt die des Felds Position. Bei „Diese Seite teilen“ sind es die Namen der Ziele, etwa whatsapp,mail, in der Reihenfolge der Einstellung.', 'en_US' => 'Element IDs with a comma, such as instagram,youtube. The order stays the one of the field Position. With "Share this page" they are the names of the targets, such as whatsapp,mail, in the order of the setting.' ] ],
		'exclude' => [ 'type' => 'string', 'default' => '', 'label' => [ 'de_DE' => 'Weglassen', 'en_US' => 'Leave out' ], 'hint' => [ 'de_DE' => 'Element-IDs mit Komma. Bei „Diese Seite teilen“ sind es die Namen der Ziele, etwa facebook.', 'en_US' => 'Element IDs with a comma. With "Share this page" they are the names of the targets, such as facebook.' ] ],
		'show'    => [ 'type' => 'choice', 'options' => [ 'icon', 'text', 'both' ], 'default' => 'icon', 'labels' => [ 'icon' => [ 'de_DE' => 'Icon', 'en_US' => 'Icon' ], 'text' => [ 'de_DE' => 'Name', 'en_US' => 'Name' ], 'both' => [ 'de_DE' => 'Icon und Name', 'en_US' => 'Icon and name' ] ], 'label' => [ 'de_DE' => 'Gezeigt', 'en_US' => 'Shown' ], 'hint' => [ 'de_DE' => 'Beim Icon allein trägt der Link seinen Namen für Vorleseprogramme.', 'en_US' => 'With the icon alone the link still carries its name for screen readers.' ] ],
		'size'    => [ 'type' => 'choice', 'options' => [ 'regular', 'small', 'large' ], 'default' => 'regular', 'labels' => [ 'regular' => [ 'de_DE' => 'Wie die Seite', 'en_US' => 'As the page' ], 'small' => [ 'de_DE' => 'Klein', 'en_US' => 'Small' ], 'large' => [ 'de_DE' => 'Groß', 'en_US' => 'Large' ] ], 'label' => [ 'de_DE' => 'Größe', 'en_US' => 'Size' ] ],
		'share'   => [ 'type' => 'bool', 'default' => false, 'class' => false, 'label' => [ 'de_DE' => 'Diese Seite teilen', 'en_US' => 'Share this page' ], 'hint' => [ 'de_DE' => 'Statt der Profile zeigt die Liste Links, mit denen Besucher diese Seite weitergeben. Die Ziele wählst und ordnest Du in den Einstellungen des Features.', 'en_US' => 'Instead of the profiles the list shows links that visitors use to pass this page on. You choose and order the targets in the settings of the feature.' ] ],
	],
];
