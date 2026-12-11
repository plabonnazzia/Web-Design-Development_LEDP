<?php
/**
 * Static page. Shortcodes in the content are ordinary here — that is how the
 * booking page and the contact page are built.
 *
 * @package Swad
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'page' ); ?>>
		<header class="page-hero page-hero--slim">
			<div class="wrap">
				<h1 class="page-hero__title"><?php the_title(); ?></h1>

				<?php if ( has_excerpt() ) : ?>
					<p class="page-hero__text"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</div>
		</header>

		<div class="wrap section">
			<div class="prose">
				<?php
				the_content();

				wp_link_pages(
					array(
						'before' => '<nav class="entry__pages" aria-label="' . esc_attr__( 'Page navigation', 'swad' ) . '">',
						'after'  => '</nav>',
					)
				);
				?>
			</div>

			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
