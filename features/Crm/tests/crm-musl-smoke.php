<?php
declare(strict_types=1);

/**
 *	Nino features
 *	crm-musl-smoke.php					What only the glibc knows is not in the code of the CRM and of the packages it is made of: no //TRANSLIT and no //IGNORE of iconv (the iconv of musl gives false for them, and no
 *															call of iconv at all stands in the code), no GLOB_BRACE, no strptime(, no setlocale(. The folders are read from the file system - Crm, every Crm* package, Pdf, Members, Events, Files
 *															and Sign - and every place found is named with its file and line. The tests of a package are no code of it.
 *															And what the CRM does with a letter that ISO-8859-1 has no sign for, in the initials of its icons: it is left out, the same on every server.
 *
 *	Usage: php features/Crm/tests/crm-musl-smoke.php
 *	       NINO_ROOT=../nino php features/Crm/tests/crm-musl-smoke.php
 */

$root = getenv( 'NINO_ROOT' ) ?: dirname( __DIR__, 3 );

require $root. '/tests/harness.php';

$a = ninoSandbox( 'crm-musl' );

// The folders of the packages, from the file system: Crm and each Crm* of the catalogue, and the six named
$catalogue = dirname( __DIR__, 2 );
$folders = array_merge( glob( $catalogue. '/Crm*', GLOB_ONLYDIR ) ?: [], array_filter( array_map( static fn( string $name ): string => $catalogue. '/'. $name, [ 'Pdf', 'Members', 'Events', 'Files', 'Sign' ] ), 'is_dir' ) );
$names = array_map( 'basename', $folders );

// Only the code: a file of a tests folder is no code of the package
$pattern = '#//TRANSLIT|//IGNORE|GLOB_BRACE|strptime\(|setlocale\(|\biconv\s*\(#';
$found = [];
$read = 0;

foreach( $folders as $folder )
	foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {

		if( $file->getExtension() !== 'php' || str_contains( $file->getPathname(), '/tests/' ) === true )
			continue;

		$read++;

		foreach( explode( "\n", (string) file_get_contents( $file->getPathname() ) ) as $line => $text )
			if( preg_match( $pattern, $text ) === 1 )
				$found[] = substr( $file->getPathname(), strlen( $catalogue ) + 1 ). ':'. ( $line + 1 );
	}

// The folders are not an empty list: a glob that finds nothing would pass for ever
check( 'the folders read are the CRM, every package of the CRM, the PDF, the members, the events, the files and the signatures, and files are read in them', in_array( 'Crm', $names, true ) === true && in_array( 'CrmDocuments', $names, true ) === true && in_array( 'CrmPdf', $names, true ) === true
	&& array_diff( [ 'Pdf', 'Members', 'Events', 'Files', 'Sign' ], $names ) === [] && count( $names ) >= 10 && $read > 100 );
check( 'nothing of the glibc alone is in the code of them: no //TRANSLIT, no //IGNORE, no call of iconv, no GLOB_BRACE, no strptime(, no setlocale('. ( $found === [] ? '' : ' - found: '. implode( ', ', $found ) ), $found === [] );

// The letters of an icon are drawn with the font of GD, which has ISO-8859-1: a letter it has no sign for is left out and nothing is written in its place, and where nothing is left it is a question mark. The drawing is private to the class and has no
// route of its own in a sandbox that holds no app, so it is asked as it stands (the bytes of the PNG are the answer: the same letters are the same bytes)
$draw = new \ReflectionMethod( \Nino\Modules\Crm\Surface\Icons::class, 'draw' );
$brand = '#1c5db8';
$png = static fn( string $letters ): ?string => $draw->invoke( null, $letters, $brand );

check( 'the initials of an icon are drawn: a PNG for Ö, for ÄÖ and for a question mark, and the letters with an umlaut are other letters than their plain ones', ( $png( 'Ö' ) ?? '' ) !== '' && str_starts_with( (string) $png( 'ÄÖ' ), "\x89PNG" ) === true && $png( 'ÄÖ' ) !== $png( 'AO' ) && $png( 'Ö' ) !== $png( 'O' ) && $png( 'Ö' ) !== $png( '?' ) );
check( 'a letter ISO-8859-1 has no sign for is left out of them - an l with a stroke, the euro sign, a face, a Greek capital - and the others stay as they are, whatever the iconv of the server does with it', $png( 'ŁÖ' ) === $png( 'Ö' ) && $png( 'Ö€' ) === $png( 'Ö' ) && $png( "A\u{1F600}" ) === $png( 'A' ) && $png( 'ΩÄ' ) === $png( 'Ä' ) );
check( '...and where nothing is left, a question mark is drawn', $png( 'Ł' ) === $png( '?' ) && $png( "\u{1F600}" ) === $png( '?' ) && $png( 'Ωω' ) === $png( '?' ) );
$before = mb_substitute_character();
mb_substitute_character( 'long' );
$png( 'ŁÖ' );
$after = mb_substitute_character();
mb_substitute_character( $before );
check( '...and the substitute character of the process is what it was before the drawing', $after === 'long' );

echo "\n";
ninoDone( $a );
