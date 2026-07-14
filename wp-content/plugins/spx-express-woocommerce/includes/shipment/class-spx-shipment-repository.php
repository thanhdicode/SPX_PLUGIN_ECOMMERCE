<?php
defined( 'ABSPATH' ) || exit;

/** Atomic persistence for one immutable-environment shipment per WC order. */
final class SPX_Shipment_Repository {
	/** @var wpdb */ private $db;
	/** @var string */ private $table;

	public function __construct( $db = null ) {
		global $wpdb; $this->db = $db ?: $wpdb; $this->table = $this->db->prefix . 'spx_shipments';
	}

	public function find_by_order( int $order_id ): ?array {
		$row = $this->db->get_row( $this->db->prepare( "SELECT * FROM {$this->table} WHERE order_id=%d LIMIT 1", $order_id ), ARRAY_A );
		return is_array( $row ) ? $this->decode( $row ) : null;
	}

	public function find_by_tracking( string $tracking ): ?array {
		$row = $this->db->get_row( $this->db->prepare( "SELECT * FROM {$this->table} WHERE tracking_no=%s LIMIT 1", strtoupper( trim( $tracking ) ) ), ARRAY_A );
		return is_array( $row ) ? $this->decode( $row ) : null;
	}

	public function order_ids_by_filters( array $filters, int $limit = 5000 ): array {
		$where=array('1=1');$values=array();$state=SPX_Shipment_State::normalize($filters['state']??'');if(!empty($filters['state'])&&in_array($state,SPX_Shipment_State::all(),true)){$where[]='state=%s';$values[]=$state;}$tracking=strtoupper(trim((string)($filters['tracking']??'')));if(''!==$tracking){$where[]='tracking_no LIKE %s';$values[]=$this->db->esc_like($tracking).'%';}$warehouse=absint($filters['warehouse_id']??0);if($warehouse){$where[]='warehouse_id=%d';$values[]=$warehouse;}$service=sanitize_key($filters['service']??'');if(''!==$service){$where[]='service_snapshot LIKE %s';$values[]='%'.$this->db->esc_like('"service_type":"'.$service.'"').'%';}$sql="SELECT order_id FROM {$this->table} WHERE ".implode(' AND ',$where).' ORDER BY id DESC LIMIT '.max(1,min(5000,$limit));if($values){$sql=$this->db->prepare($sql,$values);}return array_map('absint',(array)$this->db->get_col($sql));
	}

	public function ensure( int $order_id, string $environment, array $data = array() ): array {
		$environment = SPX_Environment::normalize( $environment );
		if ( $order_id < 1 || '' === $environment ) { return array(); }
		$existing = $this->find_by_order( $order_id );
		if ( $existing ) { return $existing; }
		$reference = isset( $data['merchant_reference'] ) ? sanitize_text_field( (string) $data['merchant_reference'] ) : 'WC-' . $order_id;
		$key = hash_hmac( 'sha256', get_current_blog_id() . '|' . $order_id . '|' . $reference, wp_salt( 'auth' ) );
		$now = gmdate( 'Y-m-d H:i:s' );
		$this->db->query( $this->db->prepare(
			"INSERT IGNORE INTO {$this->table} (order_id,environment,merchant_reference,state,idempotency_key,created_at,updated_at) VALUES (%d,%s,%s,%s,%s,%s,%s)",
			$order_id, $environment, $reference, SPX_Shipment_State::NOT_READY, $key, $now, $now
		) );
		return $this->find_by_order( $order_id ) ?: array();
	}

	public function transition( int $shipment_id, string $to, array $changes = array() ): array {
		$current = $this->db->get_row( $this->db->prepare( "SELECT * FROM {$this->table} WHERE id=%d LIMIT 1", $shipment_id ), ARRAY_A );
		if ( ! is_array( $current ) ) { return array( 'success' => false, 'error' => 'not_found' ); }
		$to = SPX_Shipment_State::normalize( $to );
		if ( ! SPX_Shipment_State::can_transition( (string) $current['state'], $to ) ) { return array( 'success' => false, 'error' => 'invalid_transition', 'from' => $current['state'], 'to' => $to ); }
		$allowed = array( 'remote_shipment_id', 'tracking_no', 'raw_status', 'warehouse_id', 'warehouse_snapshot', 'address_snapshot', 'parcel_snapshot', 'service_snapshot', 'fee_snapshot', 'checkout_estimate', 'preview_estimate', 'confirmed_fee', 'actual_fee', 'insurance_fee', 'cod_fee', 'other_surcharge', 'cod_expected', 'cod_collected', 'cod_remitted', 'fee_source', 'reconciled_at', 'attempt_count', 'last_error_code', 'last_error_message', 'last_synced_at' );
		$data = array( 'state' => $to, 'updated_at' => gmdate( 'Y-m-d H:i:s' ), 'version' => (int) $current['version'] + 1 );
		foreach ( $allowed as $field ) {
			if ( array_key_exists( $field, $changes ) ) { $data[ $field ] = $this->prepare_value( $field, $changes[ $field ] ); }
		}
		$formats = array(); foreach ( $data as $value ) { $formats[] = is_int( $value ) ? '%d' : ( is_float( $value ) ? '%f' : '%s' ); }
		$updated = $this->db->update( $this->table, $data, array( 'id' => $shipment_id, 'version' => (int) $current['version'] ), $formats, array( '%d', '%d' ) );
		return false === $updated || 0 === $updated ? array( 'success' => false, 'error' => 'concurrent_update' ) : array( 'success' => true, 'shipment' => $this->find_by_order( (int) $current['order_id'] ) );
	}

