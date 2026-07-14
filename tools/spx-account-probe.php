<?php
/**
 * Read-only SPX account verification probe.
 *
 * Credentials are loaded from the ignored repository-root file
 * .spx-credentials.local.json. This script deliberately never prints the
 * credential file, request body, headers, signature, raw response or IDs.
 *
 * Usage:
 *   php tools/spx-account-probe.php --environment=sandbox
 *   php tools/spx-account-probe.php --environment=production
 */

if ( PHP_SAPI !== 'cli' ) {
	fail( 'cli_required' );
}

$options     = getopt( '', array( 'environment:' ) );
$environment = isset( $options['environment'] ) ? strtolower( trim( (string) $options['environment'] ) ) : '';
$hosts       = array(
	'sandbox'    => 'test-stable.spx.vn',
	'production' => 'spx.vn',
);

if ( ! isset( $hosts[ $environment ] ) ) {
	fail( 'environment_required' );
}

if ( ! function_exists( 'curl_init' ) ) {
	fail( 'curl_unavailable' );
}

$credential_file = dirname( __DIR__ ) . DIRECTORY_SEPARATOR . '.spx-credentials.local.json';
if ( ! is_file( $credential_file ) || ! is_readable( $credential_file ) ) {
	fail( 'credential_file_unavailable' );
}

$encoded = file_get_contents( $credential_file );
$config  = false === $encoded ? null : json_decode( $encoded, true );
unset( $encoded );
if ( ! is_array( $config ) ) {
	fail( 'credential_file_invalid' );
}

$app_id      = credential( $config, 'app_id' );
$app_secret  = credential( $config, 'app_secret' );
$user_id     = credential( $config, 'user_id' );
$user_secret = credential( $config, 'user_secret' );
unset( $config );

if ( ! ctype_digit( $app_id ) || ! ctype_digit( $user_id ) || strlen( $app_secret ) < 16 || strlen( $user_secret ) < 8 ) {
	fail( 'credentials_incomplete' );
}

$body = json_encode(
	array(
		'user_id'     => (int) $user_id,
		'user_secret' => $user_secret,
	),
	JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
);
if ( false === $body ) {
	fail( 'payload_encode_failed' );
}

$timestamp  = time();
$random_num = random_int( 1, PHP_INT_MAX );
$message    = sprintf( '%d_%d_%d_%s', (int) $app_id, $timestamp, $random_num, $body );
$signature  = hash_hmac( 'sha256', $message, $app_secret );
unset( $message, $app_secret, $user_secret, $user_id );

$response_body = '';
$response_too_large = false;
$curl = curl_init( 'https://' . $hosts[ $environment ] . '/open/api/v1/account/verify' );
curl_setopt_array(
	$curl,
	array(
		CURLOPT_POST           => true,
		CURLOPT_POSTFIELDS     => $body,
		CURLOPT_HTTPHEADER     => array(
			'app-id: ' . $app_id,
			'check-sign: ' . $signature,
			'timestamp: ' . $timestamp,
			'random-num: ' . $random_num,
			'Content-Type: application/json',
		),
		CURLOPT_CONNECTTIMEOUT => 5,
		CURLOPT_TIMEOUT        => 15,
		CURLOPT_FOLLOWLOCATION => false,
		CURLOPT_MAXREDIRS      => 0,
		CURLOPT_SSL_VERIFYPEER => true,
		CURLOPT_SSL_VERIFYHOST => 2,
		CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
		CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
		CURLOPT_WRITEFUNCTION  => function ( $handle, $chunk ) use ( &$response_body, &$response_too_large ) {
			if ( strlen( $response_body ) + strlen( $chunk ) > 65536 ) {
				$response_too_large = true;
				return 0;
			}
			$response_body .= $chunk;
			return strlen( $chunk );
		},
	)
);

$executed   = curl_exec( $curl );
$http_status = (int) curl_getinfo( $curl, CURLINFO_RESPONSE_CODE );
$curl_error = false === $executed ? (int) curl_errno( $curl ) : 0;
curl_close( $curl );
unset( $body, $signature, $app_id, $timestamp, $random_num );

if ( $response_too_large ) {
	fail( 'response_too_large', $environment, $http_status );
}
if ( 0 !== $curl_error ) {
	fail( 'transport_error_' . $curl_error, $environment, $http_status );
}

$response = json_decode( $response_body, true );
unset( $response_body );
if ( ! is_array( $response ) || ! array_key_exists( 'ret_code', $response ) ) {
	fail( 'response_unreadable', $environment, $http_status );
}

$match_result = false;
if ( isset( $response['data'] ) && is_array( $response['data'] ) && array_key_exists( 'match_result', $response['data'] ) ) {
	$match_result = true === $response['data']['match_result'];
}

safe_output(
	array(
		'ok'          => 200 === $http_status && 0 === (int) $response['ret_code'],
		'environment' => $environment,
		'http_status' => $http_status,
		'ret_code'    => (int) $response['ret_code'],
		'verified'    => $match_result,
	)
);

/** Return a trimmed credential without ever including its value in an error. */
function credential( array $config, $key ) {
	return isset( $config[ $key ] ) && is_scalar( $config[ $key ] ) ? trim( (string) $config[ $key ] ) : '';
}

/** Emit only the fixed, secret-free output schema. */
function safe_output( array $result ) {
	echo json_encode( $result, JSON_UNESCAPED_SLASHES ) . PHP_EOL;
}

/** Stop with a fixed diagnostic code; never include exception/raw API text. */
function fail( $reason, $environment = '', $http_status = 0 ) {
	safe_output(
		array(
			'ok'          => false,
			'environment' => $environment,
			'http_status' => (int) $http_status,
			'ret_code'    => null,
			'verified'    => false,
			'error'       => preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $reason ) ),
		)
	);
	exit( 1 );
}
