<?php
use PHPUnit\Framework\TestCase;
final class ShipmentStateTest extends TestCase {
	public function test_uncertain_create_must_reconcile(): void { $this->assertTrue( SPX_Shipment_State::can_transition( SPX_Shipment_State::CREATING, SPX_Shipment_State::RECONCILIATION_PENDING ) ); $this->assertFalse( SPX_Shipment_State::can_transition( SPX_Shipment_State::RECONCILIATION_PENDING, SPX_Shipment_State::CREATING ) ); }
	public function test_terminal_states_are_terminal(): void { foreach ( array( SPX_Shipment_State::DELIVERED, SPX_Shipment_State::RETURNED, SPX_Shipment_State::CANCELLED ) as $state ) { $this->assertTrue( SPX_Shipment_State::is_terminal( $state ) ); } }
}
