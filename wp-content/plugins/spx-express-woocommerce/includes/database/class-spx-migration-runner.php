<?php
defined( 'ABSPATH' ) || exit;
/** Resumable legacy order migration. Version advances only after the final batch. */
final class SPX_Migration_Runner {
	const VERSION=1; const VERSION_OPTION='spx_data_migration_version'; const CURSOR_OPTION='spx_data_migration_cursor'; const HOOK='spx_run_data_migration'; const GROUP='spx-migrations';
	public static function init():void{add_action(self::HOOK,array(__CLASS__,'run'));add_action('action_scheduler_init',array(__CLASS__,'maybe_schedule'));add_action('init',array(__CLASS__,'maybe_schedule'),30);}
	public static function maybe_schedule():void{if((int)get_option(self::VERSION_OPTION,0)<self::VERSION){self::schedule();}}
	public static function schedule():void{if(function_exists('as_enqueue_async_action')){if(!function_exists('as_has_scheduled_action')||!as_has_scheduled_action(self::HOOK,array(),self::GROUP)){as_enqueue_async_action(self::HOOK,array(),self::GROUP,true);}}}
	public static function run():void{if((int)get_option(self::VERSION_OPTION,0)>=self::VERSION){return;}$page=max(1,absint(get_option(self::CURSOR_OPTION,1)));$query=wc_get_orders(array('limit'=>50,'page'=>$page,'paginate'=>true,'return'=>'ids','orderby'=>'ID','order'=>'ASC','type'=>'shop_order'));$ids=is_object($query)&&isset($query->orders)?array_map('absint',(array)$query->orders):array_map('absint',(array)$query);if(!$ids){update_option(self::VERSION_OPTION,self::VERSION,false);delete_option(self::CURSOR_OPTION);SPX_Audit_Log::record('migration_completed','schema',(string)self::VERSION,array(),'scheduler');return;}$repo=new SPX_Shipment_Repository();foreach($ids as$id){$order=wc_get_order($id);if($order&&(''!==(string)$order->get_meta('_spx_tracking_number',true)||''!==(string)$order->get_meta('_spx_client_order_id',true))){$repo->migrate_legacy_order($order);}}update_option(self::CURSOR_OPTION,$page+1,false);self::schedule();}
}
