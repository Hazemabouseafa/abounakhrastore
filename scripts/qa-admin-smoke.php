<?php
/**
 * Admin Screen Render & Export Smoke Verification.
 * Runs as administrator inside WP-CLI to verify all 7 Arabic admin screens render without errors.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_set_current_user( 1 );
if ( function_exists( 'set_current_screen' ) ) {
	set_current_screen( 'toplevel_page_abou-nakhra-dashboard' );
}

$screens = array(
	'dashboard' => array( 'Abou_Nakhra_Admin', 'render_dashboard_page' ),
	'inventory' => array( 'Abou_Nakhra_Admin', 'render_inventory_page' ),
	'csv'       => array( 'Abou_Nakhra_Admin', 'render_csv_page' ),
	'ledger'    => array( 'Abou_Nakhra_Admin', 'render_ledger_page' ),
	'orders'    => array( 'Abou_Nakhra_Admin', 'render_orders_page' ),
	'shipping'  => array( 'Abou_Nakhra_Admin', 'render_shipping_page' ),
	'settings'  => array( 'Abou_Nakhra_Admin', 'render_settings_page' ),
);

foreach ( $screens as $name => $cb ) {
	ob_start();
	call_user_func( $cb );
	$html = (string) ob_get_clean();
	echo "ADMIN_SCREEN_{$name}: len=" . strlen( $html ) . ' ok=' . ( str_contains( $html, 'an-admin-wrap' ) ? '1' : '0' ) . "\n";
}

// Verify Paymob missing credentials report cleanly when unconfigured.
$missing = Abou_Nakhra_Payment_Paymob::missing_credentials();
echo 'PAYMOB_MISSING_COUNT=' . count( $missing ) . ' (' . implode( ', ', $missing ) . ")\n";
