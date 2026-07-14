<?php
defined( 'ABSPATH' ) || exit;

final class SPX_Warehouse_Migration {
	const OPTION = 'spx_warehouse_migration_version'; const VERSION = 1;
	public static function maybe_migrate(): void {
		if ( (int) get_option( self::OPTION, 0 ) >= self::VERSION ) { return; }
		$repo = new SPX_Warehouse_Repository(); if ( $repo->all() ) { update_option( self::OPTION, self::VERSION, false ); return; }
		$legacy = get_option( 'spx_sender_profile', array() );
		if ( is_array( $legacy ) && ! empty( $legacy['sender_name'] ) ) {
			$result = $repo->save( array( 'name'=>__( 'Kho mặc định', 'spx-express-woocommerce' ), 'contact_name'=>$legacy['sender_name'] ?? '', 'phone'=>$legacy['sender_phone'] ?? '', 'email'=>$legacy['sender_email'] ?? '', 'address_detail'=>$legacy['sender_detail_address'] ?? '', 'province_code'=>$legacy['sender_province_code'] ?? '', 'district_code'=>$legacy['sender_district_code'] ?? '', 'ward_code'=>$legacy['sender_ward_code'] ?? '', 'collect_type'=>1===(int)($legacy['collect_type']??2)?'pickup':'dropoff', 'service_types'=>array( (string)($legacy['service_type']??1) ), 'enabled'=>1, 'is_default'=>1, 'priority'=>100, 'regions'=>array() ) );
			if ( empty( $result['success'] ) ) { return; }
		}
		update_option( self::OPTION, self::VERSION, false );
	}
}
