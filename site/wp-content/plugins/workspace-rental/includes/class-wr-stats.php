<?php
/**
 * Dashboard metrics: monthly booking value series, trends, occupancy and
 * focus lists for the overview screen.
 *
 * Everything here is derived from live reservation, workspace and message
 * data. "Value" means the quoted amount of a reservation (billed offline),
 * counted when the reservation is approved, occupied or completed — a rejected
 * or cancelled booking is worth nothing to the business.
 */

defined( 'ABSPATH' ) || exit;

class WR_Stats {

	/**
	 * Statuses that count toward booked value.
	 */
	const EARNING = array( 'approved', 'occupied', 'completed' );

	/**
	 * Cached reservation list for the current request.
	 *
	 * @var array|null
	 */
	private static $reservations = null;

	/**
	 * All reservations, cached per request.
	 */
	private static function reservations() {
		if ( null === self::$reservations ) {
			self::$reservations = WR_Reservations::query();
		}
		return self::$reservations;
	}

	/**
	 * Clears the cached reservation list (after a write in the same request).
	 */
	public static function flush() {
		self::$reservations = null;
	}

	/**
	 * Booked value of a reservation, 0 when it doesn't count.
	 */
	private static function value( $reservation ) {
		return in_array( $reservation['status'], self::EARNING, true ) ? (float) $reservation['amount'] : 0.0;
	}

	/**
	 * Month key (Y-m) a reservation's value belongs to: the month the rental starts,
	 * falling back to the date it was created when the start date is unusable.
	 */
	private static function month_key( $reservation ) {
		$date = wr_valid_date( $reservation['start'] ) ? $reservation['start'] : '';
		$ts   = $date ? strtotime( $date ) : get_post_timestamp( (int) $reservation['id'] );
		return wp_date( 'Y-m', $ts ? $ts : time() );
	}

	/**
	 * Value booked in each of the last $months months (oldest first).
	 *
	 * @return array<int, array{key:string, label:string, short:string, value:float}>
	 */
	public static function monthly_series( $months = 12 ) {
		$months = max( 1, (int) $months );
		$now    = new DateTimeImmutable( wp_date( 'Y-m-01' ) );
		$buckets = array();

		for ( $i = $months - 1; $i >= 0; $i-- ) {
			$month = $now->modify( "-{$i} months" );
			$key   = $month->format( 'Y-m' );
			$buckets[ $key ] = array(
				'key'   => $key,
				'label' => date_i18n( 'M Y', $month->getTimestamp() ),
				'short' => strtoupper( date_i18n( 'M', $month->getTimestamp() ) ),
				'value' => 0.0,
			);
		}

		foreach ( self::reservations() as $reservation ) {
			$value = self::value( $reservation );
			if ( $value <= 0 ) {
				continue;
			}
			$key = self::month_key( $reservation );
			if ( isset( $buckets[ $key ] ) ) {
				$buckets[ $key ]['value'] += $value;
			}
		}

		return array_values( $buckets );
	}

	/**
	 * Revenue for the last 12 months, the previous 12 months, and the growth between them
	 * as a percentage (null when there is no previous value to compare against).
	 *
	 * @return array{current:float, previous:float, growth:float|null}
	 */
	public static function revenue_trend() {
		$current  = 0.0;
		$previous = 0.0;
		$cutoff   = new DateTimeImmutable( wp_date( 'Y-m-01' ) );
		$cutoff   = $cutoff->modify( '-11 months' )->format( 'Y-m' );
		$before   = ( new DateTimeImmutable( wp_date( 'Y-m-01' ) ) )->modify( '-23 months' )->format( 'Y-m' );
		$last     = wp_date( 'Y-m' );

		foreach ( self::reservations() as $reservation ) {
			$value = self::value( $reservation );
			if ( $value <= 0 ) {
				continue;
			}
			$key = self::month_key( $reservation );
			if ( $key >= $cutoff && $key <= $last ) {
				$current += $value;
			} elseif ( $key >= $before && $key < $cutoff ) {
				$previous += $value;
			}
		}

		return array(
			'current'  => $current,
			'previous' => $previous,
			'growth'   => $previous > 0 ? ( ( $current - $previous ) / $previous ) * 100 : null,
		);
	}

	/**
	 * Booked value in the current calendar month and the change against the same
	 * point in the previous month (by start date, so it is comparable mid-month).
	 *
	 * @return array{current:float, previous:float, growth:float|null}
	 */
	public static function month_trend() {
		$current  = 0.0;
		$previous = 0.0;
		$today    = new DateTimeImmutable( wp_date( 'Y-m-d' ) );
		$this_m   = $today->format( 'Y-m' );
		$prev_m   = $today->modify( '-1 month' )->format( 'Y-m' );
		$day      = (int) $today->format( 'j' );

		foreach ( self::reservations() as $reservation ) {
			$value = self::value( $reservation );
			if ( $value <= 0 || ! wr_valid_date( $reservation['start'] ) ) {
				continue;
			}
			$key = substr( $reservation['start'], 0, 7 );
			if ( $key === $this_m ) {
				$current += $value;
			} elseif ( $key === $prev_m && (int) substr( $reservation['start'], 8, 2 ) <= $day ) {
				$previous += $value;
			}
		}

		return array(
			'current'  => $current,
			'previous' => $previous,
			'growth'   => $previous > 0 ? ( ( $current - $previous ) / $previous ) * 100 : null,
		);
	}

