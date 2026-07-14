<?php
defined( 'ABSPATH' ) || exit;

final class SPX_Warehouse_Router {
	private $repo;
	public function __construct( SPX_Warehouse_Repository $repo = null ) { $this->repo = $repo ?: new SPX_Warehouse_Repository(); }

	public function select( string $province_code, string $ward_code = '', int $manual_id = 0 ): array {
		$warehouses = $this->repo->all( true );
		if ( $manual_id > 0 ) { foreach ( $warehouses as $warehouse ) { if ( (int) $warehouse['id'] === $manual_id ) { return array( 'success'=>true, 'reason'=>'manual', 'warehouse'=>$warehouse ); } } return array( 'success'=>false, 'reason'=>'manual_unavailable' ); }
		$matches = array();
		foreach ( $warehouses as $warehouse ) {
			foreach ( $warehouse['regions'] as $region ) {
				if ( (string) $region['province_code'] !== $province_code ) { continue; }
				if ( '' !== (string) $region['ward_code'] && (string) $region['ward_code'] !== $ward_code ) { continue; }
				$warehouse['_route_priority'] = (int) $region['priority']; $matches[] = $warehouse; break;
			}
		}
		usort( $matches, function ( $a, $b ) { $ap=(int)$a['_route_priority']; $bp=(int)$b['_route_priority']; if($ap!==$bp){return $ap<$bp?-1:1;} if((int)$a['priority']!==(int)$b['priority']){return (int)$a['priority']<(int)$b['priority']?-1:1;} return (int)$a['id']<(int)$b['id']?-1:1; } );
		if ( $matches ) { return array( 'success'=>true, 'reason'=>'region', 'warehouse'=>$matches[0] ); }
		foreach ( $warehouses as $warehouse ) { if ( ! empty( $warehouse['is_default'] ) ) { return array( 'success'=>true, 'reason'=>'default', 'warehouse'=>$warehouse ); } }
		return $warehouses ? array( 'success'=>true, 'reason'=>'priority_fallback', 'warehouse'=>$warehouses[0] ) : array( 'success'=>false, 'reason'=>'no_enabled_warehouse' );
	}
}
