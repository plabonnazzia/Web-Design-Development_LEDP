<?php
/**
 * 404 — day 45.
 *
 * A helpful navigation page. The HTTP status stays 404: never redirect missing
 * URLs to the homepage (it hides broken links from you and from search engines).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main id="main" class="site-main" role="main">
	<div class="container">
		<div class="row justify-content-center">
			<div class="col-lg-8 text-center">

				<p class="display-1 fw-bold" aria-hidden="true">404</p>
				<h1 class="page-title">
					<?php esc_html_e( 'That page is not here', 'shikkha' ); ?>
				</h1>
				<p>
					<?php esc_html_e( 'The link may be old, or the page may have been renamed. Try a search, or start from the menu above.', 'shikkha' ); ?>
				</p>

				<div class="mx-auto my-4" style="max-width: 420px;">
					<?php get_search_form(); ?>
				</div>

				<p class="mb-4">
					<a class="btn btn-outline-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">
						<?php esc_html_e( 'Back to the homepage', 'shikkha' ); ?>
					</a>
				</p>

				<?php
				// Recent notices give a lost visitor somewhere useful to go
				$shikkha_recent = new WP_Query(
					array(
						'post_type'      => 'post',
						'posts_per_page' => 3,
						'no_found_rows'  => true,
					)
				);

				if ( $shikkha_recent->have_posts() ) :
					?>
					<h2 class="h5 mt-5"><?php esc_html_e( 'Recent posts', 'shikkha' ); ?></h2>
					<ul class="list-unstyled">
						<?php
						while ( $shikkha_recent->have_posts() ) :
							$shikkha_recent->the_post();
							?>
							<li class="mb-2">
								<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</li>
						<?php endwhile; ?>
					</ul>
					<?php
				endif;

				wp_reset_postdata();
				?>
			</div>
		</div>
	</div>
</main>

<?php
get_footer();
