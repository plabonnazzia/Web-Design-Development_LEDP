<?php
/**
 * Admin: property columns, a viewings inbox, and a small dashboard widget.
 *
 * @package Basha_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Property list columns. */
function basha_core_property_columns( array $columns ): array {
	$new = array();

	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;

		if ( 'title' === $key ) {
			$new['basha_price'] = __( 'Price', 'basha-core' );
			$new['basha_facts'] = __( 'Beds / baths / size', 'basha-core' );
			$new['basha_ref']   = __( 'Reference', 'basha-core' );
		}
	}

	return $new;
}
add_filter( 'manage_basha_property_posts_columns', 'basha_core_property_columns' );

/** Column content. */
function basha_core_property_column_content( string $column, int $post_id ): void {
	switch ( $column ) {
		case 'basha_price':
			$price   = (int) get_post_meta( $post_id, '_basha_price', true );
			$purpose = (string) get_post_meta( $post_id, '_basha_purpose', true );
			echo esc_html( basha_core_format_price( $price, $purpose ) );
			break;

		case 'basha_facts':
			printf(
				'%d / %d / %s sq ft',
				(int) get_post_meta( $post_id, '_basha_beds', true ),
				(int) get_post_meta( $post_id, '_basha_baths', true ),
				esc_html( number_format_i18n( (int) get_post_meta( $post_id, '_basha_size', true ) ) )
			);
			break;

		case 'basha_ref':
			echo '<code>' . esc_html( (string) get_post_meta( $post_id, '_basha_reference', true ) ) . '</code>';
			break;
	}
}
add_action( 'manage_basha_property_posts_custom_column', 'basha_core_property_column_content', 10, 2 );

/** Sortable by price. */
function basha_core_sortable_columns( array $columns ): array {
	$columns['basha_price'] = 'basha_price';

	return $columns;
}
add_filter( 'manage_edit-basha_property_sortable_columns', 'basha_core_sortable_columns' );

/** Make the price sort actually sort numerically. */
function basha_core_price_order( WP_Query $query ): void {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( 'basha_price' === $query->get( 'orderby' ) ) {
		$query->set( 'meta_key', '_basha_price' );
		$query->set( 'orderby', 'meta_value_num' );
	}
}
add_action( 'pre_get_posts', 'basha_core_price_order' );

/** Viewing inbox columns. */
function basha_core_viewing_columns( array $columns ): array {
	return array(
		'cb'          => $columns['cb'] ?? '',
		'title'       => __( 'Request', 'basha-core' ),
		'basha_who'   => __( 'Name', 'basha-core' ),
		'basha_phone' => __( 'Phone', 'basha-core' ),
		'basha_when'  => __( 'Preferred', 'basha-core' ),
		'basha_state' => __( 'Handled', 'basha-core' ),
	);
}
add_filter( 'manage_basha_viewing_posts_columns', 'basha_core_viewing_columns' );

/** Inbox column content. */
function basha_core_viewing_column_content( string $column, int $post_id ): void {
	$slots = array(
		'morning'   => __( 'Morning', 'basha-core' ),
		'afternoon' => __( 'Afternoon', 'basha-core' ),
		'evening'   => __( 'Evening', 'basha-core' ),
	);
	$slot  = (string) get_post_meta( $post_id, '_basha_slot', true );

	echo match ( $column ) {
		'basha_who'   => esc_html( (string) get_post_meta( $post_id, '_basha_name', true ) ),
		'basha_phone' => '<a href="tel:' . esc_attr( (string) get_post_meta( $post_id, '_basha_phone', true ) ) . '">' . esc_html( (string) get_post_meta( $post_id, '_basha_phone', true ) ) . '</a>',
		'basha_when'  => esc_html( (string) get_post_meta( $post_id, '_basha_visit_date', true ) . ' · ' . ( $slots[ $slot ] ?? $slot ) ),
		'basha_state' => '1' === (string) get_post_meta( $post_id, '_basha_handled', true ) ? esc_html__( 'Yes', 'basha-core' ) : esc_html__( 'No', 'basha-core' ),
		default       => '',
	};
}
add_action( 'manage_basha_viewing_posts_custom_column', 'basha_core_viewing_column_content', 10, 2 );

