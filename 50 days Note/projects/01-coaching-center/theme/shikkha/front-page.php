<?php
/**
 * Front page — hero, notice board, courses, teachers, CTA, admission form.
 *
 * Every content section is guarded so the page still renders when the
 * shikkha-core plugin is inactive (degrade, never fatal).
 *
 * @package Shikkha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$shikkha_has_plugin = post_type_exists( 'shikkha_course' );
?>

<section class="front-hero" aria-labelledby="hero-title">
	<div class="container">
		<div class="row align-items-center g-5">
			<div class="col-lg-7">
				<p class="eyebrow"><?php esc_html_e( 'Demo coaching centre · Chattogram', 'shikkha' ); ?></p>
				<h1 id="hero-title"><?php echo esc_html( shikkha_option( 'hero_title' ) ); ?></h1>
				<p class="lead"><?php echo esc_html( shikkha_option( 'hero_text' ) ); ?></p>
				<p class="hero-bn" lang="bn">
					<?php esc_html_e( '৫০ দিনের ওয়েব ডিজাইন কোর্স — এটি একটি ডেমো ওয়েবসাইট, কোনো প্রকৃত প্রতিষ্ঠান নয়।', 'shikkha' ); ?>
				</p>
				<div class="hero-actions">
					<?php // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it ?>
					<a class="btn btn-warning btn-lg fw-semibold" href="<?php echo esc_url( get_post_type_archive_link( 'shikkha_course' ) ?: home_url( '/courses/' ) ); ?>">
						<?php esc_html_e( 'View courses', 'shikkha' ); ?>
					</a>
					<a class="btn btn-outline-light btn-lg" href="#admission">
						<?php esc_html_e( 'Apply online', 'shikkha' ); ?>
					</a>
				</div>
			</div>

			<?php if ( has_header_image() ) : ?>
				<div class="col-lg-5">
					<img class="hero-image img-fluid rounded shadow" src="<?php echo esc_url( get_header_image() ); ?>"
						alt="<?php esc_attr_e( 'Classroom illustration (demo)', 'shikkha' ); ?>"
						width="720" height="540" loading="eager" decoding="async">
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php if ( $shikkha_has_plugin ) : ?>
	<section class="section" id="notices" aria-labelledby="notices-title">
		<div class="container">
			<div class="row g-4">
				<div class="col-lg-8">
					<h2 id="notices-title" class="section-title"><?php esc_html_e( 'Notice board', 'shikkha' ); ?></h2>
					<?php echo do_shortcode( '[shikkha_notices count="4"]' ); ?>
					<p class="mt-3">
						<?php // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it ?>
						<a href="<?php echo esc_url( get_post_type_archive_link( 'shikkha_notice' ) ?: home_url( '/notices/' ) ); ?>">
							<?php esc_html_e( 'All notices', 'shikkha' ); ?>
						</a>
					</p>
				</div>

				<aside class="col-lg-4" aria-label="<?php esc_attr_e( 'Quick information', 'shikkha' ); ?>">
					<div class="sidebar-card">
						<h2 class="h5"><?php esc_html_e( 'Quick info (demo)', 'shikkha' ); ?></h2>
						<ul class="info-list">
							<li><span aria-hidden="true">🕘</span> <?php esc_html_e( 'Sat–Thu, 10:00–20:00', 'shikkha' ); ?></li>
							<li><span aria-hidden="true">📞</span> <a href="tel:+8801XXXXXXXXX">01XXXXXXXXX</a></li>
							<li><span aria-hidden="true">📍</span> <?php esc_html_e( 'Demo Plaza, Agrabad, Chattogram', 'shikkha' ); ?></li>
							<li><span aria-hidden="true">✉️</span> <a href="mailto:demo@example.com">demo@example.com</a></li>
						</ul>
						<p class="small text-muted mb-0"><?php esc_html_e( 'All details are fictional demo data.', 'shikkha' ); ?></p>
					</div>
				</aside>
			</div>
		</div>
	</section>

	<section class="section section-alt" aria-labelledby="courses-title">
		<div class="container">
			<h2 id="courses-title" class="section-title"><?php esc_html_e( 'Courses', 'shikkha' ); ?></h2>

			<?php
			$shikkha_courses = new WP_Query(
				array(
					'post_type'      => 'shikkha_course',
					'posts_per_page' => 3,
					'no_found_rows'  => true,
				)
			);
			?>

			<?php if ( $shikkha_courses->have_posts() ) : ?>
				<div class="row g-4">
					<?php
					while ( $shikkha_courses->have_posts() ) :
						$shikkha_courses->the_post();
						?>
						<div class="col-md-6 col-lg-4">
							<article class="card h-100 course-card">
								<?php if ( has_post_thumbnail() ) : ?>
									<?php
									the_post_thumbnail(
										'shikkha-card',
										array(
											'class'   => 'card-img-top',
											'loading' => 'lazy',
										)
									);
									?>
								<?php endif; ?>
								<div class="card-body">
									<h3 class="h5 card-title">
										<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
									</h3>
									<?php shikkha_course_facts( (int) get_the_ID() ); ?>
									<?php the_excerpt(); ?>
									<?php shikkha_read_more(); ?>
								</div>
							</article>
						</div>
					<?php endwhile; ?>
				</div>
			<?php else : ?>
				<p><?php esc_html_e( 'No courses published yet — import the demo content to see the layout.', 'shikkha' ); ?></p>
			<?php endif; ?>

			<?php wp_reset_postdata(); ?>
		</div>
	</section>

	<section class="section" aria-labelledby="teachers-title">
		<div class="container">
			<h2 id="teachers-title" class="section-title"><?php esc_html_e( 'Teachers', 'shikkha' ); ?></h2>
			<?php echo do_shortcode( '[shikkha_teachers count="4"]' ); ?>
		</div>
	</section>

	<section class="cta-band" aria-labelledby="cta-title">
		<div class="container text-center">
			<h2 id="cta-title"><?php esc_html_e( 'Admission open (demo)', 'shikkha' ); ?></h2>
			<p class="cta-text"><?php esc_html_e( 'Seats are limited in this fictional scenario. Submit the form below and you will get a demo reference number.', 'shikkha' ); ?></p>
			<a class="btn btn-warning btn-lg fw-semibold" href="<?php echo esc_url( shikkha_option( 'cta_url' ) ); ?>">
				<?php echo esc_html( shikkha_option( 'cta_label' ) ); ?>
			</a>
		</div>
	</section>

	<section class="section section-alt" id="admission" aria-labelledby="admission-title">
		<div class="container">
			<div class="row g-5">
				<div class="col-lg-7">
					<h2 id="admission-title" class="section-title"><?php esc_html_e( 'Apply online (demo)', 'shikkha' ); ?></h2>
					<?php echo do_shortcode( '[shikkha_admission]' ); ?>
				</div>
				<div class="col-lg-5">
					<h2 class="section-title"><?php esc_html_e( 'Check your application', 'shikkha' ); ?></h2>
					<?php echo do_shortcode( '[shikkha_result]' ); ?>
				</div>
			</div>
		</div>
	</section>
<?php else : ?>
	<section class="section">
		<div class="container">
			<div class="shikkha-alert shikkha-alert--info" role="status">
				<p>
					<?php esc_html_e( 'Activate the Shikkha Core plugin to see the notices, courses, teachers and the admission form on this page.', 'shikkha' ); ?>
				</p>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
// The front page's own content, if it is a page with content
while ( have_posts() ) :
	the_post();
	if ( '' !== trim( (string) get_the_content() ) ) :
		?>
		<section class="section">
			<div class="container entry-content">
				<?php the_content(); ?>
			</div>
		</section>
		<?php
	endif;
endwhile;

get_footer();
