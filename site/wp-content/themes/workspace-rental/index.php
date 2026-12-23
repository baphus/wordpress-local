<?php
/**
 * Fallback template for archives not covered by a more specific template
 * (categories, tags, dates, authors). Post types with their own templates —
 * workspaces, the blog index, single articles — never reach this file.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$wr_heading = is_home() && ! is_front_page() ? single_post_title( '', false ) : get_bloginfo( 'name' );
?>

<div class="container page-top">
	<p class="overline"><?php echo esc_html( wp_strip_all_tags( get_the_archive_title() ) ); ?></p>
	<h1 class="page-title"><?php echo esc_html( $wr_heading ); ?></h1>
</div>

<section class="section section--tight">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="post-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/post-card', null, array( 'post' => get_post() ) );
				endwhile;
				?>
			</div>

			<?php
			the_posts_pagination(
				array(
					'mid_size'  => 1,
					'prev_text' => '← Newer',
					'next_text' => 'Older →',
					'class'     => 'pagination',
				)
			);
			?>
		<?php else : ?>
			<div class="empty-panel">
				<h2 class="subhead">Nothing here yet</h2>
				<p class="muted">Try the workspaces page to see what's available to rent, or read the blog for tips.</p>
				<a class="btn btn--secondary" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Browse workspaces</a>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php get_footer(); ?>