/** "Mark handled" row action, nonce-protected. */
function basha_core_viewing_row_actions( array $actions, WP_Post $post ): array {
	if ( 'basha_viewing' !== $post->post_type ) {
		return $actions;
	}

	$handled = '1' === (string) get_post_meta( $post->ID, '_basha_handled', true );
	$url     = wp_nonce_url(
		add_query_arg(
			array(
				'basha_action' => $handled ? 'unhandle' : 'handle',
				'id'           => $post->ID,
			),
			admin_url( 'edit.php?post_type=basha_viewing' )
		),
		'basha_viewing_state_' . $post->ID
	);

	$actions['basha_state'] = sprintf(
		'<a href="%s">%s</a>',
		esc_url( $url ),
		$handled ? esc_html__( 'Mark unhandled', 'basha-core' ) : esc_html__( 'Mark handled', 'basha-core' )
	);

	return $actions;
}
add_filter( 'post_row_actions', 'basha_core_viewing_row_actions', 10, 2 );

/** Handle the row action. */
function basha_core_viewing_state(): void {
	if ( ! is_admin() || ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$action = isset( $_GET['basha_action'] ) ? sanitize_key( wp_unslash( $_GET['basha_action'] ) ) : '';
	$id     = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;

	if ( ! in_array( $action, array( 'handle', 'unhandle' ), true ) || ! $id ) {
		return;
	}

	check_admin_referer( 'basha_viewing_state_' . $id );

	update_post_meta( $id, '_basha_handled', 'handle' === $action ? '1' : '0' );

	wp_safe_redirect(
		add_query_arg(
			array(
				'post_type'  => 'basha_viewing',
				'basha_done' => 'handle' === $action ? 'handled' : 'unhandled',
			),
			admin_url( 'edit.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'basha_core_viewing_state' );

/** Dashboard widget: unhandled viewings. */
function basha_core_dashboard_widget(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	wp_add_dashboard_widget(
		'basha_viewings',
		__( 'Viewing requests', 'basha-core' ),
		'basha_core_dashboard_render'
	);
}
add_action( 'wp_dashboard_setup', 'basha_core_dashboard_widget' );

/** Dashboard widget body. */
function basha_core_dashboard_render(): void {
	$requests = get_posts(
		array(
			'post_type'      => 'basha_viewing',
			'post_status'    => 'private',
			'posts_per_page' => 5,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	if ( ! $requests ) {
		echo '<p>' . esc_html__( 'No viewing requests yet.', 'basha-core' ) . '</p>';

		return;
	}

	echo '<ul class="basha-dash">';

	foreach ( $requests as $request ) {
		$handled = '1' === (string) get_post_meta( $request->ID, '_basha_handled', true );

		printf(
			'<li><strong>%1$s</strong> — %2$s · %3$s %4$s</li>',
			esc_html( (string) get_post_meta( $request->ID, '_basha_name', true ) ),
			esc_html( (string) get_post_meta( $request->ID, '_basha_visit_date', true ) ),
			esc_html( (string) get_post_meta( $request->ID, '_basha_property_name', true ) ),
			$handled ? '<span aria-hidden="true">✓</span>' : ''
		);
	}

	echo '</ul>';

	printf(
		'<p><a class="button" href="%s">%s</a></p>',
		esc_url( admin_url( 'edit.php?post_type=basha_viewing' ) ),
		esc_html__( 'Open the inbox', 'basha-core' )
	);
}

/** Notice after a row action. */
function basha_core_admin_notices(): void {
	// phpcs:disable WordPress.Security.NonceVerification -- display only.
	if ( ! isset( $_GET['basha_done'] ) ) {
		return;
	}

	$done = sanitize_key( wp_unslash( $_GET['basha_done'] ) );
	// phpcs:enable

	$text = 'handled' === $done
		? __( 'Request marked handled.', 'basha-core' )
		: __( 'Request marked unhandled.', 'basha-core' );

	printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( $text ) );
}
add_action( 'admin_notices', 'basha_core_admin_notices' );

/** Keep viewings out of the "All | Private" counts a normal user sees. */
function basha_core_viewing_counts( array $views ): array {
	unset( $views['publish'] );

	return $views;
}
add_filter( 'views_edit-basha_viewing', 'basha_core_viewing_counts' );
