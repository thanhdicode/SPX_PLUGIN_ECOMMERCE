<?php
defined( 'ABSPATH' ) || exit;

final class SPX_Admin_Shipment_Draft {
	const NONCE = 'spx_save_shipment_draft';
	private static $saving = false;

	public static function init(): void {
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'save' ), 30, 1 );
		add_action( 'save_post_shop_order', array( __CLASS__, 'save' ), 30, 1 );
	}

	public static function save( $order_id ): void {
		if ( self::$saving || ! current_user_can( 'edit_shop_order', absint( $order_id ) ) || empty( $_POST['spx_draft_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['spx_draft_nonce'] ) ), self::NONCE ) ) { return; }
		$order = wc_get_order( absint( $order_id ) ); if ( ! $order ) { return; }
		$record = ( new SPX_Shipment_Repository() )->find_by_order( $order->get_id() );
		if ( $record && ! in_array( $record['state'], array( SPX_Shipment_State::NOT_READY, SPX_Shipment_State::READY, SPX_Shipment_State::CREATE_FAILED_RETRYABLE, SPX_Shipment_State::CREATE_FAILED_PERMANENT ), true ) ) { return; }
		$raw = isset( $_POST['spx_draft'] ) && is_array( $_POST['spx_draft'] ) ? wp_unslash( $_POST['spx_draft'] ) : array();
		foreach ( array( 'inspection', 'try_on', 'partial_delivery' ) as $field ) { $raw[ $field ] = ! empty( $raw[ $field ] ) ? 'yes' : 'no'; }
		self::$saving = true; SPX_Order_Shipment_Options::save( $order, $raw ); self::$saving = false;
		SPX_Audit_Log::record( 'shipment_draft_saved', 'order', (string) $order->get_id(), array( 'warehouse_id' => absint( $raw['warehouse_id'] ?? 0 ) ), 'admin' );
	}

	public static function render( WC_Order $order ): void {
		$value = SPX_Order_Shipment_Options::get( $order ); $warehouses = ( new SPX_Warehouse_Repository() )->all( true );
		echo '<section class="spx-order-section"><h3>' . esc_html__( 'Tùy chọn vận đơn', 'spx-express-woocommerce' ) . '</h3>'; wp_nonce_field( self::NONCE, 'spx_draft_nonce' ); echo '<div class="spx-form-grid">';
		echo '<p><label>' . esc_html__( 'Kho', 'spx-express-woocommerce' ) . '<br><select name="spx_draft[warehouse_id]"><option value="0">' . esc_html__( 'Tự động routing', 'spx-express-woocommerce' ) . '</option>'; foreach ( $warehouses as $warehouse ) { echo '<option value="' . esc_attr( (string) $warehouse['id'] ) . '" ' . selected( (int) $value['warehouse_id'], (int) $warehouse['id'], false ) . '>' . esc_html( $warehouse['name'] ) . '</option>'; } echo '</select></label></p>';
		self::field( 'service_type', __( 'Dịch vụ', 'spx-express-woocommerce' ), $value ); self::field( 'declared_value', __( 'Giá trị khai báo', 'spx-express-woocommerce' ), $value, 'number' ); self::field( 'cod_amount', __( 'COD override', 'spx-express-woocommerce' ), $value, 'number' ); self::field( 'weight_grams', __( 'Khối lượng (g)', 'spx-express-woocommerce' ), $value, 'number' ); self::field( 'length_cm', __( 'Dài (cm)', 'spx-express-woocommerce' ), $value, 'number' ); self::field( 'width_cm', __( 'Rộng (cm)', 'spx-express-woocommerce' ), $value, 'number' ); self::field( 'height_cm', __( 'Cao (cm)', 'spx-express-woocommerce' ), $value, 'number' ); self::field( 'package_count', __( 'Số kiện', 'spx-express-woocommerce' ), $value, 'number' ); self::field( 'item_description', __( 'Mô tả hàng', 'spx-express-woocommerce' ), $value ); self::field( 'item_category', __( 'Danh mục hàng', 'spx-express-woocommerce' ), $value ); self::field( 'pickup_note', __( 'Ghi chú lấy hàng', 'spx-express-woocommerce' ), $value ); self::field( 'delivery_note', __( 'Ghi chú giao hàng', 'spx-express-woocommerce' ), $value );
		echo '<p><label>COD <select name="spx_draft[cod_enabled]"><option value="auto" ' . selected( $value['cod_enabled'], 'auto', false ) . '>Auto</option><option value="yes" ' . selected( $value['cod_enabled'], 'yes', false ) . '>Yes</option><option value="no" ' . selected( $value['cod_enabled'], 'no', false ) . '>No</option></select></label></p><p><label>' . esc_html__( 'Nhận hàng', 'spx-express-woocommerce' ) . ' <select name="spx_draft[collect_type]"><option value="dropoff" ' . selected( $value['collect_type'], 'dropoff', false ) . '>Drop-off</option><option value="pickup" ' . selected( $value['collect_type'], 'pickup', false ) . '>Pickup</option></select></label></p>';
		foreach ( array( 'inspection' => __( 'Đồng kiểm', 'spx-express-woocommerce' ), 'try_on' => __( 'Thử hàng', 'spx-express-woocommerce' ), 'partial_delivery' => __( 'Giao một phần', 'spx-express-woocommerce' ) ) as $key => $label ) { echo '<p><label><input type="checkbox" name="spx_draft[' . esc_attr( $key ) . ']" value="yes" ' . checked( $value[ $key ], 'yes', false ) . '> ' . esc_html( $label ) . '</label></p>'; }
		echo '</div><p class="description">' . esc_html__( 'Chỉ các capability được contract/account xác minh mới được gửi sang SPX.', 'spx-express-woocommerce' ) . '</p></section>';
	}

	private static function field( string $key, string $label, array $value, string $type = 'text' ): void { echo '<p><label>' . esc_html( $label ) . '<br><input type="' . esc_attr( $type ) . '" name="spx_draft[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $value[ $key ] ) . '" min="0" step="any"></label></p>'; }
}
