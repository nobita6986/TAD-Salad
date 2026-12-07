<?php
/**
 * Template helpers and data builders for TAD Salad theme.
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve permalink of a page by slug with fallback URL.
 */
function tad_get_page_url( string $slug, string $fallback = '' ): string {
	$page = get_page_by_path( $slug );
	if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
		$permalink = get_permalink( $page );
		if ( is_string( $permalink ) && '' !== $permalink ) {
			return $permalink;
		}
	}
	return '' !== $fallback ? $fallback : home_url( '/' . trim( $slug, '/' ) . '/' );
}

/**
 * Get site contact & brand information from Customizer with TAD defaults.
 */
function tad_get_site_info(): array {
	$hotline = (string) get_theme_mod( 'tad_hotline', '0916 829 718' );
	$zalo    = (string) get_theme_mod( 'tad_zalo', '0965 049 316' );
	$zalo_digits = preg_replace( '/\D+/', '', $zalo );

	return array(
		'brand'        => 'TAD Salad — Detox Delish Express',
		'tagline'      => (string) get_theme_mod( 'tad_header_note', 'Salad Tươi Xanh · Eat Clean Đà Nẵng' ),
		'hotline'      => $hotline,
		'hotlineRaw'   => preg_replace( '/\D+/', '', $hotline ),
		'zalo'         => $zalo,
		'zaloUrl'      => 'https://zalo.me/' . $zalo_digits,
		'email'        => (string) get_theme_mod( 'tad_email', 'saladgiamcandinhduong@gmail.com' ),
		'address'      => (string) get_theme_mod( 'tad_address', 'Lô 39 – B2/2 An Thượng 1, Số 129 Trần Bạch Đằng, Q. Ngũ Hành Sơn, TP. Đà Nẵng' ),
		'hours'        => (string) get_theme_mod( 'tad_hours', '08:00 – 21:00 (Thứ 2 – Chủ Nhật)' ),
		'cateringNote' => (string) get_theme_mod( 'tad_catering_note', 'Nhận đặt tiệc, hội họp, liên hoan đặt trước 24 giờ.' ),
		'homeUrl'      => home_url( '/' ),
		'menuUrl'      => tad_get_page_url( 'thuc-don', home_url( '/thuc-don/' ) ),
		'aboutUrl'     => tad_get_page_url( 'gioi-thieu', home_url( '/gioi-thieu/' ) ),
		'blogUrl'      => tad_get_page_url( 'goc-dinh-duong', home_url( '/goc-dinh-duong/' ) ),
		'contactUrl'   => tad_get_page_url( 'lien-he', home_url( '/lien-he/' ) ),
	);
}

/**
 * Return brand logo URL using native custom_logo or theme asset fallback.
 */
function tad_get_brand_logo_url(): string {
	$logo_id = (int) get_theme_mod( 'custom_logo', 0 );
	if ( $logo_id > 0 ) {
		$url = wp_get_attachment_image_url( $logo_id, 'full' );
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
	}
	return get_template_directory_uri() . '/assets/images/logo-tad.png';
}

/**
 * Return clean price display string for a dish (`Liên hệ` when no numeric price).
 */
function tad_get_price_label( array $dish ): string {
	$display = trim( (string) ( $dish['priceDisplay'] ?? '' ) );
	if ( '' === $display || preg_match( '/liên\s*hệ/iu', $display ) ) {
		return 'Liên hệ';
	}
	return $display;
}

/**
 * Format integer VND price for Vietnamese display.
 */
function tad_format_vnd( int $amount ): string {
	return number_format( max( 0, $amount ), 0, ',', '.' );
}

/**
 * Return ingredient catalog matching assets/images/ingredients-atlas.png (5x4 grid)
 * plus supplemental salad-specific keys.
 */
