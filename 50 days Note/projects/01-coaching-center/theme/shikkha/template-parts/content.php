<?php
/**
 * One content card, used by index/archive/search.
 *
 * @package Shikkha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shikkha_type = get_post_type();
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'card post-card mb-4' ); ?>>

	<?php if ( has_post_thumbnail() ) : ?>
		<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true" class="post-card-thumb">
			<?php
			the_post_thumbnail(
				'shikkha-card',
				array(
					'class'   => 'card-img-top',
					'loading' => 'lazy',
				)
			);
			?>
		</a>
	<?php endif; ?>

	<div class="card-body">

		<?php if ( 'shikkha_notice' === $shikkha_type ) : ?>
			<p class="notice-meta mb-1">
				<?php
				shikkha_new_badge( (int) get_the_ID() );
				shikkha_pinned_marker( (int) get_the_ID() );
				?>
			</p>
		<?php endif; ?>

		<h2 class="entry-title h5">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h2>

		<?php shikkha_entry_meta(); ?>

		<?php if ( 'shikkha_course' === $shikkha_type ) : ?>
			<?php shikkha_course_facts( (int) get_the_ID() ); ?>
		<?php endif; ?>

		<div class="entry-summary">
			<?php the_excerpt(); ?>
		</div>

		<?php shikkha_read_more(); ?>
	</div>
</article>
