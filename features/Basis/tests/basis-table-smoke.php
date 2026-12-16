<?php
declare(strict_types=1);

/**
 *	Nino features
 *	basis-table-smoke.php	Contract test for the component table of Basis - a table from one text, drawn by the real renderer, from a call (text="...") and from a
 *												text the way the Text panel stores it (\Nino\Text::sanitizeValue( ..., 'lines' )):
 *
 *													A. what the renderer is given, and how the text is cut: a line is a row, a tab or " | " in a text that stands directly in the value divides
 *														 cells, a bar or a tab in a tag, in an address or with no space beside it divides nothing
 *													B. what is written: escaped text, the tags of the value and no other, brackets as entities, empty cells that stay cells, rows that are
 *														 left out, rows padded to the longest, the empty corner of a table pasted from a spreadsheet
 *													C. the markup: box, caption or name, head, row heads, the class of the numbers
 *													D. nothing where there is no cell; the place of the table - in a column, in a tab, in an accordion
 *													E. rows and cells of their own and a loop of rows over elements: the head, the heads of the rows and the numbers by the table that holds them, the rows of a text first,
 *														 a cell that stays a cell where it has no text, no box round a row under a filter, the place of a row and of a cell, the depth in a tab
 *
 *	Usage: php features/Basis/tests/basis-table-smoke.php
 *				 NINO_ROOT=../nino php features/Basis/tests/basis-table-smoke.php
 */

require __DIR__. '/prepare.php';

require $root. '/tests/harness.php';
require __DIR__. '/support.php';

$ignored = ninoWarnings();
$basisDir = basisUnderTest();

/**
 *	A project with Basis (and the feature of the tabs, where a table is put into a tab) on, the words of Basis in both languages
 *
 *	@param		string		$locale
 *	@param		bool			$words				Whether the words of Basis are in the texts of the project
 *
 *	@return 	array										$appData
 */
function tableSite( string $locale = 'en_US', bool $words = true ): array {

	$appData = ninoSandbox( 'basis-table' );
	$appData['./nino/filesystem/path'] = $GLOBALS['root'];
	$appData['./nino/locales/current'] = $locale;
	$appData['/nino/modules'] = [ '\\Nino\\Modules\\Basis', '\\Nino\\Modules\\Tabs', '\\Nino\\Modules\\Collections' ];

	foreach( $words === true ? [ 'de_DE', 'en_US' ] : [] as $language ) {

		$fills = [];

		foreach( (array) include basisUnderTest(). '/install/text/'. $language. '.php' as $key => $text )
			$fills[trim( (string) $key, '[]' )] = $text;

		\Nino\Html::addFills( $appData, $fills, $language );
	}

	\Nino\Features::registerComponents( $appData );
	\Nino\Features::registerParts( $appData );

	return $appData;
}

/**
 *	A source drawn the way a page is, in the template page-table, with the counts of the request at the start
 *
 *	@param		array 		&$appData			(reference) A project of tableSite()
 *	@param		string		$source				html+
 *
 *	@return 	string
 */
function tableDraw( array &$appData, string $source ): string {

	unset( $appData['./nino/components/count'] );
	$notes = [];

	return \Nino\Components::render( $appData, \Nino\Markup::parse( $source, \Nino\Components::containers( $appData ), $notes ), [ 'template' => 'page-table' ] );
}

/**
 *	A text drawn as a table twice: written in the call, and stored as the Text panel stores it and read from its key
 *
 *	@param		array 		&$appData			(reference) A project of tableSite()
 *	@param		string		$text					What was typed, with tabs and line feeds
 *	@param		string		$attributes		More attributes of the call
 *
 *	@return 	array											[ drawn from the call, drawn from the stored text ]
 */
function tableBoth( array &$appData, string $text, string $attributes = '' ): array {

	static $count = 0;
	$count++;

	$call = tableDraw( $appData, '[table'. $attributes. ' text="'. str_replace( [ '\\', '"', "\n" ], [ '\\\\', '\\"', '<br>' ], $text ). '"][/table]' );

	\Nino\Html::addFills( $appData, [ '/template/page-table/t/words'. $count => \Nino\Text::sanitizeValue( $text, 'lines' ) ], 'en_US' );
	$stored = tableDraw( $appData, '[section-wrap id="t"][table ~words'. $count. $attributes. '][/table][/section-wrap]' );

	return [ $call, preg_match( '#<div class="table-wrap".*</table></div>#s', $stored, $found ) === 1 ? $found[0] : $stored ];
}

/**
 *	The cells of the tables a drawing holds, as one short word each: the tag, the scope of a heading, a # for a number, then what stands in it
 *
 *	@param		string		$html
 *
 *	@return 	array											A list of rows (a list of cells), of the first table
 */