function tad_get_ingredient_catalog(): array {
	return array(
		'salmon'     => array( 'Cá hồi Na Uy', 0 ),
		'beef'       => array( 'Thăn bò áp chảo', 1 ),
		'chicken'    => array( 'Ức gà nướng', 2 ),
		'rice'       => array( 'Gạo lứt & Ngũ cốc', 3 ),
		'lemongrass' => array( 'Sả chanh tươi', 4 ),
		'asparagus'  => array( 'Măng tây xanh', 5 ),
		'potato'     => array( 'Khoai tây baby', 6 ),
		'garlic'     => array( 'Tỏi phi thơm', 7 ),
		'orange'     => array( 'Cam vàng tươi', 8 ),
		'butter'     => array( 'Bơ lạt Pháp', 9 ),
		'mango'      => array( 'Xoài chín ngọt', 10 ),
		'avocado'    => array( 'Quả bơ sáp', 11 ),
		'greens'     => array( 'Xà lách & Rau mầm', 12 ),
		'herbs'      => array( 'Rau thơm vườn', 13 ),
		'honey'      => array( 'Mật ong nguyên chất', 14 ),
		'seeds'      => array( 'Hạt điều & Óc chó', 15 ),
		'lemon'      => array( 'Chanh vàng hữu cơ', 16 ),
		'pepper'     => array( 'Tiêu đen Phú Quốc', 17 ),
		'tomato'     => array( 'Cà chua bi hữu cơ', 18 ),
		'pickles'    => array( 'Củ quả ngâm chua', 19 ),
		'shrimp'     => array( 'Tôm sú hấp tươi', null ),
		'crab'       => array( 'Thịt cua biển', null ),
		'squid'      => array( 'Mực ống giòn ngọt', null ),
		'egg'        => array( 'Trứng gà chần', null ),
		'beetroot'   => array( 'Củ dền đỏ Đà Lạt', null ),
		'cucumber'   => array( 'Dưa leo giòn mát', null ),
	);
}

/**
 * Decode WordPress HTML entities safely for JSON & plain-text rendering.
 */
