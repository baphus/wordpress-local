<?php
/**
 * Dashboard: counts and recent bookings.
 *
 * @var array $workspace_stats
 * @var array $reservation_stats
 * @var array $recent
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

WR_Admin::render_header( 'dashboard', $notice );
?>
<div class="wr-page-head">
	<div>
		<p class="wr-overline">Overview</p>
		<h1 class="wr-page-title">Dashboard</h1>
		<p class="wr-page-sub">A quick look at your workspaces and bookings.</p>
	</div>
	<div class="wr-actions">
		<a class="wr-btn wr-btn--primary" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'new' ) ) ); ?>">New reservation</a>
	</div>
</div>

<div class="wr-stats">
	<div class="wr-card wr-stat">
		<span class="wr-stat__label">Total workspaces</span>
		<span class="wr-stat__value"><?php echo esc_html( $workspace_stats['total'] ); ?></span>
		<span class="wr-stat__meta">Active listings</span>
	</div>
	<div class="wr-card wr-stat">
		<span class="wr-stat__label">Available</span>
		<span class="wr-stat__value"><?php echo esc_html( $workspace_stats['available'] ); ?></span>
		<span class="wr-stat__meta">Ready to rent</span>
	</div>
	<div class="wr-card wr-stat">
		<span class="wr-stat__label">Occupied</span>
		<span class="wr-stat__value"><?php echo esc_html( $workspace_stats['occupied'] ); ?></span>
		<span class="wr-stat__meta">Currently rented</span>
	</div>
	<div class="wr-card wr-stat">
		<span class="wr-stat__label">Pending reservations</span>
		<span class="wr-stat__value"><?php echo esc_html( $reservation_stats['pending'] ); ?></span>
		<span class="wr-stat__meta">Waiting for approval</span>
	</div>
</div>

<section class="wr-card">
	<div class="wr-card__head">
		<h2 class="wr-card__title">Recent bookings</h2>
		<a class="wr-link" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations' ) ); ?>">View all</a>
	</div>

	<?php if ( empty( $recent ) ) : ?>
		<div class="wr-empty">
			<p>No reservations yet.</p>
			<p class="wr-muted">Booking inquiries from the public site and reservations you add will show up here.</p>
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
					<?php foreach ( $recent as $reservation ) : ?>
						<tr>
							<td class="wr-strong"><?php echo esc_html( $reservation['customer_name'] ); ?></td>
							<td><?php echo esc_html( $reservation['workspace_name'] ); ?></td>
							<td class="wr-nowrap"><?php echo esc_html( wr_date( $reservation['start'] ) . ' → ' . wr_date( $reservation['end'] ) ); ?></td>
							<td class="wr-nowrap"><?php echo esc_html( wr_money( $reservation['amount'] ) ); ?></td>
							<td><?php wr_chip( $reservation['status'], $reservation['status_label'] ); ?></td>
							<td class="wr-table__actions">
								<a class="wr-link" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ) ); ?>">View</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
<?php WR_Admin::render_footer(); ?>
