<?php
declare(strict_types=1);

// The name of the button of the token reveal-top and the name of the arrow reveal-next, merged into the project's own text/en_US.php at activation (add-only: a key the
// project already has is kept); from then on editors keep it in the Text panel. The script reads it through Nino.content, so
// Reveal::init() publishes the prefix of the button; the template of the arrow reads its own name
return [
	'[[/feature/reveal/next/label]]'	=> 'To the next section',
	'[[/feature/reveal/top/label]]'	=> 'Back to top',
];
