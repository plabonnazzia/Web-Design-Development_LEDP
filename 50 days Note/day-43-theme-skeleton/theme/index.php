<?php
/**
 * The final fallback template — every theme must have one.
 *
 * This skeleton version is deliberately minimal: a valid loop, no design polish.
 * Day 44 adds header.php/footer.php, day 45 splits out the specialised templates.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // templates are only ever loaded by WordPress
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); // plugins and core inject styles/scripts here ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); // required since WP 5.2: plugins hook here ?>

<a class="skip-link" href="#content"><?php esc_html_e( 'Skip to content', 'shikkha-skeleton' ); ?></a>

<main id="content" class="site-content">
	<div class="container">

		<?php if ( have_posts() ) : ?>

			<?php if ( is_home() && ! is_front_page() ) : ?>
				<h1 class="entry-title"><?php single_post_title(); ?></h1>
			<?php endif; ?>

			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>

					<?php if ( has_post_thumbnail() ) : ?>
						<div class="entry-thumbnail">
							<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
								<?php the_post_thumbnail( 'shikkha-card', array( 'loading' => 'lazy' ) ); ?>
							</a>
						</div>
					<?php endif; ?>

					<h2 class="entry-title">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h2>

					<p class="entry-meta">
						<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>">
							<?php echo esc_html( get_the_date() ); ?>
						</time>
					</p>

					<div class="entry-summary">
						<?php the_excerpt(); ?>
					</div>
				</article>
				<?php
			endwhile;

			// Pagination: works for archives, search results and the blog index
			the_posts_pagination(
				array(
					'mid_size'  => 2,
					'prev_text' => esc_html__( 'Previous', 'shikkha-skeleton' ),
					'next_text' => esc_html__( 'Next', 'shikkha-skeleton' ),
				)
			);

		else :
			?>
			<p><?php esc_html_e( 'Nothing found.', 'shikkha-skeleton' ); ?></p>
			<?php
			get_search_form();
		endif;
		?>

	</div>
</main>

<?php wp_footer(); ?>
</body>
</html>