function tableCells( string $html ): array {

	$rows = [];

	preg_match_all( '#<tr(?: data-collection-value="[^"]*")? class="table-row">(.*?)</tr>#s', $html, $lines );

	foreach( $lines[1] as $line ) {

		preg_match_all( '#<(th|td) class="table-cell( table-cell--number)?"(?: scope="(col|row)")?>(.*?)</\1>#s', $line, $cells, PREG_SET_ORDER );
		$rows[] = array_map( static fn( array $cell ): string => $cell[1]. ( $cell[3] ?? '' ? ':'. $cell[3] : '' ). ( $cell[2] !== '' ? '#' : '' ). ':'. $cell[4], $cells );
	}

	return $rows;
}

/**
 *	The renderer called with a value as the register would have handed it over, and nothing else
 *
 *	@param		array 		&$appData			(reference) A project of tableSite()
 *	@param		string		$value
 *	@param		array			$args					Attributes that are not the defaults
 *
 *	@return 	string
 */
function tableRender( array &$appData, string $value, array $args = [] ): string {

	unset( $appData['./nino/components/count'] );

	return \Nino\Modules\Basis::componentTable( $appData, $args + [ 'value' => $value, 'source' => '', 'class' => 'table', 'look' => 'regular', 'lang' => '', 'head' => '1', 'rowhead' => '0', 'caption' => '', 'numbers' => 'auto' ], '', [] );
}

$appData = tableSite();
$schema = \Nino\Components::components( $appData )['table'] ?? [];

echo "A. The component, and how a text is cut\n";

check( 'table is a component of the group table that takes a text of the format lines, which may be empty where it holds rows, stands in the flow and in a filter, holds its children itself and offers the rows and a loop, is previewed as a table, and has head, rowhead, caption and numbers',
	( $schema['group'] ?? '' ) === 'table' && ( $schema['source'] ?? '' ) === 'text' && ( $schema['format'] ?? '' ) === 'lines' && ( $schema['optional'] ?? false ) === true && ( $schema['in'] ?? [] ) === [ 'flow', 'collection-filter' ]
	&& ( $schema['offers'] ?? [] ) === [ 'table', 'loop' ] && ( $schema['children'] ?? '' ) === 'nodes'
	&& ( $schema['preview'] ?? '' ) === 'table' && array_keys( $schema['attributes'] ?? [] ) === [ 'head', 'rowhead', 'caption', 'numbers' ]
	&& $schema['attributes']['head']['default'] === true && $schema['attributes']['rowhead']['default'] === false && $schema['attributes']['caption']['default'] === ''
	&& $schema['attributes']['numbers']['options'] === [ 'auto', 'off' ] && $schema['attributes']['numbers']['default'] === 'auto' );

$groups = \Nino\Components::groups( $appData );
check( 'the group table has the tokens pad and line, and its standard part keeps the rule of mixing', array_keys( $groups['table']['tokens'] ?? [] ) === [ 'table.pad', 'table.line' ]
	&& \Nino\Components::partProblems( (string) file_get_contents( $basisDir. '/groups/table/part/part.css' ), [ 'table' ] ) === [] );

$tabs = [ "Service\tPrice\nAdvice\t90 €\nVisit\t240 €", "Service | Price\nAdvice | 90 €\nVisit | 240 €" ];
$expected = [ [ 'th:col:Service', 'th:col:Price' ], [ 'td:Advice', 'td#:90 €' ], [ 'td:Visit', 'td#:240 €' ] ];

foreach( [ 'a tab' => $tabs[0], 'a bar with a space on each side' => $tabs[1] ] as $label => $text ) {

	[ $call, $stored ] = tableBoth( $appData, $text );
	check( 'a line is a row and '. $label. ' divides the cells - from the call and from the stored text, which draw the same', tableCells( $call ) === $expected && $call === $stored );
}

[ $call, $stored ] = tableBoth( $appData, "A | <a href=\"https://x.y/a|b\">l | k</a>\nB | C" );
check( 'a bar in the text and in the address of a link divides nothing: the link is one cell',
	tableCells( $call ) === [ [ 'th:col:A', 'th:col:<a href="https://x.y/a|b">l | k</a>' ], [ 'td:B', 'td:C' ] ] && $call === $stored );

[ $call, $stored ] = tableBoth( $appData, "<strong>a | b</strong> | c\nd | <em>e</em>" );
check( 'a bar in a tag divides nothing, a bar beside a tag does', tableCells( $call ) === [ [ 'th:col:<strong>a | b</strong>', 'th:col:c' ], [ 'td:d', 'td:<em>e</em>' ] ] && $call === $stored );

[ $call, $stored ] = tableBoth( $appData, "A|B | C\nD | E|F" );
check( 'a bar with no space beside it divides nothing', tableCells( $call ) === [ [ 'th:col:A|B', 'th:col:C' ], [ 'td:D', 'td:E|F' ] ] && $call === $stored );

