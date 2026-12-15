<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see
// docs/features.md, "The install unit"). Media ships no template, no route
// and no config default of its own: the components are in components/ and the
// block in blocks/media-downloads/. All this unit carries is the sentences the
// Builder shows in place of a component that has nothing to draw and the word
// of the link of audio, merged into text/<locale>.php for every available
// locale.
return [];
