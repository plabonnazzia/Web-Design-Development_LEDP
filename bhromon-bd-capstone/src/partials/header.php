<?php
/**
 * The document head, the skip link and the navigation. Every page includes this
 * through render_page(), so the <html>, <head> and <body> tags exist once.
 *
 * @var array<string,mixed> $data
 * @var string $page_title
 * @var string $page_description
 */

declare( strict_types=1 );

$appName     = (string) ( $config['app_name'] ?? 'Bhromon BD' );
$title       = trim( (string) ( $page_title ?? '' ) );
$documentTitle = '' === $title ? $appName : $title . ' · ' . $appName;
$description = trim( (string) ( $page_description ?? '' ) );
if ( '' === $description ) {
	$description = 'Sample tour packages across the eight divisions of Bangladesh. A learning project: every tour here is invented.';
}

$canonical = ( isset( $_SERVER['REQUEST_SCHEME'] ) ? $_SERVER['REQUEST_SCHEME'] : 'http' )
	. '://' . ( $_SERVER['HTTP_HOST'] ?? 'localhost' ) . ( $_SERVER['REQUEST_URI'] ?? '/' );
$user = Auth::user();
?>
<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo e( $documentTitle ); ?></title>
	<?php if ( ! empty( $noindex ) ) : ?>
		<meta name="robots" content="noindex, nofollow">
	<?php endif; ?>
	<meta name="description" content="<?php echo e( $description ); ?>">
	<link rel="canonical" href="<?php echo e( $canonical ); ?>">
	<link rel="icon" href="<?php echo e( asset( 'img/favicon.svg' ) ); ?>" type="image/svg+xml">
	<meta name="color-scheme" content="light dark">

	<meta property="og:type" content="website">
	<meta property="og:site_name" content="<?php echo e( $appName ); ?>">
	<meta property="og:title" content="<?php echo e( $documentTitle ); ?>">
	<meta property="og:description" content="<?php echo e( $description ); ?>">
	<meta property="og:url" content="<?php echo e( $canonical ); ?>">
	<meta property="og:image" content="<?php echo e( asset( 'img/div/chattogram.svg' ) ); ?>">
	<meta name="twitter:card" content="summary_large_image">
	<meta name="theme-color" content="#0f766e">

	<meta name="csrf-token" content="<?php echo e( Csrf::token() ); ?>">
	<meta name="wishlist-endpoint" content="<?php echo e( url( '/api/wishlist.php' ) ); ?>">

	<link rel="stylesheet" href="<?php echo e( asset( 'vendor/bootstrap/bootstrap.min.css' ) ); ?>">
	<link rel="stylesheet" href="<?php echo e( asset( 'vendor/bootstrap-icons/bootstrap-icons.min.css' ) ); ?>">
	<link rel="stylesheet" href="<?php echo e( asset( 'css/app.css' ) ); ?>">

	<script nonce="<?php echo e( Security::nonce() ); ?>">
		// Applied before first paint so a dark-mode visitor never sees a white flash.
		(function () {
			try {
				var stored = localStorage.getItem('bhromon-theme');
				if (stored === 'dark' || stored === 'light') {
					document.documentElement.setAttribute('data-bs-theme', stored);
				}
			} catch (e) {}
		})();
	</script>
</head>
<body class="d-flex flex-column min-vh-100">
<a class="skip-link" href="#main">Skip to main content</a>

<header class="site-header border-bottom sticky-top">
	<nav class="navbar navbar-expand-lg" aria-label="Main navigation">
		<div class="container">
			<a class="navbar-brand d-flex align-items-center gap-2" href="<?php echo e( url( '/' ) ); ?>">
				<span class="brand-mark" aria-hidden="true"><i class="bi bi-compass"></i></span>
				<span class="brand-text"><?php echo e( $appName ); ?></span>
			</a>

			<div class="d-flex align-items-center gap-2 order-lg-3">
				<button class="btn btn-sm btn-outline-secondary theme-toggle" type="button"
					id="theme-toggle" aria-pressed="false" aria-label="Switch to dark theme"
					title="Switch theme">
					<i class="bi bi-moon-stars" aria-hidden="true" data-theme-icon></i>
				</button>

				<?php if ( null !== $user ) : ?>
					<a class="btn btn-sm btn-outline-primary d-none d-sm-inline-flex" href="<?php echo e( url( '/account.php' ) ); ?>">
						<i class="bi bi-person-circle me-1" aria-hidden="true"></i><?php echo e( $user['name'] ); ?>
					</a>
					<a class="btn btn-sm btn-link d-none d-sm-inline" href="<?php echo e( url( '/logout.php' ) ); ?>">Sign out</a>
				<?php else : ?>
					<a class="btn btn-sm btn-outline-primary d-none d-sm-inline-flex" href="<?php echo e( url( '/login.php' ) ); ?>">Sign in</a>
				<?php endif; ?>

				<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#primary-nav"
					aria-controls="primary-nav" aria-expanded="false" aria-label="Toggle navigation">
					<span class="navbar-toggler-icon"></span>
				</button>
			</div>

			<div class="collapse navbar-collapse order-lg-2" id="primary-nav">
				<?php partial( 'nav' ); ?>
			</div>
		</div>
	</nav>
</header>

<?php
$flashes = take_flashes();
if ( $flashes ) :
	?>
	<div class="container pt-3" role="status" aria-live="polite">
		<?php foreach ( $flashes as $flash ) : ?>
			<div class="alert alert-<?php echo e( in_array( $flash['type'], array( 'success', 'danger', 'warning', 'info' ), true ) ? $flash['type'] : 'info' ); ?> alert-dismissible fade show" role="alert">
				<?php echo e( $flash['message'] ); ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<main id="main" class="site-main flex-grow-1">
