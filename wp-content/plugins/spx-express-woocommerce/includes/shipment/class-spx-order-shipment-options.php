<?php
defined( 'ABSPATH' ) || exit;

/** Per-order shipment draft; stored separately from immutable create snapshots. */
final class SPX_Order_Shipment_Options {
	const META = '_spx_shipment_draft';
	public static function get( WC_Order $order ): array {
		$value = $order->get_meta( self::META, true );
		return is_array( $value ) ? self::sanitize( $value ) : self::defaults();
	}
	public static function save( WC_Order $order, array $input ): array { $value=self::sanitize($input); $order->update_meta_data(self::META,$value); $order->save(); return$value; }
	public static function defaults():array{return array('warehouse_id'=>0,'service_type'=>'','collect_type'=>'dropoff','cod_enabled'=>'auto','cod_amount'=>'','declared_value'=>'','weight_grams'=>'','length_cm'=>'','width_cm'=>'','height_cm'=>'','package_count'=>1,'item_description'=>'','item_category'=>'','pickup_note'=>'','delivery_note'=>'','pickup_time'=>'','pickup_time_range_id'=>'','inspection'=>'no','try_on'=>'no','partial_delivery'=>'no');}
	public static function sanitize(array$i):array{
		$d=self::defaults(); $d['warehouse_id']=absint($i['warehouse_id']??0); $d['service_type']=sanitize_key($i['service_type']??''); $d['collect_type']=in_array($i['collect_type']??'',array('pickup','dropoff'),true)?$i['collect_type']:'dropoff'; $d['cod_enabled']=in_array($i['cod_enabled']??'',array('auto','yes','no'),true)?$i['cod_enabled']:'auto';
		foreach(array('cod_amount','declared_value','weight_grams','length_cm','width_cm','height_cm')as$k){$d[$k]=''===(string)($i[$k]??'')?'':max(0,(float)$i[$k]);}
		$d['package_count']=max(1,min(100,absint($i['package_count']??1))); foreach(array('item_description','item_category','pickup_note','delivery_note')as$k){$d[$k]=substr(sanitize_text_field($i[$k]??''),0,255);} foreach(array('pickup_time','pickup_time_range_id')as$k){$d[$k]=absint($i[$k]??0);} foreach(array('inspection','try_on','partial_delivery')as$k){$d[$k]=in_array($i[$k]??'',array('yes','no'),true)?$i[$k]:'no';} return$d;
	}
}
