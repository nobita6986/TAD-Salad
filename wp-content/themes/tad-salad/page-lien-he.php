<?php
/**
 * Template Name: Liên hệ & Đặt tiệc 24h
 * Page Template for slug `lien-he`.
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
	<section class="page-hero">
		<div class="eyebrow">An Thượng · Ngũ Hành Sơn · Đà Nẵng</div>
		<h1>Liên Hệ &amp; Đặt Tiệc 24 Giờ</h1>
		<p class="page-lead">Đặt phần Salad giao nhanh trong ngày hoặc lên thực đơn tiệc hội họp, liên hoan Eat Clean cùng đội ngũ TAD Salad — Detox Delish Express.</p>
	</section>

	<section class="contact-grid" id="dat-tiec">
		<div class="contact-info-card">
			<div class="eyebrow">Thông tin bếp TAD Salad</div>
			<h2>Kết Nối Trực Tiếp</h2>
			<ul class="contact-details-list">
				<li>
					<span>Địa chỉ bếp</span>
					<strong><?php echo esc_html( $info['address'] ); ?></strong>
				</li>
				<li>
					<span>Hotline đặt món</span>
					<strong><a href="tel:<?php echo esc_attr( $info['hotlineRaw'] ); ?>"><?php echo esc_html( $info['hotline'] ); ?></a></strong>
				</li>
				<li>
					<span>Zalo tư vấn thực đơn</span>
					<strong><a href="<?php echo esc_url( $info['zaloUrl'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $info['zalo'] ); ?></a></strong>
				</li>
				<li>
					<span>Email</span>
					<strong><a href="mailto:<?php echo esc_attr( $info['email'] ); ?>"><?php echo esc_html( $info['email'] ); ?></a></strong>
				</li>
				<li>
					<span>Giờ phục vụ</span>
					<strong><?php echo esc_html( $info['hours'] ); ?></strong>
				</li>
			</ul>

			<div class="catering-policy-note">
				<h3>Lưu ý đặt tiệc &amp; combo tuần</h3>
				<p><?php echo esc_html( $info['cateringNote'] ); ?> Bếp hỗ trợ thiết kế set box cá nhân hóa theo ngân sách và khẩu vị cho văn phòng, workshop và tiệc gia đình tại Đà Nẵng.</p>
			</div>
		</div>

		<div class="contact-form-card">
			<div class="eyebrow">Gửi yêu cầu trực tuyến</div>
			<h2>Đặt Món Hoặc Tư Vấn Tiệc</h2>
			<p>Điền thông tin bên dưới, TAD Salad sẽ gọi hoặc nhắn Zalo xác nhận ngay.</p>
			<?php
			tad_render_order_form(
				array(
					'form_id'          => 'catering-order-form',
					'feedback_id'      => 'catering-order-feedback',
					'order_type'       => 'catering_inquiry',
					'show_type_pick'   => true,
					'dish_readonly'    => false,
					'dish_label'       => 'Món Salad / Gói tiệc quan tâm *',
					'dish_name'        => '',
					'quantity_label'   => 'Số phần / Khách',
					'submit_label'     => 'Gửi yêu cầu đặt tiệc / món',
					'note_placeholder' => 'Thời gian nhận tiệc, yêu cầu không hành/sốt riêng, hóa đơn công ty...',
				)
			);
			?>
		</div>
	</section>
</main>

<?php
get_footer();
