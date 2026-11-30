<?php
/**
 * Custom Post Type: tad_order (Đơn đặt món & Tiệc).
 *
 * @package TAD_Salad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register tad_order CPT for storing dish orders & 24h catering inquiries.
 */
function tad_register_order_cpt(): void {
	register_post_type(
		'tad_order',
		array(
			'labels'          => array(
				'name'          => 'Đơn đặt món & Tiệc',
				'singular_name' => 'Đơn đặt hàng',
				'edit_item'     => 'Chi tiết đơn đặt hàng',
				'search_items'  => 'Tìm đơn đặt hàng',
				'not_found'     => 'Chưa có đơn đặt hàng nào.',
				'menu_name'     => 'Đơn TAD Salad',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'capability_type' => 'post',
			'menu_icon'       => 'dashicons-clipboard',
			'supports'        => array( 'title' ),
		)
	);
}
add_action( 'init', 'tad_register_order_cpt' );

/**
 * Add metabox on tad_order edit screen.
 */
function tad_add_order_metabox(): void {
	add_meta_box(
		'tad_order_details',
		'Thông tin khách hàng & Đơn hàng',
		'tad_render_order_metabox',
		'tad_order',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'tad_add_order_metabox' );

function tad_render_order_metabox( WP_Post $post ): void {
	wp_nonce_field( 'tad_save_order_meta', 'tad_order_meta_nonce' );
	$order_code = (string) get_post_meta( $post->ID, '_tad_order_code', true );
	$order_type = (string) get_post_meta( $post->ID, '_tad_order_type', true );
	$name       = (string) get_post_meta( $post->ID, '_tad_customer_name', true );
	$phone      = (string) get_post_meta( $post->ID, '_tad_customer_phone', true );
	$address    = (string) get_post_meta( $post->ID, '_tad_customer_address', true );
	$dish_name  = (string) get_post_meta( $post->ID, '_tad_dish_name', true );
	$quantity   = (int) get_post_meta( $post->ID, '_tad_quantity', true );
	$note       = (string) get_post_meta( $post->ID, '_tad_note', true );
	$status     = (string) get_post_meta( $post->ID, '_tad_order_status', true );
	if ( '' === $status ) {
		$status = 'new';
	}
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th>Mã đơn</th>
			<td><strong><?php echo esc_html( $order_code ); ?></strong></td>
		</tr>
		<tr>
			<th><label for="tad_order_status">Trạng thái</label></th>
			<td>
				<select id="tad_order_status" name="tad_order_status">
					<option value="new" <?php selected( $status, 'new' ); ?>>Mới tiếp nhận</option>
					<option value="confirmed" <?php selected( $status, 'confirmed' ); ?>>Đã xác nhận</option>
					<option value="preparing" <?php selected( $status, 'preparing' ); ?>>Đang chuẩn bị</option>
					<option value="completed" <?php selected( $status, 'completed' ); ?>>Hoàn thành</option>
					<option value="cancelled" <?php selected( $status, 'cancelled' ); ?>>Đã hủy</option>
				</select>
			</td>
		</tr>
		<tr>
			<th>Loại đơn</th>
			<td><?php echo 'catering_inquiry' === $order_type ? 'Đặt tiệc / Hội họp (24h)' : 'Đặt món Salad'; ?></td>
		</tr>
		<tr>
			<th>Khách hàng</th>
			<td><?php echo esc_html( $name ); ?></td>
		</tr>
		<tr>
			<th>Số điện thoại / Zalo</th>
			<td><?php echo esc_html( $phone ); ?></td>
		</tr>
		<tr>
			<th>Địa chỉ</th>
			<td><?php echo esc_html( $address ); ?></td>
		</tr>
		<tr>
			<th>Món / Set tiệc</th>
			<td><?php echo esc_html( $dish_name ); ?> (SL: <?php echo esc_html( (string) max( 1, $quantity ) ); ?>)</td>
		</tr>
		<tr>
			<th>Ghi chú</th>
			<td><?php echo nl2br( esc_html( $note ) ); ?></td>
		</tr>
	</table>
	<?php
}

function tad_save_order_meta( int $post_id ): void {
	if ( ! isset( $_POST['tad_order_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tad_order_meta_nonce'] ) ), 'tad_save_order_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['tad_order_status'] ) ) {
		$allowed = array( 'new', 'confirmed', 'preparing', 'completed', 'cancelled' );
		$status  = sanitize_key( wp_unslash( $_POST['tad_order_status'] ) );
		if ( in_array( $status, $allowed, true ) ) {
			update_post_meta( $post_id, '_tad_order_status', $status );
		}
	}
}
add_action( 'save_post_tad_order', 'tad_save_order_meta' );

/**
 * Custom WP Admin columns for tad_order list table.
 */
function tad_order_admin_columns( array $columns ): array {
	return array(
		'cb'             => $columns['cb'] ?? '<input type="checkbox" />',
		'title'          => 'Mã & Khách hàng',
		'tad_type'       => 'Loại đơn',
		'tad_phone'      => 'Điện thoại',
		'tad_dish'       => 'Món / Gói tiệc',
		'tad_qty'        => 'SL',
		'tad_status'     => 'Trạng thái',
		'date'           => 'Thời gian',
	);
}
add_filter( 'manage_tad_order_posts_columns', 'tad_order_admin_columns' );

function tad_order_admin_column_content( string $column, int $post_id ): void {
	$status_labels = array(
		'new'       => 'Mới tiếp nhận',
		'confirmed' => 'Đã xác nhận',
		'preparing' => 'Đang chuẩn bị',
		'completed' => 'Hoàn thành',
		'cancelled' => 'Đã hủy',
	);

	switch ( $column ) {
		case 'tad_type':
			$type = (string) get_post_meta( $post_id, '_tad_order_type', true );
			echo esc_html( 'catering_inquiry' === $type ? 'Đặt tiệc 24h' : 'Đặt món lẻ' );
			break;
		case 'tad_phone':
			echo esc_html( (string) get_post_meta( $post_id, '_tad_customer_phone', true ) );
			break;
		case 'tad_dish':
			echo esc_html( (string) get_post_meta( $post_id, '_tad_dish_name', true ) );
			break;
		case 'tad_qty':
			echo esc_html( (string) max( 1, (int) get_post_meta( $post_id, '_tad_quantity', true ) ) );
			break;
		case 'tad_status':
			$status = (string) get_post_meta( $post_id, '_tad_order_status', true );
			echo esc_html( $status_labels[ $status ] ?? 'Mới tiếp nhận' );
			break;
	}
}
add_action( 'manage_tad_order_posts_custom_column', 'tad_order_admin_column_content', 10, 2 );
