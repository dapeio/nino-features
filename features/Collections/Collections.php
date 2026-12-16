<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\Collections	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules						All optional modules
	 *	Collections				Lists over the elements of a type, as components with a schema: a list, a table and a filter
	 *										that hides rows in the browser, drawn over the loop of the kernel
	 *
	 *										The list and the table hold their children as nodes (the register does not draw them) and
	 *										get one round of them for each element from \Nino\Modules\Elements::loop(), the service
	 *										the component collection of Basis draws with as well: the type, the query, the sort, the
	 *										budget of rounds for all the loops inside each other and the notes in the log are its.
	 *										What this class adds is what a list and a table need: a row around each round,
	 *										marked for the filter and with the lang of the element, and a table is drawn column by
	 *										column. The kernel reads the folders, registers the components and puts the standard part
	 *										into the style bundle, so there is no init() here.
	 *
	 *										A filter is the container of what it filters, and says so to the loops below it by the mark
	 *										of the context (\Nino\Modules\Elements::markContext()); the browser does the rest
	 *										(assets/collection-filter.js).
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Collections {

		/**
		 *	What a renderer draws around the rows it was given, and the words of the filter: one line each, the tokens in
		 *	double brackets
		 */
		public static array $html = [
			'row'			=> '<li class="collection-list-row"[[lang]][[value]]>[[content]]</li>',
			'line'		=> '<tr class="collection-table-row"[[value]]>[[content]]</tr>',
			'value'		=> ' data-collection-value="[[value]]"',
			'empty'		=> '<p class="collection-empty">[[text]]</p>',
			'caption'	=> '<caption id="[[id]]">[[caption]]</caption>',
			'labelled'	=> ' aria-labelledby="[[id]]"',
			'label'		=> ' aria-label="[[label]]"',
			'head'		=> '<thead><tr>[[cells]]</tr></thead>',
			'scope'		=> ' scope="[[scope]]"',
			'lang'		=> ' lang="[[lang]]"',
		];

		/**
		 *	The attribute that marks a row for the filter
		 *
		 *	@param		string|null	$value				null where no filter asks
		 *
		 *	@return 	string
		 */
		private static function _marked( ?string $value ): string {
			return $value === null ? '' : str_replace( '[[value]]', $value, self::$html['value'] );
		}

		/**
		 *	What stands where a loop has no element: the text of the call, if it has one
		 *
		 *	@param		array			$args					What the renderer was handed
		 *
		 *	@return 	string
		 */
		private static function _empty( array $args ): string {

			$text = trim( (string) $args['empty'] );

			return $text === '' ? '' : str_replace( '[[text]]', $text, self::$html['empty'] );
		}

		/**
		 *	The values of the filtered field in the order of the buttons: the order the kernel sorts a field in, in the language
		 *	of the page - with intl an umlaut stands with its letter, a number is a number -, once for each value. The script
		 *	reads it, since the browser knows no order of the kernel's
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$seen					The values as the loop of the kernel marked them, escaped, one for each row
		 *
		 *	@return 	string										A list in json, written for an attribute
		 */
		private static function _order( array &$appData, array $seen ): string {

			$rows = [];

			foreach( $seen as $value ) {

				$text = html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				$rows[$text] = [ 'value' => $text ];
			}

			$sorted = \Nino\Elements::sortElements( array_values( $rows ), 'value', \Nino\Elements::sortLocale( $appData, '' ) );
			$order = json_encode( array_column( $sorted, 'value' ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

			return str_replace( '[', '&#91;', \Nino\Components::escape( $order === false ? '[]' : $order ) );
		}

		/**
		 *	One word of the feature, written for an attribute: the text of its key in the language of the page
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$name					The part and the name of the key below /feature/collections/
		 *
		 *	@return 	string										'' where nobody has a text for it
		 */
		private static function _word( array &$appData, string $name ): string {

			$text = \Nino\Html::resolveTextfill( $appData, '/feature/collections/'. $name );

			return $text === null ? '' : str_replace( [ '[', ']' ], [ '&#91;', '&#93;' ], \Nino\Components::escape( html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		}

		/**
		 *	The options of the attribute as of a column: the formatters of the kernel, by name
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$attribute
		 *
		 *	@return 	array										value => label
		 */
		public static function formats( array &$appData, string $attribute ): array {
			return \Nino\Format::options( $appData, $attribute );
		}

		/**
		 *	Replace collection-list: a list with one row for each element, the children of the call in it. The marker of the
		 *	row is a look: a check, a number or none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in, with the children
		 *
		 *	@return 	string
		 */
		public static function componentCollectionList( array &$appData, array $args, string $content, array $context ): string {

			$rows = '';

			foreach( \Nino\Modules\Elements::loop( $appData, '', $args, (array) $context['children'], $context ) as $round )
				$rows .= strtr( self::$html['row'], [ '[[lang]]' => $round['lang'] === '' ? '' : str_replace( '[[lang]]', \Nino\Components::escape( $round['lang'] ), self::$html['lang'] ), '[[value]]' => self::_marked( $round['mark'] ), '[[content]]' => $round['html'] ] );

			if( $rows === '' )
				return self::_empty( $args );

			return \Nino\Components::fill( $appData, 'collection-list', $args, $rows, [ '[[tag]]' => $args['look'] === 'numbered' ? 'ol' : 'ul' ] );
		}

		/**
		 *	Replace collection-table: a table with a row for each element and a cell for each column the call holds. The
		 *	columns are the calls of collection-col and nothing else; the heading row is there where one of them has a
		 *	title, and the table is in a box that scrolls where the page is too narrow for it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in, with the children
		 *
		 *	@return 	string
		 */
		public static function componentCollectionTable( array &$appData, array $args, string $content, array $context ): string {

			$columns = array_values( array_filter( (array) $context['children'], static fn( mixed $node ): bool => is_array( $node ) === true && ( $node['n'] ?? null ) === 'collection-col' ) );

			if( $columns === [] )
				return '';

			$rows = '';

			foreach( \Nino\Modules\Elements::loop( $appData, '', $args, $columns, $context ) as $round )
				$rows .= strtr( self::$html['line'], [ '[[value]]' => self::_marked( $round['mark'] ), '[[content]]' => $round['html'] ] );

			if( $rows === '' )
				return self::_empty( $args );

			// The headings are the columns drawn once more, with no element: the register reads the title of each as it reads any text
			$head = '';

			if( array_filter( $columns, static fn( array $node ): bool => is_string( $node['a']['title'] ?? null ) === true && $node['a']['title'] !== '' ) !== [] )
				$head = str_replace( '[[cells]]', \Nino\Components::render( $appData, $columns, [ 'element' => null ] + $context ), self::$html['head'] );

			// The box is a region a keyboard stops at, named by the caption; a table with none takes a word of the feature for its name
			$caption = trim( (string) $args['caption'] );
			$id = 'collection-table-'. (string) ( $appData['./nino/collections/tables'] = (int) ( $appData['./nino/collections/tables'] ?? 0 ) + 1 );


			return \Nino\Components::fill( $appData, 'collection-table', $args, $rows, [
				'[[caption]]'	=> $caption === '' ? '' : strtr( self::$html['caption'], [ '[[id]]' => $id, '[[caption]]' => $caption ] ),
				'[[head]]'		=> $head,
				'[[name]]'		=> $caption === '' ? str_replace( '[[label]]', self::_word( $appData, 'table/label' ), self::$html['label'] ) : str_replace( '[[id]]', $id, self::$html['labelled'] ),
			] );
		}

		/**
		 *	Replace collection-col: one cell of a row of its table - a th with a scope for the heading of the column, a td
		 *	for the field of the element it is drawn for. The field is the first word, .title; a field the type has none of
		 *	is an empty cell, so that the cells of a row keep their columns. Written as the fills of [elements] write it, by
		 *	the type of the field, and with no control character in it, as the register writes a field. Anywhere but in a table
		 *	it is nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in
		 *
		 *	@return 	string
		 */
		public static function componentCollectionCol( array &$appData, array $args, string $content, array $context ): string {

			if( ( $context['place'] ?? '' ) !== 'collection-table' )
				return '';

			if( is_array( $context['element'] ?? null ) === false )
				return \Nino\Components::fill( $appData, 'collection-col', $args, '', [ '[[tag]]' => 'th', '[[scope]]' => str_replace( '[[scope]]', 'col', self::$html['scope'] ), '[[value]]' => $args['title'], '[[lang]]' => '' ] );

			$element = $context['element'];
			$name = preg_match( '/^\.(id|uri|slug|[A-Za-z][A-Za-z0-9_-]*)$/D', $args['source'], $found ) === 1 ? $found[1] : '';
			$token = in_array( $name, [ 'id', 'uri', 'slug' ], true ) === true ? '[[.'. $name. ']]' : '[['. $name. ']]';
			$known = $name !== '' && ( $token[2] === '.' || isset( $element['model'][$name] ) === true );
			$head = $args['rowhead'] === '1';
			$value = $known === true ? \Nino\Components::clean( (string) ( $context['fills'][$token] ?? '' ) ) : '';

			// A formatter reads the value as the element stores it and writes it in the language of the page; what it cannot read stays as it is
			if( $value !== '' && $args['as'] !== '' && $token[2] !== '.' && is_scalar( $element['element'][$name] ?? null ) === true ) {

				$formatted = \Nino\Format::apply( $appData, $args['as'], $element['element'][$name] );

				if( $formatted !== null )
					$value = str_replace( '[', '&#91;', \Nino\Components::escape( $formatted ) );
			}

			// The element says for each field which language its text is from: only that field is written with a lang
			$tag = $known === true && $token[2] !== '.' && is_array( $element['element']['.langs'] ?? null ) === true ? $element['element']['.langs'][$name] ?? '' : '';
			$lang = is_string( $tag ) === true && $tag !== '' ? ' lang="'. \Nino\Components::escape( $tag ). '"' : '';

			return \Nino\Components::fill( $appData, 'collection-col', $args, '', [
				'[[tag]]'		=> $head === true ? 'th' : 'td',
				'[[scope]]'	=> $head === true ? str_replace( '[[scope]]', 'row', self::$html['scope'] ) : '',
				'[[value]]'	=> $value,
				'[[lang]]'	=> $lang,
			] );
		}

		/**
		 *	Replace collection-filter: what it holds, in a box that the script of the feature turns into a filter. The
		 *	loops below it mark each of their rows with the value of the field and the script makes a button for each
		 *	value. The call is drawn alone - what it holds, nothing around it - where it names no field or where the words
		 *	of the buttons are missing, since a button with no name is worse than none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The arguments made ready by the register
		 *	@param		string		$content			''
		 *	@param		array			$context			The place the call stands in, with the children
		 *
		 *	@return 	string
		 */
		public static function componentCollectionFilter( array &$appData, array $args, string $content, array $context ): string {

			$field = preg_match( '/^\.?([A-Za-z][A-Za-z0-9_-]{0,63})$/D', html_entity_decode( $args['by'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ), $found ) === 1 ? $found[1] : '';

			// The loops below ask this filter and no other one: what an outer filter asked stays with the loops it holds
			$round = \Nino\Modules\Elements::markContext( $context, $field );

			// The values of the field that the loops below mark, for the order of the buttons
			$marked = \Nino\Modules\Elements::drawMarked( $appData, (array) $context['children'], $round );
			$drawn = $marked['html'];
			$seen = $marked['seen'];

			// Nothing to filter
			if( $drawn === '' )
				return '';

			$args['all'] = $args['all'] !== '' ? $args['all'] : self::_word( $appData, 'filter/all' );
			$shown = self::_word( $appData, 'filter/shown' );
			$label = self::_word( $appData, 'filter/label' );

			if( $field === '' || $args['all'] === '' || $shown === '' || $label === '' )
				return $drawn;

			return \Nino\Components::fill( $appData, 'collection-filter', $args, $drawn, [ '[[shown]]' => $shown, '[[label]]' => $label, '[[order]]' => self::_order( $appData, $seen ) ] );
		}
	}

}
