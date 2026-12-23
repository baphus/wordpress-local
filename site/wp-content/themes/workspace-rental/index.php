<?php
/**
 * Fallback template for any view without a more specific template.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<div class="container page-top">
	<p class="overline"><?php echo esc_html( is_home() && ! is_front_page() ? single_post_title( '', false ) : get_bloginfo( 'name' ) ); ?></p>
	<h1 class="page-title"><?php echo esc_html( is_home() && ! is_front_page() ? single_post_title( '', false ) : get_bloginfo( 'name' ) ); ?></h1>
</div>

<section class="section section--tight">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="stack">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article class="card card--pad">
						<h2 class="subhead"><a class="plain-link" href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<div class="prose muted"><?php the_excerpt(); ?></div>
					</article>
					<?php
				endwhile;
				?>
			</div>
		<?php else : ?>
			<div class="empty-panel">
				<h2 class="subhead">Nothing here yet</h2>
				<p class="muted">Try the workspaces page to see what's available to rent.</p>
				<a class="btn btn--secondary" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Browse workspaces</a>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php get_footer(); ?>
