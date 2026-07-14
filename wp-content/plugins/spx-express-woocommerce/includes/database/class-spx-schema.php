<?php
defined( 'ABSPATH' ) || exit;

/** Versioned, multisite-safe persistence for SPX domain records. */
final class SPX_Schema {
	const VERSION = 3;
	const OPTION  = 'spx_db_schema_version';

	public static function install(): void {
		global $wpdb;
		if ( ! isset( $wpdb ) || (int) get_option( self::OPTION, 0 ) >= self::VERSION ) { return; }
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$prefix  = $wpdb->prefix;

		$sql = array();
		$sql[] = "CREATE TABLE {$prefix}spx_locations (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			location_code varchar(64) NOT NULL,
			parent_code varchar(64) NOT NULL DEFAULT '',
			level varchar(16) NOT NULL,
			model varchar(16) NOT NULL DEFAULT 'three_level',
			name varchar(191) NOT NULL,
			normalized_name varchar(191) NOT NULL DEFAULT '',
			dataset_version varchar(64) NOT NULL,
			service_status varchar(32) NOT NULL DEFAULT '',
			pickup tinyint(1) unsigned NOT NULL DEFAULT 0,
			delivery tinyint(1) unsigned NOT NULL DEFAULT 0,
			cod tinyint(1) unsigned NOT NULL DEFAULT 0,
			active tinyint(1) unsigned NOT NULL DEFAULT 1,
			PRIMARY KEY  (id),
			UNIQUE KEY version_code (dataset_version,location_code),
			KEY parent_level (dataset_version,parent_code,level,active),
			KEY normalized_name (dataset_version,normalized_name)
		) {$charset};";

		$sql[] = "CREATE TABLE {$prefix}spx_warehouses (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			uuid char(36) NOT NULL,
			name varchar(191) NOT NULL,
			contact_name varchar(191) NOT NULL,
			phone varchar(32) NOT NULL,
			email varchar(191) NOT NULL DEFAULT '',
			address_detail varchar(500) NOT NULL,
			province_code varchar(64) NOT NULL,
			district_code varchar(64) NOT NULL DEFAULT '',
			ward_code varchar(64) NOT NULL,
			postal_code varchar(24) NOT NULL DEFAULT '',
			collect_type varchar(24) NOT NULL DEFAULT 'dropoff',
			service_types longtext NULL,
			remote_sender_id varchar(128) NOT NULL DEFAULT '',
			enabled tinyint(1) unsigned NOT NULL DEFAULT 1,
			is_default tinyint(1) unsigned NOT NULL DEFAULT 0,
			priority int(10) unsigned NOT NULL DEFAULT 100,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uuid (uuid),
			KEY routing (enabled,is_default,priority)
		) {$charset};";

		$sql[] = "CREATE TABLE {$prefix}spx_warehouse_regions (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			warehouse_id bigint(20) unsigned NOT NULL,
			province_code varchar(64) NOT NULL,
			ward_code varchar(64) NOT NULL DEFAULT '',
			priority int(10) unsigned NOT NULL DEFAULT 100,
			PRIMARY KEY  (id),
			UNIQUE KEY warehouse_region (warehouse_id,province_code,ward_code),
			KEY region_route (province_code,ward_code,priority)
		) {$charset};";

		$sql[] = "CREATE TABLE {$prefix}spx_shipments (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL,
			environment varchar(16) NOT NULL,
			merchant_reference varchar(128) NOT NULL,
			remote_shipment_id varchar(128) NOT NULL DEFAULT '',
			tracking_no varchar(64) NOT NULL DEFAULT '',
			state varchar(40) NOT NULL,
			raw_status varchar(64) NOT NULL DEFAULT '',
			warehouse_id bigint(20) unsigned NULL,
			warehouse_snapshot longtext NULL,
			address_snapshot longtext NULL,
			parcel_snapshot longtext NULL,
			service_snapshot longtext NULL,
			fee_snapshot longtext NULL,
			checkout_estimate decimal(18,2) NULL,
			preview_estimate decimal(18,2) NULL,
			confirmed_fee decimal(18,2) NULL,
			actual_fee decimal(18,2) NULL,
			insurance_fee decimal(18,2) NULL,
			cod_fee decimal(18,2) NULL,
			other_surcharge decimal(18,2) NULL,
			cod_expected decimal(18,2) NULL,
			cod_collected decimal(18,2) NULL,
			cod_remitted decimal(18,2) NULL,
			fee_source varchar(64) NOT NULL DEFAULT '',
			reconciled_at datetime NULL,
			idempotency_key char(64) NOT NULL,
			attempt_count int(10) unsigned NOT NULL DEFAULT 0,
			last_error_code varchar(64) NOT NULL DEFAULT '',
			last_error_message varchar(500) NOT NULL DEFAULT '',
			last_synced_at datetime NULL,
			locked_until datetime NULL,
			lock_token char(64) NOT NULL DEFAULT '',
			version bigint(20) unsigned NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY order_id (order_id),
			UNIQUE KEY idempotency_key (idempotency_key),
			KEY tracking_no (tracking_no),
			KEY state_environment (state,environment),
			KEY warehouse_id (warehouse_id)
		) {$charset};";

		$sql[] = "CREATE TABLE {$prefix}spx_webhook_receipts (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_key char(64) NOT NULL,
			event_id varchar(128) NOT NULL DEFAULT '',
			environment varchar(16) NOT NULL,
			event_timestamp bigint(20) unsigned NOT NULL,
			status varchar(24) NOT NULL,
			result_code varchar(64) NOT NULL DEFAULT '',
			received_at datetime NOT NULL,
			expires_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY event_key (event_key),
			KEY expiry (expires_at)
		) {$charset};";

		$sql[] = "CREATE TABLE {$prefix}spx_tracking_events (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL,
			shipment_id bigint(20) unsigned NULL,
			tracking_no varchar(48) NOT NULL,
			event_key char(64) NOT NULL,
			event_id varchar(128) NOT NULL DEFAULT '',
			status_code varchar(16) NOT NULL,
			official_status varchar(191) NOT NULL DEFAULT '',
			internal_status varchar(40) NOT NULL,
			customer_label varchar(191) NOT NULL,
			customer_message varchar(500) NOT NULL DEFAULT '',
			event_time datetime NOT NULL,
			event_timestamp bigint(20) unsigned NOT NULL,
			is_stale tinyint(1) unsigned NOT NULL DEFAULT 0,
			source varchar(20) NOT NULL,
			received_at datetime NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY event_key (event_key),
			KEY order_time (order_id,event_timestamp),
			KEY shipment_time (shipment_id,event_timestamp),
			KEY tracking_time (tracking_no,event_timestamp)
		) {$charset};";

		$sql[] = "CREATE TABLE {$prefix}spx_audit_log (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
			source varchar(24) NOT NULL,
			action varchar(64) NOT NULL,
			entity_type varchar(32) NOT NULL,
			entity_id varchar(64) NOT NULL DEFAULT '',
			correlation_id char(36) NOT NULL,
			context_json longtext NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY entity (entity_type,entity_id,created_at),
			KEY correlation_id (correlation_id)
		) {$charset};";

		foreach ( $sql as $statement ) { dbDelta( $statement ); }
		update_option( self::OPTION, self::VERSION, false );
	}

	public static function activate( bool $network_wide = false ): void {
		if ( $network_wide && is_multisite() && function_exists( 'get_sites' ) ) {
			foreach ( get_sites( array( 'fields' => 'ids' ) ) as $site_id ) {
				switch_to_blog( (int) $site_id ); self::install(); restore_current_blog();
			}
			return;
		}
		self::install();
	}
}