	/**
	 * Counts of records currently in each pipeline state.
	 *
	 * @return array{workspaces:array, reservations:array, totals:array}
	 */
	public static function overview() {
		$reservations = self::reservations();
		$workspaces   = WR_Workspaces::query( false );

		$reservation_counts = array_fill_keys( array_keys( WR_Reservations::STATUSES ), 0 );
		$booked_value       = 0.0;
		$upcoming           = 0;
		$today              = wr_today();

		foreach ( $reservations as $reservation ) {
			if ( isset( $reservation_counts[ $reservation['status'] ] ) ) {
				$reservation_counts[ $reservation['status'] ]++;
			}
			$booked_value += self::value( $reservation );
			if ( in_array( $reservation['status'], array( 'approved', 'occupied', 'pending' ), true )
				&& $reservation['end'] >= $today ) {
				$upcoming++;
			}
		}

		$workspace_counts = array_fill_keys( array_keys( WR_Workspaces::STATUSES ), 0 );
		foreach ( $workspaces as $workspace ) {
			if ( isset( $workspace_counts[ $workspace['status'] ] ) ) {
				$workspace_counts[ $workspace['status'] ]++;
			}
		}

		$total_ws       = array_sum( $workspace_counts );
		$occupied       = $workspace_counts['occupied'];
		$available_share = $total_ws > 0 ? ( $workspace_counts['available'] / $total_ws ) * 100 : 0.0;
		$occupancy      = $total_ws > 0 ? ( $occupied / $total_ws ) * 100 : 0.0;

		return array(
			'workspaces'   => array_merge( array( 'total' => $total_ws ), $workspace_counts ),
			'reservations' => array_merge( array( 'all' => count( $reservations ) ), $reservation_counts ),
			'totals'       => array(
				'booked_value'    => $booked_value,
				'customers'       => count( WR_Customers::query( false ) ),
				'messages'        => WR_Messages::count(),
				'upcoming'        => $upcoming,
				'occupancy'       => $occupancy,
				'available_share' => $available_share,
			),
		);
	}

	/**
	 * Reservations starting within the next $days days, soonest first.
	 */
	public static function upcoming( $days = 30 ) {
		$today = wr_today();
		$until = wp_date( 'Y-m-d', strtotime( "$today +{$days} days" ) );
		$out   = array();

		foreach ( self::reservations() as $reservation ) {
			if ( ! in_array( $reservation['status'], array( 'approved', 'occupied' ), true ) ) {
				continue;
			}
			if ( $reservation['start'] < $today || $reservation['start'] > $until ) {
				continue;
			}
			$out[] = $reservation;
		}

		usort(
			$out,
			static function ( $a, $b ) {
				return strcmp( $a['start'], $b['start'] );
			}
		);

		return $out;
	}

	/**
	 * Workspaces with their next blocking booking (or null), for the overview list.
	 *
	 * @return array<int, array{workspace:array, next:array|null}>
	 */
	public static function workspace_schedule() {
		$today = wr_today();
		$rows  = array();

		foreach ( WR_Workspaces::query( false ) as $workspace ) {
			$next = null;
			foreach ( self::reservations() as $reservation ) {
				if ( (int) $reservation['workspace_id'] !== (int) $workspace['id'] ) {
					continue;
				}
				if ( ! in_array( $reservation['status'], array( 'pending', 'approved', 'occupied' ), true ) ) {
					continue;
				}
				if ( $reservation['end'] < $today ) {
					continue;
				}
				if ( ! $next || $reservation['start'] < $next['start'] ) {
					$next = $reservation;
				}
			}
			$rows[] = array(
				'workspace' => $workspace,
				'next'      => $next,
			);
		}

		return $rows;
	}

	/**
	 * Share of revenue by workspace type for the current year.
	 *
	 * @return array<string, float> type key => share (0-100)
	 */
	public static function type_split() {
		$year = substr( wr_today(), 0, 4 );
		$sums = array();

		foreach ( self::reservations() as $reservation ) {
			$value = self::value( $reservation );
			if ( $value <= 0 || substr( $reservation['start'], 0, 4 ) !== $year ) {
				continue;
			}
			$workspace = WR_Workspaces::get( $reservation['workspace_id'] );
			$type      = $workspace ? $workspace['type'] : 'other';
			$sums[ $type ] = ( $sums[ $type ] ?? 0 ) + $value;
		}

		$total = array_sum( $sums );
		if ( $total <= 0 ) {
			return array();
		}

		$shares = array();
		foreach ( $sums as $type => $sum ) {
			$shares[ $type ] = ( $sum / $total ) * 100;
		}
		arsort( $shares );
		return $shares;
	}

	/**
	 * The most recent reservations for the overview table.
	 */
	public static function latest_reservations( $limit = 5 ) {
		return array_slice( self::reservations(), 0, max( 1, (int) $limit ) );
	}

	/**
	 * A one-sentence operational summary for the overview headline.
	 */
	public static function highlight() {
		$overview = self::overview();
		$pending  = $overview['reservations']['pending'];
		$upcoming = $overview['totals']['upcoming'];

		if ( $pending > 0 ) {
			return sprintf(
				'%d pending %s waiting for your review.',
				$pending,
				1 === $pending ? 'request' : 'requests'
			);
		}
		if ( $upcoming > 0 ) {
			return sprintf( '%d upcoming %s on the calendar.', $upcoming, 1 === $upcoming ? 'booking' : 'bookings' );
		}
		return 'Your rental calendar is clear. Share a workspace link to start receiving inquiries.';
	}
}
