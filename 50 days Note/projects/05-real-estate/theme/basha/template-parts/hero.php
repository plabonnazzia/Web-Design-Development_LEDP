<?php
/**
 * Reusable page hero.
 *
 * @package Basha
 */

$basha_eyebrow = $args['eyebrow'] ?? '';
$basha_title   = $args['title'] ?? '';
$basha_text    = $args['text'] ?? '';
?>
<header class="page-hero">
	<div class="wrap">
		<?php if ( '' !== $basha_eyebrow ) : ?>
			<p class="eyebrow"><?php echo esc_html( $basha_eyebrow ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $basha_title ) : ?>
			<h1 class="page-hero__title"><?php echo esc_html( $basha_title ); ?></h1>
		<?php endif; ?>
		<?php if ( '' !== $basha_text ) : ?>
			<p class="page-hero__text"><?php echo esc_html( $basha_text ); ?></p>
		<?php endif; ?>
	</div>
</header>
