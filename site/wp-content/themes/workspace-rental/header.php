<?php
/**
 * Site header: the same bar on every public page — WorksPhase logo, pill nav
 * with a single active pill, and the Book Now pill.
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
	'blog'       => array(
		'label'  => 'Blog',
		'url'    => wr_theme_blog_url(),
		'active' => is_home() || is_singular( 'post' ) || is_category() || is_tag(),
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
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<img class="brand__logo" src="<?php echo esc_url( wr_theme_img( 'logo-full.png' ) ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="172" height="30">
		</a>

		<nav class="nav" aria-label="Main navigation">
			<?php foreach ( $wr_nav as $item ) : ?>
				<a class="nav__link<?php echo $item['active'] ? ' is-active' : ''; ?>" href="<?php echo esc_url( $item['url'] ); ?>"<?php echo $item['active'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>

		<a class="nav__cta" href="<?php echo esc_url( wr_theme_workspaces_url() ); ?>">Book Now</a>
	</div>
</header>

<main id="main" class="site-main">
