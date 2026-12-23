<?php
/**
 * Not found.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<section class="section">
	<div class="container container--narrow">
		<div class="empty-panel">
			<p class="overline">404</p>
			<h1 class="page-title">Page not found</h1>
			<p class="page-lead">The page you're looking for has moved or no longer exists. Try browsing the workspaces instead.</p>
			<a class="btn btn--primary btn--lg" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Browse workspaces</a>
		</div>
	</div>
</section>

<?php get_footer(); ?>
