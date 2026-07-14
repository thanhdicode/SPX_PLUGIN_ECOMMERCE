<?php
defined( 'ABSPATH' ) || exit;

final class SPX_Webhook_Controller {
	const NAMESPACE_NAME = 'spx/v1';
	const ROUTE = '/webhook';
	public static function init(): void { add_action( 'rest_api_init', array( __CLASS__, 'register' ) ); }
	public static function register(): void {
		register_rest_route( self::NAMESPACE_NAME, self::ROUTE, array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => array( __CLASS__, 'receive' ), 'permission_callback' => '__return_true' ) );
		register_rest_route( 'spx-express/v1', '/webhook/tracking', array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => array( __CLASS__, 'receive' ), 'permission_callback' => '__return_true' ) );
	}
	public static function receive( WP_REST_Request $request ) {
		if ( ! self::within_rate_limit() ) { return new WP_Error( 'spx_webhook_rate_limited', __( 'Webhook SPX gửi quá nhiều yêu cầu.', 'spx-express-woocommerce' ), array( 'status' => 429 ) ); }
		$raw = (string) $request->get_body();
		if ( '' === $raw || strlen( $raw ) > 262144 || false === strpos( strtolower( (string) $request->get_header( 'content-type' ) ), 'application/json' ) ) {
			return new WP_Error( 'spx_webhook_invalid', __( 'Invalid webhook request.', 'spx-express-woocommerce' ), array( 'status' => 400 ) );
		}
		json_decode( $raw, true ); if ( JSON_ERROR_NONE !== json_last_error() ) { return new WP_Error( 'spx_webhook_invalid_json', __( 'Invalid webhook request.', 'spx-express-woocommerce' ), array( 'status' => 400 ) ); }
		$verification = ( new SPX_Webhook_Verifier() )->verify( $raw, $request->get_headers() );
		if ( empty( $verification['verified'] ) ) {
			return new WP_Error( 'spx_webhook_disabled', __( 'SPX webhook verification is unavailable.', 'spx-express-woocommerce' ), array( 'status' => 503 ) );
		}
		return new WP_Error( 'spx_webhook_disabled', __( 'SPX webhook verification is unavailable.', 'spx-express-woocommerce' ), array( 'status' => 503 ) );
	}
	private static function within_rate_limit(): bool { $ip=isset($_SERVER['REMOTE_ADDR'])?sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])):'unknown';$key='spx_wh_rl_'.hash_hmac('sha256',$ip.'|'.gmdate('YmdHi'),wp_salt('nonce'));$count=(int)get_transient($key);if($count>=60){return false;}set_transient($key,$count+1,2*MINUTE_IN_SECONDS);return true; }
}
