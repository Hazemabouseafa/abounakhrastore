<?php
/**
 * Least-privilege Role-Based Access Control (RBAC) & Login Throttling.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_Roles {

	public const ROLE_ORDERS_MANAGER    = 'abou_orders_manager';
	public const ROLE_INVENTORY_MANAGER = 'abou_inventory_manager';

	public static function init(): void {
		add_filter( 'authenticate', array( __CLASS__, 'check_login_rate_limit' ), 30, 2 );
		add_action( 'wp_login_failed', array( __CLASS__, 'record_failed_login' ) );
		add_action( 'wp_login', array( __CLASS__, 'clear_failed_login' ), 10, 2 );
		add_action( 'admin_init', array( __CLASS__, 'ensure_admin_caps' ) );
	}

	public static function register_roles(): void {
		// Administrator gets full store management caps.
		self::ensure_admin_caps();

		// Orders Manager: orders + invoices + dashboard only. Cannot edit products/settings/plugins/users.
		remove_role( self::ROLE_ORDERS_MANAGER );
		add_role(
			self::ROLE_ORDERS_MANAGER,
			'مدير الطلبات — سنتر أبو نخرة',
			array(
				'read'                       => true,
				'abou_view_dashboard'        => true,
				'abou_manage_orders'         => true,
				'edit_shop_orders'           => true,
				'read_shop_order'            => true,
				'edit_others_shop_orders'    => true,
				'read_private_shop_orders'   => true,
				'publish_shop_orders'        => true,
				'manage_woocommerce_orders'  => true,
			)
		);

		// Inventory Manager: products + stock ledger + CSV import/export + dashboard only. Cannot access orders/payments/settings.
		remove_role( self::ROLE_INVENTORY_MANAGER );
		add_role(
			self::ROLE_INVENTORY_MANAGER,
			'مدير المخزون — سنتر أبو نخرة',
			array(
				'read'                     => true,
				'upload_files'             => true,
				'abou_view_dashboard'      => true,
				'abou_manage_inventory'    => true,
				'abou_import_export'       => true,
				'edit_products'            => true,
				'read_product'             => true,
				'edit_published_products'  => true,
				'edit_others_products'     => true,
				'publish_products'         => true,
				'assign_product_terms'     => true,
				'manage_product_terms'     => true,
			)
		);
	}

	public static function ensure_admin_caps(): void {
		$admin = get_role( 'administrator' );
		if ( ! $admin ) {
			return;
		}
		foreach ( array(
			'abou_view_dashboard',
			'abou_manage_orders',
			'abou_manage_inventory',
			'abou_import_export',
			'abou_manage_shipping',
			'abou_manage_settings',
		) as $cap ) {
			if ( ! $admin->has_cap( $cap ) ) {
				$admin->add_cap( $cap );
			}
		}
	}

	private static function client_ip_hash(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		return substr( hash( 'sha256', $ip . wp_salt( 'auth' ) ), 0, 24 );
	}

	public static function check_login_rate_limit( $user, string $username ) {
		if ( '' === trim( $username ) ) {
			return $user;
		}
		$key     = 'an_login_fail_' . self::client_ip_hash();
		$record  = get_transient( $key );
		$max     = (int) Abou_Nakhra_Store_Settings::get( 'login_max_attempts', 6 );
		if ( is_array( $record ) && (int) ( $record['count'] ?? 0 ) >= $max ) {
			return new WP_Error(
				'an_too_many_attempts',
				'تم تجاوز الحد المسموح لمحاولات تسجيل الدخول مؤقتاً. يرجى المحاولة بعد عدة دقائق.'
			);
		}
		return $user;
	}

	public static function record_failed_login( string $username ): void {
		$key     = 'an_login_fail_' . self::client_ip_hash();
		$lockmin = (int) Abou_Nakhra_Store_Settings::get( 'login_lockout_minutes', 15 );
		$record  = get_transient( $key );
		$count   = is_array( $record ) ? (int) ( $record['count'] ?? 0 ) + 1 : 1;
		set_transient( $key, array( 'count' => $count, 'user' => sanitize_user( $username ) ), $lockmin * MINUTE_IN_SECONDS );
	}

	public static function clear_failed_login( string $user_login, $user ): void {
		delete_transient( 'an_login_fail_' . self::client_ip_hash() );
	}
}
