<?php
/**
 * Template Name: من نحن — سنتر أبو نخرة
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$store       = abou_nakhra_get_store_data();
$shop_url    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$contact_url = get_permalink( get_page_by_path( 'contact' ) ) ?: home_url( '/contact/' );
$logo_url    = ABOU_NAKHRA_THEME_URI . '/assets/images/brand/logo.webp';
$cats        = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'parent' => 0, 'exclude' => array( (int) get_option( 'default_product_cat' ) ), 'number' => 5 ) );
if ( is_wp_error( $cats ) ) {
	$cats = array();
}
$cat_tones = array( '', 'ccard--yellow', 'ccard--red', 'ccard--sky', '' );
?>

<section class="about-hero">
	<div class="container">
		<?php abou_nakhra_breadcrumbs( array( array( 'label' => 'الرئيسية', 'url' => home_url( '/' ) ), array( 'label' => 'من نحن' ) ) ); ?>
		<div class="about-hero__grid">
			<div>
				<p class="about-hero__kicker">حكايتنا</p>
				<h1 class="page-title">من نحن</h1>
				<div class="typed">
					<p class="typed__line typed__line--lead"><?php echo esc_html( $store['store_name_ar'] ); ?> — وجهتك الأولى للأدوات المنزلية ومستلزمات المطبخ.</p>
					<p class="typed__line">بنقدملك تشكيلة شاملة من أواني الطهي، أدوات المطبخ، أطقم السفرة والتقديم، حلول التخزين والتنظيم، والمنظفات بأسعار عادلة وجودة مضمونة تناسب كل بيت مصري.</p>
					<p class="typed__line">زورونا في الفرع: <?php echo esc_html( $store['address_ar'] ); ?> — <?php echo esc_html( $store['hours_ar'] ); ?>.</p>
				</div>
				<div class="about-hero__ctas">
					<a class="btn btn--primary btn--lg" href="<?php echo esc_url( $shop_url ); ?>">تصفح المنتجات</a>
					<a class="btn btn--outline btn--lg" href="<?php echo esc_url( $contact_url ); ?>">تواصل معنا</a>
				</div>
			</div>
			<div class="about-hero__art">
				<div class="about-logo">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $store['store_name_ar'] ); ?>" width="380" height="160">
				</div>
			</div>
		</div>
	</div>
</section>

<section class="section">
	<div class="container">
		<div class="section-head">
			<div>
				<h2 class="section-title"><span class="spark" aria-hidden="true"></span><span>إيه اللي بنقدّمه؟</span></h2>
			</div>
			<a class="link-arrow" href="<?php echo esc_url( $shop_url ); ?>">عرض الكل <?php echo abou_nakhra_svg_icon( 'arrow-l', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</div>
		<div class="rail rail--cats">
			<div class="rail__track">
				<?php foreach ( $cats as $i => $cat ) : ?>
					<?php
					$tid  = get_term_meta( $cat->term_id, 'thumbnail_id', true );
					$timg = $tid ? wp_get_attachment_image_url( (int) $tid, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' );
					?>
					<div class="rail__item">
						<a class="ccard <?php echo esc_attr( $cat_tones[ $i % count( $cat_tones ) ] ); ?>" href="<?php echo esc_url( get_term_link( $cat ) ); ?>">
							<div class="ccard__plate"><img src="<?php echo esc_url( $timg ); ?>" alt="<?php echo esc_attr( $cat->name ); ?>" width="150" height="150" loading="lazy"></div>
							<div class="ccard__text"><span class="ccard__name"><?php echo esc_html( $cat->name ); ?></span><span class="ccard__meta"><?php echo esc_html( $cat->count . ' منتج' ); ?></span></div>
						</a>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>

<section class="section section--tight">
	<div class="container">
		<div class="section-head">
			<h2 class="section-title"><span class="spark" aria-hidden="true"></span><span>اللي بنهتم بيه</span></h2>
		</div>
		<div class="values__grid">
			<div class="values__item"><?php echo abou_nakhra_svg_icon( 'cube', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><h3>تشكيلة متكاملة</h3><p>كل مستلزمات البيت والمطبخ في مكان واحد لراحتك.</p></div>
			<div class="values__item"><?php echo abou_nakhra_svg_icon( 'spark', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><h3>جودة مضمونة</h3><p>خامات أصلية ومنتجات منتقاة تتحمل الاستخدام اليومي.</p></div>
			<div class="values__item"><?php echo abou_nakhra_svg_icon( 'tag', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><h3>أسعار تنافسية</h3><p>عروض مستمرة وأسعار مناسبة للتجهيز والبيت.</p></div>
			<div class="values__item"><?php echo abou_nakhra_svg_icon( 'wa', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><h3>خدمة سريعة</h3><p>طلب أونلاين أو عبر واتساب ومتابعة فورية حتى باب البيت.</p></div>
		</div>
	</div>
</section>

<?php
get_footer();
