<?php
/**
 * Browser-based seeder for a host without WP-CLI (InfinityFree).
 *
 * This is the same demo content as scripts/seed.php, but it runs through a
 * logged-in WordPress admin instead of the command line, because InfinityFree
 * blocks SSH and WP-CLI.
 *
 * HOW TO USE
 * -----------
 * 1. Upload this file to your WordPress root on the host, i.e. next to
 *    wp-config.php.
 * 2. Log in to wp-admin first (this file requires an administrator session).
 * 3. Open  https://your-domain/seed-live.php  in your browser.
 * 4. Click "Run seeder".
 * 5. DELETE THE FILE from the host when you are done. It self-checks, but it
 *    should not stay on a live server.
 *
 * SAFE TO RE-RUN: pages are matched by slug, demo data is only added once, and
 * the run is refused unless a logged-in administrator triggers it.
 */

require_once __DIR__ . '/wp-load.php';

// ---------------------------------------------------------------------------
// Access control: administrator only, and only via an explicit POST + nonce.
// ---------------------------------------------------------------------------
if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
	status_header( 403 );
	wp_die( 'You must be logged in as an administrator to run this seeder.', 'Forbidden', array( 'response' => 403 ) );
}

$wr_seed_nonce = wp_create_nonce( 'wr_seed_live' );
$wr_seed_run   = isset( $_POST['wr_seed_run'] ) && wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'wr_seed_live' );

// ---------------------------------------------------------------------------
// Plain text output helpers (no WP_CLI here).
// ---------------------------------------------------------------------------
$wr_out_lines = array();
$wr_out       = static function ( $line ) use ( &$wr_out_lines ) {
	$wr_out_lines[] = $line;
};
$wr_fail = static function ( $message ) use ( &$wr_out_lines ) {
	$wr_out_lines[] = 'ERROR: ' . $message;
};
$wr_warn = static function ( $message ) use ( &$wr_out_lines ) {
	$wr_out_lines[] = 'WARNING: ' . $message;
};

$wr_done = false;
$wr_fatal = '';

