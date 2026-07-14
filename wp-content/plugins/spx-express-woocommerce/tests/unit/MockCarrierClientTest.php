<?php
use PHPUnit\Framework\TestCase;
final class MockCarrierClientTest extends TestCase {
	public function test_mock_uses_same_contract(): void { $client=new SPX_Mock_Carrier_Client(array('quote'=>array('success'=>true,'estimated_shipping_fee'=>42)));$this->assertInstanceOf(SPX_Carrier_Client_Interface::class,$client);$this->assertSame(42,$client->quote(array())['estimated_shipping_fee']); }
}
