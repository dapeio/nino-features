<?php
declare(strict_types=1);

// The words the site says - merged into the project's own text/en_US.php on
// every activation, add-only: a key the project already has stays. From then on
// an editor keeps them current in the Text panel and never opens a feature
// directory. The panel's own words are a different set, in features/Hello/text/.
return [

	// The words of the page the route /hello answers: its name in the Builder and the Routes panel, its title and its description
	'[[/_nino/webpage/hello/name]]'	=> 'Hello World',
	'[[/_nino/webpage/hello/title]]'	=> 'Hello World',
	'[[/_nino/webpage/hello/description]]'	=> 'A greeting that a feature stores and shows.',

	'[[/template/page-hello/intro/title]]'	=> 'Hello World',
	'[[/template/page-hello/intro/text]]'	=> 'This page and the greeting below it came with a feature. Both are yours now: you edit the words in the Text panel, and the page lives in templates/page-hello.tpl.',
];
