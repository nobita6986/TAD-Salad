<?php
/**
 * Single Product Template (`tad_product` from `tad-product-manager`).
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$dish = tad_get_dish_data( get_post() );
	$info = tad_get_site_info();
	?>
	<main class="inner-main">
		<nav class="breadcrumb" aria-label="Đường dẫn">
			<a href="<?php echo esc_url( $info['homeUrl'] ); ?>">Trang chủ</a>
			<span>/</span>
			<a href="<?php echo esc_url( $info['menuUrl'] ); ?>">Thực đơn</a>
			<span>/</span>
			<span><?php echo esc_html( $dish['name'] ); ?></span>
		</nav>

		<section class="dish-detail-shell">
			<div class="dish-detail-visual">
				<div class="dish-plate-frame">
					<img id="tad-single-main-img" src="<?php echo esc_url( $dish['image'] ); ?>" alt="<?php echo esc_attr( $dish['name'] ); ?>" />
				</div>

				<?php if ( count( $dish['gallery'] ) > 1 ) : ?>
					<div class="tad-product-thumbs" role="tablist" aria-label="Chọn góc ảnh món">
						<?php foreach ( $dish['gallery'] as $idx => $gal_item ) : ?>
							<button
								type="button"
								class="tad-product-thumb<?php echo 0 === $idx ? ' is-active' : ''; ?>"
								data-src="<?php echo esc_url( $gal_item['src'] ); ?>"
								data-label="<?php echo esc_attr( $gal_item['label'] ); ?>"
								aria-label="<?php echo esc_attr( $gal_item['label'] ); ?>"
							>
								<img src="<?php echo esc_url( $gal_item['src'] ); ?>" alt="<?php echo esc_attr( $gal_item['label'] ); ?>" />
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $dish['tags'] ) ) : ?>
					<div class="ingredient-tags">
						<?php foreach ( $dish['tags'] as $tag ) : ?>
							<span><?php echo esc_html( $tag ); ?></span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="dish-detail-info">
				<div class="detail-kicker"><?php echo esc_html( $dish['category'] ); ?></div>
				<h1><?php echo esc_html( $dish['name'] ); ?></h1>
				<p class="detail-copy"><?php echo esc_html( $dish['description'] ); ?></p>

				<div class="dish-single-price">
					<?php echo esc_html( tad_format_vnd( (int) $dish['price'] ) ); ?>
					<small>đ / <?php echo esc_html( $dish['serving'] ); ?></small>
				</div>
				<p class="dish-location-note">📍 <?php echo esc_html( $dish['location'] ); ?></p>

				<?php if ( ! empty( $dish['specs'] ) ) : ?>
					<div class="detail-facts dish-specs-grid">
						<?php foreach ( $dish['specs'] as $spec ) : ?>
							<div>
								<small><?php echo esc_html( $spec['label'] ); ?></small>
								<strong><?php echo esc_html( $spec['value'] ); ?></strong>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $dish['ingredients'] ) ) : ?>
					<section class="detail-section">
						<h3>Nguyên liệu &amp; Điểm nổi bật</h3>
						<ul class="detail-ingredients">
							<?php foreach ( $dish['ingredients'] as $ing ) : ?>
								<?php
								$ing_label = $ing['label'] ?? '';
								$cell      = $ing['cell'] ?? null;
								if ( '' === $ing_label ) {
									continue;
								}
								?>
								<li class="ingredient-item">
									<?php if ( null !== $cell ) : ?>
										<?php
										$x = ( (int) $cell % 5 ) * 25;
										$y = floor( (int) $cell / 5 ) * 100 / 3;
										?>
										<span class="ingredient-photo" aria-hidden="true" style="--ingredient-x: <?php echo esc_attr( $x . '%' ); ?>; --ingredient-y: <?php echo esc_attr( $y . '%' ); ?>;"></span>
									<?php else : ?>
										<span class="ingredient-photo is-fallback" aria-hidden="true"><?php echo esc_html( mb_substr( $ing_label, 0, 1, 'UTF-8' ) ); ?></span>
									<?php endif; ?>
									<span class="ingredient-name"><?php echo esc_html( $ing_label ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<?php
				$full_content = trim( wp_strip_all_tags( get_the_content() ) );
				if ( '' !== $full_content && $full_content !== $dish['description'] ) :
					?>
					<section class="detail-section article-content">
						<?php the_content(); ?>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $dish['youtubeIds'] ) ) : ?>
					<section class="detail-section tad-product-videos">
						<h3>Video món ăn thực tế</h3>
						<div class="tad-video-grid">
							<?php foreach ( $dish['youtubeIds'] as $vid ) : ?>
								<div class="tad-video-frame">
									<iframe
										src="https://www.youtube-nocookie.com/embed/<?php echo esc_attr( $vid ); ?>"
										title="Video <?php echo esc_attr( $dish['name'] ); ?>"
										loading="lazy"
										allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
										allowfullscreen
									></iframe>
								</div>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<section class="detail-section single-order-section">
					<h3>Đặt món này ngay</h3>
					<?php
					tad_render_order_form(
						array(
							'form_id'       => 'quick-order-form',
							'feedback_id'   => 'quick-order-feedback',
							'order_type'    => 'dish_order',
							'dish_id'       => (int) $dish['id'],
							'dish_name'     => $dish['name'],
							'dish_readonly' => true,
							'submit_label'  => 'Đặt giao món này',
						)
					);
					?>
				</section>
			</div>
		</section>
	</main>
	<?php
endwhile;

get_footer();
