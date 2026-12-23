<?php
/**
 * Template Name: About
 * About page following the reference: photo hero with an inset title, a short
 * intro, our values, our work facilities and "A Glimpse Inside".
 */

defined( 'ABSPATH' ) || exit;

get_header();

$wr_has_plugin = class_exists( 'WR_Workspaces' );
$wr_published  = $wr_has_plugin ? WR_Workspaces::published() : array();
$wr_counts     = $wr_has_plugin ? WR_Workspaces::count_by_status() : array( 'available' => 0 );
$wr_count      = max( 1, (int) ( $wr_counts['available'] ?? 0 ) );

$wr_values = array(
	array(
		'icon'  => 'building',
		'title' => 'Ready to Use',
		'text'  => 'Furnished spaces with fast Wi-Fi, air conditioning and power within reach.',
	),
	array(
		'icon'  => 'calendar',
		'title' => 'Flexible Terms',
		'text'  => 'Rent by the day or by the month — choose whatever fits your schedule.',
	),
	array(
		'icon'  => 'tag',
		'title' => 'Clear Rates',
		'text'  => 'Published daily and monthly rates, with no online payment or hidden fees.',
	),
	array(
		'icon'  => 'chat',
		'title' => 'Real Support',
		'text'  => 'Send an inquiry and a real person confirms availability and next steps.',
	),
);

$wr_facilities = array(
	array(
		'photo' => 'facility-meeting.jpg',
		'title' => 'Modern Meeting Room',
		'text'  => 'A dedicated room for presentations and client sessions, with plenty of room to spread out.',
	),
	array(
		'photo' => 'facility-lounge.jpg',
		'title' => 'Comfortable Lounge Areas',
		'text'  => 'Soft seating and shared tables for informal chats, calls and a change of scene.',
	),
	array(
		'photo' => 'facility-cafe.jpg',
		'title' => 'Gourmet Coffee Bar',
		'text'  => 'Fresh coffee and a pantry for the moments in between the work.',
	),
);

$wr_glimpse = array( 'glimpse-1.jpg', 'glimpse-2.jpg', 'glimpse-3.jpg', 'glimpse-4.jpg', 'glimpse-5.jpg' );
$wr_glimpse_text = array(
	'A day at WorksPhase',
	'Working together',
	'Break time',
	'Quiet focus',
	'Room to think',
);
?>

<div class="ws-hero about-hero">
	<div class="ws-hero__media">
		<img src="<?php echo esc_url( wr_theme_img( 'about-hero.jpg' ) ); ?>" alt="Someone working on a laptop by a bright window in a shared workspace" width="1600" height="1066" fetchpriority="high">
	</div>
	<div class="ws-hero__title">
		<p class="ws-hero__eyebrow">About us</p>
		<h1>About<br>WorksPhase</h1>
	</div>
</div>

<section class="section about-intro">
	<div class="container about-intro__grid">
		<p class="overline about-intro__label">Empowering Collaboration<br>Fostering Innovation</p>
		<div class="about-intro__body">
			<?php
			while ( have_posts() ) :
				the_post();
				the_content();
			endwhile;
			?>
		</div>
	</div>
</section>

