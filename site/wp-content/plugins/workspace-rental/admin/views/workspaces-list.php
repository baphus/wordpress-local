<?php
/**
 * Workspaces list: Filament-style table with a search box, quick-filter pills,
 * a Filters popover, sortable headings and pagination.
 *
 * @var array  $workspaces Rows on the current page.
 * @var array  $active     All active workspaces (for the pill counts).
 * @var array  $archived   All archived workspaces (for the pill counts).
 * @var array  $counts     Counts by status from WR_Workspaces::count_by_status().
 * @var bool   $show_archived True when the Archived pill is on.
 * @var array  $pagination Page model from WR_Table::paginate().
 * @var int    $total      Rows matching the search and filters.
 * @var array  $state      Table state from WR_Table::state().
 * @var array  $table_base Query args kept on links (page, pill, filters).
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

WR_Admin::render_header( 'workspaces', $notice );
?>
<div class="wr-page-head">
	<div>
		<h1 class="wr-page-title">Workspaces</h1>
	</div>
	<div class="wr-actions">
		<a class="wr-btn wr-btn--primary" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', array( 'action' => 'new' ) ) ); ?>">
			<?php wr_the_icon( 'plus', 16 ); ?>
			Add workspace
		</a>
	</div>
</div>

<?php
// Where a quick action returns to: the current pill and page of the table.
$list_back = $table_base;
$list_back['wr_page'] = $pagination['page'];
$list_back            = array_filter( $list_back, static function ( $value ) {
	return '' !== $value;
} );

$filters = array();
foreach ( WR_Admin::workspace_filter_options() as $name => $filter ) {
	$filters[] = array(
		'name'    => $name,
		'label'   => $filter['label'],
		'value'   => $state['filters'][ $name ] ?? '',
		'options' => $filter['options'],
	);
}

// Quick-filter pills next to the Filters button: Available, Occupied, Maintenance, Archived.
// Each pill is a link; clicking the active one clears it. Filters and search are kept.
$quick = array();
$pills = array(
	'available'   => array(
		'label' => WR_Workspaces::STATUSES['available'],
		'count' => (int) $counts['available'],
		'args'  => array( 'status' => 'available' ),
	),
	'occupied'    => array(
		'label' => WR_Workspaces::STATUSES['occupied'],
		'count' => (int) $counts['occupied'],
		'args'  => array( 'status' => 'occupied' ),
	),
	'maintenance' => array(
		'label' => WR_Workspaces::STATUSES['maintenance'],
		'count' => (int) $counts['maintenance'],
		'args'  => array( 'status' => 'maintenance' ),
	),
	'archived'    => array(
		'label' => 'Archived',
		'count' => count( $archived ),
		'args'  => array( 'archive' => 'archived' ),
	),
);
foreach ( $pills as $key => $pill ) {
	$is_active = 'archived' === $key
		? $show_archived
		: ( isset( $state['filters']['status'] ) && $key === $state['filters']['status'] );
	$keep      = array_merge(
		$table_base,
		$pill['args'],
		array( 'wr_q' => $state['q'] ),
		array( 'wr_sort' => $state['sort'], 'wr_dir' => $state['dir'] )
	);
	$without   = $keep;
	foreach ( $pill['args'] as $arg => $value ) {
		$without[ $arg ] = '';
	}
	$quick[] = array(
		'key'        => $key,
		'label'      => $pill['label'],
		'count'      => $pill['count'],
		'active'     => $is_active,
		'url'        => WR_Table::url( 'wr-workspaces', $keep ),
		'active_url' => WR_Table::url( 'wr-workspaces', $without ),
	);
}

WR_Table::render(
	array(
		'id'      => 'wr-workspaces-table',
		'label'   => 'Workspaces',
		'page'    => 'wr-workspaces',
		'base'    => $table_base,
		'total'   => $total,
		'rows'    => $workspaces,
		'page_no' => $pagination['page'],
		'per_page'=> $state['per_page'],
		'sort'    => $state['sort'],
		'dir'     => $state['dir'],
		'search'  => array(
			'q'           => $state['q'],
			'value'       => $state['q'],
			'label'       => 'Search workspaces',
			'placeholder' => 'Search by name, type or status…',
		),
		'quick'      => $quick,
		'filters'    => $filters,
		'empty'      => array(
			'icon'        => 'building',
			'title'       => $show_archived ? 'No archived workspaces.' : 'No workspaces yet.',
			'hint'        => $show_archived ? '' : 'Add your first workspace to start accepting booking inquiries.',
			'no_results'  => 'No workspaces match your search and filters.',
			'action'      => $show_archived
				? null
				: array(
					'label' => 'Add workspace',
					'url'   => WR_Admin::url( 'wr-workspaces', array( 'action' => 'new' ) ),
				),
		),
		'pagination' => $pagination,
		'columns'    => array(
			array(
				'key'    => 'name',
				'label'  => 'Workspace',
				'sort'   => true,
				'render' => static function ( $workspace ) {
					ob_start();
					?>
					<div class="wr-table__person">
						<?php if ( $workspace['photo_url'] ) : ?>
							<img class="wr-thumb" src="<?php echo esc_url( $workspace['photo_url'] ); ?>" alt="" width="40" height="40" loading="lazy">
						<?php else : ?>
							<span class="wr-thumb wr-thumb--empty" aria-hidden="true"><?php wr_the_icon( 'building', 18 ); ?></span>
						<?php endif; ?>
						<span class="wr-table__person-text">
							<a class="wr-table__title" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', array( 'action' => 'edit', 'id' => $workspace['id'] ) ) ); ?>"><?php echo esc_html( $workspace['name'] ); ?></a>
							<span class="wr-sub"><?php echo esc_html( $workspace['type_label'] ); ?></span>
						</span>
					</div>
					<?php
					return ob_get_clean();
				},
			),
			array(
				'key'    => 'capacity',
				'label'  => 'Capacity',
				'sort'   => true,
				'class'  => 'wr-nowrap',
				'render' => static function ( $workspace ) {
					return esc_html( $workspace['capacity'] . ' ' . ( 1 === $workspace['capacity'] ? 'person' : 'people' ) );
				},
			),
			array(
				'key'    => 'day_rate',
				'label'  => 'Rates',
				'sort'   => true,
				'render' => static function ( $workspace ) {
					$html = '';
					if ( $workspace['day_rate'] > 0 ) {
						$html .= '<span class="wr-rate">' . esc_html( wr_money( $workspace['day_rate'] ) . ' / day' ) . '</span>';
					}
					if ( $workspace['month_rate'] > 0 ) {
						$html .= '<span class="wr-rate wr-muted">' . esc_html( wr_money( $workspace['month_rate'] ) . ' / month' ) . '</span>';
					}
					return $html;
				},
			),
			array(
				'key'    => 'status',
				'label'  => 'Status',
				'sort'   => true,
				'render' => static function ( $workspace ) {
					ob_start();
					if ( $workspace['archived'] ) {
						wr_chip( 'archived', 'Archived' );
					} else {
						wr_chip( $workspace['status'], $workspace['status_label'] );
					}
					return ob_get_clean();
				},
			),
			array(
				'key'        => 'actions',
				'label'      => '<span class="screen-reader-text">Actions</span>',
				'label_html' => true,
				'class'      => 'wr-table__actions',
				'render'     => static function ( $workspace ) use ( $list_back ) {
					ob_start();
					?>
					<a class="wr-btn wr-btn--sm wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', array( 'action' => 'edit', 'id' => $workspace['id'] ) ) ); ?>">Edit</a>
					<?php if ( ! $workspace['archived'] ) : ?>
						<a class="wr-btn wr-btn--sm wr-btn--ghost" href="<?php echo esc_url( $workspace['url'] ); ?>" target="_blank" rel="noopener" title="Open the public workspace page">View <?php wr_the_icon( 'external', 14 ); ?></a>
						<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', $list_back ) ); ?>">
							<?php wp_nonce_field( 'wr_item_action' ); ?>
							<input type="hidden" name="wr_action" value="archive_workspace">
							<input type="hidden" name="id" value="<?php echo esc_attr( $workspace['id'] ); ?>">
							<button type="submit" class="wr-btn wr-btn--sm wr-btn--ghost" data-confirm="Archive this workspace? It is hidden from the public site but its booking history is kept.">Archive</button>
						</form>
					<?php else : ?>
						<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', $list_back ) ); ?>">
							<?php wp_nonce_field( 'wr_item_action' ); ?>
							<input type="hidden" name="wr_action" value="restore_workspace">
							<input type="hidden" name="id" value="<?php echo esc_attr( $workspace['id'] ); ?>">
							<button type="submit" class="wr-btn wr-btn--sm wr-btn--ghost">Restore</button>
						</form>
					<?php endif; ?>
					<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-workspaces', $list_back ) ); ?>">
						<?php wp_nonce_field( 'wr_item_action' ); ?>
						<input type="hidden" name="wr_action" value="delete_workspace">
						<input type="hidden" name="id" value="<?php echo esc_attr( $workspace['id'] ); ?>">
						<button type="submit" class="wr-btn wr-btn--sm wr-btn--danger" data-confirm="Delete this workspace permanently? This cannot be undone.">Delete</button>
					</form>
					<?php
					return ob_get_clean();
				},
			),
		),
	)
);
?>
<?php WR_Admin::render_footer(); ?>
