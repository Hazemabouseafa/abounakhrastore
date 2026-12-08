<?php
/**
 * Theme Footer — Exact reconstruction of سنتر أبو نخرة footer, mobile bottom nav, Cart Drawer, and WhatsApp FAB.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$store        = abou_nakhra_get_store_data();
$shop_url     = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$cart_url     = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
$checkout_url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' );
$about_url    = get_permalink( get_page_by_path( 'about' ) ) ?: home_url( '/about/' );
$contact_url  = get_permalink( get_page_by_path( 'contact' ) ) ?: home_url( '/contact/' );
$track_url    = get_permalink( get_page_by_path( 'order-tracking' ) ) ?: home_url( '/order-tracking/' );
$shipping_url = get_permalink( get_page_by_path( 'shipping-policy' ) ) ?: home_url( '/shipping-policy/' );
$return_url   = get_permalink( get_page_by_path( 'return-policy' ) ) ?: home_url( '/return-policy/' );
$privacy_url  = get_permalink( get_page_by_path( 'privacy-policy' ) ) ?: home_url( '/privacy-policy/' );
$terms_url    = get_permalink( get_page_by_path( 'terms-and-conditions' ) ) ?: home_url( '/terms-and-conditions/' );
$cart_count   = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
$logo_url     = ABOU_NAKHRA_THEME_URI . '/assets/images/brand/logo.webp';

$footer_cats = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'parent'     => 0,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		'number'     => 6,
	)
);
if ( is_wp_error( $footer_cats ) ) {
	$footer_cats = array();
}
?>
</main>

<footer class="footer">
	<div class="footer__sparks" aria-hidden="true"></div>
	<div class="container">
		<div class="footer__grid">
			<div class="footer__brand">
				<a class="logo logo--badge" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $store['store_name_ar'] ); ?>" width="192" height="64" loading="lazy">
				</a>
				<p>سنتر متخصص في الأدوات المنزلية ومستلزمات البيت: أواني طهي، أدوات مطبخ، تقديم، منظفات وتخزين بأفضل جودة وأسعار.</p>
				<div class="socials">
					<?php if ( ! empty( $store['telegram_url'] ) ) : ?>
						<a class="social" href="<?php echo esc_url( $store['telegram_url'] ); ?>" target="_blank" rel="noopener" aria-label="تليجرام">TG</a>
					<?php endif; ?>
					<a class="social" href="<?php echo esc_url( abou_nakhra_wa_link( 'مرحباً سنتر أبو نخرة' ) ); ?>" target="_blank" rel="noopener" aria-label="واتساب">
						<?php echo abou_nakhra_svg_icon( 'wa', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				</div>
			</div>

			<div>
				<h2 class="footer__title">روابط سريعة</h2>
				<ul class="footer__list">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">الرئيسية</a></li>
					<li><a href="<?php echo esc_url( $shop_url ); ?>">المنتجات</a></li>
					<li><a href="<?php echo esc_url( $about_url ); ?>">من نحن</a></li>
					<li><a href="<?php echo esc_url( $contact_url ); ?>">تواصل معنا</a></li>
					<li><a href="<?php echo esc_url( $track_url ); ?>">تتبع الطلب</a></li>
					<li><a href="<?php echo esc_url( $cart_url ); ?>">السلة</a></li>
				</ul>
			</div>

			<div>
				<h2 class="footer__title">الأقسام والسياسات</h2>
				<ul class="footer__list">
					<?php foreach ( array_slice( $footer_cats, 0, 5 ) as $cat ) : ?>
						<li><a href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a></li>
					<?php endforeach; ?>
					<li><a href="<?php echo esc_url( $shipping_url ); ?>">سياسة الشحن</a></li>
					<li><a href="<?php echo esc_url( $return_url ); ?>">سياسة الاستبدال والاسترجاع</a></li>
					<li><a href="<?php echo esc_url( $privacy_url ); ?>">سياسة الخصوصية</a></li>
					<li><a href="<?php echo esc_url( $terms_url ); ?>">الشروط والأحكام</a></li>
				</ul>
			</div>

			<div>
				<h2 class="footer__title">تواصل</h2>
				<ul class="footer__list footer__contact">
					<?php foreach ( (array) $store['whatsapp_numbers'] as $num ) : ?>
						<li>
							<?php echo abou_nakhra_svg_icon( 'phone', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<a href="<?php echo esc_url( abou_nakhra_wa_link( 'مرحباً سنتر أبو نخرة', $num ) ); ?>" dir="ltr" target="_blank" rel="noopener"><?php echo esc_html( $num ); ?></a>
						</li>
					<?php endforeach; ?>
					<li>
						<?php echo abou_nakhra_svg_icon( 'pin', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php echo esc_html( $store['address_ar'] ); ?></span>
					</li>
					<li>
						<?php echo abou_nakhra_svg_icon( 'clock', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php echo esc_html( $store['hours_ar'] ); ?></span>
					</li>
				</ul>
				<a class="btn btn--whatsapp btn--sm" href="<?php echo esc_url( abou_nakhra_wa_link( 'مرحباً سنتر أبو نخرة' ) ); ?>" target="_blank" rel="noopener">
					<?php echo abou_nakhra_svg_icon( 'wa', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>واتساب</span>
				</a>
			</div>
		</div>

		<div class="footer__bottom">
			<div class="footer__bottom-inner">
				<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( $store['store_name_ar'] ); ?>. جميع الحقوق محفوظة.</span>
				<span>متجر إلكتروني متكامل — مصر (EGP)</span>
			</div>
		</div>
	</div>
</footer>

<!-- Mobile Bottom Navigation -->
<nav class="bnav" aria-label="التنقل السفلي">
	<a class="bnav__item <?php echo is_front_page() ? 'active' : ''; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>">
		<span class="bnav__icon"><?php echo abou_nakhra_svg_icon( 'home', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<span class="bnav__label">الرئيسية</span>
	</a>
	<a class="bnav__item <?php echo ( function_exists( 'is_shop' ) && is_shop() ) ? 'active' : ''; ?>" href="<?php echo esc_url( $shop_url ); ?>">
		<span class="bnav__icon"><?php echo abou_nakhra_svg_icon( 'grid', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<span class="bnav__label">المنتجات</span>
	</a>
	<a class="bnav__item <?php echo ( function_exists( 'is_cart' ) && is_cart() ) ? 'active' : ''; ?>" href="<?php echo esc_url( $cart_url ); ?>">
		<span class="bnav__icon">
			<?php echo abou_nakhra_svg_icon( 'bag', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="cart-badge js-cart-count <?php echo 0 === $cart_count ? 'is-empty' : ''; ?>"><?php echo esc_html( (string) $cart_count ); ?></span>
		</span>
		<span class="bnav__label">السلة</span>
	</a>
	<a class="bnav__item <?php echo is_page( 'about' ) ? 'active' : ''; ?>" href="<?php echo esc_url( $about_url ); ?>">
		<span class="bnav__icon"><?php echo abou_nakhra_svg_icon( 'info', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<span class="bnav__label">من نحن</span>
	</a>
	<a class="bnav__item <?php echo is_page( 'contact' ) ? 'active' : ''; ?>" href="<?php echo esc_url( $contact_url ); ?>">
		<span class="bnav__icon"><?php echo abou_nakhra_svg_icon( 'chat', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<span class="bnav__label">تواصل معنا</span>
	</a>
</nav>

<!-- Floating WhatsApp Button -->
<a class="fab-wa" href="<?php echo esc_url( abou_nakhra_wa_link( 'مرحباً سنتر أبو نخرة، أود الاستفسار عن منتج.' ) ); ?>" target="_blank" rel="noopener" aria-label="تواصل معنا عبر واتساب">
	<?php echo abou_nakhra_svg_icon( 'wa', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</a>

<!-- Slide-Out Cart Drawer -->
<dialog id="an-cart-dialog" class="drawer-dialog drawer drawer--end cdrawer" aria-label="سلة التسوق">
	<div class="drawer__panel" tabindex="-1">
		<div class="drawer__head">
			<h2 class="drawer__title">
				<span>سلة التسوق</span>
				<span class="pill" id="an-mini-cart-count"><?php echo esc_html( $cart_count . ' قطعة' ); ?></span>
			</h2>
			<button type="button" class="icon-btn" data-close-dialog aria-label="إغلاق السلة" autofocus>
				<?php echo abou_nakhra_svg_icon( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
		<div class="drawer__body" id="an-mini-cart-body">
			<p class="muted">جاري تحميل السلة...</p>
		</div>
		<div class="drawer__foot" id="an-mini-cart-foot" style="display:none;">
			<div class="sum-row">
				<span>الإجمالي الفرعي</span>
				<strong id="an-mini-cart-subtotal">0 ج.م</strong>
			</div>
			<p class="small muted">الشحن يُحدد عند إتمام الطلب</p>
			<div class="cdrawer__actions">
				<a class="btn btn--outline" href="<?php echo esc_url( $cart_url ); ?>">عرض السلة</a>
				<a class="btn btn--primary" href="<?php echo esc_url( $checkout_url ); ?>">إتمام الطلب</a>
			</div>
		</div>
	</div>
</dialog>

<div id="an-toaster" class="toaster" aria-live="polite"></div>

<?php wp_footer(); ?>
</body>
</html>
