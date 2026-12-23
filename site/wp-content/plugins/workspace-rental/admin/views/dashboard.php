<?php
/**
 * Dashboard: the overview screen.
 *
 * Greeting + momentum card, four key metrics, a 12-month booked-value chart
 * with an insight panel, an availability schedule and the latest bookings.
 *
 * @var array $data {
 *     @type array $overview   Counts from WR_Stats::overview().
 *     @type array $series     Monthly booked value, oldest first.
 *     @type array $quarterly  Quarterly booked value.
 *     @type array $revenue    Last 12 months vs previous 12.
 *     @type array $month      This month vs same point last month.
 *     @type array $upcoming   Reservations starting in the next 30 days.
 *     @type array $schedule   Workspaces with their next blocking booking.
 *     @type array $recent     Latest 5 reservations.
 *     @type string $highlight One-sentence operational summary.
 *     @type array $workspaces Active workspaces.
 * }
 * @var array|null $notice
 */

defined( 'ABSPATH' ) || exit;

$overview    = $data['overview'];
$totals      = $overview['totals'];
$res_counts  = $overview['reservations'];
$ws_counts   = $overview['workspaces'];
$revenue     = $data['revenue'];
$month       = $data['month'];
$series      = $data['series'];
$schedule    = $data['schedule'];
$recent      = $data['recent'];
$upcoming    = $data['upcoming'];

$user      = wp_get_current_user();
$name      = $user->display_name ? $user->display_name : $user->user_login;
$first     = preg_split( '/\s+/', trim( $name ) );
$first     = $first && '' !== $first[0] ? $first[0] : $name;

$growth    = $revenue['growth'];
$month_growth = $month['growth'];

$format_pct = static function ( $value ) {
	if ( null === $value ) {
		return null;
	}
	return ( $value > 0 ? '+' : '' ) . number_format_i18n( $value, 1 ) . '%';
};

$trend_class = static function ( $value ) {
	if ( null === $value ) {
		return 'flat';
	}
	if ( $value > 0.05 ) {
		return 'up';
	}
	if ( $value < -0.05 ) {
		return 'down';
	}
	return 'flat';
};

$trend_icon = static function ( $value ) {
	if ( null === $value || abs( $value ) <= 0.05 ) {
		return '';
	}
	return wr_icon( $value > 0 ? 'arrow-up' : 'arrow-down', 12 );
};

$revenue_pct   = $format_pct( $growth );
$revenue_class = $trend_class( $growth );
$month_pct     = $format_pct( $month_growth );
$month_class   = $trend_class( $month_growth );

$total_ws      = max( 1, (int) $ws_counts['total'] );
$available_pct = (int) round( $ws_counts['available'] / $total_ws * 100 );
$occupied_pct  = (int) round( $ws_counts['occupied'] / $total_ws * 100 );
$maintenance_pct = max( 0, 100 - $available_pct - $occupied_pct );

$chart_max = 0.0;
foreach ( $series as $point ) {
	$chart_max = max( $chart_max, (float) $point['value'] );
}
$chart_max = max( $chart_max, 1.0 );
$last_index = count( $series ) - 1;

$series_total = 0.0;
foreach ( $series as $point ) {
	$series_total += (float) $point['value'];
}

$pending = (int) $res_counts['pending'];
$next_upcoming = $upcoming ? $upcoming[0] : null;