function tad_decode_text( string $text ): string {
	return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Parse numeric VND price from `_tad_price_display` (supports `89.000đ`, `89000`, `89k`).
 */
function tad_parse_price_vnd( string $price_display ): int {
	$clean = strtolower( trim( $price_display ) );
	if ( '' === $clean ) {
		return 0;
	}
	if ( preg_match( '/(\d+(?:[.,]\d+)?)\s*k\b/', $clean, $m ) ) {
		$val = (float) str_replace( ',', '.', $m[1] );
		return (int) round( $val * 1000 );
	}
	$digits = preg_replace( '/\D+/', '', $clean );
	return '' !== $digits ? (int) $digits : 0;
}

/**
 * Map a Vietnamese feature/ingredient line from `_tad_features` to `{ label, cell }`.
 */
function tad_map_feature_to_ingredient( string $feature ): array {
	$label   = tad_decode_text( trim( $feature ) );
	$catalog = tad_get_ingredient_catalog();

	if ( isset( $catalog[ $label ] ) ) {
		return array(
			'label' => $catalog[ $label ][0],
			'cell'  => $catalog[ $label ][1],
		);
	}

	$keyword_cells = array(
		'cá hồi'      => 0,
		'salmon'      => 0,
		'thăn bò'     => 1,
		'thịt bò'     => 1,
		'beef'        => 1,
		'ức gà'       => 2,
		'thịt gà'     => 2,
		'chicken'     => 2,
		'gạo lứt'     => 3,
		'cơm'         => 3,
		'ngũ cốc'     => 3,
		'sả'          => 4,
		'măng tây'    => 5,
		'khoai tây'   => 6,
		'tỏi'         => 7,
		'cam vàng'    => 8,
		'cam tươi'    => 8,
		'sốt cam'     => 8,
		'tép cam'     => 8,
		'bơ lạt'      => 9,
		'sốt bơ'      => 9,
		'xoài'        => 10,
		'quả bơ'      => 11,
		'bơ sáp'      => 11,
		'bơ tươi'     => 11,
		'xà lách'     => 12,
		'rau mầm'     => 12,
		'rau xanh'    => 12,
		'rau thơm'    => 13,
		'thảo mộc'    => 13,
		'mật ong'     => 14,
		'hạt điều'    => 15,
		'óc chó'      => 15,
		'hạt rang'    => 15,
		'hạt bí'      => 15,
		'chanh'       => 16,
		'tiêu đen'    => 17,
		'cà chua'     => 18,
		'đồ chua'     => 19,
		'dưa chua'    => 19,
		'củ quả ngâm' => 19,
		'củ cải'      => 19,
		'rocket'      => 12,
		'cải bó xôi'  => 12,
		'bắp cải'     => 12,
		'đậu cove'    => 5,
		'đậu que'     => 5,
		'khoai lang'  => 6,
		'quinoa'      => 3,
		'diêm mạch'   => 3,
		'hạnh nhân'   => 15,
		'mè rang'     => 15,
		'chanh dây'   => 16,
		'thì là'      => 13,
	);

	$matched_cell = null;
	foreach ( $keyword_cells as $kw => $cell ) {
		if ( false !== mb_stripos( $label, $kw, 0, 'UTF-8' ) ) {
			$matched_cell = $cell;
			break;
		}
	}

	return array(
		'label' => $label,
		'cell'  => $matched_cell,
	);
}

/**
 * Build normalized dish payload from a `tad_product` WP_Post (`tad-product-manager` meta keys).
 */
function tad_get_dish_data( WP_Post $post ): array {
	$post_id = $post->ID;

	$price_display_raw = trim( (string) get_post_meta( $post_id, '_tad_price_display', true ) );
	$price_unit        = tad_decode_text( trim( (string) get_post_meta( $post_id, '_tad_price_unit', true ) ) );
	$price_display     = '' !== $price_display_raw ? tad_decode_text( $price_display_raw ) : 'Liên hệ';
	$price             = tad_parse_price_vnd( $price_display );

	$time     = tad_decode_text( trim( (string) get_post_meta( $post_id, '_tad_spec_1', true ) ) );
	$calories = tad_decode_text( trim( (string) get_post_meta( $post_id, '_tad_spec_2', true ) ) );
	$spec3    = tad_decode_text( trim( (string) get_post_meta( $post_id, '_tad_spec_3', true ) ) );
	$serving  = '' !== $spec3 ? $spec3 : ( '' !== $price_unit ? $price_unit : '1 phần (350g)' );

	$location = tad_decode_text( trim( (string) get_post_meta( $post_id, '_tad_location', true ) ) );
	if ( '' === $location ) {
		$location = 'Đà Nẵng · An Thượng & Giao tận nơi';
	}

	$tags_raw = tad_decode_text( (string) get_post_meta( $post_id, '_tad_tags', true ) );
	$feat_raw = (string) get_post_meta( $post_id, '_tad_features', true );

	$terms    = wp_get_post_terms( $post_id, 'tad_product_cat' );
	$cat_name = 'Salad Dinh Dưỡng';
	$cat_slug = 'salad-giam-can';
	if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
		$cat_name = tad_decode_text( $terms[0]->name );
		$cat_slug = $terms[0]->slug;
	}

	$subtitle       = tad_decode_text( trim( (string) get_post_meta( $post_id, '_tad_subtitle', true ) ) );
	$category_label = '' !== $subtitle ? ( $cat_name . ' · ' . $subtitle ) : $cat_name;

	$gallery     = array();
	$raw_gallery = get_post_meta( $post_id, '_tad_gallery', true );
	if ( is_array( $raw_gallery ) ) {
		foreach ( $raw_gallery as $idx => $item ) {
			$att_id = ! empty( $item['id'] ) ? (int) $item['id'] : 0;
			$src    = $att_id > 0 ? wp_get_attachment_image_url( $att_id, 'full' ) : ( $item['url'] ?? '' );
			if ( is_string( $src ) && '' !== $src ) {
				$gallery[] = array(
					'id'    => $att_id,
					'src'   => $src,
					'label' => ! empty( $item['label'] ) ? tad_decode_text( (string) $item['label'] ) : ( 'Góc nhìn ' . ( $idx + 1 ) ),
				);
			}
		}
	}

	$image_url = '';
	$thumb_url = get_the_post_thumbnail_url( $post_id, 'full' );
	if ( is_string( $thumb_url ) && '' !== $thumb_url ) {
		$image_url = $thumb_url;
		$already   = array_filter( $gallery, static fn ( array $g ): bool => $g['src'] === $thumb_url );
		if ( empty( $already ) ) {
			array_unshift(
				$gallery,
				array(
					'id'    => (int) get_post_thumbnail_id( $post_id ),
					'src'   => $thumb_url,
					'label' => 'Tổng thể',
				)
			);
		}
	} elseif ( ! empty( $gallery[0]['src'] ) ) {
		$image_url = $gallery[0]['src'];
	}

	if ( '' === $image_url ) {
		$image_url = get_template_directory_uri() . '/assets/images/plates/plate-01-vuon-xanh.png';
	}

	$tags = array_values(
		array_filter(
			array_map( 'trim', explode( ',', $tags_raw ) )
		)
	);

	$feature_lines = array_values(
		array_filter(
			array_map( 'trim', preg_split( '/\r\n|\r|\n/', $feat_raw ) )
		)
	);
	$ingredients   = array_map( 'tad_map_feature_to_ingredient', $feature_lines );

	$specs = array();
	for ( $s = 1; $s <= 3; $s++ ) {
		$val = tad_decode_text( trim( (string) get_post_meta( $post_id, "_tad_spec_{$s}", true ) ) );
		$lbl = tad_decode_text( trim( (string) get_post_meta( $post_id, "_tad_spec_{$s}_label", true ) ) );
		if ( '' !== $val ) {
			$specs[] = array(
				'label' => '' !== $lbl ? $lbl : "Thông số {$s}",
				'value' => $val,
			);
		}
	}

	$youtube_ids = function_exists( 'tad_pm_get_youtube_ids' ) ? tad_pm_get_youtube_ids( $post_id ) : array();

	$desc = has_excerpt( $post_id ) ? get_the_excerpt( $post ) : wp_strip_all_tags( $post->post_content );
	$desc = tad_decode_text( trim( preg_replace( '/\s+/', ' ', $desc ) ) );

	return array(
		'id'           => $post_id,
		'slug'         => $post->post_name,
		'name'         => tad_decode_text( get_the_title( $post ) ),
		'category'     => $category_label,
		'catSlug'      => $cat_slug,
		'catName'      => $cat_name,
		'price'        => $price,
		'priceDisplay' => $price_display,
		'unit'         => $price_unit,
		'time'         => '' !== $time ? $time : '10–15 phút',
		'calories'     => '' !== $calories ? $calories : '320 kcal',
		'serving'      => $serving,
		'location'     => $location,
		'image'        => $image_url,
		'description'  => $desc,
		'tags'         => $tags,
		'ingredients'  => $ingredients,
		'specs'        => $specs,
		'gallery'      => $gallery,
		'youtubeIds'   => $youtube_ids,
		'url'          => get_permalink( $post ),
	);
}

