<?php
/**
 * Front page: hero + search, featured row, area shortcuts, latest, calculator link.
 *
 * @package Basha
 */

get_header();
?>

<section class="hero">
	<div class="wrap hero__inner">
		<div class="hero__copy">
			<p class="eyebrow"><?php esc_html_e( 'Chattogram · demo agency', 'basha' ); ?></p>
			<h1 class="hero__title"><?php echo esc_html( get_theme_mod( 'basha_hero_title', __( 'Find a place in Chattogram that fits the budget you actually have', 'basha' ) ) ); ?></h1>
			<p class="hero__text"><?php echo esc_html( get_theme_mod( 'basha_hero_text', __( 'Every listing below is fictional, but the filters work.', 'basha' ) ) ); ?></p>

			<?php if ( shortcode_exists( 'basha_search' ) ) : ?>
				<div class="hero__search"><?php echo do_shortcode( '[basha_search compact="1"]' ); ?></div>
			<?php endif; ?>

			<p class="hero__meta">
				<?php
				printf(
					/* translators: %d: number of properties. */
					esc_html( _n( '%d property on the books', '%d properties on the books', basha_count_properties(), 'basha' ) ),
					(int) basha_count_properties()
				);
				?>
			</p>
		</div>
	</div>
</section>

<?php if ( shortcode_exists( 'basha_listings' ) ) : ?>
	<section class="section" aria-labelledby="featured-title">
		<div class="wrap">
			<header class="section__head">
				<p class="eyebrow"><?php esc_html_e( 'Hand-picked', 'basha' ); ?></p>
				<h2 class="section__title" id="featured-title"><?php esc_html_e( 'Featured listings', 'basha' ); ?></h2>
				<p class="section__text"><?php esc_html_e( 'Four properties an agent would show first — in this fictional agency, at least.', 'basha' ); ?></p>
			</header>

			<?php echo do_shortcode( '[basha_listings featured="1" count="4" columns="4"]' ); ?>
		</div>
	</section>
<?php endif; ?>

<?php
$basha_areas = function_exists( 'basha_core_areas' ) ? basha_core_areas() : array();

if ( $basha_areas ) :
	?>
	<section class="section section--alt" aria-labelledby="areas-title">
		<div class="wrap">
			<header class="section__head">
				<p class="eyebrow"><?php esc_html_e( 'By area', 'basha' ); ?></p>
				<h2 class="section__title" id="areas-title"><?php esc_html_e( 'Where do you want to live?', 'basha' ); ?></h2>
				<p class="section__text"><?php esc_html_e( 'Each link is a real filtered URL — you can bookmark it or send it to someone.', 'basha' ); ?></p>
			</header>

			<ul class="area-list">
				<?php foreach ( $basha_areas as $basha_term ) : ?>
					<li>
						<a href="<?php echo esc_url( basha_core_filter_url( 'area', $basha_term->slug, basha_core_read_filters() ) ); ?>">
							<span class="area-list__name"><?php echo esc_html( $basha_term->name ); ?></span>
							<span class="area-list__count">
								<?php
								printf(
									/* translators: %d: property count. */
									esc_html( _n( '%d listing', '%d listings', (int) $basha_term->count, 'basha' ) ),
									(int) $basha_term->count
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

<?php if ( shortcode_exists( 'basha_listings' ) ) : ?>
	<section class="section" aria-labelledby="latest-title">
		<div class="wrap">
			<header class="section__head section__head--row">
				<div>
					<p class="eyebrow"><?php esc_html_e( 'Newest', 'basha' ); ?></p>
					<h2 class="section__title" id="latest-title"><?php esc_html_e( 'Just listed', 'basha' ); ?></h2>
				</div>
				<p><a class="link-arrow" href="<?php echo esc_url( basha_archive_url() ); ?>"><?php esc_html_e( 'All properties', 'basha' ); ?></a></p>
			</header>

			<?php echo do_shortcode( '[basha_listings count="6" columns="3"]' ); ?>
		</div>
	</section>
<?php endif; ?>

<section class="section section--teal" aria-labelledby="calc-title">
	<div class="wrap band">
		<div>
			<p class="eyebrow eyebrow--light"><?php esc_html_e( 'Money', 'basha' ); ?></p>
			<h2 class="band__title" id="calc-title"><?php esc_html_e( 'Before you fall in love with a listing', 'basha' ); ?></h2>
			<p class="band__text"><?php esc_html_e( 'Put the price into the rough instalment calculator and see what the next fifteen years looks like. It is arithmetic, not financial advice.', 'basha' ); ?></p>
		</div>
		<p class="band__actions">
			<a class="btn btn--light" href="<?php echo esc_url( home_url( '/calculator/' ) ); ?>"><?php esc_html_e( 'Open the calculator', 'basha' ); ?></a>
		</p>
	</div>
</section>

<?php
$basha_notes = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => 2,
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
	)
);

if ( $basha_notes->have_posts() ) :
	?>
	<section class="section" aria-labelledby="notes-title">
		<div class="wrap">
			<header class="section__head">
				<p class="eyebrow"><?php esc_html_e( 'Notes', 'basha' ); ?></p>
				<h2 class="section__title" id="notes-title"><?php esc_html_e( 'From the desk', 'basha' ); ?></h2>
			</header>

			<div class="card-grid card-grid--2">
				<?php
				while ( $basha_notes->have_posts() ) :
					$basha_notes->the_post();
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
