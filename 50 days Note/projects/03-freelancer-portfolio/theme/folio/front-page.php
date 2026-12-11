<?php
/**
 * Front page: a typographic intro, featured work, skills, and the enquiry form.
 *
 * The whole page is one scroll — a portfolio does not need five pages, and a
 * freelancer's visitor wants "can this person do my job?" answered in one
 * screen and "how do I contact them" answered in one click.
 *
 * @package Folio
 */

get_header();
?>

<section class="hero">
	<div class="wrap">
		<?php folio_availability_badge(); ?>

		<h1 class="hero__title">
			<?php echo esc_html( get_theme_mod( 'folio_hero_title', get_bloginfo( 'name' ) ) ); ?>
			<span class="hero__accent">.</span>
		</h1>

		<p class="hero__lede">
			<?php
			echo esc_html(
				get_theme_mod(
					'folio_hero_text',
					__( 'I build WordPress themes and plugins: the kind that a client can run without calling me every week. Twenty case studies below, each with what broke and what I fixed.', 'folio' )
				)
			);
			?>
		</p>

		<p class="hero__actions">
			<a class="btn btn--accent" href="#work"><?php esc_html_e( 'See the work', 'folio' ); ?></a>
			<a class="btn btn--ghost" href="#contact"><?php esc_html_e( 'Start a project', 'folio' ); ?></a>
		</p>
	</div>
</section>

<?php if ( shortcode_exists( 'folio_grid' ) ) : ?>
	<section class="section" id="work" aria-labelledby="work-title">
		<div class="wrap">
			<header class="section__head">
				<p class="eyebrow"><?php esc_html_e( 'Selected work', 'folio' ); ?></p>
				<h2 class="section__title" id="work-title"><?php esc_html_e( 'Case studies', 'folio' ); ?></h2>
				<p class="section__text">
					<?php esc_html_e( 'Filter by skill. Every card is a real page with the brief, the build and the mistakes.', 'folio' ); ?>
				</p>
			</header>

			<?php echo do_shortcode( '[folio_grid count="9" columns="3"]' ); ?>

			<p class="section__more">
				<?php // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- the left side is a variable or array key, so the long form would only repeat it ?>
				<a class="link-arrow" href="<?php echo esc_url( get_post_type_archive_link( 'folio_project' ) ?: home_url( '/work/' ) ); ?>">
					<?php esc_html_e( 'All projects', 'folio' ); ?>
				</a>
			</p>
		</div>
	</section>
<?php endif; ?>

<?php if ( shortcode_exists( 'folio_skills' ) ) : ?>
	<section class="section section--edge" aria-labelledby="skills-title">
		<div class="wrap skills-block">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'What I do', 'folio' ); ?></p>
				<h2 class="section__title" id="skills-title"><?php esc_html_e( 'Skills', 'folio' ); ?></h2>
				<p class="section__text">
					<?php esc_html_e( 'Six disciplines, each with the projects that prove it. The number is how many case studies use that skill.', 'folio' ); ?>
				</p>
			</div>

			<div class="skills-block__list">
				<?php echo do_shortcode( '[folio_skills]' ); ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( shortcode_exists( 'folio_contact' ) ) : ?>
	<section class="section" aria-labelledby="contact-title">
		<div class="wrap contact-block">
			<div class="contact-block__intro">
				<p class="eyebrow"><?php esc_html_e( 'Contact', 'folio' ); ?></p>
				<h2 class="section__title" id="contact-title"><?php esc_html_e( 'Tell me what you are building', 'folio' ); ?></h2>
				<p class="section__text">
					<?php esc_html_e( 'A paragraph is enough: the problem, the deadline, and anything already built. I reply within two working days.', 'folio' ); ?>
				</p>

				<p class="contact-block__direct">
					<?php esc_html_e( 'Prefer email?', 'folio' ); ?>
					<a href="mailto:<?php echo esc_attr( get_theme_mod( 'folio_email', 'demo@example.com' ) ); ?>">
						<?php echo esc_html( get_theme_mod( 'folio_email', 'demo@example.com' ) ); ?>
					</a>
				</p>
			</div>

			<div class="contact-block__form">
				<?php echo do_shortcode( '[folio_contact title=""]' ); ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
// Latest writing, if there is any.
$folio_posts = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => 2,
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
	)
);

if ( $folio_posts->have_posts() ) :
	?>
	<section class="section section--edge" aria-labelledby="notes-title">
		<div class="wrap">
			<header class="section__head">
				<p class="eyebrow"><?php esc_html_e( 'Writing', 'folio' ); ?></p>
				<h2 class="section__title" id="notes-title"><?php esc_html_e( 'Notes', 'folio' ); ?></h2>
			</header>

			<div class="card-grid card-grid--two">
				<?php
				while ( $folio_posts->have_posts() ) :
					$folio_posts->the_post();
					get_template_part( 'template-parts/content', 'card' );
				endwhile;
				?>
			</div>
		</div>
	</section>
	<?php
	wp_reset_postdata();
endif;
?>

<?php
get_footer();
