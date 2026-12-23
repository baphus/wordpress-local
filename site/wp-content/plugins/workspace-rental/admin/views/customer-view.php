<?php
/**
 * Customer detail with booking history.
 *
 * @var array $customer
 * @var array $reservations
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

WR_Admin::render_header( 'customers', $notice );
?>
<div class="wr-page-head">
	<div>
		<a class="wr-back" href="<?php echo esc_url( WR_Admin::url( 'wr-customers' ) ); ?>">← Customers</a>
		<h1 class="wr-page-title">
			<?php echo esc_html( $customer['name'] ); ?>
			<?php if ( $customer['archived'] ) : ?>
				<?php wr_chip( 'archived', 'Archived' ); ?>
			<?php endif; ?>
		</h1>
		<p class="wr-page-sub">Customer since <?php echo esc_html( $customer['created'] ); ?></p>
	</div>
	<div class="wr-actions">
		<a class="wr-btn wr-btn--primary" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'new', 'customer_id' => $customer['id'] ) ) ); ?>">New reservation</a>
		<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'edit', 'id' => $customer['id'] ) ) ); ?>">Edit customer</a>
	</div>
</div>

<div class="wr-grid-2">
	<section class="wr-card wr-card--pad">
		<h2 class="wr-card__title">Contact details</h2>
		<dl class="wr-details">
			<div><dt>Email</dt><dd><a class="wr-link" href="mailto:<?php echo esc_attr( $customer['email'] ); ?>"><?php echo esc_html( $customer['email'] ); ?></a></dd></div>
			<div><dt>Phone</dt><dd><?php echo esc_html( $customer['phone'] ?: '—' ); ?></dd></div>
			<div><dt>Company</dt><dd><?php echo esc_html( $customer['company'] ?: '—' ); ?></dd></div>
		</dl>
	</section>

	<section class="wr-card wr-card--pad">
		<h2 class="wr-card__title">Internal notes</h2>
		<p class="wr-notes"><?php echo $customer['notes'] ? nl2br( esc_html( $customer['notes'] ) ) : '—'; ?></p>
	</section>
</div>

<section class="wr-card">
	<div class="wr-card__head">
		<h2 class="wr-card__title">Booking history</h2>
		<span class="wr-muted"><?php echo esc_html( count( $reservations ) ); ?> <?php echo esc_html( 1 === count( $reservations ) ? 'reservation' : 'reservations' ); ?></span>
	</div>

	<?php if ( empty( $reservations ) ) : ?>
		<div class="wr-empty">
			<p>No reservations yet.</p>
		</div>
	<?php else : ?>
		<div class="wr-table-wrap">
			<table class="wr-table">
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
							<td class="wr-nowrap"><?php echo esc_html( wr_date( $reservation['start'] ) . ' → ' . wr_date( $reservation['end'] ) ); ?></td>
							<td><?php echo esc_html( $reservation['type_label'] ); ?></td>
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
