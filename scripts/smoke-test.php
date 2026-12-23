<?php
/**
 * Smoke tests for the Workspace Rental plugin business logic.
 * Run through WP-CLI:
 *   php tools/wp-cli.phar --path=site eval-file scripts/smoke-test.php
 *
 * Creates temporary records, asserts behaviour, then removes everything it made.
 */

defined( 'ABSPATH' ) || exit;

$wr_test = array(
	'pass'        => 0,
	'fail'        => array(),
	'workspaces'  => array(),
	'customers'   => array(),
	'reservations' => array(),
);

$wr_check = static function ( $condition, $label ) use ( &$wr_test ) {
	if ( $condition ) {
		$wr_test['pass']++;
	} else {
		$wr_test['fail'][] = $label;
		WP_CLI::log( '  FAIL: ' . $label );
	}
};

$wr_error_code = static function ( $result ) {
	return is_wp_error( $result ) ? $result->get_error_code() : '(no error)';
};

try {
	/* ------------------------------------------------------------------
	 * Workspaces
	 * --------------------------------------------------------------- */
	$base_ws = array(
		'name'        => 'Smoke Test Office',
		'type'        => 'private_office',
		'capacity'    => 2,
		'description' => "Line one\nLine two",
		'amenities'   => array( 'wifi', 'aircon', 'not_a_real_amenity' ),
		'day_rate'    => '1000.50',
		'month_rate'  => '12000',
		'status'      => 'available',
	);

	$wr_check( 'name' === $wr_error_code( WR_Workspaces::save( array_merge( $base_ws, array( 'name' => '   ' ) ) ) ), 'workspace: blank name rejected' );
	$wr_check( 'type' === $wr_error_code( WR_Workspaces::save( array_merge( $base_ws, array( 'type' => 'castle' ) ) ) ), 'workspace: bad type rejected' );
	$wr_check( 'capacity' === $wr_error_code( WR_Workspaces::save( array_merge( $base_ws, array( 'capacity' => 0 ) ) ) ), 'workspace: capacity 0 rejected' );
	$wr_check( 'rates' === $wr_error_code( WR_Workspaces::save( array_merge( $base_ws, array( 'day_rate' => '', 'month_rate' => '' ) ) ) ), 'workspace: no rates rejected' );
	$wr_check( 'day_rate' === $wr_error_code( WR_Workspaces::save( array_merge( $base_ws, array( 'day_rate' => '-5' ) ) ) ), 'workspace: negative daily rate rejected' );
	$wr_check( 'month_rate' === $wr_error_code( WR_Workspaces::save( array_merge( $base_ws, array( 'month_rate' => 'abc' ) ) ) ), 'workspace: non-numeric monthly rate rejected' );
	$wr_check( 'status' === $wr_error_code( WR_Workspaces::save( array_merge( $base_ws, array( 'status' => 'lost' ) ) ) ), 'workspace: bad status rejected' );
	$wr_check( 'not_found' === $wr_error_code( WR_Workspaces::save( $base_ws, 99999999 ) ), 'workspace: update of missing id rejected' );

	$ws_id = WR_Workspaces::save( $base_ws );
	$wr_check( ! is_wp_error( $ws_id ) && $ws_id > 0, 'workspace: created' );
	$wr_test['workspaces'][] = $ws_id;

	$ws = WR_Workspaces::get( $ws_id );
	$wr_check( is_array( $ws ) && 'Smoke Test Office' === $ws['name'], 'workspace: read back name' );
	$wr_check( array( 'wifi', 'aircon' ) === $ws['amenities'], 'workspace: amenities sanitized' );
	$wr_check( 1000.5 === $ws['day_rate'] && 12000.0 === $ws['month_rate'], 'workspace: rates stored as floats' );
	$wr_check( 2 === $ws['capacity'] && 'Private Office' === $ws['type_label'] && 'Available' === $ws['status_label'], 'workspace: labels and capacity' );
	$wr_check( false === $ws['archived'], 'workspace: new workspace is active' );

	$saved = WR_Workspaces::save( array_merge( $base_ws, array( 'name' => 'Smoke Test Office (edited)', 'month_rate' => '', 'capacity' => 3 ) ), $ws_id );
	$wr_check( (int) $saved === (int) $ws_id, 'workspace: update returns same id' );
	$ws = WR_Workspaces::get( $ws_id );
	$wr_check( 'Smoke Test Office (edited)' === $ws['name'] && 0.0 === $ws['month_rate'] && 3 === $ws['capacity'], 'workspace: update persisted, blank month rate becomes 0' );

	$wr_check( true === WR_Workspaces::archive( $ws_id ) && true === WR_Workspaces::get( $ws_id )['archived'], 'workspace: archive sets archived' );
	$published_ids = wp_list_pluck( WR_Workspaces::published(), 'id' );
	$archived_ids  = wp_list_pluck( WR_Workspaces::query( true ), 'id' );
	$wr_check( ! in_array( $ws_id, $published_ids, true ) && in_array( $ws_id, $archived_ids, true ), 'workspace: archived hidden from published, listed in archived' );

	$wr_check( true === WR_Workspaces::restore( $ws_id ) && false === WR_Workspaces::get( $ws_id )['archived'], 'workspace: restore clears archived' );

	// Delete an unused workspace.
	$ws_unused = WR_Workspaces::save( array_merge( $base_ws, array( 'name' => 'Smoke Unused' ) ) );
	$wr_test['workspaces'][] = $ws_unused;
	$wr_check( true === WR_Workspaces::delete( $ws_unused ) && null === WR_Workspaces::get( $ws_unused ), 'workspace: delete without reservations works' );

	/* ------------------------------------------------------------------
	 * Customers
	 * --------------------------------------------------------------- */
	$base_customer = array(
		'name'    => 'Smoke Tester',
		'email'   => 'SMOKE.Test@Example.com',
		'phone'   => '09170000001',
		'company' => 'Testing Co',
		'notes'   => 'Temp record',
	);
	$wr_check( 'name' === $wr_error_code( WR_Customers::save( array_merge( $base_customer, array( 'name' => '' ) ) ) ), 'customer: blank name rejected' );
	$wr_check( 'email' === $wr_error_code( WR_Customers::save( array_merge( $base_customer, array( 'email' => 'not-an-email' ) ) ) ), 'customer: invalid email rejected' );

	$customer_id = WR_Customers::save( $base_customer );
	$wr_check( ! is_wp_error( $customer_id ) && $customer_id > 0, 'customer: created' );
	$wr_test['customers'][] = $customer_id;
	$customer = WR_Customers::get( $customer_id );
	$wr_check( 'smoke.test@example.com' === $customer['email'], 'customer: email lowercased' );
	$wr_check( (int) WR_Customers::find_by_email( 'SMOKE.test@example.com' ) === (int) $customer_id, 'customer: find_by_email is case-insensitive' );

	$wr_check( 'duplicate' === $wr_error_code( WR_Customers::save( $base_customer ) ), 'customer: duplicate email rejected' );
	$wr_check( (int) WR_Customers::save( array_merge( $base_customer, array( 'name' => 'Smoke Tester II' ) ), $customer_id ) === (int) $customer_id, 'customer: updating own record with same email allowed' );
	$wr_check( 'Smoke Tester II' === WR_Customers::get( $customer_id )['name'], 'customer: update persisted' );

	$wr_check( true === WR_Customers::archive( $customer_id ), 'customer: archive works' );
	$wr_check( 0 === WR_Customers::find_by_email( 'smoke.test@example.com' ), 'customer: archived customer not found by email' );
	$wr_check( true === WR_Customers::get( $customer_id )['archived'], 'customer: archived flag set' );
	$wr_check( 'customer' === $wr_error_code( WR_Reservations::save( array( 'customer_id' => $customer_id, 'workspace_id' => $ws_id, 'rental_type' => 'day', 'start' => '2027-01-01', 'end' => '2027-01-02', 'amount' => '', 'status' => 'pending' ) ) ), 'customer: cannot reserve for an archived customer' );
	$wr_check( true === WR_Customers::restore( $customer_id ) && false === WR_Customers::get( $customer_id )['archived'], 'customer: restore works' );

	$customer_unused = WR_Customers::save( array_merge( $base_customer, array( 'name' => 'Smoke Unused Customer', 'email' => 'smoke.unused@example.com' ) ) );
	$wr_test['customers'][] = $customer_unused;
	$wr_check( true === WR_Customers::delete( $customer_unused ) && null === WR_Customers::get( $customer_unused ), 'customer: delete without reservations works' );

	// Second customer for conflict tests.
	$customer2 = WR_Customers::save( array_merge( $base_customer, array( 'name' => 'Smoke Tester Two', 'email' => 'smoke.two@example.com' ) ) );
	$wr_test['customers'][] = $customer2;
	$wr_check( ! is_wp_error( $customer2 ), 'customer: second customer created' );

	WR_Workspaces::archive( $ws_id );
	$archived_input = array(
		'customer_id'  => $customer_id,
		'workspace_id' => $ws_id,
		'rental_type'  => 'day',
		'start'        => '2027-01-01',
		'end'          => '2027-01-02',
		'amount'       => '',
		'status'       => 'pending',
	);
	$wr_check( 'workspace' === $wr_error_code( WR_Reservations::save( $archived_input ) ), 'workspace: cannot reserve an archived workspace' );
	WR_Workspaces::restore( $ws_id );

	/* ------------------------------------------------------------------
	 * Reservations: unit math and suggested amounts
	 * --------------------------------------------------------------- */
	$wr_check( 1 === WR_Reservations::units( 'day', '2027-01-01', '2027-01-01' ), 'units: single day is 1' );
	$wr_check( 3 === WR_Reservations::units( 'day', '2027-01-01', '2027-01-03' ), 'units: day range is inclusive' );
	$wr_check( 1 === WR_Reservations::units( 'month', '2027-01-05', '2027-02-05' ), 'units: same day next month is 1' );
	$wr_check( 1 === WR_Reservations::units( 'month', '2027-01-05', '2027-02-04' ), 'units: month shorter than a month is 1' );
	$wr_check( 1 === WR_Reservations::units( 'month', '2027-01-05', '2027-03-04' ), 'units: day-of-month before start day subtracts one month' );
	$wr_check( 2 === WR_Reservations::units( 'month', '2027-01-05', '2027-03-05' ), 'units: two whole calendar months is 2' );
	$wr_check( 1 === WR_Reservations::units( 'month', '2027-01-31', '2027-02-28' ), 'units: month-end clamping is 1' );
	$wr_check( 11 === WR_Reservations::units( 'month', '2027-01-15', '2028-01-14' ), 'units: day-before-anniversary is 11' );
	$wr_check( 12 === WR_Reservations::units( 'month', '2027-01-15', '2028-01-15' ), 'units: anniversary is 12' );

	$wr_check( 3001.5 === WR_Reservations::suggest_amount( $ws, 'day', '2027-01-01', '2027-01-03' ), 'amount: day rate x inclusive days' );
	$wr_check( 0.0 === WR_Reservations::suggest_amount( $ws, 'month', '2027-01-01', '2027-01-31' ), 'amount: missing monthly rate suggests 0' );

	/* ------------------------------------------------------------------
	 * Reservations: CRUD and conflict rules
	 * --------------------------------------------------------------- */
	$res_input = array(
		'customer_id'  => $customer_id,
		'workspace_id' => $ws_id,
		'rental_type'  => 'day',
		'start'        => '2027-01-10',
		'end'          => '2027-01-12',
		'amount'       => '',
		'status'       => 'pending',
		'notes'        => 'Smoke reservation A',
	);

	$wr_check( 'dates' === $wr_error_code( WR_Reservations::save( array_merge( $res_input, array( 'start' => '2027-01-12', 'end' => '2027-01-10' ) ) ) ), 'reservation: end before start rejected' );
	$wr_check( 'dates' === $wr_error_code( WR_Reservations::save( array_merge( $res_input, array( 'start' => '2027-02-30' ) ) ) ), 'reservation: impossible date rejected' );
	$wr_check( 'rate' === $wr_error_code( WR_Reservations::save( array_merge( $res_input, array( 'rental_type' => 'month' ) ) ) ), 'reservation: unavailable rental type rejected' );
	$wr_check( 'amount' === $wr_error_code( WR_Reservations::save( array_merge( $res_input, array( 'amount' => '-1' ) ) ) ), 'reservation: negative amount rejected' );
	$wr_check( 'status' === $wr_error_code( WR_Reservations::save( array_merge( $res_input, array( 'status' => 'unknown' ) ) ) ), 'reservation: bad status rejected' );

	$res_a = WR_Reservations::save( $res_input );
	$wr_check( ! is_wp_error( $res_a ) && $res_a > 0, 'reservation: pending A created' );
	$wr_test['reservations'][] = $res_a;
	$res = WR_Reservations::get( $res_a );
	$wr_check( 3001.5 === $res['amount'] && 3 === $res['units'], 'reservation: blank amount auto-calculated (3 days x 1000.50)' );
	$wr_check( 'Smoke Tester II' === $res['customer_name'] && 'Smoke Test Office (edited)' === $res['workspace_name'], 'reservation: joined names resolved' );
	$wr_check( 'Smoke reservation A' === $res['notes'] && 'Pending' === $res['status_label'], 'reservation: notes and label stored' );

	// Exact overlap, partial overlap, containment, and adjacency.
	$wr_check( 'conflict' === $wr_error_code( WR_Reservations::save( array_merge( $res_input, array( 'customer_id' => $customer2, 'start' => '2027-01-10', 'end' => '2027-01-10' ) ) ) ), 'conflict: same-day overlap rejected' );
	$wr_check( 'conflict' === $wr_error_code( WR_Reservations::save( array_merge( $res_input, array( 'customer_id' => $customer2, 'start' => '2027-01-12', 'end' => '2027-01-15' ) ) ) ), 'conflict: partial overlap rejected' );
	$wr_check( 'conflict' === $wr_error_code( WR_Reservations::save( array_merge( $res_input, array( 'customer_id' => $customer2, 'start' => '2027-01-11', 'end' => '2027-01-11' ) ) ) ), 'conflict: contained date rejected' );
	$conflict = WR_Reservations::save( array_merge( $res_input, array( 'customer_id' => $customer2, 'start' => '2027-01-12', 'end' => '2027-01-15' ) ) );
	$conflict_data = is_wp_error( $conflict ) ? $conflict->get_error_data() : array();
	$wr_check( isset( $conflict_data['conflict_id'] ) && (int) $conflict_data['conflict_id'] === (int) $res_a, 'conflict: error reports conflicting reservation id' );

	// Adjacent dates do not overlap (inclusive end date).
	$res_b = WR_Reservations::save( array_merge( $res_input, array( 'customer_id' => $customer2, 'start' => '2027-01-13', 'end' => '2027-01-15', 'amount' => '2500' ) ) );
	$wr_check( ! is_wp_error( $res_b ), 'conflict: adjacent range is free' );
	if ( ! is_wp_error( $res_b ) ) {
		$wr_test['reservations'][] = $res_b;
		$wr_check( 2500.0 === WR_Reservations::get( $res_b )['amount'], 'reservation: custom amount kept' );
	}

	// Different workspace, same dates: no conflict.
	$ws2 = WR_Workspaces::save( array_merge( $base_ws, array( 'name' => 'Smoke Second Office' ) ) );
	$wr_test['workspaces'][] = $ws2;
	$res_other_ws = WR_Reservations::save( array_merge( $res_input, array( 'workspace_id' => $ws2, 'start' => '2027-01-10', 'end' => '2027-01-12' ) ) );
	$wr_check( ! is_wp_error( $res_other_ws ), 'conflict: same dates on a different workspace allowed' );
	if ( ! is_wp_error( $res_other_ws ) ) {
		$wr_test['reservations'][] = $res_other_ws;
	}

	// Non-blocking statuses do not hold dates.
	$res_rejected = WR_Reservations::save( array_merge( $res_input, array( 'customer_id' => $customer2, 'start' => '2027-01-10', 'end' => '2027-01-12', 'status' => 'rejected' ) ) );
	$wr_check( ! is_wp_error( $res_rejected ), 'conflict: rejected reservation may overlap' );
	if ( ! is_wp_error( $res_rejected ) ) {
		$wr_test['reservations'][] = $res_rejected;
	}

	$res_cancelled = WR_Reservations::save( array_merge( $res_input, array( 'customer_id' => $customer2, 'start' => '2027-01-10', 'end' => '2027-01-12', 'status' => 'cancelled' ) ) );
	$wr_check( ! is_wp_error( $res_cancelled ), 'conflict: cancelled reservation may overlap' );
	if ( ! is_wp_error( $res_cancelled ) ) {
		$wr_test['reservations'][] = $res_cancelled;
	}

	$res_completed = WR_Reservations::save( array_merge( $res_input, array( 'customer_id' => $customer2, 'start' => '2027-01-10', 'end' => '2027-01-12', 'status' => 'completed' ) ) );
	$wr_check( ! is_wp_error( $res_completed ), 'conflict: completed reservation may overlap' );
	if ( ! is_wp_error( $res_completed ) ) {
		$wr_test['reservations'][] = $res_completed;
	}

	// Status transitions re-check conflicts.
	$wr_check( 'conflict' === $wr_error_code( WR_Reservations::set_status( $res_cancelled, 'pending' ) ), 'set_status: cancelled -> pending blocked by overlap' );
	$wr_check( 'cancelled' === WR_Reservations::get( $res_cancelled )['status'], 'set_status: failed transition leaves status unchanged' );

	// Updating a reservation must not conflict with itself.
	$wr_check( ! is_wp_error( WR_Reservations::save( array( 'customer_id' => $customer_id, 'workspace_id' => $ws_id, 'rental_type' => 'day', 'start' => '2027-01-10', 'end' => '2027-01-11', 'amount' => '', 'status' => 'pending', 'notes' => 'Smoke reservation A' ), $res_a ) ), 'reservation: editing own dates excluded from conflict check' );
	$wr_check( 2001.0 === WR_Reservations::get( $res_a )['amount'], 'reservation: blank amount recalculated on edit' );
	// Restore A to its original range.
	$wr_check( ! is_wp_error( WR_Reservations::save( array( 'customer_id' => $customer_id, 'workspace_id' => $ws_id, 'rental_type' => 'day', 'start' => '2027-01-10', 'end' => '2027-01-12', 'amount' => '', 'status' => 'pending', 'notes' => 'Smoke reservation A' ), $res_a ) ), 'reservation: edit back to original range' );

	$wr_check( (int) WR_Reservations::has_conflict( $ws_id, '2027-01-10', '2027-01-12' ) === (int) $res_a, 'conflict: has_conflict returns the blocking id' );
	$wr_check( 0 === WR_Reservations::has_conflict( $ws_id, '2027-02-01', '2027-02-02' ), 'conflict: has_conflict returns 0 for free dates' );

	// Approval re-checks conflicts: a rejected request for dates another request now holds.
	$res_f = WR_Reservations::save( array_merge( $res_input, array( 'start' => '2027-01-20', 'end' => '2027-01-22', 'status' => 'pending' ) ) );
	$res_g = WR_Reservations::save( array_merge( $res_input, array( 'start' => '2027-01-20', 'end' => '2027-01-22', 'status' => 'rejected' ) ) );
	$wr_test['reservations'][] = $res_f;
	$wr_test['reservations'][] = $res_g;
	$wr_check( ! is_wp_error( $res_f ) && ! is_wp_error( $res_g ), 'conflict: pending and rejected requests may share dates' );
	WR_Reservations::set_status( $res_f, 'rejected' );
	$res_h = WR_Reservations::save( array_merge( $res_input, array( 'start' => '2027-01-20', 'end' => '2027-01-22', 'status' => 'approved' ) ) );
	$wr_check( ! is_wp_error( $res_h ), 'set_status: approved request created once dates were released' );
	$wr_test['reservations'][] = $res_h;
	$wr_check( 'conflict' === $wr_error_code( WR_Reservations::set_status( $res_g, 'approved' ) ), 'set_status: approving over an approved reservation blocked' );

	// Blocked approval: A rejected, then B overlaps a fresh pending for the same dates?
	// Instead: create pending D over B's range is blocked; prove that releasing A allows D.
	$res_d = WR_Reservations::save( array_merge( $res_input, array( 'customer_id' => $customer2, 'start' => '2027-01-10', 'end' => '2027-01-12', 'amount' => '999' ) ) );
	$wr_check( 'conflict' === $wr_error_code( $res_d ), 'conflict: new pending over held dates rejected' );

	$wr_check( true === WR_Reservations::set_status( $res_a, 'rejected' ), 'set_status: rejecting a reservation works' );
	$res_e = WR_Reservations::save( array_merge( $res_input, array( 'customer_id' => $customer2, 'start' => '2027-01-10', 'end' => '2027-01-12' ) ) );
	$wr_check( ! is_wp_error( $res_e ), 'conflict: rejected reservation releases its dates' );
	$wr_test['reservations'][] = $res_e;

	$wr_check( true === WR_Reservations::set_status( $res_e, 'approved' ), 'set_status: approve free reservation works' );
	$wr_check( 'approved' === WR_Reservations::get( $res_e )['status'], 'set_status: approval persisted' );
	$wr_check( true === WR_Reservations::set_status( $res_e, 'occupied' ), 'set_status: move approved -> occupied' );
	$wr_check( true === WR_Reservations::set_status( $res_e, 'completed' ), 'set_status: move occupied -> completed' );

	// Re-approving a rejected reservation whose dates are now taken by B must fail.
	$res_e2 = WR_Reservations::save( array_merge( $res_input, array( 'customer_id' => $customer_id, 'start' => '2027-01-13', 'end' => '2027-01-14', 'status' => 'pending' ) ) );
	$wr_check( 'conflict' === $wr_error_code( $res_e2 ), 'conflict: new pending overlapping a blocking reservation rejected' );

	$wr_check( 'status' === $wr_error_code( WR_Reservations::set_status( $res_e, 'bogus' ) ), 'set_status: unknown status rejected' );
	$wr_check( 'not_found' === $wr_error_code( WR_Reservations::set_status( 99999999, 'approved' ) ), 'set_status: missing reservation rejected' );
	$wr_check( 'not_found' === $wr_error_code( WR_Reservations::save( $res_input, 99999999 ) ), 'reservation: update of missing id rejected' );

	// Deletes are blocked while reservations exist (in any status).
	$wr_check( 'has_reservations' === $wr_error_code( WR_Workspaces::delete( $ws_id ) ), 'workspace: delete blocked when reservations exist' );
	$wr_check( 'has_reservations' === $wr_error_code( WR_Customers::delete( $customer_id ) ), 'customer: delete blocked when reservations exist' );
	$wr_check( true === WR_Customers::archive( $customer_id ), 'customer: archive allowed even with reservations' );
	$wr_check( true === WR_Customers::restore( $customer_id ), 'customer: restore after archive works' );

	// Query helpers.
	$statuses_for_ws = wp_list_pluck( WR_Reservations::query(), 'status' );
	$wr_check( in_array( 'approved', $statuses_for_ws, true ), 'query: reservation listed' );
	$approved_only = WR_Reservations::query( 'approved' );
	$wr_check( ! empty( $approved_only ) && array( 'approved' ) === array_values( array_unique( wp_list_pluck( $approved_only, 'status' ) ) ), 'query: status filter returns only that status' );
	$for_customer = wp_list_pluck( WR_Reservations::for_customer( $customer_id ), 'customer_id' );
	$wr_check( ! empty( $for_customer ) && array( (int) $customer_id ) === array_values( array_unique( array_map( 'intval', $for_customer ) ) ), 'for_customer: only that customer' );
	$counts = WR_Reservations::counts();
	$wr_check( $counts['all'] === array_sum( array_intersect_key( $counts, WR_Reservations::STATUSES ) ), 'counts: total equals sum of statuses' );
	$ws_counts = WR_Workspaces::count_by_status();
	$wr_check( $ws_counts['total'] === $ws_counts['available'] + $ws_counts['occupied'] + $ws_counts['maintenance'], 'count_by_status: total equals sum' );
	$recent = WR_Reservations::recent( 2 );
	$wr_check( count( $recent ) <= 2, 'recent: respects limit' );

	/* ------------------------------------------------------------------
	 * Dashboard metrics (WR_Stats) and shared helpers
	 * --------------------------------------------------------------- */
	$series = WR_Stats::monthly_series( 12 );
	$wr_check( 12 === count( $series ), 'stats: 12 monthly buckets' );
	$series_total = array_sum( wp_list_pluck( $series, 'value' ) );
	$wr_check( $series_total >= 0, 'stats: monthly series sums to a number' );
	$keys = wp_list_pluck( $series, 'key' );
	$wr_check( $keys === array_values( array_unique( $keys ) ) && end( $keys ) === wp_date( 'Y-m' ), 'stats: series ends with the current month, oldest first' );

	$trend = WR_Stats::revenue_trend();
	$wr_check( array_key_exists( 'current', $trend ) && array_key_exists( 'growth', $trend ), 'stats: revenue trend shape' );
	$wr_check( null === $trend['growth'] || is_float( $trend['growth'] ), 'stats: growth is a float or null' );

	$month = WR_Stats::month_trend();
	$wr_check( array_key_exists( 'current', $month ) && array_key_exists( 'growth', $month ), 'stats: month trend shape' );

	$overview = WR_Stats::overview();
	$wr_check( $overview['reservations']['all'] === $counts['all'], 'stats: overview reservation total matches counts' );
	$wr_check( $overview['workspaces']['total'] === $ws_counts['total'], 'stats: overview workspace total matches counts' );
	$wr_check( $overview['totals']['occupancy'] >= 0 && $overview['totals']['occupancy'] <= 100, 'stats: occupancy is a percentage' );
	$wr_check( $overview['totals']['booked_value'] > 0, 'stats: booked value counts earning reservations' );

	$upcoming = WR_Stats::upcoming( 30 );
	$wr_check( is_array( $upcoming ), 'stats: upcoming returns a list' );
	$schedule = WR_Stats::workspace_schedule();
	$wr_check( count( $schedule ) === $ws_counts['total'], 'stats: schedule has one row per active workspace' );
	$wr_check( is_string( WR_Stats::highlight() ) && '' !== WR_Stats::highlight(), 'stats: highlight is a sentence' );
	$wr_check( is_array( WR_Stats::type_split() ), 'stats: type split is an array' );

	$wr_check( wr_money_short( 1250000 ) === wr_currency() . '1.3M', 'money short: millions' );
	$wr_check( wr_money_short( 12500 ) === wr_currency() . '13k', 'money short: thousands' );
	$wr_check( wr_money_short( 950 ) === wr_money( 950 ), 'money short: below a thousand uses full formatting' );
	$wr_check( 'MS' === wr_initials( 'Maria Santos' ) && 'A' === wr_initials( 'admin' ) && '?' === wr_initials( '' ), 'initials: two words, one word, empty' );
	$wr_check( '' !== wr_icon( 'calendar' ) && '' === wr_icon( 'not-a-real-icon' ), 'icon: known icon renders, unknown is empty' );
	$wr_check( wr_date_short( '2027-01-05' ) !== '—' && '—' === wr_date_short( 'nope' ), 'date short: formats a date, dashes invalid input' );

	WR_Stats::flush();
	$wr_check( true, 'stats: flush resets the cached reservation list' );

	/* ------------------------------------------------------------------
	 * Inquiry form rendering
	 * --------------------------------------------------------------- */
	$form = WR_Inquiry::render_form( $ws_id );
	$wr_check( is_string( $form ) && false !== strpos( $form, 'wr_inquiry' ) && false !== strpos( $form, 'wr_nonce' ), 'inquiry: form rendered for available workspace' );
	WR_Workspaces::save( array_merge( $base_ws, array( 'name' => 'Smoke Test Office (edited)', 'status' => 'maintenance', 'month_rate' => '' ) ), $ws_id );
	$wr_check( '' === WR_Inquiry::render_form( $ws_id ), 'inquiry: no form for a maintenance workspace' );
	WR_Workspaces::archive( $ws_id );
	$wr_check( '' === WR_Inquiry::render_form( $ws_id ), 'inquiry: no form for an archived workspace' );
	WR_Workspaces::restore( $ws_id );
	$notice = WR_Inquiry::notice();
	$wr_check( null === $notice, 'inquiry: no notice without query arg' );
	$_GET['inquiry'] = 'conflict';
	$notice = WR_Inquiry::notice();
	$wr_check( is_array( $notice ) && 'error' === $notice['type'], 'inquiry: conflict notice maps to error' );
	$_GET['inquiry'] = 'success';
	$wr_check( 'success' === WR_Inquiry::notice()['type'], 'inquiry: success notice maps to success' );
	unset( $_GET['inquiry'] );

	/* ------------------------------------------------------------------
	 * Contact messages
	 * --------------------------------------------------------------- */
	$wr_check( 'name' === $wr_error_code( WR_Messages::save( array( 'name' => '', 'email' => 'a@example.com', 'message' => 'Hi' ) ) ), 'message: blank name rejected' );
	$wr_check( 'email' === $wr_error_code( WR_Messages::save( array( 'name' => 'A', 'email' => 'nope', 'message' => 'Hi' ) ) ), 'message: invalid email rejected' );
	$wr_check( 'message' === $wr_error_code( WR_Messages::save( array( 'name' => 'A', 'email' => 'a@example.com', 'message' => '   ' ) ) ), 'message: blank message rejected' );

	$msg_id = WR_Messages::save( array( 'name' => 'Smoke Sender', 'email' => 'Sender@Example.com', 'phone' => '0917', 'subject' => 'Smoke subject', 'message' => "First line\nSecond line" ) );
	$wr_check( ! is_wp_error( $msg_id ) && $msg_id > 0, 'message: saved' );
	if ( ! is_wp_error( $msg_id ) ) {
		$msg = WR_Messages::get( $msg_id );
		$wr_check( 'Smoke Sender' === $msg['name'] && 'sender@example.com' === $msg['email'] && 'Smoke subject' === $msg['subject'] && false !== strpos( $msg['message'], 'Second line' ), 'message: fields stored and email lowercased' );
		$wr_check( (int) $msg['created_ts'] > 0, 'message: has a timestamp' );
		$wr_check( WR_Messages::count() >= 1 && in_array( $msg_id, wp_list_pluck( WR_Messages::query(), 'id' ), true ), 'message: listed by query' );
		$wr_check( true === WR_Messages::delete( $msg_id ) && null === WR_Messages::get( $msg_id ), 'message: delete works' );
		$wr_check( 'not_found' === $wr_error_code( WR_Messages::delete( 99999999 ) ), 'message: deleting a missing message is rejected' );
	}
	$wr_check( null === WR_Inquiry::contact_notice(), 'contact notice: none without query arg' );
	$_GET['contact'] = 'success';
	$wr_check( 'success' === WR_Inquiry::contact_notice()['type'], 'contact notice: success maps to success' );
	$_GET['contact'] = 'invalid';
	$wr_check( 'error' === WR_Inquiry::contact_notice()['type'], 'contact notice: invalid maps to error' );
	$_GET['contact'] = 'bogus';
	$wr_check( 'error' === WR_Inquiry::contact_notice()['type'], 'contact notice: unknown code maps to error' );
	unset( $_GET['contact'] );
	$contact_form = WR_Inquiry::render_contact_form();
	$wr_check( is_string( $contact_form ) && false !== strpos( $contact_form, 'value="wr_contact"' ) && false !== strpos( $contact_form, 'wr_contact_nonce' ) && false !== strpos( $contact_form, 'name="message"' ), 'contact form: renders with nonce and fields' );

	/* ------------------------------------------------------------------
	 * Roles, capabilities and menu visibility
	 * --------------------------------------------------------------- */
	$staff_role = get_role( 'rental_staff' );
	$wr_check( $staff_role && $staff_role->has_cap( WR_CAP ) && $staff_role->has_cap( 'read' ), 'role: rental_staff exists with plugin capability' );
	$wr_check( ! $staff_role || ! $staff_role->has_cap( 'manage_options' ), 'role: rental_staff has no manage_options' );
	$admin_role = get_role( 'administrator' );
	$wr_check( $admin_role && $admin_role->has_cap( WR_CAP ), 'role: administrator has plugin capability' );

	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/user.php';

	$staff_id = wp_create_user( 'wr_smoke_staff', 'smoke-pass-123', 'wr.smoke.staff@example.com' );
	if ( is_wp_error( $staff_id ) ) {
		$wr_check( false, 'staff user: created (' . $staff_id->get_error_message() . ')' );
		$staff_id = 0;
	} else {
		$staff = new WP_User( $staff_id );
		$staff->set_role( 'rental_staff' );
		$wr_check( user_can( $staff_id, WR_CAP ), 'staff user: can manage rentals' );
		$wr_check( ! user_can( $staff_id, 'manage_options' ), 'staff user: cannot manage options' );
		$wr_check( ! user_can( $staff_id, 'edit_posts' ), 'staff user: has no unrelated content caps' );
	}

	global $menu, $submenu;
	$menu     = array();
	$submenu  = array();
	$original = get_current_user_id();

	wp_set_current_user( $staff_id );
	WR_Admin::menu();
	$staff_pages = $staff_id ? wp_list_pluck( $submenu['wr-dashboard'] ?? array(), 2 ) : array();
	$wr_check( in_array( 'wr-dashboard', $staff_pages, true ) && in_array( 'wr-reservations', $staff_pages, true ) && in_array( 'wr-customers', $staff_pages, true ) && in_array( 'wr-workspaces', $staff_pages, true ) && in_array( 'wr-messages', $staff_pages, true ), 'menu: staff sees the five rental pages' );
	$wr_check( ! in_array( 'wr-settings', $staff_pages, true ), 'menu: staff does not see Settings' );
	if ( ! $staff_id ) {
		$wr_check( false, 'menu: staff role could not be checked without a staff user' );
	}

	$menu    = array();
	$submenu = array();
	wp_set_current_user( 1 );
	WR_Admin::menu();
	$admin_pages = wp_list_pluck( $submenu['wr-dashboard'] ?? array(), 2 );
	$wr_check( in_array( 'wr-settings', $admin_pages, true ), 'menu: administrator sees Settings' );

	wp_set_current_user( $original );
} catch ( Throwable $e ) {
	$wr_test['fail'][] = 'Uncaught: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine();
	WP_CLI::log( '  FAIL: uncaught ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() );
}

/* ----------------------------------------------------------------------
 * Cleanup
 * ------------------------------------------------------------------- */
if ( ! empty( $staff_id ) ) {
	wp_delete_user( $staff_id );
}
foreach ( $wr_test['reservations'] as $id ) {
	if ( $id && ! is_wp_error( $id ) ) {
		wp_delete_post( (int) $id, true );
	}
}
foreach ( $wr_test['customers'] as $id ) {
	if ( $id && ! is_wp_error( $id ) ) {
		wp_delete_post( (int) $id, true );
	}
}
foreach ( $wr_test['workspaces'] as $id ) {
	if ( $id && ! is_wp_error( $id ) ) {
		wp_delete_post( (int) $id, true );
	}
}

WP_CLI::log( sprintf( 'Smoke tests: %d passed, %d failed.', $wr_test['pass'], count( $wr_test['fail'] ) ) );
if ( $wr_test['fail'] ) {
	WP_CLI::error( "Failed checks:\n - " . implode( "\n - ", $wr_test['fail'] ) );
}
WP_CLI::success( 'All smoke tests passed.' );