/**
 * Fetch all published `tad_product` items ordered by menu_order then date.
 */
function tad_get_all_dishes(): array {
	$posts = get_posts(
		array(
			'post_type'      => 'tad_product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'ASC',
			),
		)
	);

	$dishes = array();
	foreach ( $posts as $post ) {
		if ( $post instanceof WP_Post ) {
			$dishes[] = tad_get_dish_data( $post );
		}
	}

	return $dishes;
}

/**
 * Render an order / catering inquiry form reused across templates.
 */
function tad_render_order_form( array $args = array() ): void {
	$defaults = array(
		'form_id'        => 'quick-order-form',
		'feedback_id'    => 'quick-order-feedback',
		'order_type'     => 'dish_order',
		'show_type_pick' => false,
		'dish_id'        => 0,
		'dish_name'      => '',
		'dish_label'     => 'Món đã chọn',
		'dish_readonly'  => true,
		'submit_label'   => 'Gửi đơn đặt hàng',
		'quantity_label' => 'Số phần',
		'note_placeholder' => 'Ghi chú sốt riêng, không hành, giao giờ trưa...',
	);
	$opts = wp_parse_args( $args, $defaults );
	?>
	<form class="tad-form<?php echo 'quick-order-form' === $opts['form_id'] ? ' quick-order-form' : ''; ?>" id="<?php echo esc_attr( $opts['form_id'] ); ?>" novalidate>
		<input type="hidden" name="dish_id" value="<?php echo esc_attr( (string) $opts['dish_id'] ); ?>" />
		<?php if ( ! $opts['show_type_pick'] ) : ?>
			<input type="hidden" name="order_type" value="<?php echo esc_attr( $opts['order_type'] ); ?>" />
		<?php endif; ?>

		<?php if ( $opts['show_type_pick'] ) : ?>
			<div class="tad-field">
				<label for="<?php echo esc_attr( $opts['form_id'] ); ?>-type">Nhu cầu đặt</label>
				<select id="<?php echo esc_attr( $opts['form_id'] ); ?>-type" name="order_type">
					<option value="catering_inquiry" <?php selected( $opts['order_type'], 'catering_inquiry' ); ?>>Đặt tiệc / Hội họp / Liên hoan (đặt trước 24h)</option>
					<option value="dish_order" <?php selected( $opts['order_type'], 'dish_order' ); ?>>Đặt món lẻ giao nhanh Đà Nẵng</option>
				</select>
			</div>
		<?php endif; ?>

		<?php if ( ! $opts['dish_readonly'] ) : ?>
			<div class="tad-field">
				<label for="<?php echo esc_attr( $opts['form_id'] ); ?>-dish"><?php echo esc_html( $opts['dish_label'] ); ?></label>
				<input
					type="text"
					id="<?php echo esc_attr( $opts['form_id'] ); ?>-dish"
					name="dish_name"
					value="<?php echo esc_attr( $opts['dish_name'] ); ?>"
					placeholder="VD: Set tiệc 20 phần Salad Cá Hồi &amp; Ức Gà"
					required
				/>
			</div>
		<?php else : ?>
			<input type="hidden" name="dish_name" value="<?php echo esc_attr( $opts['dish_name'] ); ?>" />
		<?php endif; ?>

		<div class="tad-form-row">
			<div class="tad-field">
				<label for="<?php echo esc_attr( $opts['form_id'] ); ?>-name">Họ tên của bạn *</label>
				<input
					type="text"
					id="<?php echo esc_attr( $opts['form_id'] ); ?>-name"
					name="customer_name"
					placeholder="Nguyễn Minh Anh"
					required
				/>
			</div>
			<div class="tad-field">
				<label for="<?php echo esc_attr( $opts['form_id'] ); ?>-phone">Số điện thoại / Zalo *</label>
				<input
					type="tel"
					id="<?php echo esc_attr( $opts['form_id'] ); ?>-phone"
					name="customer_phone"
					placeholder="0916 xxx xxx"
					required
				/>
			</div>
		</div>

		<div class="tad-form-row">
			<div class="tad-field tad-field-wide">
				<label for="<?php echo esc_attr( $opts['form_id'] ); ?>-address">Địa chỉ giao tại Đà Nẵng *</label>
				<input
					type="text"
					id="<?php echo esc_attr( $opts['form_id'] ); ?>-address"
					name="customer_address"
					placeholder="Số nhà, đường, phường/quận..."
					required
				/>
			</div>
			<div class="tad-field tad-field-qty">
				<label for="<?php echo esc_attr( $opts['form_id'] ); ?>-qty"><?php echo esc_html( $opts['quantity_label'] ); ?></label>
				<input
					type="number"
					id="<?php echo esc_attr( $opts['form_id'] ); ?>-qty"
					name="quantity"
					min="1"
					max="500"
					value="1"
					required
				/>
			</div>
		</div>

		<div class="tad-field">
			<label for="<?php echo esc_attr( $opts['form_id'] ); ?>-note">Ghi chú thêm</label>
			<textarea
				id="<?php echo esc_attr( $opts['form_id'] ); ?>-note"
				name="note"
				rows="2"
				placeholder="<?php echo esc_attr( $opts['note_placeholder'] ); ?>"
			></textarea>
		</div>

		<div class="tad-form-actions">
			<button type="submit" class="order-button order-submit-btn">
				<?php echo esc_html( $opts['submit_label'] ); ?>
			</button>
		</div>

		<div class="order-feedback" id="<?php echo esc_attr( $opts['feedback_id'] ); ?>" hidden aria-live="polite"></div>
	</form>
	<?php
}

