<?php
/**
 * Small display helpers.
 *
 * @package Basha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Logo or wordmark. */
function basha_brand(): void {
	if ( has_custom_logo() ) {
		the_custom_logo();

		return;
	}
	?>
	<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
		<span class="brand__mark" aria-hidden="true">ব</span>
		<span class="brand__text">
			<span class="brand__name"><?php bloginfo( 'name' ); ?></span>
			<span class="brand__tag"><?php esc_html_e( 'Properties in Chattogram (demo)', 'basha' ); ?></span>
		</span>
	</a>
	<?php
}

/** Primary nav with a sensible fallback before a menu exists. */
function basha_primary_nav(): void {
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
	?>
	<ul class="nav__list">
		<li><a href="<?php echo esc_url( basha_archive_url() ); ?>"><?php esc_html_e( 'Properties', 'basha' ); ?></a></li>
		<li><a href="<?php echo esc_url( home_url( '/calculator/' ) ); ?>"><?php esc_html_e( 'Budget check', 'basha' ); ?></a></li>
		<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About', 'basha' ); ?></a></li>
	</ul>
	<?php
}

/** A tel: link from the Customizer, or plain text when the number is a placeholder. */
function basha_phone_link( string $extra_class = '' ): void {
	$phone       = (string) get_theme_mod( 'basha_phone', '01XXXXXXXXX' );
	$digits      = preg_replace( '/[^0-9]/', '', $phone );
	$extra_class = trim( 'phone-link ' . $extra_class );

	if ( strlen( (string) $digits ) >= 6 ) {
		printf(
			'<a class="%1$s" href="tel:%2$s">%3$s</a>',
			esc_attr( $extra_class ),
			esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ),
			esc_html( $phone )
		);

		return;
	}

	printf( '<span class="%1$s">%2$s</span>', esc_attr( $extra_class ), esc_html( $phone ) );
}

/** One line of property facts: "3 beds · 2 baths · 1,450 sq ft". */
function basha_facts_line( int $property_id ): string {
	$parts = array();

	$beds = (int) get_post_meta( $property_id, '_basha_beds', true );

	if ( $beds > 0 ) {
		/* translators: %d: number of bedrooms. */
		$parts[] = sprintf( _n( '%d bed', '%d beds', $beds, 'basha' ), $beds );
	}

	$baths = (int) get_post_meta( $property_id, '_basha_baths', true );

	if ( $baths > 0 ) {
		/* translators: %d: number of bathrooms. */
		$parts[] = sprintf( _n( '%d bath', '%d baths', $baths, 'basha' ), $baths );
	}

	$size = (int) get_post_meta( $property_id, '_basha_size', true );

	if ( $size > 0 ) {
		/* translators: %s: size in square feet. */
		$parts[] = sprintf( __( '%s sq ft', 'basha' ), number_format_i18n( $size ) );
	}

	return implode( ' · ', $parts );
}

/** Purpose badge: For sale / For rent. */
function basha_purpose_badge( int $property_id ): string {
	$purpose = (string) get_post_meta( $property_id, '_basha_purpose', true );

	return 'rent' === $purpose
		? '<span class="badge badge--rent">' . esc_html__( 'For rent', 'basha' ) . '</span>'
		: '<span class="badge badge--sale">' . esc_html__( 'For sale', 'basha' ) . '</span>';
}

/** Pagination. */
function basha_pagination(): void {
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'prev_text'          => __( 'Previous', 'basha' ),
			'next_text'          => __( 'Next', 'basha' ),
			'screen_reader_text' => __( 'Properties navigation', 'basha' ),
		)
	);
}

/** How many published properties exist (used on the front page). */
function basha_count_properties(): int {
	$counts = wp_count_posts( 'basha_property' );

	return isset( $counts->publish ) ? (int) $counts->publish : 0;
}
