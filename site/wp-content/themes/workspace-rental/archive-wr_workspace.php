<?php
/**
 * Workspaces page (/workspaces/): the "Work in Workspace" layout from the reference —
 * photo hero with an inset title (no eyebrow, like the About page), then a two-column
 * grid of workspace cards whose name sits on a beige pill with the arrow inside it.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$wr_has_plugin = class_exists( 'WR_Workspaces' );
$wr_posts      = array();
if ( have_posts() ) {
	while ( have_posts() ) {
		the_post();
		$wr_ws = $wr_has_plugin ? WR_Workspaces::get( get_the_ID() ) : null;
		if ( $wr_ws ) {
			$wr_posts[] = $wr_ws;
		}
	}
}

$wr_blurbs = array(
	'private_office' => 'Experience privacy and productivity in our fully furnished, secure private offices. Tailored for professionals, these secluded offices provide the ideal setting for focused work.',
	'dedicated_desk' => 'Ideal for freelancers and small teams, our dedicated desks offer an open, energising environment. Work efficiently in our high quality shared space that fosters focus and team innovation.',
	'other'          => 'A flexible space for workshops, meetings and team sessions. Equipped with everything you need to present, plan and collaborate.',
);
$wr_fallbacks = array( 'space-office-a.jpg', 'space-office-b.jpg', 'space-desk-d1.jpg', 'space-desk-d2.jpg' );
?>

<div class="ws-hero">
	<div class="ws-hero__media">
		<img src="<?php echo esc_url( wr_theme_img( 'ws-hero.jpg' ) ); ?>" alt="A team working together at a shared table in a bright workspace" width="1920" height="1281" fetchpriority="high">
	</div>
	<div class="ws-hero__title">
		<h1>Work in<br>WorksPhase</h1>
	</div>
</div>

<section class="section ws-list-section" aria-label="Workspaces">
	<div class="container">
		<?php if ( $wr_posts ) : ?>
			<div class="ws-list">
				<?php foreach ( $wr_posts as $wr_index => $wr_ws ) : ?>
					<?php
					$wr_photo  = $wr_ws['photo_url'] ? $wr_ws['photo_url'] : wr_theme_img( $wr_fallbacks[ $wr_index % count( $wr_fallbacks ) ] );
					$wr_blurb  = $wr_blurbs[ $wr_ws['type'] ] ?? $wr_blurbs['other'];
					$wr_parts  = array();
					if ( $wr_ws['day_rate'] > 0 ) {
						$wr_parts[] = 'From ' . wr_money( $wr_ws['day_rate'] ) . ' / day';
					}
					if ( $wr_ws['month_rate'] > 0 ) {
						$wr_parts[] = 'From ' . wr_money( $wr_ws['month_rate'] ) . ' / month';
					}
					$wr_can    = 'available' === $wr_ws['status'];
					$wr_people = $wr_ws['capacity'] . ' ' . ( 1 === $wr_ws['capacity'] ? 'person' : 'people' );
					$wr_cap    = $wr_ws['capacity'] > 1 ? '1 – ' . $wr_people : $wr_people;
					?>
					<article class="ws-item">
						<a class="ws-item__media" href="<?php echo esc_url( $wr_ws['url'] ); ?>" tabindex="-1" aria-hidden="true">
							<img src="<?php echo esc_url( $wr_photo ); ?>" alt="" width="900" height="600" loading="lazy">
							<?php if ( 'available' !== $wr_ws['status'] ) : ?>
								<span class="ws-item__status"><?php wr_chip( $wr_ws['status'], $wr_ws['status_label'] ); ?></span>
							<?php endif; ?>
						</a>

						<div class="ws-item__title">
							<span class="ws-item__tab">
								<h2><a href="<?php echo esc_url( $wr_ws['url'] ); ?>"><?php echo esc_html( $wr_ws['name'] ); ?></a></h2>
								<a class="ws-item__dot" href="<?php echo esc_url( $wr_ws['url'] ); ?>" aria-label="View <?php echo esc_attr( $wr_ws['name'] ); ?>"><?php echo wr_theme_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></a>
							</span>
						</div>

						<p class="ws-item__blurb"><?php echo esc_html( $wr_blurb ); ?></p>

						<div class="ws-item__foot">
							<dl class="ws-item__facts">
								<div>
									<dt><?php echo wr_theme_icon( 'building' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?><span class="screen-reader-text">Capacity: </span></dt>
									<dd><?php echo esc_html( $wr_cap ); ?></dd>
								</div>
								<div>
									<dt><?php echo wr_theme_icon( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?><span class="screen-reader-text">Rates: </span></dt>
									<dd><?php echo esc_html( implode( ' · ', $wr_parts ) ); ?></dd>
								</div>
							</dl>

							<?php if ( $wr_can ) : ?>
								<a class="ws-item__btn" href="<?php echo esc_url( $wr_ws['url'] ); ?>">Book Now</a>
							<?php else : ?>
								<a class="ws-item__btn ws-item__btn--muted" href="<?php echo esc_url( $wr_ws['url'] ); ?>">View details</a>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<div class="empty-panel">
				<h2 class="subhead">No workspaces listed yet</h2>
				<p class="muted">New offices and desks are added regularly. Tell us what you're looking for and we'll let you know when something opens up.</p>
				<a class="btn btn--secondary" href="<?php echo esc_url( wr_theme_page_url( 'contact' ) ); ?>">Get in touch</a>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php get_footer(); ?>
