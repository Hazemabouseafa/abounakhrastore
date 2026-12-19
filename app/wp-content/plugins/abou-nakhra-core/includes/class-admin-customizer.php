<?php
/**
 * Admin Visual Customizer Panels & Handlers for Categories Order, Hero, Carousels, Spotlight Card & 3-Up Tiles.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_Admin_Customizer {

	public static function init(): void {
		add_action( 'admin_post_an_create_category_quick', array( __CLASS__, 'handle_create_category' ) );
		add_action( 'admin_post_an_update_category_quick', array( __CLASS__, 'handle_update_category' ) );
		add_action( 'admin_post_an_move_category_order', array( __CLASS__, 'handle_move_category_order' ) );
		add_action( 'admin_post_an_delete_category_quick', array( __CLASS__, 'handle_delete_category' ) );
		add_action( 'admin_post_an_save_cats_section', array( __CLASS__, 'handle_save_cats_section' ) );
		add_action( 'admin_post_an_save_hero', array( __CLASS__, 'handle_save_hero' ) );
		add_action( 'admin_post_an_save_hero_ticker', array( __CLASS__, 'handle_save_hero_ticker' ) );
		add_action( 'admin_post_an_save_carousels', array( __CLASS__, 'handle_save_carousels' ) );
		add_action( 'admin_post_an_save_spotlight', array( __CLASS__, 'handle_save_spotlight' ) );
		add_action( 'admin_post_an_save_tiles', array( __CLASS__, 'handle_save_tiles' ) );
		add_action( 'admin_post_an_import_product_from_url', array( __CLASS__, 'handle_import_product_from_url' ) );
	}

	private static function dashboard_tab_url( string $tab, array $args = array() ): string {
		$base = admin_url( 'admin.php?page=abou-nakhra-dashboard&tab=' . rawurlencode( $tab ) );
		return ! empty( $args ) ? add_query_arg( $args, $base ) : $base;
	}

	private static function category_select_options( array $cats, string $selected_slug = '' ): void {
		foreach ( $cats as $cat ) {
			$prefix = $cat->parent ? '↳ ' : '';
			echo '<option value="' . esc_attr( $cat->slug ) . '" ' . selected( $selected_slug, $cat->slug, false ) . '>' . esc_html( $prefix . $cat->name ) . '</option>';
		}
	}

	/**
	 * Render Category Manager & Display Order Panel.
	 */
	public static function render_categories_panel(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_categories() ) {
			return;
		}
		$ordered = Abou_Nakhra_Homepage_Settings::get_ordered_categories( false, false );
		$hp      = Abou_Nakhra_Homepage_Settings::get_all();
		$cs      = $hp['cats_section'];
		$total   = count( $ordered );
		?>
		<div class="an-admin-cols" style="margin-bottom:18px;">
			<div class="an-card">
				<h2>+ إضافة قسم جديد</h2>
				<p class="description">أضف قسماً جديداً واختر ترتيب ظهوره في مقدمة أو وسط أو نهاية صف «تسوّق حسب القسم».</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
					<?php wp_nonce_field( 'an_create_category_quick' ); ?>
					<input type="hidden" name="action" value="an_create_category_quick">
					<div class="an-form-grid">
						<p>
							<label><strong>اسم القسم *</strong></label><br>
							<input type="text" name="cat_name" required placeholder="مثال: الأجهزة الإلكترونية" style="width:100%;">
						</p>
						<p>
							<label><strong>ترتيب الظهور (1 = الأول في المقدمة)</strong></label><br>
							<input type="number" name="cat_order" min="1" value="1" style="width:100%;">
						</p>
						<p>
							<label><strong>القسم الأب (اختياري)</strong></label><br>
							<select name="cat_parent" style="width:100%;">
								<option value="0">— قسم رئيسي —</option>
								<?php foreach ( $ordered as $c ) : ?>
									<?php if ( 0 === (int) $c->parent ) : ?>
										<option value="<?php echo esc_attr( (string) $c->term_id ); ?>"><?php echo esc_html( $c->name ); ?></option>
									<?php endif; ?>
								<?php endforeach; ?>
							</select>
						</p>
						<p>
							<label><strong>صورة القسم</strong></label><br>
							<input type="file" name="cat_image" accept="image/jpeg,image/png,image/webp,image/gif" style="width:100%;">
						</p>
					</div>
					<p>
						<label><input type="checkbox" name="show_in_home" value="1" checked> إظهار القسم في قسم «تسوّق حسب القسم» بالصفحة الرئيسية</label>
					</p>
					<p>
						<label><strong>وصف مختصر (اختياري)</strong></label><br>
						<input type="text" name="cat_desc" class="large-text" placeholder="وصف مختصر يظهر داخل صفحة القسم">
					</p>
					<button type="submit" class="button button-primary button-large">+ إضافة القسم الآن</button>
				</form>
			</div>

			<div class="an-card">
				<h2>إعدادات قسم «تسوّق حسب القسم» بالرئيسية</h2>
				<p class="description">تحكم في عنوان القسم بالصفحة الرئيسية وعدد الأقسام المعروضة في الصف.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'an_save_cats_section' ); ?>
					<input type="hidden" name="action" value="an_save_cats_section">
					<table class="form-table">
						<tr>
							<th>عنوان القسم بالرئيسية</th>
							<td><input type="text" class="regular-text" name="cats_title" value="<?php echo esc_attr( $cs['title'] ); ?>"></td>
						</tr>
						<tr>
							<th>النص الفرعي</th>
							<td><input type="text" class="regular-text" name="cats_subtitle" value="<?php echo esc_attr( $cs['subtitle'] ); ?>"></td>
						</tr>
						<tr>
							<th>عدد الأقسام بالصف الرئيسي</th>
							<td>
								<input type="number" min="0" max="20" name="cats_limit" value="<?php echo esc_attr( (string) $cs['limit'] ); ?>" style="width:90px;">
								<p class="description">أدخل <code>0</code> لعرض كل الأقسام المفعّلة في صف التصفح.</p>
							</td>
						</tr>
					</table>
					<button type="submit" class="button button-primary">حفظ إعدادات العنوان والعدد</button>
				</form>
			</div>
		</div>

		<div class="an-card">
			<h2>تعديل وترتيب ظهور الأقسام (الأول، الثاني، الثالث...)</h2>
			<p class="description">غيّر رقم الترتيب (1 للأول بمقدمة الصف، 2 للثاني، 3 للثالث...) أو استخدم أسهم النقل لأعلى وأسفل ثم احفظ.</p>
			<div class="an-table-scroll">
				<table class="widefat striped an-products-table">
					<thead>
						<tr>
							<th>الترتيب</th>
							<th>نقل سريع</th>
							<th>الصورة</th>
							<th>اسم القسم والرابط</th>
							<th>الرئيسية</th>
							<th>المنتجات</th>
							<th>تغيير الصورة</th>
							<th>إجراءات</th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $ordered ) ) : ?>
							<tr><td colspan="8">لا توجد أقسام بعد.</td></tr>
						<?php else : ?>
							<?php foreach ( $ordered as $idx => $cat ) : ?>
								<?php
								$cid       = (int) $cat->term_id;
								$pos       = $idx + 1;
								$show_home = get_term_meta( $cid, Abou_Nakhra_Homepage_Settings::META_SHOW_HOME, true );
								$is_home   = ( '0' !== $show_home );
								$thumb_id  = (int) get_term_meta( $cid, 'thumbnail_id', true );
								$thumb_url = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' );
								$form_id   = 'an-cat-form-' . $cid;
								?>
								<tr>
									<td>
										<form id="<?php echo esc_attr( $form_id ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="margin:0;">
											<?php wp_nonce_field( 'an_update_category_' . $cid ); ?>
											<input type="hidden" name="action" value="an_update_category_quick">
											<input type="hidden" name="term_id" value="<?php echo esc_attr( (string) $cid ); ?>">
										</form>
										<select form="<?php echo esc_attr( $form_id ); ?>" name="cat_order" style="min-width:95px;">
											<?php for ( $p = 1; $p <= $total; $p++ ) : ?>
												<option value="<?php echo esc_attr( (string) $p ); ?>" <?php selected( $pos, $p ); ?>>
													<?php
													$label = match ( $p ) {
														1 => '1 (الأول)',
														2 => '2 (الثاني)',
														3 => '3 (الثالث)',
														4 => '4 (الرابع)',
														5 => '5 (الخامس)',
														default => (string) $p,
													};
													echo esc_html( $label );
													?>
												</option>
											<?php endfor; ?>
										</select>
									</td>
									<td>
										<div style="display:flex;gap:4px;">
											<?php if ( $pos > 1 ) : ?>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
													<?php wp_nonce_field( 'an_move_cat_' . $cid ); ?>
													<input type="hidden" name="action" value="an_move_category_order">
													<input type="hidden" name="term_id" value="<?php echo esc_attr( (string) $cid ); ?>">
													<input type="hidden" name="target_pos" value="<?php echo esc_attr( (string) ( $pos - 1 ) ); ?>">
													<button type="submit" class="button button-small" title="تقديم للأول">▲</button>
												</form>
											<?php endif; ?>
											<?php if ( $pos < $total ) : ?>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
													<?php wp_nonce_field( 'an_move_cat_' . $cid ); ?>
													<input type="hidden" name="action" value="an_move_category_order">
													<input type="hidden" name="term_id" value="<?php echo esc_attr( (string) $cid ); ?>">
													<input type="hidden" name="target_pos" value="<?php echo esc_attr( (string) ( $pos + 1 ) ); ?>">
													<button type="submit" class="button button-small" title="تأخير">▼</button>
												</form>
											<?php endif; ?>
										</div>
									</td>
									<td><img src="<?php echo esc_url( (string) $thumb_url ); ?>" alt="" width="40" height="40" class="an-prod-thumb"></td>
									<td>
										<input form="<?php echo esc_attr( $form_id ); ?>" type="text" name="cat_name" value="<?php echo esc_attr( $cat->name ); ?>" required class="an-inline-name">
										<div class="description" style="margin-top:3px;">
											<?php if ( $cat->parent ) : ?>
												<span>قسم فرعي</span> ·
											<?php endif; ?>
											<a href="<?php echo esc_url( get_term_link( $cat ) ); ?>" target="_blank" rel="noopener">عرض منتجات القسم ↗</a>
										</div>
									</td>
									<td>
										<label><input form="<?php echo esc_attr( $form_id ); ?>" type="checkbox" name="show_in_home" value="1" <?php checked( $is_home ); ?>> يظهر</label>
									</td>
									<td><strong><?php echo esc_html( (string) $cat->count ); ?></strong></td>
									<td><input form="<?php echo esc_attr( $form_id ); ?>" type="file" name="cat_image" accept="image/jpeg,image/png,image/webp,image/gif" style="max-width:170px;"></td>
									<td>
										<div class="an-row-actions">
											<button form="<?php echo esc_attr( $form_id ); ?>" type="submit" class="button button-primary">حفظ</button>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;" onsubmit="return confirm('هل أنت متأكد من حذف هذا القسم؟ المنتجات لن تُحذف.');">
												<?php wp_nonce_field( 'an_delete_category_' . $cid ); ?>
												<input type="hidden" name="action" value="an_delete_category_quick">
												<input type="hidden" name="term_id" value="<?php echo esc_attr( (string) $cid ); ?>">
												<button type="submit" class="button an-btn-danger">إزالة</button>
											</form>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Hero Section Customizer Panel.
	 */
	public static function render_hero_panel(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_homepage() ) {
			return;
		}
		$hp   = Abou_Nakhra_Homepage_Settings::get_all();
		$hero = $hp['hero'];
		$desk = ! empty( $hero['desktop_image_id'] )
			? wp_get_attachment_image_url( (int) $hero['desktop_image_id'], 'medium' )
			: ABOU_NAKHRA_THEME_URI . '/assets/images/banners/hero-desktop.webp';
		$mob  = ! empty( $hero['mobile_image_id'] )
			? wp_get_attachment_image_url( (int) $hero['mobile_image_id'], 'medium' )
			: ABOU_NAKHRA_THEME_URI . '/assets/images/banners/hero-mobile.webp';
		?>
		<div class="an-card">
			<h2>تعديل الهيرو سيكشن (البانر الرئيسي بأعلى الصفحة الرئيسية)</h2>
			<p class="description">تحكم في العنوان الرئيسي، النص الترويجي، أزرار الإجراءات، أزرار الأقسام السريعة، وصورة الخلفية للكمبيوتر والجوال.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<?php wp_nonce_field( 'an_save_hero' ); ?>
				<input type="hidden" name="action" value="an_save_hero">

				<div class="an-admin-cols">
					<div>
						<table class="form-table">
							<tr><th>اسم المتجر / الشريط العلوي</th><td><input type="text" class="regular-text" name="hero[kicker]" value="<?php echo esc_attr( $hero['kicker'] ); ?>"></td></tr>
							<tr><th>العنوان الرئيسي (السطر الأول)</th><td><input type="text" class="regular-text" name="hero[title]" value="<?php echo esc_attr( $hero['title'] ); ?>"></td></tr>
							<tr><th>العنوان المميز بالأصفر</th><td><input type="text" class="regular-text" name="hero[accent]" value="<?php echo esc_attr( $hero['accent'] ); ?>"></td></tr>
							<tr><th>النص التوضيحي</th><td><textarea name="hero[text]" rows="3" class="large-text"><?php echo esc_textarea( $hero['text'] ); ?></textarea></td></tr>
							<tr><th>نص الزر الرئيسي</th><td><input type="text" class="regular-text" name="hero[cta1_text]" value="<?php echo esc_attr( $hero['cta1_text'] ); ?>"></td></tr>
							<tr><th>رابط الزر الرئيسي</th><td><input type="text" class="regular-text" dir="ltr" name="hero[cta1_url]" value="<?php echo esc_attr( $hero['cta1_url'] ); ?>" placeholder="اتركه فارغاً للتوجيه إلى صفحة المنتجات"></td></tr>
							<tr><th>نص الزر الثانوي</th><td><input type="text" class="regular-text" name="hero[cta2_text]" value="<?php echo esc_attr( $hero['cta2_text'] ); ?>"></td></tr>
							<tr><th>رابط الزر الثانوي</th><td><input type="text" class="regular-text" dir="ltr" name="hero[cta2_url]" value="<?php echo esc_attr( $hero['cta2_url'] ); ?>" placeholder="#categories"></td></tr>
							<tr>
								<th>أزرار الأقسام السريعة</th>
								<td>
									<label><input type="checkbox" name="hero[show_chips]" value="1" <?php checked( ! empty( $hero['show_chips'] ) ); ?>> إظهار أزرار الأقسام أسفل الهيرو</label><br><br>
									العدد الأقصى: <input type="number" min="1" max="12" name="hero[chips_limit]" value="<?php echo esc_attr( (string) $hero['chips_limit'] ); ?>" style="width:70px;">
								</td>
							</tr>
						</table>
					</div>

					<div>
						<h3>صور الهيرو سيكشن</h3>
						<div class="an-img-preview-box">
							<p><strong>صورة الخلفية — شاشات الكمبيوتر (1440×760):</strong></p>
							<?php if ( $desk ) : ?>
								<img src="<?php echo esc_url( (string) $desk ); ?>" alt="" style="max-width:100%;max-height:160px;border-radius:10px;border:1px solid #e6e0d6;">
							<?php endif; ?>
							<p><input type="file" name="hero_desktop_image" accept="image/jpeg,image/png,image/webp,image/gif"></p>
							<?php if ( ! empty( $hero['desktop_image_id'] ) ) : ?>
								<label><input type="checkbox" name="reset_desktop_image" value="1"> استعادة الصورة الافتراضية للكمبيوتر</label>
							<?php endif; ?>
						</div>
						<hr>
						<div class="an-img-preview-box">
							<p><strong>صورة الخلفية — شاشات الجوال:</strong></p>
							<?php if ( $mob ) : ?>
								<img src="<?php echo esc_url( (string) $mob ); ?>" alt="" style="max-width:220px;max-height:160px;border-radius:10px;border:1px solid #e6e0d6;">
							<?php endif; ?>
							<p><input type="file" name="hero_mobile_image" accept="image/jpeg,image/png,image/webp,image/gif"></p>
							<?php if ( ! empty( $hero['mobile_image_id'] ) ) : ?>
								<label><input type="checkbox" name="reset_mobile_image" value="1"> استعادة الصورة الافتراضية للجوال</label>
							<?php endif; ?>
						</div>
					</div>
				</div>

				<p style="margin-top:16px;"><button type="submit" class="button button-primary button-large">حفظ تعديلات الهيرو سيكشن</button></p>
			</form>
		</div>
		<?php
	}

	/**
	 * Render Post-Hero Moving Promo Marquee Ticker Editor with built-in Emoji Picker.
	 */
	public static function render_ticker_panel(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_homepage() ) {
			return;
		}
		$hp     = Abou_Nakhra_Homepage_Settings::get_all();
		$ticker  = isset( $hp['hero_ticker'] ) && is_array( $hp['hero_ticker'] ) ? $hp['hero_ticker'] : array();
		$enabled = ! empty( $ticker['enabled'] );
		$sticky  = ! isset( $ticker['sticky'] ) || ! empty( $ticker['sticky'] );
		$badge   = Abou_Nakhra_Homepage_Settings::decode_emoji_text( (string) ( $ticker['badge'] ?? '' ) );
		$text    = Abou_Nakhra_Homepage_Settings::decode_emoji_text( (string) ( $ticker['text'] ?? '' ) );
		$theme   = in_array( $ticker['theme'] ?? 'red', array( 'red', 'royal', 'dark' ), true ) ? (string) $ticker['theme'] : 'red';
		$motion  = in_array( $ticker['motion'] ?? 'auto', array( 'auto', 'scroll' ), true ) ? (string) $ticker['motion'] : 'auto';
		$speed   = min( 60, max( 10, (int) ( $ticker['speed'] ?? 26 ) ) );

		$emoji_groups = array(
			'عروض وتخفيضات' => array( '🔥', '⚡', '💥', '🎉', '✨', '💎', '🏷️', '💯', '🎁', '🛍️', '📢', '🚨' ),
			'أجهزة ومطبخ ومنزل' => array( '🏠', '🍳', '🧊', '📺', '🔌', '🍲', '☕', '🍽️', '🧼', '🧹', '🛋️', '💡' ),
			'شحن وثقة وتنبيه' => array( '🚚', '📦', '📍', '💬', '📞', '✅', '⭐', '⏰', '💛', '🇪🇬', '❤️', '👏' ),
		);
		?>
		<div class="an-card an-ticker-editor" data-ticker-editor>
			<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
				<div>
					<h2 style="margin-bottom:4px;">الشريط المتحرك بعد الهيرو سيكشن (تنويه وعروض متحركة)</h2>
					<p class="description" style="margin:0;">يظهر مباشرة أسفل الهيرو باللون الأحمر، ويثبت لينزل مع الزائر أثناء التمرير بالصفحة، مع إمكانية تفعيله أو إغلاقه وتعديل نصه مع الـ Emojis من هنا.</p>
				</div>
				<span class="an-color-count-badge <?php echo $enabled ? 'is-active' : ''; ?>">
					<?php echo $enabled ? '✅ الشريط مفعّل بالمتجر' : '⛔ الشريط مغلق حالياً'; ?>
				</span>
			</div>

			<div class="an-ticker-preview-wrap">
				<div class="an-ticker-preview-label">معاينة حية للشريط:</div>
				<div class="an-ticker-preview an-ticker-preview--<?php echo esc_attr( $theme ); ?>" data-ticker-preview>
					<span class="an-ticker-preview__badge" data-preview-badge style="<?php echo '' === trim( $badge ) ? 'display:none;' : ''; ?>"><?php echo esc_html( $badge ); ?></span>
					<div class="an-ticker-preview__viewport">
						<span class="an-ticker-preview__text" data-preview-text><?php echo esc_html( $text ); ?></span>
					</div>
				</div>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px;">
				<?php wp_nonce_field( 'an_save_hero_ticker' ); ?>
				<input type="hidden" name="action" value="an_save_hero_ticker">

				<table class="form-table">
					<tr>
						<th>تفعيل / إيقاف الشريط</th>
						<td>
							<label style="font-weight:700;font-size:14px;">
								<input type="checkbox" name="hero_ticker[enabled]" value="1" <?php checked( $enabled ); ?>>
								تفعيل وإظهار الشريط المتحرك في الصفحة الرئيسية (ألغِ التحديد لقفل وإخفاء الشريط)
							</label>
							<br><br>
							<label>
								<input type="checkbox" name="hero_ticker[sticky]" value="1" <?php checked( $sticky ); ?>>
								<strong>نزول الشريط مع الشاشة أثناء السكرول (Sticky):</strong> يبقى ظاهراً ويتحرك نزولاً مع المستخدم طول تصفح الصفحة
							</label>
						</td>
					</tr>
					<tr>
						<th><label for="an-ticker-badge">الشارة الجانبية (اختياري)</label></th>
						<td>
							<input id="an-ticker-badge" type="text" class="regular-text" name="hero_ticker[badge]" value="<?php echo esc_attr( $badge ); ?>" placeholder="اتركه فارغاً لإظهار النص المتحرك فقط بدون شارة">
							<p class="description">اختياري: يظهر بجانب النص لو أردت وضع كلمة قصيرة، وتركه فارغاً يُظهر شريط الكلام المتحرك فقط.</p>
						</td>
					</tr>
					<tr>
						<th><label for="an-ticker-text">نص الشريط المتحرك (مع Emojis) *</label></th>
						<td>
							<textarea id="an-ticker-text" name="hero_ticker[text]" rows="3" class="large-text" required placeholder="مثال: 🔥 الحق آخر عروض الأجهزة الكهربائية عندنا بأسعار حصرية ⚡"><?php echo esc_textarea( $text ); ?></textarea>
							<p class="description">نصيحة: افصل بين أكثر من رسالة باستخدام علامة <code>|</code> ليتم فصلها تلقائياً برمز جمالي داخل الشريط المتحرك.</p>

							<div class="an-emoji-picker" data-emoji-picker>
								<div class="an-emoji-picker__head">
									<strong>لوحة إضافة Emojis مع النص</strong>
									<span class="description">اضغط في مربع النص أعلاه (أو الشارة الجانبية) ثم اختر أي Emoji لإدراجه فوراً:</span>
								</div>
								<?php foreach ( $emoji_groups as $group_label => $emojis ) : ?>
									<div class="an-emoji-group">
										<span class="an-emoji-group__label"><?php echo esc_html( $group_label ); ?>:</span>
										<div class="an-emoji-grid">
											<?php foreach ( $emojis as $emo ) : ?>
												<button type="button" class="button an-emoji-btn" data-emoji-insert="<?php echo esc_attr( $emo ); ?>" title="إدراج <?php echo esc_attr( $emo ); ?>"><?php echo esc_html( $emo ); ?></button>
											<?php endforeach; ?>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</td>
					</tr>
					<tr>
						<th><label for="an-ticker-theme">لون وخلفية الشريط</label></th>
						<td>
							<select id="an-ticker-theme" name="hero_ticker[theme]" data-ticker-theme>
								<option value="red" <?php selected( $theme, 'red' ); ?>>أحمر ملفت للعروض والتنويهات (الافتراضي)</option>
								<option value="royal" <?php selected( $theme, 'royal' ); ?>>أزرق سنتر أبو نخرة الملكي</option>
								<option value="dark" <?php selected( $theme, 'dark' ); ?>>كحلي داكن فاخر</option>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="an-ticker-motion">حركة الكلام داخل الشريط</label></th>
						<td>
							<select id="an-ticker-motion" name="hero_ticker[motion]">
								<option value="auto" <?php selected( $motion, 'auto' ); ?>>حركة تلقائية مستمرة للكلام (الافتراضي)</option>
								<option value="scroll" <?php selected( $motion, 'scroll' ); ?>>تحريك النص أفقياً حسب السكرول</option>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="an-ticker-speed">سرعة الحركة (عند اختيار الحركة التلقائية)</label></th>
						<td>
							<select id="an-ticker-speed" name="hero_ticker[speed]" data-ticker-speed>
								<option value="18" <?php selected( $speed, 18 ); ?>>سريعة (18 ثانية)</option>
								<option value="26" <?php selected( $speed, 26 ); ?>>متوسطة ومريحة للقراءة — موصى به (26 ثانية)</option>
								<option value="38" <?php selected( $speed, 38 ); ?>>هادئة (38 ثانية)</option>
							</select>
						</td>
					</tr>
				</table>

				<p style="margin-top:16px;"><button type="submit" class="button button-primary button-large">حفظ ونشر الشريط المتحرك الآن</button></p>
			</form>
		</div>
		<?php
	}

	/**
	 * Render Carousels Customizer (Promo Banner Slides + Best Sellers Rail + New Arrivals Rail).
	 */
	public static function render_carousels_panel(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_homepage() ) {
			return;
		}
		$hp     = Abou_Nakhra_Homepage_Settings::get_all();
		$cats   = Abou_Nakhra_Homepage_Settings::get_ordered_categories( false, false );
		$slides = $hp['promo_slides'];
		$best   = $hp['best_rail'];
		$new_r  = $hp['new_rail'];
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<?php wp_nonce_field( 'an_save_carousels' ); ?>
			<input type="hidden" name="action" value="an_save_carousels">

			<div class="an-card" style="margin-bottom:18px;">
				<h2>1. شرائح الكاروسيل الترويجي (بعد «الأكثر طلبًا»)</h2>
				<p class="description">عدّل الشرائح الحالية، غيّر نصوصها وألوانها والصور والأقسام المرتبطة بها، أو أضف شريحة جديدة.</p>

				<?php foreach ( $slides as $idx => $sl ) : ?>
					<?php
					$img_a = ! empty( $sl['img_a_id'] ) ? wp_get_attachment_image_url( (int) $sl['img_a_id'], 'thumbnail' ) : '';
					$img_b = ! empty( $sl['img_b_id'] ) ? wp_get_attachment_image_url( (int) $sl['img_b_id'], 'thumbnail' ) : '';
					?>
					<div class="an-slide-box">
						<div class="an-card-head">
							<strong>شريحة #<?php echo esc_html( (string) ( $idx + 1 ) ); ?> — <?php echo esc_html( $sl['title'] ); ?></strong>
							<div style="display:flex;gap:14px;align-items:center;">
								<label><input type="checkbox" name="slides[<?php echo (int) $idx; ?>][enabled]" value="1" <?php checked( ! isset( $sl['enabled'] ) || ! empty( $sl['enabled'] ) ); ?>> مفعّلة</label>
								<label style="color:#c40f13;"><input type="checkbox" name="slides[<?php echo (int) $idx; ?>][delete]" value="1"> حذف هذه الشريحة</label>
							</div>
						</div>
						<div class="an-form-grid">
							<p>
								<label><strong>الترتيب</strong></label><br>
								<input type="number" min="1" name="slides[<?php echo (int) $idx; ?>][order]" value="<?php echo esc_attr( (string) ( $idx + 1 ) ); ?>" style="width:100%;">
							</p>
							<p>
								<label><strong>الوسم العلوي</strong></label><br>
								<input type="text" name="slides[<?php echo (int) $idx; ?>][eyebrow]" value="<?php echo esc_attr( $sl['eyebrow'] ); ?>" style="width:100%;">
							</p>
							<p>
								<label><strong>العنوان الرئيسي *</strong></label><br>
								<input type="text" name="slides[<?php echo (int) $idx; ?>][title]" value="<?php echo esc_attr( $sl['title'] ); ?>" required style="width:100%;">
							</p>
							<p>
								<label><strong>نص الزر</strong></label><br>
								<input type="text" name="slides[<?php echo (int) $idx; ?>][btn_text]" value="<?php echo esc_attr( $sl['btn_text'] ); ?>" style="width:100%;">
							</p>
							<p>
								<label><strong>القسم المرتبط بالزر والصور التلقائية</strong></label><br>
								<select name="slides[<?php echo (int) $idx; ?>][cat_slug]" style="width:100%;">
									<option value="">— اختر قسماً —</option>
									<?php self::category_select_options( $cats, (string) ( $sl['cat_slug'] ?? '' ) ); ?>
								</select>
							</p>
							<p>
								<label><strong>لون الشريحة</strong></label><br>
								<select name="slides[<?php echo (int) $idx; ?>][tone]" style="width:100%;">
									<option value="" <?php selected( $sl['tone'], '' ); ?>>أزرق داكن (افتراضي)</option>
									<option value="promo__slide--red" <?php selected( $sl['tone'], 'promo__slide--red' ); ?>>أحمر مميز</option>
									<option value="promo__slide--sky" <?php selected( $sl['tone'], 'promo__slide--sky' ); ?>>سماوي فاتح</option>
									<option value="promo__slide--yellow" <?php selected( $sl['tone'], 'promo__slide--yellow' ); ?>>ذهبي / أصفر</option>
								</select>
							</p>
							<p>
								<label><strong>رابط مخصص (اختياري بدل القسم)</strong></label><br>
								<input type="url" dir="ltr" name="slides[<?php echo (int) $idx; ?>][custom_url]" value="<?php echo esc_attr( (string) ( $sl['custom_url'] ?? '' ) ); ?>" placeholder="https://..." style="width:100%;">
							</p>
							<p>
								<label><strong>الوصف</strong></label><br>
								<input type="text" name="slides[<?php echo (int) $idx; ?>][desc]" value="<?php echo esc_attr( $sl['desc'] ); ?>" style="width:100%;">
							</p>
							<p>
								<label><strong>صورة كبيرة (A)</strong></label><br>
								<?php if ( $img_a ) : ?>
									<img src="<?php echo esc_url( $img_a ); ?>" alt="" width="40" height="40" class="an-prod-thumb">
									<label><input type="checkbox" name="slides[<?php echo (int) $idx; ?>][reset_a]" value="1"> صورة تلقائية</label><br>
								<?php endif; ?>
								<input type="hidden" name="slides[<?php echo (int) $idx; ?>][img_a_id]" value="<?php echo esc_attr( (string) ( $sl['img_a_id'] ?? 0 ) ); ?>">
								<input type="file" name="slide_img_a_<?php echo (int) $idx; ?>" accept="image/*">
							</p>
							<p>
								<label><strong>صورة ثانية (B)</strong></label><br>
								<?php if ( $img_b ) : ?>
									<img src="<?php echo esc_url( $img_b ); ?>" alt="" width="40" height="40" class="an-prod-thumb">
									<label><input type="checkbox" name="slides[<?php echo (int) $idx; ?>][reset_b]" value="1"> صورة تلقائية</label><br>
								<?php endif; ?>
								<input type="hidden" name="slides[<?php echo (int) $idx; ?>][img_b_id]" value="<?php echo esc_attr( (string) ( $sl['img_b_id'] ?? 0 ) ); ?>">
								<input type="file" name="slide_img_b_<?php echo (int) $idx; ?>" accept="image/*">
							</p>
						</div>
					</div>
				<?php endforeach; ?>

				<div class="an-slide-box an-slide-box--new">
					<h3>+ إضافة شريحة جديدة للكاروسيل (اختياري)</h3>
					<div class="an-form-grid">
						<p><label><strong>الوسم العلوي</strong></label><br><input type="text" name="new_slide[eyebrow]" placeholder="مثال: عروض الأجهزة" style="width:100%;"></p>
						<p><label><strong>العنوان الرئيسي</strong></label><br><input type="text" name="new_slide[title]" placeholder="اتركه فارغاً لو لا تريد الإضافة الآن" style="width:100%;"></p>
						<p><label><strong>الوصف</strong></label><br><input type="text" name="new_slide[desc]" style="width:100%;"></p>
						<p><label><strong>نص الزر</strong></label><br><input type="text" name="new_slide[btn_text]" value="تسوّق القسم" style="width:100%;"></p>
						<p>
							<label><strong>القسم المرتبط</strong></label><br>
							<select name="new_slide[cat_slug]" style="width:100%;">
								<option value="">— اختر قسماً —</option>
								<?php self::category_select_options( $cats ); ?>
							</select>
						</p>
						<p>
							<label><strong>لون الشريحة</strong></label><br>
							<select name="new_slide[tone]" style="width:100%;">
								<option value="">أزرق داكن</option>
								<option value="promo__slide--red">أحمر</option>
								<option value="promo__slide--sky">سماوي</option>
								<option value="promo__slide--yellow">ذهبي</option>
							</select>
						</p>
						<p><label><strong>صورة (A)</strong></label><br><input type="file" name="new_slide_img_a" accept="image/*"></p>
						<p><label><strong>صورة (B)</strong></label><br><input type="file" name="new_slide_img_b" accept="image/*"></p>
					</div>
				</div>
			</div>

			<div class="an-admin-cols" style="margin-bottom:16px;">
				<div class="an-card">
					<h2>2. سلايدر المنتجات الأول («الأكثر طلبًا»)</h2>
					<table class="form-table">
						<tr><th>عنوان القسم</th><td><input type="text" class="regular-text" name="best_rail[title]" value="<?php echo esc_attr( $best['title'] ); ?>"></td></tr>
						<tr><th>النص الفرعي</th><td><input type="text" class="regular-text" name="best_rail[subtitle]" value="<?php echo esc_attr( $best['subtitle'] ); ?>"></td></tr>
						<tr>
							<th>مصدر المنتجات</th>
							<td>
								<select name="best_rail[source]">
									<option value="best_sellers" <?php selected( $best['source'], 'best_sellers' ); ?>>الأكثر مبيعاً تلقائياً</option>
									<option value="featured" <?php selected( $best['source'], 'featured' ); ?>>المنتجات المميزة (Featured)</option>
									<option value="on_sale" <?php selected( $best['source'], 'on_sale' ); ?>>العروض والخصومات</option>
									<option value="newest" <?php selected( $best['source'], 'newest' ); ?>>الأحدث</option>
									<?php foreach ( $cats as $c ) : ?>
										<option value="cat:<?php echo esc_attr( $c->slug ); ?>" <?php selected( $best['source'], 'cat:' . $c->slug ); ?>>قسم: <?php echo esc_html( $c->name ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr><th>عدد المنتجات</th><td><input type="number" min="4" max="16" name="best_rail[limit]" value="<?php echo esc_attr( (string) $best['limit'] ); ?>"></td></tr>
					</table>
				</div>

				<div class="an-card">
					<h2>3. سلايدر المنتجات الثاني («وصل حديثًا»)</h2>
					<table class="form-table">
						<tr><th>عنوان القسم</th><td><input type="text" class="regular-text" name="new_rail[title]" value="<?php echo esc_attr( $new_r['title'] ); ?>"></td></tr>
						<tr><th>النص الفرعي</th><td><input type="text" class="regular-text" name="new_rail[subtitle]" value="<?php echo esc_attr( $new_r['subtitle'] ); ?>"></td></tr>
						<tr>
							<th>مصدر المنتجات</th>
							<td>
								<select name="new_rail[source]">
									<option value="newest" <?php selected( $new_r['source'], 'newest' ); ?>>الأحدث تلقائياً</option>
									<option value="on_sale" <?php selected( $new_r['source'], 'on_sale' ); ?>>العروض والخصومات</option>
									<option value="best_sellers" <?php selected( $new_r['source'], 'best_sellers' ); ?>>الأكثر مبيعاً</option>
									<option value="featured" <?php selected( $new_r['source'], 'featured' ); ?>>المنتجات المميزة</option>
									<?php foreach ( $cats as $c ) : ?>
										<option value="cat:<?php echo esc_attr( $c->slug ); ?>" <?php selected( $new_r['source'], 'cat:' . $c->slug ); ?>>قسم: <?php echo esc_html( $c->name ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr><th>عدد المنتجات</th><td><input type="number" min="4" max="16" name="new_rail[limit]" value="<?php echo esc_attr( (string) $new_r['limit'] ); ?>"></td></tr>
					</table>
				</div>
			</div>

			<button type="submit" class="button button-primary button-large">حفظ كافة تعديلات الكاروسيلات</button>
		</form>
		<?php
	}

	/**
	 * Render Spotlight Card ("نظافة البيت") & Opposite Products Selector.
	 */
	public static function render_spotlight_panel(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_homepage() ) {
			return;
		}
		$hp        = Abou_Nakhra_Homepage_Settings::get_all();
		$sp        = $hp['spotlight'];
		$cats      = Abou_Nakhra_Homepage_Settings::get_ordered_categories( false, false );
		$selected  = array_map( 'intval', (array) ( $sp['product_ids'] ?? array() ) );
		$all_prods = wc_get_products( array( 'status' => 'publish', 'limit' => 80, 'orderby' => 'title', 'order' => 'ASC' ) );
		?>
		<div class="an-card">
			<h2>تعديل كارت «نظافة البيت» والمنتجات المعروضة أمامه</h2>
			<p class="description">تحكم في نصوص الكارت الجانبي، القسم المرتبط به، وأي منتجات تظهر قصاده مباشرة على الصفحة الرئيسية.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'an_save_spotlight' ); ?>
				<input type="hidden" name="action" value="an_save_spotlight">

				<div class="an-admin-cols">
					<div>
						<table class="form-table">
							<tr><th>الوسم العلوي (Eyebrow)</th><td><input type="text" class="regular-text" name="spotlight[eyebrow]" value="<?php echo esc_attr( $sp['eyebrow'] ); ?>"></td></tr>
							<tr><th>عنوان الكارت</th><td><input type="text" class="regular-text" name="spotlight[title]" value="<?php echo esc_attr( $sp['title'] ); ?>"></td></tr>
							<tr><th>الوصف داخل الكارت</th><td><textarea name="spotlight[desc]" rows="3" class="large-text"><?php echo esc_textarea( $sp['desc'] ); ?></textarea></td></tr>
							<tr><th>نص الزر</th><td><input type="text" class="regular-text" name="spotlight[btn_text]" value="<?php echo esc_attr( $sp['btn_text'] ); ?>"></td></tr>
							<tr>
								<th>القسم المعروض (للزر والمنتجات التلقائية)</th>
								<td>
									<select name="spotlight[cat_slug]">
										<option value="">— كل المنتجات —</option>
										<?php self::category_select_options( $cats, (string) ( $sp['cat_slug'] ?? '' ) ); ?>
									</select>
								</td>
							</tr>
							<tr><th>رابط مخصص للزر (اختياري)</th><td><input type="url" class="regular-text" dir="ltr" name="spotlight[custom_url]" value="<?php echo esc_attr( (string) ( $sp['custom_url'] ?? '' ) ); ?>" placeholder="يستخدم رابط القسم لو فارغ"></td></tr>
							<tr><th>عدد المنتجات المقابلة</th><td><input type="number" min="2" max="12" name="spotlight[limit]" value="<?php echo esc_attr( (string) $sp['limit'] ); ?>"></td></tr>
						</table>
					</div>

					<div>
						<h3>تحديد منتجات مخصصة لتظهر قصاد الكارت (اختياري)</h3>
						<p class="description">لو تركتها بدون تحديد، سيعرض المتجر تلقائياً منتجات القسم المختار على اليمين. إذا اخترت منتجات هنا ستظهر هي تحديداً أمام الكارت.</p>
						<div class="an-gov-grid" style="max-height:310px;">
							<?php foreach ( $all_prods as $prod ) : ?>
								<?php $pid = (int) $prod->get_id(); ?>
								<label style="display:flex;align-items:center;gap:8px;padding:4px 0;border-bottom:1px solid #ece7df;">
									<input type="checkbox" name="spotlight_products[]" value="<?php echo esc_attr( (string) $pid ); ?>" <?php checked( in_array( $pid, $selected, true ) ); ?>>
									<span><?php echo esc_html( $prod->get_name() ); ?></span>
									<small class="description">(<?php echo esc_html( Abou_Nakhra_Store_Settings::format_egp( (float) $prod->get_price() ) ); ?>)</small>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				</div>

				<p style="margin-top:16px;"><button type="submit" class="button button-primary button-large">حفظ تعديلات كارت نظافة البيت</button></p>
			</form>
		</div>
		<?php
	}

	/**
	 * Render 3-Up Showcase Tiles Editor ("رتّب بيتك بذكاء" and its two paired tiles).
	 */
	public static function render_tiles_panel(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_homepage() ) {
			return;
		}
		$hp    = Abou_Nakhra_Homepage_Settings::get_all();
		$tiles = $hp['tiles'];
		$cats  = Abou_Nakhra_Homepage_Settings::get_ordered_categories( false, false );
		?>
		<div class="an-card">
			<h2>تعديل «رتّب بيتك بذكاء» والبطاقتين معاها (3 بطاقات عروض)</h2>
			<p class="description">عدّل عناوين وألوان وأقسام وصور البطاقات الثلاث الترويجية على الصفحة الرئيسية أو أعد ترتيبها.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<?php wp_nonce_field( 'an_save_tiles' ); ?>
				<input type="hidden" name="action" value="an_save_tiles">

				<?php foreach ( $tiles as $idx => $tl ) : ?>
					<?php $img = ! empty( $tl['image_id'] ) ? wp_get_attachment_image_url( (int) $tl['image_id'], 'thumbnail' ) : ''; ?>
					<div class="an-slide-box">
						<div class="an-card-head">
							<strong>البطاقة #<?php echo esc_html( (string) ( $idx + 1 ) ); ?> — <?php echo esc_html( $tl['title'] ); ?></strong>
							<div style="display:flex;gap:14px;align-items:center;">
								<label><input type="checkbox" name="tiles[<?php echo (int) $idx; ?>][enabled]" value="1" <?php checked( ! isset( $tl['enabled'] ) || ! empty( $tl['enabled'] ) ); ?>> مفعّلة</label>
								<?php if ( count( $tiles ) > 1 ) : ?>
									<label style="color:#c40f13;"><input type="checkbox" name="tiles[<?php echo (int) $idx; ?>][delete]" value="1"> حذف البطاقة</label>
								<?php endif; ?>
							</div>
						</div>
						<div class="an-form-grid">
							<p>
								<label><strong>الترتيب</strong></label><br>
								<input type="number" min="1" name="tiles[<?php echo (int) $idx; ?>][order]" value="<?php echo esc_attr( (string) ( $idx + 1 ) ); ?>" style="width:100%;">
							</p>
							<p>
								<label><strong>الوسم (Tag)</strong></label><br>
								<input type="text" name="tiles[<?php echo (int) $idx; ?>][tag]" value="<?php echo esc_attr( $tl['tag'] ); ?>" style="width:100%;">
							</p>
							<p>
								<label><strong>عنوان البطاقة *</strong></label><br>
								<input type="text" name="tiles[<?php echo (int) $idx; ?>][title]" value="<?php echo esc_attr( $tl['title'] ); ?>" required style="width:100%;">
							</p>
							<p>
								<label><strong>نص الزر</strong></label><br>
								<input type="text" name="tiles[<?php echo (int) $idx; ?>][cta_text]" value="<?php echo esc_attr( $tl['cta_text'] ); ?>" style="width:100%;">
							</p>
							<p>
								<label><strong>القسم المرتبط</strong></label><br>
								<select name="tiles[<?php echo (int) $idx; ?>][cat_slug]" style="width:100%;">
									<option value="">— اختر قسماً —</option>
									<?php self::category_select_options( $cats, (string) ( $tl['cat_slug'] ?? '' ) ); ?>
								</select>
							</p>
							<p>
								<label><strong>لون البطاقة</strong></label><br>
								<select name="tiles[<?php echo (int) $idx; ?>][tone]" style="width:100%;">
									<option value="" <?php selected( $tl['tone'], '' ); ?>>أزرق سماوي هادئ (رتّب بيتك بذكاء)</option>
									<option value="tile--cream" <?php selected( $tl['tone'], 'tile--cream' ); ?>>كريمي دافئ (سفرة تفرّح ضيوفك)</option>
									<option value="tile--dark" <?php selected( $tl['tone'], 'tile--dark' ); ?>>كحلي داكن (أطقم حلل)</option>
								</select>
							</p>
							<p>
								<label><strong>رابط مخصص (اختياري)</strong></label><br>
								<input type="url" dir="ltr" name="tiles[<?php echo (int) $idx; ?>][custom_url]" value="<?php echo esc_attr( (string) ( $tl['custom_url'] ?? '' ) ); ?>" style="width:100%;">
							</p>
							<p>
								<label><strong>صورة البطاقة</strong></label><br>
								<?php if ( $img ) : ?>
									<img src="<?php echo esc_url( $img ); ?>" alt="" width="40" height="40" class="an-prod-thumb">
									<label><input type="checkbox" name="tiles[<?php echo (int) $idx; ?>][reset_img]" value="1"> صورة القسم التلقائية</label><br>
								<?php endif; ?>
								<input type="hidden" name="tiles[<?php echo (int) $idx; ?>][image_id]" value="<?php echo esc_attr( (string) ( $tl['image_id'] ?? 0 ) ); ?>">
								<input type="file" name="tile_img_<?php echo (int) $idx; ?>" accept="image/*">
							</p>
						</div>
					</div>
				<?php endforeach; ?>

				<div class="an-slide-box an-slide-box--new">
					<h3>+ إضافة بطاقة جديدة (اختياري)</h3>
					<div class="an-form-grid">
						<p><label><strong>الوسم (Tag)</strong></label><br><input type="text" name="new_tile[tag]" style="width:100%;"></p>
						<p><label><strong>عنوان البطاقة</strong></label><br><input type="text" name="new_tile[title]" placeholder="اتركه فارغاً لعدم الإضافة" style="width:100%;"></p>
						<p><label><strong>نص الزر</strong></label><br><input type="text" name="new_tile[cta_text]" value="تصفح الآن" style="width:100%;"></p>
						<p>
							<label><strong>القسم المرتبط</strong></label><br>
							<select name="new_tile[cat_slug]" style="width:100%;">
								<option value="">— اختر قسماً —</option>
								<?php self::category_select_options( $cats ); ?>
							</select>
						</p>
						<p>
							<label><strong>لون البطاقة</strong></label><br>
							<select name="new_tile[tone]" style="width:100%;">
								<option value="">أزرق سماوي هادئ</option>
								<option value="tile--cream">كريمي دافئ</option>
								<option value="tile--dark">كحلي داكن</option>
							</select>
						</p>
						<p><label><strong>صورة البطاقة</strong></label><br><input type="file" name="new_tile_img" accept="image/*"></p>
					</div>
				</div>

				<p style="margin-top:16px;"><button type="submit" class="button button-primary button-large">حفظ تعديلات البطاقات الثلاث</button></p>
			</form>
		</div>
		<?php
	}

	// =========================================================================
	// POST HANDLERS
	// =========================================================================

	public static function handle_create_category(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_categories() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		check_admin_referer( 'an_create_category_quick' );

		$name   = sanitize_text_field( wp_unslash( $_POST['cat_name'] ?? '' ) );
		$desc   = sanitize_text_field( wp_unslash( $_POST['cat_desc'] ?? '' ) );
		$parent = absint( $_POST['cat_parent'] ?? 0 );
		$order  = max( 1, absint( $_POST['cat_order'] ?? 1 ) );
		$show   = ! empty( $_POST['show_in_home'] ) ? '1' : '0';

		if ( '' === $name ) {
			wp_safe_redirect( self::dashboard_tab_url( 'categories', array( 'an_error' => rawurlencode( 'يرجى إدخال اسم القسم.' ) ) ) );
			exit;
		}

		$args = array( 'description' => $desc );
		if ( $parent > 0 && term_exists( $parent, 'product_cat' ) ) {
			$args['parent'] = $parent;
		}

		$res = wp_insert_term( $name, 'product_cat', $args );
		if ( is_wp_error( $res ) ) {
			wp_safe_redirect( self::dashboard_tab_url( 'categories', array( 'an_error' => rawurlencode( $res->get_error_message() ) ) ) );
			exit;
		}

		$tid    = (int) $res['term_id'];
		$att_id = Abou_Nakhra_Homepage_Settings::handle_image_upload( 'cat_image' );
		if ( $att_id > 0 ) {
			update_term_meta( $tid, 'thumbnail_id', $att_id );
		}
		update_term_meta( $tid, Abou_Nakhra_Homepage_Settings::META_SHOW_HOME, $show );
		Abou_Nakhra_Homepage_Settings::set_category_order( $tid, $order );

		wp_safe_redirect( self::dashboard_tab_url( 'categories', array( 'an_notice' => rawurlencode( 'تمت إضافة القسم "' . $name . '" وتحديد ترتيبه بنجاح.' ) ) ) );
		exit;
	}

	public static function handle_update_category(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_categories() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		$tid = absint( $_POST['term_id'] ?? 0 );
		check_admin_referer( 'an_update_category_' . $tid );

		$term = get_term( $tid, 'product_cat' );
		if ( ! $term instanceof WP_Term ) {
			wp_safe_redirect( self::dashboard_tab_url( 'categories', array( 'an_error' => rawurlencode( 'القسم غير موجود.' ) ) ) );
			exit;
		}

		$name  = sanitize_text_field( wp_unslash( $_POST['cat_name'] ?? $term->name ) );
		$order = max( 1, absint( $_POST['cat_order'] ?? 1 ) );
		$show  = ! empty( $_POST['show_in_home'] ) ? '1' : '0';

		if ( '' !== $name && $name !== $term->name ) {
			wp_update_term( $tid, 'product_cat', array( 'name' => $name ) );
		}

		$att_id = Abou_Nakhra_Homepage_Settings::handle_image_upload( 'cat_image' );
		if ( $att_id > 0 ) {
			update_term_meta( $tid, 'thumbnail_id', $att_id );
		}
		update_term_meta( $tid, Abou_Nakhra_Homepage_Settings::META_SHOW_HOME, $show );
		Abou_Nakhra_Homepage_Settings::set_category_order( $tid, $order );

		wp_safe_redirect( self::dashboard_tab_url( 'categories', array( 'an_notice' => rawurlencode( 'تم حفظ تعديلات القسم "' . $name . '" بنجاح.' ) ) ) );
		exit;
	}

	public static function handle_move_category_order(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_categories() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		$tid = absint( $_POST['term_id'] ?? 0 );
		check_admin_referer( 'an_move_cat_' . $tid );

		$target_pos = max( 1, absint( $_POST['target_pos'] ?? 1 ) );
		Abou_Nakhra_Homepage_Settings::set_category_order( $tid, $target_pos );

		wp_safe_redirect( self::dashboard_tab_url( 'categories', array( 'an_notice' => rawurlencode( 'تم تحديث ترتيب ظهور القسم بنجاح.' ) ) ) );
		exit;
	}

	public static function handle_delete_category(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_categories() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		$tid = absint( $_POST['term_id'] ?? 0 );
		check_admin_referer( 'an_delete_category_' . $tid );

		if ( (int) get_option( 'default_product_cat' ) === $tid || $tid <= 0 ) {
			wp_safe_redirect( self::dashboard_tab_url( 'categories', array( 'an_error' => rawurlencode( 'لا يمكن حذف القسم الافتراضي للمتجر.' ) ) ) );
			exit;
		}

		$term = get_term( $tid, 'product_cat' );
		$name = $term instanceof WP_Term ? $term->name : '';
		wp_delete_term( $tid, 'product_cat' );

		wp_safe_redirect( self::dashboard_tab_url( 'categories', array( 'an_notice' => rawurlencode( 'تمت إزالة القسم "' . $name . '" بنجاح.' ) ) ) );
		exit;
	}

	public static function handle_save_cats_section(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_categories() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		check_admin_referer( 'an_save_cats_section' );

		Abou_Nakhra_Homepage_Settings::update_section(
			'cats_section',
			array(
				'title'    => sanitize_text_field( wp_unslash( $_POST['cats_title'] ?? 'تسوّق حسب القسم' ) ),
				'subtitle' => sanitize_text_field( wp_unslash( $_POST['cats_subtitle'] ?? 'اختار القسم وابدأ التصفح' ) ),
				'limit'    => min( 20, max( 0, absint( $_POST['cats_limit'] ?? 6 ) ) ),
			)
		);

		wp_safe_redirect( self::dashboard_tab_url( 'categories', array( 'an_notice' => rawurlencode( 'تم حفظ إعدادات صف الأقسام بالرئيسية.' ) ) ) );
		exit;
	}

	public static function handle_save_hero(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_homepage() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		check_admin_referer( 'an_save_hero' );

		$hp      = Abou_Nakhra_Homepage_Settings::get_all();
		$current = $hp['hero'];
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$in      = isset( $_POST['hero'] ) && is_array( $_POST['hero'] ) ? wp_unslash( $_POST['hero'] ) : array();

		$desk_id = ! empty( $_POST['reset_desktop_image'] ) ? 0 : (int) $current['desktop_image_id'];
		$up_desk = Abou_Nakhra_Homepage_Settings::handle_image_upload( 'hero_desktop_image' );
		if ( $up_desk > 0 ) {
			$desk_id = $up_desk;
		}

		$mob_id = ! empty( $_POST['reset_mobile_image'] ) ? 0 : (int) $current['mobile_image_id'];
		$up_mob = Abou_Nakhra_Homepage_Settings::handle_image_upload( 'hero_mobile_image' );
		if ( $up_mob > 0 ) {
			$mob_id = $up_mob;
		}

		$cta1_url = trim( (string) ( $in['cta1_url'] ?? '' ) );
		$cta2_url = trim( (string) ( $in['cta2_url'] ?? '#categories' ) );

		Abou_Nakhra_Homepage_Settings::update_section(
			'hero',
			array(
				'kicker'           => sanitize_text_field( (string) ( $in['kicker'] ?? '' ) ),
				'title'            => sanitize_text_field( (string) ( $in['title'] ?? '' ) ),
				'accent'           => sanitize_text_field( (string) ( $in['accent'] ?? '' ) ),
				'text'             => sanitize_textarea_field( (string) ( $in['text'] ?? '' ) ),
				'cta1_text'        => sanitize_text_field( (string) ( $in['cta1_text'] ?? 'تسوّق الآن' ) ),
				'cta1_url'         => '' === $cta1_url ? '' : esc_url_raw( $cta1_url ),
				'cta2_text'        => sanitize_text_field( (string) ( $in['cta2_text'] ?? '' ) ),
				'cta2_url'         => str_starts_with( $cta2_url, '#' ) ? sanitize_text_field( $cta2_url ) : ( '' === $cta2_url ? '' : esc_url_raw( $cta2_url ) ),
				'show_chips'       => ! empty( $in['show_chips'] ),
				'chips_limit'      => min( 12, max( 1, absint( $in['chips_limit'] ?? 6 ) ) ),
				'desktop_image_id' => $desk_id,
				'mobile_image_id'  => $mob_id,
			)
		);

		wp_safe_redirect( self::dashboard_tab_url( 'hero', array( 'an_notice' => rawurlencode( 'تم حفظ تعديلات الهيرو سيكشن بنجاح.' ) ) ) );
		exit;
	}

	public static function handle_save_hero_ticker(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_homepage() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		check_admin_referer( 'an_save_hero_ticker' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$in     = isset( $_POST['hero_ticker'] ) && is_array( $_POST['hero_ticker'] ) ? wp_unslash( $_POST['hero_ticker'] ) : array();
		$theme  = in_array( $in['theme'] ?? 'red', array( 'red', 'royal', 'dark' ), true ) ? (string) $in['theme'] : 'red';
		$motion = in_array( $in['motion'] ?? 'auto', array( 'auto', 'scroll' ), true ) ? (string) $in['motion'] : 'auto';
		$speed  = min( 60, max( 10, absint( $in['speed'] ?? 26 ) ) );

		Abou_Nakhra_Homepage_Settings::update_section(
			'hero_ticker',
			array(
				'enabled' => ! empty( $in['enabled'] ),
				'sticky'  => ! empty( $in['sticky'] ),
				'badge'   => sanitize_text_field( (string) ( $in['badge'] ?? '' ) ),
				'text'    => sanitize_textarea_field( (string) ( $in['text'] ?? '' ) ),
				'theme'   => $theme,
				'motion'  => $motion,
				'speed'   => $speed,
			)
		);

		wp_safe_redirect( self::dashboard_tab_url( 'ticker', array( 'an_notice' => rawurlencode( 'تم حفظ الشريط المتحرك بعد الهيرو بنجاح.' ) ) ) );
		exit;
	}

	public static function handle_save_carousels(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_homepage() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		check_admin_referer( 'an_save_carousels' );

		$allowed_tones = array( '', 'promo__slide--red', 'promo__slide--sky', 'promo__slide--yellow' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_slides    = isset( $_POST['slides'] ) && is_array( $_POST['slides'] ) ? wp_unslash( $_POST['slides'] ) : array();
		$clean_slides  = array();

		foreach ( $raw_slides as $idx => $sl ) {
			if ( ! is_array( $sl ) || ! empty( $sl['delete'] ) ) {
				continue;
			}
			$img_a = ! empty( $sl['reset_a'] ) ? 0 : absint( $sl['img_a_id'] ?? 0 );
			$up_a  = Abou_Nakhra_Homepage_Settings::handle_image_upload( 'slide_img_a_' . $idx );
			if ( $up_a > 0 ) {
				$img_a = $up_a;
			}
			$img_b = ! empty( $sl['reset_b'] ) ? 0 : absint( $sl['img_b_id'] ?? 0 );
			$up_b  = Abou_Nakhra_Homepage_Settings::handle_image_upload( 'slide_img_b_' . $idx );
			if ( $up_b > 0 ) {
				$img_b = $up_b;
			}
			$tone  = in_array( (string) ( $sl['tone'] ?? '' ), $allowed_tones, true ) ? (string) $sl['tone'] : '';
			$curl  = trim( (string) ( $sl['custom_url'] ?? '' ) );

			$clean_slides[] = array(
				'_order'     => max( 1, absint( $sl['order'] ?? ( (int) $idx + 1 ) ) ),
				'eyebrow'    => sanitize_text_field( (string) ( $sl['eyebrow'] ?? '' ) ),
				'title'      => sanitize_text_field( (string) ( $sl['title'] ?? '' ) ),
				'desc'       => sanitize_text_field( (string) ( $sl['desc'] ?? '' ) ),
				'btn_text'   => sanitize_text_field( (string) ( $sl['btn_text'] ?? 'تسوّق القسم' ) ),
				'cat_slug'   => sanitize_title( (string) ( $sl['cat_slug'] ?? '' ) ),
				'custom_url' => '' === $curl ? '' : esc_url_raw( $curl ),
				'tone'       => $tone,
				'img_a_id'   => $img_a,
				'img_b_id'   => $img_b,
				'enabled'    => ! empty( $sl['enabled'] ),
			);
		}

		// Optional new slide addition.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$new_sl = isset( $_POST['new_slide'] ) && is_array( $_POST['new_slide'] ) ? wp_unslash( $_POST['new_slide'] ) : array();
		if ( ! empty( trim( (string) ( $new_sl['title'] ?? '' ) ) ) ) {
			$tone = in_array( (string) ( $new_sl['tone'] ?? '' ), $allowed_tones, true ) ? (string) $new_sl['tone'] : '';
			$clean_slides[] = array(
				'_order'     => count( $clean_slides ) + 1,
				'eyebrow'    => sanitize_text_field( (string) ( $new_sl['eyebrow'] ?? '' ) ),
				'title'      => sanitize_text_field( (string) $new_sl['title'] ),
				'desc'       => sanitize_text_field( (string) ( $new_sl['desc'] ?? '' ) ),
				'btn_text'   => sanitize_text_field( (string) ( $new_sl['btn_text'] ?? 'تسوّق القسم' ) ),
				'cat_slug'   => sanitize_title( (string) ( $new_sl['cat_slug'] ?? '' ) ),
				'custom_url' => '',
				'tone'       => $tone,
				'img_a_id'   => Abou_Nakhra_Homepage_Settings::handle_image_upload( 'new_slide_img_a' ),
				'img_b_id'   => Abou_Nakhra_Homepage_Settings::handle_image_upload( 'new_slide_img_b' ),
				'enabled'    => true,
			);
		}

		usort( $clean_slides, static fn( $a, $b ) => (int) $a['_order'] <=> (int) $b['_order'] );
		foreach ( $clean_slides as &$cs ) {
			unset( $cs['_order'] );
		}
		unset( $cs );

		if ( ! empty( $clean_slides ) ) {
			Abou_Nakhra_Homepage_Settings::update_section( 'promo_slides', $clean_slides );
		}

		// Save product rails settings.
		foreach ( array( 'best_rail', 'new_rail' ) as $rk ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$r_in = isset( $_POST[ $rk ] ) && is_array( $_POST[ $rk ] ) ? wp_unslash( $_POST[ $rk ] ) : array();
			Abou_Nakhra_Homepage_Settings::update_section(
				$rk,
				array(
					'title'    => sanitize_text_field( (string) ( $r_in['title'] ?? '' ) ),
					'subtitle' => sanitize_text_field( (string) ( $r_in['subtitle'] ?? '' ) ),
					'source'   => sanitize_text_field( (string) ( $r_in['source'] ?? 'best_sellers' ) ),
					'limit'    => min( 16, max( 4, absint( $r_in['limit'] ?? 8 ) ) ),
				)
			);
		}

		wp_safe_redirect( self::dashboard_tab_url( 'carousels', array( 'an_notice' => rawurlencode( 'تم حفظ تعديلات الكاروسيلات بنجاح.' ) ) ) );
		exit;
	}

	public static function handle_save_spotlight(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_homepage() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		check_admin_referer( 'an_save_spotlight' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$in      = isset( $_POST['spotlight'] ) && is_array( $_POST['spotlight'] ) ? wp_unslash( $_POST['spotlight'] ) : array();
		$prod_ids = isset( $_POST['spotlight_products'] ) && is_array( $_POST['spotlight_products'] )
			? array_values( array_filter( array_map( 'absint', $_POST['spotlight_products'] ) ) )
			: array();
		$curl    = trim( (string) ( $in['custom_url'] ?? '' ) );

		Abou_Nakhra_Homepage_Settings::update_section(
			'spotlight',
			array(
				'eyebrow'     => sanitize_text_field( (string) ( $in['eyebrow'] ?? '' ) ),
				'title'       => sanitize_text_field( (string) ( $in['title'] ?? '' ) ),
				'desc'        => sanitize_textarea_field( (string) ( $in['desc'] ?? '' ) ),
				'btn_text'    => sanitize_text_field( (string) ( $in['btn_text'] ?? 'عرض الكل' ) ),
				'cat_slug'    => sanitize_title( (string) ( $in['cat_slug'] ?? '' ) ),
				'custom_url'  => '' === $curl ? '' : esc_url_raw( $curl ),
				'limit'       => min( 12, max( 2, absint( $in['limit'] ?? 6 ) ) ),
				'product_ids' => $prod_ids,
			)
		);

		wp_safe_redirect( self::dashboard_tab_url( 'spotlight', array( 'an_notice' => rawurlencode( 'تم حفظ تعديلات كارت نظافة البيت وما يقابله بنجاح.' ) ) ) );
		exit;
	}

	public static function handle_save_tiles(): void {
		if ( ! Abou_Nakhra_Roles::can_manage_homepage() ) {
			wp_die( 'غير مصرح.', 403 );
		}
		check_admin_referer( 'an_save_tiles' );

		$allowed_tones = array( '', 'tile--cream', 'tile--dark' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_tiles     = isset( $_POST['tiles'] ) && is_array( $_POST['tiles'] ) ? wp_unslash( $_POST['tiles'] ) : array();
		$clean_tiles   = array();

		foreach ( $raw_tiles as $idx => $tl ) {
			if ( ! is_array( $tl ) || ! empty( $tl['delete'] ) ) {
				continue;
			}
			$img_id = ! empty( $tl['reset_img'] ) ? 0 : absint( $tl['image_id'] ?? 0 );
			$up_img = Abou_Nakhra_Homepage_Settings::handle_image_upload( 'tile_img_' . $idx );
			if ( $up_img > 0 ) {
				$img_id = $up_img;
			}
			$tone = in_array( (string) ( $tl['tone'] ?? '' ), $allowed_tones, true ) ? (string) $tl['tone'] : '';
			$curl = trim( (string) ( $tl['custom_url'] ?? '' ) );

			$clean_tiles[] = array(
				'_order'     => max( 1, absint( $tl['order'] ?? ( (int) $idx + 1 ) ) ),
				'tag'        => sanitize_text_field( (string) ( $tl['tag'] ?? '' ) ),
				'title'      => sanitize_text_field( (string) ( $tl['title'] ?? '' ) ),
				'cta_text'   => sanitize_text_field( (string) ( $tl['cta_text'] ?? 'تصفح الآن' ) ),
				'cat_slug'   => sanitize_title( (string) ( $tl['cat_slug'] ?? '' ) ),
				'custom_url' => '' === $curl ? '' : esc_url_raw( $curl ),
				'tone'       => $tone,
				'image_id'   => $img_id,
				'enabled'    => ! empty( $tl['enabled'] ),
			);
		}

		// Optional new tile.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$new_tl = isset( $_POST['new_tile'] ) && is_array( $_POST['new_tile'] ) ? wp_unslash( $_POST['new_tile'] ) : array();
		if ( ! empty( trim( (string) ( $new_tl['title'] ?? '' ) ) ) ) {
			$tone = in_array( (string) ( $new_tl['tone'] ?? '' ), $allowed_tones, true ) ? (string) $new_tl['tone'] : '';
			$clean_tiles[] = array(
				'_order'     => count( $clean_tiles ) + 1,
				'tag'        => sanitize_text_field( (string) ( $new_tl['tag'] ?? '' ) ),
				'title'      => sanitize_text_field( (string) $new_tl['title'] ),
				'cta_text'   => sanitize_text_field( (string) ( $new_tl['cta_text'] ?? 'تصفح الآن' ) ),
				'cat_slug'   => sanitize_title( (string) ( $new_tl['cat_slug'] ?? '' ) ),
				'custom_url' => '',
				'tone'       => $tone,
				'image_id'   => Abou_Nakhra_Homepage_Settings::handle_image_upload( 'new_tile_img' ),
				'enabled'    => true,
			);
		}

		usort( $clean_tiles, static fn( $a, $b ) => (int) $a['_order'] <=> (int) $b['_order'] );
		foreach ( $clean_tiles as &$ct ) {
			unset( $ct['_order'] );
		}
		unset( $ct );

		if ( ! empty( $clean_tiles ) ) {
			Abou_Nakhra_Homepage_Settings::update_section( 'tiles', $clean_tiles );
		}

		wp_safe_redirect( self::dashboard_tab_url( 'tiles', array( 'an_notice' => rawurlencode( 'تم حفظ تعديلات بطاقات العروض الثلاث بنجاح.' ) ) ) );
		exit;
	}

	/**
	 * Render "Import Product from URL" or dedicated "Import from Amazon" Panel inside Overview.
	 */
	public static function render_import_url_panel( string $mode = 'url' ): void {
		$is_amazon = ( 'amazon' === $mode );
		if ( $is_amazon ? ! Abou_Nakhra_Roles::can_import_amazon() : ! Abou_Nakhra_Roles::can_import_url() ) {
			return;
		}
		$redirect_tab = $is_amazon ? 'amazon' : 'import_url';
		$cats         = Abou_Nakhra_Homepage_Settings::get_ordered_categories( false, false );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$imported_pid = absint( $_GET['imported_pid'] ?? 0 );
		$imported_p   = $imported_pid ? wc_get_product( $imported_pid ) : null;
		?>
		<?php if ( $imported_p instanceof WC_Product ) : ?>
			<div class="an-card" style="margin-bottom:16px;border-right:4px solid #178a47;background:#f3fbf6;">
				<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">
					<div>
						<strong>تم استيراد ونشر «<?php echo esc_html( $imported_p->get_name() ); ?>» بنجاح!</strong>
					</div>
					<div style="display:flex;gap:8px;flex-wrap:wrap;">
						<a class="button button-primary" href="<?php echo esc_url( get_permalink( $imported_pid ) ); ?>" target="_blank" rel="noopener">عرض المنتج بالموقع ↗</a>
						<a class="button" href="<?php echo esc_url( get_edit_post_link( $imported_pid ) ); ?>">تعديل في WooCommerce</a>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( $is_amazon ) : ?>
			<div class="an-card an-amz-box" id="an-amazon-fetch-box" style="margin-bottom:18px;">
				<h2>1. سحب منتج من Amazon (بالرابط أو رمز ASIN)</h2>
				<p class="description">الصق رابط المنتج من أمازون (مثال: <code>amazon.eg/dp/...</code>) أو أدخل رمز <strong>ASIN</strong> المكون من 10 أحرف لسحب العنوان، السعر، المميزات، الصور عالية الدقة، وكل الألوان المتاحة تلقائياً.</p>
				<div class="an-url-fetch-row">
					<select id="an-amz-market" aria-label="اختر متجر أمازون" style="min-width:155px;">
						<option value="amazon.eg">amazon.eg (مصر)</option>
						<option value="amazon.sa">amazon.sa (السعودية)</option>
						<option value="amazon.ae">amazon.ae (الإمارات)</option>
						<option value="amazon.com">amazon.com (العالمي)</option>
						<option value="amazon.co.uk">amazon.co.uk (بريطانيا)</option>
					</select>
					<input id="an-amz-input" type="text" dir="ltr" class="regular-text" placeholder="https://www.amazon.eg/dp/B0XXXXXXXX أو B0D1234567" style="flex:1;min-width:260px;">
					<button type="button" id="an-amz-fetch-btn" class="button button-primary button-large">سحب بيانات المنتج من Amazon</button>
				</div>
				<p id="an-amz-status" class="description" style="margin-top:10px;" aria-live="polite"></p>
				<details id="an-amz-html-wrap" style="margin-top:10px;">
					<summary style="cursor:pointer;font-weight:700;color:#07518A;">في حال طلب أمازون تحقق CAPTCHA: استورد عبر كود الصفحة HTML مباشرة من متصفحك</summary>
					<div style="margin-top:8px;">
						<textarea id="an-amz-html" rows="4" class="large-text" dir="ltr" placeholder="افتح صفحة المنتج في متصفحك، اضغط Ctrl+U ثم انسخ الكود والصقه هنا..."></textarea>
						<p style="margin-top:8px;">
							<button type="button" id="an-amz-parse-html-btn" class="button">تحليل واستخراج البيانات من كود HTML الآن</button>
						</p>
					</div>
				</details>
			</div>
		<?php else : ?>
			<div class="an-card" id="an-url-fetch-box" style="margin-bottom:18px;">
				<h2>1. جلب بيانات المنتج من أي رابط (URL)</h2>
				<p class="description">الصق رابط صفحة المنتج من أي متجر إلكتروني واضغط «جلب بيانات المنتج»، ليتم سحب الاسم والسعر والوصف والصور تلقائياً للمراجعة قبل النشر.</p>
				<div class="an-url-fetch-row">
					<input id="an-url-input" type="url" dir="ltr" class="regular-text" placeholder="https://example.com/product/..." style="flex:1;min-width:260px;">
					<button type="button" id="an-url-fetch-btn" class="button button-primary button-large">جلب بيانات المنتج الآن</button>
				</div>
				<p id="an-url-fetch-status" class="description" style="margin-top:10px;" aria-live="polite"></p>
			</div>
		<?php endif; ?>

		<div class="an-card">
			<h2>2. مراجعة وتعديل المنتج قبل إضافته للمتجر</h2>
			<p class="description">يمكنك تعديل أي حقل واختيار القسم والصورة الرئيسية وصور المعرض، وسيتم حفظ الصور داخل مكتبة وسائط موقعك تلقائياً.</p>
			<form id="an-url-import-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<?php wp_nonce_field( 'an_import_product_from_url' ); ?>
				<input type="hidden" name="action" value="an_import_product_from_url">
				<input type="hidden" name="redirect_tab" value="<?php echo esc_attr( $redirect_tab ); ?>">
				<input type="hidden" id="an-imp-source-url" name="source_url" value="">

				<div class="an-form-grid">
					<p>
						<label for="an-imp-name"><strong>اسم المنتج *</strong></label><br>
						<input id="an-imp-name" type="text" name="product_name" required style="width:100%;" placeholder="اسم المنتج بالعربية أو الإنجليزية">
					</p>
					<p>
						<label for="an-imp-cat"><strong>القسم *</strong></label><br>
						<select id="an-imp-cat" name="product_cat" required style="width:100%;">
							<option value="">اختر القسم...</option>
							<?php foreach ( $cats as $cat ) : ?>
								<option value="<?php echo esc_attr( (string) $cat->term_id ); ?>"><?php echo esc_html( ( $cat->parent ? '↳ ' : '' ) . $cat->name ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p>
						<label for="an-imp-reg"><strong>السعر الأساسي (ج.م) *</strong></label><br>
						<input id="an-imp-reg" type="number" step="0.01" min="0.01" name="regular_price" required style="width:100%;" placeholder="0.00">
					</p>
					<p>
						<label for="an-imp-sale"><strong>سعر العرض (اختياري)</strong></label><br>
						<input id="an-imp-sale" type="number" step="0.01" min="0" name="sale_price" style="width:100%;" placeholder="اتركه فارغاً بدون خصم">
					</p>
					<p>
						<label for="an-imp-stock"><strong>الكمية بالمخزون</strong></label><br>
						<input id="an-imp-stock" type="number" step="1" min="0" name="stock_qty" value="10" style="width:100%;">
					</p>
					<p>
						<label for="an-imp-sku"><strong>كود المنتج SKU (اختياري)</strong></label><br>
						<input id="an-imp-sku" type="text" name="sku" dir="ltr" style="width:100%;" placeholder="يتولد تلقائياً لو فارغاً">
					</p>
					<p>
						<label for="an-imp-brand"><strong>الماركة (اختياري)</strong></label><br>
						<input id="an-imp-brand" type="text" name="brand" style="width:100%;" placeholder="مثال: Korkmaz">
					</p>
					<p>
						<label for="an-imp-status"><strong>الحالة</strong></label><br>
						<select id="an-imp-status" name="post_status" style="width:100%;">
							<option value="publish">منشور بالموقع</option>
							<option value="draft">مخفي (مسودة)</option>
						</select>
					</p>
				</div>

				<p>
					<label for="an-imp-short"><strong>وصف مختصر</strong></label><br>
					<input id="an-imp-short" type="text" name="short_description" class="large-text">
				</p>
				<p>
					<label for="an-imp-desc"><strong>الوصف التفصيلي</strong></label><br>
					<textarea id="an-imp-desc" name="description" rows="4" class="large-text"></textarea>
				</p>

				<?php self::render_color_selector_widget( 'url' ); ?>

				<div class="an-slide-box" style="margin-top:12px;">
					<h3 style="margin-top:0;">صور المنتج المستخرجة</h3>
					<div id="an-imp-images-grid" class="an-imp-images-grid">
						<p class="description">ستظهر هنا صور المنتج بعد جلب الرابط لتحديد الصورة الرئيسية وصور المعرض.</p>
					</div>
					<div class="an-form-grid" style="margin-top:10px;">
						<p>
							<label for="an-imp-manual-img"><strong>أو لصق رابط صورة مباشر (اختياري)</strong></label><br>
							<input id="an-imp-manual-img" type="url" dir="ltr" name="manual_image_url" placeholder="https://.../image.jpg" style="width:100%;">
						</p>
						<p>
							<label for="an-imp-file-img"><strong>أو رفع صورة بديلة من جهازك</strong></label><br>
							<input id="an-imp-file-img" type="file" name="product_image_file" accept="image/jpeg,image/png,image/webp,image/gif" style="width:100%;">
						</p>
					</div>
				</div>

				<p style="margin-top:16px;"><button type="submit" class="button button-primary button-large">+ إضافة ونشر المنتج في المتجر</button></p>
			</form>
		</div>
		<?php
	}

	public static function handle_import_product_from_url(): void {
		$redirect_tab = in_array( $_POST['redirect_tab'] ?? 'import_url', array( 'import_url', 'amazon' ), true )
			? sanitize_key( wp_unslash( $_POST['redirect_tab'] ) )
			: 'import_url';
		$allowed      = ( 'amazon' === $redirect_tab )
			? Abou_Nakhra_Roles::can_import_amazon()
			: Abou_Nakhra_Roles::can_import_url();
		if ( ! $allowed ) {
			wp_die( 'غير مصرح لك باستخدام أداة سحب المنتجات من هذا المصدر.', 403 );
		}
		check_admin_referer( 'an_import_product_from_url' );

		$name       = sanitize_text_field( wp_unslash( $_POST['product_name'] ?? '' ) );
		$cat_id     = absint( $_POST['product_cat'] ?? 0 );
		$reg_price  = wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['regular_price'] ?? '' ) ) );
		$sale_raw   = trim( sanitize_text_field( wp_unslash( $_POST['sale_price'] ?? '' ) ) );
		$sale_price = '' === $sale_raw ? '' : wc_format_decimal( $sale_raw );
		$stock_qty  = max( 0, (int) ( $_POST['stock_qty'] ?? 0 ) );
		$status     = in_array( $_POST['post_status'] ?? 'publish', array( 'publish', 'draft' ), true )
			? sanitize_key( wp_unslash( $_POST['post_status'] ) )
			: 'publish';
		$brand      = sanitize_text_field( wp_unslash( $_POST['brand'] ?? '' ) );
		$short_desc = sanitize_textarea_field( wp_unslash( $_POST['short_description'] ?? '' ) );
		$full_desc  = wp_kses_post( wp_unslash( $_POST['description'] ?? '' ) );
		$source_url = esc_url_raw( trim( (string) wp_unslash( $_POST['source_url'] ?? '' ) ) );
		$sku        = trim( sanitize_text_field( wp_unslash( $_POST['sku'] ?? '' ) ) );

		if ( '' === $name || (float) $reg_price <= 0 ) {
			wp_safe_redirect( self::dashboard_tab_url( $redirect_tab, array( 'an_error' => rawurlencode( 'يرجى إدخال اسم المنتج وسعر أساسي أكبر من صفر.' ) ) ) );
			exit;
		}
		if ( '' !== $sale_price && (float) $sale_price >= (float) $reg_price ) {
			wp_safe_redirect( self::dashboard_tab_url( $redirect_tab, array( 'an_error' => rawurlencode( 'سعر العرض يجب أن يكون أقل من السعر الأساسي.' ) ) ) );
			exit;
		}
		if ( '' === $sku || wc_get_product_id_by_sku( $sku ) > 0 ) {
			$prefix = ( 'amazon' === $redirect_tab ) ? 'AMZ-' : 'AN-URL-';
			do {
				$sku = $prefix . strtoupper( substr( wp_generate_password( 6, false, false ), 0, 6 ) );
			} while ( wc_get_product_id_by_sku( $sku ) > 0 );
		}

		$colors    = self::sanitize_posted_colors( $_POST['colors'] ?? array() );
		$use_vars  = ! empty( $_POST['colors_as_variations'] );
		$main_url  = trim( (string) wp_unslash( $_POST['main_image_url'] ?? '' ) );
		if ( '' === $main_url ) {
			$main_url = trim( (string) wp_unslash( $_POST['manual_image_url'] ?? '' ) );
		}
		$gallery_urls = isset( $_POST['gallery_image_urls'] ) && is_array( $_POST['gallery_image_urls'] )
			? array_map( static fn( $u ) => trim( (string) wp_unslash( $u ) ), $_POST['gallery_image_urls'] )
			: array();

		$result = self::create_product_with_colors(
			array(
				'name'        => $name,
				'cat_id'      => $cat_id,
				'reg_price'   => $reg_price,
				'sale_price'  => $sale_price,
				'stock_qty'   => $stock_qty,
				'status'      => $status,
				'short_desc'  => $short_desc,
				'description' => $full_desc,
				'sku'         => $sku,
				'brand'       => $brand,
				'source_url'  => $source_url,
			),
			$colors,
			array(
				'colors_as_variations' => $use_vars,
				'file_input_key'       => 'product_image_file',
				'main_image_url'       => $main_url,
				'gallery_image_urls'   => $gallery_urls,
				'sku_prefix'           => ( 'amazon' === $redirect_tab ) ? 'AMZ-' : 'AN-URL-',
				'allow_existing_sku'   => false,
				'log_action'           => ( 'amazon' === $redirect_tab ) ? 'استيراد منتج من Amazon' : 'استيراد منتج من رابط',
				'log_note'             => $source_url ? 'المصدر: ' . $source_url : ( ( 'amazon' === $redirect_tab ) ? 'استيراد Amazon' : 'استيراد من URL' ),
				'log_source'           => ( 'amazon' === $redirect_tab ) ? 'amazon_import' : 'url_import',
			)
		);

		if ( empty( $result['ok'] ) ) {
			wp_safe_redirect( self::dashboard_tab_url( $redirect_tab, array( 'an_error' => rawurlencode( (string) ( $result['error'] ?? 'تعذر حفظ المنتج.' ) ) ) ) );
			exit;
		}

		wp_safe_redirect(
			self::dashboard_tab_url(
				$redirect_tab,
				array(
					'imported_pid' => (int) $result['product_id'],
					'an_notice'    => rawurlencode( 'تم استيراد وإضافة المنتج «' . $name . '» بنجاح.' ),
				)
			)
		);
		exit;
	}

	/**
	 * Preset Arabic color swatches exposed in admin product creation widgets.
	 */
	public static function get_preset_colors(): array {
		return array(
			'أسود'    => '#1c2026',
			'أبيض'    => '#f3f1ec',
			'فضي'     => '#c0c5ce',
			'رمادي'   => '#9c958e',
			'أحمر'    => '#c8242c',
			'نبيتي'   => '#7a192a',
			'أزرق'    => '#07518A',
			'سماوي'   => '#55b4f9',
			'كحلي'    => '#04203f',
			'أخضر'    => '#b9d3a4',
			'ذهبي'    => '#d4af37',
			'بيج'     => '#e5d3b3',
			'بني'     => '#6e472b',
			'وردي'    => '#f2c9cf',
			'برتقالي' => '#ea6d24',
			'أصفر'    => '#f9b93f',
			'بنفسجي'  => '#6f42c1',
			'تركواز'  => '#1fb6aa',
		);
	}

	/**
	 * Reusable multi-color selector widget shared by Quick Add & URL Import panels.
	 */
	public static function render_color_selector_widget( string $scope_id ): void {
		$presets = self::get_preset_colors();
		?>
		<div class="an-slide-box an-color-widget" data-scope="<?php echo esc_attr( $scope_id ); ?>" style="margin:12px 0;">
			<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
				<div>
					<h3 style="margin:0 0 4px;">ألوان المنتج (اختياري — لو المنتج متطلب ألوان)</h3>
					<p class="description" style="margin:0;">اختر من الألوان الجاهزة أو أضف لوناً مخصصاً. يمكنك ترك السعر والمخزون فارغين في كل لون ليأخذ سعر ومخزون المنتج الأساسي.</p>
				</div>
				<span class="an-color-count-badge" data-color-count>بدون ألوان</span>
			</div>

			<div class="an-color-presets" role="group" aria-label="الألوان الشائعة">
				<?php foreach ( $presets as $cname => $chex ) : ?>
					<button type="button" class="an-color-chip" data-color-preset data-name="<?php echo esc_attr( $cname ); ?>" data-hex="<?php echo esc_attr( $chex ); ?>">
						<span class="an-color-chip__dot" style="background:<?php echo esc_attr( $chex ); ?>;"></span>
						<span><?php echo esc_html( $cname ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="an-color-custom-row">
				<input type="text" class="regular-text" data-custom-color-name placeholder="اسم لون مخصص (مثال: رخامي / جرانيت / موف)">
				<input type="color" value="#07518A" data-custom-color-hex title="اختر درجة اللون">
				<button type="button" class="button" data-add-custom-color>+ إضافة لون</button>
			</div>

			<table class="widefat striped an-color-table" data-color-table style="display:none;margin-top:10px;">
				<thead>
					<tr>
						<th style="width:48px;">اللون</th>
						<th>اسم اللون</th>
						<th style="width:110px;">سعر اللون (ج.م)</th>
						<th style="width:95px;">سعر العرض</th>
						<th style="width:85px;">المخزون</th>
						<th>رابط صورة اللون (اختياري)</th>
						<th style="width:65px;">حذف</th>
					</tr>
				</thead>
				<tbody data-color-tbody></tbody>
			</table>

			<p class="an-color-variable-opt" data-color-var-opt style="display:none;margin:8px 0 0;">
				<label>
					<input type="checkbox" name="colors_as_variations" value="1" checked>
					حفظ الألوان كخيارات قابلة للاختيار والتبديل في صفحة المنتج (Variations)
				</label>
			</p>
		</div>
		<?php
	}

	/**
	 * Normalizes and deduplicates posted color variation rows from form submission.
	 */
	public static function sanitize_posted_colors( $raw_colors ): array {
		if ( ! is_array( $raw_colors ) ) {
			return array();
		}

		$clean_rows = array();
		$seen_keys  = array();

		foreach ( $raw_colors as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$cname = trim( sanitize_text_field( wp_unslash( (string) ( $row['name'] ?? '' ) ) ) );
			if ( '' === $cname ) {
				continue;
			}
			$key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $cname ) : strtolower( $cname );
			if ( isset( $seen_keys[ $key ] ) ) {
				continue;
			}
			$seen_keys[ $key ] = true;

			$hex_raw = trim( sanitize_text_field( wp_unslash( (string) ( $row['hex'] ?? '' ) ) ) );
			$hex     = sanitize_hex_color( $hex_raw );
			if ( ! $hex ) {
				$hex = function_exists( 'abou_nakhra_resolve_color_hex' )
					? abou_nakhra_resolve_color_hex( $cname )
					: ( self::get_preset_colors()[ $cname ] ?? '#9c958e' );
			}

			$reg_raw   = trim( sanitize_text_field( wp_unslash( (string) ( $row['regular_price'] ?? '' ) ) ) );
			$sale_raw  = trim( sanitize_text_field( wp_unslash( (string) ( $row['sale_price'] ?? '' ) ) ) );
			$stock_raw = trim( sanitize_text_field( wp_unslash( (string) ( $row['stock_qty'] ?? '' ) ) ) );
			$img_raw   = trim( (string) wp_unslash( (string) ( $row['image'] ?? '' ) ) );

			$reg_val  = ( '' !== $reg_raw && (float) wc_format_decimal( $reg_raw ) > 0 ) ? wc_format_decimal( $reg_raw ) : '';
			$sale_val = ( '' !== $sale_raw && (float) wc_format_decimal( $sale_raw ) > 0 ) ? wc_format_decimal( $sale_raw ) : '';

			$clean_rows[] = array(
				'name'          => $cname,
				'hex'           => $hex,
				'regular_price' => $reg_val,
				'sale_price'    => $sale_val,
				'stock_qty'     => '' === $stock_raw ? null : max( 0, (int) $stock_raw ),
				'image'         => '' !== $img_raw ? esc_url_raw( $img_raw ) : '',
			);

			if ( count( $clean_rows ) >= 20 ) {
				break;
			}
		}

		return $clean_rows;
	}

	/**
	 * Shared creator for Simple and Variable-by-Color products across Quick Add & URL Import.
	 */
	public static function create_product_with_colors( array $input, array $color_rows, array $options = array() ): array {
		$name        = (string) ( $input['name'] ?? '' );
		$cat_id      = absint( $input['cat_id'] ?? 0 );
		$reg_price   = wc_format_decimal( (string) ( $input['reg_price'] ?? '' ) );
		$sale_price  = (string) ( $input['sale_price'] ?? '' );
		$stock_qty   = max( 0, (int) ( $input['stock_qty'] ?? 0 ) );
		$status      = in_array( $input['status'] ?? 'publish', array( 'publish', 'draft' ), true ) ? $input['status'] : 'publish';
		$short_desc  = (string) ( $input['short_desc'] ?? '' );
		$description = (string) ( $input['description'] ?? '' );
		$sku         = trim( (string) ( $input['sku'] ?? '' ) );
		$brand       = (string) ( $input['brand'] ?? '' );
		$source_url  = (string) ( $input['source_url'] ?? '' );

		$sku_prefix         = (string) ( $options['sku_prefix'] ?? 'AN-' );
		$allow_existing_sku = ! empty( $options['allow_existing_sku'] );
		$use_variations     = ! empty( $options['colors_as_variations'] ) && ! empty( $color_rows );

		if ( '' === $name || (float) $reg_price <= 0 ) {
			return array( 'ok' => false, 'error' => 'يرجى إدخال اسم المنتج وسعر أساسي أكبر من صفر.' );
		}
		if ( '' !== $sale_price && (float) $sale_price >= (float) $reg_price ) {
			return array( 'ok' => false, 'error' => 'سعر العرض يجب أن يكون أقل من السعر الأساسي.' );
		}

		if ( '' === $sku || ( ! $allow_existing_sku && wc_get_product_id_by_sku( $sku ) > 0 ) ) {
			if ( '' !== $sku && ! $allow_existing_sku && 'AN-' === $sku_prefix ) {
				return array( 'ok' => false, 'error' => 'كود SKU المدخل مستخدم بالفعل لمنتج آخر.' );
			}
			do {
				$sku = $sku_prefix . strtoupper( substr( wp_generate_password( 6, false, false ), 0, 6 ) );
			} while ( wc_get_product_id_by_sku( $sku ) > 0 );
		}

		try {
			$product = $use_variations ? new WC_Product_Variable() : new WC_Product_Simple();
			$product->set_name( $name );
			$product->set_status( $status );
			$product->set_catalog_visibility( 'visible' );
			$product->set_sku( $sku );
			$product->set_short_description( $short_desc );
			if ( '' !== $description ) {
				$product->set_description( $description );
			}

			if ( ! $use_variations ) {
				$product->set_regular_price( $reg_price );
				if ( '' !== $sale_price ) {
					$product->set_sale_price( $sale_price );
				}
				$product->set_manage_stock( true );
				$product->set_stock_quantity( $stock_qty );
				$product->set_stock_status( $stock_qty > 0 ? 'instock' : 'outofstock' );
			} else {
				$product->set_manage_stock( false );
				$product->set_stock_status( 'instock' );
			}

			if ( $cat_id > 0 && term_exists( $cat_id, 'product_cat' ) ) {
				$product->set_category_ids( array( $cat_id ) );
			}
			if ( '' !== $brand ) {
				$product->update_meta_data( '_an_brand', $brand );
			}
			if ( '' !== $source_url ) {
				$product->update_meta_data( '_an_source_url', $source_url );
			}

			$color_names = array();
			$color_hexes = array();
			foreach ( $color_rows as $cr ) {
				$color_names[]                = $cr['name'];
				$color_hexes[ $cr['name'] ]   = $cr['hex'];
			}

			if ( ! empty( $color_names ) ) {
				$attr = new WC_Product_Attribute();
				$attr->set_name( 'color' );
				$attr->set_options( $color_names );
				$attr->set_visible( true );
				$attr->set_variation( $use_variations );
				$product->set_attributes( array( $attr ) );
				$product->update_meta_data( '_an_color_hexes', $color_hexes );
				if ( $use_variations ) {
					$product->set_default_attributes( array( 'color' => $color_names[0] ) );
				}
			}

			$pid = (int) $product->save();
			if ( $pid <= 0 ) {
				return array( 'ok' => false, 'error' => 'تعذر إنشاء سجل المنتج في قاعدة البيانات.' );
			}
			$creator_id = get_current_user_id();
			if ( $creator_id > 0 && (int) get_post_field( 'post_author', $pid ) !== $creator_id ) {
				wp_update_post( array( 'ID' => $pid, 'post_author' => $creator_id ) );
			}

			// Deduplicate remote image downloads across main photo, gallery, and color variants.
			$url_cache    = array();
			$resolve_url  = static function ( string $url ) use ( &$url_cache, $pid ): int {
				$url = trim( $url );
				if ( '' === $url ) {
					return 0;
				}
				if ( isset( $url_cache[ $url ] ) ) {
					return $url_cache[ $url ];
				}
				$att_id            = Abou_Nakhra_URL_Product_Importer::sideload_image_url( $url, $pid );
				$url_cache[ $url ] = $att_id;
				return $att_id;
			};

			$main_att_id    = 0;
			$file_input_key = (string) ( $options['file_input_key'] ?? '' );
			if ( '' !== $file_input_key ) {
				$main_att_id = Abou_Nakhra_Homepage_Settings::handle_image_upload( $file_input_key, $pid );
			}
			$main_url = (string) ( $options['main_image_url'] ?? '' );
			if ( 0 === $main_att_id && '' !== $main_url ) {
				$main_att_id = $resolve_url( $main_url );
			}

			$gallery_ids  = array();
			$gallery_urls = isset( $options['gallery_image_urls'] ) && is_array( $options['gallery_image_urls'] )
				? $options['gallery_image_urls']
				: array();
			foreach ( array_slice( $gallery_urls, 0, 5 ) as $gurl ) {
				$gid = $resolve_url( (string) $gurl );
				if ( $gid > 0 && $gid !== $main_att_id && ! in_array( $gid, $gallery_ids, true ) ) {
					$gallery_ids[] = $gid;
				}
			}

			$logged_stock = $stock_qty;
			if ( $use_variations ) {
				$total_var_stock = 0;
				$any_in_stock    = false;

				foreach ( $color_rows as $idx => $cr ) {
					$v_reg  = '' !== $cr['regular_price'] ? $cr['regular_price'] : $reg_price;
					$v_sale = '';
					if ( '' !== $cr['sale_price'] && (float) $cr['sale_price'] < (float) $v_reg ) {
						$v_sale = $cr['sale_price'];
					} elseif ( '' === $cr['regular_price'] && '' !== $sale_price && (float) $sale_price < (float) $v_reg ) {
						$v_sale = $sale_price;
					}
					$v_qty = null !== $cr['stock_qty'] ? (int) $cr['stock_qty'] : $stock_qty;

					$v_sku = $sku . '-C' . ( $idx + 1 );
					while ( wc_get_product_id_by_sku( $v_sku ) > 0 ) {
						$v_sku = $sku . '-C' . ( $idx + 1 ) . '-' . strtoupper( substr( wp_generate_password( 3, false, false ), 0, 3 ) );
					}

					$variation = new WC_Product_Variation();
					$variation->set_parent_id( $pid );
					$variation->set_status( 'publish' );
					$variation->set_attributes( array( 'color' => $cr['name'] ) );
					$variation->set_sku( $v_sku );
					$variation->set_regular_price( $v_reg );
					if ( '' !== $v_sale ) {
						$variation->set_sale_price( $v_sale );
					}
					$variation->set_manage_stock( true );
					$variation->set_stock_quantity( $v_qty );
					$variation->set_stock_status( $v_qty > 0 ? 'instock' : 'outofstock' );

					if ( '' !== $cr['image'] ) {
						$v_img_id = $resolve_url( $cr['image'] );
						if ( $v_img_id > 0 ) {
							$variation->set_image_id( $v_img_id );
							if ( 0 === $main_att_id ) {
								$main_att_id = $v_img_id;
							} elseif ( $v_img_id !== $main_att_id && ! in_array( $v_img_id, $gallery_ids, true ) && count( $gallery_ids ) < 8 ) {
								$gallery_ids[] = $v_img_id;
							}
						}
					} elseif ( $main_att_id > 0 ) {
						$variation->set_image_id( $main_att_id );
					}

					$variation->save();
					$total_var_stock += $v_qty;
					if ( $v_qty > 0 ) {
						$any_in_stock = true;
					}
				}

				$logged_stock = $total_var_stock;
				$product->set_stock_status( $any_in_stock ? 'instock' : 'outofstock' );
			}

			if ( $main_att_id > 0 ) {
				$product->set_image_id( $main_att_id );
			}
			if ( ! empty( $gallery_ids ) ) {
				$product->set_gallery_image_ids( $gallery_ids );
			}
			$product->save();

			if ( $use_variations ) {
				WC_Product_Variable::sync( $pid );
			}

			Abou_Nakhra_Inventory::log_movement(
				$pid,
				0,
				$sku,
				0,
				$logged_stock,
				$logged_stock,
				(string) ( $options['log_action'] ?? 'إضافة منتج جديد' ),
				(string) ( $options['log_note'] ?? '' ),
				0,
				(string) ( $options['log_source'] ?? 'quick_add' )
			);

			wc_delete_product_transients( $pid );
			if ( $cat_id > 0 ) {
				clean_term_cache( $cat_id, 'product_cat' );
				wp_update_term_count_now( array( $cat_id ), 'product_cat' );
			}

			return array(
				'ok'         => true,
				'product_id' => $pid,
			);
		} catch ( \Throwable $e ) {
			return array(
				'ok'    => false,
				'error' => 'تعذر حفظ المنتج: ' . $e->getMessage(),
			);
		}
	}
}
