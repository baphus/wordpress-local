<?php
/**
 * Default page template (About and other editor-managed pages).
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article class="container page-top container--reading">
		<p class="overline"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
		<h1 class="page-title"><?php the_title(); ?></h1>
		<div class="prose prose--page">
			<?php the_content(); ?>
		</div>
	</article>

	<section class="section section--tight">
		<div class="container">
			<div class="cta-band">
				<div>
					<p class="overline overline--light">Workspaces</p>
					<h2 class="cta-band__title">See what's available</h2>
					<p class="cta-band__text">Browse our offices and desks, or send us a message with what you need.</p>
				</div>
				<a class="btn btn--primary btn--lg" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Browse workspaces</a>
			</div>
		</div>
	</section>
	<?php
endwhile;

get_footer();
