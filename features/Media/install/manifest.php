<?php
declare(strict_types=1);

// The unit \Nino\Features::activate() applies, add-only (see
// docs/features.md, "The install unit"). Media ships no template, no route
// and no config default of its own: the components downloads, audio and video
// are in components/ and the blocks in blocks/media-downloads/,
// blocks/media-audio/ and blocks/media-video/. All this unit carries is the sentences the
// Builder shows in place of a component that has nothing to draw and the word
// of the link of audio, merged into text/<locale>.php for every available
// locale.
return [];
