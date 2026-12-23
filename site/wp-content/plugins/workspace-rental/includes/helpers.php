<?php
/**
 * Small shared helpers used by the plugin and the public theme.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Currency symbol configured in the plugin settings.
 */
function wr_currency() {
	return (string) get_option( 'wr_currency', '₱' );
}

/**
 * Formats an amount with the configured currency symbol.
 */
function wr_money( $amount ) {
	$amount   = (float) $amount;
	$decimals = ( floor( $amount ) === $amount ) ? 0 : 2;
	return wr_currency() . number_format_i18n( $amount, $decimals );
}

/**
 * Compact money for tight spaces: 1,250,000 becomes 1.25M, 12,500 becomes 12.5k.
 * Amounts below 1,000 keep the full wr_money() formatting.
 */
function wr_money_short( $amount ) {
	$amount = (float) $amount;
	$abs    = abs( $amount );
	if ( $abs >= 1000000 ) {
		$value = $amount / 1000000;
		$unit  = 'M';
	} elseif ( $abs >= 1000 ) {
		$value = $amount / 1000;
		$unit  = 'k';
	} else {
		return wr_money( $amount );
	}
	$decimals = ( abs( $value ) < 100 && floor( $value * 10 ) !== $value * 10 ) ? 1 : 0;
	return wr_currency() . number_format_i18n( round( $value, $decimals ), $decimals ) . $unit;
}

/**
 * True when the value is a real calendar date in Y-m-d format.
 */
