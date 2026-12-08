<?php
/**
 * Concurrent purchase worker executed in parallel processes to verify atomic stock reservation.
 * Usage: php wp-cli.phar eval-file qa-concurrent-worker.php <product_id>
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pid = isset( $args[0] ) ? absint( $args[0] ) : 0;
if ( ! $pid ) {
	echo "CONC_ERR:missing_pid\n";
	return;
}

$prod = wc_get_product( $pid );
if ( ! $prod ) {
	echo "CONC_ERR:missing_product\n";
	return;
}

$order = wc_create_order( array( 'status' => 'pending' ) );
$order->add_product( $prod, 1 );
$order->set_billing_first_name( 'QA Concurrent' );
$order->set_billing_phone( '+201030820303' );
$order->calculate_totals();
$order->save();

try {
	Abou_Nakhra_Inventory::reserve_order_stock_atomically( $order, 'qa_concurrent' );
	echo "CONC_WIN:" . $order->get_id() . "\n";
} catch ( Exception $e ) {
	$order->update_status( 'failed', 'QA concurrent stock contention blocked oversell.' );
	echo "CONC_BLOCKED:" . $e->getMessage() . "\n";
}
