<?php

/**
 * Copy this file to config.php and fill it in. config.php is git-ignored: it is
 * the only file that should ever hold anything specific to one machine.
 *
 *   cp config.example.php config.php
 */

declare( strict_types=1 );

return array(
	// Where the SQLite file lives. Relative paths are resolved from the
	// repository root, so this works the same from bin/, public/ and tests/.
	'database'      => 'database/bhromon.sqlite',

	// Used when the app is served from a subdirectory, e.g. '/bhromon'.
	// Empty string is right for `php -S localhost:8000 -t public`.
	'base_url'      => '',

	// Shown in the header, the footer and the <title>.
	'app_name'      => 'Bhromon BD',
	'currency'      => 'BDT ',
	'timezone'      => 'Asia/Dhaka',

	// false on any host you do not control. When true, errors are printed and
	// logged to stderr; when false, visitors get the 404/500 page and nothing else.
	'debug'         => false,

	// Uploads for tour images. Keep this under your PHP `upload_max_filesize`
	// (2M on many shared hosts) or the browser will fail before PHP sees the file.
	'uploads_path'  => 'public/uploads',
	'uploads_url'   => 'uploads',
	'max_upload'    => 1572864, // 1.5 MB, in bytes
	'allowed_types' => array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp' ),

	// Login rate limiting: after `max_attempts` failures for one email+IP inside
	// `window_minutes`, further attempts are refused until the window passes.
	'login_max_attempts' => 5,
	'login_window_minutes' => 15,

	// Session cookie. `secure` must be true behind HTTPS; it is false here
	// because `php -S localhost:8000` is plain HTTP.
	'session_name'  => 'bhromon_session',
	'session_secure' => false,
);