function wr_valid_date( $date ) {
	if ( ! is_string( $date ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		return false;
	}
	$parsed = DateTime::createFromFormat( 'Y-m-d', $date );
	return $parsed && $parsed->format( 'Y-m-d' ) === $date;
}

/**
 * Today's date in the site's timezone (Y-m-d).
 */
function wr_today() {
	return wp_date( 'Y-m-d' );
}

/**
 * Formats a Y-m-d date for display, e.g. "Jan 5, 2027".
 */
function wr_date( $date ) {
	if ( ! wr_valid_date( $date ) ) {
		return '—';
	}
	return date_i18n( 'M j, Y', strtotime( $date ) );
}

/**
 * Short display date for compact places, e.g. "Jan 5".
 */
function wr_date_short( $date ) {
	if ( ! wr_valid_date( $date ) ) {
		return '—';
	}
	return date_i18n( 'M j', strtotime( $date ) );
}

/**
 * Outputs a status chip. Colours are mapped in CSS from the status slug.
 */
function wr_chip( $status, $label ) {
	printf( '<span class="wr-chip wr-chip--%1$s">%2$s</span>', esc_attr( $status ), esc_html( $label ) );
}

/**
 * Initials for an avatar circle, e.g. "Maria Santos" becomes "MS".
 */
function wr_initials( $name ) {
	$name  = trim( (string) $name );
	$parts = preg_split( '/\s+/', $name );
	$first = mb_substr( (string) ( $parts[0] ?? '' ), 0, 1 );
	$last  = count( $parts ) > 1 ? mb_substr( (string) end( $parts ), 0, 1 ) : '';
	$out   = strtoupper( $first . $last );
	return '' !== $out ? $out : '?';
}

/**
 * Inline SVG icon from a small, consistent set (24x24 grid, 1.8 stroke).
 * Used by the dashboard shell and cards. Returns an empty string for unknown names.
 */
function wr_icon( $name, $size = 20 ) {
	$icons = array(
		'grid'        => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.6"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.6"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.6"/>',
		'building'    => '<path d="M4 20.5V8.2L12 3l8 5.2v12.3"/><path d="M2.5 20.5h19"/><path d="M9.5 20.5v-5h5v5"/><path d="M9 11h.01M15 11h.01"/>',
		'users'       => '<circle cx="9" cy="8" r="3.2"/><path d="M2.8 19.5a6.2 6.2 0 0 1 12.4 0"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.6"/><path d="M17.6 14.3a6.2 6.2 0 0 1 3.6 5.2"/>',
		'calendar'    => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M8 3v4M16 3v4M3.5 10h17"/><path d="M8 14h.01M12 14h.01M16 14h.01M8 17.2h.01M12 17.2h.01"/>',
		'inbox'       => '<path d="M3.5 13.5 6 4.5h12l2.5 9"/><path d="M3.5 13.5V19a1.5 1.5 0 0 0 1.5 1.5h14a1.5 1.5 0 0 0 1.5-1.5v-5.5"/><path d="M3.5 13.5h4.2l1.2 2.2h6.2l1.2-2.2h4.2"/>',
		'sliders'     => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2.2"/><circle cx="9" cy="17" r="2.2"/>',
		'search'      => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-3.6-3.6"/>',
		'bell'        => '<path d="M18 8.5a6 6 0 1 0-12 0c0 6-2.5 7-2.5 7h17S18 14.5 18 8.5Z"/><path d="M10.2 20a2 2 0 0 0 3.6 0"/>',
		'moon'        => '<path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.7 10.7Z"/>',
		'sun'         => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2.2M12 19.3v2.2M4.6 4.6l1.6 1.6M17.8 17.8l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.6 19.4l1.6-1.6M17.8 6.2l1.6-1.6"/>',
		'arrow-right' => '<path d="M4.5 12h15M13 5.5l6.5 6.5-6.5 6.5"/>',
		'arrow-up'    => '<path d="M12 19.5v-15M5.5 11 12 4.5 18.5 11"/>',
		'arrow-down'  => '<path d="M12 4.5v15M5.5 13 12 19.5 18.5 13"/>',
		'arrow-left'  => '<path d="M19.5 12h-15M11 5.5 4.5 12 11 18.5"/>',
		'chevron-down'=> '<path d="m6 9.5 6 6 6-6"/>',
		'chevron-left'=> '<path d="m14 6-6 6 6 6"/>',
		'chevron-right' => '<path d="m9.5 6 6 6-6 6"/>',
		'chevrons-up-down' => '<path d="m8 9 4-4 4 4"/><path d="m8 15 4 4 4-4"/>',
		'plus'        => '<path d="M12 5v14M5 12h14"/>',
		'check'       => '<path d="m5 12.5 4.5 4.5L19 7"/>',
		'x'           => '<path d="M6 6l12 12M18 6 6 18"/>',
		'wallet'      => '<path d="M20.5 8.5V7a2 2 0 0 0-2-2h-13a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2v-1.5"/><path d="M21 8.5h-5.5a2.5 2.5 0 0 0 0 5H21Z"/><path d="M16.2 11h.01"/>',
		'trend'       => '<path d="M3.5 16.5 9 11l3.5 3.5L20.5 6.5"/><path d="M15.5 6.5h5v5"/>',
		'spark'       => '<path d="M12 3.5 13.8 9 19.5 10.8 13.8 12.6 12 18.2 10.2 12.6 4.5 10.8 10.2 9Z"/><path d="M18.5 16.5 19.2 18.6 21.2 19.3 19.2 20 18.5 22.1 17.8 20 15.8 19.3 17.8 18.6Z"/>',
		'clock'       => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 1.8"/>',
		'user'        => '<circle cx="12" cy="8.2" r="3.6"/><path d="M4.8 20a7.2 7.2 0 0 1 14.4 0"/>',
		'mail'        => '<rect x="3" y="5" width="18" height="14" rx="2.6"/><path d="m3.8 7 8.2 6 8.2-6"/>',
		'phone'       => '<path d="M20.5 16.4v2.2a2 2 0 0 1-2.2 2 19.4 19.4 0 0 1-8.5-3 19.2 19.2 0 0 1-5.9-5.9 19.4 19.4 0 0 1-3-8.6 2 2 0 0 1 2-2.2h2.2a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.9a2 2 0 0 1-.5 2.1l-.9 1a15.8 15.8 0 0 0 5.9 5.9l1-.9a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2Z"/>',
		'pin'         => '<path d="M20 10.2c0 5.2-8 10.8-8 10.8s-8-5.6-8-10.8a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10.2" r="2.6"/>',
		'building-2'  => '<path d="M4 20.5V9l8-4.5V20.5"/><path d="M12 11h8v9.5"/><path d="M2.5 20.5h19"/><path d="M7 13h2M7 16.5h2M15.5 15h2M15.5 18h2"/>',
		'photo'       => '<rect x="3" y="4.5" width="18" height="15" rx="2.6"/><circle cx="8.8" cy="9.6" r="1.6"/><path d="m3.6 17 4.6-4.2 3.3 2.9 3.2-3 5.7 5.1"/>',
		'logout'      => '<path d="M9.5 20.5H6a2 2 0 0 1-2-2v-13a2 2 0 0 1 2-2h3.5"/><path d="M15.5 16.5 20 12l-4.5-4.5"/><path d="M20 12H9.5"/>',
		'external'    => '<path d="M14 4.5h5.5V10"/><path d="M19.5 4.5 11 13"/><path d="M18.5 14v4.5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4.5"/>',
		'dots'        => '<circle cx="5.5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="18.5" cy="12" r="1.2"/>',
		'edit'        => '<path d="M4 20h4.2L19.8 8.4a2 2 0 0 0 0-2.8l-1.4-1.4a2 2 0 0 0-2.8 0L4 15.8V20Z"/><path d="m13.8 5.8 4.4 4.4"/>',
		'trash'       => '<path d="M4.5 6.5h15"/><path d="M9 6.5V4.8a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v1.7"/><path d="M6.5 6.5 7.4 19a1.6 1.6 0 0 0 1.6 1.5h6a1.6 1.6 0 0 0 1.6-1.5l.9-12.5"/><path d="M10 10.5v6M14 10.5v6"/>',
		'archive'     => '<rect x="3.5" y="4" width="17" height="4.5" rx="1.4"/><path d="M5 8.5V18a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8.5"/><path d="M10 12.5h4"/>',
		'restore'     => '<path d="M4.5 12a7.5 7.5 0 1 0 2.4-5.5"/><path d="M4.5 4.5V9H9"/>',
		'filter'      => '<path d="M3.5 5.5h17M6.5 12h11M10 18.5h4"/>',
		'download'    => '<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5"/><path d="M4.5 19.5h15"/>',
		'info'        => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5.5"/><path d="M12 7.6h.01"/>',
		'alert'       => '<path d="M12 4.2 21 19.5H3Z"/><path d="M12 9.5v4.6"/><path d="M12 17h.01"/>',
		'settings'    => '<circle cx="12" cy="12" r="3.2"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5v.2a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.6 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.6-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3h.1a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8v.1a1.7 1.7 0 0 0 1.5 1h.2a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
	);

	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}

	return '<svg class="wr-icon" viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
}

/**
 * Outputs an icon (already escaped, static SVG).
 */
function wr_the_icon( $name, $size = 20 ) {
	echo wr_icon( $name, $size ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG markup.
}
