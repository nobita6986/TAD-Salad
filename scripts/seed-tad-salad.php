<?php
/**
 * Idempotent WordPress content seeder for TAD Salad — Detox Delish Express.
 *
 * Run via WP-CLI:
 *   php wp-cli.phar eval-file C:\CodeApp\TAD-Salad\scripts\seed-tad-salad.php
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	fwrite( STDERR, "Must be run via WP-CLI (wp eval-file).\n" );
	exit( 1 );
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$theme_dir  = get_template_directory();
$images_dir = $theme_dir . '/assets/images';

/**
 * Import an image file into WP Media Library idempotently without modifying the source file.
 */
function tad_seed_import_image( string $file_path, string $title, string $seed_key ): int {
	if ( ! file_exists( $file_path ) ) {
		WP_CLI::warning( "Missing image file: {$file_path}" );
		return 0;
	}

	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'meta_key'       => '_tad_seed_key',
			'meta_value'     => $seed_key,
			'fields'         => 'ids',
		)
	);

	if ( ! empty( $existing ) ) {
		$att_id   = (int) $existing[0];
		$attached = get_attached_file( $att_id );
		if ( is_string( $attached ) && file_exists( $attached ) ) {
			return $att_id;
		}
	}

	$filename = basename( $file_path );
	$contents = file_get_contents( $file_path );
	if ( false === $contents ) {
		WP_CLI::warning( "Failed to read file: {$file_path}" );
		return 0;
	}

	$upload = wp_upload_bits( $filename, null, $contents );
	if ( ! empty( $upload['error'] ) ) {
		WP_CLI::warning( "Upload error for {$filename}: {$upload['error']}" );
		return 0;
	}

	$filetype = wp_check_filetype( $upload['file'], null );
	$att_id   = wp_insert_attachment(
		array(
			'post_mime_type' => $filetype['type'] ?: 'image/png',
			'post_title'     => $title,
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$upload['file']
	);

	if ( is_wp_error( $att_id ) || ! $att_id ) {
		WP_CLI::warning( "Failed to insert attachment for {$filename}" );
		return 0;
	}

	$metadata = wp_generate_attachment_metadata( $att_id, $upload['file'] );
	wp_update_attachment_metadata( $att_id, $metadata );
	update_post_meta( $att_id, '_tad_seed_key', $seed_key );

	return (int) $att_id;
}

WP_CLI::log( '1. Importing brand logo & favicon...' );
$logo_id    = tad_seed_import_image( $images_dir . '/logo-tad.png', 'Logo TAD Salad', 'tad_logo_main' );
$favicon_id = tad_seed_import_image( $images_dir . '/favicon-tad.png', 'Favicon TAD Salad', 'tad_favicon_main' );

if ( $logo_id > 0 ) {
	set_theme_mod( 'custom_logo', $logo_id );
}
if ( $favicon_id > 0 ) {
	update_option( 'site_icon', $favicon_id );
}

update_option( 'blogname', 'TAD Salad — Detox Delish Express' );
update_option( 'blogdescription', 'Salad Giảm Cân & Eat Clean Đà Nẵng' );

