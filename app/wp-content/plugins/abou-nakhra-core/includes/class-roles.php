<?php
/**
 * Granular Role-Based & Per-User Access Control (RBAC + Ownership Guard) & Login Throttling.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_Roles {

	public const ROLE_ORDERS_MANAGER    = 'abou_orders_manager';
	public const ROLE_INVENTORY_MANAGER = 'abou_inventory_manager';
	public const ROLE_CUSTOM_STAFF      = 'abou_custom_staff';

	public const META_CUSTOM_ENABLED = '_an_custom_perms_enabled';
	public const META_PERMISSIONS    = '_an_custom_permissions';

	public static function init(): void {
		add_filter( 'authenticate', array( __CLASS__, 'check_login_rate_limit' ), 30, 2 );
		add_action( 'wp_login_failed', array( __CLASS__, 'record_failed_login' ) );
		add_action( 'wp_login', array( __CLASS__, 'clear_failed_login' ), 10, 2 );
		add_action( 'admin_init', array( __CLASS__, 'ensure_admin_caps' ) );
		add_filter( 'woocommerce_prevent_admin_access', array( __CLASS__, 'allow_staff_wp_admin' ) );
		add_filter( 'woocommerce_disable_admin_bar', array( __CLASS__, 'allow_staff_wp_admin' ) );
		add_filter( 'map_meta_cap', array( __CLASS__, 'enforce_product_ownership_caps' ), 20, 4 );
		add_filter( 'woocommerce_rest_check_permissions', array( __CLASS__, 'enforce_wc_rest_ownership' ), 20, 4 );
	}

	/**
	 * Canonical granular permission definitions exposed in the Arabic Users & Permissions panel.
	 */
	public static function get_permission_definitions(): array {
		return array(
			'create_products'     => array(
				'group' => 'المنتجات (إنشاء / تعديل / حذف)',
				'label' => 'إنشاء وإضافة منتجات جديدة',
				'desc'  => 'إضافة منتجات يدوياً من لوحة التحكم',
			),
			'import_from_url'     => array(
				'group' => 'أدوات سحب المنتجات من المواقع',
				'label' => 'استخدام أيقونة سحب المنتجات من الروابط (URL)',
				'desc'  => 'إظهار واستخدام أداة سحب المنتجات من أي رابط متجر خارجي',
			),
			'import_from_amazon'  => array(
				'group' => 'أدوات سحب المنتجات من المواقع',
				'label' => 'استخدام أيقونة سحب المنتجات من Amazon',
				'desc'  => 'إظهار واستخدام أداة سحب المنتجات من أمازون عبر الرابط أو ASIN',
			),
			'edit_own_products'   => array(
				'group' => 'المنتجات (إنشاء / تعديل / حذف)',
				'label' => 'تعديل منتجاته فقط',
				'desc'  => 'تعديل المنتجات التي قام هذا المستخدم بإنشائها فقط',
			),
			'edit_all_products'   => array(
				'group' => 'المنتجات (إنشاء / تعديل / حذف)',
				'label' => 'تعديل جميع المنتجات',
				'desc'  => 'تعديل أي منتج بالمتجر حتى لو أضافه مستخدم آخر',
			),
			'delete_own_products' => array(
				'group' => 'المنتجات (إنشاء / تعديل / حذف)',
				'label' => 'حذف المنتجات التي قام بإنشائها فقط',
				'desc'  => 'إزالة المنتجات الخاصة به فقط دون المساس بمنتجات الآخرين',
			),
			'delete_all_products' => array(
				'group' => 'المنتجات (إنشاء / تعديل / حذف)',
				'label' => 'حذف جميع المنتجات بالمتجر',
				'desc'  => 'صلاحية إزالة وحذف أي منتج في المتجر',
			),
			'manage_stock'        => array(
				'group' => 'المخزون والأقسام',
				'label' => 'إدارة كميات المخزون وسجل الحركات',
				'desc'  => 'تعديل أرصدة المخزون ومراجعة سجل الحركات',
			),
			'manage_categories'   => array(
				'group' => 'المخزون والأقسام',
				'label' => 'إدارة وترتيب الأقسام',
				'desc'  => 'إضافة وتعديل وترتيب وحذف أقسام المتجر',
			),
			'import_export'       => array(
				'group' => 'المخزون والأقسام',
				'label' => 'استيراد وتصدير CSV / Excel',
				'desc'  => 'استيراد وتصدير الكتالوج بالدفعات',
			),
			'manage_orders'       => array(
				'group' => 'المبيعات والواجهة والإعدادات',
				'label' => 'إدارة الطلبات والفواتير',
				'desc'  => 'مراجعة الطلبات وتغيير الحالات وطباعة الفواتير',
			),
			'manage_shipping'     => array(
				'group' => 'المبيعات والواجهة والإعدادات',
				'label' => 'إدارة الشحن والمحافظات',
				'desc'  => 'إضافة وتعديل مناطق وأسعار التوصيل',
			),
			'manage_homepage'     => array(
				'group' => 'المبيعات والواجهة والإعدادات',
				'label' => 'تخصيص الصفحة الرئيسية',
				'desc'  => 'تعديل الهيرو، الشريط المتحرك، الكاروسيلات، والبطاقات',
			),
			'manage_settings'     => array(
				'group' => 'المبيعات والواجهة والإعدادات',
				'label' => 'إعدادات المتجر والدفع وواتساب',
				'desc'  => 'تعديل بيانات المتجر وأرقام واتساب وبوابة الدفع',
			),
		);
	}

	/**
	 * All custom WordPress capabilities managed per user by this plugin.
	 */
	public static function get_all_managed_caps(): array {
		return array(
			'abou_view_dashboard',
			'abou_view_products_menu',
			'abou_create_products',
			'abou_import_url',
			'abou_import_amazon',
			'abou_edit_own_products',
			'abou_edit_all_products',
			'abou_delete_own_products',
			'abou_delete_all_products',
			'abou_manage_stock',
			'abou_manage_categories',
			'abou_manage_homepage',
			'abou_manage_inventory',
			'abou_import_export',
			'abou_manage_orders',
			'abou_manage_shipping',
			'abou_manage_settings',
			'abou_manage_users',
			'upload_files',
			'edit_products',
			'read_product',
			'publish_products',
			'edit_published_products',
			'edit_others_products',
			'delete_products',
			'delete_published_products',
			'delete_others_products',
			'assign_product_terms',
			'manage_product_terms',
			'edit_shop_orders',
			'read_shop_order',
			'edit_others_shop_orders',
			'read_private_shop_orders',
			'publish_shop_orders',
			'manage_woocommerce_orders',
		);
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
				'abou_view_products_menu'  => true,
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

		// Custom Staff: base role controlled strictly via per-user granular capabilities.
		remove_role( self::ROLE_CUSTOM_STAFF );
		add_role(
			self::ROLE_CUSTOM_STAFF,
			'موظف بصلاحيات مخصصة — سنتر أبو نخرة',
			array(
				'read'                => true,
				'abou_view_dashboard' => true,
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
			'abou_view_products_menu',
			'abou_manage_orders',
			'abou_manage_inventory',
			'abou_import_export',
			'abou_manage_shipping',
			'abou_manage_settings',
			'abou_manage_users',
			'abou_create_products',
			'abou_import_url',
			'abou_import_amazon',
			'abou_edit_own_products',
			'abou_edit_all_products',
			'abou_delete_own_products',
			'abou_delete_all_products',
			'abou_manage_stock',
			'abou_manage_categories',
			'abou_manage_homepage',
		) as $cap ) {
			if ( ! $admin->has_cap( $cap ) ) {
				$admin->add_cap( $cap );
			}
		}
	}

	/**
	 * Resolve effective user ID (defaults to current logged-in user).
	 */
	private static function uid( int $user_id = 0 ): int {
		return $user_id > 0 ? $user_id : get_current_user_id();
	}

	private static function is_admin_user( int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		return $uid > 0 && user_can( $uid, 'manage_options' );
	}

	public static function user_has_custom_perms( int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		return $uid > 0 && '1' === (string) get_user_meta( $uid, self::META_CUSTOM_ENABLED, true );
	}

	/**
	 * Retrieve active granular permission keys for UI display or auditing.
	 */
	public static function get_user_permissions( int $user_id ): array {
		$defs = array_keys( self::get_permission_definitions() );
		if ( self::is_admin_user( $user_id ) ) {
			return $defs;
		}

		if ( self::user_has_custom_perms( $user_id ) ) {
			$saved = get_user_meta( $user_id, self::META_PERMISSIONS, true );
			$saved = is_array( $saved ) ? array_values( array_intersect( $defs, $saved ) ) : array();
			return $saved;
		}

		// Legacy role mapping when user wasn't configured individually yet.
		$mapped = array();
		if ( user_can( $user_id, 'abou_manage_inventory' ) ) {
			$mapped = array_merge(
				$mapped,
				array( 'create_products', 'import_from_url', 'import_from_amazon', 'edit_own_products', 'edit_all_products', 'delete_own_products', 'delete_all_products', 'manage_stock', 'manage_categories' )
			);
		}
		if ( user_can( $user_id, 'abou_import_export' ) ) {
			$mapped[] = 'import_export';
		}
		if ( user_can( $user_id, 'abou_manage_orders' ) ) {
			$mapped[] = 'manage_orders';
		}
		if ( user_can( $user_id, 'abou_manage_shipping' ) ) {
			$mapped[] = 'manage_shipping';
		}
		if ( user_can( $user_id, 'abou_manage_settings' ) ) {
			$mapped[] = 'manage_homepage';
			$mapped[] = 'manage_settings';
		}

		return array_values( array_unique( array_intersect( $defs, $mapped ) ) );
	}

	/**
	 * Assign and sync granular permission keys onto a non-administrator WordPress user.
	 */
	public static function apply_user_permissions( int $user_id, array $perm_keys ): bool {
		$user = get_userdata( $user_id );
		if ( ! $user instanceof WP_User ) {
			return false;
		}
		if ( user_can( $user_id, 'manage_options' ) ) {
			return false;
		}

		$valid_defs = array_keys( self::get_permission_definitions() );
		$granted    = array_values( array_unique( array_intersect( $valid_defs, array_map( 'sanitize_key', $perm_keys ) ) ) );

		// Wipe previous managed caps on user before applying exact selection.
		foreach ( self::get_all_managed_caps() as $mcap ) {
			$user->remove_cap( $mcap );
		}

		update_user_meta( $user_id, self::META_CUSTOM_ENABLED, '1' );
		update_user_meta( $user_id, self::META_PERMISSIONS, $granted );

		if ( empty( $granted ) ) {
			return true;
		}

		$caps = array(
			'read'                => true,
			'abou_view_dashboard' => true,
		);

		$has_product_area = false;
		if ( in_array( 'create_products', $granted, true ) ) {
			$caps['abou_create_products'] = true;
			$caps['upload_files']         = true;
			$caps['edit_products']        = true;
			$caps['publish_products']     = true;
			$caps['read_product']         = true;
			$caps['assign_product_terms'] = true;
			$has_product_area             = true;
		}
		if ( in_array( 'import_from_url', $granted, true ) ) {
			$caps['abou_import_url']      = true;
			$caps['upload_files']         = true;
			$caps['edit_products']        = true;
			$caps['publish_products']     = true;
			$caps['read_product']         = true;
			$caps['assign_product_terms'] = true;
		}
		if ( in_array( 'import_from_amazon', $granted, true ) ) {
			$caps['abou_import_amazon']   = true;
			$caps['upload_files']         = true;
			$caps['edit_products']        = true;
			$caps['publish_products']     = true;
			$caps['read_product']         = true;
			$caps['assign_product_terms'] = true;
		}
		if ( in_array( 'edit_own_products', $granted, true ) ) {
			$caps['abou_edit_own_products']  = true;
			$caps['upload_files']            = true;
			$caps['edit_products']           = true;
			$caps['edit_published_products'] = true;
			$caps['read_product']            = true;
			$caps['assign_product_terms']    = true;
			$has_product_area                = true;
		}
		if ( in_array( 'edit_all_products', $granted, true ) ) {
			$caps['abou_edit_own_products']  = true;
			$caps['abou_edit_all_products']  = true;
			$caps['upload_files']            = true;
			$caps['edit_products']           = true;
			$caps['edit_published_products'] = true;
			$caps['edit_others_products']    = true;
			$caps['read_product']            = true;
			$caps['assign_product_terms']    = true;
			$has_product_area                = true;
		}
		if ( in_array( 'delete_own_products', $granted, true ) ) {
			$caps['abou_delete_own_products']  = true;
			$caps['delete_products']           = true;
			$caps['delete_published_products'] = true;
			$caps['read_product']              = true;
			$has_product_area                  = true;
		}
		if ( in_array( 'delete_all_products', $granted, true ) ) {
			$caps['abou_delete_own_products']  = true;
			$caps['abou_delete_all_products']  = true;
			$caps['delete_products']           = true;
			$caps['delete_published_products'] = true;
			$caps['delete_others_products']    = true;
			$caps['read_product']              = true;
			$has_product_area                  = true;
		}
		if ( in_array( 'manage_stock', $granted, true ) ) {
			$caps['abou_manage_stock']     = true;
			$caps['abou_manage_inventory'] = true;
			$caps['read_product']          = true;
			$has_product_area              = true;
		}
		if ( $has_product_area ) {
			$caps['abou_view_products_menu'] = true;
		}
		if ( in_array( 'manage_categories', $granted, true ) ) {
			$caps['abou_manage_categories'] = true;
			$caps['manage_product_terms']   = true;
			$caps['upload_files']           = true;
		}
		if ( in_array( 'import_export', $granted, true ) ) {
			$caps['abou_import_export'] = true;
		}
		if ( in_array( 'manage_orders', $granted, true ) ) {
			$caps['abou_manage_orders']        = true;
			$caps['edit_shop_orders']          = true;
			$caps['read_shop_order']           = true;
			$caps['edit_others_shop_orders']   = true;
			$caps['read_private_shop_orders']  = true;
			$caps['publish_shop_orders']       = true;
			$caps['manage_woocommerce_orders'] = true;
		}
		if ( in_array( 'manage_shipping', $granted, true ) ) {
			$caps['abou_manage_shipping'] = true;
		}
		if ( in_array( 'manage_homepage', $granted, true ) ) {
			$caps['abou_manage_homepage'] = true;
			$caps['upload_files']         = true;
		}
		if ( in_array( 'manage_settings', $granted, true ) ) {
			$caps['abou_manage_settings'] = true;
			$caps['abou_manage_homepage'] = true;
			$caps['upload_files']         = true;
		}

		foreach ( $caps as $cap_key => $flag ) {
			if ( $flag ) {
				$user->add_cap( $cap_key, true );
			}
		}

		return true;
	}

	// =========================================================================
	// UNIFIED CAPABILITY & OWNERSHIP CHECKS
	// =========================================================================

	public static function can_manage_users( int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		return $uid > 0 && ( self::is_admin_user( $uid ) || user_can( $uid, 'abou_manage_users' ) );
	}

	private static function has_custom_or_inventory_cap( string $custom_cap, int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		if ( $uid <= 0 ) {
			return false;
		}
		if ( self::is_admin_user( $uid ) ) {
			return true;
		}
		if ( self::user_has_custom_perms( $uid ) ) {
			return user_can( $uid, $custom_cap );
		}
		return user_can( $uid, 'abou_manage_inventory' ) || user_can( $uid, $custom_cap );
	}

	public static function can_create_products( int $user_id = 0 ): bool {
		return self::has_custom_or_inventory_cap( 'abou_create_products', $user_id );
	}

	public static function can_import_url( int $user_id = 0 ): bool {
		return self::has_custom_or_inventory_cap( 'abou_import_url', $user_id );
	}

	public static function can_import_amazon( int $user_id = 0 ): bool {
		return self::has_custom_or_inventory_cap( 'abou_import_amazon', $user_id );
	}

	public static function can_edit_product( int $product_id, int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		if ( $uid <= 0 || $product_id <= 0 ) {
			return false;
		}
		if ( self::is_admin_user( $uid ) ) {
			return true;
		}
		$owner_pid = ( 'product_variation' === get_post_type( $product_id ) )
			? (int) wp_get_post_parent_id( $product_id )
			: $product_id;
		$is_owner  = (int) get_post_field( 'post_author', $owner_pid ) === $uid;

		if ( self::user_has_custom_perms( $uid ) ) {
			if ( user_can( $uid, 'abou_edit_all_products' ) ) {
				return true;
			}
			if ( 'auto-draft' === get_post_status( $owner_pid ) && $is_owner && self::can_create_products( $uid ) ) {
				return true;
			}
			return $is_owner && user_can( $uid, 'abou_edit_own_products' );
		}

		return user_can( $uid, 'abou_manage_inventory' ) || user_can( $uid, 'abou_edit_all_products' ) || ( $is_owner && user_can( $uid, 'abou_edit_own_products' ) );
	}

	public static function can_delete_product( int $product_id, int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		if ( $uid <= 0 || $product_id <= 0 ) {
			return false;
		}
		if ( self::is_admin_user( $uid ) ) {
			return true;
		}
		$owner_pid = ( 'product_variation' === get_post_type( $product_id ) )
			? (int) wp_get_post_parent_id( $product_id )
			: $product_id;
		$is_owner  = (int) get_post_field( 'post_author', $owner_pid ) === $uid;

		if ( self::user_has_custom_perms( $uid ) ) {
			if ( user_can( $uid, 'abou_delete_all_products' ) ) {
				return true;
			}
			return $is_owner && user_can( $uid, 'abou_delete_own_products' );
		}

		return user_can( $uid, 'abou_manage_inventory' ) || user_can( $uid, 'abou_delete_all_products' ) || ( $is_owner && user_can( $uid, 'abou_delete_own_products' ) );
	}

	public static function can_manage_stock( int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		if ( $uid <= 0 ) {
			return false;
		}
		if ( self::is_admin_user( $uid ) ) {
			return true;
		}
		if ( self::user_has_custom_perms( $uid ) ) {
			return user_can( $uid, 'abou_manage_stock' );
		}
		return user_can( $uid, 'abou_manage_inventory' ) || user_can( $uid, 'abou_manage_stock' );
	}

	public static function can_access_products_area( int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		if ( $uid <= 0 ) {
			return false;
		}
		if ( self::is_admin_user( $uid ) ) {
			return true;
		}
		if ( self::user_has_custom_perms( $uid ) ) {
			return user_can( $uid, 'abou_view_products_menu' )
				|| user_can( $uid, 'abou_create_products' )
				|| user_can( $uid, 'abou_edit_own_products' )
				|| user_can( $uid, 'abou_edit_all_products' )
				|| user_can( $uid, 'abou_delete_own_products' )
				|| user_can( $uid, 'abou_delete_all_products' )
				|| user_can( $uid, 'abou_manage_stock' );
		}
		return user_can( $uid, 'abou_manage_inventory' ) || user_can( $uid, 'abou_view_products_menu' );
	}

	public static function can_manage_categories( int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		if ( $uid <= 0 ) {
			return false;
		}
		if ( self::is_admin_user( $uid ) ) {
			return true;
		}
		if ( self::user_has_custom_perms( $uid ) ) {
			return user_can( $uid, 'abou_manage_categories' );
		}
		return user_can( $uid, 'abou_manage_inventory' ) || user_can( $uid, 'abou_manage_categories' );
	}

	public static function can_manage_homepage( int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		if ( $uid <= 0 ) {
			return false;
		}
		if ( self::is_admin_user( $uid ) ) {
			return true;
		}
		if ( self::user_has_custom_perms( $uid ) ) {
			return user_can( $uid, 'abou_manage_homepage' ) || user_can( $uid, 'abou_manage_settings' );
		}
		return user_can( $uid, 'abou_manage_settings' ) || user_can( $uid, 'abou_manage_homepage' );
	}

	public static function can_import_export( int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		return $uid > 0 && ( self::is_admin_user( $uid ) || user_can( $uid, 'abou_import_export' ) );
	}

	public static function can_manage_orders( int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		return $uid > 0 && ( self::is_admin_user( $uid ) || user_can( $uid, 'abou_manage_orders' ) );
	}

	public static function can_manage_shipping( int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		return $uid > 0 && ( self::is_admin_user( $uid ) || user_can( $uid, 'abou_manage_shipping' ) );
	}

	public static function can_manage_settings( int $user_id = 0 ): bool {
		$uid = self::uid( $user_id );
		return $uid > 0 && ( self::is_admin_user( $uid ) || user_can( $uid, 'abou_manage_settings' ) );
	}

	/**
	 * Allow store staff with Abou Nakhra Dashboard access to enter wp-admin (override WC customer lockout).
	 */
	public static function allow_staff_wp_admin( bool $prevent ): bool {
		if ( current_user_can( 'abou_view_dashboard' ) ) {
			return false;
		}
		return $prevent;
	}

	/**
	 * Enforce product edit/delete ownership inside WordPress core & WooCommerce admin screens.
	 */
	public static function enforce_product_ownership_caps( array $caps, string $cap, int $user_id, array $args ): array {
		if ( ! in_array( $cap, array( 'edit_post', 'edit_product', 'delete_post', 'delete_product' ), true ) ) {
			return $caps;
		}
		$post_id = isset( $args[0] ) ? (int) $args[0] : 0;
		if ( $user_id <= 0 || $post_id <= 0 ) {
			return $caps;
		}
		$ptype = get_post_type( $post_id );
		if ( ! in_array( $ptype, array( 'product', 'product_variation' ), true ) ) {
			return $caps;
		}
		if ( self::is_admin_user( $user_id ) || ! self::user_has_custom_perms( $user_id ) ) {
			return $caps;
		}

		if ( 'edit_post' === $cap || 'edit_product' === $cap ) {
			return self::can_edit_product( $post_id, $user_id ) ? array( 'exist' ) : array( 'do_not_allow' );
		}
		return self::can_delete_product( $post_id, $user_id ) ? array( 'exist' ) : array( 'do_not_allow' );
	}

	/**
	 * Enforce product ownership inside WooCommerce REST API.
	 */
	public static function enforce_wc_rest_ownership( bool $permission, string $context, int $object_id, string $post_type ): bool {
		$uid = get_current_user_id();
		if ( $uid <= 0 || self::is_admin_user( $uid ) || ! self::user_has_custom_perms( $uid ) ) {
			return $permission;
		}
		if ( ! in_array( $post_type, array( 'product', 'product_variation' ), true ) ) {
			return $permission;
		}
		if ( 'create' === $context ) {
			return self::can_create_products( $uid );
		}
		if ( 'edit' === $context && $object_id > 0 ) {
			return self::can_edit_product( $object_id, $uid );
		}
		if ( 'delete' === $context && $object_id > 0 ) {
			return self::can_delete_product( $object_id, $uid );
		}
		return $permission;
	}

	private static function client_ip_hash(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		return substr( hash( 'sha256', $ip . wp_salt( 'auth' ) ), 0, 24 );
	}

	public static function check_login_rate_limit( $user, string $username ) {
		if ( '' === trim( $username ) ) {
			return $user;
		}
		$key    = 'an_login_fail_' . self::client_ip_hash();
		$record = get_transient( $key );
		$max    = (int) Abou_Nakhra_Store_Settings::get( 'login_max_attempts', 6 );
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
