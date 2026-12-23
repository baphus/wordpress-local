<?php
/**
 * Template Name: Contact
 * Contact page: editor copy plus contact details from the Customizer.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$wr_phone = wr_theme_contact( 'phone' );
?>

<div class="container page-top">
	<p class="overline">Contact</p>
	<h1 class="page-title"><?php the_title(); ?></h1>
</div>

<section class="section section--tight">
	<div class="container contact-grid">
		<div>
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<div class="prose">
					<?php the_content(); ?>
				</div>
				<?php
			endwhile;
			?>
			<div class="contact-actions">
				<a class="btn btn--secondary btn--lg" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Browse workspaces</a>
				<a class="btn btn--secondary btn--lg" href="<?php echo esc_url( wr_theme_blog_url() ); ?>">Read the blog</a>
			</div>
		</div>

		<aside class="card contact-card">
			<p class="overline">Reach us directly</p>
			<dl class="contact-list">
				<div>
					<dt>Email</dt>
					<dd><a href="mailto:<?php echo esc_attr( wr_theme_contact( 'email' ) ); ?>"><?php echo esc_html( wr_theme_contact( 'email' ) ); ?></a></dd>
				</div>
				<div>
					<dt>Phone</dt>
					<dd><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $wr_phone ) ); ?>"><?php echo esc_html( $wr_phone ); ?></a></dd>
				</div>
				<div>
					<dt>Address</dt>
					<dd><?php echo esc_html( wr_theme_contact( 'address' ) ); ?></dd>
				</div>
				<div>
					<dt>Office hours</dt>
					<dd><?php echo esc_html( wr_theme_contact( 'hours' ) ); ?></dd>
				</div>
			</dl>
		</aside>
	</div>
</section>

<?php if ( class_exists( 'WR_Inquiry' ) ) : ?>
	<?php $wr_contact_form = WR_Inquiry::render_contact_form(); ?>
	<?php if ( $wr_contact_form ) : ?>
		<section class="section section--tight" aria-label="Send a message">
			<div class="container container--narrow">
				<?php echo $wr_contact_form; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in WR_Inquiry::render_contact_form(). ?>
			</div>
		</section>
	<?php endif; ?>
<?php endif; ?>

<?php get_footer(); ?>
