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

		wp_enqueue_style( 'wr-font-heading', 'https://api.fontshare.com/v2/css?f[]=general-sans@500,600,700&display=swap', array(), null );
		wp_enqueue_style( 'wr-font-body', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap', array(), null );
		wp_enqueue_style( 'wr-admin', WR_URL . 'assets/admin.css', array( 'wr-font-heading', 'wr-font-body' ), WR_VERSION );

		// Choose the colour theme before first paint so the page never flashes the wrong one.
		wp_register_script( 'wr-admin-theme', false, array(), WR_VERSION, false );
		wp_enqueue_script( 'wr-admin-theme' );
		wp_add_inline_script(
			'wr-admin-theme',
			"( function () { try { var t = localStorage.getItem( 'wr-theme' ); if ( ! t ) { t = window.matchMedia( '(prefers-color-scheme: dark)' ).matches ? 'dark' : 'light'; } document.documentElement.setAttribute( 'data-wr-theme', t ); } catch ( e ) {} }() );"
		);

		wp_enqueue_script( 'wr-admin', WR_URL . 'assets/admin.js', array(), WR_VERSION, true );

		$rates = array();
		foreach ( WR_Workspaces::query( false ) as $workspace ) {
			$rates[ $workspace['id'] ] = array(
				'day'   => $workspace['day_rate'],
				'month' => $workspace['month_rate'],
			);
		}

		$series = WR_Stats::monthly_series( 12 );
		$trend  = WR_Stats::revenue_trend();

		wp_localize_script(
			'wr-admin',
			'wrAdmin',
			array(
				'currency'   => wr_currency(),
				'workspaces' => $rates,
				'chart'      => array(
					'series'    => $series,
					'quarterly' => self::quarterly_series( $series ),
					'revenue'   => $trend,
					'growth'    => $trend['growth'],
				),
				'index'      => self::search_index(),
				'i18n'       => array(
					'noResults' => 'No matching pages, customers or workspaces.',
					'search'    => 'Search',
				),
			)
		);
	}

	/**
	 * Searchable records for the command palette (pages, customers, workspaces, reservations).
	 */
	private static function search_index() {
		$index = array();

		foreach ( self::nav_items() as $slug => $item ) {
			$index[] = array(
				'type'  => 'page',
				'title' => $item['label'],
				'sub'   => 'Rentals → ' . $item['label'],
				'url'   => self::url( 'wr-' . $slug ),
			);
		}

		foreach ( WR_Customers::query( false ) as $customer ) {
			$index[] = array(
				'type'  => 'customer',
				'title' => $customer['name'],
				'sub'   => trim( $customer['email'] . ( $customer['company'] ? ' · ' . $customer['company'] : '' ) ),
				'url'   => self::url( 'wr-customers', array( 'action' => 'view', 'id' => $customer['id'] ) ),
			);
		}

		foreach ( WR_Workspaces::query( false ) as $workspace ) {
			$index[] = array(
				'type'  => 'workspace',
				'title' => $workspace['name'],
				'sub'   => $workspace['type_label'] . ' · ' . $workspace['status_label'],
				'url'   => self::url( 'wr-workspaces', array( 'action' => 'edit', 'id' => $workspace['id'] ) ),
			);
		}

		foreach ( WR_Reservations::recent( 20 ) as $reservation ) {
			$index[] = array(
				'type'  => 'reservation',
				'title' => '#' . $reservation['id'] . ' · ' . $reservation['customer_name'],
				'sub'   => $reservation['workspace_name'] . ' · ' . $reservation['status_label'],
				'url'   => self::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ),
			);
		}

		return $index;
	}

	/**
	 * Groups a monthly series into calendar quarters (sum of the months in each quarter).
	 */
	private static function quarterly_series( $series ) {
		$quarters = array();
		foreach ( $series as $month ) {
			$year  = substr( $month['key'], 0, 4 );
			$month_no = (int) substr( $month['key'], 5, 2 );
			$q     = (int) ceil( $month_no / 3 );
			$key   = $year . '-Q' . $q;
			if ( ! isset( $quarters[ $key ] ) ) {
				$quarters[ $key ] = array(
					'key'   => $key,
					'label' => $q . 'Q ' . $year,
					'short' => 'Q' . $q . ' ' . substr( $year, 2 ),
					'value' => 0.0,
				);
			}
			$quarters[ $key ]['value'] += $month['value'];
		}
		return array_values( $quarters );
	}

	/**
	 * Everything the overview screen needs, gathered in one place.
	 */
	private static function dashboard_data() {
		return array(
			'overview'   => WR_Stats::overview(),
			'series'     => WR_Stats::monthly_series( 12 ),
			'quarterly'  => self::quarterly_series( WR_Stats::monthly_series( 12 ) ),
			'revenue'    => WR_Stats::revenue_trend(),
			'month'      => WR_Stats::month_trend(),
			'upcoming'   => WR_Stats::upcoming( 30 ),
			'schedule'   => WR_Stats::workspace_schedule(),
			'recent'     => WR_Reservations::recent( 5 ),
			'highlight'  => WR_Stats::highlight(),
			'workspaces' => WR_Workspaces::query( false ),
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
		add_submenu_page( 'wr-dashboard', 'Messages', 'Messages', WR_CAP, 'wr-messages', array( __CLASS__, 'page_messages' ) );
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
		if ( ! in_array( $page, array( 'wr-dashboard', 'wr-workspaces', 'wr-customers', 'wr-reservations', 'wr-messages', 'wr-settings' ), true ) ) {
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

		if ( 'wr-messages' === $page ) {
			if ( $is_post && 'delete_message' === $post ) {
				check_admin_referer( 'wr_item_action' );
				$result = WR_Messages::delete( absint( $_POST['id'] ?? 0 ) );
				if ( is_wp_error( $result ) ) {
					self::error_redirect( 'wr-messages', $result );
				}
				wp_safe_redirect( self::url( 'wr-messages', array( 'wr_notice' => 'deleted' ) ) );
				exit;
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
				$back   = array();
				if ( isset( WR_Reservations::STATUSES[ $filter ] ) ) {
					$back['status'] = $filter;
				}
				// Return to the same page, search and sort of the list.
				$page_no = absint( $_POST['wr_page'] ?? 1 );
				if ( $page_no > 1 ) {
					$back['wr_page'] = $page_no;
				}
				$search = isset( $_POST['wr_q'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['wr_q'] ) ) ) : '';
				if ( '' !== $search ) {
					$back['wr_q'] = $search;
				}
				$sort = isset( $_POST['wr_sort'] ) ? sanitize_key( wp_unslash( $_POST['wr_sort'] ) ) : '';
				if ( in_array( $sort, array( 'customer', 'workspace', 'dates', 'amount', 'status', 'created' ), true ) ) {
					$back['wr_sort'] = $sort;
					$back['wr_dir']  = 'desc' === sanitize_key( wp_unslash( $_POST['wr_dir'] ?? '' ) ) ? 'desc' : 'asc';
				}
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
	 * Dashboard page: key metrics, the revenue chart and recent bookings.
	 */
	public static function page_dashboard() {
		$data   = self::dashboard_data();
		$notice = self::notice();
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

		$counts = WR_Workspaces::count_by_status();
		$state  = WR_Table::state(
			array(
				'filters'  => self::workspace_filter_options(),
				'sortable' => array( 'name', 'capacity', 'status', 'day_rate', 'month_rate' ),
				'default'  => 'name:asc',
			)
		);

		// The Archived pill (archived=1) and the Archive select are two views of the same switch.
		if ( $show_archived && '' === $state['filters']['archive'] ) {
			$state['filters']['archive'] = 'archived';
		}
		$show_archived = 'archived' === $state['filters']['archive'];

		$active   = WR_Workspaces::query( false );
		$archived = WR_Workspaces::query( true );

		$rows = WR_Table::filter(
			$show_archived ? $archived : $active,
			$state,
			array(
				'search'  => array( 'name', 'type_label', 'status_label', 'description' ),
				'filters' => array(
					'status'  => 'status',
					'type'    => 'type',
					'archive' => static function ( $workspace ) {
						return $workspace['archived'] ? 'archived' : 'active';
					},
				),
			)
		);

		$rows = WR_Table::sort(
			$rows,
			$state['sort'],
			$state['dir'],
			array(
				'name'       => 'name',
				'capacity'   => 'capacity',
				'status'     => array( __CLASS__, 'workspace_status_rank' ),
				'day_rate'   => 'day_rate',
				'month_rate' => 'month_rate',
			)
		);

		$paged      = WR_Table::paginate( $rows, $state['page'], $state['per_page'] );
		$workspaces = $paged['rows'];
		$pagination = $paged['pagination'];
		$total      = count( $rows );
		$notice     = self::notice();

		$table_base = array_merge(
			array( 'page' => 'wr-workspaces' ),
			array_filter( array_map( 'strval', $state['filters'] ), 'strlen' )
		);

		include WR_PATH . 'admin/views/workspaces-list.php';
	}

	/**
	 * Filter selects of the workspaces table: name => label and options.
	 */
	public static function workspace_filter_options() {
		return array(
			'status'  => array(
				'label'   => 'Status',
				'options' => array( '' => 'All statuses' ) + WR_Workspaces::STATUSES,
			),
			'type'    => array(
				'label'   => 'Type',
				'options' => array( '' => 'All types' ) + WR_Workspaces::TYPES,
			),
			'archive' => array(
				'label'   => 'Archive',
				'options' => array(
					''         => 'All workspaces',
					'active'   => 'Active',
					'archived' => 'Archived',
				),
			),
		);
	}

	/**
	 * Sort position of a workspace status, in the order the pills show them.
	 */
	public static function workspace_status_rank( $workspace ) {
		$order = array_flip( array_keys( WR_Workspaces::STATUSES ) );
		return isset( $order[ $workspace['status'] ] ) ? $order[ $workspace['status'] ] : 99;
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

		$state = WR_Table::state(
			array(
				'filters'  => self::customer_filter_options(),
				'sortable' => array( 'name', 'phone', 'company', 'bookings', 'created' ),
				'default'  => 'name:asc',
			)
		);

		// The Archived pill (archived=1) and the Archive select are two views of the same switch.
		if ( $show_archived && '' === $state['filters']['archive'] ) {
			$state['filters']['archive'] = 'archived';
		}
		$show_archived = 'archived' === $state['filters']['archive'];

		$active   = WR_Customers::query( false );
		$archived = WR_Customers::query( true );

		$rows = WR_Table::filter(
			$show_archived ? $archived : $active,
			$state,
			array(
				'search'  => array(
					'name',
					'email',
					'phone',
					'company',
					'notes',
				),
				'filters' => array(
					'archive' => static function ( $customer ) {
						return $customer['archived'] ? 'archived' : 'active';
					},
				),
			)
		);

		$rows = WR_Table::sort(
			$rows,
			$state['sort'],
			$state['dir'],
			array(
				'name'    => 'name',
				'phone'   => static function ( $customer ) {
					return (string) $customer['phone'];
				},
				'company' => static function ( $customer ) {
					return (string) $customer['company'];
				},
				'bookings'=> array( __CLASS__, 'customer_booking_count' ),
				'created' => array( __CLASS__, 'customer_created_ts' ),
			)
		);

		$paged     = WR_Table::paginate( $rows, $state['page'], $state['per_page'] );
		$customers = $paged['rows'];
		$pagination = $paged['pagination'];
		$total     = count( $rows );
		$notice    = self::notice();

		$table_base = array_merge(
			array( 'page' => 'wr-customers' ),
			array_filter( array_map( 'strval', $state['filters'] ), 'strlen' )
		);

		include WR_PATH . 'admin/views/customers-list.php';
	}

	/**
	 * Filter selects of the customers table: name => label and options.
	 */
	public static function customer_filter_options() {
		return array(
			'archive' => array(
				'label'   => 'Archive',
				'options' => array(
					''         => 'All customers',
					'active'   => 'Active',
					'archived' => 'Archived',
				),
			),
		);
	}

	/**
	 * Number of reservations for a customer (0 or more).
	 */
	public static function customer_booking_count( $customer ) {
		return count( WR_Reservations::for_customer( $customer['id'] ) );
	}

	/**
	 * Created timestamp of a customer, for sorting by newest.
	 */
	public static function customer_created_ts( $customer ) {
		return (int) get_post_timestamp( $customer['id'] );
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

		$counts = WR_Reservations::counts();
		$state  = WR_Table::state(
			array(
				'filters'  => self::reservation_filter_options(),
				'sortable' => array( 'customer', 'workspace', 'dates', 'amount', 'status', 'created' ),
				'default'  => 'created:desc',
			)
		);

		// The quick-filter pill (URL arg) and the Status select narrow the list in the same way.
		$effective_status = '' !== $state['filters']['status'] ? $state['filters']['status'] : $status;

		$rows = WR_Table::filter(
			WR_Reservations::query( $effective_status ),
			$state,
			array(
				'search'  => array( 'customer_name', 'workspace_name', 'notes', 'type_label', 'status_label' ),
				'filters' => array(
					'status'    => 'status',
					'workspace' => 'workspace_id',
					'type'      => 'rental_type',
					'period'    => array( __CLASS__, 'reservation_period' ),
				),
			)
		);

		$rows = WR_Table::sort(
			$rows,
			$state['sort'],
			$state['dir'],
			array(
				'customer'  => 'customer_name',
				'workspace' => 'workspace_name',
				'dates'     => 'start',
				'amount'    => 'amount',
				'status'    => array( __CLASS__, 'reservation_status_rank' ),
				'created'   => array( __CLASS__, 'reservation_created_ts' ),
			)
		);

		$paged        = WR_Table::paginate( $rows, $state['page'], $state['per_page'] );
		$reservations = $paged['rows'];
		$pagination   = $paged['pagination'];
		$total        = count( $rows );
		$notice       = self::notice();

		// The table links keep the pill, filters and sort; wr_page is added per page link.
		$table_base = array_merge(
			array( 'page' => 'wr-reservations' ),
			$status ? array( 'status' => $status ) : array(),
			array_filter( array_map( 'strval', $state['filters'] ), 'strlen' )
		);

		include WR_PATH . 'admin/views/reservations-list.php';
	}

	/**
	 * Filter selects of the reservations table: name => label and options.
	 * Shared by the controller (state) and the view (rendering).
	 */
	public static function reservation_filter_options() {
		$workspaces = array( '' => 'All workspaces' );
		foreach ( WR_Workspaces::query( false ) as $workspace ) {
			$workspaces[ (string) $workspace['id'] ] = $workspace['name'];
		}

		$statuses = array( '' => 'All statuses' ) + WR_Reservations::STATUSES;
		$types    = array( '' => 'Any rental type' ) + WR_Reservations::TYPES;
		$periods  = array(
			''        => 'Any date',
			'upcoming'=> 'Upcoming',
			'current' => 'In progress',
			'past'    => 'Finished',
		);

		return array(
			'status'    => array( 'label' => 'Status', 'options' => $statuses ),
			'workspace' => array( 'label' => 'Workspace', 'options' => $workspaces ),
			'type'      => array( 'label' => 'Type', 'options' => $types ),
			'period'    => array( 'label' => 'Dates', 'options' => $periods ),
		);
	}

	/**
	 * Period of a reservation for the Dates filter: upcoming, current or past.
	 */
	public static function reservation_period( $reservation ) {
		$today = wr_today();
		if ( $reservation['start'] > $today ) {
			return 'upcoming';
		}
		if ( $reservation['end'] < $today ) {
			return 'past';
		}
		return 'current';
	}

	/**
	 * Sort position of a reservation status, in the order the tabs show them.
	 */
	public static function reservation_status_rank( $reservation ) {
		$order = array_flip( array_keys( WR_Reservations::STATUSES ) );
		return isset( $order[ $reservation['status'] ] ) ? $order[ $reservation['status'] ] : 99;
	}

	/**
	 * Created timestamp of a reservation, for sorting by newest.
	 */
	public static function reservation_created_ts( $reservation ) {
		return (int) get_post_timestamp( $reservation['id'] );
	}

	/**
	 * Contact messages list (from the public contact form).
	 */
	public static function page_messages() {
		$state = WR_Table::state(
			array(
				'sortable' => array( 'name', 'subject', 'created' ),
				'default'  => 'created:desc',
			)
		);

		$rows = WR_Table::filter(
			WR_Messages::query(),
			$state,
			array(
				'search' => array( 'name', 'email', 'phone', 'subject', 'message' ),
			)
		);

		$rows = WR_Table::sort(
			$rows,
			$state['sort'],
			$state['dir'],
			array(
				'name'    => 'name',
				'subject' => 'subject',
				'created' => 'created_ts',
			)
		);

		$paged      = WR_Table::paginate( $rows, $state['page'], $state['per_page'] );
		$messages   = $paged['rows'];
		$pagination = $paged['pagination'];
		$total      = count( $rows );
		$notice     = self::notice();

		$table_base = array( 'page' => 'wr-messages' );

		include WR_PATH . 'admin/views/messages-list.php';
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
	 * The navigation entries: slug => [label, icon].
	 */
	public static function nav_items() {
		$items = array(
			'dashboard'    => array( 'label' => 'Dashboard', 'icon' => 'grid' ),
			'workspaces'   => array( 'label' => 'Workspaces', 'icon' => 'building' ),
			'customers'    => array( 'label' => 'Customers', 'icon' => 'users' ),
			'reservations' => array( 'label' => 'Reservations', 'icon' => 'calendar' ),
			'messages'     => array( 'label' => 'Messages', 'icon' => 'inbox' ),
		);
		if ( current_user_can( 'manage_options' ) ) {
			$items['settings'] = array( 'label' => 'Settings', 'icon' => 'sliders' );
		}
		return $items;
	}

	/**
	 * Counts shown as badges next to navigation items.
	 */
	private static function nav_badges() {
		$overview = WR_Stats::overview();
		return array(
			'reservations' => (int) $overview['reservations']['pending'],
			'messages'     => (int) $overview['totals']['messages'],
		);
	}

	/**
	 * The user's first name for the "Welcome back" greeting.
	 */
	private static function first_name( $name ) {
		$parts = preg_split( '/\s+/', trim( (string) $name ) );
		return $parts && '' !== $parts[0] ? $parts[0] : (string) $name;
	}

	/**
	 * Outputs the dashboard shell: sidebar, top bar and an open page container.
	 *
	 * @param string $current Active nav slug.
	 * @param array|null $notice Notice to show at the top of the content.
	 */
	public static function render_header( $current, $notice = null ) {
		$user = wp_get_current_user();
		$name = $user->display_name ? $user->display_name : $user->user_login;
		$nav  = self::nav_items();
		$badges = self::nav_badges();
		$overview = WR_Stats::overview();
		$total_ws = (int) $overview['workspaces']['total'];
		$available_share = $total_ws > 0 ? (int) round( $overview['totals']['available_share'] ) : 0;
		$site_name = get_bloginfo( 'name' );
		$logo = '';
		if ( file_exists( get_template_directory() . '/assets/img/logo-symbol.png' ) ) {
			$logo = get_template_directory_uri() . '/assets/img/logo-symbol.png';
		}
		?>
		<a class="wr-skip" href="#wr-content">Skip to content</a>
		<div class="wr-admin" data-wr-shell>
			<div class="wr-shell">
				<aside class="wr-side" aria-label="Rental management">
					<a class="wr-brand" href="<?php echo esc_url( self::url( 'wr-dashboard' ) ); ?>">
						<?php if ( $logo ) : ?>
							<img class="wr-brand__mark" src="<?php echo esc_url( $logo ); ?>" alt="" width="34" height="34">
						<?php endif; ?>
						<span class="wr-brand__text">
							<span class="wr-brand__name"><?php echo esc_html( $site_name ); ?></span>
							<span class="wr-brand__sub">Rental operations</span>
						</span>
					</a>

					<nav class="wr-nav" aria-label="Rental management">
						<?php foreach ( $nav as $slug => $item ) : ?>
							<a class="wr-nav__link<?php echo $current === $slug ? ' is-active' : ''; ?>" href="<?php echo esc_url( self::url( 'wr-' . $slug ) ); ?>"<?php echo $current === $slug ? ' aria-current="page"' : ''; ?>>
								<?php wr_the_icon( $item['icon'], 18 ); ?>
								<span class="wr-nav__label"><?php echo esc_html( $item['label'] ); ?></span>
								<?php if ( ! empty( $badges[ $slug ] ) ) : ?>
									<span class="wr-nav__badge" aria-hidden="true"><?php echo esc_html( $badges[ $slug ] ); ?></span>
								<?php endif; ?>
							</a>
						<?php endforeach; ?>
					</nav>

					<div class="wr-side__spacer"></div>

					<section class="wr-side-card" aria-label="Workspace occupancy">
						<p class="wr-side-card__label">Occupancy</p>
						<p class="wr-side-card__value"><?php echo esc_html( $available_share ); ?>%</p>
						<p class="wr-side-card__meta">
							<?php
							echo esc_html(
								sprintf(
									'%d of %d workspaces available',
									(int) $overview['workspaces']['available'],
									$total_ws
								)
							);
							?>
						</p>
						<div class="wr-side-card__bar" role="presentation">
							<?php
							$free = (int) $overview['workspaces']['available'];
							$part = (int) $overview['workspaces']['occupied'] + (int) $overview['workspaces']['maintenance'];
							$total = max( 1, $total_ws );
							?>
							<span class="wr-side-card__fill wr-side-card__fill--free" style="width: <?php echo esc_attr( round( $free / $total * 100, 1 ) ); ?>%"></span>
							<span class="wr-side-card__fill wr-side-card__fill--rest" style="width: <?php echo esc_attr( round( $part / $total * 100, 1 ) ); ?>%"></span>
						</div>
						<a class="wr-side-card__link" href="<?php echo esc_url( self::url( 'wr-workspaces' ) ); ?>">Manage workspaces <span aria-hidden="true">→</span></a>
					</section>

					<div class="wr-side-user">
						<span class="wr-avatar wr-avatar--sm" aria-hidden="true"><?php echo esc_html( wr_initials( $name ) ); ?></span>
						<span class="wr-side-user__text">
							<span class="wr-side-user__name"><?php echo esc_html( $name ); ?></span>
							<span class="wr-side-user__role"><?php echo esc_html( current_user_can( 'manage_options' ) ? 'Administrator' : 'Rental staff' ); ?></span>
						</span>
					</div>
				</aside>

				<div class="wr-frame">
					<header class="wr-topbar">
						<button type="button" class="wr-iconbtn wr-menu-toggle" data-wr-menu-toggle aria-controls="wr-side" aria-expanded="false" aria-label="Open navigation">
							<?php wr_the_icon( 'grid', 18 ); ?>
						</button>

						<div class="wr-search" data-wr-search>
							<label class="screen-reader-text" for="wr-search-input">Search the dashboard</label>
							<span class="wr-search__icon" aria-hidden="true"><?php wr_the_icon( 'search', 17 ); ?></span>
							<input class="wr-search__input" id="wr-search-input" type="search" placeholder="Search customers, workspaces, reservations…" autocomplete="off" data-wr-search-input>
							<kbd class="wr-search__kbd" aria-hidden="true">⌘K</kbd>
							<div class="wr-search__panel" role="listbox" aria-label="Search results" data-wr-search-panel hidden></div>
						</div>

						<div class="wr-topbar__right">
							<a class="wr-iconbtn" href="<?php echo esc_url( self::url( 'wr-reservations', array( 'status' => 'pending' ) ) ); ?>"
								title="<?php echo esc_attr( (int) $overview['reservations']['pending'] ); ?> pending reservations" aria-label="<?php echo esc_attr( (int) $overview['reservations']['pending'] ); ?> pending reservations">
								<?php wr_the_icon( 'bell', 18 ); ?>
								<?php if ( (int) $overview['reservations']['pending'] > 0 ) : ?>
									<span class="wr-iconbtn__dot" aria-hidden="true"></span>
								<?php endif; ?>
							</a>

							<button type="button" class="wr-iconbtn" data-wr-theme-toggle aria-pressed="false" title="Switch colour theme" aria-label="Switch colour theme">
								<span class="wr-iconbtn__sun"><?php wr_the_icon( 'sun', 18 ); ?></span>
								<span class="wr-iconbtn__moon"><?php wr_the_icon( 'moon', 18 ); ?></span>
							</button>

							<details class="wr-menu" data-wr-menu>
								<summary class="wr-menu__trigger">
									<span class="wr-avatar wr-avatar--sm" aria-hidden="true"><?php echo esc_html( wr_initials( $name ) ); ?></span>
									<span class="wr-menu__trigger-text">
										<span class="wr-menu__trigger-name"><?php echo esc_html( self::first_name( $name ) ); ?></span>
									</span>
									<?php wr_the_icon( 'chevron-down', 15 ); ?>
								</summary>
								<div class="wr-menu__panel">
									<div class="wr-menu__head">
										<span class="wr-menu__head-name"><?php echo esc_html( $name ); ?></span>
										<span class="wr-menu__head-mail"><?php echo esc_html( $user->user_email ); ?></span>
									</div>
									<a class="wr-menu__item" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
										<?php wr_the_icon( 'external', 16 ); ?> View public site
									</a>
									<a class="wr-menu__item" href="<?php echo esc_url( home_url( '/wp-admin/profile.php' ) ); ?>">
										<?php wr_the_icon( 'user', 16 ); ?> Edit profile
									</a>
									<hr class="wr-menu__sep">
									<a class="wr-menu__item wr-menu__item--danger" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">
										<?php wr_the_icon( 'logout', 16 ); ?> Log out
									</a>
								</div>
							</details>
						</div>
					</header>

					<main class="wr-main" id="wr-content">
						<?php if ( $notice ) : ?>
							<div class="wr-notice wr-notice--<?php echo esc_attr( $notice['type'] ); ?>" role="status">
								<span class="wr-notice__icon" aria-hidden="true"><?php wr_the_icon( 'success' === $notice['type'] ? 'check' : 'alert', 16 ); ?></span>
								<span><?php echo esc_html( $notice['message'] ); ?></span>
							</div>
						<?php endif; ?>
		<?php
	}

	/**
	 * Closes the page container opened by render_header().
	 */
	public static function render_footer() {
		$user = wp_get_current_user();
		$name = $user->display_name ? $user->display_name : $user->user_login;
		?>
					</main>
					<footer class="wr-foot">
						<span><?php echo esc_html( get_bloginfo( 'name' ) ); ?> · Rental operations</span>
						<span class="wr-foot__spacer"></span>
						<span>Signed in as <?php echo esc_html( $name ); ?></span>
					</footer>
				</div>
			</div>
			<div class="wr-scrim" data-wr-scrim hidden></div>
		</div>
		<?php
	}
}
