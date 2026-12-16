<?php
declare(strict_types=1);
/**
 *	Nino										A compact filesystembased php framework
 *	Modules\Theme\Compiler	see _nino/Nino/Modules/Modules.php for the
 *													package-level docblock
 *
 *	@package								Dape/Nino
 *	@author									David Perchermeier <mail@dape.io>
 *	@link										https://github.com/dapeio/nino
 */
namespace Nino\Modules\Theme {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Theme			The compiler: the working theme becomes the stylesheet private/assets/theme.css, the looks the components are drawn with
	 *										(private/data/theme/live/looks.php) and the report of what was done (private/data/theme/live/report.php)
	 *
	 *										The stylesheet is written in this order, and nothing of the brand is in it:
	 *
	 *											1. a head with the sha256 of everything after it - the compiler knows what it wrote by it
	 *											2. :root with the tokens of the page that the theme sets
	 *											   and, behind it, :root.page--look-<look> with the token values of each look of the page that sets any, by the name of the look
	 *											3. :root with the tokens of the components that the theme sets
	 *											4. the css of each part, by the name of the group
	 *											5. the css of each look, by the file
	 *											6. the theme.css of the theme
	 *											7. the css of each look of the page, by the name of the look, each under a comment that names it - after the theme.css, so that it wins where both say the same
	 *
	 *										A token is written only where the theme sets it: a theme that sets nothing has no line of a token. A value is written as
	 *										\Nino\Components::written() says it, after \Nino\Components::validValue() has taken it, and the custom properties that belong to it
	 *										(\Nino\Components::siblings(): the writing on a token of the kind gradient, --<token>-on, which is initial for none) stand on the same selector right behind it. A token of the page
	 *										whose entry says 'token' is set at that property and not at its key - the switch of a gradient, page.gradient-<n>, is --page-gradient-<n>-off.
	 *										A token the group of the part does not have, and a
	 *										value its kind refuses, are left out and named in the report - the rest of the part stands. A part of a group the project has not (the
	 *										feature is off) is passed over and stays in the folder; a part whose contract is not met rests: nothing of it is written, and the report
	 *										names it. The folder is checked as a theme (\Nino\Packages::check()) before anything is made of it: a folder that is no theme leaves
	 *										the output as it is, and the report says which file is wrong and why.
	 *
	 *										The header and the footer of the website - the templates frame-header.tpl, frame-footer.tpl and the forms of the blocks of the theme - and their map (live/frames.php) are
	 *										made by the same build, between looks.php and report.php: see Frames. The files are made beside their places and swapped by rename, the stylesheet first, then looks.php, then report.php. Each file is
	 *										whole at every moment. A reader that reads looks.php and then the stylesheet never meets a looks.php that is newer than the stylesheet;
	 *										the other order meets the stylesheet of the next build and the looks of the last for the length of one rename. The report is the last
	 *										to change, so that a request that finds the stamp of the folder in the report finds the output built from it.
	 *
	 *										live/looks.php returns, for each component the theme adds a look to or sets the standard look of, and only for those:
	 *
	 *											[ '<component>' => [ 'looks' => [ '<look>' => '<label>' | [ 'de_DE' => ..., 'en_US' => ... ], ... ], 'grounds' => [ '<look>' => '<word>', ... ] (only where a look names one), 'hidden' => [ '<look>', ... ] (the page only, and only where a look is hidden), 'standard' => '<look>' (only where the theme sets one), 'mods' => [ '<word>', ... ] (only where the part names additions of the component) ], ... ]
	 *
	 *										'looks' are the looks the theme adds, with the label of each; 'grounds' holds the word of the ground of those that name one in their part.json;
	 *										'mods' are the additions the part gives the component, the words of \Nino\Components::MODS in the order of that list - a component with additions and no look has an entry with an empty 'looks';
	 *										'standard' is the look that is drawn where a page names none,
	 *										and is not there where the theme sets none: the standard chosen before it stays. It is what the answer to \Nino\Components::LOOKS is made of: the looks of the schema stay, these are
	 *										added, and the standard is chosen where the theme sets one.
	 *
	 *										live/report.php returns:
	 *
	 *											'stamp'		the stamp of the folder (Store::stamp()) the report was made at - a build or a refused build
	 *											'built'		[ 'at' => time of the build, 'stamp' => its stamp ] of the output that is live; null where nothing was built
	 *											'theme'		[ 'key', 'name', 'version', 'source' ] of the theme.json of that output; 'source' is its source or null
	 *											'problem'	null, or what is wrong with the folder: [ 'code', 'path', 'params', 'message' ] - the output stays as it was built
	 *											'skipped'	the paths of the folder that have no form in a theme (\Nino\Packages::read()): they stay and are never touched
	 *											'absent'	the groups of the parts that were passed over because the project has no feature that brings them
	 *											'resting'	[ [ 'part' => group or page, 'contract' => as the part says, 'why' => feature or version, 'have' => the version there is, '' for none ], ... ]
	 *											'dropped'	[ [ 'part', 'token', 'value', 'why' => token (the group has none, or the token of a look is not of the component of the look), value (its kind refuses it) or standard (no such look), and 'look' => <component>.<look> for a token of a look or 'mod' => <component>.<word> for a token of an addition ], ... ]
	 *											'foreign'	true where private/assets/theme.css was not what the compiler wrote when this build replaced it
	 *											'brand'		null, or [ 'key' => the key of the brand of theme.json that \Nino\Modules\Design\Brand::suggestion() refuses ]
	 *											'suggestion'	the brand the theme.json of that output suggests to Design, [] for none; Theme::brand() answers it, so that the brand is always the one of the output
	 *																		the visitors see, whatever the folder holds at the moment
	 *											'handed'	whether Design built its stylesheet of the brand with that suggestion. A build whose suggestion is not the one of the last report has Design build it, and so
	 *																		has the first build of a site; where that did not succeed, this is false and the next check of the workbench builds and asks Design afresh
	 *											'frames'	[ 'missing' => side => the block theme.json names for it whose standard form the theme has not or that rests on a feature that is off (the website has no header or footer
	 *																		there where no other form stands for it: the standard frame is written empty where the build owns it), 'replaced' => side => [ 'block', 'variant' (its standard form, which
	 *																		rests), 'instead' => [ 'block', 'variant' ] (the form the standard frame draws) ], 'images' => the blocks of the sides that carry pictures and are not built, 'foreign' => the sides whose frame is the project's and stays ], see Frames
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Compiler {

		// The first line of what the compiler wrote: its mark and the sha256 of the text after that line
		private const string HEAD = '/* nino-theme %s - written by the feature Theme at every build; a rule of your own belongs in the theme.css of the theme */';
		private const string HEAD_PATTERN = '/^\/\* nino-theme ([0-9a-f]{64}) [^\n]*\*\/\n/D';

		// The time each stylesheet was last given, by path, as this process wrote it
		private static array $_stamped = [];

		/**
		 *	What a set of files of a theme comes to, before anything is written. The files are what \Nino\Packages::check() takes and found good
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				path => bytes
		 *
		 *	@return 	array											'css' => the stylesheet, with its head; 'looks' => as the docblock says; 'theme' => [ 'key', 'name', 'version', 'source' ];
		 *																'absent', 'resting', 'dropped', 'brand' => as the report has them
		 */
		public static function compile( array &$appData, array $files ): array {

			$json = static fn( string $path ): array => (array) json_decode( (string) ( $files[$path] ?? '' ), true );
			$theme = $json( 'theme.json' );
			$parts = [];

			foreach( $files as $path => $bytes ) {

				$path = (string) $path;
				$role = \Nino\Packages::shape( \Nino\Packages::THEME, $path );

				if( $role === 'part-json' )
					$parts[explode( '/', $path )[1]]['json'] = (array) json_decode( (string) $bytes, true );
				else if( $role === 'part-css' )
					$parts[explode( '/', $path )[1]]['css'] = trim( (string) $bytes );
				else if( $role === 'part-look' ) {

					$segments = explode( '/', $path );
					[ $component, $look ] = explode( '.', substr( $segments[3], 0, -4 ) );
					$parts[$segments[1]]['looks'][$component][$look] = trim( (string) $bytes );
				}
			}

			ksort( $parts );

			$groups = \Nino\Components::groups( $appData );
			$schemas = \Nino\Components::components( $appData );
			$answer = [ 'absent' => [], 'resting' => [], 'dropped' => [], 'brand' => null, 'suggestion' => [] ];
			$page = [];
			$pageBeside = [];
			$tokens = [];
			$sheets = [];
			$lookParts = [];
			$modParts = [];
			$mods = [];
			$added = [];
			$grounds = [];
			$hidden = [];
			$standard = [];
			$pageLooks = [];

			foreach( $parts as $group => $part ) {

				$part += [ 'json' => [], 'css' => '', 'looks' => [] ];
				$declared = $groups[$group] ?? null;

				if( $group !== 'page' && $declared === null ) {
					$answer['absent'][] = (string) $group;

					continue;
				}

				$unmet = self::_unmet( $appData, (string) ( $part['json']['contract'] ?? '' ) );

				if( $unmet !== null ) {
					$answer['resting'][] = [ 'part' => (string) $group, 'contract' => (string) $part['json']['contract'] ] + $unmet;

					continue;
				}

				foreach( (array) ( $part['json']['tokens'] ?? [] ) as $key => $value ) {

					$key = (string) $key;
					$spec = $group === 'page' ? ( isset( \Nino\Components::PAGE['--page-'. $key] ) === true ? \Nino\Components::PAGE['--page-'. $key] + [ 'token' => '--page-'. $key ] : null ) : ( $declared['tokens'][$key] ?? null );

					if( is_array( $spec ) === false )
						$answer['dropped'][] = [ 'part' => (string) $group, 'token' => $key, 'value' => (string) $value, 'why' => 'token' ];
					else if( \Nino\Components::validValue( $spec, $value ) === false )
						$answer['dropped'][] = [ 'part' => (string) $group, 'token' => $key, 'value' => (string) $value, 'why' => 'value' ];
					else if( $group === 'page' ) {

						$page[$spec['token']] = \Nino\Components::written( $spec, $value );
						$pageBeside[$spec['token']] = \Nino\Components::siblings( $spec, $value );
					}
					else
						$tokens[$group][$key] = [ $spec['token'], \Nino\Components::written( $spec, $value ), $spec['kind'] === 'colour', \Nino\Components::siblings( $spec, $value ) ];
				}

				if( $part['css'] !== '' )
					$sheets[] = '/* part '. $group. ' */'. "\n". $part['css'];

				ksort( $part['looks'] );

				// The looks that have a file or tokens: component => [ look => [ css, the tokens of the look ] ]
				$words = [];

				foreach( $part['looks'] as $component => $looks )
					foreach( $looks as $look => $css )
						$words[$component][$look] = [ $css, [] ];

				foreach( (array) ( $part['json']['looks'] ?? [] ) as $component => $looks )
					foreach( (array) $looks as $look => $entry )
						if( is_array( $entry ) === true && is_array( $entry['tokens'] ?? null ) === true && $entry['tokens'] !== [] )
							$words[$component][$look] = [ $words[$component][$look][0] ?? '', $entry['tokens'] ];

				// The looks of the page are written by their own rules (below): they are no looks of a component, which a rule of .<component>--look-<look> would draw
				if( $group === 'page' ) {

					foreach( (array) ( $words['page'] ?? [] ) as $look => [ $css, $values ] )
						$pageLooks[(string) $look] = [ $css, $values ];

					unset( $words['page'] );
				}

				ksort( $words );

				foreach( $words as $component => $looks ) {

					ksort( $looks );

					foreach( $looks as $look => [ $css, $values ] )
						$lookParts[] = [ (string) $group, (string) $component, (string) $look, $css, $values ];
				}

				// The additions of the components of the part: the words of Components::MODS in the order of that list, whatever order the file has them in. A word that is none of
				// them is no addition (the check of the files refuses it) and is left out here, as is every addition of the part of the page, which has none
				if( $group !== 'page' && is_array( $part['json']['mods'] ?? null ) === true ) {

					$have = (array) $part['json']['mods'];
					ksort( $have );

					foreach( $have as $component => $words ) {

						if( is_array( $words ) === false )
							continue;

						foreach( array_merge( ...array_values( \Nino\Components::MODS ) ) as $word )
							if( isset( $words[$word] ) === true ) {

								$modParts[] = [ (string) $group, (string) $component, $word, is_array( $words[$word] ) === true && is_array( $words[$word]['tokens'] ?? null ) === true ? $words[$word]['tokens'] : [] ];
								$mods[(string) $component][] = $word;
							}
					}
				}

				foreach( (array) ( $part['json']['looks'] ?? [] ) as $component => $looks )
					foreach( (array) $looks as $look => $entry ) {

						$added[(string) $component][(string) $look] = $entry['label'];

						if( is_string( $entry['ground'] ?? null ) === true )
							$grounds[(string) $component][(string) $look] = $entry['ground'];

						if( $group === 'page' && $component === 'page' && ( $entry['hidden'] ?? false ) === true )
							$hidden[] = (string) $look;
					}

				foreach( (array) ( $part['json']['standard'] ?? [] ) as $component => $look )
					$standard[(string) $component] = [ (string) $group, (string) $look ];
			}

			// The section of each look: its token values, where it has any, and its css. The tokens of the theme are all known here, from every part
			$lookSheets = [];

			foreach( $lookParts as [ $group, $component, $look, $css, $values ] ) {

				$rule = self::_lookRule( (array) ( $groups[$group] ?? [] ), (array) ( $tokens[$group] ?? [] ), $group, $component, $look, $values, $answer['dropped'] );

				if( $rule !== '' || $css !== '' )
					$lookSheets[] = '/* look '. $component. '.'. $look. ' */'. ( $rule === '' ? '' : "\n". $rule ). ( $css === '' ? '' : "\n". $css );
			}

			// The section of each addition, after the sections of every look of every group: an addition is one class like a look, so the later rule wins where both set a token
			$modSheets = [];

			foreach( $modParts as [ $group, $component, $word, $values ] ) {

				$rule = self::_lookRule( (array) ( $groups[$group] ?? [] ), (array) ( $tokens[$group] ?? [] ), $group, $component, $word, $values, $answer['dropped'], 'mod' );

				if( $rule !== '' )
					$modSheets[] = '/* mod '. $component. '.'. $word. ' */'. "\n". $rule;
			}

			// The standard look is one the component has: of the schema or added by the theme. Anything else is named and the component keeps its own standard
			$looks = [];

			foreach( $added + array_fill_keys( array_keys( $standard ), [] ) + array_fill_keys( array_keys( $mods ), [] ) as $component => $words ) {

				$word = null;

				if( isset( $standard[$component] ) === true ) {

					[ $group, $wanted ] = $standard[$component];

					// The page has no schema: regular, its own look, is always one it has
					if( in_array( $wanted, (array) ( $schemas[$component]['looks'] ?? [] ), true ) === true || isset( $words[$wanted] ) === true || ( $component === 'page' && $wanted === 'regular' ) )
						$word = $wanted;
					else
						$answer['dropped'][] = [ 'part' => $group, 'token' => $component, 'value' => $wanted, 'why' => 'standard' ];
				}

				// A theme that names no standard leaves the standard as it was chosen before it
				if( $words !== [] || $word !== null || isset( $mods[$component] ) === true )
					$looks[$component] = [ 'looks' => $words ] + ( ( $grounds[$component] ?? [] ) === [] ? [] : [ 'grounds' => $grounds[$component] ] ) + ( $component === 'page' && $hidden !== [] ? [ 'hidden' => $hidden ] : [] ) + ( $word === null ? [] : [ 'standard' => $word ] ) + ( isset( $mods[$component] ) === true ? [ 'mods' => $mods[$component] ] : [] );
			}

			ksort( $looks );

			$blocks = [];

			// The tokens of the page in the order of the list of the kernel. An entry that says 'token' is set at that property and not at its key: the switch of a gradient
			// is the entry --page-gradient-<n> and is written as --page-gradient-<n>-off, never as the gradient that Nino.css works out
			$lines = [];

			foreach( \Nino\Components::PAGE as $key => $entry )
				if( isset( $page[$entry['token'] ?? $key] ) === true )
					$lines = array_merge( $lines, [ $entry['token'] ?? $key => $page[$entry['token'] ?? $key] ], $pageBeside[$entry['token'] ?? $key] );

			if( $lines !== [] )
				$blocks[] = self::_root( $lines );

			// The token values of each look of the page, by the name of the look: the page the look is chosen for has them on its <html>, and nothing is repeated - the tokens
			// that are worked out from them (--page-space-2... in Nino.css, every standard of a component that reads --page-*) are worked out where they stand, on that <html>
			ksort( $pageLooks );

			foreach( $pageLooks as $look => [ , $values ] ) {

				$rule = [];
				$ruleBeside = [];

				foreach( (array) $values as $key => $value ) {

					$key = (string) $key;
					$spec = isset( \Nino\Components::PAGE['--page-'. $key] ) === true ? \Nino\Components::PAGE['--page-'. $key] : null;
					$why = is_array( $spec ) === false ? 'token' : ( is_scalar( $value ) === true && \Nino\Components::validValue( $spec, $value ) === true ? null : 'value' );

					if( $why === null ) {

						$rule[$spec['token'] ?? '--page-'. $key] = \Nino\Components::written( $spec, $value );
						$ruleBeside[$spec['token'] ?? '--page-'. $key] = \Nino\Components::siblings( $spec, $value );
					}
					else
						$answer['dropped'][] = [ 'part' => 'page', 'token' => $key, 'value' => is_scalar( $value ) === true ? (string) $value : '', 'why' => $why, 'look' => 'page.'. $look ];
				}

				// In the order of the list of the kernel, as the tokens of the page are
				$ordered = [];

				foreach( \Nino\Components::PAGE as $key => $entry )
					if( isset( $rule[$entry['token'] ?? $key] ) === true )
						$ordered = array_merge( $ordered, [ $entry['token'] ?? $key => $rule[$entry['token'] ?? $key] ], $ruleBeside[$entry['token'] ?? $key] );

				if( $ordered !== [] )
					$blocks[] = self::_root( $ordered, ':root.page--look-'. $look );
			}

			$lines = [];
			$colours = [];

			foreach( $tokens as $group => $set ) {

				ksort( $set );

				foreach( $set as [ $token, $value, $colour, $beside ] )
					if( $colour === true )
						$colours[$token] = $value;
					else
						// The custom properties that belong to the value, the writing on a gradient, stand on the same selector right behind the token
						$lines = array_merge( $lines, [ $token => $value ], $beside );
			}

			if( $lines !== [] )
				$blocks[] = self::_root( $lines );

			// A token of the kind colour reads a role of the brand, which a ground sets anew: the kernel sets the token under every ground to its default,
			// so that a value on :root alone would lose to it there. The value is set on the same selector, in the layer after the parts, and wins
			if( $colours !== [] )
				$blocks[] = self::_root( $colours, ':root, '. \Nino\Components::GROUNDED );

			$blocks = array_merge( $blocks, $sheets, $lookSheets, $modSheets );

			if( isset( $files['theme.css'] ) === true && trim( $files['theme.css'] ) !== '' )
				$blocks[] = '/* theme.css */'. "\n". trim( $files['theme.css'] );

			// The css of a look of the page is held to the rule of the kernel here as well - the folder was checked, so this keeps what a caller that did not check cannot bring in:
			// a look whose css breaks it is left out and named
			foreach( $pageLooks as $look => [ $css ] )
				if( $css !== '' ) {

					if( \Nino\Components::pageLookProblems( $css, (string) $look ) === [] )
						$blocks[] = '/* page look '. $look. ' */'. "\n". $css;
					else
						$answer['dropped'][] = [ 'part' => 'page', 'token' => 'css', 'value' => (string) $look, 'why' => 'value', 'look' => 'page.'. $look ];
				}

			$body = implode( "\n\n", $blocks ). "\n";

			if( is_array( $theme['brand'] ?? null ) === true ) {

				$suggestion = \Nino\Modules\Design\Brand::suggestion( $theme['brand'] );

				if( is_string( $suggestion ) === true )
					$answer['brand'] = [ 'key' => $suggestion ];
				else
					$answer['suggestion'] = $suggestion;
			}

			return [
				'css'		=> sprintf( self::HEAD, hash( 'sha256', $body ) ). "\n". $body,
				'looks'	=> $looks,
				'theme'	=> [ 'key' => (string) ( $theme['key'] ?? '' ), 'name' => $theme['name'] ?? '', 'version' => (string) ( $theme['version'] ?? '' ), 'source' => $theme['source'] ?? null ],
			] + $answer;
		}

		/**
		 *	The stylesheet a set of files would give, in memory: the same compile() that the build uses, and nothing is written. A set of files that is no theme gives ''
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				path => bytes, all the files of a theme
		 *
		 *	@return 	string
		 */
		public static function draft( array &$appData, array $files ): string {

			if( \Nino\Packages::check( $appData, \Nino\Packages::THEME, $files ) !== null )
				return '';

			return self::compile( $appData, $files )['css'];
		}

		/**
		 *	Build the output from the working theme, under the lock of the writers: compile it, and swap the stylesheet, the looks, the templates of the frames, the map of them and the report in that order. A
		 *	folder with no file of a theme in it is no theme of the project, and nothing is done; one that is no theme leaves the output where it was and has the
		 *	report say why. Where a change of several files did not end (Store::unfinished()) nothing is built, whatever $always says: the output stays, the report holds
		 *	the problem unfinished, and the answer names it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		bool			$always				Whether to build where the report already holds the stamp of the folder
		 *	@param		bool			$wait					Whether to wait a short time for the lock of the writers; a build that does not wait is refused as busy at once
		 *	@param		array			$adopt				The sides whose standard frame the build takes over where the project has one that no build wrote (Frames; Theme::adoptFrames() has made the backup)
		 *
		 *	@return 	array											'problem' => null, or [ 'code', 'path', 'params' ] of what stopped the build (busy, unlockable, unfinished, swap); 'built' => whether the output was
		 *																written; 'report' => the report as it stands after, null where the folder holds no theme
		 */
		public static function build( array &$appData, bool $always = false, bool $wait = true, array $adopt = [] ): array {

			$answer = static fn( ?array $problem, bool $built, ?array $report ): array => [ 'problem' => $problem, 'built' => $built, 'report' => $report ];
			$result = Store::under( $appData, function() use ( &$appData, $always, $answer, $adopt ): array {

				$stamp = Store::stamp( $appData );
				$last = self::report( $appData );
				$sheet = \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::SHEET );

				// A change of several files that did not end (Store::write()) leaves a folder that is a theme nobody chose: nothing is built from it, the output stays, and the
				// report says so until a whole change has ended it
				if( Store::unfinished( $appData ) === true ) {

					$unfinished = [ 'code' => 'unfinished', 'path' => '', 'params' => [] ];

					if( ( $last['stamp'] ?? '' ) === $stamp && ( $last['problem']['code'] ?? '' ) === 'unfinished' )
						return $answer( $unfinished, false, $last );

					$report = [ 'stamp' => $stamp, 'problem' => $unfinished + [ 'message' => \Nino\Modules\Theme::why( $unfinished ) ], 'skipped' => Store::read( $appData )['skipped'] ] + $last + self::_empty();

					return $answer( self::_put( $appData, [], $report ) ?? $unfinished, false, $report );
				}

				if( $always === false && ( $last['stamp'] ?? '' ) === $stamp && ( $last['handed'] ?? true ) !== false && ( $last['problem']['code'] ?? '' ) !== 'unfinished' && self::complete( $appData ) === true )
					return $answer( null, false, $last );

				$read = Store::read( $appData );

				// Nothing that is a file of a theme: this project has no working theme, and nothing is made of what else there is - unless an output of one is there: its
				// folder was taken away, and the report says so, the output stays
				if( $read['files'] === [] && $read['problem'] !== null && in_array( $read['problem']['code'], [ 'empty', 'unreadable' ], true ) === true && (int) ( $last['built']['at'] ?? 0 ) === 0 )
					return $answer( null, false, null );

				if( $read['problem'] !== null ) {

					$report = [ 'stamp' => $stamp, 'problem' => $read['problem'] + [ 'message' => \Nino\Modules\Theme::why( $read['problem'] ) ], 'skipped' => $read['skipped'] ] + $last + self::_empty();

					return $answer( self::_put( $appData, [], $report ), false, $report );
				}

				$made = self::compile( $appData, $read['files'] );
				$frames = Frames::plan( $appData, $read['files'], $adopt );
				$existing = is_file( $sheet ) === true ? (string) file_get_contents( $sheet ) : null;
				$looks = '<?php return '. var_export( $made['looks'], true ). ';';
				$report = [
					'stamp'		=> $stamp,
					'built'		=> [ 'at' => time(), 'stamp' => $stamp ],
					'theme'		=> $made['theme'],
					'problem'	=> null,
					'skipped'	=> $read['skipped'],
					'absent'	=> $made['absent'],
					'resting'	=> $made['resting'],
					'dropped'	=> $made['dropped'],
					'foreign'	=> $existing !== null && self::isOwn( $existing ) === false,
					'brand'		=> $made['brand'],
					'suggestion'	=> $made['suggestion'],
					'handed'	=> ( $last['suggestion'] ?? null ) === $made['suggestion'] && ( $last['handed'] ?? true ) !== false,
					'frames'	=> $frames['report'],
				];

				// The texts of the frames first: a template that is swapped reads them
				$failed = Frames::write( $appData, $frames );

				if( $failed !== null )
					return $answer( [ 'code' => 'swap', 'path' => $failed, 'params' => [] ], false, $report );

				$problem = self::_put( $appData, [ $sheet => $made['css'], \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::LOOKS ) => $looks ], $report, $frames );

				return $answer( $problem, $problem === null, $report );
			}, $problem, $wait );

			if( $result === null )
				return $answer( $problem, false, null );

			// What this request has read of the looks is the output that was
			unset( $appData['./nino/theme/looks'] );

			// The brand the theme suggests is another than the one of the last build, this is the first build, or the last attempt failed: Design builds the stylesheet of the brand
			if( $result['built'] === true && ( $result['report']['handed'] ?? true ) === false ) {

				// A project that was no theme website when the request began has not the hook that answers the suggestion
				if( in_array( [ \Nino\Modules\Theme::class, 'suggestion' ], \Nino\Callbacks::registered( $appData, \Nino\Modules\Design::SUGGESTION ), true ) === false )
					\Nino\Modules\Theme::init( $appData );

				if( \Nino\Modules\Design::build( $appData ) === true ) {

					// Said in the report; where this cannot be had, the next check of the workbench asks Design afresh
					Store::under( $appData, function() use ( &$appData ): null {

						$report = self::report( $appData );

						if( $report !== [] && ( $report['handed'] ?? true ) === false )
							self::_put( $appData, [], array_replace( $report, [ 'handed' => true ] ) );

						return null;
					}, $busy, false );

					$result['report']['handed'] = true;
				}
			}

			return $result;
		}

