<?php
/**
 * Shortcodes: the work grid, the enquiry form, the skill list.
 *
 * The grid is filtered by skill through a query string (?skill=css), which means
 * the filter works with JavaScript off, is linkable, and needs no REST route.
 * That is a real trade-off — a full page load per filter click — and it is the
 * right one for a portfolio with a dozen projects.
 *
 * @package FolioCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [folio_grid count="12" columns="3" filter="yes"]
 */
function folio_core_shortcode_grid( $atts ): string {
	$atts = shortcode_atts(
		array(
			'count'    => '12',
			'columns'  => '3',
			'filter'   => 'yes',
			'featured' => 'no',
		),
		$atts,
		'folio_grid'
	);

	$columns = in_array( (string) $atts['columns'], array( '2', '3' ), true ) ? (string) $atts['columns'] : '3';

	// phpcs:disable WordPress.Security.NonceVerification -- read-only filter.
	$active = isset( $_GET['skill'] ) ? sanitize_title( wp_unslash( $_GET['skill'] ) ) : '';
	// phpcs:enable

	$args = array(
		'post_type'      => 'folio_project',
		'posts_per_page' => max( 1, min( 60, absint( $atts['count'] ) ) ),
		'orderby'        => array(
			'menu_order' => 'ASC',
			'date'       => 'DESC',
		),
		'no_found_rows'  => true,
	);

	if ( '' !== $active ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'folio_skill',
				'field'    => 'slug',
				'terms'    => $active,
			),
		);
	}

	if ( 'yes' === $atts['featured'] ) {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'key'   => '_folio_featured',
				'value' => '1',
			),
		);
	}

	$projects = new WP_Query( $args );
	$skills   = get_terms(
		array(
			'taxonomy'   => 'folio_skill',
			'hide_empty' => true,
		)
	);

	ob_start();

	// Filter chips — real links, so they work without JavaScript and can be shared.
	if ( 'yes' === $atts['filter'] && ! is_wp_error( $skills ) && count( $skills ) > 1 ) {
		// NOT get_permalink(): on an archive that returns the first post in the
		// loop, so every chip linked to one project instead of the grid. The
		// base has to be decided from the query context.
		if ( is_post_type_archive( 'folio_project' ) ) {
			$base = (string) get_post_type_archive_link( 'folio_project' );
		} elseif ( is_singular() ) {
			$base = (string) get_permalink();
		} elseif ( is_home() && ! is_front_page() ) {
			$base = (string) get_permalink( (int) get_option( 'page_for_posts' ) );
		} else {
			$base = home_url( '/' );
		}

		if ( '' === $base ) {
			$base = home_url( '/' );
		}

		echo '<nav class="filter" aria-label="' . esc_attr__( 'Filter projects by skill', 'folio-core' ) . '">';
		echo '<ul class="filter__list">';

		printf(
			'<li><a class="filter__chip%1$s" href="%2$s"%3$s>%4$s</a></li>',
			'' === $active ? ' is-active' : '',
			esc_url( remove_query_arg( 'skill', $base ) ),
			'' === $active ? ' aria-current="true"' : '',
			esc_html__( 'Everything', 'folio-core' )
		);

		foreach ( $skills as $skill ) {
			printf(
				'<li><a class="filter__chip%1$s" href="%2$s"%3$s>%4$s</a></li>',
				$skill->slug === $active ? ' is-active' : '',
				esc_url( add_query_arg( 'skill', $skill->slug, $base ) . '#work' ),
				$skill->slug === $active ? ' aria-current="true"' : '',
				esc_html( $skill->name )
			);
		}

		echo '</ul></nav>';
	}

	if ( ! $projects->have_posts() ) {
		echo '<p class="folio-empty">' . esc_html__( 'No projects with that skill yet.', 'folio-core' ) . '</p>';

		return (string) ob_get_clean();
	}

	echo '<div class="work-grid work-grid--cols-' . esc_attr( $columns ) . '">';

	foreach ( $projects->posts as $project ) {
		$client   = (string) get_post_meta( $project->ID, '_folio_client', true );
		$year     = (string) get_post_meta( $project->ID, '_folio_year', true );
		$terms    = get_the_terms( $project, 'folio_skill' );
		$term_out = ( is_array( $terms ) && $terms ) ? wp_list_pluck( $terms, 'name' ) : array();

		echo '<article class="work-card">';

		if ( has_post_thumbnail( $project ) ) {
			printf(
				'<a class="work-card__media" href="%s" tabindex="-1" aria-hidden="true">%s</a>',
				esc_url( get_permalink( $project ) ),
				get_the_post_thumbnail( $project, 'folio-card', array( 'loading' => 'lazy' ) )
			);
		}

		echo '<div class="work-card__body">';

		printf(
			'<h3 class="work-card__title"><a href="%s">%s</a></h3>',
			esc_url( get_permalink( $project ) ),
			esc_html( get_the_title( $project ) )
		);

		$meta_bits = array_filter( array( $client, $year ) );

		if ( $meta_bits ) {
			printf( '<p class="work-card__meta">%s</p>', esc_html( implode( ' · ', $meta_bits ) ) );
		}

		if ( has_excerpt( $project ) ) {
			printf( '<p class="work-card__text">%s</p>', esc_html( wp_trim_words( get_the_excerpt( $project ), 18, '…' ) ) );
		}

		if ( $term_out ) {
			printf( '<p class="work-card__skills">%s</p>', esc_html( implode( ' / ', $term_out ) ) );
		}

		echo '</div></article>';
	}

	echo '</div>';

	wp_reset_postdata();

	return (string) ob_get_clean();
}
add_shortcode( 'folio_grid', 'folio_core_shortcode_grid' );