if ( $wr_seed_run ) {
	if ( ! class_exists( 'WR_Workspaces' ) || ! class_exists( 'WR_Customers' ) || ! class_exists( 'WR_Reservations' ) ) {
		$wr_fatal = 'The Workspace Rental plugin is not active. Activate it under Plugins, then reload this page.';
	} else {
		try {
			// ---------------------------------------------------------------
			// Site title and tagline (WorksPhase brand).
			// ---------------------------------------------------------------
			update_option( 'blogname', 'WorksPhase' );
			update_option( 'blogdescription', 'Private offices and dedicated desks for rent' );

			// ---------------------------------------------------------------
			// Pages.
			// ---------------------------------------------------------------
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
				'rates'   => array(
					'title'    => 'Blog',
					'template' => '',
					'content'  => '',
				),
				'contact' => array(
					'title'    => 'Contact',
					'template' => 'page-contact.php',
					'content'  => "<p>Questions about a workspace, availability or a longer rental? Reach our team directly using the details here, or pick a workspace and send a booking inquiry with your preferred dates.</p>\n<p>We usually reply within one business day during office hours.</p>",
				),
			);

			$wr_page_ids = array();

			foreach ( $wr_pages as $wr_slug => $wr_page ) {
				$wr_existing = get_page_by_path( $wr_slug, OBJECT, 'page' );

				if ( $wr_existing ) {
					$wr_id = (int) $wr_existing->ID;
					if ( 'publish' !== $wr_existing->post_status ) {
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
						),
						true
					);
					if ( is_wp_error( $wr_id ) ) {
						$wr_fail( 'Could not create page ' . $wr_slug . ': ' . $wr_id->get_error_message() );
						continue;
					}
				}

				$wr_page_ids[ $wr_slug ] = (int) $wr_id;

				// Keep the page template in sync.
				update_post_meta( $wr_id, '_wp_page_template', $wr_page['template'] );

				// Keep the seeded copy of a page in sync when it changes.
				if ( in_array( $wr_slug, array( 'about', 'contact' ), true ) && $wr_existing && $wr_existing->post_content !== $wr_page['content'] ) {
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

				$wr_out( 'Page "' . $wr_page['title'] . '" ready (/' . $wr_slug . '/).' );
			}

			// Static front page: Home as front, Blog as posts page.
			if ( ! empty( $wr_page_ids['home'] ) ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $wr_page_ids['home'] );
			}
			if ( ! empty( $wr_page_ids['rates'] ) ) {
				update_option( 'page_for_posts', $wr_page_ids['rates'] );
			}
			$wr_out( 'Reading settings set: Home is the front page, Blog is the posts page.' );

			// ---------------------------------------------------------------
			// Theme contact details (only if they have not been customised).
			// ---------------------------------------------------------------
			$wr_theme_defaults = array(
				'wr_email'   => 'hello@workspace.local',
				'wr_phone'   => '+63 917 000 0000',
				'wr_address' => '123 Ayala Avenue, Makati City',
				'wr_hours'   => 'Mon-Sat, 8:00 AM - 6:00 PM',
			);
			foreach ( $wr_theme_defaults as $wr_key => $wr_value ) {
				if ( false === get_theme_mod( $wr_key, false ) ) {
					set_theme_mod( $wr_key, $wr_value );
				}
			}

			// ---------------------------------------------------------------
			// Demo rental data (one-time).
			// ---------------------------------------------------------------
			if ( get_option( 'wr_demo_seeded' ) ) {
				$wr_out( 'Demo data was already seeded earlier. Skipped (pages and settings were updated).' );
				$wr_done = true;
			} else {
				// The default "Hello world!" post is not part of this demo content.
				$wr_hello = get_post( 1 );
				if ( $wr_hello && 'post' === $wr_hello->post_type && 'hello-world' === $wr_hello->post_name ) {
					wp_delete_post( 1, true );
				}

				// One category for the demo articles.
				$wr_blog_cat = term_exists( 'News', 'category' );
				if ( ! $wr_blog_cat ) {
					$wr_blog_cat = wp_insert_term( 'News', 'category' );
				}
				if ( is_wp_error( $wr_blog_cat ) ) {
					$wr_fail( 'Could not create the News category: ' . $wr_blog_cat->get_error_message() );
					$wr_blog_cat_id = 0;
				} else {
					$wr_blog_cat_id = (int) ( is_array( $wr_blog_cat ) ? $wr_blog_cat['term_id'] : $wr_blog_cat );
					$wr_out( 'Category "News" ready.' );
				}

				// Imports a bundled theme photo into the media library and sets it as a featured image.
				$wr_attach_photo = static function ( $post_id, $file ) {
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
						$post_id
					);
					if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
						return false;
					}

					wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
					return set_post_thumbnail( $post_id, $attachment_id );
				};

				// -----------------------------------------------------------
				// Workspaces.
				// -----------------------------------------------------------
				$wr_workspaces = array(
					array(
						'name'        => 'Private Office A',
						'photo'       => 'space-office-a.jpg',
						'type'        => 'private_office',
						'capacity'    => 2,
						'description' => 'A quiet two-person office with a door that closes, a window onto the courtyard, and enough shelving for a small team. Good for a pair of founders or a consultant who takes client calls.',
						'amenities'   => array( 'wifi', 'aircon', 'power', 'printer', 'storage', 'access', 'kitchen' ),
						'day_rate'    => '1800',
						'month_rate'  => '28000',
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
				);

				$wr_ws_ids = array();
				foreach ( $wr_workspaces as $wr_ws ) {
					$wr_photo = $wr_ws['photo'] ?? '';
					unset( $wr_ws['photo'] );
					$wr_saved = WR_Workspaces::save( $wr_ws );
					if ( is_wp_error( $wr_saved ) ) {
						$wr_fail( 'Workspace "' . $wr_ws['name'] . '": ' . $wr_saved->get_error_message() );
						continue;
					}
					if ( $wr_photo && ! $wr_attach_photo( $wr_saved, $wr_photo ) ) {
						$wr_warn( 'Could not attach photo ' . $wr_photo . ' to ' . $wr_ws['name'] );
					}
					$wr_ws_ids[ $wr_ws['name'] ] = $wr_saved;
					$wr_out( 'Workspace "' . $wr_ws['name'] . '" created.' );
				}

				// -----------------------------------------------------------
				// Customers.
				// -----------------------------------------------------------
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
						$wr_fail( 'Customer "' . $wr_customer['name'] . '": ' . $wr_saved->get_error_message() );
						continue;
					}
					if ( $wr_archive ) {
						WR_Customers::archive( $wr_saved );
					}
					$wr_customer_ids[ $wr_customer['email'] ] = $wr_saved;
					$wr_out( 'Customer "' . $wr_customer['name'] . '" created.' );
				}

				// -----------------------------------------------------------
				// Reservations (relative to today, so the data stays sensible).
				// -----------------------------------------------------------
				$wr_today = new DateTimeImmutable( wr_today() );
				$wr_day   = static function ( $offset ) use ( $wr_today ) {
					return $wr_today->modify( ( $offset >= 0 ? '+' : '' ) . $offset . ' days' )->format( 'Y-m-d' );
				};

				$wr_reservations = array(
					array(
						'customer'    => 'maria@example.com',
						'workspace'   => 'Private Office A',
						'rental_type' => 'day',
						'start'       => $wr_day( 3 ),
						'end'         => $wr_day( 5 ),
						'status'      => 'pending',
						'notes'       => 'Inquiry from the website: two people, moving in next week. Would like to see the office first.',
					),
					array(
						'customer'    => 'james@example.com',
						'workspace'   => 'Private Office A',
						'rental_type' => 'month',
						'start'       => $wr_day( -40 ),
						'end'         => $wr_day( -11 ),
						'status'      => 'completed',
						'notes'       => 'One-month rental, paid in full.',
					),
					array(
						'customer'    => 'aisha@example.com',
						'workspace'   => 'Private Office B',
						'rental_type' => 'month',
						'start'       => $wr_day( 7 ),
						'end'         => $wr_day( 37 ),
						'status'      => 'approved',
						'notes'       => 'Approved; awaiting move-in and first payment.',
					),
					array(
						'customer'    => 'carlo@example.com',
						'workspace'   => 'Private Office B',
						'rental_type' => 'day',
						'start'       => $wr_day( 7 ),
						'end'         => $wr_day( 9 ),
						'status'      => 'rejected',
						'notes'       => 'Dates were already held by another booking.',
					),
					array(
						'customer'    => 'maria@example.com',
						'workspace'   => 'Dedicated Desk D1',
						'rental_type' => 'month',
						'start'       => $wr_day( -5 ),
						'end'         => $wr_day( 25 ),
						'status'      => 'occupied',
						'notes'       => 'Currently renting this desk.',
					),
					array(
						'customer'    => 'james@example.com',
						'workspace'   => 'Dedicated Desk D2',
						'rental_type' => 'day',
						'start'       => $wr_day( 1 ),
						'end'         => $wr_day( 2 ),
						'status'      => 'cancelled',
						'notes'       => 'Customer cancelled before approval.',
					),
					array(
						'customer'    => 'james@example.com',
						'workspace'   => 'Dedicated Desk D1',
						'rental_type' => 'day',
						'start'       => $wr_day( -20 ),
						'end'         => $wr_day( -18 ),
						'status'      => 'completed',
						'notes'       => '',
					),
					array(
						'customer'    => 'aisha@example.com',
						'workspace'   => 'Private Office C',
						'rental_type' => 'month',
						'start'       => $wr_day( -2 ),
						'end'         => $wr_day( 28 ),
						'status'      => 'occupied',
						'notes'       => 'Six-person team, monthly rental.',
					),
				);

				foreach ( $wr_reservations as $wr_res ) {
					if ( empty( $wr_customer_ids[ $wr_res['customer'] ] ) || empty( $wr_ws_ids[ $wr_res['workspace'] ] ) ) {
						$wr_warn( 'Skipped reservation for ' . $wr_res['customer'] . ' / ' . $wr_res['workspace'] . ' (missing customer or workspace).' );
						continue;
					}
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
						$wr_fail( 'Reservation ' . $wr_res['customer'] . ' / ' . $wr_res['workspace'] . ': ' . $wr_saved->get_error_message() );
						continue;
					}
					$wr_out( 'Reservation #' . $wr_saved . ' created (' . $wr_res['status'] . ').' );
				}

				// -----------------------------------------------------------
				// Demo blog posts.
				// -----------------------------------------------------------
				$wr_blog_posts = array(
					array(
						'title'   => 'How to choose between a private office and a dedicated desk',
						'photo'   => 'space-office-b.jpg',
						'content' => "<p>Choosing a workspace comes down to how you work: how many people you need to seat, how much privacy you need, and whether your team grows quickly.</p>\n<h2>Private office</h2>\n<p>A private office is a lockable room for two to six people. It's the right choice when you need to talk freely, store equipment securely, and keep your team together. Rent by the day for a project push, or by the month for a steady home base.</p>\n<h2>Dedicated desk</h2>\n<p>A dedicated desk is your own desk in the shared studio. It's ideal for freelancers and solo workers who want a professional place to work without paying for a whole room. You get a lockable drawer, a monitor arm and a power strip within reach.</p>\n<h2>Still unsure?</h2>\n<p>Send us an inquiry with your team size and preferred dates. We'll confirm what's available and recommend the best fit for your budget.</p>",
					),
					array(
						'title'   => 'Daily or monthly: picking the right rental term',
						'photo'   => 'space-desk-d1.jpg',
						'content' => "<p>Every workspace lists a daily rate and, where offered, a monthly rate. Which one makes sense depends on how long you need the space.</p>\n<h2>When daily works best</h2>\n<p>Daily rentals are perfect for client visits, short sprints, workshops and occasional office days. You only pay for the days you use, and the booking is quick.</p>\n<h2>When monthly saves money</h2>\n<p>If you plan to be in the space more than a couple of weeks, the monthly rate is usually much lower per day. Monthly rentals also make the space yours for the whole term, so you can leave equipment and set up properly.</p>\n<h2>How the amount is calculated</h2>\n<p>Your quoted amount is the rate multiplied by the units: days are counted inclusively, and months are whole calendar months (with a minimum of one). Staff confirm the final amount when your booking is approved.</p>",
					),
					array(
						'title'   => 'Five tips for a productive first week in your new workspace',
						'photo'   => 'space-desk-d2.jpg',
						'content' => "<p>Moving into a new workspace is a fresh start. A little planning makes the first week much smoother.</p>\n<h2>1. Set up before you sit down</h2>\n<p>Connect to the Wi-Fi, plug in your monitor arm and test your power strip. Five minutes of setup saves a morning of fiddling.</p>\n<h2>2. Find your rhythm</h2>\n<p>Note when the shared studio is quiet and when it buzzes. Book meeting-room time for the hours when you need to talk.</p>\n<h2>3. Introduce yourself</h2>\n<p>The people around you are the best part of a shared workspace. Say hello on day one &mdash; it makes asking for help much easier.</p>\n<h2>4. Keep your desk light</h2>\n<p>Use the lockable storage for what you don't need every day. A clear desk keeps the focus.</p>\n<h2>5. Plan your first booking</h2>\n<p>If you're on a daily rental, book your next days early so the dates you want are still free.</p>",
					),
				);

				foreach ( $wr_blog_posts as $wr_post ) {
					$wr_post_id = wp_insert_post(
						array(
							'post_type'     => 'post',
							'post_status'   => 'publish',
							'post_title'    => $wr_post['title'],
							'post_content'  => $wr_post['content'],
							'post_category' => $wr_blog_cat_id ? array( $wr_blog_cat_id ) : array(),
						),
						true
					);
					if ( is_wp_error( $wr_post_id ) ) {
						$wr_fail( 'Post "' . $wr_post['title'] . '": ' . $wr_post_id->get_error_message() );
						continue;
					}
					if ( ! empty( $wr_post['photo'] ) && ! $wr_attach_photo( $wr_post_id, $wr_post['photo'] ) ) {
						$wr_warn( 'Could not attach photo ' . $wr_post['photo'] . ' to "' . $wr_post['title'] . '"' );
					}
					$wr_out( 'Post "' . $wr_post['title'] . '" created.' );
				}

				update_option( 'wr_demo_seeded', 1 );
			}

			flush_rewrite_rules( true );
			$wr_out( 'Rewrite rules flushed. Permalinks should now resolve.' );
			$wr_done = true;
		} catch ( Throwable $e ) {
			$wr_fatal = 'Seeding stopped early: ' . $e->getMessage();
		}
	}
}

