<?php
defined( 'ABSPATH' ) || exit;

/** Shared manual/automatic/bulk shipment creation and reconciliation workflow. */
final class SPX_Shipment_Application_Service {
	private $shipments; private $warehouses; private $router;
	public function __construct(SPX_Shipment_Repository$shipments=null,SPX_Warehouse_Repository$warehouses=null){$this->shipments=$shipments?:new SPX_Shipment_Repository();$this->warehouses=$warehouses?:new SPX_Warehouse_Repository();$this->router=new SPX_Warehouse_Router($this->warehouses);}

	public function preview(WC_Order$order,array$override=array()):array{
		$environment=$this->environment_for($order); if(''===$environment){return self::fail('environment_unavailable',false);}
		$built=$this->build($order,$environment,$override); if(empty($built['success'])){return$built;}
		$provider=SPX_Environment_Router::rate_service($environment); if(!$provider){return self::fail('rate_unavailable',false);}
		$result=$provider->calculate($built['shipment']);
		if(!empty($result['success'])){$record=$this->shipments->ensure($order->get_id(),$environment,array('merchant_reference'=>$built['shipment']['client_order_id'])); if($record){$this->shipments->transition((int)$record['id'],SPX_Shipment_State::READY,array('preview_estimate'=>$result['estimated_shipping_fee']??null,'fee_snapshot'=>$result,'warehouse_id'=>$built['warehouse']['id'],'warehouse_snapshot'=>$this->warehouses->snapshot($built['warehouse']),'address_snapshot'=>$built['address_snapshot'],'parcel_snapshot'=>$built['parcel_snapshot'],'service_snapshot'=>$built['service_snapshot']));}}
		return$result+array('warehouse'=>$this->warehouses->snapshot($built['warehouse']));
	}

	public function create(WC_Order$order,string$source='manual',array$override=array()):array{
		$environment=$this->environment_for($order); if(''===$environment){return self::fail('environment_unavailable',false);}
		$built=$this->build($order,$environment,$override); if(empty($built['success'])){return$built;}
		$s=$built['shipment']; $record=$this->shipments->ensure($order->get_id(),$environment,array('merchant_reference'=>$s['client_order_id'])); if(!$record){return self::fail('storage_error',true);}
		if($record['environment']!==$environment){return self::fail('environment_mismatch',false);}
		if(in_array($record['state'],array(SPX_Shipment_State::CREATED,SPX_Shipment_State::LABEL_READY,SPX_Shipment_State::PICKUP_PENDING,SPX_Shipment_State::IN_TRANSIT,SPX_Shipment_State::DELIVERED,SPX_Shipment_State::RETURNING,SPX_Shipment_State::RETURNED,SPX_Shipment_State::CANCEL_PENDING,SPX_Shipment_State::CANCELLED,SPX_Shipment_State::RECONCILED),true)){return self::fail('already_created',false);}
		if(SPX_Shipment_State::CREATE_FAILED_PERMANENT===$record['state']){return self::fail('permanent_failure_requires_draft_change',false);}
		if(SPX_Shipment_State::NOT_READY===$record['state']){$this->shipments->transition((int)$record['id'],SPX_Shipment_State::READY,array('warehouse_id'=>$built['warehouse']['id'],'warehouse_snapshot'=>$this->warehouses->snapshot($built['warehouse']),'address_snapshot'=>$built['address_snapshot'],'parcel_snapshot'=>$built['parcel_snapshot'],'service_snapshot'=>$built['service_snapshot'],'cod_expected'=>$s['cod_amount']??0));$record=$this->shipments->find_by_order($order->get_id());}
		$token=$this->shipments->acquire_lock((int)$record['id']); if(''===$token){return self::fail('create_locked',true);}
		try{
			if(!SPX_Order_Environment::bind($order,$environment)&&SPX_Order_Environment::get($order)!==$environment){return self::fail('environment_mismatch',false);} $order->save();
			$transition=$this->shipments->transition((int)$record['id'],SPX_Shipment_State::CREATING,array('attempt_count'=>(int)$record['attempt_count']+1,'last_error_code'=>'','last_error_message'=>'')); if(empty($transition['success'])){return self::fail($transition['error']??'state_error',true);}
			$provider=SPX_Environment_Router::api_provider($environment); if(!$provider){$this->mark_failure($record,'environment_unavailable',false,'');return self::fail('environment_unavailable',false);}
			$result=$provider->create_shipment($s); return$this->apply_result($order,$record,$result,$source,$environment);
		}finally{$this->shipments->release_lock((int)$record['id'],$token);}
	}

	public function reconcile(WC_Order$order,string$source='reconcile'):array{
		$record=$this->shipments->find_by_order($order->get_id()); if(!$record){$record=$this->shipments->migrate_legacy_order($order);} if(!$record){return self::fail('shipment_not_found',false);}
		$service=SPX_Environment_Router::tracking_service($record['environment']); if(!$service){return self::fail('tracking_unavailable',true);}
		$result=''!==$record['tracking_no']?$service->get_by_tracking_number($record['tracking_no']):$service->get_by_client_order_id($record['merchant_reference']);
		if(!empty($result['success'])&&!empty($result['found'])){$this->persist_created($order,$record,$result,$source);return array('success'=>true,'state'=>'created','tracking_no'=>$result['tracking_no']);}
		return array('success'=>false,'state'=>'reconciliation_pending','retryable'=>!empty($result['retryable']),'error_code'=>'not_reconciled');
	}

