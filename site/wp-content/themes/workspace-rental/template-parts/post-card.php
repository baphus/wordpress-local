<?php
/**
 * Article card used on the Blog page and the fallback loop.
 *
 * @var array $args { @type WP_Post $post Optional; defaults to the current post. }
 */

defined( 'ABSPATH' ) || exit;

$wr_post = $args['post'] ?? get_post();
if ( ! $wr_post instanceof WP_Post ) {
	return;
}

$wr_cats = get_the_category( $wr_post->ID );
$wr_img  = has_post_thumbnail( $wr_post ) ? get_the_post_thumbnail_url( $wr_post, 'large' ) : '';
$wr_ts   = get_post_timestamp( $wr_post );
?>
<article class="post-card">
	<a class="post-card__media" href="<?php echo esc_url( get_permalink( $wr_post ) ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( $wr_img ) : ?>
			<img src="<?php echo esc_url( $wr_img ); ?>" alt="" width="900" height="600" loading="lazy">
		<?php else : ?>
			<span class="post-card__placeholder">
				<span class="post-card__monogram"><?php echo esc_html( mb_substr( $wr_post->post_title, 0, 1 ) ); ?></span>
			</span>
		<?php endif; ?>
	</a>

	<div class="post-card__body">
		<p class="post-card__meta">
			<time datetime="<?php echo esc_attr( get_the_date( 'c', $wr_post ) ); ?>"><?php echo esc_html( get_the_date( 'M j, Y', $wr_post ) ); ?></time>
			<?php foreach ( $wr_cats as $wr_cat ) : ?>
				<a class="post-card__cat" href="<?php echo esc_url( get_category_link( $wr_cat ) ); ?>"><?php echo esc_html( $wr_cat->name ); ?></a>
			<?php endforeach; ?>
		</p>

		<h2 class="post-card__title"><a href="<?php echo esc_url( get_permalink( $wr_post ) ); ?>"><?php echo esc_html( get_the_title( $wr_post ) ); ?></a></h2>
		<p class="post-card__excerpt"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt( $wr_post ) ) ); ?></p>

		<a class="card-link" href="<?php echo esc_url( get_permalink( $wr_post ) ); ?>">Read article <span aria-hidden="true">→</span></a>
	</div>
</article>