[ $call, $stored ] = tableBoth( $appData, "<a href=\"/x\">L\tK</a>\tz\n1\t2" );
check( 'a tab in the text of a link divides nothing, the tab after it does', tableCells( $call ) === [ [ 'th:col:<a href="/x">L'. "\t". 'K</a>', 'th:col:z' ], [ 'td#:1', 'td#:2' ] ] && $call === $stored );

echo "\nB. What is written\n";

[ $call, $stored ] = tableBoth( $appData, "&lt;b&gt; | &lt;script&gt;alert(1)&lt;/script&gt;\nx &amp; y | \"q\"" );
check( 'a tag spelled as text stays text, an ampersand and a quote are entities',
	tableCells( $call ) === [ [ 'th:col:&lt;b&gt;', 'th:col:&lt;script&gt;alert(1)&lt;/script&gt;' ], [ 'td:x &amp; y', 'td:&quot;q&quot;' ] ] && $call === $stored && str_contains( $call, '<script' ) === false );

[ $call, $stored ] = tableBoth( $appData, "[button text=\"x\"] | [[/feature/basis/table/label]]\n[text text=\"y\"] | z" );
check( 'a bracket in a cell is an entity and no call: no button, no text and no fill is drawn from it',
	str_contains( $call, '<span class="button"' ) === false && str_contains( $call, 'class="text"' ) === false && str_contains( $stored, '<span class="button"' ) === false && str_contains( $stored, 'class="text"' ) === false
	&& str_contains( $call, '[' ) === false && str_contains( $stored, '[' ) === false && str_contains( $stored, '&#91;text text=&quot;y&quot;&#93;' ) === true );

// The renderer asked for what the register would never hand it: the cells are written from the nodes, so a tag that is none of the value's, an attribute and an address that is none do not come out
$written = tableRender( $appData, 'x<script>alert(1)</script>y | <a href="javascript:alert(1)" onclick="y()">l</a><br><img src=x onerror=y> | <b>b</b> <a href="//evil.example/" class="z">e</a> <span style="x">s</span> [button]', [ 'head' => '0' ] );
check( 'a tag the value may not hold is no tag, an attribute but the address of a link is none, an address that leads off the site is none, a script holds no text, and a bracket is an entity',
	tableCells( $written ) === [ [ 'td:xy', 'td:l' ], [ 'td:', 'td:b e <span>s</span> &#91;button&#93;' ] ]
	&& preg_match( '/onclick|onerror|javascript|<script|<img|<b>|style=|class="z"|evil/', $written ) === 0 );
check( 'the text inside a tag is escaped: a tag spelled in it is text, a bracket is an entity',
	tableCells( tableRender( $appData, '<strong>&lt;img src=x onerror=alert(1)&gt;</strong> | <strong>[button]</strong> | <em>[[x]]</em>', [ 'head' => '0' ] ) )
	=== [ [ 'td:<strong>&lt;img src=x onerror=alert(1)&gt;</strong>', 'td:<strong>&#91;button&#93;</strong>', 'td:<em>&#91;&#91;x&#93;&#93;</em>' ] ] );
[ $call, $stored ] = tableBoth( $appData, "<strong>&lt;img src=x onerror=alert(1)&gt;</strong> | <em>[button]</em>" );
check( 'the same from a call and from the stored text', str_contains( $call, '<strong>&lt;img src=x onerror=alert(1)&gt;</strong>' ) === true && str_contains( $call, '<img' ) === false && $call === $stored );
check( 'an address with brackets is written with them as entities, and an address of a page of the site is no link',
	tableCells( tableRender( $appData, '<a href="/a[1]">l</a> | <a href="page:/x">p</a>', [ 'head' => '0' ] ) ) === [ [ 'td:<a href="/a&#91;1&#93;">l</a>', 'td:p' ] ] );
check( 'a bar straight after a tag, and a row that starts with a tag, divide nothing; a bar with its spaces after a tag does',
	tableCells( tableRender( $appData, '<strong>A</strong>| B<br><em>C</em>| D', [ 'head' => '0' ] ) ) === [ [ 'td:<strong>A</strong>| B' ], [ 'td:<em>C</em>| D' ] ]
	&& tableCells( tableRender( $appData, '<strong>A</strong> | B', [ 'head' => '0' ] ) ) === [ [ 'td:<strong>A</strong>', 'td:B' ] ] );
check( 'a line break inside a tag of the value stays a line break of that cell',
	tableCells( tableRender( $appData, 'a | <strong>c<br>d</strong>', [ 'head' => '0' ] ) ) === [ [ 'td:a', 'td:<strong>c<br>d</strong>' ] ] );
