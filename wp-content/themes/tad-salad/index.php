<?php
/**
 * Fallback Index Template.
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
tad_render_blog_archive(
	'TAD Salad — Detox Delish Express',
	'Tin Tức & Góc Dinh Dưỡng',
	'Khám phá thực đơn Eat Clean và cẩm nang sống xanh mỗi ngày tại Đà Nẵng.'
);
get_footer();
