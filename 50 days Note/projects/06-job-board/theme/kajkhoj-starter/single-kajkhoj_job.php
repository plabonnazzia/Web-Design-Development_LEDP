<?php
/**
 * A single job.
 *
 * @package Kajkhoj_Starter
 */

get_header();

while ( have_posts() ) :
	the_post();

	$job_id = get_the_ID();
	$closed = function_exists( 'kajkhoj_is_expired' ) && ( kajkhoj_is_expired( $job_id ) || 'kajkhoj_expired' === get_post_status( $job_id ) );
	$cats   = get_the_terms( $job_id, 'kajkhoj_category' );
	$locs   = get_the_terms( $job_id, 'kajkhoj_location' );
	$types  = get_the_terms( $job_id, 'kajkhoj_type' );
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'job' ); ?>>
		<header class="job__head">
			<div class="wrap">
				<p class="crumbs">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'kajkhoj-starter' ); ?></a>
					<span aria-hidden="true">/</span>
					<a href="<?php echo esc_url( kajkhoj_starter_board_url() ); ?>"><?php esc_html_e( 'Jobs', 'kajkhoj-starter' ); ?></a>
				</p>

				<?php if ( $closed ) : ?>
					<p class="badge badge--closed"><?php esc_html_e( 'Closed', 'kajkhoj-starter' ); ?></p>
				<?php endif; ?>

				<h1 class="job__title"><?php the_title(); ?></h1>

				<p class="job__meta">
					<?php
					if ( function_exists( 'kajkhoj_primary_term_name' ) ) {
						$company = (string) get_post_meta( $job_id, '_kajkhoj_company', true );

						if ( '' !== $company ) {
							echo '<strong>' . esc_html( $company ) . '</strong>';
						}

						if ( is_array( $locs ) && $locs ) {
							echo ' · ' . esc_html( $locs[0]->name );
						}

						if ( is_array( $types ) && $types ) {
							echo ' · ' . esc_html( $types[0]->name );
						}
					}
					?>
				</p>
			</div>
		</header>

		<div class="wrap job__body">
			<div class="job__main">
				<div class="prose"><?php the_content(); ?></div>

				<?php if ( shortcode_exists( 'kajkhoj_apply' ) ) : ?>
					<?php echo do_shortcode( '[kajkhoj_apply]' ); ?>
				<?php endif; ?>
			</div>

			<aside class="job__side">
				<div class="panel">
					<h2 class="panel__title"><?php esc_html_e( 'The details', 'kajkhoj-starter' ); ?></h2>

					<dl class="facts">
						<?php
						$rows = array(
							__( 'Salary', 'kajkhoj-starter' )   => function_exists( 'kajkhoj_salary_line' ) ? kajkhoj_salary_line( $job_id ) : '',
							__( 'Closing', 'kajkhoj-starter' )  => function_exists( 'kajkhoj_deadline_line' ) ? kajkhoj_deadline_line( $job_id ) : '',
							__( 'Experience', 'kajkhoj-starter' ) => (string) get_post_meta( $job_id, '_kajkhoj_experience', true ),
							__( 'Vacancies', 'kajkhoj-starter' ) => (string) get_post_meta( $job_id, '_kajkhoj_vacancies', true ),
							__( 'Remote', 'kajkhoj-starter' )    => '1' === (string) get_post_meta( $job_id, '_kajkhoj_remote', true ) ? __( 'Remote-friendly', 'kajkhoj-starter' ) : '',
							__( 'Reference', 'kajkhoj-starter' ) => (string) get_post_meta( $job_id, '_kajkhoj_reference', true ),
						);

						foreach ( $rows as $label => $value ) {
							if ( '' === $value || '0' === $value ) {
								continue;
							}
							?>
							<div class="facts__row">
								<dt><?php echo esc_html( $label ); ?></dt>
								<dd><?php echo esc_html( $value ); ?></dd>
							</div>
						<?php } ?>
					</dl>

					<?php if ( is_array( $cats ) && $cats ) : ?>
						<p class="panel__tags">
							<?php foreach ( $cats as $kj_cat ) : ?>
								<a class="tag" href="<?php echo esc_url( get_term_link( $kj_cat ) ); ?>"><?php echo esc_html( $kj_cat->name ); ?></a>
							<?php endforeach; ?>
						</p>
					<?php endif; ?>

					<?php if ( ! $closed ) : ?>
						<p class="panel__actions">
							<a class="btn btn--primary" href="#apply"><?php esc_html_e( 'Apply now', 'kajkhoj-starter' ); ?></a>
						</p>
					<?php endif; ?>
				</div>
			</aside>
		</div>
	</article>
	<?php
endwhile;

get_footer();