WP_CLI::log( '2. Cleaning legacy tad_dish posts & seeding tad_product_cat + 24 tad_product items (Liên hệ pricing)...' );
$legacy_dishes = get_posts(
	array(
		'post_type'      => 'tad_dish',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $legacy_dishes as $legacy_id ) {
	wp_delete_post( (int) $legacy_id, true );
}
if ( taxonomy_exists( 'tad_dish_cat' ) ) {
	$legacy_terms = get_terms( array( 'taxonomy' => 'tad_dish_cat', 'hide_empty' => false, 'fields' => 'ids' ) );
	if ( ! is_wp_error( $legacy_terms ) ) {
		foreach ( $legacy_terms as $term_id ) {
			wp_delete_term( (int) $term_id, 'tad_dish_cat' );
		}
	}
}

$dish_cats = array(
	'salad-giam-can'    => array( 'Salad Giảm Cân', 'Salad ít calo, giàu chất xơ từ rau thủy canh và trái cây tươi.' ),
	'salad-hai-san'     => array( 'Salad Hải Sản', 'Hải sản tươi Đà Nẵng kết hợp sốt cam và bơ chanh thanh mát.' ),
	'salad-co-dien'     => array( 'Salad Cổ Điển', 'Những công thức Salad truyền thống được tinh chỉnh ít béo hơn.' ),
	'eat-clean-protein' => array( 'Eat Clean Protein', 'Thực đơn giàu đạm sạch hỗ trợ tập luyện và giữ dáng bền vững.' ),
);

$dish_cat_ids = array();
foreach ( $dish_cats as $slug => $meta ) {
	$term = term_exists( $slug, 'tad_product_cat' );
	if ( ! $term ) {
		$term = wp_insert_term(
			$meta[0],
			'tad_product_cat',
			array(
				'slug'        => $slug,
				'description' => $meta[1],
			)
		);
	}
	if ( ! is_wp_error( $term ) ) {
		$dish_cat_ids[ $slug ] = (int) ( is_array( $term ) ? $term['term_id'] : $term );
	}
}

$dishes_seed = array(
	array(
		'slug'          => 'salad-vuon-xanh',
		'title'         => 'Salad Vườn Xanh',
		'cat'           => 'salad-giam-can',
		'subtitle'      => 'Tươi mát & nhẹ nhàng',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (340g)',
		'time'          => '10–12 phút',
		'calories'      => '280 kcal',
		'serving'       => '1 phần (340g)',
		'plate'         => 'plates/plate-01-vuon-xanh.png',
		'lifestyle'     => 'blog/blog-01.jpg',
		'tags'          => 'Xà lách thủy canh, Bơ sáp, Hạt điều rang',
		'features'      => "Xà lách thủy canh & Rau mầm\nQuả bơ sáp Đắk Lắk\nCà chua bi hữu cơ\nHạt điều & Óc chó rang\nSốt dầu giấm thủ công ít béo",
		'description'   => 'Xà lách thủy canh giòn mát hòa quyện cùng bơ sáp béo dịu, cà chua bi hữu cơ và hạt điều rang bùi. Phù hợp cho bữa trưa nhẹ bụng và thanh lọc cơ thể.',
	),
	array(
		'slug'          => 'salad-bo-hat-rang',
		'title'         => 'Salad Bơ Hạt Rang',
		'cat'           => 'salad-giam-can',
		'subtitle'      => 'Béo dịu & giàu chất xơ',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (350g)',
		'time'          => '10–15 phút',
		'calories'      => '330 kcal',
		'serving'       => '1 phần (350g)',
		'plate'         => 'plates/plate-02-bo-hat-rang.png',
		'lifestyle'     => 'blog/blog-02.jpg',
		'tags'          => 'Quả bơ, Hạt rang, Sốt chanh vàng',
		'features'      => "Quả bơ sáp Đắk Lắk\nHạt điều & Óc chó rang giòn\nXà lách & Rau mầm tươi\nChanh vàng hữu cơ ép lạnh",
		'description'   => 'Chất béo tốt từ bơ sáp Đắk Lắk kết hợp cùng óc chó, hạt bí rang giòn và rau mầm tươi, đi kèm sốt chanh vàng dầu ô liu ép lạnh.',
	),
	array(
		'slug'          => 'salad-xoai-nhiet-doi',
		'title'         => 'Salad Xoài Nhiệt Đới',
		'cat'           => 'salad-giam-can',
		'subtitle'      => 'Chua ngọt thanh mát',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (350g)',
		'time'          => '10–15 phút',
		'calories'      => '295 kcal',
		'serving'       => '1 phần (350g)',
		'plate'         => 'plates/plate-03-xoai-nhiet-doi.png',
		'lifestyle'     => 'blog/blog-03.jpg',
		'tags'          => 'Xoài chín, Bơ tươi, Rau mầm',
		'features'      => "Xoài chín ngọt tự nhiên\nQuả bơ sáp cắt khối\nXà lách & Rau mầm giòn\nHạt điều & Óc chó rang bùi",
		'description'   => 'Hương vị nhiệt đới rực rỡ từ xoài chín ngọt dịu, bơ sáp cắt khối và rau xà lách giòn tan, rắc thêm hạt rang cho cảm giác no lâu.',
	),
	array(
		'slug'          => 'salad-mua-he-detox',
		'title'         => 'Salad Mùa Hè Detox',
		'cat'           => 'salad-giam-can',
		'subtitle'      => 'Thanh lọc & giải nhiệt',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (360g)',
		'time'          => '10–12 phút',
		'calories'      => '265 kcal',
		'serving'       => '1 phần (360g)',
		'plate'         => 'plates/plate-04-mua-he-detox.png',
		'lifestyle'     => 'blog/blog-04.jpg',
		'tags'          => 'Cam vàng, Cà chua bi, Sốt chanh',
		'features'      => "Tép cam vàng giàu Vitamin C\nXà lách thủy canh tươi\nCà chua bi hữu cơ\nChanh vàng hữu cơ giải nhiệt",
		'description'   => 'Tép cam vàng mọng nước giàu vitamin C cùng rau xanh hữu cơ và cà chua bi ngọt thanh, giúp đánh thức vị giác trong những ngày nắng Đà Nẵng.',
	),
	array(
		'slug'          => 'salad-ca-hoi-ap-chao',
		'title'         => 'Salad Cá Hồi Áp Chảo Măng Tây',
		'cat'           => 'salad-hai-san',
		'subtitle'      => 'Omega-3 & giàu đạm',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (380g)',
		'time'          => '15–20 phút',
		'calories'      => '410 kcal',
		'serving'       => '1 phần (380g)',
		'plate'         => 'plates/plate-05-ca-hoi-ap-chao.png',
		'lifestyle'     => 'blog/blog-05.jpg',
		'tags'          => 'Cá hồi Na Uy, Măng tây, Bơ chanh',
		'features'      => "Cá hồi Na Uy áp chảo\nMăng tây xanh giòn ngọt\nSốt bơ chanh thanh nhẹ\nChanh vàng hữu cơ tươi",
		'description'   => 'Phi lê cá hồi Na Uy áp chảo vừa chín tới giữ nguyên độ mềm mọng, dùng kèm măng tây xanh giòn ngọt và sốt bơ chanh thanh nhẹ.',
	),
	array(
		'slug'          => 'salad-tom-hap-bo-chanh',
		'title'         => 'Salad Tôm Hấp Bơ Chanh',
		'cat'           => 'salad-hai-san',
		'subtitle'      => 'Thanh đạm & giòn ngọt',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (360g)',
		'time'          => '12–15 phút',
		'calories'      => '340 kcal',
		'serving'       => '1 phần (360g)',
		'plate'         => 'plates/plate-06-tom-hap-bo-chanh.png',
		'lifestyle'     => 'blog/blog-06.jpg',
		'tags'          => 'Tôm sú tươi, Bơ sáp, Chanh vàng',
		'features'      => "Tôm sú tươi hấp giữ vị ngọt biển\nQuả bơ sáp béo dịu\nChanh vàng hữu cơ thơm dịu\nXà lách & Rau mầm giòn\nCà chua bi hữu cơ",
		'description'   => 'Tôm sú hấp sả giữ vị ngọt tự nhiên của biển, phối cùng bơ sáp, cà chua bi và rau xanh giòn rụm — ít béo nhưng giàu protein chất lượng cao.',
	),
	array(
		'slug'          => 'salad-thit-cua-trung',
		'title'         => 'Salad Thịt Cua & Trứng Chần',
		'cat'           => 'salad-hai-san',
		'subtitle'      => 'Hải sản tươi Đà Nẵng',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (360g)',
		'time'          => '15–18 phút',
		'calories'      => '365 kcal',
		'serving'       => '1 phần (360g)',
		'plate'         => 'plates/plate-07-thit-cua-trung.png',
		'lifestyle'     => 'blog/blog-07.jpg',
		'tags'          => 'Thịt cua biển, Rau thơm, Cà chua bi',
		'features'      => "Thịt cua biển Đà Nẵng xé tơi\nXà lách & Rau mầm thủy canh\nRau thơm vườn tươi mát\nCà chua bi hữu cơ\nChanh vàng hữu cơ",
		'description'   => 'Thịt cua biển xé tơi ngọt dịu kết hợp cùng trứng gà chần béo ngậy và rau thơm vườn, mang đến bữa ăn đủ chất mà vẫn nhẹ nhàng.',
	),
	array(
		'slug'          => 'salad-muc-sot-cam',
		'title'         => 'Salad Mực Tươi Sốt Cam',
		'cat'           => 'salad-hai-san',
		'subtitle'      => 'Giòn sần sật & thơm dịu',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (350g)',
		'time'          => '15–18 phút',
		'calories'      => '325 kcal',
		'serving'       => '1 phần (350g)',
		'plate'         => 'plates/plate-08-muc-sot-cam.png',
		'lifestyle'     => 'blog/blog-08.jpg',
		'tags'          => 'Mực ống tươi, Cam vàng, Sả chanh',
		'features'      => "Mực ống tươi chần giòn\nCam vàng tươi ép sốt\nSả chanh tươi khử mùi\nXà lách & Rau mầm\nRau thơm vườn",
		'description'   => 'Mực ống tươi chần nhanh với sả thơm để giữ độ giòn sần sật, trộn cùng rau mầm và sốt cam tươi chua ngọt thanh khiết.',
	),
	array(
		'slug'          => 'salad-olivier',
		'title'         => 'Salad Olivier Truyền Thống',
		'cat'           => 'salad-co-dien',
		'subtitle'      => 'Công thức Nga tinh chỉnh',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (350g)',
		'time'          => '12–15 phút',
		'calories'      => '390 kcal',
		'serving'       => '1 phần (350g)',
		'plate'         => 'plates/plate-09-olivier.png',
		'lifestyle'     => 'blog/blog-01.jpg',
		'tags'          => 'Khoai tây baby, Đồ chua, Tiêu đen',
		'features'      => "Khoai tây baby hấp chín mềm\nCủ quả ngâm chua giòn\nỨc gà xé ít béo\nTiêu đen Phú Quốc thơm nồng",
		'description'   => 'Phiên bản nhẹ calo của món Salad Nga kinh điển với khoai tây baby hấp, ức gà xé, dưa chuột bao tử ngâm chua và sốt sữa chua Hy Lạp.',
	),
	array(
		'slug'          => 'salad-vinegret-cu-den',
		'title'         => 'Salad Vinegret Củ Dền Detox',
		'cat'           => 'salad-co-dien',
		'subtitle'      => 'Hỗ trợ tiêu hóa & đẹp da',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (350g)',
		'time'          => '12–15 phút',
		'calories'      => '290 kcal',
		'serving'       => '1 phần (350g)',
		'plate'         => 'plates/plate-10-vinegret-cu-den.png',
		'lifestyle'     => 'blog/blog-07.jpg',
		'tags'          => 'Củ dền đỏ, Khoai tây, Rau thơm',
		'features'      => "Củ dền đỏ Đà Lạt giàu chất chống oxy hóa\nKhoai tây baby hấp dẻo\nDưa chua giòn dịu\nRau thơm vườn thanh mát",
		'description'   => 'Củ dền đỏ Đà Lạt hấp chín mềm giữ trọn sắc đỏ tự nhiên cùng khoai tây, dưa chua và dầu hướng dương ép lạnh giàu chất chống oxy hóa.',
	),
	array(
		'slug'          => 'salad-uc-ga-mat-ong',
		'title'         => 'Salad Ức Gà Nướng Mật Ong',
		'cat'           => 'eat-clean-protein',
		'subtitle'      => 'Tăng cơ & siết mỡ',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (390g)',
		'time'          => '15–18 phút',
		'calories'      => '420 kcal',
		'serving'       => '1 phần (390g)',
		'plate'         => 'plates/plate-11-uc-ga-mat-ong.png',
		'lifestyle'     => 'blog/blog-06.jpg',
		'tags'          => 'Ức gà mềm, Mật ong, Gạo lứt',
		'features'      => "Ức gà nướng chậm giữ ẩm mềm\nMật ong nguyên chất dịu ngọt\nGạo lứt dẻo no lâu\nXà lách & Rau xanh hữu cơ",
		'description'   => 'Ức gà ướp mật ong nguyên chất và thảo mộc nướng chậm giữ độ ẩm mềm, ăn kèm gạo lứt dẻo và rau xanh giúp no lâu cho người tập gym.',
	),
	array(
		'slug'          => 'salad-ca-hoi-sot-cam',
		'title'         => 'Salad Cá Hồi Sốt Cam Ngũ Vị',
		'cat'           => 'eat-clean-protein',
		'subtitle'      => 'Thượng hạng & cân bằng',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (390g)',
		'time'          => '18–20 phút',
		'calories'      => '445 kcal',
		'serving'       => '1 phần (390g)',
		'plate'         => 'plates/plate-12-ca-hoi-sot-cam.png',
		'lifestyle'     => 'blog/blog-08.jpg',
		'tags'          => 'Cá hồi Na Uy, Cam tươi, Măng tây',
		'features'      => "Cá hồi Na Uy phi lê áp chảo\nCam vàng tươi ép sốt ngũ vị\nMăng tây xanh nướng giòn\nRau thơm vườn Đà Nẵng",
		'description'   => 'Sự kết hợp cao cấp giữa cá hồi Na Uy áp chảo, sốt cam vàng thanh dịu, măng tây nướng và rau thơm vườn cho bữa tối trọn vẹn dinh dưỡng.',
	),
	array(
		'slug'          => 'salad-tashkent',
		'title'         => 'Salad Tashkent Thịt Bò & Củ Cải',
		'cat'           => 'salad-co-dien',
		'subtitle'      => 'Truyền thống & thanh mát',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (360g)',
		'time'          => '15–18 phút',
		'calories'      => '360 kcal',
		'serving'       => '1 phần (360g)',
		'plate'         => 'plates/plate-13-tashkent.png',
		'lifestyle'     => 'plates-life/life-13-tashkent.jpg',
		'tags'          => 'Thăn bò mềm, Củ cải xanh, Hành phi',
		'features'      => "Thăn bò áp chảo xé mềm ít mỡ\nCủ cải xanh bào sợi giòn ngọt\nHạt lựu đỏ & Rau thơm tươi\nSốt sữa chua Hy Lạp thanh nhẹ",
		'description'   => 'Đặc sản Salad Tashkent tinh chỉnh nhẹ calo với củ cải xanh giòn thanh, thăn bò mềm, hành phi vàng ruộm và sốt sữa chua Hy Lạp dịu nhẹ.',
	),
	array(
		'slug'          => 'salad-mimosa',
		'title'         => 'Salad Mimosa Cá Biển & Trứng',
		'cat'           => 'salad-co-dien',
		'subtitle'      => 'Mềm mịn & giàu dưỡng chất',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (350g)',
		'time'          => '12–15 phút',
		'calories'      => '355 kcal',
		'serving'       => '1 phần (350g)',
		'plate'         => 'plates/plate-14-mimosa.png',
		'lifestyle'     => 'plates-life/life-14-mimosa.jpg',
		'tags'          => 'Cá biển hấp, Trứng gà, Thì là tươi',
		'features'      => "Cá biển hấp tách xương ngọt tự nhiên\nKhoai tây baby hấp mềm\nLòng đỏ trứng bào mịn như hoa Mimosa\nRau thì là vườn thơm dịu",
		'description'   => 'Nhiều tầng cá biển hấp, khoai tây baby, cà rốt ngọt và lớp lòng đỏ trứng vàng ươm như hoa Mimosa, béo nhẹ và dễ tiêu hóa.',
	),
	array(
		'slug'          => 'salad-shuba',
		'title'         => 'Salad Shuba Củ Dền & Cá Trích',
		'cat'           => 'salad-co-dien',
		'subtitle'      => 'Omega-3 & đẹp da',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (360g)',
		'time'          => '15–18 phút',
		'calories'      => '370 kcal',
		'serving'       => '1 phần (360g)',
		'plate'         => 'plates/plate-15-shuba.png',
		'lifestyle'     => 'plates-life/life-15-shuba.jpg',
		'tags'          => 'Củ dền đỏ, Cá trích Bắc Âu, Thì là',
		'features'      => "Củ dền đỏ Đà Lạt nướng giữ vị ngọt\nCá trích Bắc Âu giàu Omega-3\nKhoai tây baby & Rau mầm tươi\nRau thì là & Sốt sữa chua ít béo",
		'description'   => 'Món Salad Shuba kinh điển khoác áo mới lành mạnh với củ dền đỏ giàu chất chống oxy hóa, cá trích Bắc Âu và sốt sữa chua tươi thanh nhẹ.',
	),
	array(
		'slug'          => 'salad-bo-ap-chao',
		'title'         => 'Salad Bò Áp Chảo Tiêu Đen',
		'cat'           => 'eat-clean-protein',
		'subtitle'      => 'Đậm đà & giàu sắt',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (380g)',
		'time'          => '15–20 phút',
		'calories'      => '430 kcal',
		'serving'       => '1 phần (380g)',
		'plate'         => 'plates/plate-16-bo-ap-chao.png',
		'lifestyle'     => 'plates-life/life-16-bo-ap-chao.jpg',
		'tags'          => 'Thăn bò áp chảo, Tiêu đen, Rocket',
		'features'      => "Thăn bò áp chảo chín vừa mềm mọng\nTiêu đen Phú Quốc xay thô thơm nồng\nXà lách rocket & Cà chua bi nướng\nHạt thông rang & Sốt giấm Balsamic",
		'description'   => 'Thăn bò mềm áp chảo phủ tiêu đen Phú Quốc thơm nồng, kết hợp xà lách rocket, cà chua bi nướng và sốt giấm balsamic thanh đậm hài hòa.',
	),
	array(
		'slug'          => 'salad-uc-ga-sa-chanh',
		'title'         => 'Salad Ức Gà Sả Chanh Gạo Lứt',
		'cat'           => 'eat-clean-protein',
		'subtitle'      => 'Vị Việt & no lâu',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (400g)',
		'time'          => '15–18 phút',
		'calories'      => '415 kcal',
		'serving'       => '1 phần (400g)',
		'plate'         => 'plates/plate-17-uc-ga-sa-chanh.png',
		'lifestyle'     => 'plates-life/life-17-uc-ga-sa-chanh.jpg',
		'tags'          => 'Ức gà nướng sả, Gạo lứt, Chanh tươi',
		'features'      => "Ức gà ướp sả tươi nướng mềm không khô\nGạo lứt dẻo giàu chất xơ no lâu\nDưa leo & Củ quả ngâm chua giòn\nRau thơm vườn & Sốt gừng chanh",
		'description'   => 'Ức gà ướp sả chanh nướng thơm lừng, ăn kèm gạo lứt dẻo, dưa leo bào mỏng và đồ chua thanh nhẹ — chuẩn bữa trưa Eat Clean đậm chất Việt.',
	),
	array(
		'slug'          => 'salad-ca-thu-ngu-vi',
		'title'         => 'Salad Cá Thu Nướng Ngũ Vị',
		'cat'           => 'eat-clean-protein',
		'subtitle'      => 'Đạm biển sạch Đà Nẵng',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (380g)',
		'time'          => '16–20 phút',
		'calories'      => '405 kcal',
		'serving'       => '1 phần (380g)',
		'plate'         => 'plates/plate-18-ca-thu-ngu-vi.png',
		'lifestyle'     => 'plates-life/life-18-ca-thu-ngu-vi.jpg',
		'tags'          => 'Cá thu Đà Nẵng, Khoai lang mật, Đậu cove',
		'features'      => "Phi lê cá thu biển Đà Nẵng nướng ngũ vị\nKhoai lang mật nướng giàu tinh bột chậm\nĐậu cove xanh hấp giòn & Cà chua bi\nXà lách thủy canh & Mè rang thơm",
		'description'   => 'Cá thu tươi Đà Nẵng ướp ngũ vị nướng không dầu giữ trọn vị ngọt thịt, phối cùng khoai lang mật, đậu cove xanh và rau mầm thanh mát.',
	),
	array(
		'slug'          => 'salad-ca-ngu-dia-trung-hai',
		'title'         => 'Salad Cá Ngừ Địa Trung Hải',
		'cat'           => 'salad-hai-san',
		'subtitle'      => 'Chuẩn vị Nicoise & giàu đạm',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (370g)',
		'time'          => '12–15 phút',
		'calories'      => '365 kcal',
		'serving'       => '1 phần (370g)',
		'plate'         => 'plates/plate-19-ca-ngu.png',
		'lifestyle'     => 'plates-life/life-19-ca-ngu.jpg',
		'tags'          => 'Cá ngừ đại dương, Ô liu đen, Trứng lòng đào',
		'features'      => "Cá ngừ đại dương ngâm dầu ô liu\nTrứng gà luộc lòng đào béo dịu\nĐậu que xanh & Ô liu đen Địa Trung Hải\nCà chua bi & Sốt chanh tỏi thảo mộc",
		'description'   => 'Lấy cảm hứng từ Salad Nicoise vùng Địa Trung Hải với cá ngừ đại dương, trứng lòng đào, ô liu đen, đậu que và sốt chanh tỏi thơm nhẹ.',
	),
	array(
		'slug'          => 'salad-tom-sot-chanh-day',
		'title'         => 'Salad Tôm Nướng Sốt Chanh Dây',
		'cat'           => 'salad-hai-san',
		'subtitle'      => 'Chua ngọt & tươi giòn',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (360g)',
		'time'          => '14–16 phút',
		'calories'      => '335 kcal',
		'serving'       => '1 phần (360g)',
		'plate'         => 'plates/plate-20-tom-chanh-day.png',
		'lifestyle'     => 'plates-life/life-20-tom-chanh-day.jpg',
		'tags'          => 'Tôm sú nướng, Bơ sáp, Sốt chanh dây',
		'features'      => "Tôm sú nướng lửa vừa săn chắc\nQuả bơ sáp & Xoài chín cắt khối\nSốt chanh dây Đà Lạt chua ngọt tự nhiên\nXà lách & Rau mầm thủy canh",
		'description'   => 'Tôm sú nướng thơm nhẹ kết hợp bơ sáp, xoài chín ngọt dịu và sốt chanh dây Đà Lạt óng ánh — hương vị nhiệt đới tươi bùng nổ.',
	),
	array(
		'slug'          => 'salad-quinoa-luu-do',
		'title'         => 'Salad Quinoa & Lựu Đỏ Detox',
		'cat'           => 'salad-giam-can',
		'subtitle'      => 'Siêu hạt & thanh lọc',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (350g)',
		'time'          => '10–12 phút',
		'calories'      => '310 kcal',
		'serving'       => '1 phần (350g)',
		'plate'         => 'plates/plate-21-quinoa-luu-do.png',
		'lifestyle'     => 'plates-life/life-21-quinoa-luu-do.jpg',
		'tags'          => 'Hạt Quinoa, Lựu đỏ, Hạnh nhân',
		'features'      => "Hạt diêm mạch Quinoa ba màu hữu cơ\nHạt lựu đỏ mọng nước giàu chất chống oxy hóa\nCải bó xôi non & Dưa leo giòn mát\nHạnh nhân lát rang & Sốt mật ong chanh vàng",
		'description'   => 'Siêu hạt Quinoa hữu cơ giàu đạm thực vật hòa cùng lựu đỏ giòn ngọt, cải bó xôi non, hạnh nhân lát và sốt mật ong chanh vàng thanh khiết.',
	),
	array(
		'slug'          => 'salad-dau-hu-bap-cai-tim',
		'title'         => 'Salad Đậu Hũ Nướng & Bắp Cải Tím',
		'cat'           => 'salad-giam-can',
		'subtitle'      => 'Thuần chay & ít calo',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (360g)',
		'time'          => '12–15 phút',
		'calories'      => '285 kcal',
		'serving'       => '1 phần (360g)',
		'plate'         => 'plates/plate-22-dau-hu-bap-cai.png',
		'lifestyle'     => 'plates-life/life-22-dau-hu-bap-cai.jpg',
		'tags'          => 'Đậu hũ áp chảo, Bắp cải tím, Sốt mè rang',
		'features'      => "Đậu hũ non áp chảo vỏ mè vàng giòn\nBắp cải tím Đà Lạt thái sợi giòn ngọt\nĐậu nành Edamame Nhật giàu đạm thực vật\nSốt mè rang thủ công ít béo thơm bùi",
		'description'   => 'Lựa chọn thuần chay nhẹ bụng từ đậu hũ áp chảo phủ mè, bắp cải tím giòn rụm, đậu edamame và sốt mè rang thủ công béo bùi tự nhiên.',
	),
	array(
		'slug'          => 'salad-ca-hoi-xong-khoi',
		'title'         => 'Salad Cá Hồi Xông Khói & Kem Phô Mai',
		'cat'           => 'salad-hai-san',
		'subtitle'      => 'Mềm mượt & chuẩn vị Bắc Âu',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (370g)',
		'time'          => '10–12 phút',
		'calories'      => '385 kcal',
		'serving'       => '1 phần (370g)',
		'plate'         => 'plates/plate-23-ca-hoi-xong-khoi.png',
		'lifestyle'     => 'plates-life/life-23-ca-hoi-xong-khoi.jpg',
		'tags'          => 'Cá hồi xông khói, Kem phô mai, Quả bơ',
		'features'      => "Cá hồi Na Uy xông khói lạnh thái lát mỏng\nKem phô mai ít béo & Nụ bạch hoa capers\nQuả bơ sáp & Xà lách thủy canh\nRau thì là tươi & Chanh vàng hữu cơ",
		'description'   => 'Những lát cá hồi Na Uy xông khói mềm mượt kết hợp kem phô mai ít béo, nụ bạch hoa, bơ sáp và rau thì là tươi tạo nên hương vị Bắc Âu tinh tế.',
	),
	array(
		'slug'          => 'salad-bo-tao-xanh-detox',
		'title'         => 'Salad Bơ Táo Xanh & Cần Tây Detox',
		'cat'           => 'salad-giam-can',
		'subtitle'      => 'Giòn thanh & giữ dáng',
		'price_display' => 'Liên hệ',
		'price_unit'    => 'phần (350g)',
		'time'          => '10–12 phút',
		'calories'      => '275 kcal',
		'serving'       => '1 phần (350g)',
		'plate'         => 'plates/plate-24-bo-tao-xanh.png',
		'lifestyle'     => 'plates-life/life-24-bo-tao-xanh.jpg',
		'tags'          => 'Táo xanh giòn, Cần tây, Óc chó rang',
		'features'      => "Táo xanh Granny Smith giòn chua thanh\nCần tây hữu cơ thái lát hỗ trợ thanh lọc\nQuả bơ sáp & Hạt óc chó rang giòn\nCải bó xôi non & Sốt mật ong chanh vàng",
		'description'   => 'Công thức detox giòn mát từ táo xanh, cần tây hữu cơ, quả bơ sáp và hạt óc chó rang, phủ sốt mật ong chanh vàng nhẹ dịu cho vóc dáng thon gọn.',
	),
);

foreach ( $dishes_seed as $index => $dish ) {
	$existing  = get_page_by_path( $dish['slug'], OBJECT, 'tad_product' );
	$post_args = array(
		'post_type'    => 'tad_product',
		'post_status'  => 'publish',
		'post_name'    => $dish['slug'],
		'post_title'   => $dish['title'],
		'post_excerpt' => $dish['description'],
		'post_content' => '<p>' . esc_html( $dish['description'] ) . '</p><p>Mỗi phần được bếp TAD Salad — Detox Delish Express sơ chế mới trong ngày tại An Thượng, Đà Nẵng, tách riêng nước sốt để đảm bảo độ giòn tươi khi giao tận tay.</p>',
		'menu_order'   => $index + 1,
	);

	if ( $existing instanceof WP_Post ) {
		$post_args['ID'] = $existing->ID;
		$prod_id         = wp_update_post( $post_args );
	} else {
		$prod_id = wp_insert_post( $post_args );
	}

	if ( is_wp_error( $prod_id ) || ! $prod_id ) {
		continue;
	}

	if ( isset( $dish_cat_ids[ $dish['cat'] ] ) ) {
		wp_set_object_terms( $prod_id, array( $dish_cat_ids[ $dish['cat'] ] ), 'tad_product_cat' );
	}

	update_post_meta( $prod_id, '_tad_price_display', $dish['price_display'] );
	delete_post_meta( $prod_id, '_tad_price' );
	update_post_meta( $prod_id, '_tad_price_unit', $dish['price_unit'] );
	update_post_meta( $prod_id, '_tad_location', 'Đà Nẵng · An Thượng & Giao tận nơi' );
	update_post_meta( $prod_id, '_tad_button_text', 'Xem chi tiết món' );
	update_post_meta( $prod_id, '_tad_spec_1_label', 'Thời gian chuẩn bị' );
	update_post_meta( $prod_id, '_tad_spec_1', $dish['time'] );
	update_post_meta( $prod_id, '_tad_spec_2_label', 'Năng lượng' );
	update_post_meta( $prod_id, '_tad_spec_2', $dish['calories'] );
	update_post_meta( $prod_id, '_tad_spec_3_label', 'Khẩu phần' );
	update_post_meta( $prod_id, '_tad_spec_3', $dish['serving'] );
	update_post_meta( $prod_id, '_tad_subtitle', $dish['subtitle'] );
	update_post_meta( $prod_id, '_tad_tags', $dish['tags'] );
	update_post_meta( $prod_id, '_tad_features', $dish['features'] );

	$plate_att_id = tad_seed_import_image(
		$images_dir . '/' . $dish['plate'],
		$dish['title'],
		'tad_plate_' . $dish['slug']
	);
	$life_att_id = tad_seed_import_image(
		$images_dir . '/' . $dish['lifestyle'],
		$dish['title'] . ' — Ảnh thực tế',
		'tad_life_' . $dish['slug']
	);

	$gallery_meta = array();
	if ( $plate_att_id > 0 ) {
		set_post_thumbnail( $prod_id, $plate_att_id );
		$gallery_meta[] = array(
			'id'    => $plate_att_id,
			'url'   => (string) wp_get_attachment_url( $plate_att_id ),
			'label' => 'Đĩa trình bày TAD',
		);
	}
	if ( $life_att_id > 0 ) {
		$gallery_meta[] = array(
			'id'    => $life_att_id,
			'url'   => (string) wp_get_attachment_url( $life_att_id ),
			'label' => 'Góc nhìn thực tế',
		);
	}
	update_post_meta( $prod_id, '_tad_gallery', $gallery_meta );
}

WP_CLI::log( '3. Seeding blog categories & 8 rich Vietnamese nutrition articles...' );
$blog_cats = array(
	'cong-thuc-salad'       => 'Công thức Salad',
	'eat-clean-giam-can'    => 'Eat Clean & Giảm cân',
	'dinh-duong-tap-luyen'  => 'Dinh dưỡng & Tập luyện',
);

$blog_cat_ids = array();
foreach ( $blog_cats as $slug => $name ) {
	$term = term_exists( $slug, 'category' );
	if ( ! $term ) {
		$term = wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
	}
	if ( ! is_wp_error( $term ) ) {
		$blog_cat_ids[ $slug ] = (int) ( is_array( $term ) ? $term['term_id'] : $term );
	}
}

$blog_posts = array(
	array(
		'slug'    => 'bi-quyet-tron-salad-giam-can-khong-bi-ngan',
		'title'   => 'Bí Quyết Trộn Salad Giảm Cân Ngon Miệng Mà Không Bị Ngán',
		'cat'     => 'cong-thuc-salad',
		'image'   => 'blog/blog-01.jpg',
		'excerpt' => 'Cách phối hợp tỷ lệ rau giòn, chất béo tốt, đạm nạc và nước sốt ít calo để đĩa salad mỗi ngày đều hấp dẫn như món chính.',
		'content' => <<<HTML
<p>Nhiều người bắt đầu hành trình ăn salad để kiểm soát cân nặng nhưng chỉ sau vài ngày đã cảm thấy nhạt nhẽo, nhanh đói hoặc ngán ngẩm. Nguyên nhân thường không nằm ở bản thân món salad, mà ở cách chọn nền rau, cân bằng kết cấu và lựa chọn nước sốt.</p>
<h2>1. Kết hợp ít nhất 3 tầng kết cấu trong một tô salad</h2>
<p>Một phần salad đạt chuẩn nhà hàng luôn có sự giao thoa giữa độ giòn, độ mềm và độ bùi. Thay vì chỉ dùng một loại xà lách đơn điệu, bạn nên phối hợp xà lách lô lô xanh, xà lách romaine giòn ngọt và một nắm nhỏ rau mầm hoặc cải bó xôi non. Sự khác biệt về độ dày của lá giúp từng miếng ăn thú vị hơn hẳn.</p>
<p>Tiếp theo, hãy bổ sung một nhóm nguyên liệu mềm béo như quả bơ sáp cắt khối, trứng chần hoặc khoai lang nướng mật. Cuối cùng, một chút hạt điều rang, hạnh nhân lát hoặc hạt bí sẽ tạo điểm nhấn bùi thơm và kéo dài cảm giác no.</p>
<h2>2. Quy tắc vàng 50 – 25 – 25 cho bữa ăn Eat Clean</h2>
<ul>
<li><strong>50% rau củ đa màu sắc:</strong> Xà lách thủy canh, cà chua bi, dưa leo, ớt chuông hoặc củ dền hấp giúp cung cấp chất xơ hòa tan và vitamin tự nhiên.</li>
<li><strong>25% đạm sạch dễ tiêu:</strong> Ức gà nướng thảo mộc, cá hồi áp chảo, tôm sú hấp hoặc đậu gà giúp duy trì khối cơ khi giảm mỡ.</li>
<li><strong>25% tinh bột chậm &amp; chất béo tốt:</strong> Gạo lứt, hạt quinoa, khoai tây baby cùng dầu ô liu ép lạnh hoặc quả bơ.</li>
</ul>
<h2>3. Tách riêng nước sốt và trộn ngay trước khi ăn</h2>
<p>Đây là bí quyết giữ độ giòn tươi của bếp TAD Salad tại Đà Nẵng. Nếu trộn sốt quá sớm, muối và axit từ chanh sẽ làm rau bị xìu và ra nước chỉ sau 15 phút. Khi thưởng thức tại văn phòng hoặc đặt giao tận nơi, bạn chỉ nên rưới 2 thìa canh sốt ngay trước lúc ăn và đảo nhẹ từ dưới lên trên.</p>
<h2>4. Đổi vị mỗi tuần với sốt thủ công ít calo</h2>
<p>Thay vì lệ thuộc vào mayonnaise công nghiệp chứa nhiều chất béo bão hòa, hãy luân phiên giữa sốt cam vàng dịu ngọt, sốt mè rang thanh nhẹ, sốt chanh dây hoặc sốt dầu giấm tỏi thơm. Chỉ cần thay đổi nước sốt, cùng một nền rau xanh vẫn mang lại trải nghiệm vị giác hoàn toàn mới.</p>
HTML,
	),
	array(
		'slug'    => '5-cong-thuc-sot-salad-it-calo-de-lam-tai-nha',
		'title'   => '5 Công Thức Sốt Trộn Salad Ít Calo Thanh Mát Dễ Pha Tại Nhà',
		'cat'     => 'cong-thuc-salad',
		'image'   => 'blog/blog-02.jpg',
		'excerpt' => 'Nước sốt quyết định 70% hương vị của đĩa salad. Khám phá 5 loại sốt thủ công chỉ từ 45–80 kcal mỗi khẩu phần.',
		'content' => <<<HTML
<p>Một đĩa rau xanh chỉ khoảng 120 kcal có thể tăng vọt lên hơn 450 kcal nếu đi kèm 3 thìa sốt béo công nghiệp. Vì vậy, làm chủ công thức nước sốt ít calo chính là chìa khóa giúp bạn vừa ăn ngon vừa giữ vững mục tiêu vóc dáng.</p>
<h2>1. Sốt cam vàng mật ong thanh dịu (~55 kcal/khẩu phần)</h2>
<p>Vắt lấy 40ml nước cam tươi, thêm 1 thìa cà phê nước cốt chanh vàng, 1 thìa cà phê mật ong nguyên chất, 1 thìa cà phê dầu ô liu và một nhúm vỏ cam bào mịn. Lắc đều trong hũ thủy tinh cho đến khi hỗn hợp sánh nhẹ. Loại sốt này đặc biệt hợp với salad cá hồi, mực tươi và rau mầm.</p>
<h2>2. Sốt sữa chua Hy Lạp thảo mộc (~60 kcal/khẩu phần)</h2>
<p>Thay thế hoàn toàn mayonnaise bằng 3 thìa sữa chua Hy Lạp không đường trộn cùng 1 thìa nước cốt chanh, thì là băm nhỏ, tỏi nghiền và tiêu đen Phú Quốc. Vị chua béo dịu nhẹ giúp món salad Olivier hay salad ức gà trở nên thanh thoát mà vẫn đậm đà.</p>
<h2>3. Sốt mè rang kiểu Nhật giảm béo (~75 kcal/khẩu phần)</h2>
<p>Rang thơm 1 thìa mè trắng rồi giã dập nhẹ để dậy mùi dầu tự nhiên. Trộn cùng 1 thìa nước tương ít muối, 1 thìa giấm táo, nửa thìa cà phê dầu mè và 1 thìa nước ấm. Chỉ cần rưới một lượng vừa đủ, cả tô salad sẽ bùng hương thơm hấp dẫn.</p>
<h2>4. Sốt chanh dây gừng tươi giải nhiệt (~48 kcal/khẩu phần)</h2>
<p>Lọc lấy nước cốt từ 1 quả chanh dây chín, thêm vài giọt nước cốt gừng tươi, 1 thìa cà phê mật ong và một chút muối hồng. Vị chua thanh của chanh dây kết hợp hương ấm của gừng rất hợp cho những buổi trưa nắng nóng tại miền Trung.</p>
<h2>5. Sốt bơ chanh tỏi tươi (~70 kcal/khẩu phần)</h2>
<p>Xay nhuyễn 1/4 quả bơ sáp với 2 thìa nước lọc, 1 thìa nước cốt chanh vàng, nửa tép tỏi và chút rau mùi. Sốt có độ sánh mịn tự nhiên, giàu axit béo không bão hòa đơn giúp cơ thể hấp thu tốt các vitamin tan trong dầu như A, D, E, K từ rau xanh.</p>
HTML,
	),
	array(
		'slug'    => 'eat-clean-7-ngay-cho-dan-van-phong-da-nang',
		'title'   => 'Gợi Ý Thực Đơn Eat Clean 7 Ngày Cho Dân Văn Phòng Bận Rộn',
		'cat'     => 'eat-clean-giam-can',
		'image'   => 'blog/blog-03.jpg',
		'excerpt' => 'Lịch trình bữa trưa gọn nhẹ từ Thứ Hai đến Chủ Nhật giúp giảm cảm giác buồn ngủ sau ăn và cải thiện vòng eo bền vững.',
		'content' => <<<HTML
<p>Dân văn phòng thường đối mặt với hai trở ngại lớn khi muốn ăn lành mạnh: thời gian nghỉ trưa ngắn và thói quen gọi cơm phần nhiều dầu mỡ. Điều này dẫn tới tình trạng nặng bụng, buồn ngủ đầu giờ chiều và tích mỡ vùng bụng. Một lộ trình Eat Clean linh hoạt xoay quanh các món salad giàu đạm sẽ giải quyết triệt để vấn đề này.</p>
<h2>Nguyên tắc xây dựng thực đơn trưa văn phòng</h2>
<p>Bữa trưa lý tưởng cho người làm việc trí óc cần dao động khoảng 350–450 kcal, đủ tinh bột hấp thu chậm để não bộ tỉnh táo nhưng không gây tăng vọt đường huyết. Bạn nên ưu tiên các món kết hợp giữa rau tươi, đạm nạc và một lượng nhỏ chất béo lành mạnh.</p>
<h2>Lịch gợi ý 7 ngày không trùng vị</h2>
<ul>
<li><strong>Thứ Hai:</strong> Salad Ức Gà Nướng Mật Ong &amp; Gạo Lứt (420 kcal) — nạp năng lượng khởi đầu tuần mới.</li>
<li><strong>Thứ Ba:</strong> Salad Tôm Hấp Bơ Chanh (340 kcal) — nhẹ bụng, giàu kẽm và vitamin E.</li>
<li><strong>Thứ Tư:</strong> Salad Cá Hồi Áp Chảo Măng Tây (410 kcal) — bổ sung Omega-3 hỗ trợ tập trung giữa tuần.</li>
<li><strong>Thứ Năm:</strong> Salad Bơ Hạt Rang (330 kcal) — ngày giảm đạm động vật giúp hệ tiêu hóa nghỉ ngơi.</li>
<li><strong>Thứ Sáu:</strong> Salad Mực Tươi Sốt Cam (325 kcal) — đổi gió với vị hải sản tươi giòn.</li>
<li><strong>Thứ Bảy:</strong> Salad Xoài Nhiệt Đới (295 kcal) — thanh mát cho buổi trưa cuối tuần.</li>
<li><strong>Chủ Nhật:</strong> Salad Vinegret Củ Dền Detox (290 kcal) — làm sạch vị giác trước tuần làm việc tiếp theo.</li>
</ul>
<h2>Uống đủ nước và tránh ăn vặt chiều</h2>
<p>Bên cạnh bữa trưa Eat Clean, hãy giữ một bình nước lọc hoặc trà thảo mộc không đường tại bàn làm việc. Khi cơn đói nhẹ xuất hiện vào lúc 16h, một hũ sữa chua không đường hoặc 10 hạt hạnh nhân sẽ giúp bạn giữ năng lượng mà không phá vỡ kỷ luật dinh dưỡng.</p>
HTML,
	),
	array(
		'slug'    => 'cach-tinh-calo-va-macro-trong-mot-phan-salad',
		'title'   => 'Cách Tính Calo & Tỷ Lệ Macro Chuẩn Trong Một Phần Salad Giảm Cân',
		'cat'     => 'eat-clean-giam-can',
		'image'   => 'blog/blog-04.jpg',
		'excerpt' => 'Hiểu đúng cách đếm protein, chất béo tốt và carb từ rau củ để tránh ăn kiêng sai cách dẫn đến thiếu chất.',
		'content' => <<<HTML
<p>Ăn salad để giảm cân không đồng nghĩa với việc cắt giảm toàn bộ năng lượng xuống mức quá thấp. Khi cơ thể rơi vào trạng thái thiếu hụt calo cực đoan, quá trình trao đổi chất sẽ chậm lại và bạn dễ mất cơ bắp thay vì giảm mỡ. Đó là lý do các chuyên gia dinh dưỡng luôn nhấn mạnh việc cân đối cả tổng calo lẫn tỷ lệ macro.</p>
<h2>1. Ba nhóm Macro cốt lõi trong tô salad</h2>
<p><strong>Protein (Chất đạm):</strong> Mỗi bữa chính của người trưởng thành nên đạt tối thiểu 22–32g protein. Với thực đơn tại TAD Salad, 150g ức gà nướng cung cấp khoảng 34g đạm, trong khi 130g cá hồi Na Uy mang lại khoảng 26g đạm cùng axit béo Omega-3 quý giá.</p>
<p><strong>Carbohydrate (Tinh bột &amp; chất xơ):</strong> Rau lá xanh chứa lượng calo rất thấp nhưng giàu chất xơ giúp làm chậm quá trình hấp thu đường. Nếu bạn có tập luyện thể thao, hãy thêm 60–80g gạo lứt, khoai tây baby hoặc xoài chín để duy trì sức bền.</p>
<p><strong>Fat (Chất béo tốt):</strong> Đừng sợ chất béo khi ăn kiêng. Nửa quả bơ nhỏ hoặc 1 thìa dầu ô liu (~100–120 kcal) đóng vai trò dung môi hòa tan vitamin từ rau củ và giữ ổn định nội tiết tố.</p>
<h2>2. Những "cái bẫy" calo ẩn trong salad</h2>
<p>Nhiều món salad trông rất thanh đạm nhưng lại chứa lượng calo cao bất ngờ từ bánh mì nướng bơ tỏi (croutons), phô mai bào quá tay, thịt xông khói chiên giòn hoặc sốt kem đặc. Nếu mục tiêu là giảm cân, bạn hãy thay croutons bằng các loại hạt rang không muối và yêu cầu tách riêng nước sốt để kiểm soát liều lượng.</p>
<h2>3. Theo dõi phản hồi của cơ thể sau 2 tuần</h2>
<p>Một phần salad cân bằng sẽ giúp bạn cảm thấy nhẹ nhàng, tỉnh táo ngay sau khi ăn và no ổn định từ 3,5 đến 4 tiếng. Nếu bạn đói cồn cào chỉ sau 1,5 tiếng, hãy tăng nhẹ lượng đạm và chất xơ thay vì tìm đến đồ ngọt.</p>
HTML,
	),
	array(
		'slug'    => 'chon-rau-thuy-canh-va-cach-so-che-giu-tron-vitamin',
		'title'   => 'Cách Chọn Rau Thủy Canh & Sơ Chế Salad Giữ Trọn Vitamin Tươi Giòn',
		'cat'     => 'cong-thuc-salad',
		'image'   => 'blog/blog-05.jpg',
		'excerpt' => 'Quy trình rửa rau, tách nước ly tâm và bảo quản lạnh tại bếp TAD Salad giúp lá rau giòn tan suốt nhiều giờ.',
		'content' => <<<HTML
<p>Chất lượng của một hộp salad phụ thuộc tới 60% vào độ tươi và độ giòn của rau nền. Dù nước sốt có cầu kỳ đến đâu, một đĩa rau bị dập nát hoặc đọng nước sẽ làm mất đi sự thanh tao vốn có của món ăn.</p>
<h2>1. Nhận biết rau thủy canh và rau hữu cơ đạt chuẩn</h2>
<p>Khi chọn mua xà lách lô lô, romaine hay cải bó xôi, hãy quan sát phần cuống lá: cuống tươi có màu trắng ngà, cắt sắc gọn và không bị thâm nhũn. Lá rau căng mọng tự nhiên, màu xanh tươi đều chứ không sẫm bóng bất thường. Rau trồng thủy canh sạch thường có rễ trắng muốt và ít bùn đất bám sâu ở kẽ lá.</p>
<h2>2. Sơ chế bằng nước mát và tách nước kỹ</h2>
<p>Sai lầm phổ biến nhất tại nhà là ngâm rau quá lâu trong nước ấm hoặc để rau ướt sũng rồi cho ngay vào hộp. Nước đọng trên bề mặt lá khiến sốt bị loãng và làm rau nhanh úa. Tại bếp TAD Salad, rau được rửa qua 3 bước nước lọc mát, ngâm nhẹ dung dịch muối kiềm thực phẩm rồi quay ly tâm tách ráo hoàn toàn nước bề mặt.</p>
<h2>3. Nhiệt độ bảo quản lý tưởng 4–6°C</h2>
<p>Sau khi làm ráo, rau cần được làm mát ở nhiệt độ 4–6°C trước khi đóng hộp kraft. Hộp đựng cần có lớp lót hút ẩm nhẹ ở đáy và giữ nguyên tắc xếp tầng: nguyên liệu cứng và nặng ở dưới, lá rau mầm mỏng ở giữa, các loại hạt và nước sốt tách riêng bên ngoài.</p>
<h2>4. Mẹo hồi sinh rau hơi héo tại nhà</h2>
<p>Nếu rau bảo quản trong tủ lạnh hơi mất độ căng, bạn chỉ cần ngâm nhanh trong tô nước đá tinh khiết khoảng 5 phút rồi vẩy thật ráo. Nhiệt độ lạnh đột ngột sẽ giúp tế bào thực vật hút nước trở lại và giòn ngon như mới hái.</p>
HTML,
	),
	array(
		'slug'    => 'nen-an-salad-truoc-hay-sau-khi-tap-gym-yoga',
		'title'   => 'Nên Ăn Salad Trước Hay Sau Khi Tập Gym, Yoga Để Đạt Hiệu Quả Cao Nhất?',
		'cat'     => 'dinh-duong-tap-luyen',
		'image'   => 'blog/blog-06.jpg',
		'excerpt' => 'Phân biệt bữa ăn trước buổi tập nhẹ bụng và bữa phục hồi cơ bắp giàu protein sau tập luyện.',
		'content' => <<<HTML
<p>Người tập gym, chạy bộ hay yoga tại Đà Nẵng thường băn khoăn nên đặt salad vào thời điểm nào trong ngày để vừa không bị nặng bụng khi vận động, vừa phục hồi cơ bắp tối ưu. Câu trả lời phụ thuộc vào thành phần đạm và tinh bột có trong đĩa salad của bạn.</p>
<h2>1. Trước buổi tập 60–90 phút: Ưu tiên salad nhẹ và dễ tiêu</h2>
<p>Nếu bạn ăn ngay trước giờ tập yoga hoặc cardio, một đĩa salad quá nhiều chất béo hoặc chất xơ thô có thể gây đầy hơi khi gập bụng. Thay vào đó, hãy chọn phần salad gọn nhẹ như Salad Xoài Nhiệt Đới hoặc nửa phần Salad Tôm Hấp trước buổi tập khoảng 60–90 phút để cơ thể có nguồn đường tự nhiên và điện giải nhẹ nhàng.</p>
<h2>2. Sau buổi tập 30–60 phút: Thời điểm vàng cho Salad giàu Protein</h2>
<p>Sau khi kết thúc buổi tập kháng lực hoặc chạy bộ, cơ bắp cần nguồn axit amin và tinh bột hấp thu vừa phải để tái tạo sợi cơ. Đây là lúc lý tưởng để thưởng thức <strong>Salad Ức Gà Nướng Mật Ong</strong> (kèm gạo lứt) hoặc <strong>Salad Cá Hồi Áp Chảo Măng Tây</strong>.</p>
<ul>
<li><strong>Với người muốn giảm mỡ, siết cơ:</strong> Chọn Salad Ức Gà hoặc Tôm Hấp, ưu tiên sốt chanh vàng hoặc sốt mè ít đường.</li>
<li><strong>Với người muốn tăng cơ, giữ sức:</strong> Chọn Salad Cá Hồi hoặc thêm 1 quả trứng chần cùng bơ sáp.</li>
</ul>
<h2>3. Bù nước và khoáng chất song song</h2>
<p>Đừng quên uống bù 400–500ml nước sau tập. Các loại rau mọng nước như dưa leo, cà chua bi và cam vàng trong thực đơn salad mùa hè cũng góp phần bổ sung kali và vitamin C giúp giảm cảm giác mỏi cơ ngày hôm sau.</p>
HTML,
	),
	array(
		'slug'    => 'detox-nhe-nhang-sau-nhung-buoi-tiec-cuoi-tuan',
		'title'   => 'Cách Detox Nhẹ Nhàng Sau Những Buổi Tiệc Cuối Tuần Không Bị Mệt',
		'cat'     => 'eat-clean-giam-can',
		'image'   => 'blog/blog-07.jpg',
		'excerpt' => 'Thay vì nhịn ăn khắc nghiệt sau tiệc tùng, hãy áp dụng thực đơn 24 giờ cân bằng lại muối, nước và chất xơ.',
		'content' => <<<HTML
<p>Sau những buổi liên hoan cuối tuần với nhiều món nướng, lẩu và đồ uống có đường, cơ thể thường rơi vào trạng thái giữ nước, đầy bụng và uể oải vào sáng thứ Hai. Nhiều người phản ứng bằng cách nhịn ăn cả ngày hoặc chỉ uống nước ép, nhưng cách này dễ gây tụt đường huyết và kích thích ăn bù vào buổi tối.</p>
<h2>1. Tại sao không nên nhịn ăn để "bù" lại bữa tiệc?</h2>
<p>Gan và thận của cơ thể vốn đã làm nhiệm vụ thanh lọc tự nhiên mỗi giây. Điều cơ thể cần sau một bữa ăn nhiều muối và dầu mỡ không phải là sự bỏ đói, mà là nguồn nước sạch, kali và chất xơ hòa tan để hỗ trợ đào thải natri dư thừa.</p>
<h2>2. Lộ trình 24 giờ ăn nhẹ nhàng với Salad Detox</h2>
<p><strong>Buổi sáng:</strong> Bắt đầu bằng một ly nước ấm pha vài lát chanh tươi, sau đó dùng bữa sáng gọn nhẹ với yến mạch ngâm qua đêm hoặc 2 quả trứng luộc cùng trái cây ít ngọt.</p>
<p><strong>Buổi trưa:</strong> Chọn một phần <strong>Salad Vinegret Củ Dền Detox</strong> hoặc <strong>Salad Mùa Hè Detox</strong>. Củ dền giàu betalain hỗ trợ chức năng gan, trong khi rau xanh và cam tươi cung cấp lượng kali dồi dào giúp giảm cảm giác phù nề do ăn mặn.</p>
<p><strong>Buổi tối:</strong> Dùng một phần <strong>Salad Vườn Xanh</strong> kèm 100g ức gà hoặc cá trắng hấp gừng trước 19h30. Giấc ngủ sâu khi dạ dày không phải làm việc quá sức chính là liệu pháp phục hồi tốt nhất.</p>
<h2>3. Vận động nhẹ 20 phút dọc biển Mỹ Khê</h2>
<p>Kết hợp bữa ăn thanh đạm với 20–30 phút đi bộ nhanh hoặc giãn cơ nhẹ nhàng sẽ giúp tuần hoàn máu lưu thông, đưa nhịp sinh học trở lại trạng thái cân bằng nhanh chóng.</p>
HTML,
	),
	array(
		'slug'    => 'goi-y-dat-tiec-salad-eat-clean-cho-van-phong-da-nang',
		'title'   => 'Xu Hướng Đặt Tiệc Salad & Eat Clean Cho Hội Họp Văn Phòng Tại Đà Nẵng',
		'cat'     => 'dinh-duong-tap-luyen',
		'image'   => 'blog/blog-08.jpg',
		'excerpt' => 'Thay đổi thực đơn tea-break và tiệc trưa công ty bằng các hộp salad tươi sang trọng, gọn nhẹ — đặt trước 24 giờ tại TAD Salad.',
		'content' => <<<HTML
<p>Trong vài năm gần đây, các doanh nghiệp, studio sáng tạo và nhóm workshop tại Đà Nẵng đang dần chuyển từ tiệc ngọt nhiều tinh bột sang thực đơn Salad &amp; Eat Clean. Sự thay đổi này không chỉ giúp khách mời ăn ngon miệng mà còn thể hiện sự quan tâm tinh tế của ban tổ chức tới sức khỏe nhân sự.</p>
<h2>1. Ưu điểm của tiệc Salad trong các buổi hội họp</h2>
<p>Khác với tiệc mặn truyền thống cần nhiều dụng cụ cồng kềnh và dễ gây cảm giác nặng nề vào buổi chiều, mỗi phần Salad được đóng hộp kraft riêng biệt, sạch sẽ và thẩm mỹ. Khách tham dự có thể thưởng thức ngay tại bàn họp mà không lo mùi thức ăn bám phòng máy lạnh.</p>
<h2>2. Cách phối set tiệc 15–50 phần hài hòa khẩu vị</h2>
<ul>
<li><strong>Nhóm dễ ăn cho số đông:</strong> Salad Ức Gà Nướng Mật Ong và Salad Tôm Hấp Bơ Chanh luôn được yêu thích nhờ hương vị quen thuộc, giàu đạm.</li>
<li><strong>Nhóm cao cấp cho khách VIP:</strong> Salad Cá Hồi Áp Chảo Măng Tây hoặc Salad Cá Hồi Sốt Cam Ngũ Vị tạo điểm nhấn sang trọng.</li>
<li><strong>Nhóm thanh đạm / ăn chay linh hoạt:</strong> Salad Vườn Xanh và Salad Bơ Hạt Rang đáp ứng tốt nhu cầu ăn thuần thực vật.</li>
</ul>
<h2>3. Quy trình đặt tiệc trước 24 giờ tại TAD Salad</h2>
<p>Để đảm bảo toàn bộ rau thủy canh và hải sản được nhập tươi đúng buổi sáng giao tiệc, TAD Salad — Detox Delish Express nhận đặt tiệc, hội họp, liên hoan đặt trước tối thiểu 24 giờ. Bếp tại An Thượng hỗ trợ chia nhãn tên món trên từng hộp, tách riêng nước sốt và giao đúng khung giờ cam kết trong nội thành Đà Nẵng.</p>
<p>Bạn có thể liên hệ trực tiếp qua Hotline <strong>0916 829 718</strong> hoặc Zalo <strong>0965 049 316</strong> để nhận tư vấn set tiệc phù hợp ngân sách công ty.</p>
HTML,
	),
);

foreach ( $blog_posts as $index => $article ) {
	$existing = get_page_by_path( $article['slug'], OBJECT, 'post' );
	$post_date = gmdate( 'Y-m-d H:i:s', strtotime( '-' . ( 8 - $index ) . ' days' ) );

	$post_args = array(
		'post_type'    => 'post',
		'post_status'  => 'publish',
		'post_name'    => $article['slug'],
		'post_title'   => $article['title'],
		'post_excerpt' => $article['excerpt'],
		'post_content' => trim( $article['content'] ),
		'post_date'    => get_date_from_gmt( $post_date ),
	);

	if ( $existing instanceof WP_Post ) {
		$post_args['ID'] = $existing->ID;
		$post_id         = wp_update_post( $post_args );
	} else {
		$post_id = wp_insert_post( $post_args );
	}

	if ( is_wp_error( $post_id ) || ! $post_id ) {
		continue;
	}

	if ( isset( $blog_cat_ids[ $article['cat'] ] ) ) {
		wp_set_post_categories( $post_id, array( $blog_cat_ids[ $article['cat'] ] ) );
	}

	$thumb_id = tad_seed_import_image(
		$images_dir . '/' . $article['image'],
		$article['title'],
		'tad_blog_' . $article['slug']
	);
	if ( $thumb_id > 0 ) {
		set_post_thumbnail( $post_id, $thumb_id );
	}
}

WP_CLI::log( '4. Seeding core pages & configuring Reading settings...' );
$pages_seed = array(
	array(
		'slug'     => 'trang-chu',
		'title'    => 'Trang chủ',
		'template' => '',
		'content'  => '<p>TAD Salad — Detox Delish Express Đà Nẵng.</p>',
	),
	array(
		'slug'     => 'thuc-don',
		'title'    => 'Thực đơn',
		'template' => 'page-thuc-don.php',
		'content'  => '<p>Thực đơn Salad giảm cân &amp; Eat Clean TAD Salad Đà Nẵng.</p>',
	),
	array(
		'slug'     => 'gioi-thieu',
		'title'    => 'Giới thiệu',
		'template' => 'page-gioi-thieu.php',
		'content'  => '<p>Câu chuyện TAD Salad — Detox Delish Express tại An Thượng, Đà Nẵng.</p>',
	),
	array(
		'slug'     => 'goc-dinh-duong',
		'title'    => 'Góc dinh dưỡng',
		'template' => '',
		'content'  => '<p>Tổng hợp bài viết về Salad giảm cân, Eat Clean và dinh dưỡng tập luyện.</p>',
	),
	array(
		'slug'     => 'lien-he',
		'title'    => 'Liên hệ',
		'template' => 'page-lien-he.php',
		'content'  => '<p>Liên hệ đặt món &amp; đặt tiệc trước 24 giờ tại Đà Nẵng.</p>',
	),
);

$page_ids = array();
foreach ( $pages_seed as $pg ) {
	$existing = get_page_by_path( $pg['slug'], OBJECT, 'page' );
	$args     = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $pg['slug'],
		'post_title'   => $pg['title'],
		'post_content' => $pg['content'],
	);
	if ( $existing instanceof WP_Post ) {
		$args['ID'] = $existing->ID;
		$pid        = wp_update_post( $args );
	} else {
		$pid = wp_insert_post( $args );
	}

	if ( ! is_wp_error( $pid ) && $pid ) {
		if ( '' !== $pg['template'] ) {
			update_post_meta( $pid, '_wp_page_template', $pg['template'] );
		}
		$page_ids[ $pg['slug'] ] = (int) $pid;
	}
}

