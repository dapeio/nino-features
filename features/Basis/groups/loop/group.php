<?php
declare(strict_types=1);

// A group of its own, and not 'section' or 'collection': the style bundle holds the parts in the order of the first component of
// each group, so a loop in 'section' moves the part of 'section' forward, where .text { max-width } wins against .section-col > *
// and nine pages of the catalogue draw other sizes; and a Collections without the loop would lose the whole group it stands in
return [
	'label' => [ 'de_DE' => 'Schleife', 'en_US' => 'Loop' ],
	'tokens' => [],
];
