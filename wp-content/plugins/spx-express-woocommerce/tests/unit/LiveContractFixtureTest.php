<?php
use PHPUnit\Framework\TestCase;

final class LiveContractFixtureTest extends TestCase {
	private function response( string $name ): SPX_API_Response {
		$path = dirname( __DIR__ ) . '/fixtures/live/' . $name . '.json';
		$raw = file_get_contents( $path );
		$this->assertNotFalse( $raw );
		return SPX_API_Response::from_http( 200, (string) $raw );
	}

	public function test_account_verify_fixture_matches(): void {
		$response = $this->response( 'account-verify-success' );
		$this->assertTrue( $response->is_success() );
		$this->assertTrue( $response->get_data()['match_result'] );
	}

	public function test_live_rate_fixture_is_vnd_without_scaling(): void {
		$response = $this->response( 'rate-success' );
		$this->assertTrue( $response->is_success() );
		$this->assertSame( 22000, $response->get_data()['orders'][0]['estimated_shipping_fee'] );
	}

	public function test_search_not_found_fixture_uses_confirmed_code(): void {
		$response = $this->response( 'search-not-found' );
		$code = $response->get_data()['fail_list'][0]['ret_code'];
		$this->assertSame( 13251, $code );
		$this->assertSame( SPX_API_Error_Mapper::CAT_NOT_FOUND, SPX_API_Error_Mapper::category( $code ) );
	}

	public function test_label_not_found_fixture_is_permanent(): void {
		$response = $this->response( 'label-not-found' );
		$code = $response->get_data()['fail_list'][0]['ret_code'];
		$this->assertSame( 13201, $code );
		$this->assertFalse( SPX_API_Error_Mapper::is_retryable( $code ) );
	}
}
