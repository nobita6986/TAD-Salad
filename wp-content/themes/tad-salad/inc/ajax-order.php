<?php
/**
 * AJAX order and catering inquiry handler (`tad_submit_order`).
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handle frontend quick order and catering form submissions.
 */
function tad_handle_submit_order(): void {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'tad_order_nonce' ) ) {
		wp_send_json_error(
			array( 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.' ),
			403
		);
	}

	$customer_name    = isset( $_POST['customer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_name'] ) ) : '';
	$customer_phone   = isset( $_POST['customer_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_phone'] ) ) : '';
	$customer_address = isset( $_POST['customer_address'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_address'] ) ) : '';
	$dish_id          = isset( $_POST['dish_id'] ) ? absint( wp_unslash( $_POST['dish_id'] ) ) : 0;
	$dish_name        = isset( $_POST['dish_name'] ) ? sanitize_text_field( wp_unslash( $_POST['dish_name'] ) ) : '';
	$quantity         = isset( $_POST['quantity'] ) ? max( 1, absint( wp_unslash( $_POST['quantity'] ) ) ) : 1;
	$note             = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
	$order_type       = isset( $_POST['order_type'] ) ? sanitize_key( wp_unslash( $_POST['order_type'] ) ) : 'dish_order';

	if ( ! in_array( $order_type, array( 'dish_order', 'catering_inquiry' ), true ) ) {
		$order_type = 'dish_order';
	}

	if ( '' === $customer_name || '' === $customer_phone || '' === $customer_address ) {
		wp_send_json_error(
			array( 'message' => 'Vui lòng điền đầy đủ Họ tên, Số điện thoại và Địa chỉ nhận tại Đà Nẵng.' ),
			400
		);
	}

	$phone_digits = preg_replace( '/\D+/', '', $customer_phone );
	if ( strlen( $phone_digits ) < 9 ) {
		wp_send_json_error(
			array( 'message' => 'Số điện thoại chưa hợp lệ. Vui lòng kiểm tra lại (ít nhất 9 chữ số).' ),
			400
		);
	}

	if ( '' === $dish_name && $dish_id > 0 ) {
		$dish_post = get_post( $dish_id );
		if ( $dish_post instanceof WP_Post ) {
			$dish_name = html_entity_decode( $dish_post->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
	}
	if ( '' === $dish_name ) {
		$dish_name = 'catering_inquiry' === $order_type ? 'Tư vấn đặt tiệc Salad' : 'Salad TAD tự chọn';
	}

	$order_code = 'TAD-' . strtoupper( substr( wp_generate_password( 6, false, false ), 0, 4 ) );
	$post_title = sprintf( '%s — %s (%s)', $order_code, $customer_name, $dish_name );

	$order_id = wp_insert_post(
		array(
			'post_type'   => 'tad_order',
			'post_status' => 'publish',
			'post_title'  => $post_title,
		),
		true
	);

	if ( is_wp_error( $order_id ) ) {
		wp_send_json_error(
			array( 'message' => 'Không thể lưu đơn lúc này. Vui lòng gọi trực tiếp Hotline 0916 829 718.' ),
			500
		);
	}

	$order_code = sprintf( 'TAD-%04d', $order_id );
	wp_update_post(
		array(
			'ID'         => $order_id,
			'post_title' => sprintf( '%s — %s (%s)', $order_code, $customer_name, $dish_name ),
		)
	);

	update_post_meta( $order_id, '_tad_order_code', $order_code );
	update_post_meta( $order_id, '_tad_order_type', $order_type );
	update_post_meta( $order_id, '_tad_customer_name', $customer_name );
	update_post_meta( $order_id, '_tad_customer_phone', $customer_phone );
	update_post_meta( $order_id, '_tad_customer_address', $customer_address );
	update_post_meta( $order_id, '_tad_dish_id', $dish_id );
	update_post_meta( $order_id, '_tad_dish_name', $dish_name );
	update_post_meta( $order_id, '_tad_quantity', $quantity );
	update_post_meta( $order_id, '_tad_note', $note );
	update_post_meta( $order_id, '_tad_order_status', 'new' );

	$reply_message = 'catering_inquiry' === $order_type
		? sprintf( 'Đã tiếp nhận yêu cầu đặt tiệc %s! Bếp TAD Salad sẽ liên hệ xác nhận qua SĐT/Zalo %s trong ít phút.', $order_code, $customer_phone )
		: sprintf( 'Đặt món thành công! Mã đơn %s (%d phần %s) đã gửi tới bếp An Thượng — chúng tôi sẽ gọi xác nhận ngay.', $order_code, $quantity, $dish_name );

	wp_send_json_success(
		array(
			'order_id'   => $order_id,
			'order_code' => $order_code,
			'message'    => $reply_message,
		)
	);
}
add_action( 'wp_ajax_tad_submit_order', 'tad_handle_submit_order' );
add_action( 'wp_ajax_nopriv_tad_submit_order', 'tad_handle_submit_order' );
