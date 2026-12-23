<?php
/**
 * Contact messages: notes from the public contact form, kept for staff in the
 * dashboard (Rentals → Messages). Not linked to customers or reservations.
 */

defined( 'ABSPATH' ) || exit;

class WR_Messages {

	const POST_TYPE = 'wr_message';

	/**
	 * Registers the private message post type.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => 'Messages',
					'singular_name' => 'Message',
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
	 * Returns a message as an array, or null when the ID is not a message.
	 */
	public static function get( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}
		return array(
			'id'      => (int) $post->ID,
			'name'    => $post->post_title,
			'email'   => (string) get_post_meta( $post->ID, '_wr_email', true ),
			'phone'   => (string) get_post_meta( $post->ID, '_wr_phone', true ),
			'subject' => (string) get_post_meta( $post->ID, '_wr_subject', true ),
			'message' => $post->post_content,
			'created' => (string) get_the_date( 'M j, Y g:i a', $post ),
			'created_ts' => (int) get_post_timestamp( $post ),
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
			'subject' => sanitize_text_field( $input['subject'] ?? '' ),
			'message' => sanitize_textarea_field( $input['message'] ?? '' ),
		);
	}

	/**
	 * Validates sanitized message data.
	 */
	public static function validate( $data ) {
		if ( '' === $data['name'] ) {
			return new WP_Error( 'name', 'Please enter your name.' );
		}
		if ( ! is_email( $data['email'] ) ) {
			return new WP_Error( 'email', 'Please enter a valid email address.' );
		}
		if ( '' === $data['message'] ) {
			return new WP_Error( 'message', 'Please write a short message.' );
		}
		return true;
	}

	/**
	 * Stores a message. Returns the ID or a WP_Error.
	 */
	public static function save( $input ) {
		$data  = self::sanitize( $input );
		$check = self::validate( $data );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$result = wp_insert_post(
			array(
				'post_type'    => self::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => $data['name'],
				'post_content' => $data['message'],
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$result = (int) $result;
		update_post_meta( $result, '_wr_email', $data['email'] );
		update_post_meta( $result, '_wr_phone', $data['phone'] );
		update_post_meta( $result, '_wr_subject', $data['subject'] );

		return $result;
	}

	/**
	 * Messages for the dashboard, newest first.
	 */
	public static function query() {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		return array_map( array( __CLASS__, 'get' ), $posts );
	}

	/**
	 * Permanently deletes a message.
	 */
	public static function delete( $id ) {
		if ( ! self::get( $id ) ) {
			return new WP_Error( 'not_found', 'Message not found.' );
		}
		wp_delete_post( (int) $id, true );
		return true;
	}

	/**
	 * Number of stored messages.
	 */
	public static function count() {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		return count( $posts );
	}
}
