<?php
/**
 * Public landing page: warm editorial layout with stock placeholder photos
 * (assets/img) and live workspace, rate and contact data from the plugin.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$wr_has_plugin = class_exists( 'WR_Workspaces' );
$wr_published  = $wr_has_plugin ? WR_Workspaces::published() : array();
$wr_available  = $wr_has_plugin ? WR_Workspaces::available() : array();
$wr_count      = count( $wr_available );

// Show private offices first, then desks, then other spaces (keeps the reference's card order).
$wr_type_rank = array(
	'private_office' => 0,
	'dedicated_desk' => 1,
	'other'          => 2,
);
$wr_ordered = $wr_available;
usort(
	$wr_ordered,
	static function ( $a, $b ) use ( $wr_type_rank ) {
		return ( $wr_type_rank[ $a['type'] ] ?? 3 ) <=> ( $wr_type_rank[ $b['type'] ] ?? 3 );
	}
);

// Up to four spaces for "Explore Spaces": available ones first, then other published ones.
$wr_explore = array();
foreach ( array_merge( $wr_ordered, $wr_published ) as $wr_ws ) {
	foreach ( $wr_explore as $wr_picked ) {
		if ( $wr_picked['id'] === $wr_ws['id'] ) {
			continue 2;
		}
	}
	$wr_explore[] = $wr_ws;
	if ( count( $wr_explore ) >= 4 ) {
		break;
	}
}

$wr_taglines = array(
	'private_office' => 'Secluded, secure, and fully furnished.',
	'dedicated_desk' => 'Great for freelancers and small teams.',
	'other'          => 'Flexible space for meetings and workshops.',
);
$wr_fallbacks = array( 'space-office-a.jpg', 'space-office-b.jpg', 'space-desk-d1.jpg', 'space-desk-d2.jpg' );

// Decorative stock photo for the hero card (same role as the reference's "new location" thumbnail).
$wr_hero_photo = wr_theme_img( 'space-office-b.jpg' );

// Amenities strip, built from what published workspaces actually offer.
$wr_strip = array();
foreach ( $wr_published as $wr_ws ) {
	foreach ( $wr_ws['amenities'] as $wr_key ) {
		if ( ! isset( $wr_strip[ $wr_key ] ) && isset( WR_Workspaces::AMENITIES[ $wr_key ] ) ) {
			$wr_strip[ $wr_key ] = WR_Workspaces::AMENITIES[ $wr_key ];
		}
	}
	if ( count( $wr_strip ) >= 6 ) {
		break;
	}
}

$wr_values = array(
	array(
		'icon'  => 'calendar',
		'title' => 'Flexible Terms',
		'text'  => 'Rent by the day or by the month — choose whatever fits your schedule.',
	),
	array(
		'icon'  => 'building',
		'title' => 'Ready to Use',
		'text'  => 'Furnished spaces with fast Wi-Fi, air conditioning and power within reach.',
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

// Pricing cards are derived from the lowest published rates.
$wr_plans = array();
$wr_low   = array(
	array(
		'pill'     => 'Daily',
		'rate'     => wr_theme_min_rate( $wr_published, 'day_rate' ),
		'unit'     => '/ day',
		'meta'     => 'Charged per day',
		'note'     => 'From our lowest daily rate',
		'features' => array( 'Any desk or office, by the day', 'Utilities and Wi-Fi included', 'No long-term commitment' ),
	),
	array(
		'pill'     => 'Monthly',
		'rate'     => wr_theme_min_rate( $wr_published, 'month_rate' ),
		'unit'     => '/ month',
		'meta'     => 'Charged per month',
		'note'     => 'From our lowest monthly rate',
		'features' => array( 'Dedicated desk in the shared studio', 'Utilities and Wi-Fi included', 'Priority booking for extra days' ),
	),
	array(
		'pill'     => 'Private Office',
		'rate'     => wr_theme_min_rate( $wr_published, 'month_rate', 'private_office' ),
		'unit'     => '/ month',
		'meta'     => 'Charged per month',
		'note'     => 'From our lowest office rate',
		'features' => array( 'Your own lockable office', 'Space for 2 to 6 people', 'Meeting room access included' ),
	),
);
foreach ( $wr_low as $wr_plan ) {
	if ( $wr_plan['rate'] > 0 ) {
		$wr_plans[] = $wr_plan;
	}
}

$wr_phone = wr_theme_contact( 'phone' );
?>

<div class="lp">

	<section class="lp-hero" aria-labelledby="lp-hero-title">
		<div class="lp-container">
			<div class="lp-hero__media">
				<img class="lp-hero__img" src="<?php echo esc_url( wr_theme_img( 'hero.jpg' ) ); ?>" alt="A small team working together at a shared table in a bright workspace" width="1920" height="1281" fetchpriority="high">

				<div class="lp-hero__inner">
					<div class="lp-hero__copy">
						<h1 class="lp-hero__title" id="lp-hero-title">Work Better,<br>Together</h1>
						<p class="lp-hero__lead">Private offices and dedicated desks you can rent by the day or by the month. Clear rates, a simple booking process, and real people who reply.</p>
						<div class="lp-hero__actions">
							<a class="lp-btn lp-btn--light" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Book Now</a>
							<a class="lp-btn lp-btn--outline-light" href="<?php echo esc_url( wr_theme_page_url( 'rates' ) ); ?>">Read More</a>
						</div>
					</div>

					<aside class="lp-hero__card" aria-label="Available workspaces">
						<div class="lp-hero__card-top">
							<div>
								<p class="lp-hero__card-title">Available now</p>
								<p class="lp-hero__card-text">
									<?php
									echo esc_html(
										$wr_count > 0
											? sprintf( '%d %s ready to rent right now.', $wr_count, 1 === $wr_count ? 'space' : 'spaces' )
											: 'New spaces are opening soon. Get in touch and we will let you know.'
									);
									?>
								</p>
							</div>
							<a class="lp-circle-btn" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>" aria-label="Browse workspaces"><?php echo wr_theme_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></a>
						</div>
						<a class="lp-hero__card-media" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">
							<img src="<?php echo esc_url( $wr_hero_photo ); ?>" alt="" width="900" height="600" loading="lazy">
							<span class="lp-hero__card-caption">Explore Spaces</span>
						</a>
					</aside>
				</div>
			</div>
		</div>
	</section>

	<?php if ( $wr_strip ) : ?>
		<section class="lp-strip" aria-label="Amenities offered across our workspaces">
			<div class="lp-container lp-strip__inner">
				<span class="lp-strip__label">Every space comes with</span>
				<ul class="lp-strip__items">
					<?php foreach ( $wr_strip as $wr_key => $wr_label ) : ?>
						<li class="lp-strip__item">
							<?php echo wr_theme_icon( $wr_key ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?>
							<span><?php echo esc_html( $wr_label ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<section class="lp-section" aria-labelledby="lp-values-title">
		<div class="lp-container">
			<div class="lp-panel">
				<div class="lp-panel__head">
					<h2 class="lp-title" id="lp-values-title">Our Values</h2>
					<a class="lp-text-link" href="<?php echo esc_url( wr_theme_page_url( 'about' ) ); ?>">See More</a>
				</div>
				<div class="lp-values">
					<?php foreach ( $wr_values as $wr_value ) : ?>
						<article class="lp-value">
							<span class="lp-value__icon"><?php echo wr_theme_icon( $wr_value['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
							<h3><?php echo esc_html( $wr_value['title'] ); ?></h3>
							<p><?php echo esc_html( $wr_value['text'] ); ?></p>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</section>

	<section class="lp-section lp-explore" aria-labelledby="lp-explore-title">
		<div class="lp-container">
			<h2 class="lp-title lp-title--center" id="lp-explore-title">Explore Spaces</h2>

			<?php if ( $wr_explore ) : ?>
				<div class="lp-spaces">
					<?php foreach ( $wr_explore as $wr_index => $wr_ws ) : ?>
						<?php
						$wr_photo   = $wr_ws['photo_url'] ? $wr_ws['photo_url'] : wr_theme_img( $wr_fallbacks[ $wr_index % count( $wr_fallbacks ) ] );
						$wr_tagline = $wr_taglines[ $wr_ws['type'] ] ?? $wr_taglines['other'];
						?>
						<article class="lp-space">
							<a class="lp-space__media" href="<?php echo esc_url( $wr_ws['url'] ); ?>" aria-label="<?php echo esc_attr( 0 === $wr_index ? 'View available dates for ' . $wr_ws['name'] : $wr_ws['name'] ); ?>">
								<span class="lp-space__frame">
									<img src="<?php echo esc_url( $wr_photo ); ?>" alt="<?php echo esc_attr( $wr_ws['name'] ); ?>" width="900" height="600" loading="lazy">
								</span>
								<?php if ( 0 === $wr_index ) : ?>
									<span class="lp-space__badge">View<br>Available<br>Dates</span>
								<?php else : ?>
									<span class="lp-space__arrow"><?php echo wr_theme_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
								<?php endif; ?>
							</a>
							<h3 class="lp-space__name"><a href="<?php echo esc_url( $wr_ws['url'] ); ?>"><?php echo esc_html( $wr_ws['name'] ); ?></a></h3>
							<p class="lp-space__desc"><?php echo esc_html( $wr_tagline ); ?></p>
						</article>
					<?php endforeach; ?>
				</div>
				<div class="lp-explore__foot">
					<a class="lp-text-link lp-text-link--arrow" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">View all workspaces <span aria-hidden="true">→</span></a>
				</div>
			<?php else : ?>
				<div class="lp-explore__empty">
					<p>New offices and desks are being prepared. Send us a message and we'll let you know when something opens up.</p>
					<a class="lp-btn lp-btn--dark" href="<?php echo esc_url( wr_theme_page_url( 'contact' ) ); ?>">Get in touch</a>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<section class="lp-section" aria-label="Our promise">
		<div class="lp-container">
			<figure class="lp-banner">
				<img src="<?php echo esc_url( wr_theme_img( 'statement.jpg' ) ); ?>" alt="People working together around a table in a warm shared office" width="1600" height="1050" loading="lazy">
				<figcaption class="lp-banner__body">
					<p class="lp-banner__quote">Everything you need to settle in and get to work.</p>
					<p class="lp-banner__cite">Flexible terms, clear rates, and a team that replies.</p>
				</figcaption>
			</figure>
		</div>
	</section>

	<?php if ( $wr_plans ) : ?>
		<section class="lp-section lp-pricing" id="pricing" aria-labelledby="lp-pricing-title">
			<div class="lp-container">
				<h2 class="lp-title lp-title--center" id="lp-pricing-title">Pricing Plan</h2>
				<div class="lp-plans">
					<?php foreach ( $wr_plans as $wr_plan ) : ?>
						<article class="lp-plan">
							<span class="lp-plan__pill"><?php echo esc_html( $wr_plan['pill'] ); ?></span>
							<ul class="lp-plan__features">
								<?php foreach ( $wr_plan['features'] as $wr_feature ) : ?>
									<li><?php echo esc_html( $wr_feature ); ?></li>
								<?php endforeach; ?>
							</ul>
							<div class="lp-plan__foot">
								<div>
									<p class="lp-plan__meta"><?php echo esc_html( $wr_plan['meta'] ); ?></p>
									<p class="lp-plan__note"><?php echo esc_html( $wr_plan['note'] ); ?></p>
								</div>
								<p class="lp-plan__price"><small>from</small> <?php echo esc_html( wr_money( $wr_plan['rate'] ) ); ?><span class="lp-plan__unit"><?php echo esc_html( $wr_plan['unit'] ); ?></span></p>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
				<div class="lp-explore__foot">
					<a class="lp-btn lp-btn--dark" href="<?php echo esc_url( wr_theme_page_url( 'rates' ) ); ?>">See full rental rates</a>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="lp-section lp-contact" id="contact" aria-labelledby="lp-contact-title">
		<div class="lp-container lp-contact__grid">
			<div class="lp-contact__copy">
				<h2 class="lp-contact__title" id="lp-contact-title">Let's Keep in Touch with Us!</h2>
				<p class="lp-contact__text">Contact us today to explore the possibilities of our workspace. Your ideal workspace is just a message or a call away.</p>

				<ul class="lp-contact__list">
					<li>
						<span class="lp-contact__icon"><?php echo wr_theme_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
						<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $wr_phone ) ); ?>"><?php echo esc_html( $wr_phone ); ?></a>
					</li>
					<li>
						<span class="lp-contact__icon"><?php echo wr_theme_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
						<a href="mailto:<?php echo esc_attr( wr_theme_contact( 'email' ) ); ?>"><?php echo esc_html( wr_theme_contact( 'email' ) ); ?></a>
					</li>
					<li>
						<span class="lp-contact__icon"><?php echo wr_theme_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
						<span><?php echo esc_html( wr_theme_contact( 'address' ) ); ?></span>
					</li>
				</ul>

				<div class="lp-contact__links">
					<div>
						<h3>Rentals</h3>
						<ul>
							<li><a href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Workspaces</a></li>
							<li><a href="<?php echo esc_url( wr_theme_page_url( 'rates' ) ); ?>">Rental rates</a></li>
							<li><a href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Book a workspace</a></li>
						</ul>
					</div>
					<div>
						<h3>Company</h3>
						<ul>
							<li><a href="<?php echo esc_url( wr_theme_page_url( 'about' ) ); ?>">About us</a></li>
							<li><a href="<?php echo esc_url( wr_theme_page_url( 'contact' ) ); ?>">Contact</a></li>
							<li><a href="<?php echo esc_url( wp_login_url() ); ?>">Staff login</a></li>
						</ul>
					</div>
				</div>
			</div>

			<a class="lp-contact__media" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">
				<img src="<?php echo esc_url( wr_theme_img( 'contact.jpg' ) ); ?>" alt="A bright lounge area with armchairs and large windows in a shared workspace" width="1200" height="800" loading="lazy">
				<span class="lp-contact__overlay">
					<span>
						<span class="lp-contact__overlay-label">Ready when you are</span>
						<span class="lp-contact__overlay-title">Find your space</span>
					</span>
					<span class="lp-contact__overlay-btn"><?php echo wr_theme_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
				</span>
			</a>
		</div>
	</section>

</div>

<?php get_footer(); ?>
