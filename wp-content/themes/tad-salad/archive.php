<?php
/**
 * Archive Template (Blog Categories/Tags & tad_product / tad_product_cat archives).
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

if ( is_post_type_archive( 'tad_product' ) || is_tax( 'tad_product_cat' ) ) {
	$archive_title = is_tax( 'tad_product_cat' ) ? single_term_title( '', false ) : 'Thực Đơn Salad & Eat Clean';
	$info          = tad_get_site_info();
	?>
	<main class="inner-main">
		<section class="page-hero">
			<div class="eyebrow">Sản phẩm TAD Salad</div>
			<h1><?php echo esc_html( tad_decode_text( $archive_title ) ); ?></h1>
			<p class="page-lead">Tuyển chọn các món Salad giảm cân &amp; Eat Clean chuẩn vị tại Đà Nẵng.</p>
		</section>

		<section class="catalog-section">
			<?php if ( have_posts() ) : ?>
				<div class="menu-catalog-grid">
					<?php
					while ( have_posts() ) :
						the_post();
						$post_obj = get_post();
						if ( ! $post_obj instanceof WP_Post ) {
							continue;
						}
						$dish = tad_get_dish_data( $post_obj );
						?>
						<article class="catalog-card" data-category="<?php echo esc_attr( $dish['catSlug'] ); ?>" data-dish-id="<?php echo esc_attr( (string) $dish['id'] ); ?>">
							<a class="catalog-card-media" href="<?php echo esc_url( $dish['url'] ); ?>">
								<img src="<?php echo esc_url( $dish['image'] ); ?>" alt="<?php echo esc_attr( $dish['name'] ); ?>" />
							</a>
							<div class="catalog-card-body">
								<span class="catalog-card-cat"><?php echo esc_html( $dish['catName'] ); ?></span>
								<h2 class="catalog-card-title">
									<a href="<?php echo esc_url( $dish['url'] ); ?>"><?php echo esc_html( $dish['name'] ); ?></a>
								</h2>
								<p class="catalog-card-desc"><?php echo esc_html( $dish['description'] ); ?></p>
								<div class="catalog-card-meta">
									<span><?php echo esc_html( $dish['calories'] ); ?></span>
									<span>·</span>
									<span><?php echo esc_html( $dish['time'] ); ?></span>
								</div>
								<div class="catalog-card-footer">
									<div class="catalog-card-price"><?php echo esc_html( tad_format_vnd( (int) $dish['price'] ) ); ?> <small>đ</small></div>
									<a class="order-button" href="<?php echo esc_url( $dish['url'] ); ?>">Xem &amp; Đặt món</a>
								</div>
							</div>
						</article>
					<?php endwhile; ?>
				</div>
			<?php else : ?>
				<div class="empty-state">
					<p>Chưa có món nào trong danh mục này.</p>
					<a class="order-button" href="<?php echo esc_url( $info['menuUrl'] ); ?>">Xem toàn bộ thực đơn</a>
				</div>
			<?php endif; ?>
		</section>
	</main>
	<?php
	get_footer();
	return;
}

$archive_title = is_category() ? single_cat_title( '', false ) : get_the_archive_title();
$archive_desc  = get_the_archive_description();
if ( '' === trim( wp_strip_all_tags( $archive_desc ) ) ) {
	$archive_desc = 'Tổng hợp bài viết chuyên sâu về Salad giảm cân, Eat Clean và dinh dưỡng hàng ngày tại TAD Salad Đà Nẵng.';
} else {
	$archive_desc = wp_strip_all_tags( $archive_desc );
}

tad_render_blog_archive( 'Chuyên mục dinh dưỡng', tad_decode_text( $archive_title ), tad_decode_text( $archive_desc ) );
get_footer();
