<?php
declare(strict_types=1);

namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Locks		The locks of the kernel that make a step of the package alone for what it is about: the address of a person (find or make the client, write the row), an event (make its project, match the releases of it) and a message (hand a row over, let go of the
	 *						rest). A lock is a file below /data/.locks that the kernel makes and never takes away, so the package holds a fixed number of them - STRIPES for each family, chosen by the first two hex digits of a
	 *						hash of what the step is about - and none for a person or a message: nothing is left on the disk that says whether an address was ever signed up, and nothing grows. Two things that share a stripe
	 *						wait for each other, which costs a moment and nothing else. A lock is waited for at most LIMIT seconds (a test sets the limit with LIMIT_KEY): after that the step is busy and nothing was
	 *						done, and the answer says so. Nothing here is held while a database transaction of the core runs, and no step takes a second lock while it holds one: the kernel gives back at once a lock the process holds already, so a step inside a step on the same stripe would let go of the outer lock when it ends, so held() refuses any step inside a step with a \LogicException before anything is done.
	 *						A step that holds a lock is as long as one row of a message or the step of one person, and between two rows of a hand-over the lock is free for a moment only, so that the word to let go of the rest
	 *						waits for a gap that comes with every row and may wait the whole limit where a wave is long - the answer is then busy, and nothing was done.
	 *
	 *	@package						Dape/Nino
	 */
	class Locks {

		/**	The files of a family: the first two hex digits of a hash	*/
		public const int STRIPES = 256;

		/**	The seconds a lock is waited for	*/
		public const float LIMIT = 10.0;

		/**	The key of the app data that holds the paths of the stripes the request holds now	*/
		public const string HELD_KEY = './crm-workshops/locks/held';

		/**	The key of the app data that sets the limit: a test does, nothing else	*/
		public const string LIMIT_KEY = './crm-workshops/locks/limit';

		/**
		 *	The virtual path of the lock of a thing
		 *
		 *	@param		string		$family				person, event or message
		 *	@param		string		$thing				What the step is about, as it is compared
		 *
		 *	@return 	string
		 */
		public static function path( string $family, string $thing ): string {

			return '/data/crm-workshops-'. $family. '-'. substr( hash( 'sha256', $thing ), 0, 2 );
		}

		/**
		 *	Run a step alone for its thing
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$family
		 *	@param		string		$thing
		 *	@param		callable	$step					Without arguments; its answer is the answer
		 *
		 *	@return 	array											The answer of the step; [ 'status' => 'busy' ] where the lock was not had within the limit (another holds it, or one that shares its stripe), [ 'status' => 'locks' ] at once where the folder of the locks cannot be used
		 */
		public static function held( array &$appData, string $family, string $thing, callable $step ): array {

			$path = self::path( $family, $thing );

			// No step takes a second lock while it holds one. Where it is the same stripe the kernel would answer true at once (a path this process holds already) and the unlock of the inner step would let go of the outer lock, so the step would run unguarded - a thing that is refused before anything is done, not answered with busy. The paths held by this request are kept in its app data (HELD_KEY)
			if( ( $appData[self::HELD_KEY] ?? [] ) !== [] )
				throw new \LogicException( 'Locks::held() was called inside a step that holds a lock: '. implode( ', ', array_keys( $appData[self::HELD_KEY] ) ) );

			$limit = is_int( $appData[self::LIMIT_KEY] ?? null ) === true || is_float( $appData[self::LIMIT_KEY] ?? null ) === true ? (float) $appData[self::LIMIT_KEY] : self::LIMIT;
			$until = microtime( true ) + $limit;

			while( \Nino\Filesystem::lockFile( $appData, $path, false ) === false ) {

				// A folder of locks that cannot be used - it cannot be made, a file is in its place, it is not writable - is no lock held by another: the answer is its own, at once, and the log says so
				if( \Nino\Filesystem::lockUsable( $appData, $path ) === false ) {

					trigger_error( 'Locks: the folder of the locks of the kernel cannot be used, so no step that needs a lock is done', E_USER_WARNING );

					return [ 'status' => 'locks' ];
				}

				if( microtime( true ) >= $until )
					return [ 'status' => 'busy' ];

				usleep( 5000 );
			}

			$appData[self::HELD_KEY][$path] = true;

			try {
				return $step();
			}
			finally {
				unset( $appData[self::HELD_KEY][$path] );
				\Nino\Filesystem::unlockFile( $appData, $path );
			}
		}
	}
}