check( 'a link of the value is written with its address checked and escaped: a path, an address and an anchor stay, a quote in it is an entity',
	tableCells( tableRender( $appData, '<a href="/a?b=1&amp;c=2">p</a> | <a href="https://x.y/a">h</a> | <a href="#top">t</a> | <a href="mailto:a@b.c">m</a> | <a href="/a&quot;b">q</a>', [ 'head' => '0' ] ) )
	=== [ [ 'td:<a href="/a?b=1&amp;c=2">p</a>', 'td:<a href="https://x.y/a">h</a>', 'td:<a href="#top">t</a>', 'td:<a href="mailto:a@b.c">m</a>', 'td:<a href="/a&quot;b">q</a>' ] ] );

[ $call, $stored ] = tableBoth( $appData, "A\t\tC\nD |  | F\nG | | I" );
check( 'an empty cell is a cell: two tabs, two bars with two spaces and two bars with one space between them each leave an empty cell',
	tableCells( $call ) === [ [ 'th:col:A', 'th:col:', 'th:col:C' ], [ 'td:D', 'td:', 'td:F' ], [ 'td:G', 'td:', 'td:I' ] ] && $call === $stored );

[ $call, $stored ] = tableBoth( $appData, "  A  \t  B  \n\n  C | D  \n" );
check( 'the space at the edge of a cell is cut, a line with nothing in it is no row, and the lines of the text end the table where the text does',
	tableCells( $call ) === [ [ 'th:col:A', 'th:col:B' ], [ 'td:C', 'td:D' ] ] && $call === $stored );
check( 'a row with empty cells only is no row either',
	tableCells( tableRender( $appData, 'A | B<br> | <br>C | D' ) ) === [ [ 'th:col:A', 'th:col:B' ], [ 'td:C', 'td:D' ] ] );

[ $call, $stored ] = tableBoth( $appData, "A | B\nD\nE | F | G\nH | I | J | K" );
check( 'a row shorter than the longest is padded with empty cells on its right, the head too',
	tableCells( $call ) === [ [ 'th:col:A', 'th:col:B', 'th:col:', 'th:col:' ], [ 'td:D', 'td:', 'td:', 'td:' ], [ 'td:E', 'td:F', 'td:G', 'td:' ], [ 'td:H', 'td:I', 'td:J', 'td:K' ] ] && $call === $stored );

// A table pasted from a spreadsheet starts with a tab where its corner is empty, and the text of the format lines is trimmed at both ends: what is given to the renderer has lost it
[ $call, $stored ] = tableBoth( $appData, "\tMon\tTue\nAM\t1\t2\nPM\t3\t4" );
check( 'the empty corner of a table pasted from a spreadsheet is put back at the left of the head: from the call and from the stored text',
	tableCells( $call ) === [ [ 'th:col:', 'th:col:Mon', 'th:col:Tue' ], [ 'td:AM', 'td#:1', 'td#:2' ], [ 'td:PM', 'td#:3', 'td#:4' ] ] && $call === $stored );

[ $call, $stored ] = tableBoth( $appData, " | Mon | Tue\nAM | 1 | 2" );
check( 'a line that starts with a bar has an empty first cell',
	tableCells( $call ) === [ [ 'th:col:', 'th:col:Mon', 'th:col:Tue' ], [ 'td:AM', 'td#:1', 'td#:2' ] ] && $call === $stored );

[ $call, $stored ] = tableBoth( $appData, "X | 1 € | Y\nY | 7 € | " );
check( 'a last line that ends in a bar has an empty last cell, and the number before it stays a number: lines cut the space after the bar',
	tableCells( $call ) === [ [ 'th:col:X', 'th:col:1 €', 'th:col:Y' ], [ 'td:Y', 'td#:7 €', 'td:' ] ] && $call === $stored );
check( 'a line that ends in a bar before another line has an empty last cell too', tableCells( tableRender( $appData, 'A | B |<br>C | D | E' ) ) === [ [ 'th:col:A', 'th:col:B', 'th:col:' ], [ 'td:C', 'td:D', 'td:E' ] ]
	&& tableCells( tableRender( $appData, 'A | B | <br>C | D | E' ) ) === [ [ 'th:col:A', 'th:col:B', 'th:col:' ], [ 'td:C', 'td:D', 'td:E' ] ] );
check( 'a bar at the end of a text that stands before a tag is no separator', tableCells( tableRender( $appData, 'A |<em>b</em>', [ 'head' => '0' ] ) ) === [ [ 'td:A |<em>b</em>' ] ] );

[ $call, $stored ] = tableBoth( $appData, "Mon\tTue\nAM\t1\t2", ' head="off"' );
check( 'with no head the first row is a row of cells: it is not given a cell at its left, and is padded at its right',
	tableCells( $call ) === [ [ 'td:Mon', 'td:Tue', 'td:' ], [ 'td:AM', 'td#:1', 'td#:2' ] ] && $call === $stored );

[ $call, $stored ] = tableBoth( $appData, "Mon\tTue\nAM\t1" );
check( 'a head of two cells over a row of two cells is not changed', tableCells( $call ) === [ [ 'th:col:Mon', 'th:col:Tue' ], [ 'td:AM', 'td#:1' ] ] && $call === $stored );

