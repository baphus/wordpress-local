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

$is_pending = 'pending' === $reservation['status'];
$workspace  = WR_Workspaces::get( $reservation['workspace_id'] );
$customer   = WR_Customers::get( $reservation['customer_id'] );

WR_Admin::render_header( 'reservations', $notice );
?>
<div class="wr-page-head">
	<div>
		<a class="wr-back" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations' ) ); ?>"><?php wr_the_icon( 'arrow-left', 14 ); ?> Reservations</a>
		<h1 class="wr-page-title">
			Reservation #<?php echo esc_html( $reservation['id'] ); ?>
			<?php wr_chip( $reservation['status'], $reservation['status_label'] ); ?>
		</h1>
		<p class="wr-page-sub">Created <?php echo esc_html( $reservation['created'] ); ?></p>
	</div>
	<div class="wr-actions">
		<?php if ( $is_pending ) : ?>
			<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ) ); ?>">
				<?php wp_nonce_field( 'wr_item_action' ); ?>
				<input type="hidden" name="wr_action" value="approve_reservation">
				<input type="hidden" name="id" value="<?php echo esc_attr( $reservation['id'] ); ?>">
				<button type="submit" class="wr-btn wr-btn--primary"><?php wr_the_icon( 'check', 16 ); ?> Approve</button>
			</form>
			<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ) ); ?>">
				<?php wp_nonce_field( 'wr_item_action' ); ?>
				<input type="hidden" name="wr_action" value="reject_reservation">
				<input type="hidden" name="id" value="<?php echo esc_attr( $reservation['id'] ); ?>">
				<button type="submit" class="wr-btn wr-btn--secondary" data-confirm="Reject this reservation request? The dates are released.">Reject</button>
			</form>
		<?php endif; ?>
		<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'edit', 'id' => $reservation['id'] ) ) ); ?>">Edit reservation</a>
	</div>
</div>

<div class="wr-facts">
	<div class="wr-fact">
		<span class="wr-fact__label">Quoted amount</span>
		<span class="wr-fact__value"><?php echo esc_html( wr_money( $reservation['amount'] ) ); ?></span>
		<span class="wr-fact__meta"><?php echo esc_html( $unit_label ); ?> at the workspace rate</span>
	</div>
	<div class="wr-fact">
		<span class="wr-fact__label">Dates</span>
		<span class="wr-fact__value wr-fact__value--sm"><?php echo esc_html( wr_date_short( $reservation['start'] ) . ' – ' . wr_date_short( $reservation['end'] ) ); ?></span>
		<span class="wr-fact__meta"><?php echo esc_html( $reservation['type_label'] . ' rental' ); ?></span>
	</div>
	<div class="wr-fact">
		<span class="wr-fact__label">Status</span>
		<span class="wr-fact__value wr-fact__value--sm"><?php echo esc_html( $reservation['status_label'] ); ?></span>
		<span class="wr-fact__meta">
			<?php
			if ( in_array( $reservation['status'], WR_Reservations::BLOCKING, true ) ) {
				echo esc_html( 'Holds the dates for this workspace' );
			} else {
				echo esc_html( 'Does not hold the dates' );
			}
			?>
		</span>
	</div>
</div>

<div class="wr-grid-2 wr-grid-2--wide">
	<section class="wr-card wr-card--pad">
		<h2 class="wr-card__title">Booking details</h2>
		<dl class="wr-details">
			<div>
				<dt>Customer</dt>
				<dd>
					<a class="wr-link" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'view', 'id' => $reservation['customer_id'] ) ) ); ?>"><?php echo esc_html( $reservation['customer_name'] ); ?></a>
					<?php if ( $customer && $customer['email'] ) : ?>
						<span class="wr-sub"><?php echo esc_html( $customer['email'] ); ?><?php echo $customer['phone'] ? ' · ' . esc_html( $customer['phone'] ) : ''; ?></span>
					<?php endif; ?>
				</dd>
			</div>
			<div>
				<dt>Workspace</dt>
				<dd>
					<a class="wr-link" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', array( 'action' => 'edit', 'id' => $reservation['workspace_id'] ) ) ); ?>"><?php echo esc_html( $reservation['workspace_name'] ); ?></a>
					<?php if ( $workspace ) : ?>
						<span class="wr-sub"><?php echo esc_html( $workspace['type_label'] . ' · ' . $workspace['capacity'] . ' ' . ( 1 === (int) $workspace['capacity'] ? 'person' : 'people' ) ); ?></span>
					<?php endif; ?>
				</dd>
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

<?php if ( $is_pending ) : ?>
	<div class="wr-notice" role="note">
		<span class="wr-notice__icon" aria-hidden="true"><?php wr_the_icon( 'info', 16 ); ?></span>
		<span>Approving re-checks the workspace for overlapping Pending, Approved or Occupied reservations. Rejecting releases the dates.</span>
	</div>
<?php endif; ?>
<?php WR_Admin::render_footer(); ?>
