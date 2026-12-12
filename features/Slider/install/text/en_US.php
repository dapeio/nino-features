<?php
declare(strict_types=1);

// The words of the slider, merged into the project's own text/en_US.php at
// activation (add-only: a key the project already has is kept); from then on
// editors keep them in the Text panel. They stand in the template of the
// slider as text fills, escaped. The points put the number of the slide and
// the count of the slides in for %d, in that order.
return [
	'[[/feature/slider/button/previous]]'	=> 'Previous',
	'[[/feature/slider/button/next]]'		=> 'Next',
	'[[/feature/slider/button/point]]'		=> 'Slide %d of %d',
	'[[/feature/slider/region/name]]'		=> 'Slider',
	'[[/feature/slider/region/role]]'		=> 'carousel',
];
