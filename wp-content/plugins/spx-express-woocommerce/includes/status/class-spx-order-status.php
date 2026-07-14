<?php
defined( 'ABSPATH' ) || exit;
final class SPX_Order_Status {
	const STATUS='wc-spx-uploaded';
	public static function init():void{add_action('init',array(__CLASS__,'register'));add_filter('wc_order_statuses',array(__CLASS__,'add'));}
	public static function register():void{if('no'===get_option('spx_uploaded_status_enabled','yes')){return;}register_post_status(self::STATUS,array('label'=>__('Đã đăng lên SPX','spx-express-woocommerce'),'public'=>true,'exclude_from_search'=>false,'show_in_admin_all_list'=>true,'show_in_admin_status_list'=>true,'label_count'=>_n_noop('Đã đăng lên SPX <span class="count">(%s)</span>','Đã đăng lên SPX <span class="count">(%s)</span>','spx-express-woocommerce')));}
	public static function add(array$statuses):array{if('no'===get_option('spx_uploaded_status_enabled','yes')){return$statuses;}$out=array();foreach($statuses as$key=>$label){$out[$key]=$label;if('wc-processing'===$key){$out[self::STATUS]=__('Đã đăng lên SPX','spx-express-woocommerce');}}if(!isset($out[self::STATUS])){$out[self::STATUS]=__('Đã đăng lên SPX','spx-express-woocommerce');}return$out;}
}
