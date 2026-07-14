<?php
defined( 'ABSPATH' ) || exit;

final class SPX_Admin_Warehouses {
	const ACTION = 'spx_save_warehouse';
	const NONCE = 'spx_save_warehouse';

	public static function init(): void { add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'save' ) ); }

	public static function save(): void {
		if ( ! current_user_can( SPX_Admin_Address::CAP ) ) { wp_die( esc_html__( 'Bạn không có quyền thực hiện thao tác này.', 'spx-express-woocommerce' ), 403 ); }
		check_admin_referer( self::NONCE );
		$raw = isset( $_POST['warehouse'] ) && is_array( $_POST['warehouse'] ) ? wp_unslash( $_POST['warehouse'] ) : array();
		$regions = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) ( $raw['regions_text'] ?? '' ) ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line ) );
			if ( '' !== (string) ( $parts[0] ?? '' ) ) { $regions[] = array( 'province_code' => $parts[0], 'ward_code' => $parts[1] ?? '', 'priority' => $parts[2] ?? 100 ); }
		}
		$raw['regions'] = $regions;
		$raw['service_types'] = array_filter( array_map( 'trim', explode( ',', (string) ( $raw['service_types_text'] ?? '' ) ) ) );
		$result = ( new SPX_Warehouse_Repository() )->save( $raw, absint( $_POST['warehouse_id'] ?? 0 ) );
		if ( ! empty( $result['success'] ) ) { SPX_Audit_Log::record( 'warehouse_saved', 'warehouse', (string) $result['warehouse']['id'], array( 'name' => $result['warehouse']['name'] ), 'admin' ); }
		wp_safe_redirect( add_query_arg( array( 'page' => SPX_Admin_Address::PAGE, 'spx_tab' => 'sender', 'spx_notice' => empty( $result['success'] ) ? 'warehouse_error' : 'warehouse_saved' ), admin_url( 'admin.php' ) ) ); exit;
	}

	public static function render(): void {
		$warehouses = ( new SPX_Warehouse_Repository() )->all();
		echo '<section><h2>' . esc_html__( 'Kho gửi hàng', 'spx-express-woocommerce' ) . '</h2><p>' . esc_html__( 'Routing ưu tiên vùng khớp nhất, sau đó priority và kho mặc định. Mỗi vận đơn lưu snapshot kho bất biến.', 'spx-express-woocommerce' ) . '</p>';
		if ( $warehouses ) { echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Kho', 'spx-express-woocommerce' ) . '</th><th>' . esc_html__( 'Mã vùng', 'spx-express-woocommerce' ) . '</th><th>' . esc_html__( 'Ưu tiên', 'spx-express-woocommerce' ) . '</th><th>' . esc_html__( 'Trạng thái', 'spx-express-woocommerce' ) . '</th></tr></thead><tbody>'; foreach ( $warehouses as $warehouse ) { $region_codes = wp_list_pluck( $warehouse['regions'], 'province_code' ); echo '<tr><td>' . esc_html( $warehouse['name'] ) . ( ! empty( $warehouse['is_default'] ) ? ' — ' . esc_html__( 'mặc định', 'spx-express-woocommerce' ) : '' ) . '</td><td>' . esc_html( implode( ', ', $region_codes ) ) . '</td><td>' . esc_html( (string) $warehouse['priority'] ) . '</td><td>' . esc_html( ! empty( $warehouse['enabled'] ) ? __( 'Bật', 'spx-express-woocommerce' ) : __( 'Tắt', 'spx-express-woocommerce' ) ) . '</td></tr>'; } echo '</tbody></table>'; }
		echo '<h3>' . esc_html__( 'Thêm hoặc cập nhật kho', 'spx-express-woocommerce' ) . '</h3><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'; wp_nonce_field( self::NONCE ); echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '"><table class="form-table"><tbody>';
		self::input( 'name', __( 'Tên kho', 'spx-express-woocommerce' ) ); self::input( 'contact_name', __( 'Người liên hệ', 'spx-express-woocommerce' ) ); self::input( 'phone', __( 'Điện thoại', 'spx-express-woocommerce' ) ); self::input( 'email', 'Email', 'email' ); self::input( 'address_detail', __( 'Địa chỉ chi tiết', 'spx-express-woocommerce' ) ); self::input( 'province_code', __( 'Mã tỉnh', 'spx-express-woocommerce' ) ); self::input( 'district_code', __( 'Mã quận/huyện (có thể trống)', 'spx-express-woocommerce' ) ); self::input( 'ward_code', __( 'Mã phường/xã', 'spx-express-woocommerce' ) ); self::input( 'service_types_text', __( 'Dịch vụ được phép (phân cách dấu phẩy)', 'spx-express-woocommerce' ) ); self::input( 'priority', __( 'Ưu tiên', 'spx-express-woocommerce' ), 'number', '100' );
		echo '<tr><th><label for="spx-regions">' . esc_html__( 'Vùng phục vụ', 'spx-express-woocommerce' ) . '</label></th><td><textarea id="spx-regions" name="warehouse[regions_text]" rows="4" class="large-text" placeholder="province_code|ward_code|priority"></textarea></td></tr>';
		echo '<tr><th>' . esc_html__( 'Cấu hình', 'spx-express-woocommerce' ) . '</th><td><label><input type="checkbox" name="warehouse[enabled]" value="1" checked> ' . esc_html__( 'Bật', 'spx-express-woocommerce' ) . '</label> <label><input type="checkbox" name="warehouse[is_default]" value="1"> ' . esc_html__( 'Kho mặc định', 'spx-express-woocommerce' ) . '</label><p><select name="warehouse[collect_type]"><option value="dropoff">Drop-off</option><option value="pickup">Pickup</option></select></p></td></tr>';
		echo '</tbody></table><p><button class="button button-primary">' . esc_html__( 'Lưu kho', 'spx-express-woocommerce' ) . '</button></p></form></section>';
	}

	private static function input( string $name, string $label, string $type = 'text', string $value = '' ): void { echo '<tr><th><label for="spx-wh-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td><input class="regular-text" id="spx-wh-' . esc_attr( $name ) . '" type="' . esc_attr( $type ) . '" name="warehouse[' . esc_attr( $name ) . ']" value="' . esc_attr( $value ) . '"></td></tr>'; }
}
