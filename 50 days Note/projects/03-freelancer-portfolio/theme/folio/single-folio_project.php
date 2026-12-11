<?php
/**
 * A case study.
 *
 * The structure is deliberate: title, then the facts (client/role/year/skills),
 * then the cover, then the writing, then "next project". A reader deciding
 * whether to hire you wants the facts before the essay.
 *
 * @package Folio
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'project' ); ?>>
		<header class="project__head">
			<div class="wrap">
				<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'folio' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'folio' ); ?></a>
					<span aria-hidden="true">/</span>
					<?php // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it ?>
					<a href="<?php echo esc_url( get_post_type_archive_link( 'folio_project' ) ?: home_url( '/work/' ) ); ?>">
						<?php esc_html_e( 'Work', 'folio' ); ?>
					</a>
				</nav>

				<h1 class="project__title"><?php the_title(); ?></h1>

				<?php if ( has_excerpt() ) : ?>
					<p class="project__lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>

				<?php folio_project_facts( get_the_ID() ); ?>
			</div>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
			<div class="wrap">
				<figure class="project__cover">
					<?php the_post_thumbnail( 'folio-hero', array( 'fetchpriority' => 'high' ) ); ?>
				</figure>
			</div>
		<?php endif; ?>

		<div class="wrap project__body">
			<div class="prose">
				<?php
				the_content();

				wp_link_pages(
					array(
						'before' => '<nav class="entry__pages" aria-label="' . esc_attr__( 'Page navigation', 'folio' ) . '">',
						'after'  => '</nav>',
					)
				);
				?>
			</div>
		</div>
	</article>

	<?php
	// Next/previous inside the same post type.
	$folio_prev = get_previous_post();
	$folio_next = get_next_post();

	if ( $folio_prev || $folio_next ) :
		?>
		<nav class="project-nav" aria-label="<?php esc_attr_e( 'More projects', 'folio' ); ?>">
			<div class="wrap project-nav__inner">
				<?php if ( $folio_prev ) : ?>
					<a class="project-nav__link" href="<?php echo esc_url( get_permalink( $folio_prev ) ); ?>">
						<span class="project-nav__label"><?php esc_html_e( 'Previous project', 'folio' ); ?></span>
						<span class="project-nav__title"><?php echo esc_html( get_the_title( $folio_prev ) ); ?></span>
					</a>
				<?php endif; ?>

				<?php if ( $folio_next ) : ?>
					<a class="project-nav__link project-nav__link--next" href="<?php echo esc_url( get_permalink( $folio_next ) ); ?>">
						<span class="project-nav__label"><?php esc_html_e( 'Next project', 'folio' ); ?></span>
						<span class="project-nav__title"><?php echo esc_html( get_the_title( $folio_next ) ); ?></span>
					</a>
				<?php endif; ?>
			</div>
		</nav>
		<?php
	endif;
endwhile;

get_footer();
