<?php
use PHPUnit\Framework\TestCase;

final class ProductionGateTest extends TestCase {
	private function context( array $changes = array() ): array {
		return array_merge(
			array(
				'admin' => true,
				'frontend' => false,
				'cron' => false,
				'is_ssl' => true,
				'home_https' => true,
				'site_https' => true,
				'has_credentials' => true,
				'host' => 'spx.vn',
				'contract_verified' => false,
			),
			$changes
		);
	}

	public function test_read_only_account_verify_can_bootstrap_before_contract_marker(): void {
		$result = SPX_Production_Gate::evaluate( 'account_verify', $this->context() );
		$this->assertTrue( $result['allowed'] );
	}

	public function test_every_non_bootstrap_operation_remains_fail_closed(): void {
		$result = SPX_Production_Gate::evaluate( 'rate', $this->context() );
		$this->assertFalse( $result['allowed'] );
		$this->assertSame( 'contract_unverified', $result['reason'] );
	}

	public function test_bootstrap_is_never_allowed_from_frontend_or_cron(): void {
		$frontend = SPX_Production_Gate::evaluate( 'account_verify', $this->context( array( 'admin' => false, 'frontend' => true ) ) );
		$cron = SPX_Production_Gate::evaluate( 'account_verify', $this->context( array( 'admin' => false, 'cron' => true ) ) );
		$this->assertFalse( $frontend['allowed'] );
		$this->assertFalse( $cron['allowed'] );
	}
}
