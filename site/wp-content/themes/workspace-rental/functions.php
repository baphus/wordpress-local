<?php
/**
 * Workspace Rental theme functions: assets, theme supports, contact details
 * and small helpers that read workspace data from the Workspace Rental plugin.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default contact details, editable under Appearance → Customize → Contact details.
 */
function wr_theme_defaults() {
	return array(
		'email'   => 'hello@workspace.local',
		'phone'   => '+63 917 000 0000',
		'address' => '123 Ayala Avenue, Makati City',
		'hours'   => 'Mon–Sat, 8:00 AM – 6:00 PM',
	);
}

/**
 * Returns one contact detail from the Customizer or its default.
 */
function wr_theme_contact( $key ) {
	$defaults = wr_theme_defaults();
	return (string) get_theme_mod( 'wr_' . $key, $defaults[ $key ] ?? '' );
}

/**
 * Public URL of the workspaces archive (falls back to /workspaces/ if the plugin is inactive).
 */
function wr_theme_workspaces_url() {
	$url = get_post_type_archive_link( 'wr_workspace' );
	return $url ? $url : home_url( '/workspaces/' );
}

/**
 * URL of a page by slug (falls back to /slug/ if the page hasn't been created).
 */
function wr_theme_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
}

/**
 * URL of the blog index (the page set as the WordPress "Posts page").
 * Falls back to /rates/ — the page this theme ships as the blog — when unset.
 */
function wr_theme_blog_url() {
	$page_id = (int) get_option( 'page_for_posts' );
	if ( $page_id ) {
		return (string) get_permalink( $page_id );
	}
	return home_url( '/rates/' );
}

/**
 * URL of a stock placeholder image bundled with the theme.
 */
function wr_theme_img( $name ) {
	return get_template_directory_uri() . '/assets/img/' . $name;
}

/**
 * Inline SVG icon used on the landing page. Returns an empty string for unknown names.
 */
function wr_theme_icon( $name ) {
	$icons = array(
		'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/>',
		'building' => '<path d="M4 21V8l8-5 8 5v13"/><path d="M9 21v-6h6v6M9 11h.01M15 11h.01"/>',
		'tag'      => '<path d="M20.5 13.5 13 21a2 2 0 0 1-2.8 0L3 13.8V4h9.8l7.7 7.7a1.3 1.3 0 0 1 0 1.8Z"/><circle cx="8" cy="8" r="1.2"/>',
		'chat'     => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1.1-4.6A8 8 0 1 1 21 12Z"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'phone'    => '<path d="M21 16.9v2.4a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.1 3.6 2 2 0 0 1 3.1 1.4h2.4a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 3a2 2 0 0 1-.5 2.1l-1 1a16 16 0 0 0 6 6l1-1a2 2 0 0 1 2.1-.5c1 .3 1.9.6 3 .7a2 2 0 0 1 1.7 2.1Z"/>',
		'mail'     => '<rect x="2.5" y="5" width="19" height="14" rx="3"/><path d="m3.5 7 8.5 6 8.5-6"/>',
		'pin'      => '<path d="M20 10c0 5.2-8 11-8 11S4 15.2 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.6"/>',
		'wifi'     => '<path d="M2.5 9a15 15 0 0 1 19 0M6 12.5a10 10 0 0 1 12 0M9.5 16a4.5 4.5 0 0 1 5 0"/><circle cx="12" cy="19.5" r=".9" fill="currentColor" stroke="none"/>',
		'aircon'   => '<path d="M12 2v20M4.2 6.5l15.6 11M19.8 6.5 4.2 17.5"/>',
		'power'    => '<path d="M13 2 4.5 13.5H11L10 22l8.5-11.5H12L13 2Z"/>',
		'meeting'  => '<circle cx="9" cy="8" r="3.2"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5.2a3.2 3.2 0 0 1 0 5.6M17.5 14.4A6.5 6.5 0 0 1 21.5 20"/>',
		'printer'  => '<path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/>',
		'storage'  => '<rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 10h18M10 14h4"/>',
		'access'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
		'kitchen'  => '<path d="M4 8h12v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V8ZM16 9h2.5a3 3 0 0 1 0 6H16M6 2.5c0 1.5 1.5 1.5 1.5 3M10.5 2.5c0 1.5 1.5 1.5 1.5 3"/>',
	);

	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}

	return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
}

/**
 * Lowest positive rate across workspaces, optionally limited to one workspace type.
 */
function wr_theme_min_rate( $workspaces, $field, $type = '' ) {
	$min = 0.0;
	foreach ( $workspaces as $workspace ) {
		if ( '' !== $type && $workspace['type'] !== $type ) {
			continue;
		}
		$rate = (float) ( $workspace[ $field ] ?? 0 );
		if ( $rate > 0 && ( 0.0 === $min || $rate < $min ) ) {
			$min = $rate;
		}
	}
	return $min;
}

/**
 * One-line rate summary such as "₱1,500 / day · ₱25,000 / month".
 */
function wr_theme_rates_text( $workspace ) {
	$parts = array();
	if ( $workspace['day_rate'] > 0 ) {
		$parts[] = wr_money( $workspace['day_rate'] ) . ' / day';
	}
	if ( $workspace['month_rate'] > 0 ) {
		$parts[] = wr_money( $workspace['month_rate'] ) . ' / month';
	}
	return implode( ' · ', $parts );
}

/**
 * Theme supports.
 */
function wr_theme_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'wr_theme_setup' );

/**
 * Fonts, stylesheet and the small site script.
 */
function wr_theme_assets() {
	$version = wp_get_theme()->get( 'Version' );

	wp_enqueue_style( 'wr-font-heading', 'https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&display=swap', array(), null );
	wp_enqueue_style( 'wr-font-body', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap', array(), null );
	wp_enqueue_style( 'wr-theme', get_stylesheet_uri(), array( 'wr-font-heading', 'wr-font-body' ), $version );
	if ( is_front_page() || is_page( 'contact' ) ) {
		wp_enqueue_style( 'wr-landing', get_template_directory_uri() . '/assets/landing.css', array( 'wr-theme' ), $version );
	}
	if ( is_post_type_archive( 'wr_workspace' ) || is_page( 'about' ) || is_home() || is_singular( 'post' ) || is_category() || is_tag() ) {
		wp_enqueue_style( 'wr-pages', get_template_directory_uri() . '/assets/pages.css', array( 'wr-theme' ), $version );
	}
	wp_enqueue_script( 'wr-site', get_template_directory_uri() . '/assets/site.js', array(), $version, true );
}
add_action( 'wp_enqueue_scripts', 'wr_theme_assets' );

/**
 * Contact details in the Customizer so the owner can change them without editing code.
 */
function wr_theme_customize( $wp_customize ) {
	$wp_customize->add_section(
		'wr_contact',
		array(
			'title'    => 'Contact details',
			'priority' => 30,
		)
	);

	$defaults = wr_theme_defaults();
	$fields   = array(
		'email'   => 'Email address',
		'phone'   => 'Phone number',
		'address' => 'Address',
		'hours'   => 'Office hours',
	);

	foreach ( $fields as $key => $label ) {
		$wp_customize->add_setting(
			'wr_' . $key,
			array(
				'default'           => $defaults[ $key ],
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'wr_' . $key,
			array(
				'label'   => $label,
				'section' => 'wr_contact',
				'type'    => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'wr_theme_customize' );
