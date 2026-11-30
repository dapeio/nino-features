<?php
declare(strict_types=1);

/**
 *	Nino features
 *	files-hold.php	The handler of the file: protocol that files-smoke.php installs in a process that takes the last chunk of an upload: everything goes through to the
 *									real file functions, and the process stops at one step of putting the part together until the test lets it go. The test is another process, so
 *									what it does to the folder while this one waits is what a request that comes in at that moment does. The signal files are the whole of the
 *									protocol: held.<stage> says the process stands at the step, go.<stage> lets it on.
 *
 *									The steps, by what the upload does there:
 *										order			the length of the part is asked for, before a chunk is taken: the check that the chunk is the next one
 *										append		the part is opened for the bytes of the chunk (a write mode)
 *										lock			the part is open, and the lock that makes it this request's alone is asked for
 *										size			the chunk is written and the part is closed - the next thing asked is how long the part is
 *										sniff			the first read of the part: finfo asks what the bytes are
 *										hash			the second read of the part: the sha256 of it
 *										rename		the part is made the file
 */
final class FilesHold {

	public $context;

	private $handle = null;
	private $directory = null;
	private bool $writes = false;
	private bool $part = false;

	private static string $stage = '';
	private static string $signals = '';
	private static int $reads = 0;
	private static int $stats = 0;

	/**
	 *	Take the file: protocol over, for this process
	 *
	 *	@param		string		$stage				order, append, lock, size, sniff, hash or rename
	 *	@param		string		$signals			The directory the two signal files are made in and looked for
	 *
	 *	@return 	void
	 */
	public static function install( string $stage, string $signals ): void {

		self::$stage = $stage;
		self::$signals = $signals;
		stream_wrapper_unregister( 'file' );
		stream_wrapper_register( 'file', self::class );
	}

	/**
	 *	Run a call with the file functions of php, the way they are without this handler
	 *
	 *	@param		callable	$call
	 *
	 *	@return 	mixed
	 */
	private static function real( callable $call ): mixed {

		stream_wrapper_restore( 'file' );

		try {
			return $call();
		}
		finally {
			stream_wrapper_unregister( 'file' );
			stream_wrapper_register( 'file', self::class );
		}
	}

	/**
	 *	Stand at a step: say so, and wait for the word to go on
	 *
	 *	@param		string		$stage
	 *
	 *	@return 	void
	 */
	private static function hold( string $stage ): void {

		if( self::$stage !== $stage )
			return;

		self::real( static function() use ( $stage ): void {

			touch( self::$signals. '/held.'. $stage );

			while( is_file( self::$signals. '/go.'. $stage ) === false )
				usleep( 200 );
		} );
	}

	public function stream_open( string $path, string $mode, int $options, ?string &$opened ): bool {

		$this->part = str_ends_with( $path, '.part' );
		$this->writes = $mode !== 'rb' && $mode !== 'r';

		if( $this->part === true ) {

			if( $this->writes === true )
				self::hold( 'append' );
			else if( ++self::$reads === 1 )
				self::hold( 'sniff' );
			else
				self::hold( 'hash' );
		}

		$this->handle = self::real( static fn(): mixed => @fopen( $path, $mode ) );

		return $this->handle !== false;
	}

	public function stream_read( int $count ): string|false { return fread( $this->handle, $count ); }
	public function stream_write( string $data ): int { return (int) fwrite( $this->handle, $data ); }
	public function stream_eof(): bool { return feof( $this->handle ); }
	public function stream_stat(): array|false { return fstat( $this->handle ); }
	public function stream_lock( int $operation ): bool {

		if( $this->part === true && $this->writes === true && $operation === LOCK_EX )
			self::hold( 'lock' );

		return flock( $this->handle, $operation );
	}

	public function stream_flush(): bool { return fflush( $this->handle ); }
	public function stream_seek( int $offset, int $whence ): bool { return fseek( $this->handle, $offset, $whence ) === 0; }
	public function stream_tell(): int { return (int) ftell( $this->handle ); }
	public function stream_truncate( int $size ): bool { return ftruncate( $this->handle, $size ); }
	public function stream_set_option( int $option, int $arg1, ?int $arg2 ): bool { return false; }
	public function stream_cast( int $as ) { return $this->handle; }

	public function stream_close(): void {

		fclose( $this->handle );

		if( $this->part === true && $this->writes === true )
			self::hold( 'size' );
	}

	public function stream_metadata( string $path, int $option, mixed $value ): bool {

		return self::real( static fn(): bool => match( $option ) {
			STREAM_META_TOUCH	=> is_array( $value ) === true ? @touch( $path, ...$value ) : @touch( $path ),
			STREAM_META_ACCESS	=> @chmod( $path, $value ),
			default						=> false,
		} );
	}

	public function url_stat( string $path, int $flags ): array|false {

		// The second look at the part is the check of its length: the first one asked whether it is there
		if( str_ends_with( $path, '.part' ) === true && ++self::$stats === 2 )
			self::hold( 'order' );

		return self::real( static fn(): array|false => ( $flags & STREAM_URL_STAT_QUIET ) !== 0 ? @stat( $path ) : stat( $path ) );
	}

	public function unlink( string $path ): bool { return self::real( static fn(): bool => @unlink( $path ) ); }
	public function mkdir( string $path, int $mode, int $options ): bool { return self::real( static fn(): bool => @mkdir( $path, $mode, ( $options & STREAM_MKDIR_RECURSIVE ) !== 0 ) ); }
	public function rmdir( string $path, int $options ): bool { return self::real( static fn(): bool => @rmdir( $path ) ); }

	public function rename( string $from, string $to ): bool {

		if( str_ends_with( $from, '.part' ) === true )
			self::hold( 'rename' );

		return self::real( static fn(): bool => @rename( $from, $to ) );
	}

	public function dir_opendir( string $path, int $options ): bool { $this->directory = self::real( static fn(): mixed => @opendir( $path ) ); return $this->directory !== false; }
	public function dir_readdir(): string|false { return readdir( $this->directory ); }
	public function dir_rewinddir(): bool { rewinddir( $this->directory ); return true; }
	public function dir_closedir(): bool { closedir( $this->directory ); return true; }
}
