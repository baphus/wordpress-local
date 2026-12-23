<?php
/**
 * Workspaces: a custom post type with structured meta (rates, status, amenities).
 * One post is one rentable unit.
 */

defined( 'ABSPATH' ) || exit;

class WR_Workspaces {

	const POST_TYPE = 'wr_workspace';

	const TYPES = array(
		'private_office' => 'Private Office',
		'dedicated_desk' => 'Dedicated Desk',
		'other'          => 'Other',
	);

	const STATUSES = array(
		'available'   => 'Available',
		'occupied'    => 'Occupied',
		'maintenance' => 'Maintenance',
	);

	const AMENITIES = array(
		'wifi'    => 'Wi-Fi',
		'aircon'  => 'Air conditioning',
		'power'   => 'Power outlets',
		'meeting' => 'Meeting room access',
		'printer' => 'Printer & scanner',
		'storage' => 'Lockable storage',
		'access'  => '24/7 access',
		'kitchen' => 'Pantry & coffee',
	);

	/**
	 * Registers the public workspace post type and its /workspaces/ archive.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => 'Workspaces',
					'singular_name' => 'Workspace',
				),
				'public'              => true,
				'publicly_queryable'  => true,
				'has_archive'         => 'workspaces',
				'rewrite'             => array(
					'slug'       => 'workspaces',
					'with_front' => false,
				),
				'show_ui'             => false,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false,
				'exclude_from_search' => false,
				'supports'            => array( 'title', 'thumbnail' ),
			)
		);
	}

	/**
	 * Returns a workspace as an array, or null when the ID is not a workspace.
	 */
	public static function get( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}

		$amenities = get_post_meta( $post->ID, '_wr_amenities', true );
		$status    = (string) get_post_meta( $post->ID, '_wr_status', true );
		$type      = (string) get_post_meta( $post->ID, '_wr_type', true );
		$photo_id  = (int) get_post_thumbnail_id( $post->ID );

