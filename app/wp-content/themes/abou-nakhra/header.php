<?php
/**
 * Theme Header — Exact reconstruction of سنتر أبو نخرة header + Search & Mobile Drawers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$store         = abou_nakhra_get_store_data();
$shop_url      = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$cart_url      = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
$account_url   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
$about_url     = get_permalink( get_page_by_path( 'about' ) ) ?: home_url( '/about/' );
$contact_url   = get_permalink( get_page_by_path( 'contact' ) ) ?: home_url( '/contact/' );
$wishlist_url  = get_permalink( get_page_by_path( 'wishlist' ) ) ?: home_url( '/wishlist/' );
$cart_count    = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
$logo_url      = ABOU_NAKHRA_THEME_URI . '/assets/images/brand/logo.webp';
$favicon_url   = ABOU_NAKHRA_THEME_URI . '/assets/images/brand/favicon.png';
$touch_icon    = ABOU_NAKHRA_THEME_URI . '/assets/images/brand/icon-192.png';
$hp_data       = abou_nakhra_get_homepage_data();
$hero_cfg      = $hp_data['hero'] ?? array();
$hero_desk_id  = (int) ( $hero_cfg['desktop_image_id'] ?? 0 );
$hero_mob_id   = (int) ( $hero_cfg['mobile_image_id'] ?? 0 );
$hero_desk     = $hero_desk_id ? (string) wp_get_attachment_image_url( $hero_desk_id, 'full' ) : ABOU_NAKHRA_THEME_URI . '/assets/images/banners/hero-desktop.webp';
$hero_mob      = $hero_mob_id ? (string) wp_get_attachment_image_url( $hero_mob_id, 'full' ) : ABOU_NAKHRA_THEME_URI . '/assets/images/banners/hero-mobile.webp';

$product_cats = array_slice( abou_nakhra_get_ordered_categories( true, false ), 0, 8 );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="reveal-ready">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#053566">
	<link rel="icon" type="image/png" href="<?php echo esc_url( $favicon_url ); ?>">
	<link rel="apple-touch-icon" href="<?php echo esc_url( $touch_icon ); ?>">
	<?php if ( is_front_page() ) : ?>
		<link rel="preload" as="image" href="<?php echo esc_url( $hero_desk ); ?>" media="(min-width: 768px)" fetchpriority="high">
		<link rel="preload" as="image" href="<?php echo esc_url( $hero_mob ); ?>" media="(max-width: 767.98px)" fetchpriority="high">
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link visually-hidden" href="#main-content">تخطّ إلى المحتوى</a>

<?php
$ann_enabled = ! isset( $store['announcement_enabled'] ) || (bool) $store['announcement_enabled'];
$ann_text    = trim( (string) ( $store['announcement_text'] ?? 'الشحن داخل أسوان فقط حالياً' ) );
if ( $ann_enabled && '' !== $ann_text ) :
	?>
	<div class="an-announcement" role="region" aria-label="تنبيه الشحن">
		<div class="container an-announcement__inner">
			<span class="an-announcement__badge">تنبيه</span>
			<p class="an-announcement__text"><?php echo esc_html( $ann_text ); ?></p>
		</div>
	</div>
<?php endif; ?>

<header class="header">
	<div class="container header__inner">
		<button type="button" class="icon-btn header__menu" data-open-dialog="an-mobile-menu" aria-label="القائمة" aria-controls="an-mobile-menu">
			<?php echo abou_nakhra_svg_icon( 'menu', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>

		<a class="header__logo logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $store['store_name_ar'] ); ?>">
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $store['store_name_ar'] ); ?>" width="180" height="60">
		</a>

		<nav class="header__nav" aria-label="التنقل الرئيسي">
			<a class="nav-link <?php echo is_front_page() ? 'active' : ''; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>">الرئيسية</a>
			<a class="nav-link <?php echo ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() || is_product() ) ) ? 'active' : ''; ?>" href="<?php echo esc_url( $shop_url ); ?>">المنتجات</a>
			<a class="nav-link <?php echo is_page( 'about' ) ? 'active' : ''; ?>" href="<?php echo esc_url( $about_url ); ?>">من نحن</a>
			<a class="nav-link <?php echo is_page( 'contact' ) ? 'active' : ''; ?>" href="<?php echo esc_url( $contact_url ); ?>">تواصل معنا</a>
		</nav>

		<div class="header__actions">
			<button type="button" class="search-trigger" data-open-dialog="an-search-dialog" aria-label="ابحث عن منتج">
				<?php echo abou_nakhra_svg_icon( 'search', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="search-trigger__text">ابحث عن منتج… حلل، منظفات، صواني</span>
			</button>

			<a class="util-pill" href="<?php echo esc_url( $wishlist_url ); ?>" aria-label="المفضلة">
				<?php echo abou_nakhra_svg_icon( 'heart', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="util-pill__label">المفضلة</span>
			</a>

			<a class="util-pill" href="<?php echo esc_url( $account_url ); ?>" aria-label="حسابي">
				<?php echo abou_nakhra_svg_icon( 'user', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="util-pill__label"><?php echo is_user_logged_in() ? 'حسابي' : 'دخول'; ?></span>
			</a>

			<button type="button" class="icon-btn cart-btn" data-open-dialog="an-cart-dialog" aria-label="سلة التسوق">
				<?php echo abou_nakhra_svg_icon( 'bag', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="cart-badge js-cart-count <?php echo 0 === $cart_count ? 'is-empty' : ''; ?>"><?php echo esc_html( (string) $cart_count ); ?></span>
			</button>
		</div>
	</div>
</header>

<!-- Search Modal Dialog (Top Drawer) -->
<dialog id="an-search-dialog" class="drawer-dialog drawer drawer--top search" aria-label="البحث عن المنتجات">
	<div class="drawer__panel" tabindex="-1">
		<div class="container">
			<search>
				<form class="search__form" action="<?php echo esc_url( $shop_url ); ?>" method="get">
					<span class="search__icon"><?php echo abou_nakhra_svg_icon( 'search', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<label for="an-live-search-input" class="visually-hidden">ابحث في منتجات المتجر</label>
					<input id="an-live-search-input" class="search__input" type="search" name="s" placeholder="ابحث عن منتج… حلل، منظفات، صواني" autocomplete="off" autocorrect="off" spellcheck="false" autofocus>
					<input type="hidden" name="post_type" value="product">
					<button type="button" class="icon-btn" data-close-dialog aria-label="إغلاق البحث">
						<?php echo abou_nakhra_svg_icon( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</form>
			</search>
			<div class="search__body">
				<div id="an-live-search-results"></div>
				<?php if ( ! empty( $product_cats ) ) : ?>
					<p class="small muted" style="margin:10px 0 8px;">تصفح حسب القسم:</p>
					<div class="search__chips">
						<?php foreach ( array_slice( $product_cats, 0, 6 ) as $cat ) : ?>
							<a class="chip" href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</dialog>

<!-- Mobile Hamburger Drawer -->
<dialog id="an-mobile-menu" class="drawer-dialog drawer drawer--start mmenu" aria-label="قائمة التنقل">
	<div class="drawer__panel" tabindex="-1">
		<div class="drawer__head">
			<a class="mmenu__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $store['store_name_ar'] ); ?>" width="140" height="46">
			</a>
			<button type="button" class="icon-btn" data-close-dialog aria-label="إغلاق القائمة" autofocus>
				<?php echo abou_nakhra_svg_icon( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
		<div class="drawer__body">
			<nav class="mmenu__nav" aria-label="قائمة الجوال">
				<a class="mmenu__link <?php echo is_front_page() ? 'active' : ''; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>">الرئيسية</a>
				<a class="mmenu__link" href="<?php echo esc_url( $shop_url ); ?>">كل المنتجات</a>
				<a class="mmenu__link" href="<?php echo esc_url( $wishlist_url ); ?>">المفضلة</a>
				<a class="mmenu__link" href="<?php echo esc_url( get_permalink( get_page_by_path( 'order-tracking' ) ) ?: home_url( '/order-tracking/' ) ); ?>">تتبع الطلب</a>
				<a class="mmenu__link" href="<?php echo esc_url( $about_url ); ?>">من نحن</a>
				<a class="mmenu__link" href="<?php echo esc_url( $contact_url ); ?>">تواصل معنا</a>
				<a class="mmenu__link" href="<?php echo esc_url( $account_url ); ?>">حسابي وطلباتي</a>
			</nav>
			<?php if ( ! empty( $product_cats ) ) : ?>
				<div class="mmenu__label">الأقسام</div>
				<div class="mmenu__cats">
					<?php foreach ( array_slice( $product_cats, 0, 6 ) as $cat ) : ?>
						<?php
						$tid  = get_term_meta( $cat->term_id, 'thumbnail_id', true );
						$timg = $tid ? wp_get_attachment_image_url( (int) $tid, 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' );
						?>
						<a href="<?php echo esc_url( get_term_link( $cat ) ); ?>">
							<img src="<?php echo esc_url( $timg ); ?>" alt="" width="40" height="40" loading="lazy">
							<span><?php echo esc_html( $cat->name ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<div class="drawer__foot">
			<div class="mmenu__foot">
				<a class="btn btn--whatsapp btn--sm" href="<?php echo esc_url( abou_nakhra_wa_link( 'مرحباً سنتر أبو نخرة' ) ); ?>" target="_blank" rel="noopener">
					<?php echo abou_nakhra_svg_icon( 'wa', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>واتساب</span>
				</a>
				<a class="btn btn--outline btn--sm" href="<?php echo esc_url( $store['telegram_url'] ?: 'https://t.me/abonakrh' ); ?>" target="_blank" rel="noopener">تليجرام</a>
				<div class="mmenu__phone" dir="ltr"><?php echo esc_html( $store['whatsapp_default'] ); ?></div>
			</div>
		</div>
	</div>
</dialog>

<main id="main-content" class="page" tabindex="-1">
