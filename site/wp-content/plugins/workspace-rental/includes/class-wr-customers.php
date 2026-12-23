<?php
/**
 * Customers: internal records only (no WordPress accounts).
 */

defined( 'ABSPATH' ) || exit;

class WR_Customers {

	const POST_TYPE = 'wr_customer';

	/**
	 * Registers the private customer post type.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => 'Customers',
					'singular_name' => 'Customer',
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
	 * Returns a customer as an array, or null when the ID is not a customer.
	 */
	public static function get( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}
		return array(
			'id'       => (int) $post->ID,
			'name'     => $post->post_title,
			'email'    => (string) get_post_meta( $post->ID, '_wr_email', true ),
			'phone'    => (string) get_post_meta( $post->ID, '_wr_phone', true ),
			'company'  => (string) get_post_meta( $post->ID, '_wr_company', true ),
			'notes'    => (string) get_post_meta( $post->ID, '_wr_notes', true ),
			'archived' => 'publish' !== $post->post_status,
			'created'  => (string) get_the_date( 'M j, Y', $post ),
		);
	}

	/**
	 * Sanitizes raw form input.
	 */
	public static function sanitize( $input ) {
		return array(
			'name'    => sanitize_text_field( $input['name'] ?? '' ),
			'email'   => strtolower( sanitize_email( $input['email'] ?? '' ) ),
			'phone'   => sanitize_text_field( $input['phone'] ?? '' ),
			'company' => sanitize_text_field( $input['company'] ?? '' ),
			'notes'   => sanitize_textarea_field( $input['notes'] ?? '' ),
		);
	}

	/**
	 * Validates sanitized customer data. Email must be unique among active customers.
	 */
	public static function validate( $data, $id = 0 ) {
		if ( '' === $data['name'] ) {
			return new WP_Error( 'name', 'Please enter the customer name.' );
		}
		if ( ! is_email( $data['email'] ) ) {
			return new WP_Error( 'email', 'Please enter a valid email address.' );
		}
		$existing = self::find_by_email( $data['email'] );
		if ( $existing && (int) $existing !== (int) $id ) {
			return new WP_Error( 'duplicate', 'A customer with that email already exists.' );
		}
		return true;
	}

	/**
	 * Creates or updates a customer. Returns the ID or a WP_Error.
	 */
	public static function save( $input, $id = 0 ) {
		$id = (int) $id;
		if ( $id && ! self::get( $id ) ) {
			return new WP_Error( 'not_found', 'Customer not found.' );
		}

		$data  = self::sanitize( $input );
		$check = self::validate( $data, $id );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$postarr = array(
			'post_type'  => self::POST_TYPE,
			'post_title' => $data['name'],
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
		update_post_meta( $result, '_wr_email', $data['email'] );
		update_post_meta( $result, '_wr_phone', $data['phone'] );
		update_post_meta( $result, '_wr_company', $data['company'] );
		update_post_meta( $result, '_wr_notes', $data['notes'] );

		return $result;
	}

	/**
	 * Finds an active customer ID by email, or 0.
	 */
	public static function find_by_email( $email ) {
		$ids = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_wr_email',
				'meta_value'     => strtolower( trim( (string) $email ) ),
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Archives a customer (hidden from active lists and booking reuse; history kept).
	 */
	public static function archive( $id ) {
		if ( ! self::get( $id ) ) {
			return new WP_Error( 'not_found', 'Customer not found.' );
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
	 * Restores an archived customer.
	 */
	public static function restore( $id ) {
		if ( ! self::get( $id ) ) {
			return new WP_Error( 'not_found', 'Customer not found.' );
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
	 * Permanently deletes a customer that has no reservations.
	 */
	public static function delete( $id ) {
		if ( ! self::get( $id ) ) {
			return new WP_Error( 'not_found', 'Customer not found.' );
		}
		if ( self::has_reservations( $id ) ) {
			return new WP_Error( 'has_reservations', 'This customer has reservations, so they can only be archived.' );
		}
		wp_delete_post( (int) $id, true );
		return true;
	}

	/**
	 * True when any reservation references the customer.
	 */
	public static function has_reservations( $id ) {
		$ids = get_posts(
			array(
				'post_type'      => WR_Reservations::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_wr_customer_id',
				'meta_value'     => (int) $id,
			)
		);
		return ! empty( $ids );
	}

	/**
	 * Active (or archived) customers for the dashboard, ordered by name.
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
}
