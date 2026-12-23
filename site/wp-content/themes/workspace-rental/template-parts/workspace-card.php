<?php
/**
 * Workspace card used on the landing page and the workspaces archive.
 *
 * @var array $args { @type array $workspace Workspace array from WR_Workspaces::get(). }
 */

defined( 'ABSPATH' ) || exit;

$workspace = $args['workspace'] ?? null;
if ( ! $workspace ) {
	return;
}

$wr_amenity_labels = WR_Workspaces::AMENITIES;
$wr_amenity_keys   = array_slice( $workspace['amenities'], 0, 3 );
?>
<article class="card ws-card">
	<a class="ws-card__media" href="<?php echo esc_url( $workspace['url'] ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( $workspace['photo_url'] ) : ?>
			<img src="<?php echo esc_url( $workspace['photo_url'] ); ?>" alt="" loading="lazy">
		<?php else : ?>
			<span class="ws-card__placeholder">
				<span class="ws-card__monogram"><?php echo esc_html( mb_substr( $workspace['name'], 0, 1 ) ); ?></span>
				<span class="ws-card__kind"><?php echo esc_html( $workspace['type_label'] ); ?></span>
			</span>
		<?php endif; ?>
	</a>

	<div class="ws-card__body">
		<div class="ws-card__tags">
			<span class="chip"><?php echo esc_html( $workspace['type_label'] ); ?></span>
			<?php if ( 'available' !== $workspace['status'] ) : ?>
				<?php wr_chip( $workspace['status'], $workspace['status_label'] ); ?>
			<?php endif; ?>
		</div>

		<h3 class="ws-card__title"><a href="<?php echo esc_url( $workspace['url'] ); ?>"><?php echo esc_html( $workspace['name'] ); ?></a></h3>
		<p class="ws-card__meta">Up to <?php echo esc_html( $workspace['capacity'] ); ?> <?php echo esc_html( 1 === $workspace['capacity'] ? 'person' : 'people' ); ?></p>
		<p class="ws-card__rates"><?php echo esc_html( wr_theme_rates_text( $workspace ) ); ?></p>

		<?php if ( $wr_amenity_keys ) : ?>
			<ul class="ws-card__amenities">
				<?php foreach ( $wr_amenity_keys as $wr_key ) : ?>
					<li><?php echo esc_html( $wr_amenity_labels[ $wr_key ] ?? $wr_key ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<a class="card-link" href="<?php echo esc_url( $workspace['url'] ); ?>">View workspace <span aria-hidden="true">→</span></a>
	</div>
</article>
