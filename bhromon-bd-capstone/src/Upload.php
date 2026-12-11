<?php

/**
 * Storing one uploaded tour image, and refusing everything else.
 *
 * The rules, in the order they are applied:
 *
 *  1. the upload must have arrived without a PHP error code;
 *  2. it must be no larger than `max_upload`;
 *  3. its type is decided by reading the file with finfo — never by the name the
 *     browser sent, and never by the extension;
 *  4. getimagesize() must agree that it is an image with real dimensions;
 *  5. it is saved under a random name with an extension this class chose.
 *
 * The browser's filename is never used for anything, so `../../index.php` or
 * `shell.php.png` cannot influence where the file lands. The uploads directory
 * also carries an .htaccess that refuses to execute anything, because a single
 * mistake in this class should not become a shell.
 */

declare( strict_types=1 );

final class Upload {

	/**
	 * @param array<string,mixed> $file One entry from $_FILES.
	 * @return array{ok:bool,error:string,path:string}
	 */
	public static function store( array $file, string $subdir = 'tours' ): array {
		global $config;

		$maxBytes = (int) ( $config['max_upload'] ?? 1572864 );

		if ( ! isset( $file['error'] ) || is_array( $file['error'] ) ) {
			return self::fail( 'No file was uploaded.' );
		}

		$code = (int) $file['error'];
		if ( UPLOAD_ERR_NO_FILE === $code ) {
			return self::fail( 'No file was uploaded.' );
		}
		if ( UPLOAD_ERR_OK !== $code ) {
			return self::fail( self::phpError( $code, $maxBytes ) );
		}

		$tmp = (string) ( $file['tmp_name'] ?? '' );
		if ( '' === $tmp || ! is_uploaded_file( $tmp ) || ! is_file( $tmp ) ) {
			return self::fail( 'The upload did not arrive as a file.' );
		}

		// Everything decided from the file itself lives in inspect(), so the rules
		// can be tested without a web server and without weakening is_uploaded_file().
		$checked = self::inspect( $tmp );
		if ( ! $checked['ok'] ) {
			return self::fail( $checked['error'] );
		}

		$dir = self::root() . '/' . self::cleanSubdir( $subdir );
		if ( ! is_dir( $dir ) && ! mkdir( $dir, 0o755, true ) && ! is_dir( $dir ) ) {
			return self::fail( 'The uploads directory could not be created. Check `uploads_path` in config.php.' );
		}

		$name   = bin2hex( random_bytes( 10 ) ) . '.' . $checked['extension'];
		$target = $dir . '/' . $name;

		// The path is built from a random hex name and an extension out of the
		// whitelist above, so it cannot climb out of the directory. The check is
		// kept anyway: it costs one realpath().
		$realDir = realpath( $dir );
		if ( false === $realDir || ! str_starts_with( $target, $realDir . '/' ) ) {
			return self::fail( 'That upload destination is not inside the uploads folder.' );
		}

		if ( ! move_uploaded_file( $tmp, $target ) ) {
			return self::fail( 'The file could not be saved. Check the permissions on ' . self::cleanSubdir( $subdir ) . '.' );
		}
		@chmod( $target, 0o644 );

		return array(
			'ok'    => true,
			'error' => '',
			'path'  => trim( self::cleanSubdir( $subdir ) . '/' . $name, '/' ),
		);
	}


