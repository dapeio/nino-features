<?php
declare(strict_types=1);

/**
 *	Nino features
 *	wording.php		What basis-smoke.php and basis-pages-smoke.php share: a page compared with the file of a fixture byte for byte - but for the words of the
 *								site the page shows. The words are content: the fixture was drawn with the words of its day, and a sentence an author rewrites is no
 *								change of the drawing. Where the page shows a word of the site, the fixture may hold another one; everything else is held to the byte.
 *
 *								Required by the suites after the harness. Not run by itself.
 */

/**
 *	Whether a page is drawn as its fixture has it, but for the words of the site: every place where the page shows one of the words may hold other
 *	words in the fixture - the same ones wherever the page shows that word, and other ones for each other word -, and every other byte is the
 *	fixture's. So a page that differs anywhere else differs, and so does one that shows a word of the site where the fixture has none, one word
 *	where the fixture has two, a word on two lines, or a word where the fixture holds another word of the site. A word of fewer than four bytes
 *	is not looked for: the rewriting of a wording leaves such a word as it is, and it is too short to be told from the markup around it
 *
 *	@param		string		$page					What is drawn
 *	@param		string		$fixture			What the fixture holds
 *	@param		array			$words				The words of the site as the page shows them
 *
 *	@return 	bool
 */
function basisDrawnAs( string $page, string $fixture, array $words ): bool {

	$words = array_values( array_unique( array_filter( array_map( 'strval', $words ), static fn( string $word ): bool => strlen( $word ) >= 4 && str_contains( $word, "\n" ) === false ) ) );

	if( $words === [] )
		return $page === $fixture;

	// The longest word first, so that a word that is part of another is not looked for inside it
	usort( $words, static fn( string $a, string $b ): int => strlen( $b ) <=> strlen( $a ) );

	$parts = preg_split( '/('. implode( '|', array_map( static fn( string $word ): string => preg_quote( $word, '/' ), $words ) ). ')/', $page, -1, PREG_SPLIT_DELIM_CAPTURE );
	$groups = [];
	$pattern = '';

	foreach( (array) $parts as $at => $part ) {

		if( $at % 2 === 0 ) {
			$pattern .= preg_quote( (string) $part, '/' );
			continue;
		}

		// The first place of a word takes the words of the fixture there, every other place of the same word has the same
		if( isset( $groups[$part] ) === true ) {
			$pattern .= '\g{'. $groups[$part]. '}';
			continue;
		}

		$groups[$part] = count( $groups ) + 1;
		$pattern .= '([^\n]+?)';
	}

	if( preg_match( '/\A'. $pattern. '\z/s', $fixture, $found ) !== 1 )
		return false;

	// Two words of the site are two words of the fixture, and where the fixture holds a word of the site, the page shows that word and no other
	$held = array_slice( $found, 1 );

	foreach( $groups as $word => $group )
		if( $held[$group - 1] !== (string) $word && in_array( $held[$group - 1], $words, true ) === true )
			return false;

	return count( array_unique( $held ) ) === count( $held );
}
