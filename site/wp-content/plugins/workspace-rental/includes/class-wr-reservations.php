<?php
/**
 * Reservations: links a customer to a workspace for a date range.
 * Status, dates and amount live in post meta; Pending, Approved and Occupied
 * reservations block overlapping dates for the same workspace.
 */

defined( 'ABSPATH' ) || exit;

class WR_Reservations {

	const POST_TYPE = 'wr_reservation';

	const STATUSES = array(
		'pending'   => 'Pending',
		'approved'  => 'Approved',
		'rejected'  => 'Rejected',
		'occupied'  => 'Occupied',
		'completed' => 'Completed',
		'cancelled' => 'Cancelled',
	);

	/**
	 * Statuses that make a date range unavailable for the workspace.
	 */
	const BLOCKING = array( 'pending', 'approved', 'occupied' );

	const TYPES = array(
		'day'   => 'Daily',
		'month' => 'Monthly',
	);

	/**
	 * Registers the private reservation post type.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => 'Reservations',
					'singular_name' => 'Reservation',
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_rest'        => false,
				'query_var'           => false,
				'rewrite'             => false,
				'supports'            => array( 'title' ),
			)
		);
	}

	/**
	 * Number of billed units: inclusive days, or whole months (minimum 1).
	 */
	public static function units( $type, $start, $end ) {
		$s = new DateTimeImmutable( $start );
		$e = new DateTimeImmutable( $end );

		if ( 'day' === $type ) {
			return (int) $s->diff( $e )->days + 1;
		}

		$months = ( (int) $e->format( 'Y' ) - (int) $s->format( 'Y' ) ) * 12 + ( (int) $e->format( 'n' ) - (int) $s->format( 'n' ) );
		if ( (int) $e->format( 'j' ) < (int) $s->format( 'j' ) ) {
			$months--;
		}
		return max( 1, $months );
	}

	/**
	 * Rate for a rental type on a workspace (0 when that type isn't offered).
	 */
	public static function rate_for( $type, $workspace ) {
		if ( 'day' === $type ) {
			return (float) $workspace['day_rate'];
		}
		if ( 'month' === $type ) {
			return (float) $workspace['month_rate'];
		}
		return 0.0;
	}

	/**
	 * Suggested amount: rate x units for the given dates.
	 */
	public static function suggest_amount( $workspace, $type, $start, $end ) {
		$rate = self::rate_for( $type, $workspace );
		if ( $rate <= 0 ) {
			return 0.0;
		}
		return round( self::units( $type, $start, $end ) * $rate, 2 );
	}