	/**
	 * The rules that can be applied to a file on disk, without moving it:
	 * non-empty, inside the size limit, really an image, of a type this project
	 * accepts.
	 *
	 * @return array{ok:bool,error:string,extension:string,mime:string}
	 */
	public static function inspect( string $path ): array {
		global $config;

		$maxBytes = (int) ( $config['max_upload'] ?? 1572864 );
		$allowed  = (array) ( $config['allowed_types'] ?? array() );

		if ( ! is_file( $path ) ) {
			return array( 'ok' => false, 'error' => 'The upload did not arrive as a file.', 'extension' => '', 'mime' => '' );
		}

		$size = (int) filesize( $path );
		if ( $size <= 0 ) {
			return array( 'ok' => false, 'error' => 'That file is empty.', 'extension' => '', 'mime' => '' );
		}
		if ( $size > $maxBytes ) {
			return array(
				'ok'        => false,
				'error'     => 'That file is ' . self::human( $size ) . '. The limit is ' . self::human( $maxBytes ) . '.',
				'extension' => '',
				'mime'      => '',
			);
		}

		$mime = self::detectMime( $path );
		if ( '' === $mime || ! isset( $allowed[ $mime ] ) ) {
			return array(
				'ok'        => false,
				'error'     => 'That is not a JPEG, PNG or WebP image. The file says it is '
					. ( '' === $mime ? 'something unreadable' : $mime ) . '.',
				'extension' => '',
				'mime'      => $mime,
			);
		}

		$info = @getimagesize( $path );
		if ( false === $info || (int) $info[0] < 1 || (int) $info[1] < 1 ) {
			return array(
				'ok'        => false,
				'error'     => 'That file has an image type but no readable image inside it.',
				'extension' => '',
				'mime'      => $mime,
			);
		}

		return array( 'ok' => true, 'error' => '', 'extension' => (string) $allowed[ $mime ], 'mime' => $mime );
	}

	/**
	 * The value that goes into `tours.image`: relative to the uploads directory,
	 * so it can be served from the web root. `image_url()` knows what to do with it.
	 *
	 * @param array<string,mixed> $file
	 * @return array{ok:bool,error:string,path:string}
	 */
	public static function storeForTour( array $file ): array {
		$result = self::store( $file, 'tours' );
		if ( $result['ok'] ) {
			$result['path'] = 'uploads/' . $result['path'];
		}

		return $result;
	}

	/**
	 * Delete a previously stored file. Only paths that resolve inside the uploads
	 * directory are touched, and the result of a missing file is "already gone".
	 */
	public static function remove( ?string $relativePath ): bool {
		$relativePath = ltrim( trim( (string) $relativePath ), '/' );
		if ( '' === $relativePath || ! str_starts_with( $relativePath, 'uploads/' ) ) {
			return false;
		}

		$root = realpath( self::root() );
		if ( false === $root ) {
			return false;
		}

		$full = realpath( $root . '/' . substr( $relativePath, strlen( 'uploads/' ) ) );
		if ( false === $full || ! str_starts_with( $full, $root . '/' ) || ! is_file( $full ) ) {
			return false;
		}

		return @unlink( $full );
	}

	public static function root(): string {
		global $config;

		$path = (string) ( $config['uploads_path'] ?? 'public/uploads' );

		return str_starts_with( $path, '/' ) ? rtrim( $path, '/' ) : rtrim( dirname( __DIR__ ) . '/' . $path, '/' );
	}

	public static function human( int $bytes ): string {
		if ( $bytes >= 1048576 ) {
			return round( $bytes / 1048576, 1 ) . ' MB';
		}
		if ( $bytes >= 1024 ) {
			return round( $bytes / 1024 ) . ' KB';
		}

		return $bytes . ' bytes';
	}

	private static function detectMime( string $path ): string {
		if ( ! function_exists( 'finfo_open' ) ) {
			return '';
		}

		$finfo = finfo_open( FILEINFO_MIME_TYPE );
		if ( false === $finfo ) {
			return '';
		}

		$mime = (string) finfo_file( $finfo, $path );
		finfo_close( $finfo );

		return strtolower( trim( $mime ) );
	}

	private static function cleanSubdir( string $subdir ): string {
		$clean = preg_replace( '/[^a-z0-9_-]/i', '', $subdir ) ?? '';

		return '' === $clean ? 'tours' : trim( $clean, '/' );
	}

	private static function phpError( int $code, int $maxBytes ): string {
		return match ( $code ) {
			UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'That file is larger than this server accepts. The limit here is ' . self::human( $maxBytes ) . '.',
			UPLOAD_ERR_PARTIAL    => 'The upload was cut off before it finished. Try again.',
			UPLOAD_ERR_NO_TMP_DIR => 'The server has no temporary directory to upload into.',
			UPLOAD_ERR_CANT_WRITE => 'The server could not write the file to disk.',
			UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the upload.',
			default               => 'The file did not upload (error code ' . $code . ').',
		};
	}

	/**
	 * @return array{ok:bool,error:string,path:string}
	 */
	private static function fail( string $message ): array {
		return array( 'ok' => false, 'error' => $message, 'path' => '' );
	}
}
