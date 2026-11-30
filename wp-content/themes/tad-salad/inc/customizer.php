<?php
/**
 * Theme Customizer settings for TAD Salad — Detox Delish Express.
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tad_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'tad_brand_section',
		array(
			'title'       => 'Thông tin TAD Salad (Đà Nẵng)',
			'priority'    => 30,
			'description' => 'Cập nhật Hotline, Zalo, Địa chỉ và thông điệp đặt tiệc.',
		)
	);

	$settings = array(
		'tad_header_note'   => array( 'Dòng ghi chú Header', 'Salad Tươi Xanh · Eat Clean Đà Nẵng' ),
		'tad_hotline'       => array( 'Hotline đặt món', '0916 829 718' ),
		'tad_zalo'          => array( 'Số Zalo tư vấn', '0965 049 316' ),
		'tad_email'         => array( 'Email liên hệ', 'saladgiamcandinhduong@gmail.com' ),
		'tad_address'       => array( 'Địa chỉ bếp Đà Nẵng', 'Lô 39 – B2/2 An Thượng 1, Số 129 Trần Bạch Đằng, Q. Ngũ Hành Sơn, TP. Đà Nẵng' ),
		'tad_hours'         => array( 'Giờ phục vụ', '08:00 – 21:00 (Thứ 2 – Chủ Nhật)' ),
		'tad_catering_note' => array( 'Chính sách đặt tiệc', 'Nhận đặt tiệc, hội họp, liên hoan đặt trước 24 giờ.' ),
	);

	foreach ( $settings as $id => $meta ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $meta[1],
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $meta[0],
				'section' => 'tad_brand_section',
				'type'    => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'tad_customize_register' );