if ( ! empty( $page_ids['trang-chu'] ) && ! empty( $page_ids['goc-dinh-duong'] ) ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $page_ids['trang-chu'] );
	update_option( 'page_for_posts', $page_ids['goc-dinh-duong'] );
}

WP_CLI::log( '5. Removing default Hello World / Sample Page...' );
$junk_slugs = array( 'hello-world', 'chao-moi-nguoi', 'sample-page', 'trang-mau' );
foreach ( $junk_slugs as $junk_slug ) {
	foreach ( array( 'post', 'page' ) as $ptype ) {
		$junk = get_page_by_path( $junk_slug, OBJECT, $ptype );
		if ( $junk instanceof WP_Post ) {
			wp_delete_post( $junk->ID, true );
		}
	}
}
$hello_by_id = get_post( 1 );
if ( $hello_by_id instanceof WP_Post && 'post' === $hello_by_id->post_type && ( false !== stripos( $hello_by_id->post_title, 'chào' ) || false !== stripos( $hello_by_id->post_title, 'hello' ) ) ) {
	wp_delete_post( 1, true );
}
$sample_by_id = get_post( 2 );
if ( $sample_by_id instanceof WP_Post && 'page' === $sample_by_id->post_type && ( false !== stripos( $sample_by_id->post_title, 'sample' ) || false !== stripos( $sample_by_id->post_title, 'trang mẫu' ) ) ) {
	wp_delete_post( 2, true );
}

