<?php
/**
 * Seeds pages, theme settings and demo rental data. Run through WP-CLI:
 *   php tools/wp-cli.phar --path=site eval-file scripts/seed.php
 *
 * Safe to re-run: pages are matched by slug, and demo data is added only once.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WR_Workspaces' ) ) {
	WP_CLI::error( 'Activate the workspace-rental plugin before seeding.' );
}

/* -------------------------------------------------------------------------
 * Pages
 * ---------------------------------------------------------------------- */

$wr_pages = array(
	'home'    => array(
		'title'    => 'Home',
		'template' => '',
		'content'  => '',
	),
	'about'   => array(
		'title'    => 'About',
		'template' => '',
		'content'  => <<<'HTML'
<p>We keep a small, carefully maintained set of private offices and dedicated desks for freelancers, small teams and growing companies who want a professional place to work without the overhead of running an office.</p>
<h2>A simple way to rent</h2>
<p>Every workspace on this site is one specific, rentable space. You can see its capacity, amenities and rates up front, then send a booking inquiry for the dates you need. Our staff confirm availability and the final rate before anything is final.</p>
<h2>What we look after</h2>
<ul>
<li>Furnished private offices and dedicated desks, ready to use on day one</li>
<li>Flexible terms: rent by the day or by the month</li>
<li>Fast Wi-Fi, air conditioning, power and shared meeting space</li>
<li>A straightforward process: inquire, get confirmed, move in</li>
</ul>
<h2>Get in touch</h2>
<p>Not sure which space fits your team? Send us a message on the <a href="/contact/">contact page</a> and we'll point you in the right direction.</p>
HTML,
	),
	'rates'   => array(
		'title'    => 'Rates',
		'template' => 'page-rates.php',
		'content'  => '<p>Rates are shown per workspace, either by the day or by the month. Not every space offers both terms, so check the table below. Final rates are confirmed by our staff when your booking is approved.</p>',
	),
	'contact' => array(
		'title'    => 'Contact',
		'template' => 'page-contact.php',
		'content'  => <<<'HTML'
<p>Questions about a workspace, availability or a longer rental? Reach our team directly using the details here, or pick a workspace and send a booking inquiry with your preferred dates.</p>
<p>We usually reply within one business day during office hours.</p>
HTML,
	),
);

$wr_page_ids = array();

foreach ( $wr_pages as $wr_slug => $wr_page ) {
	$wr_existing = get_page_by_path( $wr_slug, OBJECT, 'page' );

	if ( $wr_existing ) {
		$wr_id = (int) $wr_existing->ID;
		if ( $wr_existing->post_status !== 'publish' ) {
			wp_update_post(
				array(
					'ID'          => $wr_id,
					'post_status' => 'publish',
				)
			);
		}
	} else {
		$wr_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $wr_page['title'],
				'post_name'    => $wr_slug,
				'post_content' => $wr_page['content'],
			)
		);
		if ( is_wp_error( $wr_id ) ) {
			WP_CLI::error( 'Could not create page ' . $wr_slug . ': ' . $wr_id->get_error_message() );
		}
	}

	$wr_page_ids[ $wr_slug ] = (int) $wr_id;

	if ( $wr_page['template'] ) {
		update_post_meta( $wr_id, '_wp_page_template', $wr_page['template'] );
	}
}

// Static front page. The Home page uses front-page.php.
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $wr_page_ids['home'] );
update_option( 'page_for_posts', 0 );

// Contact details shown in the header/footer/contact page until changed in the Customizer.
$wr_theme_defaults = array(
	'wr_email'   => 'hello@workspace.local',
	'wr_phone'   => '+63 917 000 0000',
	'wr_address' => '123 Ayala Avenue, Makati City',
	'wr_hours'   => 'Mon–Sat, 8:00 AM – 6:00 PM',
);
foreach ( $wr_theme_defaults as $wr_key => $wr_value ) {
	if ( false === get_theme_mod( $wr_key, false ) ) {
		set_theme_mod( $wr_key, $wr_value );
	}
}

