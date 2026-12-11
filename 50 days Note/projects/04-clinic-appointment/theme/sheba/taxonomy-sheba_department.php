<?php
/**
 * A single department: its description and the doctors who sit in it.
 *
 * @package Sheba
 */

get_header();

$sheba_term = get_queried_object();
$sheba_slug = ( $sheba_term instanceof WP_Term ) ? $sheba_term->slug : '';
?>

<header class="page-hero">
	<div class="wrap">
		<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'sheba' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'sheba' ); ?></a>
			<span aria-hidden="true">/</span>
			<?php // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it ?>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'sheba_doctor' ) ?: home_url( '/doctors/' ) ); ?>">
				<?php esc_html_e( 'Doctors', 'sheba' ); ?>
			</a>
		</nav>

		<p class="eyebrow"><?php esc_html_e( 'Department', 'sheba' ); ?></p>
		<h1 class="page-hero__title"><?php single_term_title(); ?></h1>

		<?php if ( $sheba_term instanceof WP_Term && '' !== $sheba_term->description ) : ?>
			<div class="page-hero__text"><?php echo wp_kses_post( wpautop( $sheba_term->description ) ); ?></div>
		<?php endif; ?>
	</div>
</header>

<div class="wrap section">
	<?php
	if ( shortcode_exists( 'sheba_doctors' ) ) {
		echo do_shortcode( '[sheba_doctors department="' . esc_attr( $sheba_slug ) . '" count="24" columns="3"]' );
	} elseif ( have_posts() ) {
		echo '<div class="card-grid">';
		while ( have_posts() ) {
			the_post();
			get_template_part( 'template-parts/content', 'sheba_doctor' === get_post_type() ? 'doctor' : 'card' );
		}
		echo '</div>';
		sheba_pagination();
	} else {
		get_template_part( 'template-parts/content', 'none' );
	}
	?>
</div>

<?php
get_footer();