	/**
	 * ID of a blocking reservation that overlaps the range, or 0 when free.
	 */
	public static function has_conflict( $workspace_id, $start, $end, $exclude_id = 0 ) {
		$args = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'     => '_wr_workspace_id',
					'value'   => (int) $workspace_id,
					'compare' => '=',
					'type'    => 'NUMERIC',
				),
				array(
					'key'     => '_wr_status',
					'value'   => self::BLOCKING,
					'compare' => 'IN',
				),
				array(
					'key'     => '_wr_start',
					'value'   => $end,
					'compare' => '<=',
				),
				array(
					'key'     => '_wr_end',
					'value'   => $start,
					'compare' => '>=',
				),
			),
		);

		if ( $exclude_id ) {
			$args['post__not_in'] = array( (int) $exclude_id );
		}

		$ids = get_posts( $args );
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Returns a reservation as an array, or null when the ID is not a reservation.
	 */
	public static function get( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}

		$customer_id  = (int) get_post_meta( $post->ID, '_wr_customer_id', true );
		$workspace_id = (int) get_post_meta( $post->ID, '_wr_workspace_id', true );
		$customer     = WR_Customers::get( $customer_id );
		$workspace    = WR_Workspaces::get( $workspace_id );
		$type         = (string) get_post_meta( $post->ID, '_wr_rental_type', true );
		$status       = (string) get_post_meta( $post->ID, '_wr_status', true );
		$start        = (string) get_post_meta( $post->ID, '_wr_start', true );
		$end          = (string) get_post_meta( $post->ID, '_wr_end', true );

		return array(
			'id'             => (int) $post->ID,
			'customer_id'    => $customer_id,
			'customer_name'  => $customer ? $customer['name'] : 'Unknown customer',
			'workspace_id'   => $workspace_id,
			'workspace_name' => $workspace ? $workspace['name'] : 'Unknown workspace',
			'rental_type'    => $type,
			'type_label'     => self::TYPES[ $type ] ?? ucfirst( $type ),
			'start'          => $start,
			'end'            => $end,
			'amount'         => (float) get_post_meta( $post->ID, '_wr_amount', true ),
			'status'         => $status,
			'status_label'   => self::STATUSES[ $status ] ?? ucfirst( $status ),
			'notes'          => (string) get_post_meta( $post->ID, '_wr_notes', true ),
			'units'          => ( wr_valid_date( $start ) && wr_valid_date( $end ) ) ? self::units( $type, $start, $end ) : 0,
			'created'        => (string) get_the_date( 'M j, Y', $post ),
		);
	}

	/**
	 * Sanitizes raw form input. A blank amount stays '' so save() can auto-calculate it.
	 */
	public static function sanitize( $input ) {
		$amount = trim( (string) ( $input['amount'] ?? '' ) );
		if ( '' !== $amount ) {
			$amount = ( is_numeric( $amount ) && (float) $amount >= 0 ) ? round( (float) $amount, 2 ) : -1.0;
		}

		return array(
			'customer_id'  => absint( $input['customer_id'] ?? 0 ),
			'workspace_id' => absint( $input['workspace_id'] ?? 0 ),
			'rental_type'  => sanitize_key( $input['rental_type'] ?? '' ),
			'start'        => sanitize_text_field( $input['start'] ?? '' ),
			'end'          => sanitize_text_field( $input['end'] ?? '' ),
			'amount'       => $amount,
			'status'       => sanitize_key( $input['status'] ?? 'pending' ),
			'notes'        => sanitize_textarea_field( $input['notes'] ?? '' ),
		);
	}

	/**
	 * Validates sanitized reservation data, including the overlap rule.
	 */
	public static function validate( $data, $id = 0 ) {
		$customer = WR_Customers::get( $data['customer_id'] );
		if ( ! $customer || $customer['archived'] ) {
			return new WP_Error( 'customer', 'Please choose an active customer.' );
		}

		$workspace = WR_Workspaces::get( $data['workspace_id'] );
		if ( ! $workspace || $workspace['archived'] ) {
			return new WP_Error( 'workspace', 'Please choose an active workspace.' );
		}

		if ( ! isset( self::TYPES[ $data['rental_type'] ] ) ) {
			return new WP_Error( 'rental_type', 'Please choose daily or monthly rental.' );
		}

		if ( ! wr_valid_date( $data['start'] ) || ! wr_valid_date( $data['end'] ) || $data['end'] < $data['start'] ) {
			return new WP_Error( 'dates', 'Please enter valid dates; the end date must be on or after the start date.' );
		}

		if ( self::rate_for( $data['rental_type'], $workspace ) <= 0 ) {
			return new WP_Error( 'rate', 'This workspace has no rate set for that rental type.' );
		}

		if ( ! is_numeric( $data['amount'] ) || (float) $data['amount'] < 0 ) {
			return new WP_Error( 'amount', 'The amount must be a positive number.' );
		}

		if ( ! isset( self::STATUSES[ $data['status'] ] ) ) {
			return new WP_Error( 'status', 'Please choose a reservation status.' );
		}

		if ( in_array( $data['status'], self::BLOCKING, true ) ) {
			$conflict = self::has_conflict( $data['workspace_id'], $data['start'], $data['end'], $id );
			if ( $conflict ) {
				return new WP_Error(
					'conflict',
					sprintf( 'Those dates overlap with reservation #%d. Choose different dates or resolve that reservation first.', $conflict ),
					array( 'conflict_id' => $conflict )
				);
			}
		}

		return true;
	}

	/**
	 * Creates or updates a reservation. Returns the ID or a WP_Error.
	 */
	public static function save( $input, $id = 0 ) {
		$id = (int) $id;
		if ( $id && ! self::get( $id ) ) {
			return new WP_Error( 'not_found', 'Reservation not found.' );
		}

		$data = self::sanitize( $input );

		if ( '' === $data['amount'] ) {
			$workspace = WR_Workspaces::get( $data['workspace_id'] );
			$dates_ok  = wr_valid_date( $data['start'] ) && wr_valid_date( $data['end'] ) && $data['end'] >= $data['start'];
			if ( $workspace && isset( self::TYPES[ $data['rental_type'] ] ) && $dates_ok ) {
				$data['amount'] = self::suggest_amount( $workspace, $data['rental_type'], $data['start'], $data['end'] );
			}
		}

		$check = self::validate( $data, $id );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$customer  = WR_Customers::get( $data['customer_id'] );
		$workspace = WR_Workspaces::get( $data['workspace_id'] );
		$postarr   = array(
			'post_type'   => self::POST_TYPE,
			'post_status' => 'publish',
			'post_title'  => sprintf( '%s — %s — %s', $customer['name'], $workspace['name'], $data['start'] ),
		);

		if ( $id ) {
			$postarr['ID'] = $id;
			$result        = wp_update_post( $postarr, true );
		} else {
			$result = wp_insert_post( $postarr, true );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$result = (int) $result;
		update_post_meta( $result, '_wr_customer_id', $data['customer_id'] );
		update_post_meta( $result, '_wr_workspace_id', $data['workspace_id'] );
		update_post_meta( $result, '_wr_rental_type', $data['rental_type'] );
		update_post_meta( $result, '_wr_start', $data['start'] );
		update_post_meta( $result, '_wr_end', $data['end'] );
		update_post_meta( $result, '_wr_amount', (float) $data['amount'] );
		update_post_meta( $result, '_wr_status', $data['status'] );
		update_post_meta( $result, '_wr_notes', $data['notes'] );

		return $result;
	}

	/**
	 * Changes only the status. Blocking statuses are re-checked for overlaps.
	 */
	public static function set_status( $id, $status ) {
		$reservation = self::get( $id );
		if ( ! $reservation ) {
			return new WP_Error( 'not_found', 'Reservation not found.' );
		}
		if ( ! isset( self::STATUSES[ $status ] ) ) {
			return new WP_Error( 'status', 'Unknown reservation status.' );
		}
		if ( in_array( $status, self::BLOCKING, true ) ) {
			$conflict = self::has_conflict( $reservation['workspace_id'], $reservation['start'], $reservation['end'], $reservation['id'] );
			if ( $conflict ) {
				return new WP_Error(
					'conflict',
					sprintf( 'Those dates overlap with reservation #%d. Choose different dates or resolve that reservation first.', $conflict ),
					array( 'conflict_id' => $conflict )
				);
			}
		}
		update_post_meta( $reservation['id'], '_wr_status', $status );
		return true;
	}

	/**
	 * Reservations for the dashboard, newest first, optionally filtered by status.
	 */
	public static function query( $status = '' ) {
		$args = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( $status && isset( self::STATUSES[ $status ] ) ) {
			$args['meta_key']   = '_wr_status';
			$args['meta_value'] = $status;
		}
		return array_map( array( __CLASS__, 'get' ), get_posts( $args ) );
	}

	/**
	 * Reservations belonging to one customer, newest first.
	 */
	public static function for_customer( $customer_id ) {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_key'       => '_wr_customer_id',
				'meta_value'     => (int) $customer_id,
			)
		);
		return array_map( array( __CLASS__, 'get' ), $posts );
	}

	/**
	 * Latest reservations for the dashboard.
	 */
	public static function recent( $limit = 5 ) {
		return array_slice( self::query(), 0, $limit );
	}

	/**
	 * Counts by status plus a total.
	 */
	public static function counts() {
		$counts = array_fill_keys( array_keys( self::STATUSES ), 0 );
		foreach ( self::query() as $reservation ) {
			if ( isset( $counts[ $reservation['status'] ] ) ) {
				$counts[ $reservation['status'] ]++;
			}
		}
		return array_merge( array( 'all' => array_sum( $counts ) ), $counts );
	}
}