WP_CLI::log( '6. Building Primary & Footer navigation menus...' );
$menu_name = 'TAD Salad Menu';
$menu_obj  = wp_get_nav_menu_object( $menu_name );
if ( ! $menu_obj ) {
	$menu_id = wp_create_nav_menu( $menu_name );
} else {
	$menu_id = (int) $menu_obj->term_id;
	$existing_items = wp_get_nav_menu_items( $menu_id );
	if ( is_array( $existing_items ) ) {
		foreach ( $existing_items as $item ) {
			wp_delete_post( $item->ID, true );
		}
	}
}

if ( ! is_wp_error( $menu_id ) && $menu_id > 0 ) {
	$menu_order = array(
		'trang-chu'      => 'Trang chủ',
		'thuc-don'       => 'Thực đơn Salad',
		'gioi-thieu'     => 'Giới thiệu',
		'goc-dinh-duong' => 'Góc dinh dưỡng',
		'lien-he'        => 'Liên hệ & Đặt tiệc 24h',
	);

	foreach ( $menu_order as $slug => $label ) {
		if ( empty( $page_ids[ $slug ] ) ) {
			continue;
		}
		wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'     => $label,
				'menu-item-object-id' => $page_ids[ $slug ],
				'menu-item-object'    => 'page',
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
			)
		);
	}

	$locations            = get_theme_mod( 'nav_menu_locations', array() );
	$locations['primary'] = $menu_id;
	$locations['footer']  = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );
}

// Import editorial images too so they exist cleanly in Media Library if referenced.
tad_seed_import_image( $images_dir . '/about-kitchen.jpg', 'Bếp TAD Salad Đà Nẵng', 'tad_about_kitchen' );
tad_seed_import_image( $images_dir . '/catering-salad.jpg', 'Đặt tiệc TAD Salad Đà Nẵng', 'tad_catering_banner' );

flush_rewrite_rules();
WP_CLI::success( sprintf( 'TAD Salad content seeded idempotently (%d tad_product items, %d blog posts, 5 pages, menus, logo & favicon).', count( $dishes_seed ), count( $blog_posts ) ) );
