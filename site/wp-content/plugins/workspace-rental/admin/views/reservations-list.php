<?php
/**
 * Reservations list: Filament-style table with a search box, quick-filter
 * pills, a Filters popover, sortable headings and pagination.
 *
 * @var array  $reservations Rows on the current page.
 * @var array  $counts       Reservation counts per status.
 * @var array  $pagination   Page model from WR_Table::paginate().
 * @var int    $total        Rows matching the search and filters.
 * @var string $status       Quick-filter status from the URL ('' for none).
 * @var array  $state        Table state from WR_Table::state().
 * @var array  $table_base   Query args kept on links (page, pill, filters).
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

WR_Admin::render_header( 'reservations', $notice );
?>
<div class="wr-page-head">
	<div>
		<h1 class="wr-page-title">Reservations</h1>
	</div>
	<div class="wr-actions">
		<a class="wr-btn wr-btn--primary" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'new' ) ) ); ?>">
			<?php wr_the_icon( 'plus', 16 ); ?>
			New reservation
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
foreach ( WR_Admin::reservation_filter_options() as $name => $filter ) {
	$filters[] = array(
		'name'    => $name,
		'label'   => $filter['label'],
		'value'   => $state['filters'][ $name ] ?? '',
		'options' => $filter['options'],
	);
}

// Quick-filter pills next to the Filters button: Pending, Approved, Completed.
// Each pill is a link; clicking the active one clears it. Filters and search are kept.
$quick = array();
foreach ( array( 'pending', 'approved', 'completed' ) as $key ) {
	$is_active = $status === $key;
	$keep      = array_merge(
		$table_base,
		array( 'status' => $key ),
		array( 'wr_q' => $state['q'] ),
		array( 'wr_sort' => $state['sort'], 'wr_dir' => $state['dir'] )
	);
	$without   = array_merge( $keep, array( 'status' => '' ) );
	$quick[]   = array(
		'key'        => $key,
		'label'      => WR_Reservations::STATUSES[ $key ],
		'count'      => (int) $counts[ $key ],
		'active'     => $is_active,
		'url'        => WR_Table::url( 'wr-reservations', $keep ),
		'active_url' => WR_Table::url( 'wr-reservations', $without ),
	);
}

WR_Table::render(
	array(
		'id'      => 'wr-reservations-table',
		'label'   => 'Reservations',
		'page'    => 'wr-reservations',
		'base'    => $table_base,
		'total'   => $total,
		'rows'    => $reservations,
		'page_no' => $pagination['page'],
		'per_page'=> $state['per_page'],
		'sort'    => $state['sort'],
		'dir'     => $state['dir'],
		'search'  => array(
			'q'           => $state['q'],
			'value'       => $state['q'],
			'label'       => 'Search reservations',
			'placeholder' => 'Search by customer, workspace or notes…',
		),
		'quick'      => $quick,
		'filters'    => $filters,
		'empty'      => array(
			'icon'        => 'calendar',
			'title'       => $status ? 'No reservations with this status.' : 'No reservations yet.',
			'hint'        => $status ? '' : 'Booking inquiries from the public site arrive here as Pending.',
			'no_results'  => 'No reservations match your search and filters.',
			'action'      => $status
				? null
				: array(
					'label' => 'New reservation',
					'url'   => WR_Admin::url( 'wr-reservations', array( 'action' => 'new' ) ),
				),
		),
		'pagination' => $pagination,
		'columns'    => array(
			array(
				'key'    => 'customer',
				'label'  => 'Customer',
				'sort'   => true,
				'render' => static function ( $reservation ) {
					ob_start();
					?>
					<div class="wr-table__person">
						<span class="wr-avatar" aria-hidden="true"><?php echo esc_html( wr_initials( $reservation['customer_name'] ) ); ?></span>
						<span class="wr-table__person-text">
							<a class="wr-table__title" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ) ); ?>"><?php echo esc_html( $reservation['customer_name'] ); ?></a>
							<span class="wr-sub"><?php echo esc_html( $reservation['type_label'] ); ?></span>
						</span>
					</div>
					<?php
					return ob_get_clean();
				},
			),
			array(
				'key'    => 'workspace',
				'label'  => 'Workspace',
				'sort'   => true,
				'render' => static function ( $reservation ) {
					return esc_html( $reservation['workspace_name'] );
				},
			),
			array(
				'key'    => 'dates',
				'label'  => 'Dates',
				'sort'   => true,
				'class'  => 'wr-nowrap',
				'render' => static function ( $reservation ) {
					$html = esc_html( wr_date_short( $reservation['start'] ) . ' – ' . wr_date_short( $reservation['end'] ) );
					if ( $reservation['units'] > 0 ) {
						$unit = 'day' === $reservation['rental_type']
							? ( 1 === (int) $reservation['units'] ? 'day' : 'days' )
							: ( 1 === (int) $reservation['units'] ? 'month' : 'months' );
						$html .= '<span class="wr-sub">' . esc_html( $reservation['units'] . ' ' . $unit ) . '</span>';
					}
					return $html;
				},
			),
			array(
				'key'    => 'amount',
				'label'  => 'Amount',
				'sort'   => true,
				'class'  => 'wr-nowrap wr-num',
				'render' => static function ( $reservation ) {
					return esc_html( wr_money( $reservation['amount'] ) );
				},
			),
			array(
				'key'    => 'status',
				'label'  => 'Status',
				'sort'   => true,
				'render' => static function ( $reservation ) {
					ob_start();
					wr_chip( $reservation['status'], $reservation['status_label'] );
					return ob_get_clean();
				},
			),
			array(
				'key'    => 'created',
				'label'  => 'Created',
				'sort'   => true,
				'class'  => 'wr-nowrap',
				'render' => static function ( $reservation ) {
					return esc_html( $reservation['created'] );
				},
			),
			array(
				'key'        => 'actions',
				'label'      => '<span class="screen-reader-text">Actions</span>',
				'label_html' => true,
				'class'      => 'wr-table__actions',
				'render'     => static function ( $reservation ) use ( $list_back ) {
					ob_start();
					?>
					<?php if ( 'pending' === $reservation['status'] ) : ?>
						<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-reservations', $list_back ) ); ?>">
							<?php wp_nonce_field( 'wr_item_action' ); ?>
							<input type="hidden" name="wr_action" value="approve_reservation">
							<input type="hidden" name="id" value="<?php echo esc_attr( $reservation['id'] ); ?>">
							<input type="hidden" name="wr_filter" value="<?php echo esc_attr( $list_back['status'] ?? '' ); ?>">
							<input type="hidden" name="wr_page" value="<?php echo esc_attr( $list_back['wr_page'] ); ?>">
							<?php if ( ! empty( $state['q'] ) ) : ?>
								<input type="hidden" name="wr_q" value="<?php echo esc_attr( $state['q'] ); ?>">
							<?php endif; ?>
							<?php if ( ! empty( $state['sort'] ) ) : ?>
								<input type="hidden" name="wr_sort" value="<?php echo esc_attr( $state['sort'] ); ?>">
								<input type="hidden" name="wr_dir" value="<?php echo esc_attr( $state['dir'] ); ?>">
							<?php endif; ?>
							<button type="submit" class="wr-btn wr-btn--sm wr-btn--secondary">Approve</button>
						</form>
						<form method="post" class="wr-inline" action="<?php echo esc_url( WR_Admin::url( 'wr-reservations', $list_back ) ); ?>">
							<?php wp_nonce_field( 'wr_item_action' ); ?>
							<input type="hidden" name="wr_action" value="reject_reservation">
							<input type="hidden" name="id" value="<?php echo esc_attr( $reservation['id'] ); ?>">
							<input type="hidden" name="wr_filter" value="<?php echo esc_attr( $list_back['status'] ?? '' ); ?>">
							<input type="hidden" name="wr_page" value="<?php echo esc_attr( $list_back['wr_page'] ); ?>">
							<?php if ( ! empty( $state['q'] ) ) : ?>
								<input type="hidden" name="wr_q" value="<?php echo esc_attr( $state['q'] ); ?>">
							<?php endif; ?>
							<?php if ( ! empty( $state['sort'] ) ) : ?>
								<input type="hidden" name="wr_sort" value="<?php echo esc_attr( $state['sort'] ); ?>">
								<input type="hidden" name="wr_dir" value="<?php echo esc_attr( $state['dir'] ); ?>">
							<?php endif; ?>
							<button type="submit" class="wr-btn wr-btn--sm wr-btn--ghost" data-confirm="Reject this reservation request? The dates are released.">Reject</button>
						</form>
					<?php endif; ?>
					<a class="wr-btn wr-btn--sm wr-btn--ghost" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ) ); ?>">View</a>
					<a class="wr-btn wr-btn--sm wr-btn--ghost" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'edit', 'id' => $reservation['id'] ) ) ); ?>">Edit</a>
					<?php
					return ob_get_clean();
				},
			),
		),
	)
);
?>
<?php WR_Admin::render_footer(); ?>
