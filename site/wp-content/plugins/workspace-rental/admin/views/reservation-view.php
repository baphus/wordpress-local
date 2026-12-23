<?php
/**
 * Reservation detail with approve/reject actions for pending requests.
 *
 * @var array $reservation
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

$units      = (int) $reservation['units'];
$unit_label = 'day' === $reservation['rental_type']
	? $units . ' ' . ( 1 === $units ? 'day' : 'days' )
	: $units . ' ' . ( 1 === $units ? 'month' : 'months' );

WR_Admin::render_header( 'reservations', $notice );
?>
<div class="wr-page-head">
	<div>
		<a class="wr-back" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations' ) ); ?>">← Reservations</a>
		<h1 class="wr-page-title">Reservation #<?php echo esc_html( $reservation['id'] ); ?> <?php wr_chip( $reservation['status'], $reservation['status_label'] ); ?></h1>
		<p class="wr-page-sub">Created <?php echo esc_html( $reservation['created'] ); ?></p>
	</div>
	<div class="wr-actions">
		<?php if ( 'pending' === $reservation['status'] ) : ?>
			<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ) ); ?>">
				<?php wp_nonce_field( 'wr_item_action' ); ?>
				<input type="hidden" name="wr_action" value="approve_reservation">
				<input type="hidden" name="id" value="<?php echo esc_attr( $reservation['id'] ); ?>">
				<button type="submit" class="wr-btn wr-btn--primary">Approve</button>
			</form>
			<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ) ); ?>">
				<?php wp_nonce_field( 'wr_item_action' ); ?>
				<input type="hidden" name="wr_action" value="reject_reservation">
				<input type="hidden" name="id" value="<?php echo esc_attr( $reservation['id'] ); ?>">
				<button type="submit" class="wr-btn wr-btn--secondary">Reject</button>
			</form>
		<?php endif; ?>
		<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'edit', 'id' => $reservation['id'] ) ) ); ?>">Edit reservation</a>
	</div>
</div>

<div class="wr-grid-2">
	<section class="wr-card wr-card--pad">
		<h2 class="wr-card__title">Booking details</h2>
		<dl class="wr-details">
			<div>
				<dt>Customer</dt>
				<dd><a class="wr-link" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'view', 'id' => $reservation['customer_id'] ) ) ); ?>"><?php echo esc_html( $reservation['customer_name'] ); ?></a></dd>
			</div>
			<div>
				<dt>Workspace</dt>
				<dd><a class="wr-link" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', array( 'action' => 'edit', 'id' => $reservation['workspace_id'] ) ) ); ?>"><?php echo esc_html( $reservation['workspace_name'] ); ?></a></dd>
			</div>
			<div>
				<dt>Rental</dt>
				<dd><?php echo esc_html( $reservation['type_label'] . ' · ' . $unit_label ); ?></dd>
			</div>
			<div>
				<dt>Dates</dt>
				<dd><?php echo esc_html( wr_date( $reservation['start'] ) . ' → ' . wr_date( $reservation['end'] ) ); ?></dd>
			</div>
			<div>
				<dt>Quoted amount</dt>
				<dd class="wr-strong"><?php echo esc_html( wr_money( $reservation['amount'] ) ); ?></dd>
			</div>
		</dl>
	</section>

	<section class="wr-card wr-card--pad">
		<h2 class="wr-card__title">Notes</h2>
		<p class="wr-notes"><?php echo $reservation['notes'] ? nl2br( esc_html( $reservation['notes'] ) ) : '—'; ?></p>
	</section>
</div>

<?php if ( 'pending' === $reservation['status'] ) : ?>
	<p class="wr-hint wr-hint--block">Approving re-checks the workspace for overlapping Pending, Approved or Occupied reservations. Rejecting releases the dates.</p>
<?php endif; ?>
<?php WR_Admin::render_footer(); ?>
