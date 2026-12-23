<?php
/**
 * Site footer: explore links, contact details, staff login.
 */

defined( 'ABSPATH' ) || exit;

$wr_phone = wr_theme_contact( 'phone' );
?>
</main>

<footer class="site-footer">
	<div class="container">
		<div class="footer-grid">
			<div class="footer-brand">
				<a class="brand brand--footer" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<img class="brand__logo" src="<?php echo esc_url( wr_theme_img( 'logo-full.png' ) ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="172" height="30" loading="lazy">
				</a>
				<p class="muted">Private offices and dedicated desks you can rent by the day or by the month. Simple rates, a clear booking process, and a team that replies.</p>
			</div>

			<div>
				<p class="overline">Explore</p>
				<ul class="footer-list">
					<li><a href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Workspaces</a></li>
					<li><a href="<?php echo esc_url( wr_theme_blog_url() ); ?>">Blog</a></li>
					<li><a href="<?php echo esc_url( wr_theme_page_url( 'about' ) ); ?>">About us</a></li>
					<li><a href="<?php echo esc_url( wr_theme_page_url( 'contact' ) ); ?>">Contact</a></li>
				</ul>
			</div>

			<div>
				<p class="overline">Visit &amp; contact</p>
				<ul class="footer-list footer-list--plain">
					<li><?php echo esc_html( wr_theme_contact( 'address' ) ); ?></li>
					<li><a href="mailto:<?php echo esc_attr( wr_theme_contact( 'email' ) ); ?>"><?php echo esc_html( wr_theme_contact( 'email' ) ); ?></a></li>
					<li><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $wr_phone ) ); ?>"><?php echo esc_html( $wr_phone ); ?></a></li>
					<li><?php echo esc_html( wr_theme_contact( 'hours' ) ); ?></li>
				</ul>
			</div>
		</div>

		<div class="footer-bottom">
			<span>© <?php echo esc_html( date_i18n( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. All rights reserved.</span>
			<a href="<?php echo esc_url( wp_login_url() ); ?>">Staff login</a>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