/**
 * Render a single blog post card inside .blog-grid.
 */
function tad_render_blog_card( WP_Post $post ): void {
	$categories = get_the_category( $post->ID );
	$cat_name   = ! empty( $categories ) ? tad_decode_text( $categories[0]->name ) : 'Góc dinh dưỡng';
	$thumb_url  = get_the_post_thumbnail_url( $post->ID, 'tad-blog-card' );
	if ( ! is_string( $thumb_url ) || '' === $thumb_url ) {
		$thumb_url = get_template_directory_uri() . '/assets/images/blog/blog-01.jpg';
	}
	?>
	<article class="blog-card">
		<a class="blog-card-media" href="<?php echo esc_url( get_permalink( $post ) ); ?>">
			<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( tad_decode_text( get_the_title( $post ) ) ); ?>" />
		</a>
		<div class="blog-card-body">
			<div class="blog-card-meta">
				<span class="blog-card-cat"><?php echo esc_html( $cat_name ); ?></span>
				<time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>"><?php echo esc_html( get_the_date( 'd/m/Y', $post ) ); ?></time>
			</div>
			<h3 class="blog-card-title">
				<a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( tad_decode_text( get_the_title( $post ) ) ); ?></a>
			</h3>
			<p class="blog-card-excerpt"><?php echo esc_html( tad_decode_text( wp_strip_all_tags( get_the_excerpt( $post ) ) ) ); ?></p>
			<a class="blog-card-link" href="<?php echo esc_url( get_permalink( $post ) ); ?>">Đọc bài viết →</a>
		</div>
	</article>
	<?php
}