WR_Admin::render_header( 'dashboard', $notice );
?>
<div class="wr-hero">
	<div class="wr-hero__text">
		<p class="wr-overline">Overview</p>
		<h1 class="wr-hero__title">Welcome back, <?php echo esc_html( $first ); ?></h1>
		<p class="wr-hero__sub">
			<?php
			echo wp_kses_post(
				wp_kses(
					$data['highlight'],
					array( 'strong' => array() )
				)
			);
			?>
		</p>
	</div>
	<div class="wr-hero__side">
		<div class="wr-hero__actions">
			<?php if ( $pending > 0 ) : ?>
				<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'status' => 'pending' ) ) ); ?>">
					<?php wr_the_icon( 'inbox', 16 ); ?>
					Review <?php echo esc_html( $pending ); ?> pending
				</a>
			<?php endif; ?>
			<a class="wr-btn wr-btn--primary" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'new' ) ) ); ?>">
				<?php wr_the_icon( 'plus', 16 ); ?>
				New reservation
			</a>
		</div>
		<div class="wr-momentum">
			<span class="wr-momentum__icon<?php echo 'down' === $revenue_class ? ' is-down' : ( 'flat' === $revenue_class ? ' is-flat' : '' ); ?>" aria-hidden="true">
				<?php wr_the_icon( 'flat' === $revenue_class ? 'trend' : ( 'down' === $revenue_class ? 'arrow-down' : 'arrow-up' ), 18 ); ?>
			</span>
			<div>
				<p class="wr-momentum__label">Booked value · 12 months</p>
				<p class="wr-momentum__value">
					<span><?php echo esc_html( wr_money_short( $revenue['current'] ) ); ?></span>
					<?php if ( $revenue_pct ) : ?>
						<span class="wr-trend wr-trend--<?php echo esc_attr( $revenue_class ); ?>">
							<?php echo esc_html( $revenue_pct ); ?>
							<small>vs prior year</small>
						</span>
					<?php endif; ?>
				</p>
			</div>
		</div>
	</div>
</div>

<div class="wr-stats">
	<div class="wr-card wr-stat">
		<div class="wr-stat__top">
			<span class="wr-stat__icon"><?php wr_the_icon( 'wallet', 18 ); ?></span>
			<?php if ( $revenue_pct ) : ?>
				<span class="wr-stat__delta wr-stat__delta--<?php echo esc_attr( $revenue_class ); ?>">
					<?php wr_the_icon( $revenue_class === 'down' ? 'arrow-down' : 'arrow-up', 11 ); ?>
					<?php echo esc_html( $revenue_pct ); ?>
				</span>
			<?php endif; ?>
		</div>
		<span class="wr-stat__label">Booked value</span>
		<span class="wr-stat__value"><?php echo esc_html( wr_money_short( $totals['booked_value'] ) ); ?></span>
		<span class="wr-stat__meta">Last 12 months · <?php echo esc_html( wr_money_short( $revenue['current'] ) ); ?> in this period</span>
	</div>

	<div class="wr-card wr-stat">
		<div class="wr-stat__top">
			<span class="wr-stat__icon wr-stat__icon--green"><?php wr_the_icon( 'building', 18 ); ?></span>
			<span class="wr-stat__delta wr-stat__delta--flat"><?php echo esc_html( $available_pct ); ?>% open</span>
		</div>
		<span class="wr-stat__label">Workspaces</span>
		<span class="wr-stat__value"><?php echo esc_html( $ws_counts['total'] ); ?></span>
		<span class="wr-stat__meta"><?php echo esc_html( $ws_counts['available'] ); ?> available · <?php echo esc_html( $ws_counts['occupied'] ); ?> occupied</span>
	</div>

	<div class="wr-card wr-stat">
		<div class="wr-stat__top">
			<span class="wr-stat__icon wr-stat__icon--amber"><?php wr_the_icon( 'calendar', 18 ); ?></span>
			<span class="wr-stat__delta wr-stat__delta--<?php echo esc_attr( $month_class ); ?>">
				<?php if ( $month_pct ) : ?>
					<?php wr_the_icon( $month_class === 'down' ? 'arrow-down' : 'arrow-up', 11 ); ?>
					<?php echo esc_html( $month_pct ); ?>
				<?php else : ?>
					No prior month
				<?php endif; ?>
			</span>
		</div>
		<span class="wr-stat__label">This month</span>
		<span class="wr-stat__value"><?php echo esc_html( wr_money_short( $month['current'] ) ); ?></span>
		<span class="wr-stat__meta">Booked value starting this month</span>
	</div>

	<div class="wr-card wr-stat">
		<div class="wr-stat__top">
			<span class="wr-stat__icon wr-stat__icon--red"><?php wr_the_icon( 'inbox', 18 ); ?></span>
			<?php if ( $pending > 0 ) : ?>
				<span class="wr-stat__delta wr-stat__delta--down">Needs review</span>
			<?php else : ?>
				<span class="wr-stat__delta wr-stat__delta--flat">All clear</span>
			<?php endif; ?>
		</div>
		<span class="wr-stat__label">Pending requests</span>
		<span class="wr-stat__value"><?php echo esc_html( $pending ); ?></span>
		<span class="wr-stat__meta"><?php echo esc_html( $totals['upcoming'] ); ?> upcoming bookings on the calendar</span>
	</div>
