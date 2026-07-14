<?php
defined( 'ABSPATH' ) || exit;

final class SPX_Environment {
	const SANDBOX = 'sandbox';
	const UAT = 'uat';
	const PRODUCTION = 'production';
	/** Legacy alias retained for existing order metadata and callers. */
	const TEST = self::SANDBOX;
	const SANDBOX_BASE_URL = 'https://test-stable.spx.vn/';
	const PRODUCTION_BASE_URL = 'https://spx.vn/';

	private const ENDPOINTS = array(
		'/open/api/v1/account/verify',
		'/open/api/v1/order/batch_check_order',
		'/open/api/v1/order/batch_create_order',
		'/open/api/v1/order/batch_search_order',
		'/open/api/v1/order/batch_get_shipping_label',
		'/open/api/v1/order/batch_cancel_order',
	);

	public static function normalize( $environment ): string {
		$value = strtolower( trim( (string) $environment ) );
		if ( 'test' === $value ) { return self::SANDBOX; }
		return in_array( $value, array( self::SANDBOX, self::UAT, self::PRODUCTION ), true ) ? $value : '';
	}

	public static function base_url( $environment ): string {
		$environment = self::normalize( $environment );
		if ( self::SANDBOX === $environment ) { return self::configured_url( 'SPX_SANDBOX_BASE_URL', self::SANDBOX_BASE_URL ); }
		if ( self::UAT === $environment ) { return self::configured_url( 'SPX_UAT_BASE_URL', '' ); }
		if ( self::PRODUCTION === $environment ) { return self::configured_url( 'SPX_PRODUCTION_BASE_URL', self::PRODUCTION_BASE_URL ); }
		return '';
	}

	public static function host( $environment ): string {
		$url = self::base_url( $environment );
		return '' === $url ? '' : strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	}

	public static function is_allowed_endpoint( $path ): bool {
		return is_string( $path ) && in_array( $path, self::ENDPOINTS, true );
	}

	public static function endpoints(): array { return self::ENDPOINTS; }

	/** Production remains fail-closed until an authorized contract is installed. */
	public static function contract_verified(): bool {
		if ( ! ( defined( 'SPX_CONTRACT_VERIFIED' ) && true === SPX_CONTRACT_VERIFIED
			&& defined( 'SPX_CONTRACT_VERSION' ) && '' !== trim( (string) SPX_CONTRACT_VERSION )
			&& defined( 'SPX_RATE_FEE_MULTIPLIER' ) && is_numeric( SPX_RATE_FEE_MULTIPLIER )
			&& defined( 'SPX_RATE_FEE_UNIT' ) ) ) {
			return false;
		}
		$unit = (string) SPX_RATE_FEE_UNIT;
		$multiplier = (int) SPX_RATE_FEE_MULTIPLIER;
		return ( 'verified_vnd' === $unit && 1 === $multiplier )
			|| ( 'verified_thousand_vnd' === $unit && 1000 === $multiplier );
	}
	public static function operation_verified( string $operation ): bool {
		if ( ! self::contract_verified() || ! defined( 'SPX_CONTRACT_OPERATIONS' ) ) { return false; }
		$operations = is_array( SPX_CONTRACT_OPERATIONS ) ? SPX_CONTRACT_OPERATIONS : array_map( 'trim', explode( ',', (string) SPX_CONTRACT_OPERATIONS ) );
		return in_array( sanitize_key( $operation ), array_map( 'sanitize_key', $operations ), true );
	}

	private static function configured_url( string $constant, string $default ): string {
		$url = defined( $constant ) && is_scalar( constant( $constant ) ) ? trim( (string) constant( $constant ) ) : $default;
		if ( '' === $url ) { return ''; }
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || ( isset( $parts['port'] ) && 443 !== (int) $parts['port'] ) ) { return ''; }
		return trailingslashit( $url );
	}
}
