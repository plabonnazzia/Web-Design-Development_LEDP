<?php
/**
 * Small reusable page hero for template use.
 *
 * @package Sheba
 */

$sheba_eyebrow = isset( $args['eyebrow'] ) ? $args['eyebrow'] : '';
$sheba_title   = isset( $args['title'] ) ? $args['title'] : '';
$sheba_text    = isset( $args['text'] ) ? $args['text'] : '';
?>
<header class="page-hero">
	<div class="wrap">
		<?php if ( '' !== $sheba_eyebrow ) : ?>
			<p class="eyebrow"><?php echo esc_html( $sheba_eyebrow ); ?></p>
		<?php endif; ?>

		<?php if ( '' !== $sheba_title ) : ?>
			<h1 class="page-hero__title"><?php echo esc_html( $sheba_title ); ?></h1>
		<?php endif; ?>

		<?php if ( '' !== $sheba_text ) : ?>
			<p class="page-hero__text"><?php echo esc_html( $sheba_text ); ?></p>
		<?php endif; ?>
	</div>
</header>