echo "\nC. The markup\n";

// The word that names a table without a caption, as the unit of Basis delivers it for a language
$tableWord = static fn( string $locale ): string => trim( (string) ( ( (array) include basisUnderTest(). '/install/text/'. $locale. '.php' )['[[/feature/basis/table/label]]'] ?? '' ) );

$plain = tableDraw( $appData, '[table text="a | b"][/table]' );
check( 'a table is a box that is a region and a keyboard reaches, named by a word of the feature where it has no caption, with the head in a thead and the rows in a tbody',
	$plain === '<div class="table-wrap" role="region" aria-label="'. $tableWord( 'en_US' ). '" tabindex="0"><table class="table"><thead><tr class="table-row"><th class="table-cell" scope="col">a</th><th class="table-cell" scope="col">b</th></tr></thead><tbody></tbody></table></div>' );
$bare = tableDraw( tableSite( 'en_US', false ), '[table text="a | b"][/table]' );
check( 'where the project has no word for the table, the box has no aria-label at all', str_contains( $bare, '<div class="table-wrap" role="region" tabindex="0">' ) === true && str_contains( $bare, 'aria-label' ) === false );
check( '...in the language of the page', str_contains( tableDraw( tableSite( 'de_DE' ), '[table text="a | b"][/table]' ), ' aria-label="'. $tableWord( 'de_DE' ). '" ' ) === true && $tableWord( 'de_DE' ) !== '' && $tableWord( 'de_DE' ) !== $tableWord( 'en_US' ) );

$captioned = tableDraw( $appData, '[table caption="Prices" text="a | b<br>c | d"][/table][table text="e"][/table][table caption="Two" text="f"][/table]' );
check( 'a caption is the first child of the table and the name of the box; the ids are one for each table of the page',
	str_contains( $captioned, '<div class="table-wrap" role="region" aria-labelledby="table-1" tabindex="0"><table class="table"><caption class="table-caption" id="table-1">Prices</caption><thead>' ) === true
	&& str_contains( $captioned, 'aria-label="'. $tableWord( 'en_US' ). '"' ) === true && $tableWord( 'en_US' ) !== '' && str_contains( $captioned, '<div class="table-wrap" role="region" aria-labelledby="table-3" tabindex="0"><table class="table"><caption class="table-caption" id="table-3">Two</caption>' ) === true
	&& preg_match_all( '/ id="([^"]+)"/', $captioned, $ids ) === 2 && $ids[1] === [ 'table-1', 'table-3' ] );
check( 'a caption is written escaped and its brackets are entities: a call in it is no call',
	str_contains( tableDraw( $appData, '[table caption="[button] <b>x</b>" text="a"][/table]' ), '<caption class="table-caption" id="table-1">&#91;button&#93; &lt;b&gt;x&lt;/b&gt;</caption>' ) === true );
check( 'a caption of nothing but space is none', str_contains( tableDraw( $appData, '[table caption="  " text="a"][/table]' ), '<caption' ) === false );

$noHead = tableCells( tableDraw( $appData, '[table head="off" text="a | b<br>c | d"][/table]' ) );
check( 'head off: no thead, every row is a row of cells', str_contains( tableDraw( $appData, '[table head="off" text="a | b<br>c | d"][/table]' ), '<thead>' ) === false && $noHead === [ [ 'td:a', 'td:b' ], [ 'td:c', 'td:d' ] ] );
check( 'head on is the default and a thead holds the first row only', substr_count( tableDraw( $appData, '[table text="a | b<br>c | d<br>e | f"][/table]' ), '<thead>' ) === 1
	&& preg_match( '#<thead>(.*?)</thead>#s', tableDraw( $appData, '[table text="a | b<br>c | d<br>e | f"][/table]' ), $found ) === 1 && substr_count( $found[1], '<tr' ) === 1 );
check( 'rowhead: the first cell of each row is a th with the scope row, the head keeps its scope col, the other cells are td',
	tableCells( tableDraw( $appData, '[table rowhead="on" text="a | b<br>c | 1<br>d | 2"][/table]' ) ) === [ [ 'th:col:a', 'th:col:b' ], [ 'th:row:c', 'td#:1' ], [ 'th:row:d', 'td#:2' ] ] );
check( 'rowhead with no head: every row begins with a th of the scope row',
	tableCells( tableDraw( $appData, '[table rowhead="on" head="off" text="a | b<br>c | d"][/table]' ) ) === [ [ 'th:row:a', 'td:b' ], [ 'th:row:c', 'td:d' ] ] );

