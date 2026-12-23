<?php
/**
 * Single workspace: details, rates and the booking inquiry form.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$wr_ws = class_exists( 'WR_Workspaces' ) ? WR_Workspaces::get( get_the_ID() ) : null;
if ( ! $wr_ws ) {
	get_footer();
	return;
}

$wr_available = 'available' === $wr_ws['status'] && ! $wr_ws['archived'];
$wr_amenities = WR_Workspaces::AMENITIES;
$wr_gallery = array(
	array( $wr_ws['photo_url'], 'A view of ' . $wr_ws['name'], $wr_ws['photo_id'] ? (string) wp_get_attachment_image_url( $wr_ws['photo_id'], 'full' ) : '' ),
	array( wr_theme_img( 'space-office-a.jpg' ), 'A quiet place to focus' ),
	array( wr_theme_img( 'space-desk-d2.jpg' ), 'Shared workspace' ),
	array( wr_theme_img( 'space-team-room.jpg' ), 'Room to meet and collaborate' ),
);
?>

<div class="container page-top">
	<a class="back-link" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">← All workspaces</a>
</div>

<section class="section section--tight">
	<div class="container ws-detail">
		<div class="ws-detail__main">
			<section class="ws-gallery" aria-label="Workspace photos">
				<div class="ws-gallery__lead">
					<div>
						<p class="overline">A closer look</p>
						<h2 class="section-title">Find your way<br>into the work.</h2>
					</div>
					<span class="ws-gallery__count">01 <span>/</span> 04</span>
				</div>
				<div class="ws-gallery__grid">
					<?php foreach ( $wr_gallery as $wr_index => $wr_photo ) : ?>
						<figure class="ws-gallery__photo<?php echo 0 === $wr_index ? ' ws-gallery__photo--feature' : ''; ?>">
							<button class="ws-gallery__zoom" type="button" data-full-image="<?php echo esc_url( $wr_photo[2] ?? ( $wr_photo[0] ?: wr_theme_img( 'space-desk-d1.jpg' ) ) ); ?>" data-image-alt="<?php echo esc_attr( $wr_photo[1] ); ?>" aria-label="Preview full-size image: <?php echo esc_attr( $wr_photo[1] ); ?>">
								<img src="<?php echo esc_url( $wr_photo[0] ?: wr_theme_img( 'space-desk-d1.jpg' ) ); ?>" alt="<?php echo esc_attr( $wr_photo[1] ); ?>" <?php echo 0 === $wr_index ? 'fetchpriority="high"' : 'loading="lazy"'; ?> width="1200" height="800">
								<span class="ws-gallery__zoom-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m13-5v3a2 2 0 0 1-2 2h-3"/></svg></span>
							</button>
						</figure>
					<?php endforeach; ?>
				</div>
			</section>
			<dialog class="ws-image-preview" aria-label="Full-size workspace photo">
				<form method="dialog"><button class="ws-image-preview__close" aria-label="Close image preview">×</button></form>
				<img class="ws-image-preview__image" alt="">
			</dialog>

			<div class="ws-detail__head">
				<div class="ws-card__tags">
					<span class="chip"><?php echo esc_html( $wr_ws['type_label'] ); ?></span>
					<span class="chip">Up to <?php echo esc_html( $wr_ws['capacity'] ); ?> <?php echo esc_html( 1 === $wr_ws['capacity'] ? 'person' : 'people' ); ?></span>
				</div>
				<h1 class="page-title"><?php echo esc_html( $wr_ws['name'] ); ?></h1>
			</div>

			<?php if ( $wr_ws['description'] ) : ?>
				<div class="prose">
					<p><?php echo nl2br( esc_html( $wr_ws['description'] ) ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $wr_ws['amenities'] ) : ?>
				<div class="ws-detail__block">
					<h2 class="subhead">Amenities</h2>
					<ul class="pill-list">
						<?php foreach ( $wr_ws['amenities'] as $wr_key ) : ?>
							<li class="chip"><?php echo esc_html( $wr_amenities[ $wr_key ] ?? $wr_key ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>

		<aside class="ws-detail__side">
			<div class="card rate-card">
				<p class="overline">Rental rates</p>

				<?php if ( $wr_ws['day_rate'] > 0 ) : ?>
					<div class="rate-card__row">
						<span class="rate-card__label">Daily</span>
						<span class="rate-card__value"><?php echo esc_html( wr_money( $wr_ws['day_rate'] ) ); ?> <small>/ day</small></span>
					</div>
				<?php endif; ?>
				<?php if ( $wr_ws['month_rate'] > 0 ) : ?>
					<div class="rate-card__row">
						<span class="rate-card__label">Monthly</span>
						<span class="rate-card__value"><?php echo esc_html( wr_money( $wr_ws['month_rate'] ) ); ?> <small>/ month</small></span>
					</div>
				<?php endif; ?>

				<div class="rate-card__foot">
					<?php if ( $wr_available ) : ?>
						<a class="btn btn--primary btn--lg btn--block" href="#inquiry">Send a booking inquiry</a>
						<p class="small muted">No payment online. Staff confirm availability and the final rate first.</p>
					<?php else : ?>
						<p class="rate-status rate-status--<?php echo esc_attr( $wr_ws['status'] ); ?>">
							<span class="rate-status__dot" aria-hidden="true"></span>
							<span class="rate-status__text">
								<span class="rate-status__label"><?php echo esc_html( $wr_ws['status_label'] ); ?></span>
								<span class="rate-status__note">Not taking booking inquiries right now</span>
							</span>
						</p>
						<a class="btn btn--secondary btn--block" href="<?php echo esc_url( wr_theme_page_url( 'contact' ) ); ?>">Contact us</a>
					<?php endif; ?>
				</div>
			</div>
		</aside>
	</div>
</section>

<?php if ( $wr_available && class_exists( 'WR_Inquiry' ) ) : ?>
	<?php $wr_form = WR_Inquiry::render_form( $wr_ws['id'] ); ?>
	<?php if ( $wr_form ) : ?>
		<section class="section section--tight">
			<div class="container container--narrow">
				<?php echo $wr_form; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in WR_Inquiry::render_form(). ?>
			</div>
		</section>
	<?php endif; ?>
<?php endif; ?>

<?php get_footer(); ?>
