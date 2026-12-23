<?php
/**
 * Workspaces archive: /workspaces/
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<div class="container page-top">
	<p class="overline">Workspaces</p>
	<h1 class="page-title">Find your workspace</h1>
	<p class="page-lead">Every space below is one specific office or desk. Pick one, check its rates, and send a booking inquiry for the dates you need.</p>
</div>

<section class="section section--tight">
	<div class="container">
		<?php if ( have_posts() && class_exists( 'WR_Workspaces' ) ) : ?>
			<div class="grid-3">
				<?php
				while ( have_posts() ) :
					the_post();
					$wr_ws = WR_Workspaces::get( get_the_ID() );
					if ( $wr_ws ) {
						get_template_part( 'template-parts/workspace-card', null, array( 'workspace' => $wr_ws ) );
					}
				endwhile;
				?>
			</div>
		<?php else : ?>
			<div class="empty-panel">
				<h2 class="subhead">No workspaces listed yet</h2>
				<p class="muted">New offices and desks are added regularly. Tell us what you're looking for and we'll let you know when something opens up.</p>
				<a class="btn btn--secondary" href="<?php echo esc_url( wr_theme_page_url( 'contact' ) ); ?>">Get in touch</a>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php get_footer(); ?>