		/**
		 *	Whether the four files of the output are there: the stylesheet, the looks, the map of the frames and the report. One that is missing is made by the next build, whatever the report says of the stamp
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool
		 */
		public static function complete( array &$appData ): bool {

			foreach( [ \Nino\Modules\Theme::SHEET, \Nino\Modules\Theme::LOOKS, \Nino\Modules\Theme::MAP, \Nino\Modules\Theme::REPORT ] as $path )
				if( is_file( \Nino\Filesystem::path( $appData, $path ) ) === false )
					return false;

			return true;
		}

		/**
		 *	The report of the last build or refused build, as it is on the disk: read afresh, never from a cache of this request
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											As the docblock says; [] where there is none or it is no report
		 */
		public static function report( array &$appData ): array {

			$file = \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::REPORT );

			if( is_file( $file ) === false )
				return [];

			// A file that prints - the project's hand was in it - says its text to nobody
			ob_start();

			try {
				$report = ( static fn( string $path ): mixed => include $path )( $file );
			}
			catch( \Throwable ) {
				$report = [];
			}

			ob_end_clean();

			return is_array( $report ) === true ? $report : [];
		}

		/**
		 *	Whether a stylesheet is what the compiler wrote and nobody changed: the head names the sha256 of the text after it
		 *
		 *	@param		string		$css
		 *
		 *	@return 	bool
		 */
		public static function isOwn( string $css ): bool {

			return preg_match( self::HEAD_PATTERN, $css, $found ) === 1 && hash( 'sha256', substr( $css, strlen( $found[0] ) ) ) === $found[1];
		}

		/**
		 *	The parts of a report that a refused build does not change are those of the last one; where there is none, these
		 *
		 *	@return 	array
		 */
		private static function _empty(): array {
			return [ 'built' => null, 'theme' => null, 'absent' => [], 'resting' => [], 'dropped' => [], 'foreign' => false, 'brand' => null, 'suggestion' => null, 'handed' => true, 'frames' => [ 'missing' => [], 'replaced' => [], 'images' => [], 'foreign' => [] ] ];
		}

		/**
		 *	Why a contract is not met, null where it is. The contract is <feature>@<constraint>; the feature kernel is the version of the kernel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$contract
		 *
		 *	@return 	array|null								[ 'why' => feature (not there) or version (not one the constraint takes), 'have' => the version there is ]
		 */
		private static function _unmet( array &$appData, string $contract ): ?array {

			[ $feature, $constraint ] = array_pad( explode( '@', $contract, 2 ), 2, '' );

			$have = $feature === 'kernel' ? \Nino\VERSION : \Nino\Features::get( $appData, $feature )['version'] ?? null;

			if( $have === null )
				return [ 'why' => 'feature', 'have' => '' ];

			return \Nino\Features::satisfies( $constraint, (string) $have ) === true ? null : [ 'why' => 'version', 'have' => (string) $have ];
		}

		/**
		 *	The rule of the token values of a look: .<component>--look-<look> { (a) the values of the look, in the order of their keys, (b) each token of the group that
		 *	reads one of them, directly or through others, and that the look does not set, with the text it has on :root, in the order of their keys }. A value that
		 *	cannot be written is left out and named in $dropped
		 *
		 *	A token that is worked out from another one - --button-space-inline reads --button-space - is worked out where it is set, which is :root: a look that
		 *	sets --button-space on its element leaves it alone (measured in Chromium: the padding at the sides and the small and large sizes do not follow). So the
		 *	rule repeats each of them, with the text it has on :root - the value of the theme where the theme sets it, else the default of the group - and
		 *	each works out from the tokens of the look where it is set. A token that reads none of them, a fixed length of the theme among them, is not repeated.
		 *	No :where() stands before the selector: the rule has to win against the rule of the grounds and against the colour tokens on :root
		 *
		 *	@param		array			$group				The declared group, as \Nino\Components::groups() has it
		 *	@param		array			$set					The tokens the theme writes for the group: key => [ token, written, colour, the custom properties written beside it ]
		 *	@param		string		$part					The group of the part
		 *	@param		string		$component		The component of the look
		 *	@param		string		$look					The look
		 *	@param		array			$values				key => value, as the part.json has them under tokens of the look
		 *	@param		array			&$dropped			(reference) The dropped values of the build; the ones of this look are added
		 *	@param		string		$kind					'look' for a look, 'mod' for an addition: the class is <component>--<kind>-<word> and a dropped value names it under the key $kind
		 *
		 *	@return 	string										'' where the look has no value that can be written
		 */
		private static function _lookRule( array $group, array $set, string $part, string $component, string $look, array $values, array &$dropped, string $kind = 'look' ): string {

			$own = [];
			$beside = [];

			foreach( $values as $key => $value ) {

				$key = (string) $key;
				$spec = $group['tokens'][$key] ?? null;
				$value = is_scalar( $value ) === true ? (string) $value : '';
				$why = 'token';

				if( is_array( $spec ) === true && explode( '.', $key, 2 )[0] === $component )
					$why = \Nino\Components::validValue( $spec, $value ) === true ? null : 'value';

				if( $why === null ) {

					$own[$key] = \Nino\Components::written( $spec, $value );
					$beside[$key] = \Nino\Components::siblings( $spec, $value );
				}
				else
					$dropped[] = [ 'part' => $part, 'token' => $key, 'value' => $value, 'why' => $why, $kind => $component. '.'. $look ];
			}

			if( $own === [] )
				return '';

			ksort( $own );

			$lines = [];
			$reading = [];
			$texts = [];

			foreach( $own as $key => $value ) {

				$lines[$group['tokens'][$key]['token']] = $value;
				$reading[$group['tokens'][$key]['token']] = true;

				// What belongs to the value is set where the token is: a look that sets a gradient to none must set the writing on it as well, which the page would inherit from :root otherwise
				foreach( $beside[$key] as $property => $text )
					$lines[$property] = $text;
			}

			foreach( (array) $group['tokens'] as $key => $spec )
				if( isset( $own[$key] ) === false )
					$texts[(string) $key] = (string) ( isset( $set[$key] ) === true ? $set[$key][1] : ( $spec['default'] ?? '' ) );

			ksort( $texts );

			$repeated = [];

			// Each pass adds the tokens that read one found before; the last adds none
			do {

				$added = false;

				foreach( $texts as $key => $text ) {

					$token = $group['tokens'][$key]['token'];

					if( isset( $reading[$token] ) === true )
						continue;

					preg_match_all( '/var\((--[a-z0-9-]+)\)/', $text, $found );

					if( array_intersect_key( array_flip( $found[1] ), $reading ) !== [] ) {
						$reading[$token] = true;
						$repeated[$key] = $text;
						$added = true;
					}
				}
			} while( $added === true );

			ksort( $repeated );

			foreach( $repeated as $key => $text )
				$lines[$group['tokens'][$key]['token']] = $text;

			return self::_root( $lines, '.'. $component. '--'. $kind. '-'. $look );
		}

		/**
		 *	One rule of tokens
		 *
		 *	@param		array			$lines				token => value
		 *	@param		string		$selector			Where they are set
		 *
		 *	@return 	string
		 */
		private static function _root( array $lines, string $selector = ':root' ): string {

			$text = '';

			foreach( $lines as $token => $value )
				$text .= "\t". $token. ': '. $value. ";\n";

			return $selector. " {\n". $text. '}';
		}

		/**
		 *	Swap files, and the report after them. Each is written beside its place first, all before the first is renamed; a file whose bytes are those in its place is
		 *	left, so that the stylesheet keeps its time and the bundle of the site is not built again for nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$outputs			path => bytes, in the order they are renamed
		 *	@param		array			$report				The report, written after them
		 *
		 *	@return 	array|null								null where all was swapped; else [ 'code' => 'swap', 'path' => the file, 'params' => [] ]
		 */
		private static function _put( array &$appData, array $outputs, array $report, ?array $frames = null ): ?array {

			$templates = [];

			// The templates of the frames and their map come before the report, so that the report that holds the stamp is the last to change. A template is swapped before the map names its word, and
			// the templates that go are removed after it: a page that names a word the map has not draws the standard frame, and none draws a file that is half there
			if( $frames !== null ) {

				foreach( $frames['put'] as $name => $bytes )
					$outputs[\Nino\Filesystem::path( $appData, '/templates/'. $name )] = $bytes;

				$outputs[\Nino\Filesystem::path( $appData, \Nino\Modules\Theme::MAP )] = '<?php return '. var_export( array_diff_key( $frames['map'], [ 'built' => 1 ] ), true ). ';';
				$templates = array_map( static fn( string $name ): string => \Nino\Filesystem::path( $appData, '/templates/'. $name ), array_values( array_filter( $frames['gone'], [ Frames::class, 'isFrame' ] ) ) );
			}

			$outputs[\Nino\Filesystem::path( $appData, \Nino\Modules\Theme::REPORT )] = '<?php return '. var_export( $report, true ). ';';
			$staged = [];
			$sheet = \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::SHEET );

			foreach( [ '/assets', \Nino\Modules\Theme::LIVE ] + ( $frames !== null ? [ 2 => '/templates' ] : [] ) as $folder )
				\Nino\Filesystem::forceDir( $appData, $folder );

			foreach( $outputs as $path => $bytes ) {

				if( is_file( $path ) === true && (string) file_get_contents( $path ) === $bytes )
					continue;

				$temp = $path. '.'. bin2hex( random_bytes( 6 ) ). '.tmp';

				if( @file_put_contents( $temp, $bytes ) !== strlen( $bytes ) ) {

					foreach( $staged + [ $temp => $path ] as $left => $name )
						@unlink( $left );

					return [ 'code' => 'swap', 'path' => basename( $path ), 'params' => [] ];
				}

				$mode = @fileperms( $path );

				if( $mode !== false )
					@chmod( $temp, $mode & 0777 );

				$staged[$temp] = $path;
			}

			$before = is_file( $sheet ) === true ? (int) filemtime( $sheet ) : 0;
			$swapped = in_array( $sheet, $staged, true );
			$relooked = in_array( \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::LOOKS ), $staged, true );
			$retemplated = $frames !== null && ( $frames['texts']['set'] !== [] || $frames['texts']['drop'] !== []);

			foreach( $staged as $path )
				if( str_starts_with( $path, \Nino\Filesystem::path( $appData, '/templates' ). '/' ) === true )
					$retemplated = true;

			foreach( $staged as $temp => $path ) {

				if( @rename( $temp, $path ) === false ) {

					foreach( $staged as $left => $name )
						@unlink( $left );

					return [ 'code' => 'swap', 'path' => basename( $path ), 'params' => [] ];
				}

				unset( $staged[$temp] );

				if( function_exists( 'opcache_invalidate' ) === true && str_ends_with( $path, '.php' ) === true )
					opcache_invalidate( $path, true );
			}

			/*	The stamp of the bundle of the site is the size and the modification time in whole seconds of each file (\Nino\Modules\Assets,
				_getFileHashes()): a stylesheet that is built twice in a second to the same size - a value changed for another of the same length - keeps the stamp, and the
				bundle keeps the old one. The file is given a time later than the floor, which is the highest of the time the file had before, the last time this process
				gave it and, for a file that was not there, the current second; one that is not later is set to the floor plus a second. Design builds its stylesheet the
				same way	*/
			if( $swapped === true ) {

				clearstatcache( true, $sheet );
				$last = max( $before, self::$_stamped[$sheet] ?? 0, $before === 0 ? time() : 0 );

				if( (int) filemtime( $sheet ) <= $last )
					touch( $sheet, $last + 1 );

				clearstatcache( true, $sheet );
				self::$_stamped[$sheet] = (int) filemtime( $sheet );
			}

			// A template of a frame the build wrote that no form asks for any more: its file goes after the map that no more names its word
			foreach( $templates as $path )
				if( is_file( $path ) === true && is_link( $path ) === false && @unlink( $path ) === true )
					$retemplated = true;

			unset( $appData['./nino/html/cache'] );

			// The looks are in the pages that are kept: the class of a look of the page, and the look each component is drawn with where a page names none, are written into the
			// page before it is stored. A build that no post of the workbench follows - the folder was changed by hand, and a GET of the workbench builds it - leaves the stored pages
			// with the standard of the build before until their time is out (measured in a project: the page of the cache answered with the class of the old standard on the <html>)
			if( $relooked === true || $retemplated === true )
				\Nino\Modules\Cache::drop( $appData );

			return null;
		}
	}
}
