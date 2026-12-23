<?php
/**
 * Reservations list with status filter tabs and quick approve/reject actions.
 *
 * @var array $reservations
 * @var array $counts
 * @var string $status
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

WR_Admin::render_header( 'reservations', $notice );
?>
<div class="wr-page-head">
	<div>
		<p class="wr-overline">Bookings</p>
		<h1 class="wr-page-title">Reservations</h1>
		<p class="wr-page-sub">Approve or reject inquiries, then move reservations through Occupied and Completed as rentals start and end.</p>
	</div>
	<div class="wr-actions">
		<a class="wr-btn wr-btn--primary" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'new' ) ) ); ?>">New reservation</a>
	</div>
</div>

<nav class="wr-tabs" aria-label="Reservation status filter">
	<a class="wr-tab<?php echo '' === $status ? ' is-active' : ''; ?>" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations' ) ); ?>">All <span><?php echo esc_html( $counts['all'] ); ?></span></a>
	<?php foreach ( WR_Reservations::STATUSES as $key => $label ) : ?>
		<a class="wr-tab<?php echo $status === $key ? ' is-active' : ''; ?>" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'status' => $key ) ) ); ?>"><?php echo esc_html( $label ); ?> <span><?php echo esc_html( $counts[ $key ] ); ?></span></a>
	<?php endforeach; ?>
</nav>

<section class="wr-card">
	<?php if ( empty( $reservations ) ) : ?>
		<div class="wr-empty">
			<p><?php echo $status ? 'No reservations with this status.' : 'No reservations yet.'; ?></p>
			<?php if ( ! $status ) : ?>
				<p class="wr-muted">Booking inquiries from the public site arrive here as Pending.</p>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="wr-table-wrap">
			<table class="wr-table">
				<thead>
					<tr>
						<th>Customer</th>
						<th>Workspace</th>
						<th>Dates</th>
						<th>Amount</th>
						<th>Status</th>
						<th class="wr-table__actions"><span class="screen-reader-text">Actions</span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $reservations as $reservation ) : ?>
						<tr>
							<td>
								<a class="wr-strong wr-table__title" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ) ); ?>"><?php echo esc_html( $reservation['customer_name'] ); ?></a>
								<span class="wr-sub"><?php echo esc_html( $reservation['type_label'] ); ?></span>
							</td>
							<td><?php echo esc_html( $reservation['workspace_name'] ); ?></td>
							<td class="wr-nowrap">
								<?php echo esc_html( wr_date( $reservation['start'] ) . ' → ' . wr_date( $reservation['end'] ) ); ?>
							</td>
							<td class="wr-nowrap"><?php echo esc_html( wr_money( $reservation['amount'] ) ); ?></td>
							<td><?php wr_chip( $reservation['status'], $reservation['status_label'] ); ?></td>
							<td class="wr-table__actions">
								<?php if ( 'pending' === $reservation['status'] ) : ?>
									<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-reservations', $status ? array( 'status' => $status ) : array() ) ); ?>">
										<?php wp_nonce_field( 'wr_item_action' ); ?>
										<input type="hidden" name="wr_action" value="approve_reservation">
										<input type="hidden" name="id" value="<?php echo esc_attr( $reservation['id'] ); ?>">
										<input type="hidden" name="wr_filter" value="<?php echo esc_attr( $status ); ?>">
										<button type="submit" class="wr-btn wr-btn--sm wr-btn--secondary">Approve</button>
									</form>
									<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-reservations', $status ? array( 'status' => $status ) : array() ) ); ?>">
										<?php wp_nonce_field( 'wr_item_action' ); ?>
										<input type="hidden" name="wr_action" value="reject_reservation">
										<input type="hidden" name="id" value="<?php echo esc_attr( $reservation['id'] ); ?>">
										<input type="hidden" name="wr_filter" value="<?php echo esc_attr( $status ); ?>">
										<button type="submit" class="wr-btn wr-btn--sm wr-btn--ghost">Reject</button>
									</form>
								<?php endif; ?>
								<a class="wr-btn wr-btn--sm wr-btn--ghost" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ) ); ?>">View</a>
								<a class="wr-btn wr-btn--sm wr-btn--ghost" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'edit', 'id' => $reservation['id'] ) ) ); ?>">Edit</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
<?php WR_Admin::render_footer(); ?>
