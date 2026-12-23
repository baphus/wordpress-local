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

// Site title and tagline for the WorksPhase brand.
update_option( 'blogname', 'WorksPhase' );
update_option( 'blogdescription', 'Private offices and dedicated desks for rent' );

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
		'template' => 'page-about.php',
		'content'  => '<p>WorksPhase is a dynamic workspace where ambition meets community. We keep a small, carefully maintained set of private offices and dedicated desks for freelancers, small teams and growing companies who want a professional place to work without the overhead of running an office.</p><p>We redefine the work experience with flexible solutions, so individuals and teams can thrive in a calm, welcoming environment. Our spaces are designed to inspire focus, foster connections and give you the ideal backdrop for your next phase of work.</p>',
	),
	// The old Rates page is now the blog index (Settings → Reading → Posts page).
	'rates'   => array(
		'title'    => 'Blog',
		'template' => '',
		'content'  => '',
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

	// Always enforce the page template (keeps old installs in sync with the theme).
	update_post_meta( $wr_id, '_wp_page_template', $wr_page['template'] );

	// Keep the seeded copy of a page in sync with this file when it changes.
	if ( in_array( $wr_slug, array( 'about', 'rates' ), true ) && $wr_existing && $wr_existing->post_content !== $wr_page['content'] ) {
		wp_update_post(
			array(
				'ID'           => $wr_id,
				'post_content' => $wr_page['content'],
			)
		);
	}

	// The blog page was called "Rates" on older installs.
	if ( 'rates' === $wr_slug && $wr_existing && 'Blog' !== $wr_existing->post_title ) {
		wp_update_post(
			array(
				'ID'         => $wr_id,
				'post_title' => 'Blog',
			)
		);
	}
}

// Static front page. The Home page uses front-page.php; the Blog page is the posts page.
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $wr_page_ids['home'] );
update_option( 'page_for_posts', $wr_page_ids['rates'] );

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

// The default "Hello world!" post is not part of this site's demo content.
$wr_hello = get_post( 1 );
if ( $wr_hello && 'post' === $wr_hello->post_type && 'hello-world' === $wr_hello->post_name ) {
	wp_delete_post( 1, true );
}

// One category for the demo articles; the default "Uncategorized" stays for anything else.
$wr_blog_cat = term_exists( 'News', 'category' );
if ( ! $wr_blog_cat ) {
	$wr_blog_cat = wp_insert_term( 'News', 'category' );
}
if ( is_wp_error( $wr_blog_cat ) ) {
	WP_CLI::error( 'Could not create the News category: ' . $wr_blog_cat->get_error_message() );
}
$wr_blog_cat_id = (int) ( is_array( $wr_blog_cat ) ? $wr_blog_cat['term_id'] : $wr_blog_cat );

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

/* -------------------------------------------------------------------------
 * Demo blog posts (standard WordPress posts, managed under Posts in wp-admin)
 * ---------------------------------------------------------------------- */

$wr_blog_posts = array(
	array(
		'title'   => 'How to choose between a private office and a dedicated desk',
		'photo'   => 'space-office-b.jpg',
		'content' => <<<'HTML'
<p>Choosing a workspace comes down to how you work: how many people you need to seat, how much privacy you need, and whether your team grows quickly.</p>
<h2>Private office</h2>
<p>A private office is a lockable room for two to six people. It's the right choice when you need to talk freely, store equipment securely, and keep your team together. Rent by the day for a project push, or by the month for a steady home base.</p>
<h2>Dedicated desk</h2>
<p>A dedicated desk is your own desk in the shared studio. It's ideal for freelancers and solo workers who want a professional place to work without paying for a whole room. You get a lockable drawer, a monitor arm and a power strip within reach.</p>
<h2>Still unsure?</h2>
<p>Send us an inquiry with your team size and preferred dates. We'll confirm what's available and recommend the best fit for your budget.</p>
HTML,
	),
	array(
		'title'   => 'Daily or monthly: picking the right rental term',
		'photo'   => 'space-desk-d1.jpg',
		'content' => <<<'HTML'
<p>Every workspace lists a daily rate and, where offered, a monthly rate. Which one makes sense depends on how long you need the space.</p>
<h2>When daily works best</h2>
<p>Daily rentals are perfect for client visits, short sprints, workshops and occasional office days. You only pay for the days you use, and the booking is quick.</p>
<h2>When monthly saves money</h2>
<p>If you plan to be in the space more than a couple of weeks, the monthly rate is usually much lower per day. Monthly rentals also make the space yours for the whole term, so you can leave equipment and set up properly.</p>
<h2>How the amount is calculated</h2>
<p>Your quoted amount is the rate multiplied by the units: days are counted inclusively, and months are whole calendar months (with a minimum of one). Staff confirm the final amount when your booking is approved.</p>
HTML,
	),
	array(
		'title'   => 'Five tips for a productive first week in your new workspace',
		'photo'   => 'space-desk-d2.jpg',
		'content' => <<<'HTML'
<p>Moving into a new workspace is a fresh start. A little planning makes the first week much smoother.</p>
<h2>1. Set up before you sit down</h2>
<p>Connect to the Wi-Fi, plug in your monitor arm and test your power strip. Five minutes of setup saves a morning of fiddling.</p>
<h2>2. Find your rhythm</h2>
<p>Note when the shared studio is quiet and when it buzzes. Book meeting-room time for the hours when you need to talk.</p>
<h2>3. Introduce yourself</h2>
<p>The people around you are the best part of a shared workspace. Say hello on day one — it makes asking for help much easier.</p>
<h2>4. Keep your desk light</h2>
<p>Use the lockable storage for what you don't need every day. A clear desk keeps the focus.</p>
<h2>5. Plan your first booking</h2>
<p>If you're on a daily rental, book your next days early so the dates you want are still free.</p>
HTML,
	),
);

$wr_blog_ids = array();
foreach ( $wr_blog_posts as $wr_post ) {
	$wr_post_id = wp_insert_post(
		array(
			'post_type'    => 'post',
			'post_status'  => 'publish',
			'post_title'   => $wr_post['title'],
			'post_content' => $wr_post['content'],
			'post_category' => array( $wr_blog_cat_id ),
		),
		true
	);
	if ( is_wp_error( $wr_post_id ) ) {
		WP_CLI::error( 'Post "' . $wr_post['title'] . '": ' . $wr_post_id->get_error_message() );
	}
	if ( ! empty( $wr_post['photo'] ) && ! $wr_attach_photo( $wr_post_id, $wr_post['photo'] ) ) {
		WP_CLI::warning( 'Could not attach photo ' . $wr_post['photo'] . ' to "' . $wr_post['title'] . '"' );
	}
	$wr_blog_ids[] = $wr_post_id;
	WP_CLI::log( sprintf( '  Post #%d %s', $wr_post_id, $wr_post['title'] ) );
}

update_option( 'wr_demo_seeded', 1 );
flush_rewrite_rules( true );

WP_CLI::success( sprintf( 'Seeded %d pages, %d workspaces, %d customers, %d reservations and %d posts.', count( $wr_page_ids ), count( $wr_ws_ids ), count( $wr_customer_ids ), count( $wr_reservations ), count( $wr_blog_ids ) ) );
