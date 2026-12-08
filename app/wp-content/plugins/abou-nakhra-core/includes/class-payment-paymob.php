<?php
/**
 * Paymob Egyptian Payment Gateway Readiness (Test Mode + HMAC Webhook + Idempotent Ledger).
 * Does NOT execute live payments when credentials are absent; prepares complete architecture.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_Payment_Paymob {

	public static function init(): void {
		add_filter( 'woocommerce_payment_gateways', array( __CLASS__, 'register_gateway' ) );
		add_action( 'plugins_loaded', array( __CLASS__, 'define_gateway_class' ), 25 );
	}

	public static function is_configured(): bool {
		$s = Abou_Nakhra_Store_Settings::get_all();
		return '' !== trim( (string) $s['paymob_api_key'] )
			&& '' !== trim( (string) $s['paymob_integration_id'] )
			&& '' !== trim( (string) $s['paymob_iframe_id'] )
			&& '' !== trim( (string) $s['paymob_hmac_secret'] );
	}

	public static function missing_credentials(): array {
		$s       = Abou_Nakhra_Store_Settings::get_all();
		$missing = array();
		if ( '' === trim( (string) $s['paymob_api_key'] ) ) {
			$missing[] = 'Paymob API Key';
		}
		if ( '' === trim( (string) $s['paymob_integration_id'] ) ) {
			$missing[] = 'Paymob Integration ID';
		}
		if ( '' === trim( (string) $s['paymob_iframe_id'] ) ) {
			$missing[] = 'Paymob iFrame ID';
		}
		if ( '' === trim( (string) $s['paymob_hmac_secret'] ) ) {
			$missing[] = 'Paymob HMAC Secret';
		}
		return $missing;
	}

	public static function register_gateway( array $gateways ): array {
		$gateways[] = 'WC_Gateway_Abou_Nakhra_Paymob';
		return $gateways;
	}

	public static function define_gateway_class(): void {
		require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-payment-paymob-gateway.php';
	}

	/**
	 * Verify Paymob HMAC-SHA512 signature per Paymob Accept spec.
	 */
	public static function verify_hmac( array $obj, string $provided_hmac ): bool {
		$secret = (string) Abou_Nakhra_Store_Settings::get( 'paymob_hmac_secret', '' );
		if ( '' === $secret || '' === $provided_hmac ) {
			return false;
		}
		$bool_str = static fn( $val ) => ( true === $val || 'true' === $val || 1 === $val || '1' === $val ) ? 'true' : 'false';

		$concat = (string) ( $obj['amount_cents'] ?? '' )
			. (string) ( $obj['created_at'] ?? '' )
			. (string) ( $obj['currency'] ?? '' )
			. $bool_str( $obj['error_occured'] ?? false )
			. $bool_str( $obj['has_parent_transaction'] ?? false )
			. (string) ( $obj['id'] ?? '' )
			. (string) ( $obj['integration_id'] ?? '' )
			. $bool_str( $obj['is_3d_secure'] ?? false )
			. $bool_str( $obj['is_auth'] ?? false )
			. $bool_str( $obj['is_capture'] ?? false )
			. $bool_str( $obj['is_refunded'] ?? false )
			. $bool_str( $obj['is_standalone_payment'] ?? false )
			. $bool_str( $obj['is_voided'] ?? false )
			. (string) ( $obj['order']['id'] ?? '' )
			. (string) ( $obj['owner'] ?? '' )
			. $bool_str( $obj['pending'] ?? false )
			. (string) ( $obj['source_data']['pan'] ?? '' )
			. (string) ( $obj['source_data']['sub_type'] ?? '' )
			. (string) ( $obj['source_data']['type'] ?? '' )
			. $bool_str( $obj['success'] ?? false );

		$expected = hash_hmac( 'sha512', $concat, $secret );
		return hash_equals( strtolower( $expected ), strtolower( $provided_hmac ) );
	}

	/**
	 * Idempotent server-side Paymob webhook callback processor.
	 */
	public static function process_webhook( array $payload, string $hmac_query ): array {
		$obj = isset( $payload['obj'] ) && is_array( $payload['obj'] ) ? $payload['obj'] : $payload;
		if ( ! self::verify_hmac( $obj, $hmac_query ) ) {
			return array( 'ok' => false, 'code' => 401, 'error' => 'Invalid Paymob HMAC signature.' );
		}

		$txn_id       = sanitize_text_field( (string) ( $obj['id'] ?? '' ) );
		$merchant_ref = sanitize_text_field( (string) ( $obj['order']['merchant_order_id'] ?? '' ) );
		$order_id     = absint( explode( '-', $merchant_ref )[0] ?? 0 );
		$success      = ! empty( $obj['success'] ) && 'false' !== $obj['success'];
		$amount_cents = absint( $obj['amount_cents'] ?? 0 );
		$currency     = sanitize_text_field( (string) ( $obj['currency'] ?? 'EGP' ) );

		if ( '' === $txn_id || ! $order_id ) {
			return array( 'ok' => false, 'code' => 400, 'error' => 'Missing transaction or order reference.' );
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return array( 'ok' => false, 'code' => 404, 'error' => 'Order not found.' );
		}

		global $wpdb;
		$table    = $wpdb->prefix . 'an_payment_transactions';
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, status FROM {$table} WHERE provider = 'paymob' AND provider_txn_id = %s LIMIT 1",
				$txn_id
			),
			ARRAY_A
		);

		// Idempotency: ignore already-processed callback for same provider_txn_id.
		if ( $existing ) {
			return array(
				'ok'        => true,
				'duplicate' => true,
				'order_id'  => $order_id,
				'status'    => $existing['status'],
			);
		}

		$expected_cents = (int) round( (float) $order->get_total() * 100 );
		if ( $success && $amount_cents < $expected_cents ) {
			$order->add_order_note( sprintf( 'تحذير Paymob: المبلغ المدفوع (%d) أقل من المطلوب (%d).', $amount_cents, $expected_cents ) );
			$order->update_status( 'on-hold', 'فرق مبلغ في عملية الدفع الإلكتروني.' );
			$status_label = 'amount_mismatch';
		} elseif ( $success ) {
			$order->payment_complete( $txn_id );
			$order->update_meta_data( '_an_paymob_txn_id', $txn_id );
			$order->add_order_note( sprintf( 'تم تأكيد الدفع الإلكتروني عبر Paymob — رقم العملية: %s', $txn_id ) );
			$order->save();
			$status_label = 'paid';
		} else {
			$order->update_meta_data( '_an_paymob_txn_id', $txn_id );
			$order->update_status( 'failed', sprintf( 'فشل الدفع عبر Paymob — رقم العملية: %s', $txn_id ) );
			$status_label = 'failed';
		}

		$wpdb->insert(
			$table,
			array(
				'order_id'        => $order_id,
				'provider'        => 'paymob',
				'provider_txn_id' => $txn_id,
				'amount_cents'    => $amount_cents,
				'currency'        => $currency,
				'status'          => $status_label,
				'payload_json'    => wp_json_encode( $obj ),
				'created_at'      => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s' )
		);

		return array(
			'ok'       => true,
			'order_id' => $order_id,
			'txn_id'   => $txn_id,
			'status'   => $status_label,
		);
	}
}
