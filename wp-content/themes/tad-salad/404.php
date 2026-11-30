<?php
/**
 * 404 Not Found Template.
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$info = tad_get_site_info();
?>

<main class="inner-main">
	<section class="page-hero error-404-hero">
		<div class="eyebrow">Lỗi 404</div>
		<h1>Không Tìm Thấy Trang Này</h1>
		<p class="page-lead">Đường dẫn bạn truy cập có thể đã thay đổi hoặc không còn tồn tại. Hãy quay lại bàn xoay thực đơn TAD Salad để chọn món tươi ngon hôm nay.</p>
		<div class="catering-actions" style="justify-content:center;margin-top:24px;">
			<a class="order-button" href="<?php echo esc_url( $info['homeUrl'] ); ?>">Về Trang Chủ Bàn Xoay</a>
			<a class="secondary-button" href="<?php echo esc_url( $info['menuUrl'] ); ?>">Xem Thực Đơn</a>
		</div>
	</section>
</main>

<?php
get_footer();
