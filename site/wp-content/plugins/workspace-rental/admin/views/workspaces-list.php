<?php
/**
 * Workspaces list (active or archived).
 *
 * @var array $workspaces
 * @var array $active
 * @var array $archived
 * @var bool $show_archived
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

WR_Admin::render_header( 'workspaces', $notice );
?>
<div class="wr-page-head">
	<div>
		<p class="wr-overline">Inventory</p>
		<h1 class="wr-page-title">Workspaces</h1>
		<p class="wr-page-sub">Each workspace is one rentable unit: an office, a desk, or anything else you rent out.</p>
	</div>
	<div class="wr-actions">
		<a class="wr-btn wr-btn--primary" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', array( 'action' => 'new' ) ) ); ?>">Add workspace</a>
	</div>
</div>

<nav class="wr-tabs" aria-label="Workspace filters">
	<a class="wr-tab<?php echo $show_archived ? '' : ' is-active'; ?>" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces' ) ); ?>">Active <span><?php echo esc_html( count( $active ) ); ?></span></a>
	<a class="wr-tab<?php echo $show_archived ? ' is-active' : ''; ?>" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', array( 'archived' => 1 ) ) ); ?>">Archived <span><?php echo esc_html( count( $archived ) ); ?></span></a>
</nav>

<section class="wr-card">
	<?php if ( empty( $workspaces ) ) : ?>
		<div class="wr-empty">
			<p><?php echo $show_archived ? 'No archived workspaces.' : 'No workspaces yet.'; ?></p>
			<?php if ( ! $show_archived ) : ?>
				<p class="wr-muted">Add your first workspace to start accepting booking inquiries.</p>
				<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', array( 'action' => 'new' ) ) ); ?>">Add workspace</a>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="wr-table-wrap">
			<table class="wr-table">
				<thead>
					<tr>
						<th>Workspace</th>
						<th>Capacity</th>
						<th>Rates</th>
						<th>Status</th>
						<th class="wr-table__actions"><span class="screen-reader-text">Actions</span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $workspaces as $workspace ) : ?>
						<tr>
							<td>
								<a class="wr-strong wr-table__title" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', array( 'action' => 'edit', 'id' => $workspace['id'] ) ) ); ?>"><?php echo esc_html( $workspace['name'] ); ?></a>
								<span class="wr-sub"><?php echo esc_html( $workspace['type_label'] ); ?></span>
							</td>
							<td><?php echo esc_html( $workspace['capacity'] ); ?> <?php echo esc_html( 1 === $workspace['capacity'] ? 'person' : 'people' ); ?></td>
							<td>
								<?php if ( $workspace['day_rate'] > 0 ) : ?>
									<span class="wr-rate"><?php echo esc_html( wr_money( $workspace['day_rate'] ) . ' / day' ); ?></span>
								<?php endif; ?>
								<?php if ( $workspace['month_rate'] > 0 ) : ?>
									<span class="wr-rate"><?php echo esc_html( wr_money( $workspace['month_rate'] ) . ' / month' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( $workspace['archived'] ) : ?>
									<?php wr_chip( 'archived', 'Archived' ); ?>
								<?php else : ?>
									<?php wr_chip( $workspace['status'], $workspace['status_label'] ); ?>
								<?php endif; ?>
							</td>
							<td class="wr-table__actions">
								<a class="wr-btn wr-btn--sm wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', array( 'action' => 'edit', 'id' => $workspace['id'] ) ) ); ?>">Edit</a>
								<?php if ( ! $workspace['archived'] ) : ?>
									<a class="wr-btn wr-btn--sm wr-btn--ghost" href="<?php echo esc_url( $workspace['url'] ); ?>" target="_blank" rel="noopener">View ↗</a>
									<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-workspaces' ) ); ?>">
										<?php wp_nonce_field( 'wr_item_action' ); ?>
										<input type="hidden" name="wr_action" value="archive_workspace">
										<input type="hidden" name="id" value="<?php echo esc_attr( $workspace['id'] ); ?>">
										<button type="submit" class="wr-btn wr-btn--sm wr-btn--ghost">Archive</button>
									</form>
								<?php else : ?>
									<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', array( 'archived' => 1 ) ) ); ?>">
										<?php wp_nonce_field( 'wr_item_action' ); ?>
										<input type="hidden" name="wr_action" value="restore_workspace">
										<input type="hidden" name="id" value="<?php echo esc_attr( $workspace['id'] ); ?>">
										<button type="submit" class="wr-btn wr-btn--sm wr-btn--ghost">Restore</button>
									</form>
								<?php endif; ?>
								<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', $show_archived ? array( 'archived' => 1 ) : array() ) ); ?>">
									<?php wp_nonce_field( 'wr_item_action' ); ?>
									<input type="hidden" name="wr_action" value="delete_workspace">
									<input type="hidden" name="id" value="<?php echo esc_attr( $workspace['id'] ); ?>">
									<button type="submit" class="wr-btn wr-btn--sm wr-btn--danger" data-confirm="Delete this workspace permanently? This cannot be undone.">Delete</button>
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
