<?php
/**
 * TAD Salad theme bootstrap, setup, and script/style enqueueing.
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TAD_SALAD_VERSION', '1.2.0' );

require_once get_template_directory() . '/inc/template-helpers.php';
require_once get_template_directory() . '/inc/cpt-orders.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/ajax-order.php';

/**
 * Configure theme supports and navigation menus.
 */
function tad_salad_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 120,
			'width'       => 400,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	register_nav_menus(
		array(
			'primary' => 'Menu chính (Drawer)',
			'footer'  => 'Menu chân trang (Footer)',
		)
	);

	add_image_size( 'tad-blog-card', 800, 533, true );
}
add_action( 'after_setup_theme', 'tad_salad_setup' );

/**
 * Enqueue theme stylesheets, JS, and localize TAD_SALAD_DATA.
 * Uses native get_template_directory_uri() without forcing HTTPS scheme.
 */
function tad_salad_enqueue_assets(): void {
	$theme_uri = get_template_directory_uri();

	wp_enqueue_style(
		'tad-table-presets',
		$theme_uri . '/assets/css/table-presets.css',
		array(),
		TAD_SALAD_VERSION
	);

	wp_enqueue_style(
		'tad-styles',
		$theme_uri . '/assets/css/styles.css',
		array( 'tad-table-presets' ),
		TAD_SALAD_VERSION
	);

	wp_enqueue_script(
		'tad-app',
		$theme_uri . '/assets/js/app.js',
		array(),
		TAD_SALAD_VERSION,
		true
	);

	wp_localize_script(
		'tad-app',
		'TAD_SALAD_DATA',
		array(
			'dishes'            => tad_get_all_dishes(),
			'ingredientCatalog' => tad_get_ingredient_catalog(),
			'assetsUrl'         => $theme_uri . '/assets',
			'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
			'nonce'             => wp_create_nonce( 'tad_order_nonce' ),
			'siteInfo'          => tad_get_site_info(),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'tad_salad_enqueue_assets' );

/**
 * Customize excerpt length and suffix for blog cards.
 */
function tad_excerpt_length( int $length ): int {
	return is_admin() ? $length : 26;
}
add_filter( 'excerpt_length', 'tad_excerpt_length' );

function tad_excerpt_more( string $more ): string {
	return is_admin() ? $more : '…';
}
add_filter( 'excerpt_more', 'tad_excerpt_more' );
