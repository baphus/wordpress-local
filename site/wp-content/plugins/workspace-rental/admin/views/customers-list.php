<?php
/**
 * Customers list: Filament-style table with a search box, quick-filter pills,
 * a Filters popover, sortable headings and pagination.
 *
 * @var array  $customers   Rows on the current page.
 * @var array  $active      All active customers (for the pill counts).
 * @var array  $archived    All archived customers (for the pill counts).
 * @var bool   $show_archived True when the Archived pill is on.
 * @var array  $pagination  Page model from WR_Table::paginate().
 * @var int    $total       Rows matching the search and filters.
 * @var array  $state       Table state from WR_Table::state().
 * @var array  $table_base  Query args kept on links (page, pill, filters).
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
		<h1 class="wr-page-title">Customers</h1>
	</div>
	<div class="wr-actions">
		<a class="wr-btn wr-btn--primary" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'new' ) ) ); ?>">
			<?php wr_the_icon( 'plus', 16 ); ?>
			Add customer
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
foreach ( WR_Admin::customer_filter_options() as $name => $filter ) {
	$filters[] = array(
		'name'    => $name,
		'label'   => $filter['label'],
		'value'   => $state['filters'][ $name ] ?? '',
		'options' => $filter['options'],
	);
}

// Quick-filter pills next to the Filters button: Active, Archived.
// "Active" is the default list, so its pill is only marked active when the user
// picked it explicitly (archive=active); the default view stays neutral and
// Reset stays hidden.
$archive_selected = $state['filters']['archive'] ?? '';
$quick            = array();
foreach ( array( 'active', 'archived' ) as $key ) {
	if ( 'active' === $key ) {
		$is_active = 'active' === $archive_selected;
	} else {
		$is_active = $show_archived;
	}
	$args    = 'archived' === $key ? array( 'archive' => 'archived' ) : array( 'archive' => 'active' );
	$keep    = array_merge(
		$table_base,
		$args,
		array( 'wr_q' => $state['q'] ),
		array( 'wr_sort' => $state['sort'], 'wr_dir' => $state['dir'] )
	);
	$without = array_merge( $keep, array( 'archive' => '' ) );
	$quick[] = array(
		'key'        => $key,
		'label'      => 'archived' === $key ? 'Archived' : 'Active',
		'count'      => 'archived' === $key ? count( $archived ) : count( $active ),
		'active'     => $is_active,
		'url'        => WR_Table::url( 'wr-customers', $keep ),
		'active_url' => WR_Table::url( 'wr-customers', $without ),
	);
}

WR_Table::render(
	array(
		'id'      => 'wr-customers-table',
		'label'   => 'Customers',
		'page'    => 'wr-customers',
		'base'    => $table_base,
		'total'   => $total,
		'rows'    => $customers,
		'page_no' => $pagination['page'],
		'per_page'=> $state['per_page'],
		'sort'    => $state['sort'],
		'dir'     => $state['dir'],
		'search'  => array(
			'q'           => $state['q'],
			'value'       => $state['q'],
			'label'       => 'Search customers',
			'placeholder' => 'Search by name, email, phone or company…',
		),
		'quick'      => $quick,
		'filters'    => $filters,
		'empty'      => array(
			'icon'        => 'users',
			'title'       => $show_archived ? 'No archived customers.' : 'No customers yet.',
			'hint'        => $show_archived ? '' : 'Customers are added automatically when someone sends a booking inquiry, or you can add one here.',
			'no_results'  => 'No customers match your search and filters.',
			'action'      => $show_archived
				? null
				: array(
					'label' => 'Add customer',
					'url'   => WR_Admin::url( 'wr-customers', array( 'action' => 'new' ) ),
				),
		),
		'pagination' => $pagination,
		'columns'    => array(
			array(
				'key'    => 'name',
				'label'  => 'Customer',
				'sort'   => true,
				'render' => static function ( $customer ) {
					ob_start();
					?>
					<div class="wr-table__person">
						<span class="wr-avatar" aria-hidden="true"><?php echo esc_html( wr_initials( $customer['name'] ) ); ?></span>
						<span class="wr-table__person-text">
							<a class="wr-table__title" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'view', 'id' => $customer['id'] ) ) ); ?>"><?php echo esc_html( $customer['name'] ); ?></a>
							<span class="wr-sub"><?php echo esc_html( $customer['email'] ); ?></span>
						</span>
					</div>
					<?php
					return ob_get_clean();
				},
			),
			array(
				'key'    => 'phone',
				'label'  => 'Phone',
				'sort'   => true,
				'class'  => 'wr-nowrap',
				'render' => static function ( $customer ) {
					return esc_html( $customer['phone'] ?: '—' );
				},
			),
			array(
				'key'    => 'company',
				'label'  => 'Company',
				'sort'   => true,
				'render' => static function ( $customer ) {
					return esc_html( $customer['company'] ?: '—' );
				},
			),
			array(
				'key'    => 'bookings',
				'label'  => 'Reservations',
				'sort'   => true,
				'render' => static function ( $customer ) use ( $history_count, $history_last ) {
					$count = (int) ( $history_count[ $customer['id'] ] ?? 0 );
					$last  = $history_last[ $customer['id'] ] ?? '';
					$html  = '<span class="wr-strong wr-num">' . esc_html( $count ) . '</span>';
					if ( $last ) {
						$html .= '<span class="wr-sub">Last ' . esc_html( wr_date_short( $last ) ) . '</span>';
					} else {
						$html .= '<span class="wr-sub">No bookings</span>';
					}
					return $html;
				},
			),
			array(
				'key'        => 'actions',
				'label'      => '<span class="screen-reader-text">Actions</span>',
				'label_html' => true,
				'class'      => 'wr-table__actions',
				'render'     => static function ( $customer ) use ( $list_back ) {
					ob_start();
					?>
					<a class="wr-btn wr-btn--sm wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'view', 'id' => $customer['id'] ) ) ); ?>">View</a>
					<a class="wr-btn wr-btn--sm wr-btn--ghost" href="<?php echo esc_url( WR_Admin::url( 'wr-customers', array( 'action' => 'edit', 'id' => $customer['id'] ) ) ); ?>">Edit</a>
					<?php if ( ! $customer['archived'] ) : ?>
						<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-customers', $list_back ) ); ?>">
							<?php wp_nonce_field( 'wr_item_action' ); ?>
							<input type="hidden" name="wr_action" value="archive_customer">
							<input type="hidden" name="id" value="<?php echo esc_attr( $customer['id'] ); ?>">
							<button type="submit" class="wr-btn wr-btn--sm wr-btn--ghost" data-confirm="Archive this customer? Their booking history is kept.">Archive</button>
						</form>
					<?php else : ?>
						<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-customers', $list_back ) ); ?>">
							<?php wp_nonce_field( 'wr_item_action' ); ?>
							<input type="hidden" name="wr_action" value="restore_customer">
							<input type="hidden" name="id" value="<?php echo esc_attr( $customer['id'] ); ?>">
							<button type="submit" class="wr-btn wr-btn--sm wr-btn--ghost">Restore</button>
						</form>
					<?php endif; ?>
					<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-customers', $list_back ) ); ?>">
						<?php wp_nonce_field( 'wr_item_action' ); ?>
						<input type="hidden" name="wr_action" value="delete_customer">
						<input type="hidden" name="id" value="<?php echo esc_attr( $customer['id'] ); ?>">
						<button type="submit" class="wr-btn wr-btn--sm wr-btn--danger" data-confirm="Delete this customer permanently? This cannot be undone.">Delete</button>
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
