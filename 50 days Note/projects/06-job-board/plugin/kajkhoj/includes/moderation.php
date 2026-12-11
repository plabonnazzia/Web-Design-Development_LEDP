<?php
/**
 * Moderation: one screen for pending jobs and new applications.
 *
 * This is the project's "admin workflow": approve or reject a job (which changes
 * its post_status), shortlist or reject an application (which sets a meta state
 * and moves the post out of the pending queue). Every action is a nonce-protected
 * GET with a capability check, and every action ends in a redirect.
 *
 * @package Kajkhoj
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The screen. */
function kajkhoj_admin_menu(): void {
	add_submenu_page(
		'edit.php?post_type=kajkhoj_job',
		__( 'Moderation', 'kajkhoj' ),
		__( 'Moderation', 'kajkhoj' ),
		'edit_others_posts',
		'kajkhoj-moderation',
		'kajkhoj_render_moderation'
	);
}
add_action( 'admin_menu', 'kajkhoj_admin_menu' );

/** A nonced action URL. */
function kajkhoj_moderation_url( string $action, int $id ): string {
	return wp_nonce_url(
		add_query_arg(
			array(
				'post_type'      => 'kajkhoj_job',
				'page'           => 'kajkhoj-moderation',
				'kajkhoj_action' => $action,
				'id'             => $id,
			),
			admin_url( 'edit.php' )
		),
		'kajkhoj_moderate_' . $action . '_' . $id
	);
}

