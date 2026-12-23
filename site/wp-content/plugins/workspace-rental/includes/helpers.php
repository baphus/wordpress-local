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
 * Outputs a status chip. Colours are mapped in CSS from the status slug.
 */
function wr_chip( $status, $label ) {
	printf( '<span class="wr-chip wr-chip--%1$s">%2$s</span>', esc_attr( $status ), esc_html( $label ) );
}