</div>

<div class="wr-dash-grid">
	<section class="wr-card wr-chart-card" aria-labelledby="wr-chart-title" data-wr-chart>
		<div class="wr-chart-card__head">
			<div>
				<h2 class="wr-chart-card__title" id="wr-chart-title">Booked value</h2>
				<p class="wr-chart-card__sub">Reservation value over the last 12 months</p>
			</div>

			<div class="wr-seg" role="group" aria-label="Chart period">
				<button type="button" class="wr-seg__btn" data-wr-chart-mode="monthly" aria-pressed="true">Monthly</button>
				<button type="button" class="wr-seg__btn" data-wr-chart-mode="quarterly" aria-pressed="false">Quarterly</button>
			</div>

			<div class="wr-chart-card__total">
				<span class="wr-chart-card__total-value" data-wr-chart-total><?php echo esc_html( wr_money_short( $series_total ) ); ?></span>
				<span class="wr-chart-card__total-label">
					<?php
					if ( $revenue_pct ) {
						echo esc_html( $revenue_pct . ' vs previous 12 months' );
					} else {
						echo esc_html( 'No earlier data to compare' );
					}
					?>
				</span>
			</div>
		</div>

		<div class="wr-chart">
			<p class="wr-chart__peak" aria-hidden="true"><?php echo esc_html( wr_money_short( $chart_max ) ); ?></p>
			<div class="wr-chart__cols" data-wr-chart-bars>
				<?php foreach ( $series as $index => $point ) : ?>
					<?php
					$height = $chart_max > 0 ? max( 3, round( ( $point['value'] / $chart_max ) * 100 ) ) : 3;
					$is_current = $index === $last_index;
					$is_empty   = (float) $point['value'] <= 0;
					?>
					<button type="button" class="wr-chart__col<?php echo $is_current ? ' is-current' : ''; ?>" aria-label="<?php echo esc_attr( $point['label'] . ': ' . wr_money( $point['value'] ) ); ?>">
						<span class="wr-chart__track">
							<span class="wr-chart__bar<?php echo $is_empty ? ' is-empty' : ''; ?>" style="height: <?php echo esc_attr( $height ); ?>%; animation-delay: <?php echo esc_attr( $index * 35 ); ?>ms"></span>
							<span class="wr-chart__tip">
								<span><?php echo esc_html( wr_money_short( $point['value'] ) ); ?></span>
								<small><?php echo esc_html( $point['label'] ); ?></small>
							</span>
						</span>
						<span class="wr-chart__label"><?php echo esc_html( $point['short'] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="wr-chart__legend">
			<span class="wr-chart__legend-item"><span class="wr-chart__dot"></span> Booked value</span>
			<span class="wr-chart__legend-item"><span class="wr-chart__dot wr-chart__dot--current"></span> Current month</span>
			<span class="wr-chart__legend-spacer"></span>
			<a class="wr-link wr-link--arrow" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations' ) ); ?>">All reservations <?php wr_the_icon( 'arrow-right', 14 ); ?></a>
		</div>
	</section>

	<div>
		<section class="wr-insight" aria-labelledby="wr-insight-title">
			<span class="wr-insight__icon"><?php wr_the_icon( 'spark', 20 ); ?></span>
			<p class="wr-insight__eyebrow">Next best action</p>
			<h2 class="wr-insight__title" id="wr-insight-title">
				<?php
				if ( $pending > 0 ) {
					echo esc_html( sprintf( 'You have %d pending %s to review', $pending, 1 === $pending ? 'request' : 'requests' ) );
				} elseif ( $upcoming ) {
					echo esc_html( 'Upcoming bookings are ready to confirm' );
				} else {
					echo esc_html( 'No pending requests right now' );
				}
				?>
			</h2>
			<p class="wr-insight__text">
				<?php
				if ( $pending > 0 ) {
					echo wp_kses_post(
						sprintf(
							'Approving holds the dates for the workspace and confirms the quote. Rejecting releases them for someone else. <strong>%s</strong> is waiting on a decision.',
							esc_html( $next_upcoming ? $next_upcoming['customer_name'] : 'A guest' )
						)
					);
				} elseif ( $next_upcoming ) {
					echo wp_kses_post(
						sprintf(
							'<strong>%s</strong> starts on <strong>%s</strong> at %s. Everything is confirmed — the next step is the move-in.',
							esc_html( $next_upcoming['customer_name'] ),
							esc_html( wr_date_short( $next_upcoming['start'] ) ),
							esc_html( $next_upcoming['workspace_name'] )
						)
					);
				} else {
					echo esc_html( 'Share a workspace link or add a reservation to fill the calendar. New inquiries arrive here as pending.' );
				}
				?>
			</p>
			<span class="wr-insight__spacer"></span>
			<a class="wr-insight__btn" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', $pending > 0 ? array( 'status' => 'pending' ) : array() ) ); ?>">
				<span><?php echo esc_html( $pending > 0 ? 'Review pending requests' : 'Open reservations' ); ?></span>
				<?php wr_the_icon( 'arrow-right', 18 ); ?>
			</a>
		</section>

		<section class="wr-live" aria-label="Workspace availability">
			<span class="wr-live__pulse" aria-hidden="true"><?php wr_the_icon( 'building', 16 ); ?></span>
			<div>
				<p class="wr-live__label">Live availability</p>
				<p class="wr-live__text">
					<?php
					echo esc_html(
						sprintf(
							'%d of %d workspaces are open to book right now.',
							(int) $ws_counts['available'],
							(int) $ws_counts['total']
						)
					);
					?>
				</p>
			</div>
		</section>
	</div>
</div>

<section class="wr-card" aria-labelledby="wr-recent-title">
	<div class="wr-card__head">
		<div>
			<h2 class="wr-card__title" id="wr-recent-title">Recent bookings</h2>
			<span class="wr-card__head-sub">Latest five reservations across every workspace</span>
		</div>
		<a class="wr-link" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations' ) ); ?>">View all</a>
	</div>

	<?php if ( empty( $recent ) ) : ?>
		<div class="wr-empty">
			<span class="wr-empty__icon"><?php wr_the_icon( 'calendar', 20 ); ?></span>
			<p>No reservations yet.</p>
			<p class="wr-muted">Booking inquiries from the public site and reservations you add will show up here.</p>
			<a class="wr-btn wr-btn--secondary" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'new' ) ) ); ?>">New reservation</a>
		</div>
	<?php else : ?>
		<div class="wr-table-wrap">
			<table class="wr-table wr-table--stack">
				<thead>
					<tr>
						<th>Customer</th>
						<th>Workspace</th>
						<th>Dates</th>
						<th>Amount</th>
						<th>Status</th>
						<th class="wr-table__actions"><span class="screen-reader-text">Actions</span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $recent as $reservation ) : ?>
						<tr>
							<td>
								<div class="wr-table__person">
									<span class="wr-avatar" aria-hidden="true"><?php echo esc_html( wr_initials( $reservation['customer_name'] ) ); ?></span>
									<span class="wr-table__person-text">
										<a class="wr-table__title" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ) ); ?>"><?php echo esc_html( $reservation['customer_name'] ); ?></a>
										<span class="wr-sub"><?php echo esc_html( $reservation['type_label'] ); ?></span>
									</span>
								</div>
							</td>
							<td data-label="Workspace"><?php echo esc_html( $reservation['workspace_name'] ); ?></td>
							<td class="wr-nowrap" data-label="Dates"><?php echo esc_html( wr_date_short( $reservation['start'] ) . ' – ' . wr_date_short( $reservation['end'] ) ); ?></td>
							<td class="wr-nowrap wr-num" data-label="Amount"><?php echo esc_html( wr_money( $reservation['amount'] ) ); ?></td>
							<td data-label="Status"><?php wr_chip( $reservation['status'], $reservation['status_label'] ); ?></td>
							<td class="wr-table__actions">
								<a class="wr-btn wr-btn--sm wr-btn--ghost" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations', array( 'action' => 'view', 'id' => $reservation['id'] ) ) ); ?>">View</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<a class="wr-card__foot" href="<?php echo esc_url( WR_Admin::url( 'wr-reservations' ) ); ?>">View all reservation history</a>
	<?php endif; ?>
</section>
<?php WR_Admin::render_footer(); ?>