/** Handle an action. */
function kajkhoj_handle_moderation(): void {
	if ( ! is_admin() || ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}

	$action = isset( $_GET['kajkhoj_action'] ) ? sanitize_key( wp_unslash( $_GET['kajkhoj_action'] ) ) : '';
	$id     = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;

	$allowed = array( 'approve_job', 'reject_job', 'shortlist_app', 'reject_app', 'expire_job' );

	if ( ! in_array( $action, $allowed, true ) || ! $id ) {
		return;
	}

	check_admin_referer( 'kajkhoj_moderate_' . $action . '_' . $id );

	$post = get_post( $id );

	if ( ! $post ) {
		return;
	}

	$done = '';

	switch ( $action ) {
		case 'approve_job':
			if ( 'kajkhoj_job' === $post->post_type ) {
				wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => 'publish',
					)
				);
				update_post_meta( $id, '_kajkhoj_moderated_at', current_time( 'mysql' ) );
				$done = 'approved';
			}
			break;

		case 'reject_job':
			if ( 'kajkhoj_job' === $post->post_type ) {
				wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => 'draft',
					)
				);
				update_post_meta( $id, '_kajkhoj_rejected_at', current_time( 'mysql' ) );
				$done = 'rejected';
			}
			break;

		case 'expire_job':
			if ( 'kajkhoj_job' === $post->post_type ) {
				wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => 'kajkhoj_expired',
					)
				);
				update_post_meta( $id, '_kajkhoj_expired_at', current_time( 'mysql' ) );
				$done = 'expired';
			}
			break;

		case 'shortlist_app':
		case 'reject_app':
			if ( 'kajkhoj_application' === $post->post_type ) {
				$state = 'shortlist_app' === $action ? 'shortlisted' : 'rejected';

				update_post_meta( $id, '_kajkhoj_state', $state );
				wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => 'private',
					)
				);
				$done = $state;
			}
			break;
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'post_type'    => 'kajkhoj_job',
				'page'         => 'kajkhoj-moderation',
				'kajkhoj_done' => $done ? $done : 'nothing',
			),
			admin_url( 'edit.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'kajkhoj_handle_moderation' );

/** The screen itself. */
function kajkhoj_render_moderation(): void {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( esc_html__( 'You are not allowed to moderate jobs.', 'kajkhoj' ), 403 );
	}

	// phpcs:disable WordPress.Security.NonceVerification -- display only.
	$done = isset( $_GET['kajkhoj_done'] ) ? sanitize_key( wp_unslash( $_GET['kajkhoj_done'] ) ) : '';
	// phpcs:enable

	$messages = array(
		'approved'     => __( 'Job published.', 'kajkhoj' ),
		'rejected'     => __( 'Job rejected and moved to drafts.', 'kajkhoj' ),
		'expired'      => __( 'Job marked expired.', 'kajkhoj' ),
		'shortlisted'  => __( 'Application shortlisted.', 'kajkhoj' ),
		'rejected_app' => __( 'Application rejected.', 'kajkhoj' ),
		'nothing'      => __( 'Nothing changed.', 'kajkhoj' ),
	);

	$pending_jobs = get_posts(
		array(
			'post_type'      => 'kajkhoj_job',
			'post_status'    => 'pending',
			'posts_per_page' => 50,
			'orderby'        => 'date',
			'order'          => 'ASC',
		)
	);

	$new_apps = get_posts(
		array(
			'post_type'      => 'kajkhoj_application',
			'post_status'    => 'pending',
			'posts_per_page' => 50,
			'orderby'        => 'date',
			'order'          => 'ASC',
		)
	);

	$next_cron = kajkhoj_next_expiry_run();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Moderation', 'kajkhoj' ); ?></h1>

		<?php if ( isset( $messages[ $done ] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $messages[ $done ] ); ?></p></div>
		<?php endif; ?>

		<p class="description">
			<?php
			printf(
				/* translators: %s: date and time. */
				esc_html__( 'Expiry sweep runs daily; next run %s. Jobs past their closing date are flipped to “Expired” and leave the board, but their URLs keep working.', 'kajkhoj' ),
				esc_html( $next_cron ? wp_date( 'j M Y H:i', $next_cron ) : __( 'not scheduled', 'kajkhoj' ) )
			);
			?>
		</p>

		<h2><?php esc_html_e( 'Jobs waiting for review', 'kajkhoj' ); ?> (<?php echo esc_html( (string) count( $pending_jobs ) ); ?>)</h2>

		<?php if ( ! $pending_jobs ) : ?>
			<p><?php esc_html_e( 'Nothing waiting.', 'kajkhoj' ); ?></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Job', 'kajkhoj' ); ?></th>
						<th><?php esc_html_e( 'Company', 'kajkhoj' ); ?></th>
						<th><?php esc_html_e( 'Closes', 'kajkhoj' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'kajkhoj' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $pending_jobs as $job ) : ?>
						<tr>
							<td><strong><?php echo esc_html( get_the_title( $job ) ); ?></strong></td>
							<td><?php echo esc_html( (string) get_post_meta( $job->ID, '_kajkhoj_company', true ) ); ?></td>
							<td><?php echo esc_html( kajkhoj_deadline_line( $job->ID ) ); ?></td>
							<td>
								<a class="button button-primary" href="<?php echo esc_url( kajkhoj_moderation_url( 'approve_job', $job->ID ) ); ?>"><?php esc_html_e( 'Approve', 'kajkhoj' ); ?></a>
								<a class="button" href="<?php echo esc_url( kajkhoj_moderation_url( 'reject_job', $job->ID ) ); ?>"><?php esc_html_e( 'Reject', 'kajkhoj' ); ?></a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<h2><?php esc_html_e( 'New applications', 'kajkhoj' ); ?> (<?php echo esc_html( (string) count( $new_apps ) ); ?>)</h2>

		<?php if ( ! $new_apps ) : ?>
			<p><?php esc_html_e( 'No applications waiting.', 'kajkhoj' ); ?></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Applicant', 'kajkhoj' ); ?></th>
						<th><?php esc_html_e( 'Job', 'kajkhoj' ); ?></th>
						<th><?php esc_html_e( 'CV', 'kajkhoj' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'kajkhoj' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $new_apps as $app ) : ?>
						<?php $cv = (string) get_post_meta( $app->ID, '_kajkhoj_cv', true ); ?>
						<tr>
							<td>
								<strong><?php echo esc_html( (string) get_post_meta( $app->ID, '_kajkhoj_name', true ) ); ?></strong><br>
								<?php echo esc_html( (string) get_post_meta( $app->ID, '_kajkhoj_email', true ) ); ?>
							</td>
							<td><?php echo esc_html( (string) get_post_meta( $app->ID, '_kajkhoj_job_name', true ) ); ?></td>
							<td>
								<?php if ( '' !== $cv ) : ?>
									<a href="<?php echo esc_url( $cv ); ?>" rel="noopener noreferrer nofollow" target="_blank"><?php esc_html_e( 'Open link', 'kajkhoj' ); ?></a>
								<?php else : ?>
									<span aria-hidden="true">—</span>
								<?php endif; ?>
							</td>
							<td>
								<a class="button button-primary" href="<?php echo esc_url( kajkhoj_moderation_url( 'shortlist_app', $app->ID ) ); ?>"><?php esc_html_e( 'Shortlist', 'kajkhoj' ); ?></a>
								<a class="button" href="<?php echo esc_url( kajkhoj_moderation_url( 'reject_app', $app->ID ) ); ?>"><?php esc_html_e( 'Reject', 'kajkhoj' ); ?></a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

/** Badge on the menu when something is waiting. */
function kajkhoj_menu_bubble(): void {
	global $menu;

	$count = count(
		get_posts(
			array(
				'post_type'      => 'kajkhoj_job',
				'post_status'    => 'pending',
				'posts_per_page' => 100,
				'fields'         => 'ids',
			)
		)
	);

	if ( $count < 1 || ! is_array( $menu ) ) {
		return;
	}

	foreach ( $menu as $index => $item ) {
		if ( isset( $item[2] ) && 'edit.php?post_type=kajkhoj_job' === $item[2] ) {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- $menu is the admin menu core handed us.
			$menu[ $index ][0] .= ' <span class="update-plugins count-' . esc_attr( (string) $count ) . '"><span class="plugin-count">' . esc_html( (string) $count ) . '</span></span>';
		}
	}
}
add_action( 'admin_menu', 'kajkhoj_menu_bubble', 99 );

/** Application columns. */
function kajkhoj_application_columns( array $columns ): array {
	return array(
		'cb'         => $columns['cb'] ?? '',
		'title'      => __( 'Applicant', 'kajkhoj' ),
		'kj_job'     => __( 'Job', 'kajkhoj' ),
		'kj_contact' => __( 'Contact', 'kajkhoj' ),
		'kj_state'   => __( 'State', 'kajkhoj' ),
		'date'       => __( 'Received', 'kajkhoj' ),
	);
}
add_filter( 'manage_kajkhoj_application_posts_columns', 'kajkhoj_application_columns' );

/** Application column content. */
function kajkhoj_application_column_content( string $column, int $post_id ): void {
	$state  = (string) get_post_meta( $post_id, '_kajkhoj_state', true );
	$states = kajkhoj_application_states();

	if ( 'kj_job' === $column ) {
		echo esc_html( (string) get_post_meta( $post_id, '_kajkhoj_job_name', true ) );
	}

	if ( 'kj_contact' === $column ) {
		$email = (string) get_post_meta( $post_id, '_kajkhoj_email', true );
		$phone = (string) get_post_meta( $post_id, '_kajkhoj_phone', true );

		if ( '' !== $email ) {
			printf( '<a href="mailto:%1$s">%1$s</a><br>', esc_attr( $email ) );
		}

		echo esc_html( $phone );
	}

	if ( 'kj_state' === $column ) {
		printf(
			'<span class="kj-state kj-state--%1$s">%2$s</span>',
			esc_attr( $state ),
			esc_html( $states[ $state ] ?? __( 'New', 'kajkhoj' ) )
		);
	}
}
add_action( 'manage_kajkhoj_application_posts_custom_column', 'kajkhoj_application_column_content', 10, 2 );

/** Job columns: salary, company, deadline. */
function kajkhoj_job_columns( array $columns ): array {
	$new = array();

	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;

		if ( 'title' === $key ) {
			$new['kj_company']  = __( 'Company', 'kajkhoj' );
			$new['kj_salary']   = __( 'Salary', 'kajkhoj' );
			$new['kj_deadline'] = __( 'Closes', 'kajkhoj' );
		}
	}

	return $new;
}
add_filter( 'manage_kajkhoj_job_posts_columns', 'kajkhoj_job_columns' );

/** Job column content. */
function kajkhoj_job_column_content( string $column, int $post_id ): void {
	if ( 'kj_company' === $column ) {
		echo esc_html( (string) get_post_meta( $post_id, '_kajkhoj_company', true ) );
	}

	if ( 'kj_salary' === $column ) {
		echo esc_html( kajkhoj_salary_line( $post_id ) );
	}

	if ( 'kj_deadline' === $column ) {
		echo esc_html( kajkhoj_deadline_line( $post_id ) );
	}
}
add_action( 'manage_kajkhoj_job_posts_custom_column', 'kajkhoj_job_column_content', 10, 2 );
