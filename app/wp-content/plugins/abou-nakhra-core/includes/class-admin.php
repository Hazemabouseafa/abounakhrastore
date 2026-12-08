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
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_an_save_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_an_save_shipping', array( __CLASS__, 'handle_save_shipping' ) );
		add_action( 'admin_post_an_quick_product_update', array( __CLASS__, 'handle_quick_product_update' ) );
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
			'لوحة المتابعة',
			'لوحة المتابعة',
			'abou_view_dashboard',
			'abou-nakhra-dashboard',
			array( __CLASS__, 'render_dashboard_page' )
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'إدارة المنتجات والمخزون',
			'المنتجات والمخزون',
			'abou_manage_inventory',
			'abou-nakhra-inventory',
			array( __CLASS__, 'render_inventory_page' )
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'استيراد وتصدير CSV/Excel',
			'استيراد وتصدير CSV',
			'abou_import_export',
			'abou-nakhra-csv',
			array( __CLASS__, 'render_csv_page' )
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'سجل حركات المخزون',
			'سجل حركات المخزون',
			'abou_manage_inventory',
			'abou-nakhra-ledger',
			array( __CLASS__, 'render_ledger_page' )
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'إدارة الطلبات والفواتير',
			'إدارة الطلبات',
			'abou_manage_orders',
			'abou-nakhra-orders',
			array( __CLASS__, 'render_orders_page' )
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'مناطق الشحن والاستلام',
			'مناطق الشحن',
			'abou_manage_shipping',
			'abou-nakhra-shipping',
			array( __CLASS__, 'render_shipping_page' )
		);

		add_submenu_page(
			'abou-nakhra-dashboard',
			'إعدادات المتجر والدفع',
			'إعدادات المتجر',
			'abou_manage_settings',
			'abou-nakhra-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	public static function enqueue_assets( string $hook ): void {
		if ( false === strpos( $hook, 'abou-nakhra' ) ) {
			return;
		}
		wp_enqueue_style( 'abou-nakhra-admin', ABOU_NAKHRA_CORE_URL . 'assets/admin.css', array(), ABOU_NAKHRA_CORE_VERSION );
		wp_enqueue_script( 'abou-nakhra-admin', ABOU_NAKHRA_CORE_URL . 'assets/admin.js', array(), ABOU_NAKHRA_CORE_VERSION, true );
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
		echo '<div class="wrap an-admin-wrap" dir="rtl">';
		echo '<div class="an-admin-head">';
		echo '<div><h1>' . esc_html( $title ) . '</h1>';
		if ( $subtitle ) {
			echo '<p class="an-admin-sub">' . esc_html( $subtitle ) . '</p>';
		}
		echo '</div></div>';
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

		$low_stock = Abou_Nakhra_Inventory::get_low_stock_products( 20 );
		$best      = wc_get_products(
			array(
				'limit'    => 8,
				'status'   => 'publish',
				'orderby'  => 'meta_value_num',
				'meta_key' => 'total_sales',
				'order'    => 'DESC',
			)
		);

		self::page_header( 'لوحة متابعة سنتر أبو نخرة', 'ملخص المبيعات، الطلبات، تنبيهات المخزون، والمنتجات الأكثر طلباً.' );
		?>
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
				<span class="an-kpi-label">طلبات جديدة / بانتظار التأكيد</span>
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
		<?php
		self::page_footer();
	}

	public static function render_inventory_page(): void {
		if ( ! current_user_can( 'abou_manage_inventory' ) ) {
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

		$query = new WP_Query( $args );

		self::page_header( 'إدارة المنتجات والمخزون', 'تعديل سريع للأسعار، الكميات مع تسجيل سبب التعديل، وإظهار/إخفاء المنتجات.' );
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
					<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>" class="button button-primary">+ إضافة منتج جديد</a>
				</div>
			</div>

			<table class="widefat striped">
				<thead>
					<tr>
						<th>SKU</th>
						<th>المنتج</th>
						<th>الحالة</th>
						<th>السعر الأساسي</th>
						<th>سعر العرض</th>
						<th>الكمية</th>
						<th>سبب التعديل</th>
						<th>حفظ</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $query->posts ) ) : ?>
						<tr><td colspan="8">لا توجد منتجات مطابقة.</td></tr>
					<?php else : ?>
						<?php foreach ( $query->posts as $post ) : ?>
							<?php
							$prod = wc_get_product( $post->ID );
							if ( ! $prod ) {
								continue;
							}
							?>
							<tr>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( 'an_quick_product_' . $prod->get_id() ); ?>
									<input type="hidden" name="action" value="an_quick_product_update">
									<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $prod->get_id() ); ?>">
									<td><code><?php echo esc_html( $prod->get_sku() ?: '—' ); ?></code></td>
									<td>
										<strong><a href="<?php echo esc_url( get_edit_post_link( $prod->get_id() ) ); ?>"><?php echo esc_html( $prod->get_name() ); ?></a></strong>
										<div class="description"><?php echo esc_html( $prod->is_type( 'variable' ) ? 'منتج متعدد الخيارات' : 'منتج بسيط' ); ?></div>
									</td>
									<td>
										<select name="post_status">
											<option value="publish" <?php selected( $prod->get_status(), 'publish' ); ?>>منشور</option>
											<option value="draft" <?php selected( $prod->get_status(), 'draft' ); ?>>مخفي (مسودة)</option>
										</select>
									</td>
									<td><input type="number" step="0.01" min="0" name="regular_price" value="<?php echo esc_attr( (string) $prod->get_regular_price() ); ?>" style="width:95px;"></td>
									<td><input type="number" step="0.01" min="0" name="sale_price" value="<?php echo esc_attr( (string) $prod->get_sale_price() ); ?>" style="width:95px;"></td>
									<td><input type="number" step="1" min="0" name="stock_qty" value="<?php echo esc_attr( (string) ( $prod->managing_stock() ? $prod->get_stock_quantity() : 0 ) ); ?>" style="width:75px;"></td>
									<td><input type="text" name="reason" value="جرد / تحديث إداري" style="width:150px;"></td>
									<td><button type="submit" class="button button-secondary">تحديث</button></td>
								</form>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
		self::page_footer();
	}

	public static function handle_quick_product_update(): void {
		if ( ! current_user_can( 'abou_manage_inventory' ) ) {
			wp_die( 'غير مصرح.', 403 );
		}
		$pid = absint( $_POST['product_id'] ?? 0 );
		check_admin_referer( 'an_quick_product_' . $pid );

		$prod = wc_get_product( $pid );
		if ( ! $prod ) {
			wp_safe_redirect( admin_url( 'admin.php?page=abou-nakhra-inventory&an_error=' . rawurlencode( 'المنتج غير موجود.' ) ) );
			exit;
		}

		$status = in_array( $_POST['post_status'] ?? 'publish', array( 'publish', 'draft' ), true ) ? sanitize_key( wp_unslash( $_POST['post_status'] ) ) : 'publish';
		$prod->set_status( $status );

		if ( ! $prod->is_type( 'variable' ) ) {
			if ( isset( $_POST['regular_price'] ) && '' !== $_POST['regular_price'] ) {
				$prod->set_regular_price( wc_format_decimal( wp_unslash( $_POST['regular_price'] ) ) );
			}
			if ( isset( $_POST['sale_price'] ) ) {
				$sale = trim( sanitize_text_field( wp_unslash( $_POST['sale_price'] ) ) );
				$prod->set_sale_price( '' === $sale ? '' : wc_format_decimal( $sale ) );
			}
		}
		$prod->save();

		if ( isset( $_POST['stock_qty'] ) && ! $prod->is_type( 'variable' ) ) {
			$new_qty = max( 0, (int) $_POST['stock_qty'] );
			$reason  = sanitize_text_field( wp_unslash( $_POST['reason'] ?? 'تحديث يدوي' ) );
			Abou_Nakhra_Inventory::adjust_stock( $pid, $new_qty, $reason, 'تحديث من شاشة المنتجات السريعة', 'manual_adjustment' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=abou-nakhra-inventory&an_notice=' . rawurlencode( 'تم تحديث المنتج والمخزون بنجاح.' ) ) );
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
		if ( ! current_user_can( 'abou_manage_inventory' ) ) {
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

		$payload = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$payload['paymob_enabled']   = ! empty( $_POST['paymob_enabled'] );
		$payload['paymob_test_mode'] = ! empty( $_POST['paymob_test_mode'] );
		Abou_Nakhra_Store_Settings::update( $payload );

		wp_safe_redirect( admin_url( 'admin.php?page=abou-nakhra-settings&an_notice=' . rawurlencode( 'تم حفظ إعدادات المتجر بنجاح.' ) ) );
		exit;
	}
}
