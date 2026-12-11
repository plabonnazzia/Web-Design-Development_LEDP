<?php
/**
 * Search results.
 *
 * A search that returns nothing is the most common dead end on a restaurant
 * site, so the empty state here is specific: it offers the menu and the phone
 * number instead of "try another search" alone.
 *
 * @package Swad
 */

get_header();
?>

<header class="page-hero page-hero--slim">
	<div class="wrap">
		<p class="section__eyebrow"><?php esc_html_e( 'Search', 'swad' ); ?></p>
		<h1 class="page-hero__title">
			<?php
			printf(
				/* translators: %s: search query. */
				esc_html__( 'Results for “%s”', 'swad' ),
				esc_html( get_search_query() )
			);
			?>
		</h1>
		<p class="page-hero__text">
			<?php
			printf(
				/* translators: %d: number of results. */
				esc_html( _n( '%d result', '%d results', (int) $GLOBALS['wp_query']->found_posts, 'swad' ) ),
				(int) $GLOBALS['wp_query']->found_posts
			);
			?>
		</p>

		<div class="page-hero__search"><?php get_search_form(); ?></div>
	</div>
</header>

<div class="wrap layout section">
	<div class="layout__main">
		<?php if ( have_posts() ) : ?>
			<div class="card-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content', 'card' );
				endwhile;
				?>
			</div>

			<?php swad_pagination(); ?>
		<?php else : ?>
			<div class="empty">
				<h2 class="empty__title"><?php esc_html_e( 'Nothing matched that.', 'swad' ); ?></h2>
				<p class="empty__text">
					<?php esc_html_e( 'Dish names, sections and news posts are all searchable. You could try “kacchi”, “biryani” or “borhani”.', 'swad' ); ?>
				</p>
				<p class="empty__actions">
					<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/menu/' ) ); ?>">
						<?php esc_html_e( 'Browse the menu', 'swad' ); ?>
					</a>
					<a class="btn btn--ghost" href="tel:<?php echo esc_attr( get_theme_mod( 'swad_phone', '01XXXXXXXXX' ) ); ?>">
						<?php esc_html_e( 'Call us', 'swad' ); ?>
					</a>
				</p>
			</div>
		<?php endif; ?>
	</div>

	<?php get_sidebar(); ?>
</div>

<?php
get_footer();
