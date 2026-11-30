<?php
/**
 * Search Results Template.
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$info  = tad_get_site_info();
$query = get_search_query();
?>

<main class="inner-main">
	<section class="page-hero">
		<div class="eyebrow">Tìm kiếm</div>
		<h1>Kết Quả Cho: “<?php echo esc_html( $query ); ?>”</h1>
	</section>

	<section class="blog-archive-section">
		<?php if ( have_posts() ) : ?>
			<div class="blog-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					$post_obj = get_post();
					if ( $post_obj instanceof WP_Post ) {
						tad_render_blog_card( $post_obj );
					}
				endwhile;
				?>
			</div>
			<nav class="pagination" aria-label="Phân trang tìm kiếm">
				<?php echo wp_kses_post( paginate_links() ); ?>
			</nav>
		<?php else : ?>
			<div class="empty-state">
				<p>Không tìm thấy nội dung phù hợp với từ khóa của bạn.</p>
				<a class="order-button" href="<?php echo esc_url( $info['menuUrl'] ); ?>">Xem Thực Đơn Salad</a>
			</div>
		<?php endif; ?>
	</section>
</main>

<?php
get_footer();
