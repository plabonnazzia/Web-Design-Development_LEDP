<?php
/**
 * Front page: hero, departments, doctors, booking, lookup, news.
 *
 * @package Sheba
 */

get_header();
?>

<section class="hero">
	<div class="wrap hero__inner">
		<div class="hero__text-col">
			<p class="eyebrow"><?php esc_html_e( 'Chattogram · demo clinic', 'sheba' ); ?></p>

			<h1 class="hero__title">
				<?php echo esc_html( get_theme_mod( 'sheba_hero_title', get_bloginfo( 'name' ) ) ); ?>
			</h1>

			<p class="hero__text">
				<?php
				echo esc_html(
					get_theme_mod(
						'sheba_hero_text',
						__( 'Six departments, real appointment slots, and a waiting room that does not waste your morning. This is a demo clinic built for a course project — every doctor, fee and appointment here is fictional.', 'sheba' )
					)
				);
				?>
			</p>

			<p class="hero__actions">
				<a class="btn btn--primary" href="#book"><?php esc_html_e( 'Book an appointment', 'sheba' ); ?></a>
				<a class="btn btn--ghost" href="#doctors"><?php esc_html_e( 'See the doctors', 'sheba' ); ?></a>
			</p>
		</div>

		<div class="hero__aside">
			<div class="hero__card">
				<h2 class="hero__card-title"><?php esc_html_e( 'Walk in?', 'sheba' ); ?></h2>
				<p class="hero__card-text">
					<?php esc_html_e( 'Online booking reserves one slot with one doctor. For a walk-in, phone ahead — the desk will tell you the wait honestly.', 'sheba' ); ?>
				</p>
				<?php sheba_phone_link(); ?>
			</div>
		</div>
	</div>
</section>

<?php if ( shortcode_exists( 'sheba_departments' ) ) : ?>
	<section class="section section--tight" aria-labelledby="depts-title">
		<div class="wrap">
			<h2 class="section__title" id="depts-title"><?php esc_html_e( 'Departments', 'sheba' ); ?></h2>
			<?php echo do_shortcode( '[sheba_departments]' ); ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( shortcode_exists( 'sheba_doctors' ) ) : ?>
	<section class="section" id="doctors" aria-labelledby="doctors-title">
		<div class="wrap">
			<header class="section__head">
				<p class="eyebrow"><?php esc_html_e( 'The team', 'sheba' ); ?></p>
				<h2 class="section__title" id="doctors-title"><?php esc_html_e( 'Doctors on duty', 'sheba' ); ?></h2>
				<p class="section__text">
					<?php esc_html_e( 'Each card shows the days a doctor sits and the next free slot — taken from the same slot logic the booking form uses.', 'sheba' ); ?>
				</p>
			</header>

			<?php echo do_shortcode( '[sheba_doctors count="6" columns="3"]' ); ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( shortcode_exists( 'sheba_booking' ) ) : ?>
	<section class="section section--alt" aria-labelledby="book-title">
		<div class="wrap book-block">
			<div class="book-block__intro">
				<p class="eyebrow"><?php esc_html_e( 'Appointments', 'sheba' ); ?></p>
				<h2 class="section__title" id="book-title"><?php esc_html_e( 'Book a slot', 'sheba' ); ?></h2>
				<p class="section__text">
					<?php esc_html_e( 'One patient, one slot, one doctor. If a time does not appear, it is already taken — there is no queue to join.', 'sheba' ); ?>
				</p>

				<?php if ( shortcode_exists( 'sheba_lookup' ) ) : ?>
					<div class="book-block__lookup">
						<?php echo do_shortcode( '[sheba_lookup]' ); ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="book-block__form">
				<?php echo do_shortcode( '[sheba_booking title=""]' ); ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
$sheba_posts = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => 3,
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
	)
);

if ( $sheba_posts->have_posts() ) :
	?>
	<section class="section" aria-labelledby="notes-title">
		<div class="wrap">
			<header class="section__head">
				<p class="eyebrow"><?php esc_html_e( 'Health notes', 'sheba' ); ?></p>
				<h2 class="section__title" id="notes-title"><?php esc_html_e( 'From the clinic', 'sheba' ); ?></h2>
			</header>

			<div class="card-grid">
				<?php
				while ( $sheba_posts->have_posts() ) :
					$sheba_posts->the_post();
					get_template_part( 'template-parts/content', 'card' );
				endwhile;
				?>
			</div>
		</div>
	</section>
	<?php
	wp_reset_postdata();
endif;
?>

<?php
get_footer();
