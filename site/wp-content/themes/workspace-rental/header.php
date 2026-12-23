<?php
/**
 * Site header: sticky 56px nav with backdrop blur.
 */

defined( 'ABSPATH' ) || exit;

$wr_nav = array(
	'home'       => array(
		'label'  => 'Home',
		'url'    => home_url( '/' ),
		'active' => is_front_page(),
	),
	'workspaces' => array(
		'label'  => 'Workspaces',
		'url'    => wr_theme_workspaces_url(),
		'active' => is_post_type_archive( 'wr_workspace' ) || is_singular( 'wr_workspace' ),
	),
	'rates'      => array(
		'label'  => 'Rates',
		'url'    => wr_theme_page_url( 'rates' ),
		'active' => is_page( 'rates' ),
	),
	'about'      => array(
		'label'  => 'About',
		'url'    => wr_theme_page_url( 'about' ),
		'active' => is_page( 'about' ),
	),
	'contact'    => array(
		'label'  => 'Contact',
		'url'    => wr_theme_page_url( 'contact' ),
		'active' => is_page( 'contact' ),
	),
);
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
	<div class="container site-header__inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
		<?php if ( is_front_page() ) : ?>
			<span class="brand__tag">Rental offices &amp; desks</span>
		<?php endif; ?>

		<nav class="nav" aria-label="Main navigation">
			<?php foreach ( $wr_nav as $item ) : ?>
				<a class="nav__link<?php echo $item['active'] ? ' is-active' : ''; ?>" href="<?php echo esc_url( $item['url'] ); ?>"<?php echo $item['active'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item['label'] ); ?></a>
			<?php endforeach; ?>
			<a class="btn btn--secondary btn--sm nav__cta" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Book Now</a>
		</nav>
	</div>
</header>

<main id="main" class="site-main">
