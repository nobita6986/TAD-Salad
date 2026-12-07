<?php
/**
 * Single Blog Post Template — 2-Column Editorial Layout with Sticky Sidebar (matching tananhduong-web).
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$info = tad_get_site_info();

while ( have_posts() ) :
	the_post();
	$post_id    = get_the_ID();
	$categories = get_the_category( $post_id );
	$cat_obj    = ! empty( $categories ) ? $categories[0] : null;
	$badge_name = $cat_obj ? tad_decode_text( $cat_obj->name ) : 'Góc dinh dưỡng';
	$thumb_url  = get_the_post_thumbnail_url( $post_id, 'large' );

	$word_count = str_word_count( wp_strip_all_tags( get_the_content() ) );
	$read_mins  = max( 2, (int) ceil( $word_count / 180 ) );

	$all_dishes       = tad_get_all_dishes();
	$total_dishes     = count( $all_dishes );
	$sidebar_products = array_slice( $all_dishes, 0, 5 );

	$product_cats = get_terms(
		array(
			'taxonomy'   => 'tad_product_cat',
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);

	$recent_posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'post__not_in'   => array( $post_id ),
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	?>
	<main class="tad-single-wrap" id="top">
		<section class="tad-single-hero">
			<div class="tad-single-container">
				<nav class="tad-breadcrumb" aria-label="Đường dẫn">
					<a href="<?php echo esc_url( $info['homeUrl'] ); ?>">Trang chủ</a>
					<span aria-hidden="true">/</span>
					<a href="<?php echo esc_url( $info['blogUrl'] ); ?>">Góc dinh dưỡng</a>
					<?php if ( $cat_obj ) : ?>
						<span aria-hidden="true">/</span>
						<a href="<?php echo esc_url( get_category_link( $cat_obj ) ); ?>"><?php echo esc_html( $badge_name ); ?></a>
					<?php endif; ?>
					<span aria-hidden="true">/</span>
					<span><?php echo esc_html( tad_decode_text( get_the_title() ) ); ?></span>
				</nav>

				<div class="tad-hero-badge"><?php echo esc_html( $badge_name ); ?></div>
				<h1 class="tad-single-title"><?php echo esc_html( tad_decode_text( get_the_title() ) ); ?></h1>

				<div class="tad-single-meta">
					<span>📅 Đăng ngày <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></time></span>
					<span>⏱️ Khoảng <?php echo esc_html( (string) $read_mins ); ?> phút đọc</span>
					<span>✍️ Biên tập: TAD Salad Kitchen</span>
				</div>
			</div>
		</section>

		<div class="tad-single-container tad-single-grid">
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'tad-single-main' ); ?>>
				<?php if ( is_string( $thumb_url ) && '' !== $thumb_url ) : ?>
					<figure class="tad-single-cover">
						<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( tad_decode_text( get_the_title() ) ); ?>" />
					</figure>
				<?php endif; ?>

				<div class="tad-article-prose">
					<?php the_content(); ?>
				</div>

				<div class="tad-single-share">
					<span class="tad-share-label">Chia sẻ bài viết:</span>
					<button type="button" class="tad-copy-btn" id="tad-copy-link" data-url="<?php echo esc_url( get_permalink() ); ?>">🔗 Sao chép liên kết</button>
					<a class="tad-back-home" href="<?php echo esc_url( $info['blogUrl'] ); ?>">← Quay lại Góc dinh dưỡng</a>
				</div>

				<div class="tad-single-cta-box">
					<div>
						<strong>Cần đặt Salad giao nhanh hoặc set tiệc văn phòng 24h?</strong>
						<p>Bếp An Thượng (Đà Nẵng) chuẩn bị rau thủy canh tươi mỗi sáng, tách riêng sốt thủ công ít béo.</p>
					</div>
					<div class="tad-single-cta-actions">
						<a class="tad-cta-call" href="tel:<?php echo esc_attr( $info['hotlineRaw'] ); ?>">Gọi <?php echo esc_html( $info['hotline'] ); ?></a>
						<a class="tad-cta-zalo" href="<?php echo esc_url( $info['zaloUrl'] ); ?>" target="_blank" rel="noopener noreferrer">Nhắn Zalo ↗</a>
					</div>
				</div>
			</article>

			<aside class="tad-single-aside" aria-label="Thông tin hỗ trợ & thực đơn gợi ý">
				<div class="tad-aside-card tad-aside-contact">
					<span class="tad-aside-kicker">ĐẶT SALAD &amp; TIỆC VĂN PHÒNG 24H</span>
					<h3>Liên hệ TAD Salad</h3>
					<a class="tad-aside-hotline" href="tel:<?php echo esc_attr( $info['hotlineRaw'] ); ?>">
						<small>Hotline đặt món nhanh</small>
						<strong><?php echo esc_html( $info['hotline'] ); ?></strong>
					</a>
					<div class="tad-aside-meta">
						<div>Zalo tư vấn: <a href="<?php echo esc_url( $info['zaloUrl'] ); ?>" target="_blank" rel="noopener noreferrer"><strong><?php echo esc_html( $info['zalo'] ); ?></strong></a></div>
						<div>Email: <a href="mailto:<?php echo esc_attr( $info['email'] ); ?>"><strong><?php echo esc_html( $info['email'] ); ?></strong></a></div>
						<div>Bếp Đà Nẵng: <strong><?php echo esc_html( $info['address'] ); ?></strong></div>
					</div>
					<div class="tad-aside-btns">
						<a class="tad-abtn-primary" href="tel:<?php echo esc_attr( $info['hotlineRaw'] ); ?>">Gọi ngay</a>
						<a class="tad-abtn-outline" href="<?php echo esc_url( $info['zaloUrl'] ); ?>" target="_blank" rel="noopener noreferrer">Nhắn Zalo ↗</a>
					</div>
				</div>

				<?php if ( ! empty( $sidebar_products ) ) : ?>
					<div class="tad-aside-card">
						<h3 class="tad-aside-title">Thực đơn Salad nổi bật</h3>
						<div class="tad-aside-products">
							<?php foreach ( $sidebar_products as $sp ) : ?>
								<a class="tad-aside-prod" href="<?php echo esc_url( $sp['url'] ); ?>">
									<span class="tad-aside-prod-thumb">
										<img src="<?php echo esc_url( $sp['image'] ); ?>" alt="<?php echo esc_attr( $sp['name'] ); ?>" />
									</span>
									<div>
										<span class="tad-aside-prod-cat"><?php echo esc_html( $sp['catName'] ); ?></span>
										<strong><?php echo esc_html( $sp['name'] ); ?></strong>
										<span class="tad-aside-prod-price"><?php echo esc_html( tad_get_price_label( $sp ) ); ?></span>
									</div>
								</a>
							<?php endforeach; ?>
						</div>
						<a class="tad-aside-all" href="<?php echo esc_url( $info['menuUrl'] ); ?>">Xem toàn bộ thực đơn (<?php echo esc_html( (string) $total_dishes ); ?> món) ↗</a>
					</div>
				<?php endif; ?>

				<?php if ( ! is_wp_error( $product_cats ) && ! empty( $product_cats ) ) : ?>
					<div class="tad-aside-card">
						<h3 class="tad-aside-title">Danh mục Salad</h3>
						<div class="tad-aside-cats">
							<?php foreach ( $product_cats as $pcat ) : ?>
								<a href="<?php echo esc_url( get_term_link( $pcat ) ); ?>">
									<span><?php echo esc_html( tad_decode_text( $pcat->name ) ); ?></span>
									<b><?php echo esc_html( (string) $pcat->count ); ?></b>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $recent_posts ) ) : ?>
					<div class="tad-aside-card">
						<h3 class="tad-aside-title">Bài viết mới nhất</h3>
						<div class="tad-aside-posts">
							<?php foreach ( $recent_posts as $rp ) :
								$rp_thumb = get_the_post_thumbnail_url( $rp->ID, 'tad-blog-card' );
								if ( ! is_string( $rp_thumb ) || '' === $rp_thumb ) {
									$rp_thumb = get_template_directory_uri() . '/assets/images/blog/blog-01.jpg';
								}
								?>
								<a class="tad-aside-post" href="<?php echo esc_url( get_permalink( $rp ) ); ?>">
									<img src="<?php echo esc_url( $rp_thumb ); ?>" alt="<?php echo esc_attr( tad_decode_text( get_the_title( $rp ) ) ); ?>" />
									<div>
										<strong><?php echo esc_html( tad_decode_text( get_the_title( $rp ) ) ); ?></strong>
										<time datetime="<?php echo esc_attr( get_the_date( 'c', $rp ) ); ?>"><?php echo esc_html( get_the_date( 'd/m/Y', $rp ) ); ?></time>
									</div>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</aside>
		</div>

		<?php if ( ! empty( $recent_posts ) ) : ?>
			<section class="tad-related-section" aria-labelledby="related-heading">
				<div class="tad-single-container">
					<div class="tad-related-head">
						<h2 id="related-heading">Bài viết dinh dưỡng liên quan</h2>
						<a href="<?php echo esc_url( $info['blogUrl'] ); ?>">Xem tất cả ↗</a>
					</div>
					<div class="blog-grid">
						<?php
						foreach ( $recent_posts as $rel_post ) {
							if ( $rel_post instanceof WP_Post ) {
								tad_render_blog_card( $rel_post );
							}
						}
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;

get_footer();
