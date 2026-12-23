<?php
/**
 * Blog index: the page set as Settings → Reading → Posts page (the old Rates page).
 * Lists published WordPress posts with title, date, category chips and excerpt.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<div class="container page-top">
	<p class="overline">Blog</p>
	<h1 class="page-title"><?php echo esc_html( single_post_title( '', false ) ); ?></h1>
	<p class="page-lead">News, tips and guides from the WorksPhase team.</p>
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
				<h2 class="subhead">No articles yet</h2>
				<p class="muted">New posts will appear here as soon as they're published from the WordPress dashboard.</p>
				<a class="btn btn--secondary" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Browse workspaces</a>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php get_footer(); ?>
