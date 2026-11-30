<?php
/**
 * Theme Footer for TAD Salad — Detox Delish Express.
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tad_info     = tad_get_site_info();
$tad_logo_url = tad_get_brand_logo_url();
?>
<footer class="site-footer">
	<div class="footer-inner">
		<div class="footer-brand">
			<a href="<?php echo esc_url( $tad_info['homeUrl'] ); ?>" class="footer-logo-link">
				<img class="brand-logo" src="<?php echo esc_url( $tad_logo_url ); ?>" alt="<?php echo esc_attr( $tad_info['brand'] ); ?>" />
			</a>
			<p class="footer-tagline">Salad giảm cân &amp; Eat Clean chuẩn vị mỗi ngày tại Đà Nẵng. Rau hữu cơ tươi sạch, sốt thủ công ít béo, giao nhanh từ khu An Thượng.</p>
		</div>

		<div class="footer-col">
			<h4>Khám phá</h4>
			<?php
			if ( has_nav_menu( 'footer' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => false,
						'menu_class'     => 'footer-links',
					)
				);
			} else {
				?>
				<ul class="footer-links">
					<li><a href="<?php echo esc_url( $tad_info['homeUrl'] ); ?>">Trang chủ</a></li>
					<li><a href="<?php echo esc_url( $tad_info['menuUrl'] ); ?>">Thực đơn Salad</a></li>
					<li><a href="<?php echo esc_url( $tad_info['aboutUrl'] ); ?>">Giới thiệu TAD Salad</a></li>
					<li><a href="<?php echo esc_url( $tad_info['blogUrl'] ); ?>">Góc dinh dưỡng</a></li>
					<li><a href="<?php echo esc_url( $tad_info['contactUrl'] ); ?>">Liên hệ &amp; Đặt tiệc 24h</a></li>
				</ul>
				<?php
			}
			?>
		</div>

		<div class="footer-col footer-contact">
			<h4>Bếp TAD Salad Đà Nẵng</h4>
			<ul>
				<li><strong>Địa chỉ:</strong> <?php echo esc_html( $tad_info['address'] ); ?></li>
				<li><strong>Hotline:</strong> <a href="tel:<?php echo esc_attr( $tad_info['hotlineRaw'] ); ?>"><?php echo esc_html( $tad_info['hotline'] ); ?></a></li>
				<li><strong>Zalo:</strong> <a href="<?php echo esc_url( $tad_info['zaloUrl'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $tad_info['zalo'] ); ?></a></li>
				<li><strong>Email:</strong> <a href="mailto:<?php echo esc_attr( $tad_info['email'] ); ?>"><?php echo esc_html( $tad_info['email'] ); ?></a></li>
				<li><strong>Giờ mở cửa:</strong> <?php echo esc_html( $tad_info['hours'] ); ?></li>
			</ul>
		</div>
	</div>

	<div class="footer-bottom">
		<span class="footer-mark">Ăn Xanh Mỗi Ngày. Sống Nhẹ Nhàng Hơn.</span>
		<span>TAD SALAD · DETOX DELISH EXPRESS ĐÀ NẴNG</span>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
