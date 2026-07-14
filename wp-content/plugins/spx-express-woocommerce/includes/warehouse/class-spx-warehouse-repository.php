<?php
defined( 'ABSPATH' ) || exit;

final class SPX_Warehouse_Repository {
	private $db; private $table; private $regions;
	public function __construct( $db = null ) { global $wpdb; $this->db = $db ?: $wpdb; $this->table = $this->db->prefix . 'spx_warehouses'; $this->regions = $this->db->prefix . 'spx_warehouse_regions'; }

	public function all( bool $enabled_only = false ): array {
		$where = $enabled_only ? ' WHERE enabled=1' : '';
		$rows = $this->db->get_results( "SELECT * FROM {$this->table}{$where} ORDER BY is_default DESC,priority ASC,id ASC", ARRAY_A );
		return is_array( $rows ) ? array_map( array( $this, 'decode' ), $rows ) : array();
	}

	public function get( int $id ): ?array {
		$row = $this->db->get_row( $this->db->prepare( "SELECT * FROM {$this->table} WHERE id=%d", $id ), ARRAY_A );
		return is_array( $row ) ? $this->decode( $row ) : null;
	}

	public function save( array $input, int $id = 0 ): array {
		$data = $this->sanitize( $input );
		$errors = $this->validate( $data ); if ( $errors ) { return array( 'success' => false, 'errors' => $errors ); }
		$now = gmdate( 'Y-m-d H:i:s' );
		if ( $data['is_default'] ) { $this->db->query( "UPDATE {$this->table} SET is_default=0" ); }
		$record = $data; unset( $record['regions'] ); $record['updated_at'] = $now;
		if ( $id > 0 ) { $ok = false !== $this->db->update( $this->table, $record, array( 'id' => $id ) ); }
		else { $record['uuid'] = function_exists( 'wp_generate_uuid4' ) ? wp_generate_uuid4() : uniqid( 'spx-', true ); $record['created_at'] = $now; $ok = (bool) $this->db->insert( $this->table, $record ); $id = (int) $this->db->insert_id; }
		if ( ! $ok || $id < 1 ) { return array( 'success' => false, 'errors' => array( 'database_error' ) ); }
		$this->replace_regions( $id, $data['regions'] );
		return array( 'success' => true, 'warehouse' => $this->get( $id ) );
	}

	public function delete( int $id ): bool {
		$shipments = $this->db->prefix . 'spx_shipments';
		$used = (int) $this->db->get_var( $this->db->prepare( "SELECT COUNT(*) FROM {$shipments} WHERE warehouse_id=%d", $id ) );
		if ( $used ) { return false; }
		$this->db->delete( $this->regions, array( 'warehouse_id' => $id ), array( '%d' ) );
		return false !== $this->db->delete( $this->table, array( 'id' => $id ), array( '%d' ) );
	}

	public function snapshot( array $warehouse ): array {
		$out = array(); foreach ( array( 'uuid','name','contact_name','phone','email','address_detail','province_code','district_code','ward_code','postal_code','collect_type','service_types','remote_sender_id' ) as $key ) { $out[ $key ] = isset( $warehouse[ $key ] ) ? $warehouse[ $key ] : ''; }
		return $out;
	}

	private function sanitize( array $i ): array {
		$services = isset( $i['service_types'] ) && is_array( $i['service_types'] ) ? array_values( array_unique( array_filter( array_map( 'sanitize_key', $i['service_types'] ) ) ) ) : array();
		$regions = isset( $i['regions'] ) && is_array( $i['regions'] ) ? $i['regions'] : array();
		return array(
			'name'=>sanitize_text_field( $i['name'] ?? '' ), 'contact_name'=>sanitize_text_field( $i['contact_name'] ?? '' ), 'phone'=>preg_replace( '/[^0-9+]/', '', (string) ( $i['phone'] ?? '' ) ), 'email'=>sanitize_email( $i['email'] ?? '' ), 'address_detail'=>sanitize_text_field( $i['address_detail'] ?? '' ),
			'province_code'=>sanitize_text_field( $i['province_code'] ?? '' ), 'district_code'=>sanitize_text_field( $i['district_code'] ?? '' ), 'ward_code'=>sanitize_text_field( $i['ward_code'] ?? '' ), 'postal_code'=>sanitize_text_field( $i['postal_code'] ?? '' ),
			'collect_type'=>in_array( $i['collect_type'] ?? '', array( 'pickup','dropoff' ), true ) ? $i['collect_type'] : 'dropoff', 'service_types'=>wp_json_encode( $services ), 'remote_sender_id'=>sanitize_text_field( $i['remote_sender_id'] ?? '' ),
			'enabled'=>empty( $i['enabled'] ) ? 0 : 1, 'is_default'=>empty( $i['is_default'] ) ? 0 : 1, 'priority'=>max( 1, min( 9999, absint( $i['priority'] ?? 100 ) ) ), 'regions'=>$regions,
		);
	}

	private function validate( array $d ): array {
		$errors = array(); foreach ( array( 'name','contact_name','phone','address_detail','province_code','ward_code' ) as $field ) { if ( '' === trim( (string) $d[ $field ] ) ) { $errors[] = $field; } }
		return $errors;
	}

	private function replace_regions( int $id, array $regions ): void {
		$this->db->delete( $this->regions, array( 'warehouse_id' => $id ), array( '%d' ) );
		foreach ( $regions as $region ) { if ( ! is_array( $region ) ) { continue; } $province = sanitize_text_field( $region['province_code'] ?? '' ); if ( '' === $province ) { continue; } $this->db->insert( $this->regions, array( 'warehouse_id'=>$id, 'province_code'=>$province, 'ward_code'=>sanitize_text_field( $region['ward_code'] ?? '' ), 'priority'=>max( 1, absint( $region['priority'] ?? 100 ) ) ), array( '%d','%s','%s','%d' ) ); }
	}

	public function decode( array $row ): array { $v=json_decode( (string) $row['service_types'], true ); $row['service_types']=is_array($v)?$v:array(); $r=$this->db->get_results($this->db->prepare("SELECT province_code,ward_code,priority FROM {$this->regions} WHERE warehouse_id=%d ORDER BY priority,id",(int)$row['id']),ARRAY_A); $row['regions']=is_array($r)?$r:array(); return $row; }
}
