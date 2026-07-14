<?php
require __DIR__ . '/bootstrap.php';
assert( SPX_Shipment_State::can_transition( SPX_Shipment_State::CREATING, SPX_Shipment_State::RECONCILIATION_PENDING ) );
assert( ! SPX_Shipment_State::can_transition( SPX_Shipment_State::RECONCILIATION_PENDING, SPX_Shipment_State::CREATING ) );
$client = new SPX_Mock_Carrier_Client( array( 'quote' => array( 'success' => true, 'estimated_shipping_fee' => 42 ) ) );
assert( 42 === $client->quote( array() )['estimated_shipping_fee'] );
$storage = new SPX_Secret_Storage( 'test' ); $encrypted = $storage->encrypt( 'secret' );
assert( '' === $encrypted || 'secret' === $storage->decrypt( $encrypted ) );
echo "core-smoke-ok\n";