		return array(
			'id'           => (int) $post->ID,
			'name'         => $post->post_title,
			'type'         => $type,
			'type_label'   => self::TYPES[ $type ] ?? 'Other',
			'capacity'     => (int) get_post_meta( $post->ID, '_wr_capacity', true ),
			'description'  => $post->post_content,
			'amenities'    => is_array( $amenities ) ? $amenities : array(),
			'day_rate'     => (float) get_post_meta( $post->ID, '_wr_day_rate', true ),
			'month_rate'   => (float) get_post_meta( $post->ID, '_wr_month_rate', true ),
			'status'       => $status,
			'status_label' => self::STATUSES[ $status ] ?? ucfirst( $status ),
			'archived'     => 'publish' !== $post->post_status,
			'photo_id'     => $photo_id,
			'photo_url'    => $photo_id ? (string) get_the_post_thumbnail_url( $post->ID, 'large' ) : '',
			'url'          => (string) get_permalink( $post->ID ),
		);
	}

	/**
	 * Turns a blank rate into 0.0 and anything invalid or negative into -1.0.
	 */
	private static function parse_rate( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return 0.0;
		}
		if ( ! is_numeric( $value ) ) {
			return -1.0;
		}
		$value = round( (float) $value, 2 );
		return $value < 0 ? -1.0 : $value;
	}

	/**
	 * Sanitizes raw form input into the workspace data shape.
	 */
	public static function sanitize( $input ) {
		$type    = sanitize_key( $input['type'] ?? '' );
		$status  = sanitize_key( $input['status'] ?? 'available' );
		$picked  = array_map( 'sanitize_key', (array) ( $input['amenities'] ?? array() ) );

		return array(
			'name'        => sanitize_text_field( $input['name'] ?? '' ),
			'type'        => $type,
			'capacity'    => absint( $input['capacity'] ?? 0 ),
			'description' => sanitize_textarea_field( $input['description'] ?? '' ),
			'amenities'   => array_values( array_intersect( array_keys( self::AMENITIES ), $picked ) ),
			'day_rate'    => self::parse_rate( $input['day_rate'] ?? '' ),
			'month_rate'  => self::parse_rate( $input['month_rate'] ?? '' ),
			'status'      => $status,
		);
	}

	/**
	 * Validates sanitized workspace data.
	 */
	public static function validate( $data ) {
		if ( '' === $data['name'] ) {
			return new WP_Error( 'name', 'Please enter a workspace name.' );
		}
		if ( ! isset( self::TYPES[ $data['type'] ] ) ) {
			return new WP_Error( 'type', 'Please choose a workspace type.' );
		}
		if ( $data['capacity'] < 1 ) {
			return new WP_Error( 'capacity', 'Capacity must be at least 1.' );
		}
		if ( $data['day_rate'] < 0 ) {
			return new WP_Error( 'day_rate', 'The daily rate must be a positive number, or blank.' );
		}
		if ( $data['month_rate'] < 0 ) {
			return new WP_Error( 'month_rate', 'The monthly rate must be a positive number, or blank.' );
		}
		if ( 0.0 === $data['day_rate'] && 0.0 === $data['month_rate'] ) {
			return new WP_Error( 'rates', 'Set at least one rate: daily or monthly.' );
		}
		if ( ! isset( self::STATUSES[ $data['status'] ] ) ) {
			return new WP_Error( 'status', 'Please choose a workspace status.' );
		}
		return true;
	}

	/**
	 * Creates or updates a workspace. Returns the ID or a WP_Error.
	 */
	public static function save( $input, $id = 0 ) {
		$id = (int) $id;
		if ( $id && ! self::get( $id ) ) {
			return new WP_Error( 'not_found', 'Workspace not found.' );
		}

		$data  = self::sanitize( $input );
		$check = self::validate( $data );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$postarr = array(
			'post_type'    => self::POST_TYPE,
			'post_title'   => $data['name'],
			'post_content' => $data['description'],
		);

		if ( $id ) {
			$postarr['ID'] = $id;
			$result        = wp_update_post( $postarr, true );
		} else {
			$postarr['post_status'] = 'publish';
			$result                 = wp_insert_post( $postarr, true );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$result = (int) $result;
		update_post_meta( $result, '_wr_type', $data['type'] );
		update_post_meta( $result, '_wr_capacity', $data['capacity'] );
		update_post_meta( $result, '_wr_amenities', $data['amenities'] );
		update_post_meta( $result, '_wr_day_rate', $data['day_rate'] );
		update_post_meta( $result, '_wr_month_rate', $data['month_rate'] );
		update_post_meta( $result, '_wr_status', $data['status'] );

		return $result;
	}

	/**
	 * Archives a workspace (sets the post to draft; it disappears from the public site).
	 */
	public static function archive( $id ) {
		if ( ! self::get( $id ) ) {
			return new WP_Error( 'not_found', 'Workspace not found.' );
		}
		wp_update_post(
			array(
				'ID'          => (int) $id,
				'post_status' => 'draft',
			)
		);
		return true;
	}

	/**
	 * Restores an archived workspace back to the public site.
	 */
	public static function restore( $id ) {
		if ( ! self::get( $id ) ) {
			return new WP_Error( 'not_found', 'Workspace not found.' );
		}
		wp_update_post(
			array(
				'ID'          => (int) $id,
				'post_status' => 'publish',
			)
		);
		return true;
	}

	/**
	 * Permanently deletes a workspace that has no reservations.
	 */
	public static function delete( $id ) {
		if ( ! self::get( $id ) ) {
			return new WP_Error( 'not_found', 'Workspace not found.' );
		}
		if ( self::has_reservations( $id ) ) {
			return new WP_Error( 'has_reservations', 'This workspace has reservations, so it can only be archived.' );
		}
		wp_delete_post( (int) $id, true );
		return true;
	}

	/**
	 * True when any reservation (in any status) references the workspace.
	 */
	public static function has_reservations( $id ) {
		$ids = get_posts(
			array(
				'post_type'      => WR_Reservations::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_wr_workspace_id',
				'meta_value'     => (int) $id,
			)
		);
		return ! empty( $ids );
	}

	/**
	 * Active (or archived) workspaces for the dashboard, ordered by name.
	 */
	public static function query( $archived = false ) {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => $archived ? 'draft' : 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		return array_map( array( __CLASS__, 'get' ), $posts );
	}

	/**
	 * All published workspaces (public archive).
	 */
	public static function published() {
		return self::query( false );
	}

	/**
	 * Published workspaces whose status is Available.
	 */
	public static function available( $limit = -1 ) {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'meta_key'       => '_wr_status',
				'meta_value'     => 'available',
			)
		);
		return array_map( array( __CLASS__, 'get' ), $posts );
	}

	/**
	 * Counts of active workspaces by status plus a total.
	 */
	public static function count_by_status() {
		$counts = array_fill_keys( array_keys( self::STATUSES ), 0 );
		foreach ( self::query( false ) as $workspace ) {
			if ( isset( $counts[ $workspace['status'] ] ) ) {
				$counts[ $workspace['status'] ]++;
			}
		}
		$counts = array_merge( array( 'total' => array_sum( $counts ) ), $counts );
		return $counts;
	}
}
