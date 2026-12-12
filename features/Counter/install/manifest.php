<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see
// docs/features.md, "The install unit"). Counter ships no template, no route and
// no config default of its own: the component is in components/counter/ and the
// block in blocks/counter-row/. All this unit carries is the decimal sign and the
// thousands sign of each language, merged into text/<locale>.php.
return [];