/**
 * [folio_skills] — the skill list with project counts.
 */
function folio_core_shortcode_skills( $atts ): string {
	$atts = shortcode_atts( array( 'show_count' => 'yes' ), $atts, 'folio_skills' );

	$skills = get_terms(
		array(
			'taxonomy'   => 'folio_skill',
			'hide_empty' => false,
		)
	);

	if ( is_wp_error( $skills ) || ! $skills ) {
		return '';
	}

	ob_start();
	echo '<ul class="skill-list">';

	foreach ( $skills as $skill ) {
		printf(
			'<li class="skill-list__item"><a href="%1$s">%2$s</a>%3$s</li>',
			esc_url( get_term_link( $skill ) ),
			esc_html( $skill->name ),
			'yes' === $atts['show_count']
				? ' <span class="skill-list__count">' . esc_html( number_format_i18n( $skill->count ) ) . '</span>'
				: ''
		);
	}

	echo '</ul>';

	return (string) ob_get_clean();
}
add_shortcode( 'folio_skills', 'folio_core_shortcode_skills' );

/**
 * [folio_contact title=""]
 *
 * The enquiry form. Posts to admin-post.php, redirects back with a reference.
 */
function folio_core_shortcode_contact( $atts ): string {
	$atts = shortcode_atts(
		array( 'title' => __( 'Start a project', 'folio-core' ) ),
		$atts,
		'folio_contact'
	);

	// phpcs:disable WordPress.Security.NonceVerification -- display-only flags.
	$sent   = isset( $_GET['folio_sent'] ) ? sanitize_text_field( wp_unslash( $_GET['folio_sent'] ) ) : '';
	$errors = isset( $_GET['folio_errors'] ) ? sanitize_key( wp_unslash( $_GET['folio_errors'] ) ) : '';
	// phpcs:enable

	$closed = '1' !== (string) folio_core_setting( 'enquiries_open', '1' );

	$messages = array(
		'fields' => __( 'Please check the highlighted fields.', 'folio-core' ),
		'nonce'  => __( 'That form had expired. Please send it again.', 'folio-core' ),
		'closed' => __( 'Enquiries are closed right now — please email me directly.', 'folio-core' ),
		'db'     => __( 'Something went wrong saving that. Please email me instead.', 'folio-core' ),
	);

	ob_start();
	?>
	<div class="enquiry" id="contact">
		<?php if ( '1' === $sent ) : ?>
			<div class="alert alert--ok" role="status">
				<p class="alert__title"><?php esc_html_e( 'Message received', 'folio-core' ); ?></p>
				<p><?php echo esc_html( (string) folio_core_setting( 'thank_you_text', '' ) ); ?></p>
			</div>
		<?php elseif ( $errors && isset( $messages[ $errors ] ) ) : ?>
			<div class="alert alert--bad" role="alert">
				<p><?php echo esc_html( $messages[ $errors ] ); ?></p>
			</div>
		<?php endif; ?>

		<h2 class="enquiry__title"><?php echo esc_html( $atts['title'] ); ?></h2>

		<?php if ( $closed ) : ?>
			<p class="folio-empty">
				<?php esc_html_e( 'I am not taking new work at the moment. The form is closed, but email still reaches me.', 'folio-core' ); ?>
			</p>
		<?php else : ?>
			<form class="form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
				<input type="hidden" name="action" value="folio_enquiry">
				<?php wp_nonce_field( 'folio_enquiry', 'folio_enquiry_nonce' ); ?>

				<p class="bait" aria-hidden="true">
					<label for="folio_website"><?php esc_html_e( 'Website', 'folio-core' ); ?></label>
					<input type="text" id="folio_website" name="folio_website" tabindex="-1" autocomplete="off">
				</p>

				<div class="form__row">
					<p class="field">
						<label for="folio_name"><?php esc_html_e( 'Name', 'folio-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
						<input type="text" id="folio_name" name="name" required autocomplete="name" maxlength="120" aria-required="true">
					</p>

					<p class="field">
						<label for="folio_email"><?php esc_html_e( 'Email', 'folio-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
						<input type="email" id="folio_email" name="email" required autocomplete="email" maxlength="190" aria-required="true">
					</p>
				</div>

				<div class="form__row">
					<p class="field">
						<label for="folio_company"><?php esc_html_e( 'Company (optional)', 'folio-core' ); ?></label>
						<input type="text" id="folio_company" name="company" maxlength="120" autocomplete="organization">
					</p>

					<p class="field">
						<label for="folio_budget"><?php esc_html_e( 'Budget', 'folio-core' ); ?></label>
						<select id="folio_budget" name="budget">
							<option value=""><?php esc_html_e( 'Prefer not to say', 'folio-core' ); ?></option>
							<?php foreach ( folio_core_budgets() as $slug => $label ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>

				<p class="field">
					<label for="folio_message"><?php esc_html_e( 'What are you building?', 'folio-core' ); ?> <span class="req" aria-hidden="true">*</span></label>
					<textarea id="folio_message" name="message" rows="6" required maxlength="4000"
						aria-required="true" aria-describedby="folio_message_hint"></textarea>
					<span class="hint" id="folio_message_hint">
						<?php
						printf(
							/* translators: %d: minimum characters. */
							esc_html__( 'At least %d characters — the problem, the deadline, and anything already built.', 'folio-core' ),
							(int) folio_core_setting( 'min_length', 30 )
						);
						?>
					</span>
				</p>

				<p class="form__actions">
					<button type="submit" class="btn btn--primary"><?php esc_html_e( 'Send enquiry', 'folio-core' ); ?></button>
					<span class="form__note"><?php esc_html_e( 'This is a demo site — nothing is emailed and no real client is involved.', 'folio-core' ); ?></span>
				</p>
			</form>
		<?php endif; ?>
	</div>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'folio_contact', 'folio_core_shortcode_contact' );

/**
 * Handle the enquiry POST.
 */
function folio_core_handle_enquiry(): void {
	// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it
	$redirect = wp_get_referer() ?: home_url( '/' );
	$redirect = remove_query_arg( array( 'folio_sent', 'folio_errors' ), $redirect );

	// 1. Honeypot: pretend it worked, store nothing.
	if ( ! empty( $_POST['folio_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'folio_sent', '1', $redirect ) . '#contact' );
		exit;
	}

	// 2. Nonce.
	$nonce = isset( $_POST['folio_enquiry_nonce'] )
		? sanitize_text_field( wp_unslash( $_POST['folio_enquiry_nonce'] ) )
		: '';

	if ( ! wp_verify_nonce( $nonce, 'folio_enquiry' ) ) {
		wp_safe_redirect( add_query_arg( 'folio_errors', 'nonce', $redirect ) . '#contact' );
		exit;
	}

	// 3. Validate.
	$result = folio_core_validate_enquiry( $_POST );

	if ( $result['errors'] ) {
		$code = isset( $result['errors']['closed'] ) ? 'closed' : 'fields';

		wp_safe_redirect( add_query_arg( 'folio_errors', $code, $redirect ) . '#contact' );
		exit;
	}

	// 4. Store. The source is taken from the server, not from the POST body.
	$source = wp_get_referer() ? esc_url_raw( wp_get_referer() ) : '';
	$insert = folio_core_insert_enquiry( $result['clean'], (string) $source );

	if ( ! $insert['ok'] ) {
		wp_safe_redirect( add_query_arg( 'folio_errors', 'db', $redirect ) . '#contact' );
		exit;
	}

	/**
	 * Fires after an enquiry is stored, for an email notification plugin.
	 */
	do_action( 'folio_core_enquiry_created', $insert['id'], $result['clean'] );

	wp_safe_redirect( add_query_arg( 'folio_sent', '1', $redirect ) . '#contact' );
	exit;
}
add_action( 'admin_post_folio_enquiry', 'folio_core_handle_enquiry' );
add_action( 'admin_post_nopriv_folio_enquiry', 'folio_core_handle_enquiry' );
