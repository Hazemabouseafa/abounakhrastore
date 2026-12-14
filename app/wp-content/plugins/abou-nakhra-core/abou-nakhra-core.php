<?php
/**
 * Plugin Name: Abou Nakhra Core
 * Plugin URI: https://abou-nakhra-store.local
 * Description: Core commerce engine for سنتر أبو نخرة (Inventory ledger, Egyptian orders & statuses, WhatsApp orders, configurable shipping zones, Paymob readiness, CSV/Excel import-export, Arabic admin & RBAC).
 * Version: 1.1.0
 * Author: Abou Nakhra Engineering
 * Text Domain: abou-nakhra-core
 * Requires at least: 6.4
 * Requires PHP: 8.2
 * WC requires at least: 8.0
 * WC tested up to: 11.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ABOU_NAKHRA_CORE_VERSION', '1.1.0' );
define( 'ABOU_NAKHRA_CORE_FILE', __FILE__ );
define( 'ABOU_NAKHRA_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'ABOU_NAKHRA_CORE_URL', plugin_dir_url( __FILE__ ) );

// Declare WooCommerce HPOS (High-Performance Order Storage) & Cart/Checkout Blocks compatibility.
add_action( 'before_woocommerce_init', static function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-store-settings.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-homepage-settings.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-roles.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-inventory.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-orders.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-whatsapp.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-shipping.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-payment-paymob.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-csv-import-export.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-url-product-importer.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-wishlist.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-rest-api.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-admin-customizer.php';
require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-admin.php';

final class Abou_Nakhra_Core {

	private static ?self $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		register_activation_hook( __FILE__, array( __CLASS__, 'activate' ) );
		add_action( 'plugins_loaded', array( $this, 'init' ), 20 );
	}

	public static function activate(): void {
		self::create_tables();
		Abou_Nakhra_Store_Settings::seed_defaults();
		Abou_Nakhra_Homepage_Settings::seed_defaults();
		Abou_Nakhra_Homepage_Settings::ensure_default_categories();
		Abou_Nakhra_Roles::register_roles();
		Abou_Nakhra_Shipping::seed_default_zones();
		update_option( 'abou_nakhra_db_version', ABOU_NAKHRA_CORE_VERSION );
		flush_rewrite_rules();
	}

	public static function create_tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();

		$stock_table = $wpdb->prefix . 'an_stock_movements';
		$sql_stock   = "CREATE TABLE {$stock_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			product_id BIGINT UNSIGNED NOT NULL,
			variation_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			sku VARCHAR(120) NOT NULL DEFAULT '',
			previous_qty INT NULL,
			qty_delta INT NOT NULL DEFAULT 0,
			new_qty INT NULL,
			reason VARCHAR(191) NOT NULL DEFAULT '',
			note TEXT NULL,
			order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			source VARCHAR(40) NOT NULL DEFAULT 'manual',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_product (product_id, created_at),
			KEY idx_order (order_id),
			KEY idx_source (source)
		) {$charset};";

		$import_table = $wpdb->prefix . 'an_import_jobs';
		$sql_import   = "CREATE TABLE {$import_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			job_key VARCHAR(64) NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			file_path TEXT NOT NULL,
			total_rows INT UNSIGNED NOT NULL DEFAULT 0,
			processed_rows INT UNSIGNED NOT NULL DEFAULT 0,
			created_count INT UNSIGNED NOT NULL DEFAULT 0,
			updated_count INT UNSIGNED NOT NULL DEFAULT 0,
			error_count INT UNSIGNED NOT NULL DEFAULT 0,
			status VARCHAR(24) NOT NULL DEFAULT 'pending',
			errors_json LONGTEXT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY idx_job_key (job_key)
		) {$charset};";

		$txn_table = $wpdb->prefix . 'an_payment_transactions';
		$sql_txn   = "CREATE TABLE {$txn_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			order_id BIGINT UNSIGNED NOT NULL,
			provider VARCHAR(32) NOT NULL DEFAULT 'paymob',
			provider_txn_id VARCHAR(128) NOT NULL,
			amount_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
			currency VARCHAR(10) NOT NULL DEFAULT 'EGP',
			status VARCHAR(32) NOT NULL DEFAULT 'pending',
			payload_json LONGTEXT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY idx_provider_txn (provider, provider_txn_id),
			KEY idx_order_id (order_id)
		) {$charset};";

		dbDelta( $sql_stock );
		dbDelta( $sql_import );
		dbDelta( $sql_txn );
	}

	public function init(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', static function () {
				echo '<div class="notice notice-error"><p>' . esc_html__( 'إضافة سنتر أبو نخرة تتطلب تفعيل WooCommerce أولاً.', 'abou-nakhra-core' ) . '</p></div>';
			} );
			return;
		}

		// Ensure tables/roles exist even if plugin was activated via filesystem copy.
		if ( get_option( 'abou_nakhra_db_version' ) !== ABOU_NAKHRA_CORE_VERSION ) {
			self::activate();
		}

		Abou_Nakhra_Roles::init();
		Abou_Nakhra_Homepage_Settings::init();
		Abou_Nakhra_Inventory::init();
		Abou_Nakhra_Orders::init();
		Abou_Nakhra_WhatsApp::init();
		Abou_Nakhra_Shipping::init();
		Abou_Nakhra_Payment_Paymob::init();
		Abou_Nakhra_CSV_Import_Export::init();
		Abou_Nakhra_Wishlist::init();
		Abou_Nakhra_REST_API::init();
		Abou_Nakhra_Admin_Customizer::init();
		Abou_Nakhra_Admin::init();
	}
}

Abou_Nakhra_Core::instance();