/* -------------------------------------------------------------------------
 * Demo rental data (one-time)
 * ---------------------------------------------------------------------- */

if ( get_option( 'wr_demo_seeded' ) ) {
	flush_rewrite_rules( true );
	WP_CLI::success( 'Pages ready; demo data was already seeded.' );
	return;
}

/**
 * Imports a bundled theme photo into the media library and sets it as the workspace featured image.
 */
$wr_attach_photo = static function ( $workspace_id, $file ) {
	$path = get_template_directory() . '/assets/img/' . $file;
	if ( ! file_exists( $path ) ) {
		return false;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$upload = wp_upload_bits( 'wr-' . $file, null, file_get_contents( $path ) );
	if ( ! empty( $upload['error'] ) ) {
		return false;
	}

	$filetype      = wp_check_filetype( $upload['file'] );
	$attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => $filetype['type'],
			'post_title'     => sanitize_file_name( pathinfo( $file, PATHINFO_FILENAME ) ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$upload['file'],
		$workspace_id
	);
	if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
		return false;
	}

	wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
	return set_post_thumbnail( $workspace_id, $attachment_id );
};

$wr_workspaces = array(
	array(
		'name'        => 'Private Office A',
		'photo'       => 'space-office-a.jpg',
		'type'        => 'private_office',
		'capacity'    => 2,
		'description' => "A quiet two-person office on the sunny side of the building. Comes with a desk each, a small storage cabinet and a window that actually opens.\n\nIdeal for focused solo work or a pair of collaborators.",
		'amenities'   => array( 'wifi', 'aircon', 'power', 'meeting', 'access' ),
		'day_rate'    => '1500',
		'month_rate'  => '25000',
		'status'      => 'available',
	),
	array(
		'name'        => 'Private Office B',
		'photo'       => 'space-office-b.jpg',
		'type'        => 'private_office',
		'capacity'    => 4,
		'description' => 'A bright four-person office with a whiteboard wall, lockable storage and room for a small meeting table. Good for growing teams that need a door to close.',
		'amenities'   => array( 'wifi', 'aircon', 'power', 'meeting', 'printer', 'storage', 'access', 'kitchen' ),
		'day_rate'    => '2500',
		'month_rate'  => '38000',
		'status'      => 'available',
	),
	array(
		'name'        => 'Private Office C',
		'photo'       => 'space-office-c.jpg',
		'type'        => 'private_office',
		'capacity'    => 6,
		'description' => 'Our largest office, set up for a six-person team with a dedicated meeting corner and plenty of storage. Currently rented on a monthly basis.',
		'amenities'   => array( 'wifi', 'aircon', 'power', 'meeting', 'printer', 'storage', 'access', 'kitchen' ),
		'day_rate'    => '3500',
		'month_rate'  => '52000',
		'status'      => 'occupied',
	),
	array(
		'name'        => 'Dedicated Desk D1',
		'photo'       => 'space-desk-d1.jpg',
		'type'        => 'dedicated_desk',
		'capacity'    => 1,
		'description' => 'A dedicated desk that is yours for the whole rental period: lockable drawer, monitor arm and a power strip within reach. Part of the shared open studio.',
		'amenities'   => array( 'wifi', 'aircon', 'power', 'printer', 'storage', 'access', 'kitchen' ),
		'day_rate'    => '600',
		'month_rate'  => '9000',
		'status'      => 'available',
	),
	array(
		'name'        => 'Dedicated Desk D2',
		'photo'       => 'space-desk-d2.jpg',
		'type'        => 'dedicated_desk',
		'capacity'    => 1,
		'description' => 'A dedicated desk in the quiet corner of the shared studio, next to the window. Same amenities as the other desks, with a little more daylight.',
		'amenities'   => array( 'wifi', 'aircon', 'power', 'printer', 'storage', 'access', 'kitchen' ),
		'day_rate'    => '600',
		'month_rate'  => '9000',
		'status'      => 'available',
	),
	array(
		'name'        => 'Team Room',
		'photo'       => 'space-team-room.jpg',
		'type'        => 'other',
		'capacity'    => 8,
		'description' => 'A flexible eight-person room that works well for workshops, sprints and client sessions. Booked by the day only while we finish repainting it.',
		'amenities'   => array( 'wifi', 'aircon', 'power', 'meeting', 'printer' ),
		'day_rate'    => '4000',
		'month_rate'  => '',
		'status'      => 'maintenance',
	),
	array(
		'name'        => 'Dedicated Desk D3',
		'photo'       => 'space-desk-d3.jpg',
		'type'        => 'dedicated_desk',
		'capacity'    => 1,
		'description' => 'An archived desk kept for reference.',
		'amenities'   => array( 'wifi', 'power' ),
		'day_rate'    => '550',
		'month_rate'  => '8500',
		'status'      => 'available',
		'archive'     => true,
	),
);

