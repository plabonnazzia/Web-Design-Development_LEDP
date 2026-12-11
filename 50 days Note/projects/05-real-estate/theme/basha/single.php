<?php
/**
 * Single post.
 *
 * @package Basha
 */

get_header();
?>

<div class="wrap layout section">
	<div class="layout__main">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
				<header class="entry__head">
					<p class="entry__meta"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
					<h1 class="entry__title"><?php the_title(); ?></h1>
				</header>

				<div class="prose"><?php the_content(); ?></div>

				<footer class="entry__foot">
					<?php the_tags( '<ul class="tag-list"><li>', '</li><li>', '</li></ul>' ); ?>
				</footer>
			</article>

			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
		endwhile;
		?>
	</div>

	<?php get_sidebar(); ?>
</div>

<?php
get_footer();
