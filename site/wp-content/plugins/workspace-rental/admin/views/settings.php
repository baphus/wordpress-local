<?php
/**
 * Settings: currency symbol (administrators only).
 *
 * @var string $currency
 * @var array $errors
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

WR_Admin::render_header( 'settings', $notice );
?>
<div class="wr-page-head">
	<div>
		<p class="wr-overline">Configuration</p>
		<h1 class="wr-page-title">Settings</h1>
		<p class="wr-page-sub">Small site-wide options for the rental business.</p>
	</div>
</div>

<?php foreach ( $errors as $error ) : ?>
	<div class="wr-notice wr-notice--error" role="alert">
		<span class="wr-notice__icon" aria-hidden="true"><?php wr_the_icon( 'alert', 16 ); ?></span>
		<span><?php echo esc_html( $error ); ?></span>
	</div>
<?php endforeach; ?>

<form method="post" action="<?php echo esc_url( WR_Admin::url( 'wr-settings' ) ); ?>" class="wr-form-layout">
	<?php wp_nonce_field( 'wr_save_settings' ); ?>
	<input type="hidden" name="wr_action" value="save_settings">

	<div class="wr-form-main">
		<section class="wr-card wr-card--pad">
			<h2 class="wr-card__title">Currency</h2>
			<div class="wr-field">
				<label for="wr-currency">Currency symbol or code</label>
				<input class="wr-input wr-input--short" type="text" id="wr-currency" name="currency" value="<?php echo esc_attr( $currency ); ?>" maxlength="5" required>
				<p class="wr-hint">Shown before every amount on the public site and in the dashboard. For example: ₱, $, €, or PHP. Payment is handled outside the site — this only affects labels.</p>
			</div>
		</section>
	</div>

	<div class="wr-form-side">
		<section class="wr-card wr-card--pad">
			<h2 class="wr-card__title">Preview</h2>
			<dl class="wr-details">
				<div>
					<dt>Daily rate</dt>
					<dd><?php echo esc_html( wr_money( 1500 ) . ' / day' ); ?></dd>
				</div>
				<div>
					<dt>Monthly rate</dt>
					<dd><?php echo esc_html( wr_money( 25000 ) . ' / month' ); ?></dd>
				</div>
				<div>
					<dt>Booking total</dt>
					<dd><?php echo esc_html( wr_money( 4500 ) ); ?></dd>
				</div>
			</dl>
			<p class="wr-hint" style="margin-top: 16px">The sample amounts use the currently saved currency.</p>
		</section>
	</div>

	<div class="wr-form-actions">
		<button type="submit" class="wr-btn wr-btn--primary">Save settings</button>
	</div>
</form>
<?php WR_Admin::render_footer(); ?>
