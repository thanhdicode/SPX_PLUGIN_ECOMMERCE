<?php
defined( 'ABSPATH' ) || exit;
interface SPX_Carrier_Client_Interface {
	public function verify_account(): array;
	public function capabilities(): array;
	public function quote( array $shipment ): array;
	public function create( array $shipment ): array;
	public function lookup( string $merchant_reference ): array;
	public function tracking( array $tracking_numbers ): array;
	public function label( array $tracking_numbers ): array;
	public function cancel( array $tracking_numbers, string $reason ): array;
	public function reconcile( array $identifiers ): array;
}
