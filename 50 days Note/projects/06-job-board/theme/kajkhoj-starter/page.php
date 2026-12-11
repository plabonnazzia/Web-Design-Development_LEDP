<?php
/**
 * Page.
 *
 * @package Kajkhoj_Starter
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'page' ); ?>>
		<header class="page-hero">
			<div class="wrap">
				<h1 class="page-hero__title"><?php the_title(); ?></h1>
			</div>
		</header>

		<div class="wrap section">
			<div class="prose"><?php the_content(); ?></div>
		</div>
	</article>
	<?php
endwhile;

get_footer();
