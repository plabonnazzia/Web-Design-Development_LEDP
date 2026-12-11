<?php
/**
 * Single dish — the page a guest lands on from the menu.
 *
 * Deliberately different from single.php: a dish is a product, not an article.
 * Price and dietary tags sit above the fold next to a large photo, and the
 * booking call to action is never more than one thumb away.
 *
 * @package Swad
 */

get_header();
?>

<div class="wrap">
	<?php
	while ( have_posts() ) :
		the_post();

		$swad_price = swad_price_label( get_the_ID() );
		$swad_diet  = swad_diet_list( get_the_ID() );
		$swad_spice = (int) get_post_meta( get_the_ID(), '_swad_spice', true );
		$swad_out   = '0' === (string) get_post_meta( get_the_ID(), '_swad_available', true );
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'dish' ); ?>>
			<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'swad' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'swad' ); ?></a>
				<span aria-hidden="true">/</span>
				<?php // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it ?>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'swad_dish' ) ?: home_url( '/menu/' ) ); ?>">
					<?php esc_html_e( 'Menu', 'swad' ); ?>
				</a>
				<span aria-hidden="true">/</span>
				<span aria-current="page"><?php the_title(); ?></span>
			</nav>

			<div class="dish__grid">
				<div class="dish__media">
					<?php if ( has_post_thumbnail() ) : ?>
						<?php the_post_thumbnail( 'swad-dish', array( 'fetchpriority' => 'high' ) ); ?>
					<?php else : ?>
						<div class="dish__placeholder" aria-hidden="true">
							<span><?php esc_html_e( 'No photo yet', 'swad' ); ?></span>
						</div>
					<?php endif; ?>
				</div>

				<div class="dish__body">
					<h1 class="dish__title"><?php the_title(); ?></h1>

					<p class="dish__price">
						<?php echo esc_html( $swad_price ); ?>
					</p>

					<ul class="dish__facts">
						<?php if ( $swad_diet ) : ?>
							<li><span class="dish__fact-label"><?php esc_html_e( 'Diet', 'swad' ); ?></span> <?php echo esc_html( $swad_diet ); ?></li>
						<?php endif; ?>

						<?php if ( $swad_spice > 0 && function_exists( 'swad_core_spice_levels' ) ) : ?>
							<li>
								<span class="dish__fact-label"><?php esc_html_e( 'Spice', 'swad' ); ?></span>
								<?php echo esc_html( swad_core_spice_levels()[ $swad_spice ] ?? '' ); ?>
							</li>
						<?php endif; ?>

						<li>
							<span class="dish__fact-label"><?php esc_html_e( 'Today', 'swad' ); ?></span>
							<?php echo $swad_out ? esc_html__( 'Sold out', 'swad' ) : esc_html__( 'Available', 'swad' ); ?>
						</li>
					</ul>

					<?php if ( has_excerpt() ) : ?>
						<p class="dish__lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>

					<div class="prose">
						<?php the_content(); ?>
					</div>

					<p class="dish__actions">
						<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/#book' ) ); ?>">
							<?php esc_html_e( 'Book a table for this', 'swad' ); ?>
						</a>
						<a class="btn btn--ghost" href="tel:<?php echo esc_attr( get_theme_mod( 'swad_phone', '01XXXXXXXXX' ) ); ?>">
							<?php esc_html_e( 'Call the restaurant', 'swad' ); ?>
						</a>
					</p>
				</div>
			</div>
		</article>

		<?php
		// More dishes from the same section — cheap relevance, real navigation.
		$swad_sections = wp_get_post_terms( get_the_ID(), 'swad_menu_section', array( 'fields' => 'ids' ) );

		if ( ! is_wp_error( $swad_sections ) && $swad_sections ) {
			$swad_more = new WP_Query(
				array(
					'post_type'      => 'swad_dish',
					'posts_per_page' => 3,
					'post__not_in'   => array( get_the_ID() ),
					'no_found_rows'  => true,
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'taxonomy' => 'swad_menu_section',
							'field'    => 'term_id',
							'terms'    => $swad_sections,
						),
					),
				)
			);

			if ( $swad_more->have_posts() ) {
				echo '<section class="section section--tight" aria-labelledby="more-dishes">';
				echo '<div class="wrap"><h2 class="section__title" id="more-dishes">' . esc_html__( 'Also in this section', 'swad' ) . '</h2>';
				echo '<div class="card-grid">';

				while ( $swad_more->have_posts() ) {
					$swad_more->the_post();
					get_template_part( 'template-parts/content', 'dish' );
				}

				echo '</div></div></section>';
				wp_reset_postdata();
			}
		}
	endwhile;
	?>
</div>

<?php
get_footer();
