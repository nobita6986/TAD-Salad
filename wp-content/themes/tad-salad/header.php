<?php
/**
 * Theme Header with walnut-table theme attribute and slide-out navigation drawer.
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tad_info     = tad_get_site_info();
$tad_logo_url = tad_get_brand_logo_url();
$tad_theme_uri = get_template_directory_uri();
?><!doctype html>
<html <?php language_attributes(); ?> data-table="walnut">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="theme-color" content="#f5f1e8" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header">
	<a class="brand" href="<?php echo esc_url( $tad_info['homeUrl'] ); ?>" aria-label="TAD Salad — Trang chủ">
		<img class="brand-logo" src="<?php echo esc_url( $tad_logo_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="190" height="56" />
	</a>
	<span class="header-note"><?php echo esc_html( $tad_info['tagline'] ); ?></span>
	<button
		type="button"
		class="menu-link"
		id="menu-toggle"
		aria-label="Mở menu điều hướng"
		aria-controls="site-drawer"
		aria-expanded="false"
		title="Menu"
	>
		<img class="icon" src="<?php echo esc_url( $tad_theme_uri . '/assets/icons/menu.svg' ); ?>" alt="" aria-hidden="true" />
	</button>
</header>

<aside class="site-drawer" id="site-drawer" hidden aria-hidden="true">
	<div class="drawer-backdrop" data-drawer-close></div>
	<div class="drawer-panel" role="dialog" aria-modal="true" aria-label="Điều hướng TAD Salad">
		<div class="drawer-head">
			<a class="drawer-brand" href="<?php echo esc_url( $tad_info['homeUrl'] ); ?>">
				<img class="brand-logo" src="<?php echo esc_url( $tad_logo_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
			</a>
			<button type="button" class="drawer-close" data-drawer-close aria-label="Đóng menu">×</button>
		</div>

		<nav class="drawer-nav" aria-label="Menu chính">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'drawer-menu',
						'fallback_cb'    => 'tad_render_fallback_nav',
					)
				);
			} else {
				tad_render_fallback_nav();
			}
			?>
		</nav>

		<div class="drawer-contact">
			<p class="drawer-contact-label">Đặt Salad &amp; Tư vấn Eat Clean</p>
			<a class="drawer-hotline" href="tel:<?php echo esc_attr( $tad_info['hotlineRaw'] ); ?>">Hotline: <?php echo esc_html( $tad_info['hotline'] ); ?></a>
			<a class="drawer-zalo" href="<?php echo esc_url( $tad_info['zaloUrl'] ); ?>" target="_blank" rel="noopener">Zalo: <?php echo esc_html( $tad_info['zalo'] ); ?></a>
			<p class="drawer-address"><?php echo esc_html( $tad_info['address'] ); ?></p>
			<p class="drawer-catering"><?php echo esc_html( $tad_info['cateringNote'] ); ?></p>
		</div>
	</div>
</aside>
