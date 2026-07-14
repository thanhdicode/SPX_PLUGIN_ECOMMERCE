<?php
defined( 'ABSPATH' ) || exit;
final class SPX_Environment_Router {
	public static function single_batch_environment( array $orders ): string {
		$environment = '';
		foreach ( $orders as $order ) { $current = SPX_Order_Environment::get( $order ); if ( '' === $current || ( '' !== $environment && $environment !== $current ) ) { return ''; } $environment = $current; }
		return $environment;
	}
	public static function production_operation_allowed( string $operation ): bool {
		return class_exists( 'SPX_Production_Gate' ) && SPX_Production_Gate::allows( $operation, SPX_Production_Gate::runtime_context() );
	}

	public static function config( string $environment ): SPX_API_Config { return SPX_API_Config::for_environment( SPX_Environment::normalize( $environment ) ); }

	/**
	 * Build an environment-aware service for a documented Production operation, or
	 * null when the environment is unknown/empty or (for production) the
	 * per-operation Production Gate does not currently allow it. Test never needs
	 * gate approval — only configured credentials, checked by the service itself.
	 */
	private static function gated_service( string $operation, string $environment, string $class ) {
		$environment = SPX_Environment::normalize( $environment );
		if ( '' === $environment || ! class_exists( $class ) || ! SPX_Environment::operation_verified( $operation ) ) { return null; }
		if ( SPX_Environment::PRODUCTION === $environment && ! self::production_operation_allowed( $operation ) ) { return null; }
		return new $class( self::config( $environment ) );
	}

	public static function tracking_service( string $environment ) { return self::gated_service( 'tracking', $environment, 'SPX_Tracking_Service' ); }
	public static function rate_service( string $environment ) { return self::gated_service( 'rate', $environment, 'SPX_Rate_Service' ); }
	public static function shipment_service( string $environment ) { return self::gated_service( 'create', $environment, 'SPX_Shipment_Service' ); }
	public static function label_service( string $environment ) { return self::gated_service( 'label', $environment, 'SPX_Label_Service' ); }
	public static function cancel_service( string $environment ) { return self::gated_service( 'cancel', $environment, 'SPX_Cancel_Service' ); }

	public static function api_provider( string $environment ) {
		$environment = SPX_Environment::normalize( $environment );
		if ( '' === $environment || ! SPX_Environment::operation_verified( 'create' ) ) { return null; }
		if ( SPX_Environment::PRODUCTION === $environment && ! self::production_operation_allowed( 'create' ) ) { return null; }
		return SPX_Api_Provider::for_environment( $environment );
	}

	/**
	 * Resolve the explicitly selected environment. Never fall back to another
	 * environment because doing so can bind a shipment to the wrong account.
	 */
	public static function active_environment_for_new_shipment(): string {
		if ( ! SPX_Environment::contract_verified() ) { return ''; }
		$selected = SPX_Environment::normalize( (string) get_option( 'spx_active_environment', SPX_Environment::SANDBOX ) );
		if ( ! in_array( $selected, array( SPX_Environment::SANDBOX, SPX_Environment::UAT, SPX_Environment::PRODUCTION ), true ) ) {
			return '';
		}
		if ( SPX_Environment::PRODUCTION === $selected ) {
			$state = SPX_Production_State::normalize( (string) get_option( 'spx_production_state', 'disabled' ) );
			return SPX_Production_State::ENABLED === $state && self::production_operation_allowed( 'create' ) ? $selected : '';
		}
		$config = self::config( $selected );
		return $config->has_account_credentials() && '' !== $config->get_base_url() ? $selected : '';
	}
}
