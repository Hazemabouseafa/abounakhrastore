<?php
/**
 * Admin Users & Granular Permissions Management Panel for سنتر أبو نخرة.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_Admin_Users {

	public static function init(): void {
		add_action( 'admin_post_an_create_staff_user', array( __CLASS__, 'handle_create_staff_user' ) );
		add_action( 'admin_post_an_save_user_permissions', array( __CLASS__, 'handle_save_user_permissions' ) );
		add_action( 'admin_post_an_delete_staff_user', array( __CLASS__, 'handle_delete_staff_user' ) );
	}

	private static function panel_url( array $args = array() ): string {
		$base = admin_url( 'admin.php?page=abou-nakhra-dashboard&tab=users' );
		return ! empty( $args ) ? add_query_arg( $args, $base ) : $base;
	}

	/**
	 * Shared grouped permission checkboxes matrix for Create & Edit user forms.
	 */
	private static function render_permission_checkboxes( string $form_scope, array $checked_keys ): void {
		$defs   = Abou_Nakhra_Roles::get_permission_definitions();
		$groups = array();
		foreach ( $defs as $key => $meta ) {
			$grp            = (string) $meta['group'];
			$groups[ $grp ][ $key ] = $meta;
		}
		?>
		<div class="an-perm-groups" data-perm-scope="<?php echo esc_attr( $form_scope ); ?>">
			<?php foreach ( $groups as $group_title => $items ) : ?>
				<div class="an-perm-group">
					<h4 class="an-perm-group__title"><?php echo esc_html( $group_title ); ?></h4>
					<div class="an-perm-list">
						<?php foreach ( $items as $key => $meta ) : ?>
							<label class="an-perm-item">
								<input
									type="checkbox"
									name="perms[]"
									value="<?php echo esc_attr( $key ); ?>"
									<?php checked( in_array( $key, $checked_keys, true ) ); ?>
								>
								<span>
									<strong><?php echo esc_html( $meta['label'] ); ?></strong>
									<small class="description" style="display:block;"><?php echo esc_html( $meta['desc'] ); ?></small>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Render Overview Users & Granular Permissions Management Panel.
	 */
	public static function render_users_panel(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_users() ) {
			wp_die( 'غير مصرح لك بإدارة المستخدمين والصلاحيات.', 403 );
		}

		$defs  = Abou_Nakhra_Roles::get_permission_definitions();
		$users = get_users(
			array(
				'orderby' => 'ID',
				'order'   => 'ASC',
				'number'  => 100,
			)
		);
		$current_uid = get_current_user_id();
		?>
		<div class="an-card" style="margin-bottom:18px;">
			<h2>+ إضافة مستخدم جديد وتحديد صلاحياته بدقة</h2>
			<p class="description">أنشئ حساباً جديداً لفريق العمل وحدد ما يُسمح له بالضبط (مثل إضافة منتجات وحذف منتجاته فقط دون منتجات الآخرين).</p>

			<div class="an-perm-presets" style="margin:10px 0 14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
				<strong>قوالب سريعة:</strong>
				<button type="button" class="button" data-perm-preset="create_products,edit_own_products,delete_own_products" data-target-scope="new-user">موظف منتجات (إنشاء + تعديل وحذف منتجاته فقط)</button>
				<button type="button" class="button" data-perm-preset="import_from_url,import_from_amazon,edit_own_products,delete_own_products" data-target-scope="new-user">موظف سحب منتجات من Amazon والمواقع</button>
				<button type="button" class="button" data-perm-preset="create_products,import_from_url,import_from_amazon,edit_all_products,manage_stock,manage_categories" data-target-scope="new-user">مسؤول كتالوج ومخزون (بدون حذف/إعدادات)</button>
				<button type="button" class="button" data-perm-preset="manage_orders,manage_shipping" data-target-scope="new-user">مسؤول طلبات وشحن فقط</button>
				<button type="button" class="button" data-perm-preset="" data-target-scope="new-user">مسح الاختيارات</button>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'an_create_staff_user' ); ?>
				<input type="hidden" name="action" value="an_create_staff_user">

				<div class="an-form-grid">
					<p>
						<label for="an-new-user-login"><strong>اسم المستخدم (بالإنجليزية للدخول) *</strong></label><br>
						<input id="an-new-user-login" type="text" name="user_login" dir="ltr" required placeholder="staff_ahmed" style="width:100%;">
					</p>
					<p>
						<label for="an-new-user-name"><strong>الاسم الظاهر في اللوحة *</strong></label><br>
						<input id="an-new-user-name" type="text" name="display_name" required placeholder="أحمد محمود" style="width:100%;">
					</p>
					<p>
						<label for="an-new-user-email"><strong>البريد الإلكتروني *</strong></label><br>
						<input id="an-new-user-email" type="email" name="user_email" dir="ltr" required placeholder="ahmed@abounakhra.local" style="width:100%;">
					</p>
					<p>
						<label for="an-new-user-pass"><strong>كلمة المرور *</strong></label><br>
						<input id="an-new-user-pass" type="password" name="user_pass" dir="ltr" required minlength="8" autocomplete="new-password" placeholder="8 أحرف/أرقام على الأقل" style="width:100%;">
					</p>
				</div>

				<h3 style="margin:12px 0 8px;">اختر الصلاحيات المسموحة لهذا المستخدم:</h3>
				<?php self::render_permission_checkboxes( 'new-user', array( 'create_products', 'edit_own_products', 'delete_own_products' ) ); ?>

				<p style="margin-top:16px;">
					<button type="submit" class="button button-primary button-large">+ إنشاء الحساب وتطبيق الصلاحيات</button>
				</p>
			</form>
		</div>

		<div class="an-card">
			<h2>تعديل صلاحيات المستخدمين الحاليين</h2>
			<p class="description">يمكنك اختيار أي مستخدم أدناه لتحديد أو تعديل صلاحياته الفردية، أو تغيير كلمة مروره، أو حذف الحسابات غير المستخدمة.</p>

			<?php if ( empty( $users ) ) : ?>
				<p>لا يوجد مستخدمون حالياً.</p>
			<?php else : ?>
				<?php foreach ( $users as $u ) : ?>
					<?php
					if ( ! $u instanceof WP_User ) {
						continue;
					}
					$uid        = (int) $u->ID;
					$is_admin   = user_can( $uid, 'manage_options' );
					$user_perms = Abou_Nakhra_Roles::get_user_permissions( $uid );
					$prod_count = (int) count_user_posts( $uid, 'product', false );
					?>
					<div class="an-user-perm-card">
						<div class="an-card-head" style="margin-bottom:8px;">
							<div>
								<strong style="font-size:15px;"><?php echo esc_html( $u->display_name ?: $u->user_login ); ?></strong>
								<code dir="ltr" style="margin-inline:6px;"><?php echo esc_html( $u->user_login ); ?></code>
								<span class="description" dir="ltr"><?php echo esc_html( $u->user_email ); ?></span>
								<?php if ( $uid === $current_uid ) : ?>
									<span class="an-badge an-badge-blue">حسابك الحالي</span>
								<?php endif; ?>
								<?php if ( $is_admin ) : ?>
									<span class="an-badge an-badge-green">مدير عام (كامل الصلاحيات)</span>
								<?php elseif ( Abou_Nakhra_Roles::user_has_custom_perms( $uid ) ) : ?>
									<span class="an-badge an-badge-yellow">صلاحيات مخصصة (<?php echo esc_html( (string) count( $user_perms ) ); ?>)</span>
								<?php endif; ?>
								<span class="description" style="margin-inline-start:8px;">منتجاته: <strong><?php echo esc_html( (string) $prod_count ); ?></strong></span>
							</div>
						</div>

						<?php if ( $is_admin ) : ?>
							<p class="description" style="margin:4px 0 0;">حساب المدير العام يملك جميع الصلاحيات تلقائياً ومحمي من تقييد أو إزالة الصلاحيات.</p>
						<?php else : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'an_save_user_perms_' . $uid ); ?>
								<input type="hidden" name="action" value="an_save_user_permissions">
								<input type="hidden" name="target_user_id" value="<?php echo esc_attr( (string) $uid ); ?>">

								<div class="an-perm-presets" style="margin:8px 0 10px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
									<small><strong>تحديد سريع:</strong></small>
									<button type="button" class="button button-small" data-perm-preset="create_products,edit_own_products,delete_own_products" data-target-scope="user-<?php echo esc_attr( (string) $uid ); ?>">إضافة + تعديل وحذف منتجاته فقط</button>
									<button type="button" class="button button-small" data-perm-preset="import_from_url,import_from_amazon,edit_own_products,delete_own_products" data-target-scope="user-<?php echo esc_attr( (string) $uid ); ?>">سحب من المواقع وأمازون</button>
									<button type="button" class="button button-small" data-perm-preset="create_products,import_from_url,import_from_amazon,edit_all_products,delete_all_products,manage_stock,manage_categories" data-target-scope="user-<?php echo esc_attr( (string) $uid ); ?>">كل صلاحيات المنتجات والأقسام</button>
									<button type="button" class="button button-small" data-perm-preset="" data-target-scope="user-<?php echo esc_attr( (string) $uid ); ?>">إلغاء الكل</button>
								</div>

								<?php self::render_permission_checkboxes( 'user-' . $uid, $user_perms ); ?>

								<div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;margin-top:12px;">
									<p style="margin:0;">
										<label><strong>تعيين كلمة مرور جديدة (اختياري):</strong></label><br>
										<input type="password" name="new_password" dir="ltr" minlength="8" autocomplete="new-password" placeholder="اتركه فارغاً بدون تغيير">
									</p>
									<button type="submit" class="button button-primary">حفظ صلاحيات المستخدم</button>
								</div>
							</form>

							<?php if ( $uid !== $current_uid && 1 !== $uid ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:8px;" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم؟ سيتم نقل أي منتجات أنشأها للمدير العام حفاظاً على البيانات.');">
									<?php wp_nonce_field( 'an_delete_user_' . $uid ); ?>
									<input type="hidden" name="action" value="an_delete_staff_user">
									<input type="hidden" name="target_user_id" value="<?php echo esc_attr( (string) $uid ); ?>">
									<button type="submit" class="button an-btn-danger">حذف حساب المستخدم</button>
								</form>
							<?php endif; ?>
						<?php endif; ?>

						<?php if ( ! empty( $user_perms ) && ! $is_admin ) : ?>
							<div class="description" style="margin-top:8px;">
								<strong>الملخص الحالي:</strong>
								<?php
								$labels = array();
								foreach ( $user_perms as $pk ) {
									if ( isset( $defs[ $pk ]['label'] ) ) {
										$labels[] = $defs[ $pk ]['label'];
									}
								}
								echo esc_html( implode( ' • ', $labels ) );
								?>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function handle_create_staff_user(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_users() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		check_admin_referer( 'an_create_staff_user' );

		$login   = sanitize_user( wp_unslash( $_POST['user_login'] ?? '' ), true );
		$email   = sanitize_email( wp_unslash( $_POST['user_email'] ?? '' ) );
		$display = sanitize_text_field( wp_unslash( $_POST['display_name'] ?? '' ) );
		$pass    = (string) wp_unslash( $_POST['user_pass'] ?? '' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$perms   = isset( $_POST['perms'] ) && is_array( $_POST['perms'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['perms'] ) ) : array();

		if ( '' === $login || '' === $email || ! is_email( $email ) || strlen( $pass ) < 8 ) {
			wp_safe_redirect( self::panel_url( array( 'an_error' => rawurlencode( 'يرجى إدخال اسم مستخدم وبريد إلكتروني صحيحين وكلمة مرور لا تقل عن 8 أحرف.' ) ) ) );
			exit;
		}
		if ( username_exists( $login ) || email_exists( $email ) ) {
			wp_safe_redirect( self::panel_url( array( 'an_error' => rawurlencode( 'اسم المستخدم أو البريد الإلكتروني مسجل بالفعل.' ) ) ) );
			exit;
		}

		$new_uid = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'display_name' => '' !== $display ? $display : $login,
				'user_pass'    => $pass,
				'role'         => Abou_Nakhra_Roles::ROLE_CUSTOM_STAFF,
			)
		);

		if ( is_wp_error( $new_uid ) ) {
			wp_safe_redirect( self::panel_url( array( 'an_error' => rawurlencode( $new_uid->get_error_message() ) ) ) );
			exit;
		}

		Abou_Nakhra_Roles::apply_user_permissions( (int) $new_uid, $perms );

		wp_safe_redirect( self::panel_url( array( 'an_notice' => rawurlencode( 'تم إنشاء المستخدم "' . ( '' !== $display ? $display : $login ) . '" وتطبيق صلاحياته بنجاح.' ) ) ) );
		exit;
	}

	public static function handle_save_user_permissions(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_users() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		$uid = absint( $_POST['target_user_id'] ?? 0 );
		check_admin_referer( 'an_save_user_perms_' . $uid );

		$user = get_userdata( $uid );
		if ( ! $user instanceof WP_User ) {
			wp_safe_redirect( self::panel_url( array( 'an_error' => rawurlencode( 'المستخدم غير موجود.' ) ) ) );
			exit;
		}
		if ( user_can( $uid, 'manage_options' ) ) {
			wp_safe_redirect( self::panel_url( array( 'an_error' => rawurlencode( 'لا يمكن تقييد صلاحيات حساب المدير العام.' ) ) ) );
			exit;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$perms = isset( $_POST['perms'] ) && is_array( $_POST['perms'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['perms'] ) ) : array();
		Abou_Nakhra_Roles::apply_user_permissions( $uid, $perms );

		$new_pass = (string) wp_unslash( $_POST['new_password'] ?? '' );
		if ( '' !== $new_pass ) {
			if ( strlen( $new_pass ) < 8 ) {
				wp_safe_redirect( self::panel_url( array( 'an_error' => rawurlencode( 'تم حفظ الصلاحيات لكن كلمة المرور الجديدة لم تُحدّث لأنها أقل من 8 أحرف.' ) ) ) );
				exit;
			}
			wp_set_password( $new_pass, $uid );
		}

		wp_safe_redirect( self::panel_url( array( 'an_notice' => rawurlencode( 'تم حفظ وتحديث صلاحيات "' . ( $user->display_name ?: $user->user_login ) . '" بنجاح.' ) ) ) );
		exit;
	}

	public static function handle_delete_staff_user(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_users() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		$uid = absint( $_POST['target_user_id'] ?? 0 );
		check_admin_referer( 'an_delete_user_' . $uid );

		if ( $uid <= 1 || $uid === get_current_user_id() || user_can( $uid, 'manage_options' ) ) {
			wp_safe_redirect( self::panel_url( array( 'an_error' => rawurlencode( 'لا يمكن حذف هذا الحساب.' ) ) ) );
			exit;
		}

		require_once ABSPATH . 'wp-admin/includes/user.php';
		$user = get_userdata( $uid );
		if ( ! $user instanceof WP_User ) {
			wp_safe_redirect( self::panel_url( array( 'an_error' => rawurlencode( 'المستخدم غير موجود.' ) ) ) );
			exit;
		}

		$label    = $user->display_name ?: $user->user_login;
		$reassign = get_current_user_id() > 0 ? get_current_user_id() : 1;
		wp_delete_user( $uid, $reassign );

		wp_safe_redirect( self::panel_url( array( 'an_notice' => rawurlencode( 'تم حذف حساب "' . $label . '" ونقل أي محتوى منسوب له بأمان.' ) ) ) );
		exit;
	}
}
