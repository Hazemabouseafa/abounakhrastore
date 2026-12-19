<?php
/**
 * Easy Arabic Management Experience for سنتر أبو نخرة.
 * Respects least-privilege RBAC capabilities across all screens.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_Admin {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'admin_menu', array( __CLASS__, 'simplify_wp_admin' ), 999 );
		add_action( 'load-index.php', array( __CLASS__, 'redirect_wp_dashboard_to_overview' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'clean_wp_dashboard_widgets' ), 99 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_an_save_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_an_save_shipping', array( __CLASS__, 'handle_save_shipping' ) );
		add_action( 'admin_post_an_create_product_quick', array( __CLASS__, 'handle_create_product_quick' ) );
		add_action( 'admin_post_an_quick_product_update', array( __CLASS__, 'handle_quick_product_update' ) );
		add_action( 'admin_post_an_delete_product_quick', array( __CLASS__, 'handle_delete_product_quick' ) );
		add_action( 'admin_post_an_quick_order_status', array( __CLASS__, 'handle_quick_order_status' ) );
		add_action( 'admin_post_an_upload_csv_job', array( __CLASS__, 'handle_upload_csv_job' ) );
	}

	public static function register_menus(): void {
		add_menu_page(
			'سنتر أبو نخرة',
			'سنتر أبو نخرة',
			'abou_view_dashboard',
			'abou-nakhra-dashboard',
			array( __CLASS__, 'render_dashboard_page' ),
			'dashicons-store',
			3
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'النظرة العامة — سنتر أبو نخرة',
			'النظرة العامة',
			'abou_view_dashboard',
			'abou-nakhra-dashboard',
			array( __CLASS__, 'render_dashboard_page' )
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'إدارة المنتجات والمخزون',
			'المنتجات والمخزون',
			'abou_view_products_menu',
			'abou-nakhra-inventory',
			array( __CLASS__, 'render_inventory_page' )
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'إدارة الطلبات والفواتير',
			'الطلبات',
			'abou_manage_orders',
			'abou-nakhra-orders',
			array( __CLASS__, 'render_orders_page' )
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'مناطق الشحن والاستلام',
			'الشحن',
			'abou_manage_shipping',
			'abou-nakhra-shipping',
			array( __CLASS__, 'render_shipping_page' )
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'استيراد وتصدير CSV/Excel',
			'استيراد CSV',
			'abou_import_export',
			'abou-nakhra-csv',
			array( __CLASS__, 'render_csv_page' )
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'سجل حركات المخزون',
			'سجل المخزون',
			'abou_manage_inventory',
			'abou-nakhra-ledger',
			array( __CLASS__, 'render_ledger_page' )
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'إعدادات المتجر والدفع',
			'الإعدادات',
			'abou_manage_settings',
			'abou-nakhra-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Hide unused WordPress & WooCommerce clutter menus to keep the store panel simple.
	 */
	public static function simplify_wp_admin(): void {
		if ( ! current_user_can( 'abou_view_dashboard' ) ) {
			return;
		}
		remove_menu_page( 'edit.php' );
		remove_menu_page( 'edit-comments.php' );
		remove_menu_page( 'woocommerce-marketing' );
		if ( ! current_user_can( 'manage_options' ) ) {
			remove_menu_page( 'tools.php' );
		}
	}

	/**
	 * Land store staff directly on the clean Arabic Overview instead of raw WP Dashboard.
	 */
	public static function redirect_wp_dashboard_to_overview(): void {
		if ( wp_doing_ajax() || ! current_user_can( 'abou_view_dashboard' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['wp_dash'] ) ) {
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=abou-nakhra-dashboard' ) );
		exit;
	}

	/**
	 * Keep optional WP Dashboard clean if accessed explicitly with ?wp_dash=1.
	 */
	public static function clean_wp_dashboard_widgets(): void {
		if ( ! current_user_can( 'abou_view_dashboard' ) ) {
			return;
		}
		remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
		remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
		remove_meta_box( 'dashboard_right_now', 'dashboard', 'normal' );
		remove_meta_box( 'dashboard_activity', 'dashboard', 'normal' );
		remove_meta_box( 'dashboard_site_health', 'dashboard', 'normal' );
		wp_add_dashboard_widget(
			'an_dashboard_shortcut',
			'لوحة تحكم سنتر أبو نخرة المختصرة',
			static function () {
				echo '<p>إدارة المنتجات والطلبات والشحن أصبحت متاحة مباشرة من النظرة العامة المبسطة.</p>';
				echo '<p><a class="button button-primary button-hero" href="' . esc_url( admin_url( 'admin.php?page=abou-nakhra-dashboard' ) ) . '">فتح النظرة العامة وإدارة المنتجات</a></p>';
			}
		);
	}

	public static function enqueue_assets( string $hook ): void {
		if ( false === strpos( $hook, 'abou-nakhra' ) ) {
			return;
		}
		$css_file = dirname( __DIR__ ) . '/assets/admin.css';
		$js_file  = dirname( __DIR__ ) . '/assets/admin.js';
		wp_enqueue_style( 'abou-nakhra-admin', ABOU_NAKHRA_CORE_URL . 'assets/admin.css', array(), file_exists( $css_file ) ? (string) filemtime( $css_file ) : ABOU_NAKHRA_CORE_VERSION );
		wp_enqueue_script( 'abou-nakhra-admin', ABOU_NAKHRA_CORE_URL . 'assets/admin.js', array(), file_exists( $js_file ) ? (string) filemtime( $js_file ) : ABOU_NAKHRA_CORE_VERSION, true );
		wp_localize_script(
			'abou-nakhra-admin',
			'AbouNakhraAdmin',
			array(
				'restUrl' => esc_url_raw( rest_url( Abou_Nakhra_REST_API::NAMESPACE ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	private static function page_header( string $title, string $subtitle = '' ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current_page = sanitize_key( wp_unslash( $_GET['page'] ?? 'abou-nakhra-dashboard' ) );
		$current_tab  = sanitize_key( wp_unslash( $_GET['tab'] ?? 'products' ) );
		$nav_items    = array(
			array( 'slug' => 'abou-nakhra-dashboard', 'tab' => 'products', 'label' => 'النظرة العامة', 'allow' => current_user_can( 'abou_view_dashboard' ) ),
			array( 'slug' => 'abou-nakhra-dashboard', 'tab' => 'categories', 'label' => 'الأقسام والترتيب', 'allow' => Abou_Nakhra_Roles::can_manage_categories() ),
			array( 'slug' => 'abou-nakhra-dashboard', 'tab' => 'hero', 'label' => 'تخصيص الرئيسية', 'allow' => Abou_Nakhra_Roles::can_manage_homepage() ),
			array( 'slug' => 'abou-nakhra-dashboard', 'tab' => 'users', 'label' => 'المستخدمون والصلاحيات', 'allow' => Abou_Nakhra_Roles::can_manage_users() ),
			array( 'slug' => 'abou-nakhra-inventory', 'tab' => '', 'label' => 'المنتجات والمخزون', 'allow' => Abou_Nakhra_Roles::can_access_products_area() ),
			array( 'slug' => 'abou-nakhra-orders', 'tab' => '', 'label' => 'الطلبات', 'allow' => Abou_Nakhra_Roles::can_manage_orders() ),
			array( 'slug' => 'abou-nakhra-shipping', 'tab' => '', 'label' => 'الشحن', 'allow' => Abou_Nakhra_Roles::can_manage_shipping() ),
			array( 'slug' => 'abou-nakhra-csv', 'tab' => '', 'label' => 'استيراد CSV', 'allow' => Abou_Nakhra_Roles::can_import_export() ),
			array( 'slug' => 'abou-nakhra-ledger', 'tab' => '', 'label' => 'سجل المخزون', 'allow' => Abou_Nakhra_Roles::can_manage_stock() ),
			array( 'slug' => 'abou-nakhra-settings', 'tab' => '', 'label' => 'الإعدادات', 'allow' => Abou_Nakhra_Roles::can_manage_settings() ),
		);

		echo '<div class="wrap an-admin-wrap" dir="rtl">';
		echo '<div class="an-admin-head">';
		echo '<div class="an-admin-head__row"><div><h1>' . esc_html( $title ) . '</h1>';
		if ( $subtitle ) {
			echo '<p class="an-admin-sub">' . esc_html( $subtitle ) . '</p>';
		}
		echo '</div>';
		echo '<a class="an-store-btn" href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener">عرض المتجر ↗</a>';
		echo '</div>';
		echo '<nav class="an-top-nav" aria-label="تنقل سنتر أبو نخرة">';
		foreach ( $nav_items as $item ) {
			if ( empty( $item['allow'] ) ) {
				continue;
			}
			$url      = admin_url( 'admin.php?page=' . $item['slug'] );
			$is_match = ( $current_page === $item['slug'] );
			if ( '' !== $item['tab'] ) {
				$url = add_query_arg( 'tab', $item['tab'], $url );
				if ( 'abou-nakhra-dashboard' === $current_page ) {
					if ( 'hero' === $item['tab'] ) {
						$is_match = in_array( $current_tab, array( 'hero', 'ticker', 'carousels', 'spotlight', 'tiles' ), true );
					} else {
						$is_match = ( $current_tab === $item['tab'] );
					}
				}
			}
			$active = $is_match ? ' is-active' : '';
			echo '<a class="an-top-tab' . esc_attr( $active ) . '" href="' . esc_url( $url ) . '">' . esc_html( $item['label'] ) . '</a>';
		}
		echo '</nav>';
		echo '</div>';

		if ( ! empty( $_GET['an_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$msg = sanitize_text_field( wp_unslash( $_GET['an_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
		}
		if ( ! empty( $_GET['an_error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$err = sanitize_text_field( wp_unslash( $_GET['an_error'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $err ) . '</p></div>';
		}
	}

	private static function page_footer(): void {
		echo '</div>';
	}

	private static function get_all_product_categories(): array {
		return Abou_Nakhra_Homepage_Settings::get_ordered_categories( false, false );
	}

	private static function render_quick_add_product_panel( array $all_cats ): void {
		?>
		<div class="an-card an-quick-add" id="an-quick-add-box" style="margin-bottom:18px;">
			<div class="an-card-head">
				<div>
					<h2>+ إضافة منتج جديد من النظرة العامة</h2>
					<p class="description">أضف منتجاً جديداً مباشرة باسمه وقسمه وسعره وصورته بدون مغادرة هذه الشاشة.</p>
				</div>
				<button type="button" class="button" id="an-toggle-add-form" aria-expanded="true">إخفاء / إظهار النموذج</button>
			</div>
			<form id="an-quick-add-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<?php wp_nonce_field( 'an_create_product_quick' ); ?>
				<input type="hidden" name="action" value="an_create_product_quick">
				<div class="an-form-grid">
					<p>
						<label for="an-new-name"><strong>اسم المنتج *</strong></label><br>
						<input id="an-new-name" type="text" name="product_name" class="regular-text" required placeholder="مثال: طقم حلل جرانيت تركي" style="width:100%;">
					</p>
					<p>
						<label for="an-new-cat"><strong>القسم *</strong></label><br>
						<select id="an-new-cat" name="product_cat" required style="width:100%;">
							<option value="">اختر القسم...</option>
							<?php foreach ( $all_cats as $cat ) : ?>
								<option value="<?php echo esc_attr( (string) $cat->term_id ); ?>"><?php echo esc_html( ( $cat->parent ? '↳ ' : '' ) . $cat->name ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p>
						<label for="an-new-price"><strong>السعر الأساسي (ج.م) *</strong></label><br>
						<input id="an-new-price" type="number" step="0.01" min="0.01" name="regular_price" required placeholder="450" style="width:100%;">
					</p>
					<p>
						<label for="an-new-sale"><strong>سعر العرض (اختياري)</strong></label><br>
						<input id="an-new-sale" type="number" step="0.01" min="0" name="sale_price" placeholder="اتركه فارغاً بدون خصم" style="width:100%;">
					</p>
					<p>
						<label for="an-new-stock"><strong>الكمية بالمخزون</strong></label><br>
						<input id="an-new-stock" type="number" step="1" min="0" name="stock_qty" value="10" style="width:100%;">
					</p>
					<p>
						<label for="an-new-sku"><strong>كود المنتج SKU (اختياري)</strong></label><br>
						<input id="an-new-sku" type="text" name="sku" dir="ltr" placeholder="يتولد تلقائياً لو فارغاً" style="width:100%;">
					</p>
					<p>
						<label for="an-new-status"><strong>الحالة</strong></label><br>
						<select id="an-new-status" name="post_status" style="width:100%;">
							<option value="publish">منشور بالموقع</option>
							<option value="draft">مخفي (مسودة)</option>
						</select>
					</p>
					<p>
						<label for="an-new-image"><strong>صورة المنتج (اختياري)</strong></label><br>
						<input id="an-new-image" type="file" name="product_image" accept="image/jpeg,image/png,image/webp,image/gif" style="width:100%;">
					</p>
				</div>
				<p style="margin:6px 0 12px;">
					<label for="an-new-desc"><strong>وصف مختصر (اختياري)</strong></label><br>
					<input id="an-new-desc" type="text" name="short_description" class="large-text" placeholder="وصف سريع يظهر داخل صفحة المنتج">
				</p>
				<?php Abou_Nakhra_Admin_Customizer::render_color_selector_widget( 'quick' ); ?>
				<div>
					<button type="submit" class="button button-primary button-large">+ إضافة ونشر المنتج الآن</button>
				</div>
			</form>
		</div>
		<?php
	}

	private static function render_quick_products_table( array $posts, string $redirect_page, array $all_cats ): void {
		?>
		<div class="an-table-scroll">
			<table class="widefat striped an-products-table">
				<thead>
					<tr>
						<th>المنتج والاسم</th>
						<th>القسم</th>
						<th>الحالة</th>
						<th>السعر الأساسي</th>
						<th>سعر العرض</th>
						<th>الكمية</th>
						<th>إجراءات (تعديل / إزالة)</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $posts ) ) : ?>
						<tr><td colspan="7">لا توجد منتجات مطابقة.</td></tr>
					<?php else : ?>
						<?php foreach ( $posts as $post ) : ?>
							<?php
							$prod = wc_get_product( $post->ID );
							if ( ! $prod ) {
								continue;
							}
							$pid        = $prod->get_id();
							$cat_ids    = $prod->get_category_ids();
							$prim_cat   = ! empty( $cat_ids ) ? (int) $cat_ids[0] : 0;
							$thumb_id   = $prod->get_image_id();
							$thumb_url  = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' );
							$upd_form   = 'an-row-form-' . $pid;
							$author_id  = (int) get_post_field( 'post_author', $pid );
							$author_obj = $author_id > 0 ? get_userdata( $author_id ) : null;
							$is_mine    = $author_id === get_current_user_id();
							$can_edit   = Abou_Nakhra_Roles::can_edit_product( $pid );
							$can_delete = Abou_Nakhra_Roles::can_delete_product( $pid );
							$can_stock  = Abou_Nakhra_Roles::can_manage_stock();
							?>
							<tr>
								<td>
									<?php if ( $can_edit ) : ?>
										<form id="<?php echo esc_attr( $upd_form ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
											<?php wp_nonce_field( 'an_quick_product_' . $pid ); ?>
											<input type="hidden" name="action" value="an_quick_product_update">
											<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $pid ); ?>">
											<input type="hidden" name="redirect_page" value="<?php echo esc_attr( $redirect_page ); ?>">
											<input type="hidden" name="orig_product_cat" value="<?php echo esc_attr( (string) $prim_cat ); ?>">
										</form>
									<?php endif; ?>
									<div class="an-prod-cell">
										<img src="<?php echo esc_url( (string) $thumb_url ); ?>" alt="" width="40" height="40" class="an-prod-thumb">
										<div style="flex:1;min-width:170px;">
											<input type="text" <?php echo $can_edit ? 'form="' . esc_attr( $upd_form ) . '"' : 'disabled'; ?> name="product_name" value="<?php echo esc_attr( $prod->get_name() ); ?>" class="an-inline-name" required>
											<div class="description" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:3px;">
												<code><?php echo esc_html( $prod->get_sku() ?: 'بدون SKU' ); ?></code>
												<?php
												$color_label = trim( (string) $prod->get_attribute( 'color' ) );
												if ( '' !== $color_label ) :
													?>
													<span>الألوان: <strong><?php echo esc_html( $color_label ); ?></strong></span>
												<?php endif; ?>
												<?php if ( $is_mine ) : ?>
													<span class="an-badge an-badge-blue">من إنشائك</span>
												<?php elseif ( $author_obj instanceof WP_User ) : ?>
													<span>المنشئ: <strong><?php echo esc_html( $author_obj->display_name ?: $author_obj->user_login ); ?></strong></span>
												<?php endif; ?>
												<a href="<?php echo esc_url( get_permalink( $pid ) ); ?>" target="_blank" rel="noopener">عرض بالموقع</a>
												<?php if ( $can_edit ) : ?>
													<a href="<?php echo esc_url( get_edit_post_link( $pid ) ); ?>">تعديل متقدم</a>
												<?php endif; ?>
											</div>
										</div>
									</div>
								</td>
								<td>
									<select <?php echo $can_edit ? 'form="' . esc_attr( $upd_form ) . '"' : 'disabled'; ?> name="product_cat" style="max-width:160px;">
										<option value="0">— بدون قسم —</option>
										<?php foreach ( $all_cats as $cat ) : ?>
											<option value="<?php echo esc_attr( (string) $cat->term_id ); ?>" <?php selected( $prim_cat, (int) $cat->term_id ); ?>><?php echo esc_html( ( $cat->parent ? '↳ ' : '' ) . $cat->name ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
								<td>
									<select <?php echo $can_edit ? 'form="' . esc_attr( $upd_form ) . '"' : 'disabled'; ?> name="post_status">
										<option value="publish" <?php selected( $prod->get_status(), 'publish' ); ?>>منشور</option>
										<option value="draft" <?php selected( $prod->get_status(), 'draft' ); ?>>مخفي</option>
									</select>
								</td>
								<?php if ( $prod->is_type( 'variable' ) ) : ?>
									<td colspan="3">
										<span class="description">
											منتج متعدد الخيارات
											<?php if ( $can_edit ) : ?>
												— <a href="<?php echo esc_url( get_edit_post_link( $pid ) ); ?>">تعديل أسعار وكميات الخيارات</a>
											<?php endif; ?>
										</span>
									</td>
								<?php else : ?>
									<td><input <?php echo $can_edit ? 'form="' . esc_attr( $upd_form ) . '"' : 'disabled'; ?> type="number" step="0.01" min="0" name="regular_price" value="<?php echo esc_attr( (string) $prod->get_regular_price() ); ?>" style="width:86px;"></td>
									<td><input <?php echo $can_edit ? 'form="' . esc_attr( $upd_form ) . '"' : 'disabled'; ?> type="number" step="0.01" min="0" name="sale_price" value="<?php echo esc_attr( (string) $prod->get_sale_price() ); ?>" style="width:82px;"></td>
									<td><input <?php echo ( $can_edit && $can_stock ) ? 'form="' . esc_attr( $upd_form ) . '"' : 'disabled'; ?> type="number" step="1" min="0" name="stock_qty" value="<?php echo esc_attr( (string) ( $prod->managing_stock() ? $prod->get_stock_quantity() : 0 ) ); ?>" style="width:68px;"></td>
								<?php endif; ?>
								<td>
									<div class="an-row-actions">
										<?php if ( $can_edit ) : ?>
											<button form="<?php echo esc_attr( $upd_form ); ?>" type="submit" class="button button-primary">حفظ</button>
										<?php endif; ?>
										<?php if ( $can_delete ) : ?>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;display:inline;" onsubmit="return confirm('هل أنت متأكد من إزالة المنتج من المتجر؟');">
												<?php wp_nonce_field( 'an_delete_product_' . $pid ); ?>
												<input type="hidden" name="action" value="an_delete_product_quick">
												<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $pid ); ?>">
												<input type="hidden" name="redirect_page" value="<?php echo esc_attr( $redirect_page ); ?>">
												<button type="submit" class="button an-btn-danger">إزالة</button>
											</form>
										<?php elseif ( ! $can_edit ) : ?>
											<span class="description">للمنشئ / المدير</span>
										<?php endif; ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function render_dashboard_page(): void {
		if ( ! current_user_can( 'abou_view_dashboard' ) ) {
			wp_die( 'غير مصرح لك بعرض هذه الصفحة.', 403 );
		}

		// Compute sales & order KPIs via HPOS-compatible wc_get_orders.
		$recent_orders = wc_get_orders(
			array(
				'limit'        => 250,
				'date_created' => '>' . ( time() - 30 * DAY_IN_SECONDS ),
				'status'       => array( 'pending', 'pending-confirm', 'processing', 'on-hold', 'ready-pickup', 'shipped', 'completed' ),
			)
		);

		$sales_30d       = 0.0;
		$new_orders      = 0;
		$processing_cnt  = 0;
		$total_orders    = count( $recent_orders );

		foreach ( $recent_orders as $order ) {
			if ( ! $order instanceof WC_Order ) {
				continue;
			}
			$st = $order->get_status();
			if ( in_array( $st, array( 'processing', 'ready-pickup', 'shipped', 'completed' ), true ) ) {
				$sales_30d += (float) $order->get_total();
			}
			if ( in_array( $st, array( 'pending', 'pending-confirm', 'on-hold' ), true ) ) {
				$new_orders++;
			}
			if ( in_array( $st, array( 'processing', 'ready-pickup', 'shipped' ), true ) ) {
				$processing_cnt++;
			}
		}

		$low_stock = Abou_Nakhra_Inventory::get_low_stock_products( 15 );
		$best      = wc_get_products(
			array(
				'limit'    => 6,
				'status'   => 'publish',
				'orderby'  => 'meta_value_num',
				'meta_key' => 'total_sales',
				'order'    => 'DESC',
			)
		);

		$all_cats    = self::get_all_product_categories();
		$dash_search = isset( $_GET['dash_s'] ) ? sanitize_text_field( wp_unslash( $_GET['dash_s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$dash_cat    = isset( $_GET['dash_cat'] ) ? absint( $_GET['dash_cat'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$dash_paged  = max( 1, absint( $_GET['dash_paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab_perms   = array(
			'products'   => Abou_Nakhra_Roles::can_access_products_area(),
			'import_url' => Abou_Nakhra_Roles::can_create_products(),
			'amazon'     => Abou_Nakhra_Roles::can_create_products(),
			'categories' => Abou_Nakhra_Roles::can_manage_categories(),
			'hero'       => Abou_Nakhra_Roles::can_manage_homepage(),
			'ticker'     => Abou_Nakhra_Roles::can_manage_homepage(),
			'carousels'  => Abou_Nakhra_Roles::can_manage_homepage(),
			'spotlight'  => Abou_Nakhra_Roles::can_manage_homepage(),
			'tiles'      => Abou_Nakhra_Roles::can_manage_homepage(),
			'users'      => Abou_Nakhra_Roles::can_manage_users(),
		);
		$req_tab     = sanitize_key( wp_unslash( $_GET['tab'] ?? 'products' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab  = ( isset( $tab_perms[ $req_tab ] ) && $tab_perms[ $req_tab ] ) ? $req_tab : '';
		if ( '' === $active_tab ) {
			foreach ( $tab_perms as $tk => $allowed ) {
				if ( $allowed ) {
					$active_tab = $tk;
					break;
				}
			}
		}

		$prod_args = array(
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => 15,
			'paged'          => $dash_paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( '' !== $dash_search ) {
			$prod_args['s'] = $dash_search;
		}
		if ( $dash_cat > 0 ) {
			$prod_args['tax_query'] = array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $dash_cat,
				),
			);
		}
		$prod_query = ( 'products' === $active_tab && $tab_perms['products'] ) ? new WP_Query( $prod_args ) : null;
		$show_kpis  = Abou_Nakhra_Roles::can_manage_orders() || Abou_Nakhra_Roles::can_manage_settings();

		self::page_header( 'لوحة متابعة سنتر أبو نخرة (النظرة العامة)', 'مركز التحكم السريع: إدارة المنتجات، الأقسام وترتيبها، المستخدمون والصلاحيات، والصفحة الرئيسية من مكان واحد.' );
		?>
		<?php if ( $show_kpis ) : ?>
		<div class="an-kpi-grid">
			<div class="an-kpi-card">
				<span class="an-kpi-label">مبيعات آخر 30 يوماً</span>
				<strong class="an-kpi-val"><?php echo esc_html( Abou_Nakhra_Store_Settings::format_egp( $sales_30d ) ); ?></strong>
			</div>
			<div class="an-kpi-card">
				<span class="an-kpi-label">إجمالي الطلبات (30 يوماً)</span>
				<strong class="an-kpi-val"><?php echo esc_html( (string) $total_orders ); ?></strong>
			</div>
			<div class="an-kpi-card an-kpi-warn">
				<span class="an-kpi-label">طلبات بانتظار التأكيد</span>
				<strong class="an-kpi-val"><?php echo esc_html( (string) $new_orders ); ?></strong>
			</div>
			<div class="an-kpi-card">
				<span class="an-kpi-label">قيد التجهيز والشحن</span>
				<strong class="an-kpi-val"><?php echo esc_html( (string) $processing_cnt ); ?></strong>
			</div>
			<div class="an-kpi-card an-kpi-danger">
				<span class="an-kpi-label">تنبيهات نقص المخزون</span>
				<strong class="an-kpi-val"><?php echo esc_html( (string) count( $low_stock ) ); ?></strong>
			</div>
		</div>
		<?php endif; ?>

		<?php
		$hub_buttons = array(
			array(
				'tab'   => 'products',
				'allow' => $tab_perms['products'],
				'icon'  => 'dashicons-products',
				'title' => 'إضافة وتعديل منتج',
				'desc'  => 'إضافة صنف، تعديل السعر والكمية، أو إزالة منتج',
			),
			array(
				'tab'   => 'import_url',
				'allow' => $tab_perms['import_url'],
				'icon'  => 'dashicons-admin-links',
				'title' => 'إضافة منتج من رابط (URL)',
				'desc'  => 'سحب الاسم والسعر والوصف والصور والألوان تلقائياً',
			),
			array(
				'tab'   => 'amazon',
				'allow' => $tab_perms['amazon'],
				'icon'  => 'dashicons-amazon',
				'title' => 'سحب منتجات من Amazon',
				'desc'  => 'استيراد من أمازون بالرابط أو ASIN مع الصور والألوان والأسعار',
			),
			array(
				'tab'   => 'categories',
				'allow' => $tab_perms['categories'],
				'icon'  => 'dashicons-category',
				'title' => 'إضافة وتعديل وترتيب الأقسام',
				'desc'  => 'تحديد الأول والثاني والثالث في «تسوّق حسب القسم»',
			),
			array(
				'tab'   => 'hero',
				'allow' => $tab_perms['hero'],
				'icon'  => 'dashicons-format-image',
				'title' => 'تعديل الهيرو سيكشن',
				'desc'  => 'العنوان الرئيسي والأزرار وصور البانر بالرئيسية',
			),
			array(
				'tab'   => 'ticker',
				'allow' => $tab_perms['ticker'],
				'icon'  => 'dashicons-megaphone',
				'title' => 'الشريط المتحرك بعد الهيرو',
				'desc'  => 'تفعيل/إغلاق الشريط وتعديل النص المتحرك مع إضافة Emojis',
			),
			array(
				'tab'   => 'carousels',
				'allow' => $tab_perms['carousels'],
				'icon'  => 'dashicons-slides',
				'title' => 'تعديل الكاروسيلات',
				'desc'  => 'كاروسيل العروض بعد الأكثر طلباً + شرائح المنتجات',
			),
			array(
				'tab'   => 'spotlight',
				'allow' => $tab_perms['spotlight'],
				'icon'  => 'dashicons-screenoptions',
				'title' => 'تعديل كارت نظافة البيت',
				'desc'  => 'بيانات الكارت والمنتجات التي تظهر قصاده',
			),
			array(
				'tab'   => 'tiles',
				'allow' => $tab_perms['tiles'],
				'icon'  => 'dashicons-grid-view',
				'title' => 'تعديل «رتّب بيتك بذكاء»',
				'desc'  => 'تعديل رتّب بيتك بذكاء والبطاقتين معاها بالرئيسية',
			),
			array(
				'tab'   => 'users',
				'allow' => $tab_perms['users'],
				'icon'  => 'dashicons-admin-users',
				'title' => 'المستخدمون والصلاحيات',
				'desc'  => 'إضافة مستخدمين وتحديد صلاحيات الإنشاء والتعديل والحذف المخصصة',
			),
		);
		?>
		<div class="an-action-hub" role="navigation" aria-label="أزرار التحكم السريعة بالنظرة العامة">
			<?php foreach ( $hub_buttons as $btn ) : ?>
				<?php if ( empty( $btn['allow'] ) ) continue; ?>
				<a
					class="an-hub-btn <?php echo $active_tab === $btn['tab'] ? 'is-active' : ''; ?>"
					href="<?php echo esc_url( admin_url( 'admin.php?page=abou-nakhra-dashboard&tab=' . $btn['tab'] ) ); ?>"
				>
					<span class="dashicons <?php echo esc_attr( $btn['icon'] ); ?>" aria-hidden="true"></span>
					<span class="an-hub-btn__text">
						<strong><?php echo esc_html( $btn['title'] ); ?></strong>
						<small><?php echo esc_html( $btn['desc'] ); ?></small>
					</span>
				</a>
			<?php endforeach; ?>
			<?php if ( Abou_Nakhra_Roles::can_manage_orders() ) : ?>
				<a class="an-hub-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=abou-nakhra-orders' ) ); ?>">
					<span class="dashicons dashicons-cart" aria-hidden="true"></span>
					<span class="an-hub-btn__text">
						<strong>إدارة الطلبات والفواتير</strong>
						<small>متابعة طلبات الموقع وواتساب وتغيير الحالات</small>
					</span>
				</a>
			<?php endif; ?>
		</div>

		<?php
		if ( 'import_url' === $active_tab && $tab_perms['import_url'] ) {
			Abou_Nakhra_Admin_Customizer::render_import_url_panel( 'url' );
		} elseif ( 'amazon' === $active_tab && $tab_perms['amazon'] ) {
			Abou_Nakhra_Admin_Customizer::render_import_url_panel( 'amazon' );
		} elseif ( 'categories' === $active_tab && $tab_perms['categories'] ) {
			Abou_Nakhra_Admin_Customizer::render_categories_panel();
		} elseif ( 'hero' === $active_tab && $tab_perms['hero'] ) {
			Abou_Nakhra_Admin_Customizer::render_hero_panel();
		} elseif ( 'ticker' === $active_tab && $tab_perms['ticker'] ) {
			Abou_Nakhra_Admin_Customizer::render_ticker_panel();
		} elseif ( 'carousels' === $active_tab && $tab_perms['carousels'] ) {
			Abou_Nakhra_Admin_Customizer::render_carousels_panel();
		} elseif ( 'spotlight' === $active_tab && $tab_perms['spotlight'] ) {
			Abou_Nakhra_Admin_Customizer::render_spotlight_panel();
		} elseif ( 'tiles' === $active_tab && $tab_perms['tiles'] ) {
			Abou_Nakhra_Admin_Customizer::render_tiles_panel();
		} elseif ( 'users' === $active_tab && $tab_perms['users'] ) {
			Abou_Nakhra_Admin_Users::render_users_panel();
		} elseif ( 'products' === $active_tab && $tab_perms['products'] ) {
			if ( Abou_Nakhra_Roles::can_create_products() ) {
				self::render_quick_add_product_panel( $all_cats );
			}
			?>
			<div class="an-card" style="margin-bottom:18px;">
				<div class="an-toolbar">
					<div>
						<h2 style="margin-bottom:4px;">إدارة المنتجات السريعة (تعديل / إزالة)</h2>
						<span class="description">عدّل الاسم أو القسم أو السعر أو الكمية واحفظ فوراً، أو أزل المنتج بضغطة واحدة.</span>
					</div>
					<form method="get" class="an-inline-form">
						<input type="hidden" name="page" value="abou-nakhra-dashboard">
						<input type="hidden" name="tab" value="products">
						<input type="search" name="dash_s" value="<?php echo esc_attr( $dash_search ); ?>" placeholder="ابحث عن منتج...">
						<select name="dash_cat">
							<option value="0">كل الأقسام</option>
							<?php foreach ( $all_cats as $cat ) : ?>
								<option value="<?php echo esc_attr( (string) $cat->term_id ); ?>" <?php selected( $dash_cat, (int) $cat->term_id ); ?>><?php echo esc_html( $cat->name . ' (' . $cat->count . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
						<button type="submit" class="button">بحث / تصفية</button>
						<?php if ( '' !== $dash_search || $dash_cat > 0 ) : ?>
							<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=abou-nakhra-dashboard&tab=products' ) ); ?>">الكل</a>
						<?php endif; ?>
					</form>
				</div>

				<?php
				self::render_quick_products_table(
					$prod_query ? $prod_query->posts : array(),
					'dashboard',
					$all_cats
				);
				?>

				<?php if ( $prod_query && $prod_query->max_num_pages > 1 ) : ?>
					<div class="tablenav bottom" style="margin-top:12px;">
						<div class="tablenav-pages">
							<?php
							echo wp_kses_post(
								paginate_links(
									array(
										'base'    => add_query_arg( 'dash_paged', '%#%' ),
										'format'  => '',
										'current' => $dash_paged,
										'total'   => $prod_query->max_num_pages,
									)
								) ?: ''
							);
							?>
						</div>
					</div>
				<?php endif; ?>
			</div>
			<?php
		}
		?>

		<?php if ( 'products' === $active_tab && ( Abou_Nakhra_Roles::can_manage_stock() || current_user_can( 'abou_edit_all_products' ) || current_user_can( 'manage_options' ) ) ) : ?>
		<div class="an-admin-cols">
			<div class="an-card">
				<h2>المنتجات الأكثر مبيعاً</h2>
				<table class="widefat striped">
					<thead><tr><th>المنتج</th><th>SKU</th><th>السعر</th><th>المبيعات</th><th>المخزون</th></tr></thead>
					<tbody>
						<?php if ( empty( $best ) ) : ?>
							<tr><td colspan="5">لا توجد منتجات منشورة بعد.</td></tr>
						<?php else : ?>
							<?php foreach ( $best as $prod ) : ?>
								<tr>
									<td><a href="<?php echo esc_url( get_edit_post_link( $prod->get_id() ) ); ?>"><?php echo esc_html( $prod->get_name() ); ?></a></td>
									<td><code><?php echo esc_html( $prod->get_sku() ?: '—' ); ?></code></td>
									<td><?php echo esc_html( Abou_Nakhra_Store_Settings::format_egp( (float) $prod->get_price() ) ); ?></td>
									<td><?php echo esc_html( (string) $prod->get_total_sales() ); ?></td>
									<td><?php echo esc_html( $prod->managing_stock() ? (string) $prod->get_stock_quantity() : 'غير مُتتبع' ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="an-card">
				<h2>تنبيهات نقص المخزون</h2>
				<table class="widefat striped">
					<thead><tr><th>المنتج</th><th>SKU</th><th>المتاح</th><th>الحالة</th></tr></thead>
					<tbody>
						<?php if ( empty( $low_stock ) ) : ?>
							<tr><td colspan="4">المخزون بحالة ممتازة — لا توجد منتجات منخفضة حالياً.</td></tr>
						<?php else : ?>
							<?php foreach ( $low_stock as $item ) : ?>
								<tr>
									<td><?php echo esc_html( $item['post_title'] ); ?></td>
									<td><code><?php echo esc_html( $item['sku'] ?: '—' ); ?></code></td>
									<td><strong><?php echo esc_html( (string) $item['stock_quantity'] ); ?></strong></td>
									<td><?php echo (int) $item['stock_quantity'] <= 0 ? '<span class="an-badge an-badge-red">نفد</span>' : '<span class="an-badge an-badge-yellow">منخفض</span>'; ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php endif; ?>
		<?php
		self::page_footer();
	}

	public static function render_inventory_page(): void {
		if ( ! Abou_Nakhra_Roles::can_access_products_area() ) {
			wp_die( 'غير مصرح.', 403 );
		}

		$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filter   = isset( $_GET['stock_filter'] ) ? sanitize_key( wp_unslash( $_GET['stock_filter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged    = max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$per_page = 25;

		$args = array(
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			's'              => $search,
		);
		if ( 'low' === $filter ) {
			$threshold          = (int) Abou_Nakhra_Store_Settings::get( 'low_stock_threshold', 5 );
			$args['meta_query'] = array(
				array(
					'key'     => '_stock',
					'value'   => $threshold,
					'type'    => 'NUMERIC',
					'compare' => '<=',
				),
			);
		} elseif ( 'out' === $filter ) {
			$args['meta_query'] = array(
				array(
					'key'   => '_stock_status',
					'value' => 'outofstock',
				),
			);
		}

		$query    = new WP_Query( $args );
		$all_cats = self::get_all_product_categories();

		self::page_header( 'إدارة المنتجات والمخزون', 'إضافة سريعة وتعديل الأسعار والأقسام والكميات أو إزالة المنتجات.' );
		if ( Abou_Nakhra_Roles::can_create_products() ) {
			self::render_quick_add_product_panel( $all_cats );
		}
		?>
		<div class="an-card">
			<div class="an-toolbar">
				<form method="get" class="an-inline-form">
					<input type="hidden" name="page" value="abou-nakhra-inventory">
					<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="ابحث بالاسم أو SKU...">
					<select name="stock_filter">
						<option value="">كل المنتجات</option>
						<option value="low" <?php selected( $filter, 'low' ); ?>>مخزون منخفض</option>
						<option value="out" <?php selected( $filter, 'out' ); ?>>نفد من المخزون</option>
					</select>
					<button type="submit" class="button button-primary">تصفية</button>
				</form>
				<div>
					<?php if ( Abou_Nakhra_Roles::can_create_products() ) : ?>
						<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>" class="button">+ محرر WooCommerce المتقدم</a>
					<?php endif; ?>
				</div>
			</div>

			<?php self::render_quick_products_table( $query->posts, 'inventory', $all_cats ); ?>
		</div>
		<?php
		self::page_footer();
	}

	public static function handle_create_product_quick(): void {
		if ( ! Abou_Nakhra_Roles::can_create_products() ) {
			wp_die( 'غير مصرح لك بإنشاء منتجات جديدة.', 403 );
		}
		check_admin_referer( 'an_create_product_quick' );

		$redirect_base = admin_url( 'admin.php?page=abou-nakhra-dashboard' );
		$name          = sanitize_text_field( wp_unslash( $_POST['product_name'] ?? '' ) );
		$cat_id        = absint( $_POST['product_cat'] ?? 0 );
		$reg_price     = wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['regular_price'] ?? '' ) ) );
		$sale_raw      = trim( sanitize_text_field( wp_unslash( $_POST['sale_price'] ?? '' ) ) );
		$sale_price    = '' === $sale_raw ? '' : wc_format_decimal( $sale_raw );
		$stock_qty     = max( 0, (int) ( $_POST['stock_qty'] ?? 0 ) );
		$status        = in_array( $_POST['post_status'] ?? 'publish', array( 'publish', 'draft' ), true )
			? sanitize_key( wp_unslash( $_POST['post_status'] ) )
			: 'publish';
		$short_desc    = sanitize_textarea_field( wp_unslash( $_POST['short_description'] ?? '' ) );
		$sku           = trim( sanitize_text_field( wp_unslash( $_POST['sku'] ?? '' ) ) );

		$colors   = Abou_Nakhra_Admin_Customizer::sanitize_posted_colors( $_POST['colors'] ?? array() );
		$use_vars = ! empty( $_POST['colors_as_variations'] );

		$result = Abou_Nakhra_Admin_Customizer::create_product_with_colors(
			array(
				'name'       => $name,
				'cat_id'     => $cat_id,
				'reg_price'  => $reg_price,
				'sale_price' => $sale_price,
				'stock_qty'  => $stock_qty,
				'status'     => $status,
				'short_desc' => $short_desc,
				'sku'        => $sku,
			),
			$colors,
			array(
				'colors_as_variations' => $use_vars,
				'file_input_key'       => 'product_image',
				'sku_prefix'           => 'AN-',
				'allow_existing_sku'   => false,
				'log_action'           => 'إضافة منتج جديد',
				'log_note'             => 'إضافة مباشرة من لوحة النظرة العامة',
				'log_source'           => 'quick_add',
			)
		);

		if ( empty( $result['ok'] ) ) {
			wp_safe_redirect( add_query_arg( 'an_error', rawurlencode( (string) ( $result['error'] ?? 'تعذر إضافة المنتج.' ) ), $redirect_base ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'an_notice', rawurlencode( 'تمت إضافة المنتج "' . $name . '" بنجاح.' ), $redirect_base ) );
		exit;
	}

	public static function handle_quick_product_update(): void {
		$pid = absint( $_POST['product_id'] ?? 0 );
		if ( ! Abou_Nakhra_Roles::can_edit_product( $pid ) ) {
			wp_die( 'غير مصرح لك بتعديل هذا المنتج.', 403 );
		}
		check_admin_referer( 'an_quick_product_' . $pid );

		$target_page = ( 'dashboard' === ( $_POST['redirect_page'] ?? '' ) ) ? 'abou-nakhra-dashboard' : 'abou-nakhra-inventory';
		$base_url    = admin_url( 'admin.php?page=' . $target_page );

		$prod = wc_get_product( $pid );
		if ( ! $prod ) {
			wp_safe_redirect( add_query_arg( 'an_error', rawurlencode( 'المنتج غير موجود.' ), $base_url ) );
			exit;
		}

		if ( isset( $_POST['product_name'] ) ) {
			$new_name = sanitize_text_field( wp_unslash( $_POST['product_name'] ) );
			if ( '' !== $new_name ) {
				$prod->set_name( $new_name );
			}
		}

		$old_cats = $prod->get_category_ids();
		if ( isset( $_POST['product_cat'], $_POST['orig_product_cat'] ) ) {
			$new_cat  = absint( $_POST['product_cat'] );
			$orig_cat = absint( $_POST['orig_product_cat'] );
			if ( $new_cat !== $orig_cat ) {
				if ( $new_cat > 0 && term_exists( $new_cat, 'product_cat' ) ) {
					$prod->set_category_ids( array( $new_cat ) );
				} elseif ( 0 === $new_cat ) {
					$prod->set_category_ids( array() );
				}
			}
		}

		$status = in_array( $_POST['post_status'] ?? 'publish', array( 'publish', 'draft' ), true ) ? sanitize_key( wp_unslash( $_POST['post_status'] ) ) : 'publish';
		$prod->set_status( $status );

		if ( ! $prod->is_type( 'variable' ) ) {
			if ( isset( $_POST['regular_price'] ) && '' !== $_POST['regular_price'] ) {
				$prod->set_regular_price( wc_format_decimal( wp_unslash( $_POST['regular_price'] ) ) );
			}
			if ( isset( $_POST['sale_price'] ) ) {
				$sale = trim( sanitize_text_field( wp_unslash( $_POST['sale_price'] ) ) );
				if ( '' !== $sale && (float) $sale >= (float) $prod->get_regular_price() ) {
					wp_safe_redirect( add_query_arg( 'an_error', rawurlencode( 'سعر العرض يجب أن يكون أقل من السعر الأساسي.' ), $base_url ) );
					exit;
				}
				$prod->set_sale_price( '' === $sale ? '' : wc_format_decimal( $sale ) );
			}
		}
		$prod->save();

		if ( isset( $_POST['stock_qty'] ) && ! $prod->is_type( 'variable' ) && Abou_Nakhra_Roles::can_manage_stock() ) {
			$new_qty = max( 0, (int) $_POST['stock_qty'] );
			$reason  = sanitize_text_field( wp_unslash( $_POST['reason'] ?? 'تحديث سريع من لوحة التحكم' ) );
			Abou_Nakhra_Inventory::adjust_stock( $pid, $new_qty, $reason, 'تحديث سريع للبيانات والمخزون', 'manual_adjustment' );
		}

		wc_delete_product_transients( $pid );
		$touched_cats = array_values( array_unique( array_merge( $old_cats, $prod->get_category_ids() ) ) );
		if ( ! empty( $touched_cats ) ) {
			clean_term_cache( $touched_cats, 'product_cat' );
			wp_update_term_count_now( $touched_cats, 'product_cat' );
		}

		wp_safe_redirect( add_query_arg( 'an_notice', rawurlencode( 'تم حفظ تعديلات المنتج "' . $prod->get_name() . '" بنجاح.' ), $base_url ) );
		exit;
	}

	public static function handle_delete_product_quick(): void {
		$pid = absint( $_POST['product_id'] ?? 0 );
		if ( ! Abou_Nakhra_Roles::can_delete_product( $pid ) ) {
			wp_die( 'غير مصرح لك بحذف هذا المنتج (مسموح بحذف منتجاتك فقط ما لم تُمنح صلاحية حذف الجميع).', 403 );
		}
		check_admin_referer( 'an_delete_product_' . $pid );

		$target_page = ( 'dashboard' === ( $_POST['redirect_page'] ?? '' ) ) ? 'abou-nakhra-dashboard' : 'abou-nakhra-inventory';
		$base_url    = admin_url( 'admin.php?page=' . $target_page );

		$prod = wc_get_product( $pid );
		if ( ! $prod ) {
			wp_safe_redirect( add_query_arg( 'an_error', rawurlencode( 'المنتج غير موجود أو تمت إزالته مسبقاً.' ), $base_url ) );
			exit;
		}

		$name     = $prod->get_name();
		$old_cats = $prod->get_category_ids();

		// Move to trash cleanly so storefront/categories/inventory drop it immediately while preserving audit integrity.
		$prod->delete( false );
		if ( 'trash' !== get_post_status( $pid ) ) {
			wp_trash_post( $pid );
		}

		wc_delete_product_transients( $pid );
		clean_post_cache( $pid );
		if ( ! empty( $old_cats ) ) {
			clean_term_cache( $old_cats, 'product_cat' );
			wp_update_term_count_now( $old_cats, 'product_cat' );
		}

		wp_safe_redirect( add_query_arg( 'an_notice', rawurlencode( 'تمت إزالة المنتج "' . $name . '" من المتجر بنجاح.' ), $base_url ) );
		exit;
	}

	public static function render_csv_page(): void {
		if ( ! current_user_can( 'abou_import_export' ) ) {
			wp_die( 'غير مصرح.', 403 );
		}

		global $wpdb;
		$jobs_table = $wpdb->prefix . 'an_import_jobs';
		$jobs       = $wpdb->get_results( "SELECT * FROM {$jobs_table} ORDER BY id DESC LIMIT 15", ARRAY_A ) ?: array();
		$active_job = isset( $_GET['job_key'] ) ? sanitize_text_field( wp_unslash( $_GET['job_key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$export_url   = wp_nonce_url( admin_url( 'admin-post.php?action=an_export_products_csv' ), 'an_export_csv' );
		$template_url = wp_nonce_url( admin_url( 'admin-post.php?action=an_download_csv_template' ), 'an_csv_template' );

		self::page_header( 'استيراد وتصدير الكتالوج (CSV / Excel)', 'مطابقة عبر SKU لمنع التكرار، معالجة على دفعات قابلة للاستئناف، وتقرير أخطاء مفصل.' );
		?>
		<div class="an-admin-cols">
			<div class="an-card">
				<h2>رفع ملف CSV للاستيراد / التحديث</h2>
				<p>يدعم المنتجات البسيطة والمتعددة (Simple / Variable / Variation)، وتحديث الأسعار والمخزون بالجملة عبر <code>SKU</code>.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
					<?php wp_nonce_field( 'an_upload_csv_job' ); ?>
					<input type="hidden" name="action" value="an_upload_csv_job">
					<p><input type="file" name="csv_file" accept=".csv,text/csv" required></p>
					<p>
						<button type="submit" class="button button-primary">فحص الملف وتجهيز الاستيراد</button>
						<a href="<?php echo esc_url( $template_url ); ?>" class="button">تحميل نموذج CSV</a>
					</p>
				</form>

				<?php if ( $active_job ) : ?>
					<div class="an-import-runner" data-job-key="<?php echo esc_attr( $active_job ); ?>">
						<p><strong>المهمة الجاهزة:</strong> <code><?php echo esc_html( $active_job ); ?></code></p>
						<button type="button" class="button button-primary" id="an-start-import-btn">بدء / استئناف الاستيراد الآن</button>
						<div class="an-progress" id="an-import-progress" style="display:none;margin-top:12px;">
							<div class="an-progress-bar" style="width:0%"></div>
						</div>
						<p id="an-import-status"></p>
					</div>
				<?php endif; ?>
			</div>

			<div class="an-card">
				<h2>تصدير الكتالوج الكامل (متوافق مع Excel العربي)</h2>
				<p>يقوم بتصدير جميع المنتجات والتنويعات بترميز UTF-8 BOM لفتح الملف مباشرةً في Microsoft Excel بدون مشاكل في الحروف العربية.</p>
				<p><a href="<?php echo esc_url( $export_url ); ?>" class="button button-primary">تصدير كل المنتجات CSV</a></p>
			</div>
		</div>

		<div class="an-card" style="margin-top:20px;">
			<h2>سجل مهام الاستيراد والقابلية للاستئناف</h2>
			<table class="widefat striped">
				<thead>
					<tr><th>المهمة</th><th>الإجمالي</th><th>تمت معالجته</th><th>جديد</th><th>محدّث</th><th>الأخطاء</th><th>الحالة</th><th>إجراءات</th></tr>
				</thead>
				<tbody>
					<?php if ( empty( $jobs ) ) : ?>
						<tr><td colspan="8">لم يتم تنفيذ أي استيراد بعد.</td></tr>
					<?php else : ?>
						<?php foreach ( $jobs as $j ) : ?>
							<?php
							$err_url = wp_nonce_url(
								admin_url( 'admin-post.php?action=an_export_import_errors&job_key=' . rawurlencode( $j['job_key'] ) ),
								'an_export_errors_' . $j['job_key']
							);
							?>
							<tr>
								<td><code><?php echo esc_html( $j['job_key'] ); ?></code></td>
								<td><?php echo esc_html( (string) $j['total_rows'] ); ?></td>
								<td><?php echo esc_html( (string) $j['processed_rows'] ); ?></td>
								<td><?php echo esc_html( (string) $j['created_count'] ); ?></td>
								<td><?php echo esc_html( (string) $j['updated_count'] ); ?></td>
								<td><?php echo esc_html( (string) $j['error_count'] ); ?></td>
								<td><?php echo esc_html( $j['status'] ); ?></td>
								<td>
									<?php if ( 'completed' !== $j['status'] ) : ?>
										<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=abou-nakhra-csv&job_key=' . rawurlencode( $j['job_key'] ) ) ); ?>">استئناف</a>
									<?php endif; ?>
									<?php if ( (int) $j['error_count'] > 0 ) : ?>
										<a class="button button-small" href="<?php echo esc_url( $err_url ); ?>">تقرير الأخطاء CSV</a>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
		self::page_footer();
	}

	public static function handle_upload_csv_job(): void {
		if ( ! current_user_can( 'abou_import_export' ) ) {
			wp_die( 'غير مصرح.', 403 );
		}
		check_admin_referer( 'an_upload_csv_job' );

		if ( empty( $_FILES['csv_file']['tmp_name'] ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=abou-nakhra-csv&an_error=' . rawurlencode( 'يرجى اختيار ملف CSV.' ) ) );
			exit;
		}

		$file = $_FILES['csv_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$ext  = strtolower( pathinfo( (string) ( $file['name'] ?? '' ), PATHINFO_EXTENSION ) );
		if ( 'csv' !== $ext ) {
			wp_safe_redirect( admin_url( 'admin.php?page=abou-nakhra-csv&an_error=' . rawurlencode( 'يُسمح فقط برفع ملفات CSV.' ) ) );
			exit;
		}

		$upload_dir  = wp_upload_dir();
		$imports_dir = trailingslashit( $upload_dir['basedir'] ) . 'abou-nakhra-imports';
		wp_mkdir_p( $imports_dir );

		// Secure imports folder against direct web access.
		if ( ! file_exists( $imports_dir . '/.htaccess' ) ) {
			file_put_contents( $imports_dir . '/.htaccess', "Require all denied\n" );
		}

		$dest = trailingslashit( $imports_dir ) . 'import-' . gmdate( 'YmdHis' ) . '-' . wp_generate_password( 6, false, false ) . '.csv';
		if ( ! move_uploaded_file( $file['tmp_name'], $dest ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=abou-nakhra-csv&an_error=' . rawurlencode( 'تعذر حفظ الملف المرفوع.' ) ) );
			exit;
		}

		$job = Abou_Nakhra_CSV_Import_Export::create_job_from_file( $dest, get_current_user_id() );
		if ( empty( $job['ok'] ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=abou-nakhra-csv&an_error=' . rawurlencode( $job['error'] ?? 'خطأ في الملف' ) ) );
			exit;
		}

		$notice = sprintf( 'تم فحص الملف (%d صف) — أخطاء مبدئية: %d. اضغط بدء الاستيراد للمتابعة.', $job['total_rows'], count( $job['validation_errors'] ) );
		wp_safe_redirect( admin_url( 'admin.php?page=abou-nakhra-csv&job_key=' . rawurlencode( $job['job_key'] ) . '&an_notice=' . rawurlencode( $notice ) ) );
		exit;
	}

	public static function render_ledger_page(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_stock() ) {
			wp_die( 'غير مصرح.', 403 );
		}

		$pid       = absint( $_GET['product_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$movements = Abou_Nakhra_Inventory::get_movements( 150, $pid );

		self::page_header( 'سجل حركات المخزون', 'تتبع دقيق لكل عملية سحب أو استعادة أو تعديل يدوي مع السبب واسم المستخدم.' );
		?>
		<div class="an-card">
			<table class="widefat striped">
				<thead>
					<tr><th>#</th><th>التاريخ</th><th>SKU / المنتج</th><th>السابق</th><th>التغيير</th><th>الجديد</th><th>السبب</th><th>المصدر</th><th>رقم الطلب</th><th>المسؤول</th></tr>
				</thead>
				<tbody>
					<?php if ( empty( $movements ) ) : ?>
						<tr><td colspan="10">لا توجد حركات مسجلة بعد.</td></tr>
					<?php else : ?>
						<?php foreach ( $movements as $m ) : ?>
							<?php
							$p_obj = wc_get_product( (int) ( $m['variation_id'] ?: $m['product_id'] ) );
							$delta = (int) $m['qty_delta'];
							?>
							<tr>
								<td><?php echo esc_html( (string) $m['id'] ); ?></td>
								<td><?php echo esc_html( (string) $m['created_at'] ); ?></td>
								<td><code><?php echo esc_html( $m['sku'] ?: '—' ); ?></code> <?php echo $p_obj ? esc_html( $p_obj->get_name() ) : ''; ?></td>
								<td><?php echo esc_html( (string) $m['previous_qty'] ); ?></td>
								<td><strong style="color:<?php echo $delta < 0 ? '#c40f13' : '#178a47'; ?>;"><?php echo esc_html( ( $delta > 0 ? '+' : '' ) . $delta ); ?></strong></td>
								<td><strong><?php echo esc_html( (string) $m['new_qty'] ); ?></strong></td>
								<td><?php echo esc_html( (string) $m['reason'] ); ?></td>
								<td><code><?php echo esc_html( (string) $m['source'] ); ?></code></td>
								<td><?php echo $m['order_id'] ? '#' . esc_html( (string) $m['order_id'] ) : '—'; ?></td>
								<td><?php echo esc_html( $m['user_name'] ?: 'النظام' ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
		self::page_footer();
	}

	public static function render_orders_page(): void {
		if ( ! current_user_can( 'abou_manage_orders' ) ) {
			wp_die( 'غير مصرح.', 403 );
		}

		$status_filter  = isset( $_GET['order_status'] ) ? sanitize_key( wp_unslash( $_GET['order_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$channel_filter = isset( $_GET['channel'] ) ? sanitize_key( wp_unslash( $_GET['channel'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search         = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$query_args = array(
			'limit'   => 60,
			'orderby' => 'date',
			'order'   => 'DESC',
		);
		if ( '' !== $status_filter ) {
			$query_args['status'] = $status_filter;
		}
		if ( '' !== $channel_filter ) {
			$query_args['meta_key']   = '_an_order_channel';
			$query_args['meta_value'] = $channel_filter;
		}
		if ( '' !== $search ) {
			if ( is_numeric( ltrim( $search, '#' ) ) ) {
				$exact = wc_get_order( absint( ltrim( $search, '#' ) ) );
				$orders = $exact ? array( $exact ) : array();
			} else {
				$query_args['billing_first_name'] = $search;
				$orders = wc_get_orders( $query_args );
			}
		} else {
			$orders = wc_get_orders( $query_args );
		}

		$all_statuses = wc_get_order_statuses();

		self::page_header( 'إدارة الطلبات والفواتير', 'متابعة طلبات الموقع وواتساب، تغيير الحالة، وطباعة الفواتير.' );
		?>
		<div class="an-card">
			<div class="an-toolbar">
				<form method="get" class="an-inline-form">
					<input type="hidden" name="page" value="abou-nakhra-orders">
					<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="رقم الطلب أو اسم العميل...">
					<select name="order_status">
						<option value="">كل الحالات</option>
						<?php foreach ( $all_statuses as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( str_replace( 'wc-', '', $slug ) ); ?>" <?php selected( $status_filter, str_replace( 'wc-', '', $slug ) ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<select name="channel">
						<option value="">كل القنوات</option>
						<option value="website" <?php selected( $channel_filter, 'website' ); ?>>الموقع</option>
						<option value="whatsapp" <?php selected( $channel_filter, 'whatsapp' ); ?>>واتساب</option>
					</select>
					<button type="submit" class="button button-primary">تصفية</button>
				</form>
			</div>

			<table class="widefat striped">
				<thead>
					<tr><th>الطلب</th><th>التاريخ</th><th>العميل والموبايل</th><th>القناة</th><th>الإجمالي</th><th>الحالة</th><th>تغيير الحالة</th><th>الفاتورة</th></tr>
				</thead>
				<tbody>
					<?php if ( empty( $orders ) ) : ?>
						<tr><td colspan="8">لا توجد طلبات مطابقة.</td></tr>
					<?php else : ?>
						<?php foreach ( $orders as $order ) : ?>
							<?php
							if ( ! $order instanceof WC_Order ) {
								continue;
							}
							$channel     = $order->get_meta( '_an_order_channel', true ) ?: 'website';
							$invoice_url = wp_nonce_url(
								admin_url( 'admin-post.php?action=an_print_invoice&order_id=' . $order->get_id() ),
								'an_print_invoice_' . $order->get_id()
							);
							?>
							<tr>
								<td><strong><a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a></strong></td>
								<td><?php echo esc_html( $order->get_date_created() ? $order->get_date_created()->date_i18n( 'Y-m-d H:i' ) : '' ); ?></td>
								<td>
									<?php echo esc_html( $order->get_billing_first_name() ); ?><br>
									<small dir="ltr"><?php echo esc_html( $order->get_billing_phone() ); ?></small>
								</td>
								<td><?php echo 'whatsapp' === $channel ? '<span class="an-badge an-badge-green">واتساب</span>' : '<span class="an-badge an-badge-navy">الموقع</span>'; ?></td>
								<td><strong><?php echo esc_html( Abou_Nakhra_Store_Settings::format_egp( (float) $order->get_total() ) ); ?></strong></td>
								<td><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></td>
								<td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="an-inline-form">
										<?php wp_nonce_field( 'an_quick_order_' . $order->get_id() ); ?>
										<input type="hidden" name="action" value="an_quick_order_status">
										<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
										<select name="new_status">
											<?php foreach ( $all_statuses as $slug => $label ) : ?>
												<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( 'wc-' . $order->get_status(), $slug ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
										<button type="submit" class="button button-small">تطبيق</button>
									</form>
								</td>
								<td><a href="<?php echo esc_url( $invoice_url ); ?>" target="_blank" class="button button-small">طباعة الفاتورة</a></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
		self::page_footer();
	}

	public static function handle_quick_order_status(): void {
		if ( ! current_user_can( 'abou_manage_orders' ) ) {
			wp_die( 'غير مصرح.', 403 );
		}
		$oid = absint( $_POST['order_id'] ?? 0 );
		check_admin_referer( 'an_quick_order_' . $oid );

		$order = wc_get_order( $oid );
		if ( $order instanceof WC_Order ) {
			$new_status = sanitize_key( wp_unslash( $_POST['new_status'] ?? '' ) );
			$new_status = str_starts_with( $new_status, 'wc-' ) ? substr( $new_status, 3 ) : $new_status;
			$order->update_status( $new_status, 'تحديث الحالة من شاشة طلبات سنتر أبو نخرة.' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=abou-nakhra-orders&an_notice=' . rawurlencode( 'تم تحديث حالة الطلب بنجاح.' ) ) );
		exit;
	}

	public static function render_shipping_page(): void {
		if ( ! current_user_can( 'abou_manage_shipping' ) ) {
			wp_die( 'غير مصرح.', 403 );
		}
		$zones = Abou_Nakhra_Shipping::get_zones( false );
		$govs  = Abou_Nakhra_Orders::egypt_governorates();

		self::page_header( 'مناطق الشحن والاستلام', 'إضافة وتعديل مناطق الشحن للمحافظات أو داخل المدينة أو الاستلام من السنتر، وتحديد الأسعار وحد الشحن المجاني.' );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'an_save_shipping' ); ?>
			<input type="hidden" name="action" value="an_save_shipping">

			<div id="an-zones-list">
				<?php foreach ( $zones as $idx => $zone ) : ?>
					<div class="an-card" style="margin-bottom:16px;">
						<h3>منطقة #<?php echo esc_html( (string) ( $idx + 1 ) ); ?>: <?php echo esc_html( $zone['name'] ); ?></h3>
						<input type="hidden" name="zones[<?php echo esc_attr( (string) $idx ); ?>][id]" value="<?php echo esc_attr( $zone['id'] ); ?>">
						<div class="an-form-grid">
							<p><label>اسم المنطقة / الطريقة<br><input type="text" class="regular-text" name="zones[<?php echo esc_attr( (string) $idx ); ?>][name]" value="<?php echo esc_attr( $zone['name'] ); ?>" required></label></p>
							<p><label>النوع<br>
								<select name="zones[<?php echo esc_attr( (string) $idx ); ?>][type]">
									<option value="delivery" <?php selected( $zone['type'], 'delivery' ); ?>>توصيل / شحن</option>
									<option value="pickup" <?php selected( $zone['type'], 'pickup' ); ?>>استلام من السنتر</option>
								</select>
							</label></p>
							<p><label>سعر الشحن (ج.م — اتركه فارغاً إذا لم يُحدد بعد)<br><input type="number" step="0.01" min="0" name="zones[<?php echo esc_attr( (string) $idx ); ?>][cost]" value="<?php echo ( ! empty( $zone['price_set'] ) && null !== $zone['cost'] ) ? esc_attr( (string) $zone['cost'] ) : ''; ?>"></label></p>
							<p><label>حد الشحن المجاني (0 = معطل)<br><input type="number" step="0.01" min="0" name="zones[<?php echo esc_attr( (string) $idx ); ?>][free_threshold]" value="<?php echo esc_attr( (string) ( $zone['free_threshold'] ?? 0 ) ); ?>"></label></p>
							<p><label><input type="checkbox" name="zones[<?php echo esc_attr( (string) $idx ); ?>][enabled]" value="1" <?php checked( ! empty( $zone['enabled'] ) ); ?>> مفعّلة</label></p>
							<p><label>ملاحظات للعميل<br><input type="text" class="regular-text" name="zones[<?php echo esc_attr( (string) $idx ); ?>][notes]" value="<?php echo esc_attr( (string) ( $zone['notes'] ?? '' ) ); ?>"></label></p>
							<div style="grid-column:1/-1;">
								<label>المحافظات المشمولة (للتوصيل):</label><br>
								<div class="an-gov-grid">
									<?php foreach ( $govs as $code => $gname ) : ?>
										<label style="margin-inline-end:10px;display:inline-block;">
											<input type="checkbox" name="zones[<?php echo esc_attr( (string) $idx ); ?>][governorates][]" value="<?php echo esc_attr( $code ); ?>" <?php checked( in_array( $code, (array) ( $zone['governorates'] ?? array() ), true ) ); ?>>
											<?php echo esc_html( $gname ); ?>
										</label>
									<?php endforeach; ?>
								</div>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="an-card" style="margin-bottom:16px;">
				<h3>+ إضافة منطقة شحن جديدة (اختياري)</h3>
				<?php $next = count( $zones ); ?>
				<div class="an-form-grid">
					<p><label>اسم المنطقة الجديدة<br><input type="text" class="regular-text" name="zones[<?php echo esc_attr( (string) $next ); ?>][name]" placeholder="مثال: محافظات الصعيد"></label></p>
					<p><label>النوع<br><select name="zones[<?php echo esc_attr( (string) $next ); ?>][type]"><option value="delivery">توصيل / شحن</option><option value="pickup">استلام من السنتر</option></select></label></p>
					<p><label>سعر الشحن (ج.م)<br><input type="number" step="0.01" min="0" name="zones[<?php echo esc_attr( (string) $next ); ?>][cost]" placeholder="مثال: 60"></label></p>
					<p><label>حد الشحن المجاني<br><input type="number" step="0.01" min="0" name="zones[<?php echo esc_attr( (string) $next ); ?>][free_threshold]" value="0"></label></p>
					<input type="hidden" name="zones[<?php echo esc_attr( (string) $next ); ?>][enabled]" value="1">
				</div>
			</div>

			<p><button type="submit" class="button button-primary button-large">حفظ مناطق الشحن</button></p>
		</form>
		<?php
		self::page_footer();
	}

	public static function handle_save_shipping(): void {
		if ( ! current_user_can( 'abou_manage_shipping' ) ) {
			wp_die( 'غير مصرح.', 403 );
		}
		check_admin_referer( 'an_save_shipping' );

		$raw_zones = isset( $_POST['zones'] ) && is_array( $_POST['zones'] ) ? wp_unslash( $_POST['zones'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		Abou_Nakhra_Shipping::save_zones( $raw_zones );

		wp_safe_redirect( admin_url( 'admin.php?page=abou-nakhra-shipping&an_notice=' . rawurlencode( 'تم حفظ إعدادات مناطق الشحن بنجاح.' ) ) );
		exit;
	}

	public static function render_settings_page(): void {
		if ( ! current_user_can( 'abou_manage_settings' ) ) {
			wp_die( 'غير مصرح.', 403 );
		}
		$s       = Abou_Nakhra_Store_Settings::get_all();
		$missing = Abou_Nakhra_Payment_Paymob::missing_credentials();
		$webhook = rest_url( Abou_Nakhra_REST_API::NAMESPACE . '/paymob/webhook' );

		self::page_header( 'إعدادات متجر سنتر أبو نخرة', 'تحديث بيانات المتجر، أرقام الواتساب، تنبيهات المخزون، وجاهزية الدفع الإلكتروني عبر Paymob.' );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'an_save_settings' ); ?>
			<input type="hidden" name="action" value="an_save_settings">

			<div class="an-admin-cols">
				<div class="an-card">
					<h2>بيانات المتجر والواتساب</h2>
					<table class="form-table">
						<tr><th>اسم المتجر (عربي)</th><td><input type="text" class="regular-text" name="store_name_ar" value="<?php echo esc_attr( $s['store_name_ar'] ); ?>"></td></tr>
						<tr><th>اسم المتجر (إنجليزي)</th><td><input type="text" class="regular-text" name="store_name_en" value="<?php echo esc_attr( $s['store_name_en'] ); ?>"></td></tr>
						<tr><th>العنوان</th><td><input type="text" class="regular-text" name="address_ar" value="<?php echo esc_attr( $s['address_ar'] ); ?>"></td></tr>
						<tr><th>مواعيد العمل</th><td><input type="text" class="regular-text" name="hours_ar" value="<?php echo esc_attr( $s['hours_ar'] ); ?>"></td></tr>
						<tr><th>الإجازة الأسبوعية</th><td><input type="text" class="regular-text" name="weekly_holiday" value="<?php echo esc_attr( $s['weekly_holiday'] ); ?>"></td></tr>
						<tr><th>أرقام الواتساب (رقم في كل سطر)</th><td><textarea name="whatsapp_numbers" rows="3" class="regular-text" dir="ltr"><?php echo esc_textarea( implode( "\n", (array) $s['whatsapp_numbers'] ) ); ?></textarea></td></tr>
						<tr><th>رقم الواتساب الافتراضي</th><td>
							<select name="whatsapp_default" dir="ltr">
								<?php foreach ( (array) $s['whatsapp_numbers'] as $num ) : ?>
									<option value="<?php echo esc_attr( $num ); ?>" <?php selected( $s['whatsapp_default'], $num ); ?>><?php echo esc_html( $num ); ?></option>
								<?php endforeach; ?>
							</select>
						</td></tr>
						<tr><th>رابط تليجرام</th><td><input type="url" class="regular-text" dir="ltr" name="telegram_url" value="<?php echo esc_attr( $s['telegram_url'] ); ?>"></td></tr>
						<tr><th>شريط الإعلانات أعلى الصفحة</th><td><label><input type="checkbox" name="announcement_enabled" value="1" <?php checked( ! isset( $s['announcement_enabled'] ) || ! empty( $s['announcement_enabled'] ) ); ?>> إظهار الشريط في أعلى المتجر</label></td></tr>
						<tr><th>نص شريط الإعلانات</th><td><input type="text" class="regular-text" name="announcement_text" value="<?php echo esc_attr( (string) ( $s['announcement_text'] ?? 'الشحن داخل أسوان فقط حالياً' ) ); ?>"></td></tr>
						<tr><th>حد تنبيه انخفاض المخزون</th><td><input type="number" min="1" name="low_stock_threshold" value="<?php echo esc_attr( (string) $s['low_stock_threshold'] ); ?>"></td></tr>
					</table>
				</div>

				<div class="an-card">
					<h2>جاهزية الدفع الإلكتروني — Paymob (مصر)</h2>
					<?php if ( ! empty( $missing ) ) : ?>
						<div class="notice notice-warning inline"><p><strong>بيانات الاعتماد الناقصة لتفعيل Paymob:</strong> <?php echo esc_html( implode( '، ', $missing ) ); ?></p></div>
					<?php else : ?>
						<div class="notice notice-success inline"><p>جميع مفاتيح Paymob مضبوطة وجاهزة.</p></div>
					<?php endif; ?>
					<table class="form-table">
						<tr><th>تفعيل بوابة Paymob</th><td><label><input type="checkbox" name="paymob_enabled" value="1" <?php checked( ! empty( $s['paymob_enabled'] ) ); ?>> إتاحة الدفع عبر Paymob عند توفر المفاتيح</label></td></tr>
						<tr><th>وضع الاختبار (Test Mode)</th><td><label><input type="checkbox" name="paymob_test_mode" value="1" <?php checked( ! empty( $s['paymob_test_mode'] ) ); ?>> تشغيل في وضع الاختبار المحلي</label></td></tr>
						<tr><th>Paymob API Key</th><td><input type="password" class="regular-text" dir="ltr" name="paymob_api_key" value="<?php echo esc_attr( Abou_Nakhra_Store_Settings::mask_secret( (string) $s['paymob_api_key'] ) ); ?>" autocomplete="off"></td></tr>
						<tr><th>Integration ID</th><td><input type="text" class="regular-text" dir="ltr" name="paymob_integration_id" value="<?php echo esc_attr( (string) $s['paymob_integration_id'] ); ?>"></td></tr>
						<tr><th>iFrame ID</th><td><input type="text" class="regular-text" dir="ltr" name="paymob_iframe_id" value="<?php echo esc_attr( (string) $s['paymob_iframe_id'] ); ?>"></td></tr>
						<tr><th>HMAC Secret</th><td><input type="password" class="regular-text" dir="ltr" name="paymob_hmac_secret" value="<?php echo esc_attr( Abou_Nakhra_Store_Settings::mask_secret( (string) $s['paymob_hmac_secret'] ) ); ?>" autocomplete="off"></td></tr>
						<tr><th>رابط Webhook للتحقق</th><td><code dir="ltr"><?php echo esc_html( $webhook ); ?></code></td></tr>
					</table>
				</div>
			</div>

			<p style="margin-top:16px;"><button type="submit" class="button button-primary button-large">حفظ كافة الإعدادات</button></p>
		</form>
		<?php
		self::page_footer();
	}

	public static function handle_save_settings(): void {
		if ( ! current_user_can( 'abou_manage_settings' ) ) {
			wp_die( 'غير مصرح.', 403 );
		}
		check_admin_referer( 'an_save_settings' );

		$payload                         = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$payload['announcement_enabled'] = ! empty( $_POST['announcement_enabled'] );
		$payload['paymob_enabled']       = ! empty( $_POST['paymob_enabled'] );
		$payload['paymob_test_mode']     = ! empty( $_POST['paymob_test_mode'] );
		Abou_Nakhra_Store_Settings::update( $payload );

		wp_safe_redirect( admin_url( 'admin.php?page=abou-nakhra-settings&an_notice=' . rawurlencode( 'تم حفظ إعدادات المتجر بنجاح.' ) ) );
		exit;
	}
}
