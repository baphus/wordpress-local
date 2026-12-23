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

WR_Admin::render_header( 'customers', $notice );
?>
<div class="wr-page-head">
	<div>
		<p class="wr-overline">People</p>
		<h1 class="wr-page-title">Customers</h1>
		<p class="wr-page-sub">Everyone who has sent an inquiry or been added by staff. Customers don't log in.</p>
	</div>
	<div class="wr-actions">
		<a class="wr-btn wr-btn--primary" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'new' ) ) ); ?>">Add customer</a>
	</div>
</div>

<nav class="wr-tabs" aria-label="Customer filters">
	<a class="wr-tab<?php echo $show_archived ? '' : ' is-active'; ?>" href="<?php echo esc_url( WR_Admin::url( 'wr-customers' ) ); ?>">Active <span><?php echo esc_html( count( $active ) ); ?></span></a>
	<a class="wr-tab<?php echo $show_archived ? ' is-active' : ''; ?>" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'archived' => 1 ) ) ); ?>">Archived <span><?php echo esc_html( count( $archived ) ); ?></span></a>
</nav>

<section class="wr-card">
	<?php if ( empty( $customers ) ) : ?>
		<div class="wr-empty">
			<p><?php echo $show_archived ? 'No archived customers.' : 'No customers yet.'; ?></p>
			<?php if ( ! $show_archived ) : ?>
				<p class="wr-muted">Customers are added automatically when someone sends a booking inquiry, or you can add one here.</p>
				<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'new' ) ) ); ?>">Add customer</a>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="wr-table-wrap">
			<table class="wr-table">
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
						<?php $history = WR_Reservations::for_customer( $customer['id'] ); ?>
						<tr>
							<td>
								<a class="wr-strong wr-table__title" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'view', 'id' => $customer['id'] ) ) ); ?>"><?php echo esc_html( $customer['name'] ); ?></a>
								<span class="wr-sub"><?php echo esc_html( $customer['email'] ); ?></span>
							</td>
							<td><?php echo esc_html( $customer['phone'] ?: '—' ); ?></td>
							<td><?php echo esc_html( $customer['company'] ?: '—' ); ?></td>
							<td><?php echo esc_html( count( $history ) ); ?></td>
							<td class="wr-table__actions">
								<a class="wr-btn wr-btn--sm wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'view', 'id' => $customer['id'] ) ) ); ?>">View</a>
								<a class="wr-btn wr-btn--sm wr-btn--ghost" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'edit', 'id' => $customer['id'] ) ) ); ?>">Edit</a>
								<?php if ( ! $customer['archived'] ) : ?>
									<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-customers' ) ); ?>">
										<?php wp_nonce_field( 'wr_item_action' ); ?>
										<input type="hidden" name="wr_action" value="archive_customer">
										<input type="hidden" name="id" value="<?php echo esc_attr( $customer['id'] ); ?>">
										<button type="submit" class="wr-btn wr-btn--sm wr-btn--ghost">Archive</button>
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
