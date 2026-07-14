<?php
define( 'ABSPATH', __DIR__ . '/' );
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); } }
if ( ! function_exists( '__' ) ) { function __( $value ) { return $value; } }
require_once dirname( __DIR__ ) . '/includes/shipment/class-spx-shipment-state.php';
require_once dirname( __DIR__ ) . '/includes/production/class-spx-secret-storage.php';
require_once dirname( __DIR__ ) . '/includes/api/interface-spx-carrier-client.php';
require_once dirname( __DIR__ ) . '/includes/api/class-spx-mock-carrier-client.php';
require_once dirname( __DIR__ ) . '/includes/production/class-spx-production-gate.php';
require_once dirname( __DIR__ ) . '/includes/api/class-spx-api-error-mapper.php';
require_once dirname( __DIR__ ) . '/includes/api/class-spx-api-response.php';