$numbers = [ '90 €', '€ 1.200,50', '-3,5 %', '12', '1 200', '1,234.56', '+4', '$5', '12 %', '<strong>7</strong>' ];
$words = [ 'Monday', '2024-01-05', '10:30', '12 apples', 'A1', '1.2.3', '5 and 6' ];
$text = 'N | W<br>'. implode( ' | x<br>', $numbers ). ' | x<br>'. implode( '<br>', array_map( static fn( string $word ): string => $word. ' | '. $word, $words ) );
$cells = tableCells( tableDraw( $appData, '[table text="'. str_replace( '"', '\\"', $text ). '"][/table]' ) );
check( 'numbers auto: a cell that is only a number, an amount or a percentage is marked table-cell--number, whatever else stands in the row, and a text that holds a number is not',
	array_map( static fn( array $row ): bool => str_starts_with( $row[0], 'td#' ), array_slice( $cells, 1, count( $numbers ) ) ) === array_fill( 0, count( $numbers ), true )
	&& array_filter( array_slice( $cells, 1 + count( $numbers ) ), static fn( array $row ): bool => str_contains( $row[0], '#' ) || str_contains( $row[1], '#' ) ) === [] );
check( 'the head is never marked as a number, and nor is a head cell of the rows', tableCells( tableDraw( $appData, '[table rowhead="on" text="1 | 2<br>3 | 4"][/table]' ) ) === [ [ 'th:col:1', 'th:col:2' ], [ 'th:row:3', 'td#:4' ] ] );
check( 'numbers off: no cell is marked', str_contains( tableDraw( $appData, '[table numbers="off" text="a | b<br>1 | 2"][/table]' ), 'table-cell--number' ) === false
	&& str_contains( tableDraw( $appData, '[table numbers="auto" text="a | b<br>1 | 2"][/table]' ), 'table-cell--number' ) === true );
check( 'a table has no class for head, rowhead and numbers: the classes of the table are its name and the look', str_contains( tableDraw( $appData, '[table rowhead="on" numbers="off" text="a | b"][/table]' ), '<table class="table">' ) === true );

echo "\nD. Nothing, and the place of the table\n";

check( 'a call with no text draws nothing, a text of nothing draws nothing, a value with no cell with content in it draws nothing',
	tableDraw( $appData, '[table][/table]' ) === '' && tableDraw( $appData, '[table text=""][/table]' ) === '' && tableDraw( $appData, '[table text="	"][/table]' ) === '' && tableRender( $appData, ' | <br> | ' ) === '' && tableRender( $appData, '' ) === '' );

$missing = tableDraw( $appData, '[section-wrap id="t"][table ~nothing][/table][/section-wrap]' );
check( 'a key that has no text draws no table', str_contains( $missing, '<table' ) === false );

$path = [ 'section-wrap', 'section-row', 'section-col' ];
check( 'the table is offered in a column, in a tab and in an accordion entry, at no depth that is too deep',
	( \Nino\Components::offer( $appData, $path, [] )['table'] ?? null ) === true && ( \Nino\Components::offer( $appData, array_merge( $path, [ 'tabs', 'tab' ] ), [] )['table'] ?? null ) === true
	&& ( \Nino\Components::offer( $appData, array_merge( $path, [ 'accordion', 'accordion-item' ] ), [] )['table'] ?? null ) === true );
check( 'the table holds rows and a collection of them, and nothing else: that is what is offered in it', array_keys( array_filter( \Nino\Components::offer( $appData, array_merge( $path, [ 'table' ] ), [] ), static fn( mixed $answer ): bool => $answer === true ) ) === [ 'collection', 'table-row' ] );

$source = '[section-wrap][section-row][section-col][tabs][tab title="One"][table text="a | b<br>1 | 2"][/table][/tab][/tabs][accordion][accordion-item title="Two"][table text="c | d"][/table][/accordion-item][/accordion][/section-col][/section-row][/section-wrap]';
$notes = [];
$tree = \Nino\Markup::parse( $source, \Nino\Components::containers( $appData ), $notes );
$drawn = tableDraw( $appData, $source );
check( 'a table in a tab and in an accordion entry is no finding of check(), and is drawn', \Nino\Components::check( $appData, $tree ) === [] && $notes === [] && substr_count( $drawn, '<table class="table">' ) === 2 );
check( 'a call with an attribute the table does not have, and a value outside of numbers, are findings of check()',
	\Nino\Components::check( $appData, \Nino\Markup::parse( '[section-wrap][section-row][section-col][table text="a" size="x"][/table][table numbers="sometimes" text="b"][/table][/section-col][/section-row][/section-wrap]', \Nino\Components::containers( $appData ), $notes ) ) !== [] );

echo "\nE. Rows and cells of their own, and a loop of rows over elements\n";

// The example elements of the kernel, sorted by their title: Atlas of Quiet Places 9, Harbour Lights 24.5, Item 9 3
$over = '[table][table-row][table-cell text="Service"][table-cell text="Price"][/table-row][collection /_placeholder sort="title" limit="3"][table-row][table-cell .title][table-cell .price as="currency"][/table-row][/collection][/table]';
$german = tableSite( 'de_DE' );
$drawn = tableDraw( $german, $over );

