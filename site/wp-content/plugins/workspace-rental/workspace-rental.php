<?php
/**
 * Plugin Name: Workspace Rental
 * Description: Workspaces, customers, reservations and booking inquiries for a workspace rental business.
 * Version: 0.1.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Text Domain: workspace-rental
 */

defined( 'ABSPATH' ) || exit;

define( 'WR_VERSION', '0.1.0' );
define( 'WR_PATH', plugin_dir_path( __FILE__ ) );
define( 'WR_URL', plugin_dir_url( __FILE__ ) );
define( 'WR_CAP', 'manage_workspace_rentals' );

require_once WR_PATH . 'includes/helpers.php';
require_once WR_PATH . 'includes/class-wr-workspaces.php';
require_once WR_PATH . 'includes/class-wr-customers.php';
require_once WR_PATH . 'includes/class-wr-reservations.php';
require_once WR_PATH . 'includes/class-wr-messages.php';
require_once WR_PATH . 'includes/class-wr-stats.php';
require_once WR_PATH . 'includes/class-wr-inquiry.php';
require_once WR_PATH . 'includes/class-wr-table.php';
require_once WR_PATH . 'includes/class-wr-admin.php';

register_activation_hook( __FILE__, 'wr_activate' );
register_deactivation_hook( __FILE__, 'wr_deactivate' );
add_action( 'init', 'wr_register_content_types' );

/**
 * Registers the custom post types. Called on init and again on activation so
 * the workspace archive rewrite rules exist before they are flushed.
 */
function wr_register_content_types() {
	WR_Workspaces::register();
	WR_Customers::register();
	WR_Reservations::register();
	WR_Messages::register();
}

/**
 * Creates the staff role, grants the capability to administrators and sets defaults.
 */
function wr_activate() {
	wr_register_content_types();

	add_role( 'rental_staff', 'Rental Staff', array( 'read' => true, WR_CAP => true ) );

	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->add_cap( WR_CAP );
	}

	add_option( 'wr_currency', '₱' );
	flush_rewrite_rules();
}

/**
 * Flushes rewrite rules so the workspace archive stops resolving after deactivation.
 */
function wr_deactivate() {
	flush_rewrite_rules();
}

WR_Inquiry::init();
WR_Admin::init();
