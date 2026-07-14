<?php
defined( 'ABSPATH' ) || exit;

/** Small per-environment/per-operation circuit breaker. No request data is stored. */
final class SPX_Circuit_Breaker {
	const OPTION = 'spx_http_policy';
	const PREFIX = 'spx_cb_';

	public static function policy(): array {
		$value = wp_parse_args( (array) get_option( self::OPTION, array() ), array( 'timeout' => 12, 'failure_threshold' => 5, 'cooldown' => 300 ) );
		return array(
			'timeout' => min( 60, max( 3, absint( $value['timeout'] ) ) ),
			'failure_threshold' => min( 20, max( 2, absint( $value['failure_threshold'] ) ) ),
			'cooldown' => min( HOUR_IN_SECONDS, max( 60, absint( $value['cooldown'] ) ) ),
		);
	}

	public static function allowed( string $environment, string $operation ): bool {
		$state = get_transient( self::key( $environment, $operation ) );
		return ! is_array( $state ) || empty( $state['opened_until'] ) || time() >= (int) $state['opened_until'];
	}

	public static function record( string $environment, string $operation, bool $success, bool $retryable ): void {
		$key = self::key( $environment, $operation );
		if ( $success || ! $retryable ) { delete_transient( $key ); return; }
		$policy = self::policy();
		$state = get_transient( $key );
		$failures = is_array( $state ) ? (int) ( $state['failures'] ?? 0 ) + 1 : 1;
		$opened = $failures >= $policy['failure_threshold'] ? time() + $policy['cooldown'] : 0;
		set_transient( $key, array( 'failures' => $failures, 'opened_until' => $opened ), $policy['cooldown'] );
	}

	private static function key( string $environment, string $operation ): string {
		return self::PREFIX . md5( SPX_Environment::normalize( $environment ) . '|' . sanitize_key( $operation ) );
	}
}
