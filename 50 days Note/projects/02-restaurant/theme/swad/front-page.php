<?php
/**
 * Front page: hero, today's specials, a menu teaser, hours + booking.
 *
 * This template is the only one allowed to be this long. Everything repeated
 * with a loop lives in a template part.
 *
 * @package Swad
 */

get_header();
?>

<section class="hero">
	<div class="wrap hero__inner">
		<p class="hero__eyebrow"><?php esc_html_e( 'Chattogram · since 2019 (demo)', 'swad' ); ?></p>

		<h1 class="hero__title">
			<?php echo esc_html( get_theme_mod( 'swad_hero_title', get_bloginfo( 'name' ) ) ); ?>
		</h1>

		<p class="hero__text">
			<?php
			echo esc_html(
				get_theme_mod(
					'swad_hero_text',
					__( 'Kacchi from the wood oven, bhorta from the morning market, and a table kept for you. This is a demo restaurant built for a course project — every dish, price and booking here is fictional.', 'swad' )
				)
			);
			?>
		</p>

		<p class="hero__actions">
			<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/menu/' ) ); ?>">
				<?php esc_html_e( 'See the menu', 'swad' ); ?>
			</a>
			<a class="btn btn--ghost" href="#book"><?php esc_html_e( 'Book a table', 'swad' ); ?></a>
		</p>

		<?php if ( has_header_image() ) : ?>
			<div class="hero__media">
				<img src="<?php echo esc_url( get_header_image() ); ?>"
					alt="" width="1440" height="810" fetchpriority="high" decoding="async">
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
// Today's specials — the plugin's shortcode, but only when it exists.
if ( shortcode_exists( 'swad_special' ) ) :
	?>
	<section class="section section--alt" aria-labelledby="specials-title">
		<div class="wrap">
			<header class="section__head">
				<p class="section__eyebrow"><?php esc_html_e( 'From the kitchen', 'swad' ); ?></p>
				<h2 class="section__title" id="specials-title"><?php esc_html_e( "Today's specials", 'swad' ); ?></h2>
				<p class="section__text"><?php esc_html_e( 'Three dishes the chef is proud of today.', 'swad' ); ?></p>
			</header>

			<?php echo do_shortcode( '[swad_special count="3"]' ); ?>
		</div>
	</section>
<?php endif; ?>

<section class="section" aria-labelledby="menu-title">
	<div class="wrap menu-teaser">
		<div class="menu-teaser__text">
			<p class="section__eyebrow"><?php esc_html_e( 'The full menu', 'swad' ); ?></p>
			<h2 class="section__title" id="menu-title"><?php esc_html_e( 'Six sections, one kitchen', 'swad' ); ?></h2>
			<p class="section__text">
				<?php esc_html_e( 'Starters, rice and biryani, curries, breads from the tandoor, mishti and drinks. Prices are in taka and include VAT (demo prices).', 'swad' ); ?>
			</p>
			<p>
				<a class="link-arrow" href="<?php echo esc_url( home_url( '/menu/' ) ); ?>">
					<?php esc_html_e( 'Open the menu', 'swad' ); ?>
				</a>
			</p>
		</div>

		<div class="menu-teaser__list">
			<?php if ( shortcode_exists( 'swad_menu' ) ) : ?>
				<?php
				// A single-column, price-only preview: the same shortcode the menu
				// page uses, with different attributes. That is the point of a
				// shortcode done properly.
				echo do_shortcode( '[swad_menu columns="1" show_spice="no" limit="6"]' );
				?>
			<?php else : ?>
				<p class="swad-empty"><?php esc_html_e( 'Activate the Swad Core plugin to show the menu here.', 'swad' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</section>

<section class="section section--alt" id="book" aria-labelledby="book-title">
	<div class="wrap book-grid">
		<div class="book-grid__info">
			<p class="section__eyebrow"><?php esc_html_e( 'Reservations', 'swad' ); ?></p>
			<h2 class="section__title" id="book-title"><?php esc_html_e( 'Book a table', 'swad' ); ?></h2>
			<p class="section__text">
				<?php esc_html_e( 'Lunch from noon to three, dinner from six to ten. We hold tables for fifteen minutes — call us if you are running late.', 'swad' ); ?>
			</p>

			<?php if ( shortcode_exists( 'swad_hours' ) ) : ?>
				<?php echo do_shortcode( '[swad_hours]' ); ?>
			<?php endif; ?>
		</div>

		<div class="book-grid__form">
			<?php if ( shortcode_exists( 'swad_reservation' ) ) : ?>
				<?php echo do_shortcode( '[swad_reservation title=""]' ); ?>
			<?php else : ?>
				<p class="swad-empty"><?php esc_html_e( 'The booking form appears once the Swad Core plugin is active.', 'swad' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
// Latest three posts, if the client uses the blog at all.
$swad_posts = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => 3,
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
	)
);

if ( $swad_posts->have_posts() ) :
	?>
	<section class="section" aria-labelledby="news-title">
		<div class="wrap">
			<header class="section__head">
				<p class="section__eyebrow"><?php esc_html_e( 'From the dining room', 'swad' ); ?></p>
				<h2 class="section__title" id="news-title"><?php esc_html_e( 'News and notes', 'swad' ); ?></h2>
			</header>

			<div class="card-grid">
				<?php
				while ( $swad_posts->have_posts() ) :
					$swad_posts->the_post();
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
