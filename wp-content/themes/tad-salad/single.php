<?php
/**
 * Single Blog Post Template.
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
	$thumb_url  = get_the_post_thumbnail_url( $post_id, 'large' );
	?>
	<main class="inner-main">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'article-shell' ); ?>>
			<nav class="breadcrumb" aria-label="Đường dẫn">
				<a href="<?php echo esc_url( $info['homeUrl'] ); ?>">Trang chủ</a>
				<span>/</span>
				<a href="<?php echo esc_url( $info['blogUrl'] ); ?>">Góc dinh dưỡng</a>
				<?php if ( $cat_obj ) : ?>
					<span>/</span>
					<a href="<?php echo esc_url( get_category_link( $cat_obj ) ); ?>"><?php echo esc_html( $cat_obj->name ); ?></a>
				<?php endif; ?>
			</nav>

			<header class="article-header">
				<div class="eyebrow"><?php echo esc_html( $cat_obj ? $cat_obj->name : 'Góc dinh dưỡng' ); ?></div>
				<h1><?php the_title(); ?></h1>
				<div class="article-meta">
					<span>Bởi <strong>TAD Salad Kitchen</strong></span>
					<span>·</span>
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></time>
				</div>
			</header>

			<?php if ( is_string( $thumb_url ) && '' !== $thumb_url ) : ?>
				<figure class="article-thumb">
					<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" />
				</figure>
			<?php endif; ?>

			<div class="article-content">
				<?php the_content(); ?>
			</div>

			<footer class="article-footer">
				<div class="article-cta-box">
					<h3>Đặt ngay phần Salad tươi chuẩn vị Đà Nẵng</h3>
					<p>Giao nhanh từ An Thượng trong 25–35 phút hoặc đặt tiệc trước 24 giờ qua Hotline <?php echo esc_html( $info['hotline'] ); ?>.</p>
					<div class="catering-actions">
						<a class="order-button" href="<?php echo esc_url( $info['menuUrl'] ); ?>">Xem thực đơn Salad</a>
						<a class="secondary-button" href="<?php echo esc_url( $info['contactUrl'] ); ?>">Liên hệ đặt món</a>
					</div>
				</div>
			</footer>
		</article>

		<?php
		$related = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 3,
				'post__not_in'   => array( $post_id ),
			)
		);
		if ( ! empty( $related ) ) :
			?>
			<section class="editorial-section related-posts" aria-labelledby="related-heading">
				<div class="section-header">
					<div class="eyebrow">Đọc tiếp</div>
					<h2 id="related-heading">Bài viết dinh dưỡng khác</h2>
				</div>
				<div class="blog-grid">
					<?php
					foreach ( $related as $rel_post ) {
						if ( $rel_post instanceof WP_Post ) {
							tad_render_blog_card( $rel_post );
						}
					}
					?>
				</div>
			</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;

get_footer();
