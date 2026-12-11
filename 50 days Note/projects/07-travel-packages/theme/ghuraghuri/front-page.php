<?php
/**
 * The home page: hero, featured trips, regions, the latest notes.
 *
 * @package Ghuraghuri
 */

get_header();

$featured = new WP_Query(
	array(
		'post_type'      => 'ghuraghuri_package',
		'post_status'    => 'publish',
		'posts_per_page' => 3,
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'key'   => '_ghuraghuri_featured',
				'value' => '1',
			),
		),
	)
);
?>

<section class="hero">
	<div class="wrap hero__inner">
		<p class="hero__eyebrow"><?php esc_html_e( 'Chattogram · since 2014 (in this demo)', 'ghuraghuri' ); ?></p>
		<h1 class="hero__title"><?php echo esc_html( ghuraghuri_hero_title() ); ?></h1>
		<p class="hero__text"><?php echo esc_html( ghuraghuri_hero_text() ); ?></p>
		<p class="hero__actions">
			<a class="btn btn--primary" href="<?php echo esc_url( ghuraghuri_tours_url() ); ?>"><?php esc_html_e( 'See the tours', 'ghuraghuri' ); ?></a>
			<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'How we travel', 'ghuraghuri' ); ?></a>
		</p>
	</div>
</section>

<?php if ( $featured->have_posts() ) : ?>
	<section class="section">
		<div class="wrap">
			<h2 class="section__title"><?php esc_html_e( 'Leaving soon', 'ghuraghuri' ); ?></h2>
			<div class="tour-grid tour-grid--cols-3">
				<?php
				while ( $featured->have_posts() ) :
					$featured->the_post();
					get_template_part( 'template-parts/content', 'package' );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( function_exists( 'ghuraghuri_regions' ) ) : ?>
	<?php $regions = ghuraghuri_regions(); ?>
	<?php if ( $regions ) : ?>
		<section class="section section--tint">
			<div class="wrap">
				<h2 class="section__title"><?php esc_html_e( 'Where we go', 'ghuraghuri' ); ?></h2>
				<ul class="region-strip">
					<?php foreach ( $regions as $region ) : ?>
						<li class="region-strip__item">
							<a class="region-strip__link" href="<?php echo esc_url( get_term_link( $region ) ); ?>">
								<span class="region-strip__name"><?php echo esc_html( $region->name ); ?></span>
								<span class="region-strip__count">
									<?php
									printf(
										/* translators: %d: number of tours. */
										esc_html( _n( '%d tour', '%d tours', (int) $region->count, 'ghuraghuri' ) ),
										(int) $region->count
									);
									?>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>
<?php endif; ?>

<section class="section">
	<div class="wrap">
		<h2 class="section__title"><?php esc_html_e( 'How a booking works here', 'ghuraghuri' ); ?></h2>
		<ol class="steps">
			<li class="steps__item">
				<h3><?php esc_html_e( 'Pick a departure', 'ghuraghuri' ); ?></h3>
				<p><?php esc_html_e( 'Every tour has fixed dates with a seat count. When a date fills, it stops offering seats.', 'ghuraghuri' ); ?></p>
			</li>
			<li class="steps__item">
				<h3><?php esc_html_e( 'Quote it', 'ghuraghuri' ); ?></h3>
				<p><?php esc_html_e( 'The price you see is computed on the server: season, group discount, children, extras and a deposit.', 'ghuraghuri' ); ?></p>
			</li>
			<li class="steps__item">
				<h3><?php esc_html_e( 'We confirm', 'ghuraghuri' ); ?></h3>
				<p><?php esc_html_e( 'A booking arrives as Pending. Nothing is charged in this demo, because there is no gateway to charge it with.', 'ghuraghuri' ); ?></p>
			</li>
		</ol>
	</div>
</section>

<?php
get_footer();