	private function apply_result(WC_Order$order,array$record,array$result,string$source,string$environment):array{
		$state=(string)($result['state']??'failed');
		if(!empty($result['success'])&&'created'===$state&&SPX_Shipment_Service::is_real_tracking((string)($result['tracking_no']??''))){$this->persist_created($order,$record,$result,$source);return$result;}
		if(in_array($state,array('duplicate','unknown'),true)){
			$service=SPX_Environment_Router::tracking_service($environment); $lookup=$service?$service->get_by_client_order_id($record['merchant_reference']):array();
			if(!empty($lookup['success'])&&!empty($lookup['found'])){$this->persist_created($order,$record,$lookup,'recovered_'.$state);return array('success'=>true,'state'=>'created','tracking_no'=>$lookup['tracking_no'],'recovered'=>true);}
			$this->shipments->transition((int)$record['id'],SPX_Shipment_State::RECONCILIATION_PENDING,array('last_error_code'=>$state,'last_error_message'=>'SPX create result requires reconciliation.'));
			$order->update_meta_data('_spx_create_state','reconciliation_pending');$order->add_order_note(__('Kết quả tạo vận đơn SPX chưa chắc chắn; hệ thống sẽ đối soát theo mã tham chiếu trước khi thử lại.','spx-express-woocommerce'));$order->save();SPX_Shipment_Scheduler::schedule_reconcile($order->get_id(),$environment,1);return array('success'=>false,'state'=>'reconciliation_pending','retryable'=>true,'error_code'=>$state);
		}
		$retryable=!empty($result['retryable']);$code=sanitize_key((string)($result['error_code']??'create_failed'));$this->mark_failure($record,$code,$retryable,(string)($result['message']??''));
		$order->update_meta_data('_spx_create_state',$retryable?'create_failed_retryable':'create_failed_permanent');$order->update_meta_data('_spx_create_retryable',$retryable?'yes':'no');$order->add_order_note(sprintf(__('Tạo vận đơn SPX thất bại: %s','spx-express-woocommerce'),sanitize_text_field((string)($result['message']??$code))));$order->save();
		return array('success'=>false,'state'=>$retryable?'create_failed_retryable':'create_failed_permanent','retryable'=>$retryable,'error_code'=>$code,'message'=>sanitize_text_field((string)($result['message']??'')));
	}

	private function persist_created(WC_Order$order,array$record,array$result,string$source):void{
		$tracking=sanitize_text_field((string)($result['tracking_no']??''));$fees=is_array($result['fees']??null)?$result['fees']:array();$confirmed=isset($fees['estimated_shipping_fee'])&&is_numeric($fees['estimated_shipping_fee'])?(float)$fees['estimated_shipping_fee']:null;
		$this->shipments->transition((int)$record['id'],SPX_Shipment_State::CREATED,array('tracking_no'=>$tracking,'remote_shipment_id'=>$result['shipment_id']??'','raw_status'=>$result['status_code']??'1001','confirmed_fee'=>$confirmed,'fee_snapshot'=>$fees,'fee_source'=>'create','last_synced_at'=>gmdate('Y-m-d H:i:s')));
		$order->update_meta_data('_spx_tracking_number',$tracking);$order->update_meta_data('_spx_client_order_id',$record['merchant_reference']);$order->update_meta_data('_spx_create_state','created');$order->update_meta_data('_spx_create_retryable','no');$order->update_meta_data('_spx_shipment_status','created');$order->update_meta_data('_spx_shipment_status_code',sanitize_text_field((string)($result['status_code']??'1001')));$order->update_meta_data('_spx_shipment_created_at',sanitize_text_field((string)($result['created_at']??gmdate('c'))));$order->update_meta_data('_spx_create_fees',$fees);$order->update_meta_data('_spx_last_sync_at',gmdate('c'));$order->update_meta_data('_spx_create_source',sanitize_key($source));if(!empty($result['tracking_link'])&&'https'===wp_parse_url($result['tracking_link'],PHP_URL_SCHEME)){$order->update_meta_data('_spx_tracking_link',esc_url_raw($result['tracking_link']));}$order->add_order_note(sprintf(__('Đã tạo vận đơn SPX. Mã vận đơn: %s','spx-express-woocommerce'),$tracking));$order->save();
		SPX_Audit_Log::record('shipment_created','shipment',(string)$record['id'],array('order_id'=>$order->get_id(),'environment'=>$record['environment'],'source'=>$source),'system');
		do_action('spx_shipment_created',$order->get_id(),(int)$record['id'],$tracking);
	}

