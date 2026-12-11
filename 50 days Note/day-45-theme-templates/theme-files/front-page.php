<?php
/**
 * Front page — day 45.
 *
 * Used for the site root whether it shows posts or a static page. This is the
 * WordPress version of the day-31 static template: hero, notices, courses, CTA.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main id="main" class="site-main" role="main">

	<!-- ================= HERO ================= -->
	<section class="front-hero" aria-labelledby="hero-title">
		<div class="container">
			<div class="row align-items-center g-5">
				<div class="col-lg-7">
					<p class="eyebrow"><?php esc_html_e( 'Demo coaching centre · Chattogram', 'shikkha' ); ?></p>
					<h1 id="hero-title">
						<?php echo esc_html( get_theme_mod( 'shikkha_hero_title', get_bloginfo( 'name' ) ) ); ?>
					</h1>
					<p class="lead">
						<?php echo esc_html( get_theme_mod( 'shikkha_hero_text', get_bloginfo( 'description' ) ) ); ?>
					</p>
					<div class="hero-actions">
						<a class="btn btn-warning fw-semibold"
						   href="<?php echo esc_url( home_url( '/courses/' ) ); ?>">
							<?php esc_html_e( 'View courses', 'shikkha' ); ?>
						</a>
						<a class="btn btn-outline-light"
						   href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">
							<?php esc_html_e( 'Contact us', 'shikkha' ); ?>
						</a>
					</div>
				</div>
				<?php if ( has_header_image() ) : ?>
					<div class="col-lg-5">
						<img class="hero-img rounded shadow"
						     src="<?php echo esc_url( get_header_image() ); ?>"
						     alt="<?php esc_attr_e( 'Header image', 'shikkha' ); ?>"
						     width="720" height="540"
						     loading="eager" decoding="async">
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<!-- ================= NOTICE BOARD (shortcode from shikkha-core) ================= -->
	<section class="section" aria-labelledby="notices-title">
		<div class="container">
			<h2 id="notices-title" class="section-title">
				<?php esc_html_e( 'Notice board', 'shikkha' ); ?>
			</h2>

			<?php
			// Rendered by the plugin so it keeps working if the theme changes.
			echo do_shortcode( '[shikkha_notices count="4"]' );
			?>

			<p class="mt-3">
				<a href="<?php echo esc_url( get_post_type_archive_link( 'shikkha_notice' ) ?: home_url( '/notices/' ) ); ?>">
					<?php esc_html_e( 'All notices', 'shikkha' ); ?>
				</a>
			</p>
		</div>
	</section>

	<!-- ================= COURSES ================= -->
	<section class="section section-alt" aria-labelledby="courses-title">
		<div class="container">
			<h2 id="courses-title" class="section-title">
				<?php esc_html_e( 'Courses', 'shikkha' ); ?>
			</h2>

			<?php
			// Secondary query: must be reset afterwards or the page's own loop breaks
			$courses = new WP_Query(
				array(
					'post_type'           => 'shikkha_course',
					'posts_per_page'      => 3,
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true, // we do not paginate this query
				)
			);
			?>

			<?php if ( $courses->have_posts() ) : ?>
				<div class="row g-4">
					<?php
					while ( $courses->have_posts() ) :
						$courses->the_post();
						?>
						<div class="col-md-6 col-lg-4">
							<article class="card h-100 course-card">
								<?php if ( has_post_thumbnail() ) : ?>
									<?php the_post_thumbnail( 'shikkha-card', array( 'class' => 'card-img-top', 'loading' => 'lazy' ) ); ?>
								<?php endif; ?>
								<div class="card-body">
									<h3 class="h5 card-title">
										<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
									</h3>
									<?php
									$fee      = get_post_meta( get_the_ID(), '_shikkha_fee', true );
									$duration = get_post_meta( get_the_ID(), '_shikkha_duration', true );
									?>
									<p class="meta small">
										<?php
										if ( $duration ) {
											/* translators: %s: course duration in days. */
											printf( esc_html__( '%s days', 'shikkha' ), esc_html( $duration ) );
										}
										if ( $fee ) {
											echo ' · ';
											/* translators: %s: demo course fee. */
											printf( esc_html__( 'Demo fee: BDT %s', 'shikkha' ), esc_html( $fee ) );
										}
										?>
									</p>
									<?php the_excerpt(); ?>
								</div>
							</article>
						</div>
					<?php endwhile; ?>
				</div>
			<?php else : ?>
				<p><?php esc_html_e( 'No courses published yet — activate the shikkha-core plugin and import the demo content.', 'shikkha' ); ?></p>
			<?php endif; ?>

			<?php wp_reset_postdata(); // ALWAYS after a custom WP_Query ?>
		</div>
	</section>

	<!-- ================= CTA ================= -->
	<section class="cta-band text-white text-center" aria-labelledby="cta-title">
		<div class="container py-5">
			<h2 id="cta-title" class="mb-3">
				<?php echo esc_html( get_theme_mod( 'shikkha_cta_title', __( 'Admission open (demo)', 'shikkha' ) ) ); ?>
			</h2>
			<a class="btn btn-warning fw-semibold"
			   href="<?php echo esc_url( get_theme_mod( 'shikkha_cta_url', home_url( '/contact/' ) ) ); ?>">
				<?php echo esc_html( get_theme_mod( 'shikkha_cta_label', __( 'Apply now', 'shikkha' ) ) ); ?>
			</a>
		</div>
	</section>

	<!-- ================= THE FRONT PAGE'S OWN CONTENT (if it is a page) ================= -->
	<?php
	if ( is_page() && get_the_content() ) :
		?>
		<section class="section">
			<div class="container">
				<?php
				while ( have_posts() ) :
					the_post();
					the_content();
				endwhile;
				?>
			</div>
		</section>
		<?php
	endif;
	?>

</main>

<?php
get_footer();
