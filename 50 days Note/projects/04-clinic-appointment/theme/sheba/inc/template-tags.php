<?php
/**
 * Template tags for Sheba.
 *
 * @package Sheba
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Brand: logo or wordmark. */
function sheba_brand(): void {
	if ( has_custom_logo() ) {
		the_custom_logo();

		return;
	}
	?>
	<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
		<span class="brand__mark" aria-hidden="true">+</span>
		<span class="brand__name"><?php bloginfo( 'name' ); ?></span>
	</a>
	<?php
}

/** Primary nav with a sensible fallback. */
function sheba_primary_nav(): void {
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
		<?php if ( post_type_exists( 'sheba_doctor' ) ) : ?>
			<li class="menu-item">
				<?php // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it ?>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'sheba_doctor' ) ?: home_url( '/' ) ); ?>">
					<?php esc_html_e( 'Doctors', 'sheba' ); ?>
				</a>
			</li>
		<?php endif; ?>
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
 * The clinic's phone number, from the Customizer, as a tel: link.
 *
 * @param string $extra_class Extra CSS class for the anchor.
 * @param bool   $with_label Whether to print the "Appointments" label.
 */
function sheba_phone_link( string $extra_class = '', bool $with_label = true ): void {
	$phone       = (string) get_theme_mod( 'sheba_phone', '01XXXXXXXXX' );
	$extra_class = trim( 'topbar__phone ' . $extra_class );
	$label       = $with_label ? '<span class="topbar__phone-label">' . esc_html__( 'Appointments', 'sheba' ) . '</span>' : '';

	// The shipped default is a placeholder (01XXXXXXXXX). A tel: link built from
	// it would be tel:01, so only real digits get a link; anything else is text.
	$digits = preg_replace( '/[^0-9]/', '', $phone );

	if ( strlen( (string) $digits ) >= 6 ) {
		printf(
			'<a class="%1$s" href="tel:%2$s">%3$s<span class="topbar__phone-number">%4$s</span></a>',
			esc_attr( $extra_class ),
			esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ),
			$label, // phpcs:ignore WordPress.Security.EscapeOutput -- built above with esc_html__.
			esc_html( $phone )
		);

		return;
	}

	printf(
		'<span class="%1$s topbar__phone--text">%2$s<span class="topbar__phone-number">%3$s</span></span>',
		esc_attr( $extra_class ),
		$label, // phpcs:ignore WordPress.Security.EscapeOutput -- built above with esc_html__.
		esc_html( $phone )
	);
}

/**
 * A doctor's chamber hours as a readable line, e.g. "Sat–Thu · 9:00 am – 1:00 pm".
 * Returns '' when the plugin is inactive.
 */
function sheba_doctor_hours_line( int $doctor_id ): string {
	if ( ! function_exists( 'sheba_core_doctor_hours' ) ) {
		return '';
	}

	$hours = sheba_core_doctor_hours( $doctor_id );

	return sheba_core_format_time( $hours['start'] ) . ' – ' . sheba_core_format_time( $hours['end'] );
}

/** A doctor's working days as "Sat Sun Mon". */
function sheba_doctor_days_line( int $doctor_id ): string {
	if ( ! function_exists( 'sheba_core_doctor_days' ) ) {
		return '';
	}

	$labels = array(
		0 => __( 'Sun', 'sheba' ),
		1 => __( 'Mon', 'sheba' ),
		2 => __( 'Tue', 'sheba' ),
		3 => __( 'Wed', 'sheba' ),
		4 => __( 'Thu', 'sheba' ),
		5 => __( 'Fri', 'sheba' ),
		6 => __( 'Sat', 'sheba' ),
	);

	return implode( ' ', array_map( static fn( $d ) => $labels[ $d ] ?? '', sheba_core_doctor_days( $doctor_id ) ) );
}

/** Pagination. */
function sheba_pagination(): void {
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'prev_text'          => __( 'Newer', 'sheba' ),
			'next_text'          => __( 'Older', 'sheba' ),
			'screen_reader_text' => __( 'Posts navigation', 'sheba' ),
			'class'              => 'pager',
		)
	);
}
