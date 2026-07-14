<?php
/**
 * Plugin Name: SPX Express for WooCommerce
 * Description: Tích hợp SPX Express cho WooCommerce với quản lý kho, báo giá, vận đơn, tracking và production fail-closed.
 * Version: 1.0.0-rc.2
 * Requires PHP: 7.2
 * Requires at least: 5.6
 * WC requires at least: 5.6
 * Text Domain: spx-express-woocommerce
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'SPX_WC_VERSION', '1.0.0-rc.2' );
define( 'SPX_WC_FILE', __FILE__ );
define( 'SPX_WC_PATH', plugin_dir_path( __FILE__ ) );
define( 'SPX_WC_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

require_once SPX_WC_PATH . 'includes/class-spx-plugin.php';

add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'spx-express-woocommerce', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
);

add_action( 'plugins_loaded', array( 'SPX_Plugin', 'boot' ) );

register_activation_hook( __FILE__, static function ( $network_wide ) {
	if ( false === get_option( 'spx_install_version', false ) ) {
		add_option( 'spx_install_version', SPX_WC_VERSION, '', false );
		add_option( 'spx_rate_fallback_policy', 'fail_closed', '', false );
		add_option( 'spx_active_environment', 'sandbox', '', false );
	}
	require_once SPX_WC_PATH . 'includes/production/class-spx-environment.php';
	require_once SPX_WC_PATH . 'includes/database/class-spx-schema.php';
	SPX_Schema::activate( (bool) $network_wide );
	require_once SPX_WC_PATH . 'includes/production/class-spx-secret-storage.php';
	require_once SPX_WC_PATH . 'includes/production/class-spx-credential-migration.php';
	SPX_Credential_Migration::maybe_migrate();
	require_once SPX_WC_PATH . 'includes/tracking/class-spx-tracking-event-repository.php';
	SPX_Tracking_Event_Repository::install();
} );
register_deactivation_hook( __FILE__, static function () {
	require_once SPX_WC_PATH . 'includes/tracking/class-spx-tracking-scheduler.php';
	SPX_Tracking_Scheduler::deactivate();
	require_once SPX_WC_PATH . 'includes/shipment/class-spx-shipment-scheduler.php';
	SPX_Shipment_Scheduler::deactivate();
} );
