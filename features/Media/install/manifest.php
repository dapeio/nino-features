<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see
// docs/features.md, "The install unit"). Media ships no template, no route
// and no config default of its own: the component is in components/downloads/
// and the block in blocks/media-downloads/. All this unit carries is the two
// sentences the Builder shows in place of a list that has nothing to list,
// merged into text/<locale>.php for every available locale.
return [];
