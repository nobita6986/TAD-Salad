<?php
/**
 * Front Page Template — Interactive Rotating Walnut Table + Editorial Sections.
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$tad_theme_uri = get_template_directory_uri();
$tad_info      = tad_get_site_info();
$tad_dishes    = tad_get_all_dishes();
$first_dish    = ! empty( $tad_dishes ) ? $tad_dishes[0] : null;

$blog_posts = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 6,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);
?>

<main class="experience">
	<section
		class="stage"
		aria-label="Xem chi tiết món đang chọn"
		aria-haspopup="dialog"
		role="button"
		tabindex="0"
		id="stage"
	>
		<div class="table-wheel" id="wheel"><div class="table-surface"></div></div>
		<div class="table-caption">
			<b>Tươi Xanh<br />Mỗi Ngày.</b>Salad giảm cân<br />Eat Clean Đà Nẵng
		</div>
		<div class="orbit-hint">
			<img class="icon" src="<?php echo esc_url( $tad_theme_uri . '/assets/icons/rotate.svg' ); ?>" alt="" aria-hidden="true" />
			<span>Bấm vào bàn.<br />Khám phá món salad.</span>
		</div>
	</section>

	<section class="details" id="details" aria-live="polite" aria-atomic="true">
		<div class="eyebrow" id="category"><?php echo $first_dish ? esc_html( $first_dish['category'] ) : 'Salad Giảm Cân'; ?></div>
		<h1 id="dish-name"><?php echo $first_dish ? esc_html( $first_dish['name'] ) : 'TAD Salad'; ?></h1>
		<p class="description" id="description"><?php echo $first_dish ? esc_html( $first_dish['description'] ) : ''; ?></p>
		<div class="dish-meta">
			<span class="price" id="price"><?php echo $first_dish ? esc_html( tad_get_price_label( $first_dish ) ) : 'Liên hệ'; ?></span>
			<span class="meta-divider"></span>
			<span class="preparation">
				<img class="icon" src="<?php echo esc_url( $tad_theme_uri . '/assets/icons/clock.svg' ); ?>" alt="" aria-hidden="true" />
				<span id="time"><?php echo $first_dish ? esc_html( $first_dish['time'] ) : '10–15 phút'; ?></span>
			</span>
			<span class="meta-divider"></span>
			<span class="preparation" id="calories"><?php echo $first_dish ? esc_html( $first_dish['calories'] . ' · ' . $first_dish['serving'] ) : '320 kcal · 1 phần'; ?></span>
		</div>
		<div class="ingredient-tags" id="tags">
			<?php
			if ( $first_dish && ! empty( $first_dish['tags'] ) ) {
				foreach ( $first_dish['tags'] as $tag_label ) {
					echo '<span>' . esc_html( $tag_label ) . '</span>';
				}
			}
			?>
		</div>
	</section>

	<section class="menu-section" id="thuc-don" aria-label="Chọn món ăn">
		<div class="menu-heading">
			<h2>Hôm nay, bạn muốn <b>thưởng thức gì?</b></h2>
			<span class="menu-counter" id="counter" aria-live="polite"><?php echo esc_html( sprintf( 'TRANG 01 / %02d', max( 1, (int) ceil( count( $tad_dishes ) / 12 ) ) ) ); ?></span>
		</div>
		<div class="carousel">
			<button class="arrow-button" id="previous" type="button" aria-label="Trang menu trước">
				<img class="icon" src="<?php echo esc_url( $tad_theme_uri . '/assets/icons/chevron-left.svg' ); ?>" alt="" aria-hidden="true" />
			</button>
			<div class="menu-track" id="menu-track" aria-label="Danh sách món"></div>
			<button class="arrow-button" id="next" type="button" aria-label="Trang menu tiếp theo">
				<img class="icon" src="<?php echo esc_url( $tad_theme_uri . '/assets/icons/chevron-right.svg' ); ?>" alt="" aria-hidden="true" />
			</button>
		</div>
		<div class="pager" id="pager" aria-label="Chọn trang menu"></div>
	</section>
</main>

<div class="home-editorial">
	<section class="editorial-section commitments-section" aria-labelledby="commitments-heading">
		<div class="section-header">
			<div class="eyebrow">Triết lý Bếp TAD Salad</div>
			<h2 id="commitments-heading">Cam Kết Tươi Xanh Trong Từng Hộp Salad</h2>
			<p>Mỗi khẩu phần tại Detox Delish Express đều được cân đo hàm lượng dinh dưỡng và chuẩn bị mới trong ngày.</p>
		</div>
		<?php tad_render_commitments_grid(); ?>
	</section>

	<?php if ( ! empty( $blog_posts ) ) : ?>
		<section class="editorial-section blog-preview-section" aria-labelledby="blog-preview-heading">
			<div class="section-header section-header-row">
				<div>
					<div class="eyebrow">Kiến thức Eat Clean</div>
					<h2 id="blog-preview-heading">Góc Dinh Dưỡng &amp; Công Thức Salad</h2>
				</div>
				<a class="secondary-button" href="<?php echo esc_url( $tad_info['blogUrl'] ); ?>">Xem tất cả bài viết</a>
			</div>
			<div class="blog-grid">
				<?php
				foreach ( $blog_posts as $post_item ) {
					if ( $post_item instanceof WP_Post ) {
						tad_render_blog_card( $post_item );
					}
				}
				?>
			</div>
		</section>
	<?php endif; ?>

	<section class="editorial-section catering-section" aria-label="Đặt tiệc và giao nhanh Đà Nẵng">
		<?php tad_render_catering_banner(); ?>
	</section>
</div>

<dialog class="dish-dialog" id="dish-dialog" aria-labelledby="modal-name" tabindex="-1">
	<div class="flying-plate" id="flying-plate" aria-hidden="true">
		<img alt="" /><span class="plate-solid"></span>
	</div>
	<span class="sr-only" id="detail-status" role="status"></span>
	<article class="detail-panel" id="detail-panel" hidden>
		<button type="button" class="dialog-close" aria-label="Đóng chi tiết món">×</button>
		<div class="detail-kicker" id="modal-category"></div>
		<h2 id="modal-name"></h2>
		<p class="detail-copy" id="modal-description"></p>
		<section class="detail-section">
			<h3 id="ingredients-heading">Nguyên liệu nổi bật</h3>
			<ul class="detail-ingredients" id="modal-ingredients" aria-labelledby="ingredients-heading"></ul>
		</section>
		<div class="detail-facts">
			<div><small>Thời gian chuẩn bị</small><strong id="modal-time"></strong></div>
			<div><small>Năng lượng &amp; Khẩu phần</small><strong id="modal-calories">1 phần</strong></div>
		</div>
		<div class="detail-bottom">
			<div>
				<span class="detail-price-label">Giá tham khảo</span>
				<div class="detail-price" id="modal-price">Liên hệ</div>
			</div>
			<button type="button" class="order-button" id="order-dish" aria-expanded="false" aria-controls="quick-order-box">
				<img class="icon" src="<?php echo esc_url( $tad_theme_uri . '/assets/icons/shopping-bag.svg' ); ?>" alt="" aria-hidden="true" />Đặt hàng
			</button>
		</div>

		<div class="quick-order-box" id="quick-order-box" hidden>
			<div class="quick-order-head">
				<h3>Đặt món giao nhanh Đà Nẵng</h3>
				<p>Điền thông tin để bếp An Thượng chuẩn bị phần Salad tươi mới cho bạn.</p>
			</div>
			<?php
			tad_render_order_form(
				array(
					'form_id'       => 'quick-order-form',
					'feedback_id'   => 'quick-order-feedback',
					'order_type'    => 'dish_order',
					'dish_id'       => $first_dish ? (int) $first_dish['id'] : 0,
					'dish_name'     => $first_dish ? $first_dish['name'] : '',
					'dish_readonly' => true,
					'submit_label'  => 'Xác nhận đặt món',
				)
			);
			?>
		</div>
	</article>
</dialog>

<?php
get_footer();