	public function acquire_lock( int $shipment_id, int $ttl = 600 ): string {
		$token = hash( 'sha256', wp_generate_uuid4() . '|' . microtime( true ) );
		$now = gmdate( 'Y-m-d H:i:s' ); $until = gmdate( 'Y-m-d H:i:s', time() + max( 30, $ttl ) );
		$sql = $this->db->prepare( "UPDATE {$this->table} SET lock_token=%s,locked_until=%s WHERE id=%d AND (locked_until IS NULL OR locked_until<%s OR lock_token='')", $token, $until, $shipment_id, $now );
		return 1 === $this->db->query( $sql ) ? $token : '';
	}

	public function release_lock( int $shipment_id, string $token ): bool {
		return 1 === $this->db->query( $this->db->prepare( "UPDATE {$this->table} SET lock_token='',locked_until=NULL WHERE id=%d AND lock_token=%s", $shipment_id, $token ) );
	}

	public function migrate_legacy_order( WC_Order $order ): array {
		$environment = SPX_Order_Environment::get( $order );
		if ( '' === $environment ) { $environment = SPX_Environment::SANDBOX; }
		$shipment = $this->ensure( $order->get_id(), $environment, array( 'merchant_reference' => (string) $order->get_meta( '_spx_client_order_id', true ) ?: 'WC-' . $order->get_id() ) );
		if ( ! $shipment ) { return array(); }
		$tracking = (string) $order->get_meta( '_spx_tracking_number', true );
		if ( '' !== $tracking && '' === (string) $shipment['tracking_no'] ) {
			$target = SPX_Shipment_State::CREATED;
			if ( SPX_Shipment_State::can_transition( $shipment['state'], SPX_Shipment_State::READY ) ) { $this->transition( (int) $shipment['id'], SPX_Shipment_State::READY ); }
			$shipment = $this->find_by_order( $order->get_id() );
			if ( SPX_Shipment_State::can_transition( $shipment['state'], SPX_Shipment_State::CREATING ) ) { $this->transition( (int) $shipment['id'], SPX_Shipment_State::CREATING ); }
			$this->transition( (int) $shipment['id'], $target, array( 'tracking_no' => $tracking, 'raw_status' => (string) $order->get_meta( '_spx_shipment_status_code', true ), 'confirmed_fee' => $this->legacy_confirmed_fee( $order ), 'fee_source' => 'legacy_create' ) );
		}
		return $this->find_by_order( $order->get_id() ) ?: array();
	}

	private function legacy_confirmed_fee( WC_Order $order ) {
		$fees = $order->get_meta( '_spx_create_fees', true );
		return is_array( $fees ) && isset( $fees['estimated_shipping_fee'] ) && is_numeric( $fees['estimated_shipping_fee'] ) ? (float) $fees['estimated_shipping_fee'] : null;
	}

	private function prepare_value( string $field, $value ) {
		if ( false !== strpos( $field, '_snapshot' ) ) { return wp_json_encode( is_array( $value ) ? $value : array(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); }
		if ( in_array( $field, array( 'warehouse_id', 'attempt_count' ), true ) ) { return absint( $value ); }
		if ( false !== strpos( $field, 'fee' ) || false !== strpos( $field, 'estimate' ) || 0 === strpos( $field, 'cod_' ) ) { return null === $value || '' === $value ? null : (float) $value; }
		return sanitize_text_field( (string) $value );
	}

	private function decode( array $row ): array {
		foreach ( array( 'warehouse_snapshot', 'address_snapshot', 'parcel_snapshot', 'service_snapshot', 'fee_snapshot' ) as $field ) {
			$value = json_decode( (string) $row[ $field ], true ); $row[ $field ] = is_array( $value ) ? $value : array();
		}
		return $row;
	}
}