check( 'a table of a head written by hand and a loop of rows: the first row is the head, a row for each element, the price written by the format as names and set to the right',
	tableCells( $drawn ) === [ [ 'th:col:Service', 'th:col:Price' ], [ 'td:Atlas of Quiet Places', "td#:9,00\u{00A0}€" ], [ 'td:Harbour Lights', "td#:24,50\u{00A0}€" ], [ 'td:Item 9', "td#:3,00\u{00A0}€" ] ]
	&& substr_count( $drawn, '<thead>' ) === 1 && substr_count( $drawn, '<tbody>' ) === 1 && str_contains( $drawn, '</thead><tbody><tr' ) === true );
// A formatter answers plain text, and the cell escapes it: a format that a feature adds, or puts in the place of a built-in one, may answer anything
$shouting = $german;
\Nino\Format::add( $shouting, 'currency', static fn( array &$appData, mixed $value ): ?string => '<b onclick="x()">'. $value. '</b> & [button]', 'Shout' );
$shout = tableDraw( $shouting, '[table][table-row][table-cell text="Title"][/table-row][collection /_placeholder sort="title" limit="1"][table-row][table-cell .title as="currency"][/table-row][/collection][/table]' );
check( 'what a format answers is written as text: a tag in it is no tag, an ampersand is an entity and a bracket is no call',
	str_contains( $shout, '&lt;b onclick=&quot;x()&quot;&gt;Atlas of Quiet Places&lt;/b&gt; &amp; &#91;button&#93;' ) === true && str_contains( $shout, '<b' ) === false );
check( '...and every cell is a cell of the table and no box stands between the rows: a div in a tbody is no html', str_contains( $drawn, '<div class="collection-item"' ) === false && substr_count( $drawn, '<tr class="table-row">' ) === 4 );

$rowheads = tableCells( tableDraw( $appData, '[table rowhead][table-row][table-cell text="a"][table-cell text="b"][/table-row][table-row][table-cell text="c"][table-cell text="1"][/table-row][/table]' ) );
check( 'rowhead heads the rows by the first cell of each row of the body, and the head row keeps its scope col', $rowheads === [ [ 'th:col:a', 'th:col:b' ], [ 'th:row:c', 'td#:1' ] ] );
check( 'head off: no thead, and the first row is a row of cells', str_contains( tableDraw( $appData, '[table head="off"][table-row][table-cell text="a"][/table-row][/table]' ), '<thead>' ) === false
	&& tableCells( tableDraw( $appData, '[table head="off"][table-row][table-cell text="a"][/table-row][/table]' ) ) === [ [ 'td:a' ] ] );
check( 'numbers off: no cell is marked, and numbers auto marks a number, an amount and a percentage, and the cell of a formatted field',
	str_contains( tableDraw( $appData, '[table numbers="off"][table-row][table-cell text="h"][/table-row][table-row][table-cell text="12"][/table-row][/table]' ), 'table-cell--number' ) === false
	&& tableCells( tableDraw( $appData, '[table][table-row][table-cell text="h"][/table-row][table-row][table-cell text="12"][table-cell text="3,5 %"][table-cell text="90 €"][table-cell text="12 apples"][/table-row][/table]' ) )[1] === [ 'td#:12', 'td#:3,5 %', 'td#:90 €', 'td:12 apples' ] );

$both = tableDraw( $appData, '[table text="A | B" caption="Both"][collection /_placeholder sort="title" limit="1"][table-row][table-cell .title][table-cell .price][/table-row][/collection][/table]' );
check( 'where a text and rows stand together the rows of the text come first and the first row of all is the head: the rows of the loop are rows of the body',
	tableCells( $both ) === [ [ 'th:col:A', 'th:col:B' ], [ 'td:Atlas of Quiet Places', 'td#:9' ] ] && substr_count( $both, '<thead>' ) === 1 );
$many = tableDraw( $appData, '[table text="A | B<br>1 | 2<br>3 | 4"][collection /_placeholder sort="title" limit="2"][table-row][table-cell .title][table-cell .slug][/table-row][/collection][/table]' );
check( 'a text of three rows and the rows of a loop: the head, the two rows of the text, then the rows of the loop - all the rows of the body in that order',
	array_map( static fn( array $row ): string => $row[0], tableCells( $many ) ) === [ 'th:col:A', 'td#:1', 'td#:3', 'td:Atlas of Quiet Places', 'td:Harbour Lights' ] );
check( 'rows of calls after a text that has rows are rows of the body even where the text is one row, and the table is named by its caption', str_contains( $both, '<caption class="table-caption" id="table-1">Both</caption>' ) === true );