$wr_ws_ids = array();
foreach ( $wr_workspaces as $wr_ws ) {
	$wr_archive = ! empty( $wr_ws['archive'] );
	$wr_photo   = $wr_ws['photo'] ?? '';
	unset( $wr_ws['archive'], $wr_ws['photo'] );
	$wr_saved = WR_Workspaces::save( $wr_ws );
	if ( is_wp_error( $wr_saved ) ) {
		WP_CLI::error( 'Workspace "' . $wr_ws['name'] . '": ' . $wr_saved->get_error_message() );
	}
	if ( $wr_photo && ! $wr_attach_photo( $wr_saved, $wr_photo ) ) {
		WP_CLI::warning( 'Could not attach photo ' . $wr_photo . ' to ' . $wr_ws['name'] );
	}
	if ( $wr_archive ) {
		WR_Workspaces::archive( $wr_saved );
	}
	$wr_ws_ids[ $wr_ws['name'] ] = $wr_saved;
}

$wr_customers = array(
	array( 'name' => 'Maria Santos', 'email' => 'maria@example.com', 'phone' => '+63 917 555 0101', 'company' => 'Santos Design Studio', 'notes' => 'Prefers a quiet office near a window.' ),
	array( 'name' => 'James Reyes', 'email' => 'james@example.com', 'phone' => '+63 917 555 0102', 'company' => 'Reyes & Co.', 'notes' => '' ),
	array( 'name' => 'Aisha Khan', 'email' => 'aisha@example.com', 'phone' => '+63 917 555 0103', 'company' => 'Northwind Labs', 'notes' => 'Monthly rentals only.' ),
	array( 'name' => 'Carlo Dela Cruz', 'email' => 'carlo@example.com', 'phone' => '+63 917 555 0104', 'company' => '', 'notes' => '' ),
	array( 'name' => 'Lena Cruz', 'email' => 'lena@example.com', 'phone' => '+63 917 555 0105', 'company' => 'Cruz Freelance', 'notes' => 'Archived sample customer.', 'archive' => true ),
);

$wr_customer_ids = array();
foreach ( $wr_customers as $wr_customer ) {
	$wr_archive = ! empty( $wr_customer['archive'] );
	unset( $wr_customer['archive'] );
	$wr_saved = WR_Customers::save( $wr_customer );
	if ( is_wp_error( $wr_saved ) ) {
		WP_CLI::error( 'Customer "' . $wr_customer['name'] . '": ' . $wr_saved->get_error_message() );
	}
	if ( $wr_archive ) {
		WR_Customers::archive( $wr_saved );
	}
	$wr_customer_ids[ $wr_customer['email'] ] = $wr_saved;
}

// Relative dates keep the demo data sensible whenever it is seeded.
$wr_today = new DateTimeImmutable( wr_today() );
$wr_day   = static function ( $offset ) use ( $wr_today ) {
	return $wr_today->modify( ( $offset >= 0 ? '+' : '' ) . $offset . ' days' )->format( 'Y-m-d' );
};

