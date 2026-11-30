<?php
/**
 * Template Name: Giới thiệu TAD Salad
 * Page Template for slug `gioi-thieu`.
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$info      = tad_get_site_info();
$about_img = get_template_directory_uri() . '/assets/images/about-kitchen.jpg';
?>

<main class="inner-main">
	<section class="page-hero">
		<div class="eyebrow">Detox Delish Express · Đà Nẵng</div>
		<h1>Câu Chuyện TAD Salad</h1>
		<p class="page-lead">Khởi nguồn từ căn bếp nhỏ tại An Thượng — Đà Nẵng, TAD Salad mang đến những phần Salad giảm cân &amp; Eat Clean chuẩn vị, cân bằng dinh dưỡng cho nhịp sống hiện đại.</p>
	</section>

	<section class="about-split">
		<div class="about-media">
			<img src="<?php echo esc_url( $about_img ); ?>" alt="Bếp chế biến Salad tươi xanh TAD Salad Đà Nẵng" />
		</div>
		<div class="about-copy">
			<div class="eyebrow">Từ nông trại đến bàn ăn</div>
			<h2>Tươi Sạch Mỗi Sáng, Cân Đối Từng Calo</h2>
			<p>Tại TAD Salad — Detox Delish Express, mỗi lá xà lách thủy canh, trái bơ sáp, cá hồi Na Uy hay ức gà nướng thảo mộc đều được tuyển chọn đầu ngày và chế biến ngay trước khi giao.</p>
			<p>Chúng tôi nói không với sốt công nghiệp nhiều đường và chất bảo quản. Toàn bộ nước sốt cam vàng, mè rang, bơ chanh và chanh dây đều được pha thủ công ít béo để bạn yên tâm theo đuổi lộ trình giảm cân và sống khỏe.</p>
			<div class="about-stats">
				<div><strong>12+</strong><span>Món Salad &amp; Eat Clean đặc trưng</span></div>
				<div><strong>280–460</strong><span>kcal được định lượng minh bạch</span></div>
				<div><strong>24 giờ</strong><span>Đặt trước cho tiệc &amp; hội họp</span></div>
			</div>
			<div class="catering-actions">
				<a class="order-button" href="<?php echo esc_url( $info['menuUrl'] ); ?>">Khám phá thực đơn</a>
				<a class="secondary-button" href="<?php echo esc_url( $info['contactUrl'] ); ?>">Liên hệ bếp TAD</a>
			</div>
		</div>
	</section>

	<section class="editorial-section commitments-section" aria-labelledby="about-commitments-heading">
		<div class="section-header">
			<div class="eyebrow">Giá trị cốt lõi</div>
			<h2 id="about-commitments-heading">4 Tiêu Chuẩn Tại Bếp TAD Salad</h2>
		</div>
		<?php tad_render_commitments_grid(); ?>
	</section>

	<section class="editorial-section catering-section">
		<?php tad_render_catering_banner(); ?>
	</section>
</main>

<?php
get_footer();
