<?php
/**
 * Staff dashboard inside wp-admin, styled after the project design system.
 * Every page checks the plugin capability and every form is nonce-protected.
 * Form posts and missing-record redirects run on admin_init, before wp-admin
 * has sent any output, so redirects and validation errors work normally.
 */

defined( 'ABSPATH' ) || exit;

class WR_Admin {

	/**
	 * Validation errors kept for redisplay after a failed form post.
	 *
	 * @var array
	 */
	private static $form_errors = array();

	/**
	 * Raw posted values kept for redisplay after a failed form post (or the bad settings value).
	 *
	 * @var array|string|null
	 */
	private static $form_old = null;

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_admin_request' ) );
		add_action( 'admin_init', array( __CLASS__, 'limit_staff_admin' ) );
	}

	/**
	 * True when the current admin request is one of our pages.
	 */
	private static function is_plugin_page() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return 0 === strpos( $page, 'wr-' );
	}

	/**
	 * Sends rental staff to the rentals dashboard instead of the empty WP dashboard.
	 */
	public static function limit_staff_admin() {
		global $pagenow;

		if ( wp_doing_ajax() || ! is_user_logged_in() ) {
			return;
		}
		if ( current_user_can( 'manage_options' ) || ! current_user_can( WR_CAP ) ) {
			return;
		}
		if ( 'admin.php' === $pagenow && self::is_plugin_page() ) {
			return;
		}
		if ( in_array( $pagenow, array( 'admin-post.php', 'profile.php' ), true ) ) {
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=wr-dashboard' ) );
		exit;
	}

	/**
	 * Adds a body class so CSS can replace the default wp-admin chrome on our pages.
	 */
	public static function body_class( $classes ) {
		return self::is_plugin_page() ? $classes . ' wr-admin-page' : $classes;
	}

	/**
	 * Enqueues fonts, styles and the small amount of dashboard JS on our pages only.
	 */
	public static function assets() {
		if ( ! self::is_plugin_page() ) {
			return;
		}

		wp_enqueue_style( 'wr-font-heading', 'https://api.fontshare.com/v2/css?f[]=general-sans@600,700&display=swap', array(), null );
		wp_enqueue_style( 'wr-font-body', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500&family=JetBrains+Mono:wght@400&display=swap', array(), null );
		wp_enqueue_style( 'wr-admin', WR_URL . 'assets/admin.css', array( 'wr-font-heading', 'wr-font-body' ), WR_VERSION );
		wp_enqueue_script( 'wr-admin', WR_URL . 'assets/admin.js', array(), WR_VERSION, true );

		$rates = array();
		foreach ( WR_Workspaces::query( false ) as $workspace ) {
			$rates[ $workspace['id'] ] = array(
				'day'   => $workspace['day_rate'],
				'month' => $workspace['month_rate'],
			);
		}
		wp_localize_script(
			'wr-admin',
			'wrAdmin',
			array(
				'currency'   => wr_currency(),
				'workspaces' => $rates,
			)
		);
	}

	/**
	 * Registers the top-level menu and its pages.
	 */
	public static function menu() {
		add_menu_page( 'Rentals', 'Rentals', WR_CAP, 'wr-dashboard', array( __CLASS__, 'page_dashboard' ), 'dashicons-building', 3 );
		add_submenu_page( 'wr-dashboard', 'Dashboard', 'Dashboard', WR_CAP, 'wr-dashboard', array( __CLASS__, 'page_dashboard' ) );
		add_submenu_page( 'wr-dashboard', 'Workspaces', 'Workspaces', WR_CAP, 'wr-workspaces', array( __CLASS__, 'page_workspaces' ) );
		add_submenu_page( 'wr-dashboard', 'Customers', 'Customers', WR_CAP, 'wr-customers', array( __CLASS__, 'page_customers' ) );
		add_submenu_page( 'wr-dashboard', 'Reservations', 'Reservations', WR_CAP, 'wr-reservations', array( __CLASS__, 'page_reservations' ) );
		add_submenu_page( 'wr-dashboard', 'Settings', 'Settings', 'manage_options', 'wr-settings', array( __CLASS__, 'page_settings' ) );
	}

	/**
	 * Builds an admin URL for one of our pages.
	 */
	public static function url( $page, $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Reads a notice or error code from the query string and turns it into a message.
	 */
	private static function notice() {
		$type    = '';
		$message = '';

		if ( isset( $_GET['wr_notice'] ) ) {
			$map = array(
				'saved'    => 'Changes saved.',
				'created'  => 'Created successfully.',
				'archived' => 'Archived.',
				'restored' => 'Restored.',
				'deleted'  => 'Deleted.',
				'approved' => 'Reservation approved.',
				'rejected' => 'Reservation rejected.',
				'settings' => 'Settings saved.',
			);
			$code = sanitize_key( wp_unslash( $_GET['wr_notice'] ) );
			if ( isset( $map[ $code ] ) ) {
				$type    = 'success';
				$message = $map[ $code ];
			} elseif ( 'photo_error' === $code ) {
				$type    = 'error';
				$message = 'Saved, but the photo could not be uploaded. Use a JPG, PNG, GIF or WebP image.';
			}
		}

		if ( '' === $message && isset( $_GET['wr_error'] ) ) {
			$map  = array(
				'has_reservations' => 'This record has reservations, so it can only be archived.',
				'conflict'         => 'Those dates overlap with another blocking reservation.',
				'duplicate'        => 'A customer with that email already exists.',
				'not_found'        => 'Record not found.',
				'invalid'          => 'Invalid request.',
			);
			$code = sanitize_key( wp_unslash( $_GET['wr_error'] ) );
			if ( isset( $map[ $code ] ) ) {
				$type    = 'error';
				$message = $map[ $code ];
				$ref     = absint( $_GET['wr_ref'] ?? 0 );
				if ( 'conflict' === $code && $ref ) {
					$message = sprintf( 'Those dates overlap with reservation #%d.', $ref );
				}
			}
		}

		return $message ? array(
			'type'    => $type,
			'message' => $message,
		) : null;
	}

	/**
	 * Redirects back to a page with an error code in the query string.
	 */
	private static function error_redirect( $page, $error, $args = array() ) {
		$args['wr_error'] = is_wp_error( $error ) ? $error->get_error_code() : $error;
		if ( is_wp_error( $error ) ) {
			$data = $error->get_error_data();
			if ( is_array( $data ) && ! empty( $data['conflict_id'] ) ) {
				$args['wr_ref'] = $data['conflict_id'];
			}
		}
		wp_safe_redirect( self::url( $page, $args ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Request processing (admin_init, before any output)
	 * ------------------------------------------------------------------ */

	/**
	 * Routes POST actions and edition/view requests for missing records.
	 * Runs before wp-admin outputs its header, so wp_safe_redirect() works.
	 */
	public static function handle_admin_request() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! in_array( $page, array( 'wr-dashboard', 'wr-workspaces', 'wr-customers', 'wr-reservations', 'wr-settings' ), true ) ) {
			return;
		}

		// Every request to our pages requires the right capability (defense in depth).
		if ( 'wr-settings' === $page ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'You do not have permission to access this page.' );
			}
		} elseif ( ! current_user_can( WR_CAP ) ) {
			wp_die( 'You do not have permission to access this page.' );
		}

		$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		$post    = isset( $_POST['wr_action'] ) ? sanitize_key( wp_unslash( $_POST['wr_action'] ) ) : '';
		$is_post = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && '' !== $post;

		if ( 'wr-settings' === $page ) {
			if ( $is_post && 'save_settings' === $post ) {
				self::process_settings();
			}
			return;
		}

		if ( 'wr-workspaces' === $page ) {
			if ( 'new' === $action || 'edit' === $action ) {
				$id = 'edit' === $action ? absint( $_GET['id'] ?? 0 ) : 0;
				if ( 'edit' === $action && ( ! $id || ! WR_Workspaces::get( $id ) ) ) {
					self::error_redirect( 'wr-workspaces', 'not_found' );
				}
				if ( $is_post && 'save_workspace' === $post ) {
					self::process_workspace_save( $id );
				}
				return;
			}
			if ( $is_post ) {
				self::process_workspace_action();
			}
			return;
		}

		if ( 'wr-customers' === $page ) {
			if ( 'new' === $action || 'edit' === $action || 'view' === $action ) {
				$id = absint( $_GET['id'] ?? 0 );
				if ( 'new' !== $action && ( ! $id || ! WR_Customers::get( $id ) ) ) {
					self::error_redirect( 'wr-customers', 'not_found' );
				}
				if ( $is_post && in_array( $action, array( 'new', 'edit' ), true ) && 'save_customer' === $post ) {
					self::process_customer_save( 'edit' === $action ? $id : 0 );
				}
				return;
			}
			if ( $is_post ) {
				self::process_customer_action();
			}
			return;
		}

		if ( 'wr-reservations' === $page ) {
			if ( 'new' === $action || 'edit' === $action || 'view' === $action ) {
				$id = absint( $_GET['id'] ?? 0 );
				if ( 'new' !== $action && ( ! $id || ! WR_Reservations::get( $id ) ) ) {
					self::error_redirect( 'wr-reservations', 'not_found' );
				}
				if ( ! $is_post ) {
					return;
				}
				if ( in_array( $action, array( 'new', 'edit' ), true ) && 'save_reservation' === $post ) {
					self::process_reservation_save( 'edit' === $action ? $id : 0 );
				} elseif ( 'view' === $action && in_array( $post, array( 'approve_reservation', 'reject_reservation' ), true ) ) {
					self::process_reservation_status( array( 'action' => 'view', 'id' => $id ) );
				}
				return;
			}
			if ( $is_post ) {
				$filter = sanitize_key( wp_unslash( $_POST['wr_filter'] ?? '' ) );
				$back   = isset( WR_Reservations::STATUSES[ $filter ] ) ? array( 'status' => $filter ) : array();
				self::process_reservation_status( $back );
			}
		}
	}

	/**
	 * Saves a workspace from the add/edit form, or keeps the error for redisplay.
	 */
	private static function process_workspace_save( $id ) {
		check_admin_referer( 'wr_save_workspace' );

		// Raw input is kept for redisplay when validation fails.
		$old = array(
			'name'        => wp_unslash( $_POST['name'] ?? '' ),
			'type'        => wp_unslash( $_POST['type'] ?? '' ),
			'capacity'    => wp_unslash( $_POST['capacity'] ?? '' ),
			'description' => wp_unslash( $_POST['description'] ?? '' ),
			'amenities'   => array_map( 'sanitize_key', (array) wp_unslash( $_POST['amenities'] ?? array() ) ),
			'day_rate'    => wp_unslash( $_POST['day_rate'] ?? '' ),
			'month_rate'  => wp_unslash( $_POST['month_rate'] ?? '' ),
			'status'      => wp_unslash( $_POST['status'] ?? '' ),
		);

		$result = WR_Workspaces::save( $old, $id );
		if ( is_wp_error( $result ) ) {
			self::$form_errors[] = $result->get_error_message();
			self::$form_old      = $old;
			return;
		}

		if ( ! empty( $_POST['remove_photo'] ) ) {
			delete_post_thumbnail( $result );
		}
		$photo_ok = true;
		if ( ! empty( $_FILES['photo']['name'] ) ) {
			$photo_ok = self::handle_photo( $result );
		}
		$notice = $photo_ok ? ( $id ? 'saved' : 'created' ) : 'photo_error';
		wp_safe_redirect(
			self::url(
				'wr-workspaces',
				array(
					'action'    => 'edit',
					'id'        => $result,
					'wr_notice' => $notice,
				)
			)
		);
		exit;
	}

	/**
	 * Archive, restore or delete a workspace from the list.
	 */
	private static function process_workspace_action() {
		check_admin_referer( 'wr_item_action' );
		$id     = absint( $_POST['id'] ?? 0 );
		$act    = sanitize_key( wp_unslash( $_POST['wr_action'] ) );
		$keep   = ! empty( $_GET['archived'] ) ? array( 'archived' => 1 ) : array();
		$notice = '';

		if ( 'archive_workspace' === $act ) {
			$result = WR_Workspaces::archive( $id );
			$notice = 'archived';
		} elseif ( 'restore_workspace' === $act ) {
			$result = WR_Workspaces::restore( $id );
			$notice = 'restored';
		} elseif ( 'delete_workspace' === $act ) {
			$result = WR_Workspaces::delete( $id );
			$notice = 'deleted';
		} else {
			$result = new WP_Error( 'invalid', 'Invalid request.' );
		}

		if ( is_wp_error( $result ) ) {
			self::error_redirect( 'wr-workspaces', $result, $keep );
		}
		wp_safe_redirect( self::url( 'wr-workspaces', array_merge( $keep, array( 'wr_notice' => $notice ) ) ) );
		exit;
	}

	/**
	 * Stores an uploaded workspace photo as the featured image.
	 * Only real images are accepted.
	 */
	private static function handle_photo( $workspace_id ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment_id = media_handle_upload( 'photo', $workspace_id );
		if ( is_wp_error( $attachment_id ) ) {
			return false;
		}
		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			wp_delete_attachment( $attachment_id, true );
			return false;
		}
		set_post_thumbnail( $workspace_id, $attachment_id );
		return true;
	}

	/**
	 * Saves a customer from the add/edit form, or keeps the error for redisplay.
	 */
	private static function process_customer_save( $id ) {
		check_admin_referer( 'wr_save_customer' );

		$old = array(
			'name'    => wp_unslash( $_POST['name'] ?? '' ),
			'email'   => wp_unslash( $_POST['email'] ?? '' ),
			'phone'   => wp_unslash( $_POST['phone'] ?? '' ),
			'company' => wp_unslash( $_POST['company'] ?? '' ),
			'notes'   => wp_unslash( $_POST['notes'] ?? '' ),
		);

		$result = WR_Customers::save( $old, $id );
		if ( is_wp_error( $result ) ) {
			self::$form_errors[] = $result->get_error_message();
			self::$form_old      = $old;
			return;
		}

		wp_safe_redirect(
			self::url(
				'wr-customers',
				array(
					'action'    => 'view',
					'id'        => $result,
					'wr_notice' => $id ? 'saved' : 'created',
				)
			)
		);
		exit;
	}

	/**
	 * Archive, restore or delete a customer from the list.
	 */
	private static function process_customer_action() {
		check_admin_referer( 'wr_item_action' );
		$id     = absint( $_POST['id'] ?? 0 );
		$act    = sanitize_key( wp_unslash( $_POST['wr_action'] ) );
		$keep   = ! empty( $_GET['archived'] ) ? array( 'archived' => 1 ) : array();
		$notice = '';

		if ( 'archive_customer' === $act ) {
			$result = WR_Customers::archive( $id );
			$notice = 'archived';
		} elseif ( 'restore_customer' === $act ) {
			$result = WR_Customers::restore( $id );
			$notice = 'restored';
		} elseif ( 'delete_customer' === $act ) {
			$result = WR_Customers::delete( $id );
			$notice = 'deleted';
		} else {
			$result = new WP_Error( 'invalid', 'Invalid request.' );
		}

		if ( is_wp_error( $result ) ) {
			self::error_redirect( 'wr-customers', $result, $keep );
		}
		wp_safe_redirect( self::url( 'wr-customers', array_merge( $keep, array( 'wr_notice' => $notice ) ) ) );
		exit;
	}

	/**
	 * Saves a reservation from the add/edit form, or keeps the error for redisplay.
	 */
	private static function process_reservation_save( $id ) {
		check_admin_referer( 'wr_save_reservation' );

		$old = array(
			'customer_id'  => wp_unslash( $_POST['customer_id'] ?? 0 ),
			'workspace_id' => wp_unslash( $_POST['workspace_id'] ?? 0 ),
			'rental_type'  => wp_unslash( $_POST['rental_type'] ?? '' ),
			'start'        => wp_unslash( $_POST['start'] ?? '' ),
			'end'          => wp_unslash( $_POST['end'] ?? '' ),
			'amount'       => wp_unslash( $_POST['amount'] ?? '' ),
			'status'       => wp_unslash( $_POST['status'] ?? 'pending' ),
			'notes'        => wp_unslash( $_POST['notes'] ?? '' ),
		);

		$result = WR_Reservations::save( $old, $id );
		if ( is_wp_error( $result ) ) {
			self::$form_errors[] = $result->get_error_message();
			self::$form_old      = $old;
			return;
		}

		wp_safe_redirect(
			self::url(
				'wr-reservations',
				array(
					'action'    => 'view',
					'id'        => $result,
					'wr_notice' => $id ? 'saved' : 'created',
				)
			)
		);
		exit;
	}

	/**
	 * Approves or rejects a reservation from the list or the detail view.
	 *
	 * @param array $back Query args of the page to return to.
	 */
	private static function process_reservation_status( $back ) {
		check_admin_referer( 'wr_item_action' );
		$id  = absint( $_POST['id'] ?? 0 );
		$act = sanitize_key( wp_unslash( $_POST['wr_action'] ) );
		if ( 'approve_reservation' === $act ) {
			$result = WR_Reservations::set_status( $id, 'approved' );
			$notice = 'approved';
		} elseif ( 'reject_reservation' === $act ) {
			$result = WR_Reservations::set_status( $id, 'rejected' );
			$notice = 'rejected';
		} else {
			$result = new WP_Error( 'invalid', 'Invalid request.' );
		}

		if ( is_wp_error( $result ) ) {
			self::error_redirect( 'wr-reservations', $result, $back );
		}
		wp_safe_redirect( self::url( 'wr-reservations', array_merge( $back, array( 'wr_notice' => $notice ) ) ) );
		exit;
	}

	/**
	 * Saves the currency setting (administrators only).
	 */
	private static function process_settings() {
		check_admin_referer( 'wr_save_settings' );
		$posted = trim( sanitize_text_field( wp_unslash( $_POST['currency'] ?? '' ) ) );
		if ( '' === $posted || mb_strlen( $posted ) > 5 ) {
			self::$form_errors[] = 'Enter a currency symbol or code of 1–5 characters (for example ₱, $, or PHP).';
			self::$form_old      = $posted;
			return;
		}
		update_option( 'wr_currency', $posted );
		wp_safe_redirect( self::url( 'wr-settings', array( 'wr_notice' => 'settings' ) ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Page renderers
	 * ------------------------------------------------------------------ */

	/**
	 * Dashboard page: counts and recent bookings.
	 */
	public static function page_dashboard() {
		$workspace_stats   = WR_Workspaces::count_by_status();
		$reservation_stats = WR_Reservations::counts();
		$recent            = WR_Reservations::recent( 5 );
		$notice            = self::notice();
		include WR_PATH . 'admin/views/dashboard.php';
	}

	/**
	 * Workspaces list or add/edit form, depending on ?action=.
	 */
	public static function page_workspaces() {
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

		if ( 'new' === $action || 'edit' === $action ) {
			self::workspace_form();
			return;
		}

		$show_archived = ! empty( $_GET['archived'] );
		$active        = WR_Workspaces::query( false );
		$archived      = WR_Workspaces::query( true );
		$workspaces    = $show_archived ? $archived : $active;
		$notice        = self::notice();
		include WR_PATH . 'admin/views/workspaces-list.php';
	}

	/**
	 * Renders the workspace add/edit form (processing happens on admin_init).
	 */
	private static function workspace_form() {
		$id        = absint( $_GET['id'] ?? 0 );
		$workspace = $id ? WR_Workspaces::get( $id ) : null;

		if ( $id && ! $workspace ) {
			self::error_redirect( 'wr-workspaces', 'not_found' );
		}

		$errors = self::$form_errors;
		$old    = self::$form_old;
		$notice = self::notice();
		include WR_PATH . 'admin/views/workspace-form.php';
	}

	/**
	 * Customers list, add/edit form or detail view, depending on ?action=.
	 */
	public static function page_customers() {
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

		if ( 'new' === $action || 'edit' === $action ) {
			self::customer_form();
			return;
		}
		if ( 'view' === $action ) {
			self::customer_view();
			return;
		}

		$show_archived = ! empty( $_GET['archived'] );
		$active        = WR_Customers::query( false );
		$archived      = WR_Customers::query( true );
		$customers     = $show_archived ? $archived : $active;
		$notice        = self::notice();
		include WR_PATH . 'admin/views/customers-list.php';
	}

	/**
	 * Renders the customer add/edit form (processing happens on admin_init).
	 */
	private static function customer_form() {
		$id       = absint( $_GET['id'] ?? 0 );
		$customer = $id ? WR_Customers::get( $id ) : null;

		if ( $id && ! $customer ) {
			self::error_redirect( 'wr-customers', 'not_found' );
		}

		$errors = self::$form_errors;
		$old    = self::$form_old;
		$notice = self::notice();
		include WR_PATH . 'admin/views/customer-form.php';
	}

	/**
	 * Customer detail view with booking history.
	 */
	private static function customer_view() {
		$id       = absint( $_GET['id'] ?? 0 );
		$customer = $id ? WR_Customers::get( $id ) : null;

		if ( ! $customer ) {
			self::error_redirect( 'wr-customers', 'not_found' );
		}

		$reservations = WR_Reservations::for_customer( $id );
		$notice       = self::notice();
		include WR_PATH . 'admin/views/customer-view.php';
	}

	/**
	 * Reservations list, add/edit form or detail view, depending on ?action=.
	 */
	public static function page_reservations() {
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

		if ( 'new' === $action || 'edit' === $action ) {
			self::reservation_form();
			return;
		}
		if ( 'view' === $action ) {
			self::reservation_view();
			return;
		}

		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		if ( ! isset( WR_Reservations::STATUSES[ $status ] ) ) {
			$status = '';
		}

		$reservations = WR_Reservations::query( $status );
		$counts       = WR_Reservations::counts();
		$notice       = self::notice();
		include WR_PATH . 'admin/views/reservations-list.php';
	}

	/**
	 * Renders the reservation add/edit form (processing happens on admin_init).
	 */
	private static function reservation_form() {
		$id          = absint( $_GET['id'] ?? 0 );
		$reservation = $id ? WR_Reservations::get( $id ) : null;

		if ( $id && ! $reservation ) {
			self::error_redirect( 'wr-reservations', 'not_found' );
		}

		$customers  = WR_Customers::query( false );
		$workspaces = WR_Workspaces::query( false );
		$errors     = self::$form_errors;
		$old        = self::$form_old;
		$notice     = self::notice();
		include WR_PATH . 'admin/views/reservation-form.php';
	}

	/**
	 * Reservation detail view with approve/reject actions for pending requests.
	 */
	private static function reservation_view() {
		$id          = absint( $_GET['id'] ?? 0 );
		$reservation = $id ? WR_Reservations::get( $id ) : null;

		if ( ! $reservation ) {
			self::error_redirect( 'wr-reservations', 'not_found' );
		}

		$notice = self::notice();
		include WR_PATH . 'admin/views/reservation-view.php';
	}

	/**
	 * Settings page (administrators only): the currency symbol.
	 */
	public static function page_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have permission to access this page.' );
		}

		$currency = null !== self::$form_old ? (string) self::$form_old : get_option( 'wr_currency', '₱' );
		$errors   = self::$form_errors;
		$notice   = self::notice();
		include WR_PATH . 'admin/views/settings.php';
	}

	/**
	 * Outputs the dashboard top bar and opens the page container.
	 */
	public static function render_header( $current, $notice = null ) {
		$user = wp_get_current_user();
		$name = $user->display_name ? $user->display_name : $user->user_login;
		$tabs = array(
			'dashboard'    => 'Dashboard',
			'workspaces'   => 'Workspaces',
			'customers'    => 'Customers',
			'reservations' => 'Reservations',
		);
		if ( current_user_can( 'manage_options' ) ) {
			$tabs['settings'] = 'Settings';
		}
		?>
		<div class="wr-admin">
			<header class="wr-topbar">
				<div class="wr-topbar__inner">
					<a class="wr-logo" href="<?php echo esc_url( self::url( 'wr-dashboard' ) ); ?>"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></a>
					<nav class="wr-nav" aria-label="Rental management">
						<?php foreach ( $tabs as $slug => $label ) : ?>
							<a class="wr-nav__link<?php echo $current === $slug ? ' is-active' : ''; ?>" href="<?php echo esc_url( self::url( 'wr-' . $slug ) ); ?>"><?php echo esc_html( $label ); ?></a>
						<?php endforeach; ?>
					</nav>
					<div class="wr-topbar__meta">
						<a class="wr-topbar__link" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">View site ↗</a>
						<span class="wr-avatar" aria-hidden="true"><?php echo esc_html( strtoupper( mb_substr( $name, 0, 1 ) ) ); ?></span>
						<span class="wr-topbar__user"><?php echo esc_html( $name ); ?></span>
						<a class="wr-topbar__link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Log out</a>
					</div>
				</div>
			</header>
			<main class="wr-main">
				<?php if ( $notice ) : ?>
					<div class="wr-notice wr-notice--<?php echo esc_attr( $notice['type'] ); ?>" role="status"><?php echo esc_html( $notice['message'] ); ?></div>
				<?php endif; ?>
		<?php
	}

	/**
	 * Closes the page container opened by render_header().
	 */
	public static function render_footer() {
		?>
			</main>
		</div>
		<?php
	}
}
