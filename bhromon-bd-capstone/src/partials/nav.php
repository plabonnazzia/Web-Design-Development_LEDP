<?php
/**
 * The primary navigation. aria-current marks the page you are on; the account
 * links only exist when there is an account to link to.
 */

declare( strict_types=1 );

$links = array(
	array( 'href' => '/', 'label' => 'Home' ),
	array( 'href' => '/tours.php', 'label' => 'Tours' ),
	array( 'href' => '/about.php', 'label' => 'About' ),
	array( 'href' => '/contact.php', 'label' => 'Contact' ),
);

$user = Auth::user();
if ( null !== $user ) {
	// One COUNT for the badge. It is cheap, and the AJAX toggle keeps the number
	// in step without a reload.
	$wishCount = WishlistRepository::countFor( (int) $user['id'] );

	$links[] = array( 'href' => '/account.php', 'label' => 'My account' );
	$links[] = array( 'href' => '/my-bookings.php', 'label' => 'My bookings' );
	$links[] = array( 'href' => '/wishlist.php', 'label' => 'Wishlist', 'count' => $wishCount );
}
if ( Auth::isAdmin() ) {
	$links[] = array( 'href' => '/admin/index.php', 'label' => 'Admin' );
}
?>
<ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
	<?php foreach ( $links as $link ) : ?>
		<?php $current = is_current( $link['href'] ); ?>
		<li class="nav-item">
			<a class="nav-link<?php echo $current ? ' active' : ''; ?>"
				href="<?php echo e( url( $link['href'] ) ); ?>"
				<?php echo $current ? 'aria-current="page"' : ''; ?>>
				<?php echo e( $link['label'] ); ?>
				<?php if ( isset( $link['count'] ) ) : ?>
					<span class="badge rounded-pill text-bg-secondary ms-1" data-wishlist-count aria-live="polite"><?php echo e( (string) (int) $link['count'] ); ?></span>
				<?php endif; ?>
			</a>
		</li>
	<?php endforeach; ?>

	<li class="nav-item d-sm-none">
		<?php if ( null !== $user ) : ?>
			<a class="nav-link" href="<?php echo e( url( '/logout.php' ) ); ?>">Sign out (<?php echo e( $user['name'] ); ?>)</a>
		<?php else : ?>
			<a class="nav-link" href="<?php echo e( url( '/login.php' ) ); ?>">Sign in</a>
		<?php endif; ?>
	</li>
	<li class="nav-item d-sm-none">
		<?php if ( null === $user ) : ?>
			<a class="nav-link" href="<?php echo e( url( '/register.php' ) ); ?>">Create an account</a>
		<?php endif; ?>
	</li>
</ul>
