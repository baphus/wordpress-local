<?php
/**
 * Single article: title, date, category chips, featured image and content.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$wr_cats = get_the_category();
	$wr_has  = has_post_thumbnail();
	?>
	<article class="container page-top container--reading article">
		<a class="back-link" href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ? get_permalink( get_option( 'page_for_posts' ) ) : home_url( '/' ) ); ?>">← All articles</a>

		<p class="post-card__meta article__meta">
			<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'M j, Y' ) ); ?></time>
			<?php foreach ( $wr_cats as $wr_cat ) : ?>
				<a class="post-card__cat" href="<?php echo esc_url( get_category_link( $wr_cat ) ); ?>"><?php echo esc_html( $wr_cat->name ); ?></a>
			<?php endforeach; ?>
		</p>

		<h1 class="page-title article__title"><?php the_title(); ?></h1>

		<?php if ( $wr_has ) : ?>
			<figure class="article__media">
				<?php the_post_thumbnail( 'large', array( 'loading' => 'eager' ) ); ?>
			</figure>
		<?php endif; ?>

		<div class="prose prose--page">
			<?php the_content(); ?>
		</div>

		<?php if ( $wr_cats ) : ?>
			<div class="article__footer">
				<p class="post-card__meta">
					<?php foreach ( $wr_cats as $wr_cat ) : ?>
						<a class="post-card__cat" href="<?php echo esc_url( get_category_link( $wr_cat ) ); ?>"><?php echo esc_html( $wr_cat->name ); ?></a>
					<?php endforeach; ?>
				</p>
			</div>
		<?php endif; ?>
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
