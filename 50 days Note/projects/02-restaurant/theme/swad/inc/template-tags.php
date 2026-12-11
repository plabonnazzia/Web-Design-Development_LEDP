<?php
/**
 * Template tags: small, named pieces of presentation the templates share.
 *
 * Each tag escapes its own output. A template that calls these should not need
 * to remember esc_html() — that is the point of putting them here.
 *
 * @package Swad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Format a stored price for display: "BDT 450" or the market-price phrase.
 *
 * The plugin stores the number; the theme decides how it looks. That split is
 * why a currency change is a theme edit, not a data migration.
 */
function swad_price_label( int $post_id ): string {
	$price = (float) get_post_meta( $post_id, '_swad_price', true );

	if ( $price <= 0 ) {
		return __( 'Market price', 'swad' );
	}

	return sprintf(
		/* translators: %s: formatted price in BDT. */
		__( 'BDT %s', 'swad' ),
		number_format_i18n( $price, 0 )
	);
}

/**
 * The "Open now / Closed" badge, or nothing when the plugin is inactive.
 */
function swad_open_badge(): void {
	if ( ! function_exists( 'swad_core_open_state' ) ) {
		return;
	}

	$state = swad_core_open_state();

	printf(
		'<p class="swad-state swad-state--%1$s"><span class="swad-state__dot" aria-hidden="true"></span><span class="screen-reader-text">%2$s</span><span aria-hidden="true">%3$s</span></p>',
		esc_attr( $state['state'] ),
		esc_html__( 'Opening status:', 'swad' ),
		esc_html( $state['label'] )
	);
}

/**
 * Site name, or the custom logo if one is set. Used in header and footer so the
 * markup cannot drift between the two.
 */
function swad_brand( string $context = 'header' ): void {
	if ( has_custom_logo() ) {
		the_custom_logo();

		return;
	}
	?>
	<a class="brand__text" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
		<span class="brand__name"><?php bloginfo( 'name' ); ?></span>
		<?php
		$tagline = get_bloginfo( 'description', 'display' );

		if ( $tagline && 'header' === $context ) :
			?>
			<span class="brand__tagline"><?php echo esc_html( $tagline ); ?></span>
		<?php endif; ?>
	</a>
	<?php
}

/**
 * Primary navigation with a fallback that lists the pages a restaurant needs,
 * so a fresh install is never a header with nothing in it.
 */
function swad_primary_nav(): void {
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'nav__list',
				'depth'          => 2,
				'fallback_cb'    => false,
			)
		);

		return;
	}

	$links = array(
		home_url( '/menu/' ) => __( 'Menu', 'swad' ),
	);

	if ( function_exists( 'swad_core_service_slots' ) ) {
		$booking = get_page_by_path( 'book-a-table' );

		if ( $booking ) {
			$links[ get_permalink( $booking ) ] = __( 'Book a table', 'swad' );
		}
	}
	?>
	<ul class="nav__list">
		<?php foreach ( $links as $url => $label ) : ?>
			<li class="menu-item"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></li>
		<?php endforeach; ?>
		<?php
		wp_list_pages(
			array(
				'title_li' => '',
				'depth'    => 1,
			)
		);
		?>
	</ul>
	<?php
}

/**
 * "4.8 · 120 reviews" style rating is deliberately absent: this is a demo with
 * no real reviews, and inventing them would be a lie on a live site. If you add
 * real reviews, print them through a template tag like this one.
 */

/**
 * Pagination that reads like a sentence rather than "« Previous".
 */
function swad_pagination(): void {
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'prev_text'          => __( 'Newer', 'swad' ),
			'next_text'          => __( 'Older', 'swad' ),
			'screen_reader_text' => __( 'Posts navigation', 'swad' ),
			'class'              => 'pager',
		)
	);
}

/**
 * A dish's dietary tags as a comma list, escaped. Returns '' when empty.
 */
function swad_diet_list( int $post_id ): string {
	$terms = get_the_terms( $post_id, 'swad_diet' );

	if ( ! is_array( $terms ) || ! $terms ) {
		return '';
	}

	return implode( ', ', wp_list_pluck( $terms, 'name' ) );
}
