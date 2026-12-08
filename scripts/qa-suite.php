<?php
/**
 * Complete Automated QA Suite for Abou Nakhra Store.
 * Verifies WordPress, WooCommerce, CSV deduplication, RBAC, shipping, Paymob HMAC,
 * WhatsApp order creation + idempotency, stock restoration, and DB persistence.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$results = array();
$pass    = 0;
$fail    = 0;

$assert = static function ( string $name, bool $cond, string $detail = '' ) use ( &$results, &$pass, &$fail ) {
	if ( $cond ) {
		$pass++;
		$results[] = "[PASS] {$name}" . ( $detail ? " — {$detail}" : '' );
	} else {
		$fail++;
		$results[] = "[FAIL] {$name}" . ( $detail ? " — {$detail}" : '' );
	}
};

// 1. Core WP/WC & HPOS & Theme/Plugin checks
$assert( 'WP Version & Arabic Locale', 'ar' === get_locale() && is_rtl(), 'locale=' . get_locale() );
$assert( 'WooCommerce Active & EGP/EG', class_exists( 'WooCommerce' ) && 'EGP' === get_woocommerce_currency() && 'EG' === WC()->countries->get_base_country() );
$assert( 'WooCommerce HPOS Enabled', 'yes' === get_option( 'woocommerce_custom_orders_table_enabled' ) );
$assert( 'Theme & Plugin Active', 'abou-nakhra' === get_stylesheet() && is_plugin_active( 'abou-nakhra-core/abou-nakhra-core.php' ) );

// 2. Product Catalog & Variable Product check
$sample_simple = wc_get_product_id_by_sku( 'SMPL-001' );
$sample_var    = wc_get_product_id_by_sku( 'SMPL-002' );
$var_obj       = $sample_var ? wc_get_product( $sample_var ) : null;
$assert( 'Sample Simple Product Imported', $sample_simple > 0 );
$assert( 'Sample Variable Product & 3 Variations Imported', $var_obj instanceof WC_Product_Variable && 3 === count( $var_obj->get_children() ) );

// 3. CSV Re-import Deduplication Test (re-importing sample CSV must match row count cleanly and create 0)
$csv_path      = dirname( ABSPATH ) . '/data/sample-testing-catalog.csv';
$expected_rows = count( Abou_Nakhra_CSV_Import_Export::read_csv_rows( $csv_path ) );
$job           = Abou_Nakhra_CSV_Import_Export::create_job_from_file( $csv_path, 1 );
$batch         = array();
if ( ! empty( $job['ok'] ) ) {
	do {
		$batch = Abou_Nakhra_CSV_Import_Export::process_batch( $job['job_key'], 50 );
	} while ( ! empty( $batch['ok'] ) && empty( $batch['done'] ) );
}
$assert(
	'CSV Re-import SKU Deduplication',
	! empty( $batch['ok'] ) && $expected_rows > 0 && 0 === (int) $batch['created_count'] && $expected_rows === (int) $batch['updated_count'] && 0 === (int) $batch['error_count'],
	'created=' . ( $batch['created_count'] ?? -1 ) . ' updated=' . ( $batch['updated_count'] ?? -1 ) . ' expected=' . $expected_rows
);

// 4. Inventory Manual Adjustment + Ledger Attribution + Cancellation Restore
$qa_sku = 'QA-STOCK-TEST';
$qa_pid = (int) wc_get_product_id_by_sku( $qa_sku );
if ( ! $qa_pid ) {
	$qp = new WC_Product_Simple();
	$qp->set_sku( $qa_sku );
	$qp->set_name( '[عينة اختبار QA] منتج فحص المخزون' );
	$qp->set_regular_price( '250' );
	$qp->set_manage_stock( true );
	$qp->set_stock_quantity( 5 );
	$qp->set_stock_status( 'instock' );
	$qp->set_status( 'draft' ); // Hidden from storefront shoppers.
	$qa_pid = $qp->save();
}
$adj = Abou_Nakhra_Inventory::adjust_stock( $qa_pid, 1, 'تجهيز لاختبار التزامن', 'QA setup', 'manual_adjustment' );
$assert( 'Manual Stock Adjustment & Ledger Log', ! empty( $adj['ok'] ) && 1 === (int) $adj['new_qty'] );

// Reserve atomically on a QA order -> duplicate deduction blocked -> cancel restores to 1 -> duplicate restore blocked
$qa_prod  = wc_get_product( $qa_pid );
$qa_order = wc_create_order( array( 'status' => 'pending' ) );
$qa_order->add_product( $qa_prod, 1 );
$qa_order->set_billing_first_name( 'QA Tester' );
$qa_order->set_billing_phone( '+201030820303' );
$qa_order->calculate_totals();
$qa_order->save();

Abou_Nakhra_Inventory::reserve_order_stock_atomically( $qa_order, 'qa_test' );
$after_reserve = wc_get_product( $qa_pid )->get_stock_quantity();
$dup_guard     = ! apply_filters( 'woocommerce_can_reduce_order_stock', true, $qa_order );

$qa_order->update_status( 'cancelled', 'QA cancel restoration test' );
$after_cancel = wc_get_product( $qa_pid )->get_stock_quantity();
Abou_Nakhra_Inventory::maybe_restore_stock_for_order( $qa_order->get_id(), $qa_order );
$after_dup_restore = wc_get_product( $qa_pid )->get_stock_quantity();

$assert(
	'Stock Reserve, No-Duplicate-Deduct, Cancel Restore, No-Duplicate-Restore',
	0 === (int) $after_reserve && $dup_guard && 1 === (int) $after_cancel && 1 === (int) $after_dup_restore,
	"reserve={$after_reserve} cancel={$after_cancel} dup_restore={$after_dup_restore}"
);

// 5. WhatsApp Order Creation + Idempotency Key (no duplicate order)
if ( function_exists( 'wc_load_cart' ) && null === WC()->cart ) {
	wc_load_cart();
}
WC()->cart->empty_cart();
WC()->cart->add_to_cart( $sample_simple, 1 );
$idem = 'qa_wa_' . time();
$wa_1 = Abou_Nakhra_WhatsApp::create_order_from_cart(
	array(
		'name'               => 'عميل اختبار واتساب',
		'phone'              => '01030820303',
		'governorate'        => 'EG-LX',
		'city'               => 'الأقصر',
		'address'            => 'أول شارع التلفزيون',
		'landmark'           => 'بجوار بنك مصر الإسلامي',
		'target_whatsapp'    => '+201030820303',
		'shipping_zone_id'   => 'store_pickup',
		'idempotency_key'    => $idem,
	)
);
$wa_order = ! empty( $wa_1['order_id'] ) ? wc_get_order( $wa_1['order_id'] ) : null;
$wa_2     = Abou_Nakhra_WhatsApp::create_order_from_cart(
	array(
		'name'            => 'عميل اختبار واتساب',
		'phone'           => '01030820303',
		'city'            => 'الأقصر',
		'address'         => 'أول شارع التلفزيون',
		'idempotency_key' => $idem,
	)
);
// Re-fill cart briefly to trigger idempotency check when cart non-empty
WC()->cart->add_to_cart( $sample_simple, 1 );
$wa_2 = Abou_Nakhra_WhatsApp::create_order_from_cart(
	array(
		'name'            => 'عميل اختبار واتساب',
		'phone'           => '01030820303',
		'city'            => 'الأقصر',
		'address'         => 'أول شارع التلفزيون',
		'idempotency_key' => $idem,
	)
);
WC()->cart->empty_cart();

$wa_ok = ! empty( $wa_1['ok'] )
	&& $wa_order instanceof WC_Order
	&& 'pending-confirm' === $wa_order->get_status()
	&& 'whatsapp' === $wa_order->get_meta( '_an_order_channel', true )
	&& ! empty( $wa_2['duplicate'] )
	&& (int) $wa_2['order_id'] === (int) $wa_1['order_id'];

if ( $wa_order instanceof WC_Order ) {
	$wa_order->update_status( 'cancelled', 'QA cleanup restores sample stock' );
}
$assert( 'WhatsApp Order Pre-Creation (pending-confirm) & Duplicate Prevention', $wa_ok );

// 6. Shipping Configuration & Free Threshold Calculation
$orig_zones = Abou_Nakhra_Shipping::get_zones( false );
$test_zones = $orig_zones;
foreach ( $test_zones as &$tz ) {
	if ( 'inside_city' === $tz['id'] ) {
		$tz['cost']           = 45;
		$tz['free_threshold'] = 2000;
		$tz['enabled']        = true;
	}
}
unset( $tz );
Abou_Nakhra_Shipping::save_zones( $test_zones );
$r_paid   = Abou_Nakhra_Shipping::resolve_zone_rate( 'inside_city', 'EG-LX', 500 );
$r_free   = Abou_Nakhra_Shipping::resolve_zone_rate( 'inside_city', 'EG-LX', 2500 );
$r_pickup = Abou_Nakhra_Shipping::resolve_zone_rate( 'store_pickup', 'EG-LX', 500 );
// Restore default un-fabricated pricing state
Abou_Nakhra_Shipping::save_zones( $orig_zones );

$assert(
	'Shipping Calculation & Free-Shipping Threshold & Pickup',
	$r_paid && 45.0 === (float) $r_paid['cost'] && $r_free && 0.0 === (float) $r_free['cost'] && $r_pickup && 0.0 === (float) $r_pickup['cost'],
	'paid=' . ( $r_paid['cost'] ?? 'x' ) . ' free=' . ( $r_free['cost'] ?? 'x' ) . ' pickup=' . ( $r_pickup['cost'] ?? 'x' )
);

// 7. Paymob HMAC-SHA512 Verification
$orig_settings = Abou_Nakhra_Store_Settings::get_all();
Abou_Nakhra_Store_Settings::update( array( 'paymob_hmac_secret' => 'qa_test_hmac_secret_123' ) );
$obj = array(
	'amount_cents' => 10000, 'created_at' => '2026-12-08T10:00:00', 'currency' => 'EGP',
	'error_occured' => false, 'has_parent_transaction' => false, 'id' => 999111,
	'integration_id' => 12345, 'is_3d_secure' => true, 'is_auth' => false,
	'is_capture' => false, 'is_refunded' => false, 'is_standalone_payment' => true,
	'is_voided' => false, 'order' => array( 'id' => 555666 ), 'owner' => 1,
	'pending' => false, 'source_data' => array( 'pan' => '2345', 'sub_type' => 'MasterCard', 'type' => 'card' ),
	'success' => true,
);
$concat   = '100002026-12-08T10:00:00EGPfalsefalse99911112345truefalsefalsefalsetruefalse5556661false2345MasterCardcardtrue';
$sig_ok   = hash_hmac( 'sha512', $concat, 'qa_test_hmac_secret_123' );
$hmac_res = Abou_Nakhra_Payment_Paymob::verify_hmac( $obj, $sig_ok ) && ! Abou_Nakhra_Payment_Paymob::verify_hmac( $obj, 'tampered' );
update_option( Abou_Nakhra_Store_Settings::OPTION_KEY, $orig_settings, false );
$assert( 'Paymob HMAC-SHA512 Verification & Tamper Rejection', $hmac_res );

// 8. RBAC Least-Privilege Roles
$ord_role = get_role( Abou_Nakhra_Roles::ROLE_ORDERS_MANAGER );
$inv_role = get_role( Abou_Nakhra_Roles::ROLE_INVENTORY_MANAGER );
$rbac_ok  = $ord_role && $ord_role->has_cap( 'abou_manage_orders' ) && ! $ord_role->has_cap( 'abou_manage_inventory' ) && ! $ord_role->has_cap( 'abou_manage_settings' ) && ! $ord_role->has_cap( 'install_plugins' )
	&& $inv_role && $inv_role->has_cap( 'abou_manage_inventory' ) && ! $inv_role->has_cap( 'abou_manage_orders' ) && ! $inv_role->has_cap( 'abou_manage_settings' ) && ! $inv_role->has_cap( 'install_plugins' );
$assert( 'Employee RBAC Least-Privilege Isolation', $rbac_ok );

// 9. Print summary + QA product id for external concurrency test
echo implode( "\n", $results ) . "\n";
echo "QA_SUMMARY: pass={$pass} fail={$fail} qa_pid={$qa_pid}\n";
