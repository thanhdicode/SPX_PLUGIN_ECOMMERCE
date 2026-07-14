<?php
defined( 'ABSPATH' ) || exit;

final class SPX_Webhook_Receipt_Repository {
	private $db; private $table;
	public function __construct($db=null){global$wpdb;$this->db=$db?:$wpdb;$this->table=$this->db->prefix.'spx_webhook_receipts';}
	public static function event_key(string$raw,string$event_id=''):string{return hash('sha256','spx-webhook|'.trim($event_id).'|'.$raw);}
	public function reserve(string$key,string$event_id,string$environment,int$timestamp):bool{
		$result=$this->db->query($this->db->prepare("INSERT IGNORE INTO {$this->table} (event_key,event_id,environment,event_timestamp,status,received_at,expires_at) VALUES (%s,%s,%s,%d,'processing',%s,%s)",$key,substr(sanitize_text_field($event_id),0,128),sanitize_key($environment),max(0,$timestamp),gmdate('Y-m-d H:i:s'),gmdate('Y-m-d H:i:s',time()+7*DAY_IN_SECONDS)));
		return 1===$result;
	}
	public function complete(string$key,string$status,string$code=''):void{$this->db->update($this->table,array('status'=>sanitize_key($status),'result_code'=>substr(sanitize_key($code),0,64)),array('event_key'=>$key),array('%s','%s'),array('%s'));}
	public function purge():int{return(int)$this->db->query($this->db->prepare("DELETE FROM {$this->table} WHERE expires_at<%s",gmdate('Y-m-d H:i:s')));}
}
