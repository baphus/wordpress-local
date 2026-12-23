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
?>

<div class="container page-top">
	<a class="back-link" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">← All workspaces</a>
</div>

<section class="section section--tight">
	<div class="container ws-detail">
		<div class="ws-detail__main">
			<div class="ws-detail__media">
				<?php if ( $wr_ws['photo_url'] ) : ?>
					<img src="<?php echo esc_url( $wr_ws['photo_url'] ); ?>" alt="<?php echo esc_attr( $wr_ws['name'] ); ?>">
				<?php else : ?>
					<span class="ws-card__placeholder ws-card__placeholder--large">
						<span class="ws-card__monogram"><?php echo esc_html( mb_substr( $wr_ws['name'], 0, 1 ) ); ?></span>
						<span class="ws-card__kind"><?php echo esc_html( $wr_ws['type_label'] ); ?></span>
					</span>
				<?php endif; ?>
			</div>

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

				<?php if ( $wr_available ) : ?>
					<a class="btn btn--primary btn--lg btn--block" href="#inquiry">Send a booking inquiry</a>
					<p class="small muted">No payment online. Staff confirm availability and the final rate first.</p>
				<?php else : ?>
					<p class="unavailable-note">
						<?php wr_chip( $wr_ws['status'], $wr_ws['status_label'] ); ?>
						This workspace isn't accepting booking inquiries right now.
					</p>
					<a class="btn btn--secondary btn--block" href="<?php echo esc_url( wr_theme_page_url( 'contact' ) ); ?>">Contact us</a>
				<?php endif; ?>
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
