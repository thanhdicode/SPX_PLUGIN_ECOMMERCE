<?php
defined( 'ABSPATH' ) || exit;
final class SPX_Carrier_Client implements SPX_Carrier_Client_Interface {
	private $environment;
	public function __construct(string$environment){$this->environment=SPX_Environment::normalize($environment);}
	public function verify_account():array{$config=SPX_API_Config::for_environment($this->environment);$service=new SPX_Account_Service($config,new SPX_HTTP_Client($config,new SPX_Request_Signer()));return$service->verify_credentials();}
	public function capabilities():array{$ops=array();foreach(SPX_Production_Gate::OPERATIONS as$op){$ops[$op]=SPX_Environment::operation_verified($op);}return array('success'=>SPX_Environment::contract_verified(),'environment'=>$this->environment,'operations'=>$ops,'contract_version'=>defined('SPX_CONTRACT_VERSION')?(string)SPX_CONTRACT_VERSION:'');}
	public function quote(array$shipment):array{$s=SPX_Environment_Router::rate_service($this->environment);return$s?$s->calculate($shipment):self::unavailable('rate');}
	public function create(array$shipment):array{$p=SPX_Environment_Router::api_provider($this->environment);return$p?$p->create_shipment($shipment):self::unavailable('create');}
	public function lookup(string$reference):array{$s=SPX_Environment_Router::tracking_service($this->environment);return$s?$s->get_by_client_order_id($reference):self::unavailable('search');}
	public function tracking(array$numbers):array{$s=SPX_Environment_Router::tracking_service($this->environment);return$s?$s->get_many_by_tracking_numbers($numbers):array('_fatal'=>self::unavailable('tracking'));}
	public function label(array$numbers):array{$s=SPX_Environment_Router::label_service($this->environment);return$s?$s->get_shipping_labels($numbers):array('_fatal'=>self::unavailable('label'));}
	public function cancel(array$numbers,string$reason):array{$s=SPX_Environment_Router::cancel_service($this->environment);return$s?$s->cancel($numbers,$reason):array('_fatal'=>self::unavailable('cancel'));}
	public function reconcile(array$identifiers):array{$out=array();foreach($identifiers as$id){$out[(string)$id]=$this->lookup((string)$id);}return$out;}
	private static function unavailable(string$operation):array{return array('success'=>false,'error_code'=>'operation_unavailable','operation'=>$operation,'retryable'=>false);}
}
