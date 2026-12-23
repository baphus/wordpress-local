<?php
/**
 * Add or edit a customer.
 *
 * @var array|null $customer
 * @var array|null $old
 * @var array      $errors
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

$is_new = ! $customer;
$id     = $is_new ? 0 : $customer['id'];

$val = static function ( $key ) use ( $old, $customer ) {
	if ( $old ) {
		return $old[ $key ] ?? '';
	}
	return $customer[ $key ] ?? '';
};

$cancel_url = $is_new
	? WR_Admin::url( 'wr-customers' )
	: WR_Admin::url( 'wr-customers', array( 'action' => 'view', 'id' => $id ) );

WR_Admin::render_header( 'customers', $notice );
?>
<div class="wr-page-head">
	<div>
		<a class="wr-back" href="<?php echo esc_url( $cancel_url ); ?>">← <?php echo $is_new ? 'Customers' : 'Customer'; ?></a>
		<h1 class="wr-page-title"><?php echo $is_new ? 'Add customer' : 'Edit customer'; ?></h1>
	</div>
</div>

<?php foreach ( $errors as $error ) : ?>
	<div class="wr-notice wr-notice--error" role="alert"><?php echo esc_html( $error ); ?></div>
<?php endforeach; ?>

<form method="post" action="<?php echo esc_url( $is_new ? WR_Admin::url( 'wr-customers', array( 'action' => 'new' ) ) : WR_Admin::url( 'wr-customers', array( 'action' => 'edit', 'id' => $id ) ) ); ?>" class="wr-form-layout">
	<?php wp_nonce_field( 'wr_save_customer' ); ?>
	<input type="hidden" name="wr_action" value="save_customer">

	<div class="wr-form-main">
		<section class="wr-card wr-card--pad">
			<h2 class="wr-card__title">Contact details</h2>

			<div class="wr-field-row">
				<div class="wr-field">
					<label for="wr-cust-name">Full name</label>
					<input class="wr-input" type="text" id="wr-cust-name" name="name" value="<?php echo esc_attr( $val( 'name' ) ); ?>" required>
				</div>
				<div class="wr-field">
					<label for="wr-cust-company">Company <span class="wr-optional">(optional)</span></label>
					<input class="wr-input" type="text" id="wr-cust-company" name="company" value="<?php echo esc_attr( $val( 'company' ) ); ?>">
				</div>
			</div>

			<div class="wr-field-row">
				<div class="wr-field">
					<label for="wr-cust-email">Email</label>
					<input class="wr-input" type="email" id="wr-cust-email" name="email" value="<?php echo esc_attr( $val( 'email' ) ); ?>" required>
					<p class="wr-hint">Inquiries with this email are linked to this customer.</p>
				</div>
				<div class="wr-field">
					<label for="wr-cust-phone">Phone</label>
					<input class="wr-input" type="text" id="wr-cust-phone" name="phone" value="<?php echo esc_attr( $val( 'phone' ) ); ?>">
				</div>
			</div>

			<div class="wr-field">
				<label for="wr-cust-notes">Notes <span class="wr-optional">(internal only)</span></label>
				<textarea class="wr-input" id="wr-cust-notes" name="notes" rows="4"><?php echo esc_textarea( $val( 'notes' ) ); ?></textarea>
			</div>
		</section>
	</div>

	<div class="wr-form-side">
		<section class="wr-card wr-card--pad">
			<h2 class="wr-card__title">Save</h2>
			<p class="wr-hint">Customers with reservations can be archived but not deleted, so booking history stays intact.</p>
		</section>
	</div>

	<div class="wr-form-actions">
		<button type="submit" class="wr-btn wr-btn--primary"><?php echo $is_new ? 'Create customer' : 'Save changes'; ?></button>
		<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( $cancel_url ); ?>">Cancel</a>
	</div>
</form>
<?php WR_Admin::render_footer(); ?>
