<?php
/**
 * Add or edit a reservation.
 *
 * @var array|null $reservation
 * @var array|null $old         Raw POST values after a validation error.
 * @var array      $errors
 * @var array|null $notice
 * @var array      $customers   Active customers.
 * @var array      $workspaces  Active workspaces.
 */

defined( 'ABSPATH' ) || exit;

$is_new = ! $reservation;
$id     = $is_new ? 0 : $reservation['id'];

$get = static function ( $key, $default = '' ) use ( $old, $reservation ) {
	if ( $old ) {
		return $old[ $key ] ?? $default;
	}
	if ( $reservation ) {
		return $reservation[ $key ] ?? $default;
	}
	return $default;
};

$customer_id  = (int) $get( 'customer_id', isset( $_GET['customer_id'] ) ? absint( $_GET['customer_id'] ) : 0 );
$workspace_id = (int) $get( 'workspace_id', isset( $_GET['workspace_id'] ) ? absint( $_GET['workspace_id'] ) : 0 );
$rental_type  = (string) $get( 'rental_type', 'day' );
$start        = (string) $get( 'start', '' );
$end          = (string) $get( 'end', '' );
$amount       = $get( 'amount', '' );
if ( is_float( $amount ) ) {
	$amount = (string) $amount;
}
$status = (string) $get( 'status', 'pending' );
$notes  = (string) $get( 'notes', '' );

$cancel_url = $is_new
	? WR_Admin::url( 'wr-reservations' )
	: WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $id ) );

WR_Admin::render_header( 'reservations', $notice );
?>
<div class="wr-page-head">
	<div>
		<a class="wr-back" href="<?php echo esc_url( $cancel_url ); ?>"><?php wr_the_icon( 'arrow-left', 14 ); ?> <?php echo $is_new ? 'Reservations' : 'Reservation'; ?></a>
		<h1 class="wr-page-title"><?php echo $is_new ? 'New reservation' : 'Edit reservation #' . (int) $id; ?></h1>
		<?php if ( $is_new ) : ?>
			<p class="wr-page-sub">Pick a customer and workspace, then choose the dates. The amount is suggested from the workspace rate.</p>
		<?php endif; ?>
	</div>
</div>

<?php foreach ( $errors as $error ) : ?>
	<div class="wr-notice wr-notice--error" role="alert">
		<span class="wr-notice__icon" aria-hidden="true"><?php wr_the_icon( 'alert', 16 ); ?></span>
		<span><?php echo esc_html( $error ); ?></span>
	</div>
<?php endforeach; ?>

<?php if ( empty( $customers ) || empty( $workspaces ) ) : ?>
	<section class="wr-card wr-empty">
		<span class="wr-empty__icon"><?php wr_the_icon( 'calendar', 20 ); ?></span>
		<p>You need at least one active workspace and one active customer before creating a reservation.</p>
		<p class="wr-muted">
			<?php if ( empty( $workspaces ) ) : ?>
				<a class="wr-link" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', array( 'action' => 'new' ) ) ); ?>">Add a workspace</a>
			<?php endif; ?>
			<?php if ( empty( $customers ) ) : ?>
				&nbsp;<a class="wr-link" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'new' ) ) ); ?>">Add a customer</a>
			<?php endif; ?>
		</p>
	</section>
	<?php
	WR_Admin::render_footer();
	return;
	?>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( $is_new ? WR_Admin::url( 'wr-reservations', array( 'action' => 'new' ) ) : WR_Admin::url( 'wr-reservations', array( 'action' => 'edit', 'id' => $id ) ) ); ?>" class="wr-form-layout" data-reservation-form>
	<?php wp_nonce_field( 'wr_save_reservation' ); ?>
	<input type="hidden" name="wr_action" value="save_reservation">

	<div class="wr-form-main">
		<section class="wr-card wr-card--pad">
			<h2 class="wr-card__title">Booking</h2>

			<div class="wr-field-row">
				<div class="wr-field">
					<label for="wr-customer">Customer</label>
					<select class="wr-input" id="wr-customer" name="customer_id" required>
						<option value="">Select a customer…</option>
						<?php foreach ( $customers as $customer ) : ?>
							<option value="<?php echo esc_attr( $customer['id'] ); ?>" <?php selected( $customer_id, $customer['id'] ); ?>><?php echo esc_html( $customer['name'] . ' — ' . $customer['email'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="wr-field">
					<label for="wr-workspace">Workspace</label>
					<select class="wr-input" id="wr-workspace" name="workspace_id" required>
						<option value="">Select a workspace…</option>
						<?php foreach ( $workspaces as $workspace ) : ?>
							<option value="<?php echo esc_attr( $workspace['id'] ); ?>" <?php selected( $workspace_id, $workspace['id'] ); ?>><?php echo esc_html( $workspace['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="wr-hint" id="wr-rate-hint" aria-live="polite"></p>
				</div>
			</div>

			<div class="wr-field-row">
				<div class="wr-field">
					<label for="wr-type">Rental type</label>
					<select class="wr-input" id="wr-type" name="rental_type">
						<?php foreach ( WR_Reservations::TYPES as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $rental_type, $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="wr-field">
					<label for="wr-amount">Quoted amount (<?php echo esc_html( wr_currency() ); ?>)</label>
					<input class="wr-input" type="number" id="wr-amount" name="amount" min="0" step="0.01" value="<?php echo esc_attr( $amount ); ?>" placeholder="Auto-calculated">
					<p class="wr-hint">Suggested from the workspace rate. Leave as is or type your own quote.</p>
				</div>
			</div>

			<div class="wr-field-row">
				<div class="wr-field">
					<label for="wr-start">Start date</label>
					<input class="wr-input" type="date" id="wr-start" name="start" value="<?php echo esc_attr( $start ); ?>" required>
				</div>
				<div class="wr-field">
					<label for="wr-end">End date</label>
					<input class="wr-input" type="date" id="wr-end" name="end" value="<?php echo esc_attr( $end ); ?>" required>
				</div>
			</div>

			<div class="wr-field">
				<label for="wr-notes">Notes <span class="wr-optional">(optional)</span></label>
				<textarea class="wr-input" id="wr-notes" name="notes" rows="4" placeholder="Inquiry message, special requests, payment notes…"><?php echo esc_textarea( $notes ); ?></textarea>
			</div>
		</section>
	</div>

	<div class="wr-form-side">
		<section class="wr-card wr-card--pad">
			<h2 class="wr-card__title">Status</h2>
			<div class="wr-field">
				<label for="wr-status">Reservation status</label>
				<select class="wr-input" id="wr-status" name="status">
					<?php foreach ( WR_Reservations::STATUSES as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="wr-hint">Pending, Approved and Occupied hold the dates for this workspace. Rejected and Cancelled release them. Completed keeps history without holding future dates.</p>
			</div>
		</section>
	</div>

	<div class="wr-form-actions">
		<button type="submit" class="wr-btn wr-btn--primary"><?php echo $is_new ? 'Create reservation' : 'Save changes'; ?></button>
		<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( $cancel_url ); ?>">Cancel</a>
	</div>
</form>
<?php WR_Admin::render_footer(); ?>