	private function mark_failure(array$record,string$code,bool$retryable,string$message):void{$this->shipments->transition((int)$record['id'],$retryable?SPX_Shipment_State::CREATE_FAILED_RETRYABLE:SPX_Shipment_State::CREATE_FAILED_PERMANENT,array('last_error_code'=>$code,'last_error_message'=>substr(sanitize_text_field($message),0,500)));}

	private function build(WC_Order$order,string$environment,array$override):array{
		$options=SPX_Order_Shipment_Options::get($order);if($override){$options=SPX_Order_Shipment_Options::sanitize(array_merge($options,$override));}$address_repo=new SPX_Address_Repository();$resolution=(new SPX_WC_Address_Resolver($address_repo))->resolve($order);$route=$this->router->select((string)($resolution['province_code']??''),(string)($resolution['ward_code']??''),(int)$options['warehouse_id']);if(empty($route['success'])){return self::fail($route['reason']??'warehouse_unavailable',false);}$w=$route['warehouse'];
		$sender=array('sender_name'=>$w['contact_name'],'sender_phone'=>$w['phone'],'sender_email'=>$w['email'],'sender_detail_address'=>$w['address_detail'],'sender_province_code'=>$w['province_code'],'sender_district_code'=>$w['district_code'],'sender_ward_code'=>$w['ward_code'],'sender_province_name'=>'','sender_district_name'=>'','sender_ward_name'=>'');
		$payload=SPX_Order_Mapper::build($order,SPX_Settings::get_instance_settings());$s=SPX_Order_Mapper::enrich_for_spx($payload,$sender,$resolution);$s['client_order_id']=SPX_Client_Order_ID::for_order($order,$environment);$s['warehouse_id']=(int)$w['id'];$s['service_type']=''!==$options['service_type']?$options['service_type']:(string)($w['service_types'][0]??'1');$s['collect_type']='pickup'===$options['collect_type']?1:2;
		if('yes'===$options['cod_enabled']){$s['is_cod']=true;$s['cod_amount']=''===$options['cod_amount']?(int)round($order->get_total()):(int)round($options['cod_amount']);}elseif('no'===$options['cod_enabled']){$s['is_cod']=false;$s['cod_amount']=0;} if(''!==$options['declared_value']){$s['declared_value']=(int)round($options['declared_value']);}
		foreach(array('weight_grams','length_cm','width_cm','height_cm')as$k){if(''!==$options[$k]){$s[$k]=(float)$options[$k];}}$s['package_count']=$options['package_count'];$s['parcel_item_name']=''!==$options['item_description']?$options['item_description']:implode(', ',array_slice(wp_list_pluck($s['items'],'name'),0,5));$s['item_category']=$options['item_category'];$s['pickup_note']=$options['pickup_note'];$s['delivery_note']=$options['delivery_note'];$s['pickup_time']=$options['pickup_time'];$s['pickup_time_range_id']=$options['pickup_time_range_id'];$s['inspection']='yes'===$options['inspection'];$s['try_on']='yes'===$options['try_on'];$s['partial_delivery']='yes'===$options['partial_delivery'];
		$ward=!empty($resolution['district_code'])&&!empty($resolution['ward_code'])?$address_repo->get_ward($resolution['district_code'],$resolution['ward_code']):null;if($ward){$s['recipient']['delivery_supported']=!empty($ward['delivery']);$s['recipient']['cod_supported']=!empty($ward['cod']);$s['recipient']['service_status']=(string)$ward['status'];}
		$ready=SPX_Shipment_Readiness::evaluate(array('sender'=>$sender,'recipient'=>$s['recipient'],'parcel'=>array('weight_grams'=>$s['weight_grams']??0,'item_quantity'=>count($s['items']??array()),'errors'=>$s['parcel_errors']??array(),'is_virtual_only_order'=>!empty($s['is_virtual_only_order'])),'payment'=>$s['payment']));if(empty($ready['ready'])){return array('success'=>false,'error_code'=>'not_ready','retryable'=>false,'errors'=>$ready['errors']);}
		return array('success'=>true,'shipment'=>$s,'warehouse'=>$w,'address_snapshot'=>$resolution,'parcel_snapshot'=>array('weight_grams'=>$s['weight_grams']??0,'length_cm'=>$s['length_cm']??null,'width_cm'=>$s['width_cm']??null,'height_cm'=>$s['height_cm']??null,'package_count'=>$s['package_count'],'source'=>'order_draft'),'service_snapshot'=>array('service_type'=>$s['service_type'],'collect_type'=>$s['collect_type'],'inspection'=>$s['inspection'],'try_on'=>$s['try_on'],'partial_delivery'=>$s['partial_delivery']));
	}

	private function environment_for(WC_Order$order):string{$bound=SPX_Order_Environment::get($order);return''!==$bound?$bound:SPX_Environment_Router::active_environment_for_new_shipment();}
	private static function fail(string$code,bool$retryable):array{return array('success'=>false,'error_code'=>$code,'retryable'=>$retryable,'message'=>sanitize_text_field($code));}
}
