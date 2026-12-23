<?php
/**
 * Template Name: Rates
 * Rental rates: intro copy from the page editor plus a live rate table from the plugin.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$wr_has_plugin = class_exists( 'WR_Workspaces' );
$wr_workspaces = $wr_has_plugin ? WR_Workspaces::published() : array();
?>

<div class="container page-top">
	<p class="overline">Rental rates</p>
	<h1 class="page-title"><?php the_title(); ?></h1>
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<div class="prose prose--lead">
			<?php the_content(); ?>
		</div>
		<?php
	endwhile;
	?>
</div>

<section class="section section--tight">
	<div class="container">
		<?php if ( $wr_workspaces ) : ?>
			<div class="card rate-table">
				<div class="rate-table__head" aria-hidden="true">
					<span>Workspace</span>
					<span>Daily</span>
					<span>Monthly</span>
					<span>Status</span>
				</div>
				<?php foreach ( $wr_workspaces as $wr_ws ) : ?>
					<a class="rate-table__row" href="<?php echo esc_url( $wr_ws['url'] ); ?>">
						<span class="rate-table__name">
							<?php echo esc_html( $wr_ws['name'] ); ?>
							<small><?php echo esc_html( $wr_ws['type_label'] . ' · up to ' . $wr_ws['capacity'] . ' ' . ( 1 === $wr_ws['capacity'] ? 'person' : 'people' ) ); ?></small>
						</span>
						<span class="rate-table__price" data-label="Daily"><?php echo esc_html( $wr_ws['day_rate'] > 0 ? wr_money( $wr_ws['day_rate'] ) . ' / day' : '—' ); ?></span>
						<span class="rate-table__price" data-label="Monthly"><?php echo esc_html( $wr_ws['month_rate'] > 0 ? wr_money( $wr_ws['month_rate'] ) . ' / month' : '—' ); ?></span>
						<span class="rate-table__status"><?php wr_chip( $wr_ws['status'], $wr_ws['status_label'] ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
			<p class="small muted rate-note">All rates are in <?php echo esc_html( wr_currency() ); ?> and shown per workspace. Payment is arranged directly with our staff — no payment is taken on this site.</p>
		<?php else : ?>
			<div class="empty-panel">
				<h2 class="subhead">Rates are being finalised</h2>
				<p class="muted">Workspace listings and their rates will appear here once they're published. Contact us for a quote in the meantime.</p>
				<a class="btn btn--secondary" href="<?php echo esc_url( wr_theme_page_url( 'contact' ) ); ?>">Contact us</a>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php get_footer(); ?>
