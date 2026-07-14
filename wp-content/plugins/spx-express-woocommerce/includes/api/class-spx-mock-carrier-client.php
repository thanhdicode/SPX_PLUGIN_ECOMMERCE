<?php
defined( 'ABSPATH' ) || exit;
/** Explicit test double; never selected automatically at runtime. */
final class SPX_Mock_Carrier_Client implements SPX_Carrier_Client_Interface {
	private $fixtures; public function __construct(array$fixtures=array()){$this->fixtures=$fixtures;}
	private function get(string$key,array$fallback):array{return isset($this->fixtures[$key])&&is_array($this->fixtures[$key])?$this->fixtures[$key]:$fallback;}
	public function verify_account():array{return$this->get('verify',array('success'=>true,'environment'=>'mock'));}public function capabilities():array{return$this->get('capabilities',array('success'=>true,'operations'=>array()));}public function quote(array$shipment):array{return$this->get('quote',array('success'=>false,'error_code'=>'fixture_missing'));}public function create(array$shipment):array{return$this->get('create',array('success'=>false,'error_code'=>'fixture_missing'));}public function lookup(string$reference):array{return$this->get('lookup',array('success'=>true,'found'=>false));}public function tracking(array$numbers):array{return$this->get('tracking',array());}public function label(array$numbers):array{return$this->get('label',array());}public function cancel(array$numbers,string$reason):array{return$this->get('cancel',array());}public function reconcile(array$identifiers):array{return$this->get('reconcile',array());}
}
