<?php
/**
 * Customers list (active or archived).
 *
 * @var array $customers
 * @var array $active
 * @var array $archived
 * @var bool $show_archived
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

// One pass over reservations gives every customer's history count and last booking.
$history_count = array();
$history_last  = array();
foreach ( WR_Reservations::query() as $reservation ) {
	$cid = (int) $reservation['customer_id'];
	$history_count[ $cid ] = ( $history_count[ $cid ] ?? 0 ) + 1;
	if ( ! isset( $history_last[ $cid ] ) || $reservation['start'] > $history_last[ $cid ] ) {
		$history_last[ $cid ] = $reservation['start'];
	}
}

WR_Admin::render_header( 'customers', $notice );
?>
<div class="wr-page-head">
	<div>
		<p class="wr-overline">People</p>
		<h1 class="wr-page-title">Customers</h1>
		<p class="wr-page-sub">Everyone who has sent an inquiry or been added by staff. Customers don't log in.</p>
	</div>
	<div class="wr-actions">
		<a class="wr-btn wr-btn--primary" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'new' ) ) ); ?>">
			<?php wr_the_icon( 'plus', 16 ); ?>
			Add customer
		</a>
	</div>
</div>

<nav class="wr-tabs" aria-label="Customer filters">
	<a class="wr-tab<?php echo $show_archived ? '' : ' is-active'; ?>" href="<?php echo esc_url( WR_Admin::url( 'wr-customers' ) ); ?>">Active <span><?php echo esc_html( count( $active ) ); ?></span></a>
	<a class="wr-tab<?php echo $show_archived ? ' is-active' : ''; ?>" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'archived' => 1 ) ) ); ?>">Archived <span><?php echo esc_html( count( $archived ) ); ?></span></a>
</nav>

<section class="wr-card">
	<?php if ( empty( $customers ) ) : ?>
		<div class="wr-empty">
			<span class="wr-empty__icon"><?php wr_the_icon( 'users', 20 ); ?></span>
			<p><?php echo $show_archived ? 'No archived customers.' : 'No customers yet.'; ?></p>
			<?php if ( ! $show_archived ) : ?>
				<p class="wr-muted">Customers are added automatically when someone sends a booking inquiry, or you can add one here.</p>
				<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'new' ) ) ); ?>">Add customer</a>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="wr-table-wrap">
			<table class="wr-table wr-table--rows wr-table--stack">
				<thead>
					<tr>
						<th>Customer</th>
						<th>Phone</th>
						<th>Company</th>
						<th>Reservations</th>
						<th class="wr-table__actions"><span class="screen-reader-text">Actions</span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $customers as $customer ) : ?>
						<?php
						$count = (int) ( $history_count[ $customer['id'] ] ?? 0 );
						$last  = $history_last[ $customer['id'] ] ?? '';
						?>
						<tr>
							<td>
								<div class="wr-table__person">
									<span class="wr-avatar" aria-hidden="true"><?php echo esc_html( wr_initials( $customer['name'] ) ); ?></span>
									<span class="wr-table__person-text">
										<a class="wr-table__title" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'view', 'id' => $customer['id'] ) ) ); ?>"><?php echo esc_html( $customer['name'] ); ?></a>
										<span class="wr-sub"><?php echo esc_html( $customer['email'] ); ?></span>
									</span>
								</div>
							</td>
							<td class="wr-nowrap" data-label="Phone"><?php echo esc_html( $customer['phone'] ?: '—' ); ?></td>
							<td data-label="Company"><?php echo esc_html( $customer['company'] ?: '—' ); ?></td>
							<td data-label="Reservations">
								<span class="wr-strong wr-num"><?php echo esc_html( $count ); ?></span>
								<?php if ( $last ) : ?>
									<span class="wr-sub">Last <?php echo esc_html( wr_date_short( $last ) ); ?></span>
								<?php else : ?>
									<span class="wr-sub">No bookings</span>
								<?php endif; ?>
							</td>
							<td class="wr-table__actions">
								<a class="wr-btn wr-btn--sm wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'view', 'id' => $customer['id'] ) ) ); ?>">View</a>
								<a class="wr-btn wr-btn--sm wr-btn--ghost" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'edit', 'id' => $customer['id'] ) ) ); ?>">Edit</a>
								<?php if ( ! $customer['archived'] ) : ?>
									<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-customers' ) ); ?>">
										<?php wp_nonce_field( 'wr_item_action' ); ?>
										<input type="hidden" name="wr_action" value="archive_customer">
										<input type="hidden" name="id" value="<?php echo esc_attr( $customer['id'] ); ?>">
										<button type="submit" class="wr-btn wr-btn--sm wr-btn--ghost" data-confirm="Archive this customer? Their booking history is kept.">Archive</button>
									</form>
								<?php else : ?>
									<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'archived' => 1 ) ) ); ?>">
										<?php wp_nonce_field( 'wr_item_action' ); ?>
										<input type="hidden" name="wr_action" value="restore_customer">
										<input type="hidden" name="id" value="<?php echo esc_attr( $customer['id'] ); ?>">
										<button type="submit" class="wr-btn wr-btn--sm wr-btn--ghost">Restore</button>
									</form>
								<?php endif; ?>
								<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-customers', $show_archived ? array( 'archived' => 1 ) : array() ) ); ?>">
									<?php wp_nonce_field( 'wr_item_action' ); ?>
									<input type="hidden" name="wr_action" value="delete_customer">
									<input type="hidden" name="id" value="<?php echo esc_attr( $customer['id'] ); ?>">
									<button type="submit" class="wr-btn wr-btn--sm wr-btn--danger" data-confirm="Delete this customer permanently? This cannot be undone.">Delete</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
<?php WR_Admin::render_footer(); ?>
