<?php
/**
 * A post, in a list.
 *
 * @package Kajkhoj_Starter
 */

?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry-card' ); ?>>
	<h2 class="entry-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
	<p class="entry-card__meta"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
	<p class="entry-card__snippet"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 30 ) ); ?></p>
</article>
