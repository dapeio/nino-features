<?php
declare(strict_types=1);

return [
	'label' => [ 'de_DE' => 'Inhaltsverzeichnis', 'en_US' => 'Table of contents' ],
	'tokens' => [
		'toc.indent' => [ 'token' => '--toc-indent', 'kind' => 'space', 'label' => [ 'de_DE' => 'Einzug der Unterebene', 'en_US' => 'Indent of the sub-level' ] ],
		'toc.gap'    => [ 'token' => '--toc-gap', 'kind' => 'space', 'label' => [ 'de_DE' => 'Abstand der Einträge', 'en_US' => 'Space between the entries' ] ],
		'toc.space'  => [ 'token' => '--toc-space', 'kind' => 'space', 'label' => [ 'de_DE' => 'Innenabstand des Verzeichnisses', 'en_US' => 'Space inside the table of contents' ] ],
	],
];
