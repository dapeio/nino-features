<?php
declare(strict_types=1);

// The signs a number is written with - merged into the project's text/en_US.php on every activation (add-only: a key the
// project already has stays, one it lacks is added); editors keep them current in the Text panel from then on.
return [

	/*	The counter writes its final value with these two, on the page and in the data the script counts with, so that
		the figure in the middle of the count looks like the one at its end	*/
	'[[/feature/counter/number/decimal]]'		=> '.',
	'[[/feature/counter/number/thousands]]'	=> ',',
];
