<?php
/**
 * Blog Home Template (`Góc dinh dưỡng`).
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
tad_render_blog_archive(
	'Góc dinh dưỡng & Eat Clean',
	'Công Thức Salad & Sống Khỏe',
	'Chia sẻ bí quyết chọn rau hữu cơ, pha sốt trộn salad ít calo, thực đơn giảm cân khoa học và dinh dưỡng tập luyện từ bếp TAD Salad.'
);
get_footer();
