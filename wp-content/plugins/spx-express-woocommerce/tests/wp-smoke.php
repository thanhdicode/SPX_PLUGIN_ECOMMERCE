<?php
if ( ! defined( 'ABSPATH' ) || ! function_exists( 'wc_create_order' ) ) { throw new RuntimeException( 'WordPress/WooCommerce is not loaded.' ); }
$order = wc_create_order();
$result = ( new SPX_Shipment_Application_Service() )->create( $order, 'smoke' );
$tables = array( 'spx_locations','spx_warehouses','spx_warehouse_regions','spx_shipments','spx_tracking_events','spx_webhook_receipts','spx_audit_log' );
global $wpdb; foreach ( $tables as $name ) { if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . $name ) ) !== $wpdb->prefix . $name ) { throw new RuntimeException( 'Missing table: ' . $name ); } }
if ( 'environment_unavailable' !== ( $result['error_code'] ?? '' ) || SPX_Environment::contract_verified() ) { throw new RuntimeException( 'Fail-closed smoke failed.' ); }
$order->delete( true ); echo "wp-woocommerce-smoke-ok\n";