/**
 * Render the 4 TAD Salad core commitments grid.
 */
function tad_render_commitments_grid(): void {
	$pillars = array(
		array(
			'num'   => '01',
			'title' => 'Rau Thủy Canh & Hữu Cơ Trong Ngày',
			'desc'  => 'Thu hoạch buổi sáng, sơ chế bằng nước kiềm sạch và làm lạnh tiêu chuẩn để giữ trọn độ giòn ngọt tự nhiên.',
		),
		array(
			'num'   => '02',
			'title' => 'Sốt Trộn Thủ Công Ít Béo',
			'desc'  => 'Công thức sốt cam vàng, mè rang, bơ chanh và chanh dây pha chế mỗi ngày — không chất bảo quản, cân bằng calo.',
		),
		array(
			'num'   => '03',
			'title' => 'Định Lượng Macro & Calo Rõ Ràng',
			'desc'  => 'Mỗi phần Salad & Eat Clean đều tính chuẩn năng lượng 280–460 kcal, phù hợp mục tiêu giảm cân hoặc tăng cơ.',
		),
		array(
			'num'   => '04',
			'title' => 'Giao Nhanh An Thượng & Đặt Tiệc 24h',
			'desc'  => 'Đóng hộp kraft thân thiện môi trường, tách riêng nước sốt. Nhận set tiệc công ty & gia đình đặt trước 24 giờ.',
		),
	);
	?>
	<div class="commitments-grid">
		<?php foreach ( $pillars as $item ) : ?>
			<article class="commitment-card">
				<span class="commitment-num"><?php echo esc_html( $item['num'] ); ?></span>
				<h3><?php echo esc_html( $item['title'] ); ?></h3>
				<p><?php echo esc_html( $item['desc'] ); ?></p>
			</article>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Render the Đà Nẵng Catering & Fast Delivery banner.
 */
function tad_render_catering_banner(): void {
	$info      = tad_get_site_info();
	$image_url = get_template_directory_uri() . '/assets/images/catering-salad.jpg';
	?>
	<div class="catering-banner">
		<div class="catering-media">
			<img src="<?php echo esc_url( $image_url ); ?>" alt="Đặt tiệc Salad Eat Clean TAD Salad Đà Nẵng" />
		</div>
		<div class="catering-copy">
			<div class="eyebrow">Tiệc Tươi Xanh · Đà Nẵng</div>
			<h2>Đặt Tiệc Salad, Hội Họp &amp; Giao Nhanh Tận Nơi</h2>
			<p>TAD Salad phục vụ bữa trưa văn phòng, tea-break, tiệc liên hoan và thực đơn Eat Clean theo tuần tại Đà Nẵng. Đặt tiệc trước 24 giờ để bếp chuẩn bị nguyên liệu tươi ngon nhất.</p>
			<ul class="catering-highlights">
				<li><strong>Bếp An Thượng:</strong> <?php echo esc_html( $info['address'] ); ?></li>
				<li><strong>Hotline &amp; Zalo:</strong> <?php echo esc_html( $info['hotline'] ); ?> · Zalo <?php echo esc_html( $info['zalo'] ); ?></li>
			</ul>
			<div class="catering-actions">
				<a class="order-button" href="<?php echo esc_url( $info['contactUrl'] . '#dat-tiec' ); ?>">Đặt tiệc trước 24h</a>
				<a class="secondary-button" href="tel:<?php echo esc_attr( $info['hotlineRaw'] ); ?>">Gọi <?php echo esc_html( $info['hotline'] ); ?></a>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Fallback menu items when primary nav menu is not yet assigned.
 */
function tad_render_fallback_nav(): void {
	$info = tad_get_site_info();
	?>
	<ul class="drawer-menu">
		<li><a href="<?php echo esc_url( $info['homeUrl'] ); ?>">Trang chủ — Bàn xoay Thực đơn</a></li>
		<li><a href="<?php echo esc_url( $info['menuUrl'] ); ?>">Thực đơn Salad &amp; Eat Clean</a></li>
		<li><a href="<?php echo esc_url( $info['aboutUrl'] ); ?>">Giới thiệu TAD Salad</a></li>
		<li><a href="<?php echo esc_url( $info['blogUrl'] ); ?>">Góc Dinh Dưỡng &amp; Công Thức</a></li>
		<li><a href="<?php echo esc_url( $info['contactUrl'] ); ?>">Liên hệ &amp; Đặt tiệc 24h</a></li>
	</ul>
	<?php
}

/**
 * Shared blog archive loop used by home.php, archive.php, and index.php.
 */
function tad_render_blog_archive( string $eyebrow, string $title, string $lead ): void {
	$info       = tad_get_site_info();
	$categories = get_categories(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => true,
		)
	);
	$current_cat = is_category() ? (int) get_queried_object_id() : 0;
	?>
	<main class="inner-main">
		<section class="page-hero">
			<div class="eyebrow"><?php echo esc_html( $eyebrow ); ?></div>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p class="page-lead"><?php echo esc_html( $lead ); ?></p>
		</section>

		<section class="blog-archive-section" aria-label="Danh sách bài viết">
			<?php if ( ! empty( $categories ) ) : ?>
				<div class="menu-filters" aria-label="Chuyên mục bài viết">
					<a class="filter-pill<?php echo 0 === $current_cat ? ' is-active' : ''; ?>" href="<?php echo esc_url( $info['blogUrl'] ); ?>">Tất cả bài viết</a>
					<?php foreach ( $categories as $cat ) : ?>
						<?php if ( 'uncategorized' === $cat->slug && 0 === (int) $cat->count ) { continue; } ?>
						<a class="filter-pill<?php echo $current_cat === (int) $cat->term_id ? ' is-active' : ''; ?>" href="<?php echo esc_url( get_category_link( $cat ) ); ?>">
							<?php echo esc_html( $cat->name ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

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

				<nav class="pagination" aria-label="Phân trang bài viết">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'prev_text' => '← Trước',
								'next_text' => 'Tiếp →',
							)
						)
					);
					?>
				</nav>
			<?php else : ?>
				<div class="empty-state">
					<p>Chưa có bài viết nào trong chuyên mục này.</p>
					<a class="order-button" href="<?php echo esc_url( $info['homeUrl'] ); ?>">Quay lại trang chủ</a>
				</div>
			<?php endif; ?>
		</section>
	</main>
	<?php
}