// ---------------------------------------------------------------------------
// Minimal page.
// ---------------------------------------------------------------------------
header( 'Content-Type: text/html; charset=utf-8' );
header( 'X-Robots-Tag: noindex, nofollow', true );
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Workspace Rental — seed demo content</title>
	<style>
		body { font-family: -apple-system, Segoe UI, Roboto, sans-serif; margin: 0; background: #f4f4f5; color: #18181b; }
		.wrap { max-width: 760px; margin: 40px auto; padding: 0 20px 60px; }
		.card { background: #fff; border: 1px solid #e4e4e7; border-radius: 10px; padding: 24px; margin-bottom: 20px; }
		h1 { font-size: 1.4rem; margin: 0 0 6px; }
		p.lead { margin: 0 0 18px; color: #52525b; }
		pre { background: #18181b; color: #e4e4e7; padding: 16px; border-radius: 8px; overflow: auto; font-size: 13px; line-height: 1.55; }
		.btn { display: inline-block; background: #2563eb; color: #fff; border: 0; padding: 12px 20px; border-radius: 8px; font-size: 15px; cursor: pointer; }
		.btn:hover { background: #1d4ed8; }
		.ok { color: #15803d; font-weight: 600; }
		.err { color: #b91c1c; font-weight: 600; }
		.note { font-size: 13px; color: #71717a; }
	</style>
</head>
<body>
<div class="wrap">

	<div class="card">
		<h1>Workspace Rental — seed demo content</h1>
		<p class="lead">This will create the pages, workspaces, customers, reservations and blog posts for the demo site. It is safe to run more than once: pages are matched by slug, and demo data is only added once.</p>

		<?php if ( $wr_fatal ) : ?>
			<p class="err"><?php echo esc_html( $wr_fatal ); ?></p>
		<?php endif; ?>

		<?php if ( $wr_out_lines ) : ?>
			<pre><?php echo esc_html( implode( "\n", $wr_out_lines ) ); ?></pre>
		<?php endif; ?>

		<?php if ( $wr_done ) : ?>
			<p class="ok">Seeding finished. Check the site and wp-admin to confirm.</p>
		<?php endif; ?>

		<?php if ( ! $wr_done ) : ?>
			<form method="post" action="">
				<?php wp_nonce_field( 'wr_seed_live' ); ?>
				<input type="hidden" name="wr_seed_run" value="1">
				<button class="btn" type="submit">Run seeder</button>
			</form>
		<?php endif; ?>
	</div>

	<div class="card">
		<p class="note"><strong>Delete this file</strong> (<code>seed-live.php</code>) from your hosting account once seeding is done. It is protected by an administrator login and a nonce, but it does not belong on a live server.</p>
	</div>

</div>
</body>
</html>
