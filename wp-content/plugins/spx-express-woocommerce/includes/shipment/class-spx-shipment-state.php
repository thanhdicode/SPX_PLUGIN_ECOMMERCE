<?php
defined( 'ABSPATH' ) || exit;

/** Canonical shipment lifecycle; all state writes must pass this policy. */
final class SPX_Shipment_State {
	const NOT_READY = 'not_ready';
	const READY = 'ready';
	const QUEUED = 'queued';
	const CREATING = 'creating';
	const CREATED = 'created';
	const CREATE_FAILED_RETRYABLE = 'create_failed_retryable';
	const CREATE_FAILED_PERMANENT = 'create_failed_permanent';
	const LABEL_READY = 'label_ready';
	const PICKUP_PENDING = 'pickup_pending';
	const IN_TRANSIT = 'in_transit';
	const DELIVERY_FAILED = 'delivery_failed';
	const DELIVERED = 'delivered';
	const RETURNING = 'returning';
	const RETURNED = 'returned';
	const CANCEL_PENDING = 'cancel_pending';
	const CANCELLED = 'cancelled';
	const RECONCILIATION_PENDING = 'reconciliation_pending';
	const RECONCILED = 'reconciled';

	public static function all(): array {
		return array( self::NOT_READY, self::READY, self::QUEUED, self::CREATING, self::CREATED, self::CREATE_FAILED_RETRYABLE, self::CREATE_FAILED_PERMANENT, self::LABEL_READY, self::PICKUP_PENDING, self::IN_TRANSIT, self::DELIVERY_FAILED, self::DELIVERED, self::RETURNING, self::RETURNED, self::CANCEL_PENDING, self::CANCELLED, self::RECONCILIATION_PENDING, self::RECONCILED );
	}

	public static function normalize( $state ): string {
		$state = sanitize_key( (string) $state );
		return in_array( $state, self::all(), true ) ? $state : self::NOT_READY;
	}

	public static function can_transition( string $from, string $to ): bool {
		$from = self::normalize( $from ); $to = self::normalize( $to );
		if ( $from === $to ) { return true; }
		$map = array(
			self::NOT_READY => array( self::READY ),
			self::READY => array( self::NOT_READY, self::QUEUED, self::CREATING ),
			self::QUEUED => array( self::READY, self::CREATING, self::CREATE_FAILED_PERMANENT ),
			self::CREATING => array( self::CREATED, self::CREATE_FAILED_RETRYABLE, self::CREATE_FAILED_PERMANENT, self::RECONCILIATION_PENDING ),
			self::CREATE_FAILED_RETRYABLE => array( self::QUEUED, self::CREATING, self::RECONCILIATION_PENDING, self::CREATE_FAILED_PERMANENT ),
			self::RECONCILIATION_PENDING => array( self::CREATED, self::RECONCILED, self::CREATE_FAILED_RETRYABLE, self::CREATE_FAILED_PERMANENT, self::CANCELLED ),
			self::CREATED => array( self::LABEL_READY, self::PICKUP_PENDING, self::IN_TRANSIT, self::DELIVERY_FAILED, self::DELIVERED, self::RETURNING, self::RETURNED, self::CANCEL_PENDING, self::CANCELLED, self::RECONCILIATION_PENDING ),
			self::LABEL_READY => array( self::PICKUP_PENDING, self::IN_TRANSIT, self::DELIVERY_FAILED, self::DELIVERED, self::RETURNING, self::RETURNED, self::CANCEL_PENDING, self::CANCELLED ),
			self::PICKUP_PENDING => array( self::IN_TRANSIT, self::DELIVERY_FAILED, self::DELIVERED, self::CANCEL_PENDING, self::CANCELLED, self::RETURNING, self::RETURNED ),
			self::IN_TRANSIT => array( self::DELIVERY_FAILED, self::DELIVERED, self::RETURNING, self::CANCEL_PENDING, self::CANCELLED ),
			self::DELIVERY_FAILED => array( self::IN_TRANSIT, self::RETURNING, self::RETURNED ),
			self::RETURNING => array( self::RETURNED, self::DELIVERY_FAILED ),
			self::CANCEL_PENDING => array( self::CANCELLED, self::RECONCILIATION_PENDING, self::CREATED ),
			self::DELIVERED => array( self::RECONCILIATION_PENDING, self::RECONCILED ),
			self::RETURNED => array( self::RECONCILIATION_PENDING, self::RECONCILED ),
			self::CANCELLED => array( self::RECONCILIATION_PENDING, self::RECONCILED ),
			self::RECONCILED => array(),
			self::CREATE_FAILED_PERMANENT => array( self::READY ),
		);
		return isset( $map[ $from ] ) && in_array( $to, $map[ $from ], true );
	}

	public static function is_terminal( string $state ): bool {
		return in_array( self::normalize( $state ), array( self::DELIVERED, self::RETURNED, self::CANCELLED, self::RECONCILED, self::CREATE_FAILED_PERMANENT ), true );
	}
}