check( 'a table with no text and no row draws nothing: not a box, not a table', tableDraw( $appData, '[table][/table]' ) === '' && tableDraw( $appData, '[table text=""][/table]' ) === '' && tableDraw( $appData, '[table][table-row][/table-row][/table]' ) === ''
	&& tableDraw( $appData, '[table][collection /nothing][table-row][table-cell .title][/table-row][/collection][/table]' ) === '' );
check( 'a table with a loop and no head of its own takes the first row of the loop for the head', tableCells( tableDraw( $appData, '[table][collection /_placeholder sort="title" limit="2"][table-row][table-cell .title][/table-row][/collection][/table]' ) ) === [ [ 'th:col:Atlas of Quiet Places' ], [ 'td:Harbour Lights' ] ] );

$empty = tableCells( tableDraw( $appData, '[table head="off"][table-row][table-cell text="a"][table-cell .nope][table-cell text="c"][/table-row][table-row][table-cell .nope][table-cell text=""][/table-row][/table]' ) );
check( 'a cell with no text stays a cell, so that the columns keep their places, and a row of cells with no text is no row', $empty === [ [ 'td:a', 'td:', 'td:c' ] ] );

check( 'the text of a cell is escaped, a bracket is an entity, and the tags a cell may hold stay',
	tableCells( tableDraw( $appData, '[table head="off"][table-row][table-cell text="[button] 1 &lt; 2 &amp; <strong>b</strong>"][/table-row][/table]' ) ) === [ [ 'td:&#91;button&#93; 1 &lt; 2 &amp; <strong>b</strong>' ] ] );

check( 'a row and a cell are nothing outside of a table, and a cell is nothing outside of a row: a table with a cell where a row should be draws nothing',
	tableDraw( $appData, '[table-row][table-cell text="x"][/table-row]' ) === '' && tableDraw( $appData, '[table-cell text="x"]' ) === ''
	&& tableDraw( $appData, '[table][table-cell text="x"][/table]' ) === '' && tableDraw( $appData, '[table][collection /_placeholder limit="1"][table-cell .title][/collection][/table]' ) === '' );

// A filter: the rows of its loop carry the mark of the filter on the tr, which the script hides - the row is not wrapped in a box
$filtered = tableDraw( $appData, '[collection-filter by=".title"][table][table-row][table-cell text="Title"][/table-row][collection /_placeholder sort="title" limit="2"][table-row][table-cell .title][/table-row][/collection][/table][/collection-filter]' );
check( 'under a filter a row of the loop is a tr that carries data-collection-value, and no box is made round it; the head row of the table is not marked',
	preg_match_all( '#<tr data-collection-value="([^"]*)" class="table-row">#', $filtered, $marks ) === 2 && $marks[1] === [ 'Atlas of Quiet Places', 'Harbour Lights' ]
	&& str_contains( $filtered, '<div class="collection-item"' ) === false && str_contains( $filtered, '<thead><tr class="table-row">' ) === true );
check( '...and a text for a loop with no element is no paragraph in a tbody', str_contains( tableDraw( $appData, '[table][table-row][table-cell text="a"][/table-row][collection /nothing empty="none at all"][table-row][table-cell .title][/table-row][/collection][/table]' ), 'none at all' ) === false
	&& str_contains( tableDraw( $appData, '[collection /nothing empty="none at all"][text .title][/collection]' ), '<p class="collection-empty">none at all</p>' ) === true );

// The place: rows and a loop stand in a column, the table of a text anywhere; in a tab the loop and the rows are too deep
$rowSource = '[section-wrap][section-row][section-col][table][table-row][table-cell text="a"][/table-row][collection /_placeholder][table-row][table-cell .title][/table-row][/collection][/table][/section-col][/section-row][/section-wrap]';
$notes = [];
check( 'a table with rows, cells and a loop in a column is no finding of check(), and a loop of rows is offered in the table, the cells in a row', \Nino\Components::check( $appData, \Nino\Markup::parse( $rowSource, \Nino\Components::containers( $appData ), $notes ) ) === []
	&& ( \Nino\Components::offer( $appData, array_merge( $path, [ 'table', 'collection' ] ), [] )['table-row'] ?? null ) === true && ( \Nino\Components::offer( $appData, array_merge( $path, [ 'table', 'table-row' ] ), [] )['table-cell'] ?? null ) === true );
$inTab = '[section-wrap][section-row][section-col][tabs][tab title="One"][table][table-row][table-cell text="a"][/table-row][/table][/tab][/tabs][/section-col][/section-row][/section-wrap]';
$found = \Nino\Components::check( $appData, \Nino\Markup::parse( $inTab, \Nino\Components::containers( $appData ), $notes ) );
check( 'in a tab the table is offered and its rows are too deep: check() says depth for the row, and the page is drawn as the rows say', array_column( array_merge( ...array_values( $found ) ), 'code' ) === [ 'depth' ] && substr_count( tableDraw( $appData, $inTab ), '<th class="table-cell" scope="col">a</th>' ) === 1 );

ninoDone( $appData );
