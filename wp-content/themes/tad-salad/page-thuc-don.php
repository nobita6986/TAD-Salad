<?php
/**
 * Template Name: Thực đơn TAD Salad
 * Page Template for slug `thuc-don` showing filterable catalog & quick order modal.
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$tad_dishes = tad_get_all_dishes();
$terms      = get_terms(
	array(
		'taxonomy'   => 'tad_product_cat',
		'hide_empty' => true,
	)
);
?>

<main class="inner-main">
	<section class="page-hero">
		<div class="eyebrow">Thực đơn mỗi ngày</div>
		<h1>Thực Đơn Salad &amp; Eat Clean</h1>
		<p class="page-lead"><?php echo esc_html( sprintf( 'Tuyển chọn %d món Salad giảm cân, hải sản tươi, Salad Nga cổ điển và Eat Clean giàu đạm — chuẩn bị tươi mới mỗi sáng tại bếp An Thượng, Đà Nẵng.', count( $tad_dishes ) ) ); ?></p>
	</section>

	<section class="catalog-section" aria-label="Lọc danh mục thực đơn">
		<div class="menu-filters" role="group" aria-label="Danh mục món Salad">
			<button type="button" class="filter-pill is-active" data-filter="all">Tất cả (<?php echo esc_html( (string) count( $tad_dishes ) ); ?>)</button>
			<?php if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) : ?>
				<?php foreach ( $terms as $term ) : ?>
					<button type="button" class="filter-pill" data-filter="<?php echo esc_attr( $term->slug ); ?>">
						<?php echo esc_html( $term->name ); ?>
					</button>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<div class="menu-catalog-grid" id="menu-catalog-grid">
			<?php foreach ( $tad_dishes as $dish ) : ?>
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
							<div class="catalog-card-price"><?php echo esc_html( tad_get_price_label( $dish ) ); ?></div>
							<button
								type="button"
								class="order-button catalog-order-btn"
								data-dish-id="<?php echo esc_attr( (string) $dish['id'] ); ?>"
								data-dish-name="<?php echo esc_attr( $dish['name'] ); ?>"
								data-dish-price="<?php echo esc_attr( tad_get_price_label( $dish ) ); ?>"
							>
								Đặt nhanh
							</button>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
</main>

<dialog class="dish-dialog" id="catalog-order-dialog" aria-labelledby="catalog-modal-title" tabindex="-1">
	<article class="detail-panel catalog-order-panel">
		<button type="button" class="dialog-close" aria-label="Đóng khung đặt món">×</button>
		<div class="detail-kicker">Đặt nhanh TAD Salad</div>
		<h2 id="catalog-modal-title">Đặt món Salad</h2>
		<p class="detail-copy" id="catalog-modal-price"></p>
		<div class="quick-order-box" id="catalog-order-box">
			<?php
			tad_render_order_form(
				array(
					'form_id'       => 'catalog-order-form',
					'feedback_id'   => 'catalog-order-feedback',
					'order_type'    => 'dish_order',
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