<section class="section section--tight" aria-labelledby="about-values-title">
	<div class="container">
		<div class="lp-panel about-values">
			<div class="about-values__head">
				<h2 class="lp-title" id="about-values-title">Our Values</h2>
				<a class="lp-text-link" href="<?php echo esc_url( wr_theme_page_url( 'contact' ) ); ?>">See More</a>
			</div>
			<div class="about-values__grid">
				<?php foreach ( $wr_values as $wr_value ) : ?>
					<article class="about-value">
						<span class="lp-value__icon"><?php echo wr_theme_icon( $wr_value['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
						<h3><?php echo esc_html( $wr_value['title'] ); ?></h3>
						<p><?php echo esc_html( $wr_value['text'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>

<section class="section" aria-labelledby="about-facilities-title">
	<div class="container">
		<h2 class="lp-title lp-title--center" id="about-facilities-title">Our Work Facilities</h2>
		<div class="about-facilities">
			<?php foreach ( $wr_facilities as $wr_facility ) : ?>
				<article class="about-facility">
					<a class="about-facility__media" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>" aria-label="See our workspaces">
						<img src="<?php echo esc_url( wr_theme_img( $wr_facility['photo'] ) ); ?>" alt="<?php echo esc_attr( $wr_facility['title'] ); ?>" width="900" height="600" loading="lazy">
					</a>
					<div class="about-facility__title">
						<h3><?php echo esc_html( $wr_facility['title'] ); ?></h3>
						<span class="about-facility__dot" aria-hidden="true"><?php echo wr_theme_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
					</div>
					<p class="about-facility__text"><?php echo esc_html( $wr_facility['text'] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>

		<p class="about-trusted">Trusted by teams of every size</p>
		<ul class="about-trusted__list" aria-label="WorksPhase at a glance">
			<li><?php echo wr_theme_icon( 'building' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?><span><?php echo esc_html( count( $wr_published ) ); ?> spaces</span></li>
			<li><?php echo wr_theme_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?><span>Daily &amp; monthly</span></li>
			<li><?php echo wr_theme_icon( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?><span>Clear rates</span></li>
			<li><?php echo wr_theme_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?><span>Real people</span></li>
			<li><?php echo wr_theme_icon( 'access' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?><span>24/7 access</span></li>
			<li><?php echo wr_theme_icon( 'wifi' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?><span>Fast Wi-Fi</span></li>
		</ul>
	</div>
</section>

<section class="section" aria-labelledby="about-glimpse-title">
	<div class="container">
		<div class="about-glimpse__head">
			<h2 class="lp-title" id="about-glimpse-title">A Glimpse Inside</h2>
			<a class="lp-text-link" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">See More</a>
		</div>

		<div class="about-glimpse">
			<figure class="about-glimpse__main">
				<img src="<?php echo esc_url( wr_theme_img( $wr_glimpse[0] ) ); ?>" alt="<?php echo esc_attr( $wr_glimpse_text[0] ); ?>" width="900" height="600" loading="lazy">
				<figcaption><?php echo esc_html( $wr_glimpse_text[0] ); ?></figcaption>
			</figure>
			<div class="about-glimpse__side">
				<figure class="about-glimpse__thumb about-glimpse__thumb--wide">
					<img src="<?php echo esc_url( wr_theme_img( $wr_glimpse[1] ) ); ?>" alt="<?php echo esc_attr( $wr_glimpse_text[1] ); ?>" width="700" height="467" loading="lazy">
					<figcaption><?php echo esc_html( $wr_glimpse_text[1] ); ?></figcaption>
				</figure>
				<figure class="about-glimpse__thumb">
					<img src="<?php echo esc_url( wr_theme_img( $wr_glimpse[2] ) ); ?>" alt="<?php echo esc_attr( $wr_glimpse_text[2] ); ?>" width="700" height="467" loading="lazy">
					<figcaption><?php echo esc_html( $wr_glimpse_text[2] ); ?></figcaption>
				</figure>
				<figure class="about-glimpse__thumb">
					<img src="<?php echo esc_url( wr_theme_img( $wr_glimpse[3] ) ); ?>" alt="<?php echo esc_attr( $wr_glimpse_text[3] ); ?>" width="700" height="467" loading="lazy">
					<figcaption><?php echo esc_html( $wr_glimpse_text[3] ); ?></figcaption>
				</figure>
				<figure class="about-glimpse__thumb">
					<img src="<?php echo esc_url( wr_theme_img( $wr_glimpse[4] ) ); ?>" alt="<?php echo esc_attr( $wr_glimpse_text[4] ); ?>" width="700" height="467" loading="lazy">
					<figcaption><?php echo esc_html( $wr_glimpse_text[4] ); ?></figcaption>
				</figure>
			</div>
		</div>

		<div class="about-cta">
			<div>
				<p class="overline">Ready when you are</p>
				<h2 class="subhead">Find your workspace today</h2>
			</div>
			<a class="btn btn--primary btn--lg" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Browse workspaces</a>
		</div>
	</div>
</section>

<?php get_footer(); ?>