$wr_reservations = array(
	array(
		'customer'     => 'maria@example.com',
		'workspace'    => 'Private Office A',
		'rental_type'  => 'day',
		'start'        => $wr_day( 3 ),
		'end'          => $wr_day( 5 ),
		'status'       => 'pending',
		'notes'        => 'Inquiry from the website: two people, moving in next week. Would like to see the office first.',
	),
	array(
		'customer'     => 'james@example.com',
		'workspace'    => 'Private Office A',
		'rental_type'  => 'month',
		'start'        => $wr_day( -40 ),
		'end'          => $wr_day( -11 ),
		'status'       => 'completed',
		'notes'        => 'One-month rental, paid in full.',
	),
	array(
		'customer'     => 'aisha@example.com',
		'workspace'    => 'Private Office B',
		'rental_type'  => 'month',
		'start'        => $wr_day( 7 ),
		'end'          => $wr_day( 37 ),
		'status'       => 'approved',
		'notes'        => 'Approved; awaiting move-in and first payment.',
	),
	array(
		'customer'     => 'carlo@example.com',
		'workspace'    => 'Private Office B',
		'rental_type'  => 'day',
		'start'        => $wr_day( 7 ),
		'end'          => $wr_day( 9 ),
		'status'       => 'rejected',
		'notes'        => 'Dates were already held by another booking.',
	),
	array(
		'customer'     => 'maria@example.com',
		'workspace'    => 'Dedicated Desk D1',
		'rental_type'  => 'month',
		'start'        => $wr_day( -5 ),
		'end'          => $wr_day( 25 ),
		'status'       => 'occupied',
		'notes'        => 'Currently renting this desk.',
	),
	array(
		'customer'     => 'james@example.com',
		'workspace'    => 'Dedicated Desk D2',
		'rental_type'  => 'day',
		'start'        => $wr_day( 1 ),
		'end'          => $wr_day( 2 ),
		'status'       => 'cancelled',
		'notes'        => 'Customer cancelled before approval.',
	),
	array(
		'customer'     => 'james@example.com',
		'workspace'    => 'Dedicated Desk D1',
		'rental_type'  => 'day',
		'start'        => $wr_day( -20 ),
		'end'          => $wr_day( -18 ),
		'status'       => 'completed',
		'notes'        => '',
	),
	array(
		'customer'     => 'aisha@example.com',
		'workspace'    => 'Private Office C',
		'rental_type'  => 'month',
		'start'        => $wr_day( -2 ),
		'end'          => $wr_day( 28 ),
		'status'       => 'occupied',
		'notes'        => 'Six-person team, monthly rental.',
	),
);

foreach ( $wr_reservations as $wr_res ) {
	$wr_saved = WR_Reservations::save(
		array(
			'customer_id'  => $wr_customer_ids[ $wr_res['customer'] ],
			'workspace_id' => $wr_ws_ids[ $wr_res['workspace'] ],
			'rental_type'  => $wr_res['rental_type'],
			'start'        => $wr_res['start'],
			'end'          => $wr_res['end'],
			'amount'       => '',
			'status'       => $wr_res['status'],
			'notes'        => $wr_res['notes'],
		)
	);
	if ( is_wp_error( $wr_saved ) ) {
		WP_CLI::error( 'Reservation ' . $wr_res['customer'] . ' / ' . $wr_res['workspace'] . ': ' . $wr_saved->get_error_message() );
	}
	$wr_saved_res = WR_Reservations::get( $wr_saved );
	WP_CLI::log( sprintf( '  Reservation #%d %s — %s (%s, %s → %s, %s)', $wr_saved, $wr_saved_res['customer_name'], $wr_saved_res['workspace_name'], $wr_saved_res['status_label'], $wr_res['start'], $wr_res['end'], wr_money( $wr_saved_res['amount'] ) ) );
}

update_option( 'wr_demo_seeded', 1 );
flush_rewrite_rules( true );

WP_CLI::success( sprintf( 'Seeded %d pages, %d workspaces, %d customers and %d reservations.', count( $wr_page_ids ), count( $wr_ws_ids ), count( $wr_customer_ids ), count( $wr_reservations ) ) );
