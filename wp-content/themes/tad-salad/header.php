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
<html <?php language_attributes(); ?> data-table="walnut" data-skin="tad">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="theme-color" content="#f5f1e8" />
	<script>(function(){try{var s=localStorage.getItem('tad_salad_skin')||localStorage.getItem('tad_theme_skin');if(s&&/^(tad|ocean|charcoal|royal|teal)$/.test(s)){document.documentElement.setAttribute('data-skin',s);}}catch(e){}})();</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header">
	<a class="brand" href="<?php echo esc_url( $tad_info['homeUrl'] ); ?>" aria-label="TAD Salad — Trang chủ">
		<img class="brand-logo" src="<?php echo esc_url( $tad_logo_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="190" height="56" />
	</a>
	<span class="header-note"><?php echo esc_html( $tad_info['tagline'] ); ?></span>
	<div class="header-actions">
		<div class="tad-skin-picker" id="tad-skin-picker">
			<button
				class="tad-skin-trigger"
				id="tad-skin-trigger"
				type="button"
				aria-label="Đổi bộ màu giao diện"
				aria-haspopup="menu"
				aria-expanded="false"
				aria-controls="tad-skin-menu"
				title="Đổi giao diện màu"
			>
				<span class="tad-skin-dots" id="tad-skin-active-dots" aria-hidden="true">
					<i style="background:#166534"></i><i style="background:#0f291a"></i><i style="background:#d97706"></i>
				</span>
			</button>
			<div class="tad-skin-menu" id="tad-skin-menu" role="menu" aria-label="Chọn bộ màu giao diện" hidden>
				<button type="button" role="menuitemradio" aria-checked="true" data-skin-opt="tad">
					<span class="tad-skin-dots" aria-hidden="true"><i style="background:#166534"></i><i style="background:#0f291a"></i><i style="background:#d97706"></i></span>
					<span class="tad-skin-name">TAD</span>
					<span class="tad-skin-check" aria-hidden="true">✓</span>
				</button>
				<button type="button" role="menuitemradio" aria-checked="false" data-skin-opt="ocean">
					<span class="tad-skin-dots" aria-hidden="true"><i style="background:#0369a1"></i><i style="background:#0c4a6e"></i><i style="background:#0d9488"></i></span>
					<span class="tad-skin-name">Ocean Pure</span>
					<span class="tad-skin-check" aria-hidden="true">✓</span>
				</button>
				<button type="button" role="menuitemradio" aria-checked="false" data-skin-opt="charcoal">
					<span class="tad-skin-dots" aria-hidden="true"><i style="background:#27272a"></i><i style="background:#52525b"></i><i style="background:#c2410c"></i></span>
					<span class="tad-skin-name">Charcoal Amber</span>
					<span class="tad-skin-check" aria-hidden="true">✓</span>
				</button>
				<button type="button" role="menuitemradio" aria-checked="false" data-skin-opt="royal">
					<span class="tad-skin-dots" aria-hidden="true"><i style="background:#3730a3"></i><i style="background:#1d4ed8"></i><i style="background:#ea580c"></i></span>
					<span class="tad-skin-name">Royal Indigo</span>
					<span class="tad-skin-check" aria-hidden="true">✓</span>
				</button>
				<button type="button" role="menuitemradio" aria-checked="false" data-skin-opt="teal">
					<span class="tad-skin-dots" aria-hidden="true"><i style="background:#047857"></i><i style="background:#0f766e"></i><i style="background:#2563eb"></i></span>
					<span class="tad-skin-name">Emerald Jade</span>
					<span class="tad-skin-check" aria-hidden="true">✓</span>
				</button>
			</div>
		</div>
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
	</div>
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
