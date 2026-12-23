<?php
/**
 * Customer detail with booking history.
 *
 * @var array $customer
 * @var array $reservations
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

$total_value  = 0.0;
$active_count = 0;
$today        = wr_today();
foreach ( $reservations as $reservation ) {
	if ( in_array( $reservation['status'], array( 'approved', 'occupied', 'completed' ), true ) ) {
		$total_value += (float) $reservation['amount'];
	}
	if ( in_array( $reservation['status'], array( 'pending', 'approved', 'occupied' ), true ) && $reservation['end'] >= $today ) {
		$active_count++;
	}
}

WR_Admin::render_header( 'customers', $notice );
?>
<div class="wr-page-head">
	<div>
		<a class="wr-back" href="<?php echo esc_url( WR_Admin::url( 'wr-customers' ) ); ?>"><?php wr_the_icon( 'arrow-left', 14 ); ?> Customers</a>
		<h1 class="wr-page-title">
			<span class="wr-avatar wr-avatar--lg" aria-hidden="true"><?php echo esc_html( wr_initials( $customer['name'] ) ); ?></span>
			<?php echo esc_html( $customer['name'] ); ?>
			<?php if ( $customer['archived'] ) : ?>
				<?php wr_chip( 'archived', 'Archived' ); ?>
			<?php endif; ?>
		</h1>
		<p class="wr-page-sub">Customer since <?php echo esc_html( $customer['created'] ); ?></p>
	</div>
	<div class="wr-actions">
		<a class="wr-btn wr-btn--primary" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'new', 'customer_id' => $customer['id'] ) ) ); ?>">
			<?php wr_the_icon( 'plus', 16 ); ?>
			New reservation
		</a>
		<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'edit', 'id' => $customer['id'] ) ) ); ?>">Edit customer</a>
	</div>
</div>

<div class="wr-facts">
	<div class="wr-fact">
		<span class="wr-fact__label">Reservations</span>
		<span class="wr-fact__value"><?php echo esc_html( count( $reservations ) ); ?></span>
		<span class="wr-fact__meta"><?php echo esc_html( $active_count ); ?> active or upcoming</span>
	</div>
	<div class="wr-fact">
		<span class="wr-fact__label">Booked value</span>
		<span class="wr-fact__value"><?php echo esc_html( wr_money_short( $total_value ) ); ?></span>
		<span class="wr-fact__meta">Approved, occupied and completed</span>
	</div>
	<div class="wr-fact">
		<span class="wr-fact__label">Customer since</span>
		<span class="wr-fact__value wr-fact__value--sm"><?php echo esc_html( $customer['created'] ); ?></span>
		<span class="wr-fact__meta"><?php echo esc_html( $customer['archived'] ? 'Archived record' : 'Active record' ); ?></span>
	</div>
</div>

<div class="wr-grid-2 wr-grid-2--wide">
	<section class="wr-card wr-card--pad">
		<h2 class="wr-card__title">Contact details</h2>
		<dl class="wr-details">
			<div>
				<dt>Email</dt>
				<dd><a class="wr-link" href="mailto:<?php echo esc_attr( $customer['email'] ); ?>"><?php echo esc_html( $customer['email'] ); ?></a></dd>
			</div>
			<div>
				<dt>Phone</dt>
				<dd><?php echo esc_html( $customer['phone'] ?: '—' ); ?></dd>
			</div>
			<div>
				<dt>Company</dt>
				<dd><?php echo esc_html( $customer['company'] ?: '—' ); ?></dd>
			</div>
		</dl>
	</section>

	<section class="wr-card wr-card--pad">
		<h2 class="wr-card__title">Internal notes</h2>
		<p class="wr-notes"><?php echo $customer['notes'] ? nl2br( esc_html( $customer['notes'] ) ) : '—'; ?></p>
	</section>
</div>

<section class="wr-card" aria-labelledby="wr-history-title">
	<div class="wr-card__head">
		<h2 class="wr-card__title" id="wr-history-title">Booking history</h2>
		<span class="wr-muted"><?php echo esc_html( count( $reservations ) ); ?> <?php echo esc_html( 1 === count( $reservations ) ? 'reservation' : 'reservations' ); ?></span>
	</div>

	<?php if ( empty( $reservations ) ) : ?>
		<div class="wr-empty">
			<span class="wr-empty__icon"><?php wr_the_icon( 'calendar', 20 ); ?></span>
			<p>No reservations yet.</p>
			<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'new', 'customer_id' => $customer['id'] ) ) ); ?>">New reservation</a>
		</div>
	<?php else : ?>
		<div class="wr-table-wrap">
			<table class="wr-table wr-table--rows wr-table--stack">
				<thead>
					<tr>
						<th>Workspace</th>
						<th>Dates</th>
						<th>Rental</th>
						<th>Amount</th>
						<th>Status</th>
						<th class="wr-table__actions"><span class="screen-reader-text">Actions</span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $reservations as $reservation ) : ?>
						<tr>
							<td class="wr-strong"><?php echo esc_html( $reservation['workspace_name'] ); ?></td>
							<td class="wr-nowrap" data-label="Dates"><?php echo esc_html( wr_date_short( $reservation['start'] ) . ' – ' . wr_date_short( $reservation['end'] ) ); ?></td>
							<td data-label="Rental"><?php echo esc_html( $reservation['type_label'] ); ?></td>
							<td class="wr-nowrap wr-num" data-label="Amount"><?php echo esc_html( wr_money( $reservation['amount'] ) ); ?></td>
							<td data-label="Status"><?php wr_chip( $reservation['status'], $reservation['status_label'] ); ?></td>
							<td class="wr-table__actions">
								<a class="wr-btn wr-btn--sm wr-btn--ghost" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ) ); ?>">View</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
<?php WR_Admin::render_footer(); ?>
