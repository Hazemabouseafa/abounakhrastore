<?php
/**
 * Homepage Template — Exact 9-section visual sequence of سنتر أبو نخرة.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$store      = abou_nakhra_get_store_data();
$shop_url   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$logo_mark  = ABOU_NAKHRA_THEME_URI . '/assets/images/brand/logo-mark.png';
$hero_desk  = ABOU_NAKHRA_THEME_URI . '/assets/images/banners/hero-desktop.webp';
$hero_mob   = ABOU_NAKHRA_THEME_URI . '/assets/images/banners/hero-mobile.webp';

// Fetch top-level WooCommerce categories (exclude Uncategorized).
$all_cats = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'parent'     => 0,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		'orderby'    => 'term_id',
		'order'      => 'ASC',
	)
);
if ( is_wp_error( $all_cats ) ) {
	$all_cats = array();
}
$hero_cats = array_slice( $all_cats, 0, 5 );

// Best sellers (by featured or sales).
$best_sellers = wc_get_products(
	array(
		'limit'   => 8,
		'status'  => 'publish',
		'orderby' => 'meta_value_num',
		'meta_key'=> 'total_sales',
		'order'   => 'DESC',
	)
);

// Cleaning spotlight products.
$cleaning_cat = get_term_by( 'slug', 'cleaning', 'product_cat' );
if ( ! $cleaning_cat ) {
	$cleaning_cat = get_term_by( 'name', 'المنظفات والعناية', 'product_cat' );
}
$cleaning_products = wc_get_products(
	array(
		'limit'    => 6,
		'status'   => 'publish',
		'category' => $cleaning_cat ? array( $cleaning_cat->slug ) : array(),
	)
);

// New arrivals.
$new_arrivals = wc_get_products(
	array(
		'limit'   => 8,
		'status'  => 'publish',
		'orderby' => 'date',
		'order'   => 'DESC',
	)
);

// Helper to fetch first product image for a category fallback.
$cat_img_url = static function ( $term ): string {
	if ( ! $term instanceof WP_Term ) {
		return wc_placeholder_img_src( 'woocommerce_thumbnail' );
	}
	$tid = get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $tid ) {
		$u = wp_get_attachment_image_url( (int) $tid, 'woocommerce_thumbnail' );
		if ( $u ) {
			return $u;
		}
	}
	$p = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'category' => array( $term->slug ) ) );
	if ( ! empty( $p ) && $p[0]->get_image_id() ) {
		return (string) wp_get_attachment_image_url( $p[0]->get_image_id(), 'woocommerce_thumbnail' );
	}
	return wc_placeholder_img_src( 'woocommerce_thumbnail' );
};

$cat_tones = array( '', 'ccard--yellow', 'ccard--red', 'ccard--sky', '' );

// Resolve images for promo carousel & 3-up tiles dynamically from real WC products.
$pick_img = static function ( string $cat_slug, int $fallback_idx = 0 ) use ( $best_sellers ): string {
	$prods = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'category' => array( $cat_slug ) ) );
	if ( ! empty( $prods ) && $prods[0]->get_image_id() ) {
		return (string) wp_get_attachment_image_url( $prods[0]->get_image_id(), 'woocommerce_thumbnail' );
	}
	if ( isset( $best_sellers[ $fallback_idx ] ) && $best_sellers[ $fallback_idx ]->get_image_id() ) {
		return (string) wp_get_attachment_image_url( $best_sellers[ $fallback_idx ]->get_image_id(), 'woocommerce_thumbnail' );
	}
	return wc_placeholder_img_src( 'woocommerce_thumbnail' );
};
?>

<!-- 1. HERO SECTION -->
<section class="hero">
	<picture class="hero__bg is-mirrored">
		<source media="(min-width: 768px)" srcset="<?php echo esc_url( $hero_desk ); ?>">
		<img src="<?php echo esc_url( $hero_mob ); ?>" alt="<?php echo esc_attr( $store['store_name_ar'] ); ?>" width="1440" height="760" fetchpriority="high" decoding="async">
	</picture>
	<div class="hero__shade" aria-hidden="true"></div>

	<div class="container hero__inner">
		<div class="hero__copy">
			<div class="hero__kicker">
				<img src="<?php echo esc_url( $logo_mark ); ?>" alt="" width="30" height="30">
				<span><?php echo esc_html( $store['store_name_ar'] ); ?></span>
			</div>

			<h1 class="hero__title">
				كل اللي بيتك محتاجه
				<span class="hero__accent">في مكان واحد</span>
			</h1>

			<p class="hero__text">أواني طهي، أدوات مطبخ، منظفات وحلول تخزين مختارة بعناية، بأسعار تناسب كل بيت مصري.</p>

			<div class="hero__ctas">
				<a class="btn btn--primary btn--lg" href="<?php echo esc_url( $shop_url ); ?>">
					<span>تسوّق الآن</span>
					<?php echo abou_nakhra_svg_icon( 'arrow-l', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
				<a class="btn btn--glass btn--lg" href="#categories">استكشف الأقسام</a>
			</div>

			<?php if ( ! empty( $hero_cats ) ) : ?>
				<div class="hero__chips">
					<?php foreach ( $hero_cats as $cat ) : ?>
						<a href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>

<!-- 2. SHOP BY CATEGORY (FRYING-PAN CARDS) -->
<section class="section section--cats reveal" id="categories">
	<div class="container">
		<div class="section-head">
			<div>
				<h2 class="section-title"><span class="spark" aria-hidden="true"></span><span>تسوّق حسب القسم</span></h2>
				<p class="section-text">اختار القسم وابدأ التصفح</p>
			</div>
			<a class="link-arrow" href="<?php echo esc_url( $shop_url ); ?>">
				<span>عرض الكل</span>
				<?php echo abou_nakhra_svg_icon( 'arrow-l', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>

		<div class="rail rail--cats">
			<div class="rail__track">
				<?php foreach ( $hero_cats as $i => $cat ) : ?>
					<?php $tone_cls = $cat_tones[ $i % count( $cat_tones ) ]; ?>
					<div class="rail__item">
						<a class="ccard <?php echo esc_attr( $tone_cls ); ?>" href="<?php echo esc_url( get_term_link( $cat ) ); ?>">
							<div class="ccard__plate">
								<img src="<?php echo esc_url( $cat_img_url( $cat ) ); ?>" alt="<?php echo esc_attr( $cat->name ); ?>" width="150" height="150" loading="lazy">
							</div>
							<div class="ccard__text">
								<span class="ccard__name"><?php echo esc_html( $cat->name ); ?></span>
								<span class="ccard__meta"><?php echo esc_html( $cat->count . ' منتج' ); ?></span>
							</div>
						</a>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>

<!-- 3. BEST SELLERS -->
<section class="section reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<h2 class="section-title"><span class="spark" aria-hidden="true"></span><span>الأكثر طلبًا</span></h2>
				<p class="section-text">منتجات بيحبها عملاؤنا</p>
			</div>
			<a class="link-arrow" href="<?php echo esc_url( add_query_arg( 'orderby', 'popularity', $shop_url ) ); ?>">
				<span>عرض الكل</span>
				<?php echo abou_nakhra_svg_icon( 'arrow-l', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>

		<div class="rail rail--grid-desktop">
			<div class="rail__track">
				<?php foreach ( $best_sellers as $prod ) : ?>
					<div class="rail__item">
						<?php abou_nakhra_render_product_card( $prod ); ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>

<!-- 4. PROMO CAROUSEL BANNER -->
<section class="section section--tight reveal">
	<div class="container">
		<div class="promo" role="region" aria-label="عروض الأقسام المميزة">
			<div class="promo__stage">
				<?php
				$slides = array(
					array(
						'cls'     => '',
						'eyebrow' => 'أواني الطهي',
						'title'   => 'أطقم حلل تكمّل مطبخك',
						'desc'    => 'جرانيت وستانلس وتيفال من ماركات موثوقة بأفضل أسعار الجملة والقطاعي.',
						'cta_cls' => 'btn--light',
						'url'     => get_term_link( 'cookware', 'product_cat' ),
						'img_a'   => $pick_img( 'cookware', 0 ),
						'img_b'   => $pick_img( 'cookware', 1 ),
					),
					array(
						'cls'     => 'promo__slide--red',
						'eyebrow' => 'التقديم والديكور',
						'title'   => 'سفرة تفرّح ضيوفك',
						'desc'    => 'صواني تقديم، أطقم سفرة، وقطع ديكور تضيف لمسة راقية لبيتك.',
						'cta_cls' => 'btn--light',
						'url'     => get_term_link( 'serving-decor', 'product_cat' ),
						'img_a'   => $pick_img( 'serving-decor', 2 ),
						'img_b'   => $pick_img( 'serving-decor', 3 ),
					),
					array(
						'cls'     => 'promo__slide--sky',
						'eyebrow' => 'التخزين والأثاث',
						'title'   => 'رتّب بيتك بذكاء',
						'desc'    => 'منظمات مطبخ، وحدات تخزين، وحلول عملية تناسب كل مساحة.',
						'cta_cls' => 'btn--outline',
						'url'     => get_term_link( 'storage-furniture', 'product_cat' ),
						'img_a'   => $pick_img( 'storage-furniture', 4 ),
						'img_b'   => $pick_img( 'storage-furniture', 5 ),
					),
					array(
						'cls'     => 'promo__slide--yellow',
						'eyebrow' => 'المنظفات والعناية',
						'title'   => 'نظافة كل يوم',
						'desc'    => 'كبسولات غسيل، منظفات مطبخ، ومستلزمات عناية منزلية بأسعار التوفير.',
						'cta_cls' => 'btn--outline',
						'url'     => get_term_link( 'cleaning', 'product_cat' ),
						'img_a'   => $pick_img( 'cleaning', 6 ),
						'img_b'   => $pick_img( 'cleaning', 7 ),
					),
				);
				foreach ( $slides as $si => $sl ) :
					$slide_url = is_wp_error( $sl['url'] ) ? $shop_url : $sl['url'];
					?>
					<div class="promo__slide <?php echo esc_attr( $sl['cls'] . ( 0 === $si ? ' is-active' : '' ) ); ?>">
						<div class="promo__copy">
							<span class="promo__eyebrow"><?php echo esc_html( $sl['eyebrow'] ); ?></span>
							<h2 class="promo__title"><?php echo esc_html( $sl['title'] ); ?></h2>
							<p><?php echo esc_html( $sl['desc'] ); ?></p>
							<a class="btn <?php echo esc_attr( $sl['cta_cls'] ); ?>" href="<?php echo esc_url( $slide_url ); ?>">تسوّق القسم</a>
						</div>
						<div class="promo__art" aria-hidden="true">
							<div class="promo__ring"></div>
							<img class="promo__img promo__img--a" src="<?php echo esc_url( $sl['img_a'] ); ?>" alt="" width="280" height="280" loading="lazy">
							<img class="promo__img promo__img--b" src="<?php echo esc_url( $sl['img_b'] ); ?>" alt="" width="160" height="160" loading="lazy">
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="promo__controls">
				<button type="button" class="promo__arrow promo__prev" aria-label="السابق"><?php echo abou_nakhra_svg_icon( 'chev-r', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button type="button" class="promo__arrow promo__next" aria-label="التالي"><?php echo abou_nakhra_svg_icon( 'chev-l', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<div class="promo__dots">
					<?php foreach ( $slides as $si => $sl ) : ?>
						<button type="button" class="promo__dot <?php echo 0 === $si ? 'is-active' : ''; ?>" aria-label="الشريحة <?php echo esc_attr( (string) ( $si + 1 ) ); ?>"></button>
					<?php endforeach; ?>
				</div>
				<button type="button" class="promo__arrow promo__pause" aria-label="إيقاف العرض التلقائي" aria-pressed="false">⏸</button>
			</div>
		</div>
	</div>
</section>

<!-- 5. CLEANING SPOTLIGHT -->
<section class="section spotlight reveal">
	<div class="container">
		<div class="spotlight__grid">
			<div class="spotlight__panel">
				<span class="spotlight__eyebrow">المنظفات والعناية</span>
				<h2 class="spotlight__title">نظافة البيت</h2>
				<p>كل مستلزمات التنظيف اليومية بأسعار في المتناول وجودة مضمونة.</p>
				<a class="btn btn--light btn--sm" href="<?php echo esc_url( $cleaning_cat ? get_term_link( $cleaning_cat ) : $shop_url ); ?>">عرض الكل</a>
				<div class="spotlight__stack" aria-hidden="true">
					<?php foreach ( array_slice( $cleaning_products, 0, 3 ) as $cp ) : ?>
						<?php $cimg = $cp->get_image_id() ? wp_get_attachment_image_url( $cp->get_image_id(), 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' ); ?>
						<img src="<?php echo esc_url( $cimg ); ?>" alt="" width="92" height="92" loading="lazy">
					<?php endforeach; ?>
				</div>
			</div>

			<div class="rail spotlight__rail">
				<div class="rail__track">
					<?php foreach ( $cleaning_products as $cp ) : ?>
						<div class="rail__item">
							<?php abou_nakhra_render_product_card( $cp ); ?>
						</div>
					<?php endforeach; ?>
				</div>
				<button type="button" class="rail__btn rail__btn--prev" aria-label="السابق"><?php echo abou_nakhra_svg_icon( 'chev-r', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button type="button" class="rail__btn rail__btn--next" aria-label="التالي"><?php echo abou_nakhra_svg_icon( 'chev-l', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			</div>
		</div>
	</div>
</section>

<!-- 6. 3-UP CATEGORY PROMO TILES -->
<section class="section section--tight reveal">
	<div class="container">
		<div class="rail rail--tiles">
			<div class="rail__track">
				<?php
				$tiles = array(
					array(
						'cls'   => '',
						'tag'   => 'التخزين',
						'title' => 'رتّب بيتك بذكاء',
						'url'   => get_term_link( 'storage-furniture', 'product_cat' ),
						'img'   => $pick_img( 'storage-furniture', 4 ),
					),
					array(
						'cls'   => 'tile--cream',
						'tag'   => 'التقديم والديكور',
						'title' => 'سفرة تفرّح ضيوفك',
						'url'   => get_term_link( 'serving-decor', 'product_cat' ),
						'img'   => $pick_img( 'serving-decor', 1 ),
					),
					array(
						'cls'   => 'tile--dark',
						'tag'   => 'أواني الطهي',
						'title' => 'أطقم حلل تكمّل مطبخك',
						'url'   => get_term_link( 'cookware', 'product_cat' ),
						'img'   => $pick_img( 'cookware', 3 ),
					),
				);
				foreach ( $tiles as $tl ) :
					$turl = is_wp_error( $tl['url'] ) ? $shop_url : $tl['url'];
					?>
					<div class="rail__item">
						<a class="tile <?php echo esc_attr( $tl['cls'] ); ?>" href="<?php echo esc_url( $turl ); ?>">
							<div class="tile__copy">
								<span class="tile__tag"><?php echo esc_html( $tl['tag'] ); ?></span>
								<h3 class="tile__title"><?php echo esc_html( $tl['title'] ); ?></h3>
								<span class="tile__cta">
									<span>تصفح الآن</span>
									<?php echo abou_nakhra_svg_icon( 'arrow-l', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
							</div>
							<img class="tile__img" src="<?php echo esc_url( $tl['img'] ); ?>" alt="" width="240" height="190" loading="lazy">
						</a>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>

<!-- 7. NEW ARRIVALS RAIL -->
<section class="section reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<h2 class="section-title"><span class="spark" aria-hidden="true"></span><span>وصل حديثًا</span></h2>
				<p class="section-text">أحدث ما أضفناه للسنتر</p>
			</div>
			<a class="link-arrow" href="<?php echo esc_url( add_query_arg( 'orderby', 'date', $shop_url ) ); ?>">
				<span>عرض الكل</span>
				<?php echo abou_nakhra_svg_icon( 'arrow-l', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>

		<div class="rail">
			<div class="rail__track">
				<?php foreach ( $new_arrivals as $prod ) : ?>
					<div class="rail__item">
						<?php abou_nakhra_render_product_card( $prod ); ?>
					</div>
				<?php endforeach; ?>
			</div>
			<button type="button" class="rail__btn rail__btn--prev" aria-label="السابق"><?php echo abou_nakhra_svg_icon( 'chev-r', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<button type="button" class="rail__btn rail__btn--next" aria-label="التالي"><?php echo abou_nakhra_svg_icon( 'chev-l', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		</div>
	</div>
</section>

<!-- 8. WHY SHOP AT ABOU NAKHRA -->
<section class="why reveal">
	<div class="container">
		<div class="section-head section-head--light">
			<div>
				<h2 class="section-title"><span class="spark" aria-hidden="true"></span><span>ليه تتسوق من أبو نخرة؟</span></h2>
				<p class="section-text">هدفنا إن تجربة شراء مستلزمات البيت تبقى أسهل وأوضح</p>
			</div>
		</div>

		<div class="why__list">
			<div class="why__item">
				<span class="why__num">01</span>
				<span class="why__icon"><?php echo abou_nakhra_svg_icon( 'cube', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<h3 class="why__title">تشكيلة واسعة</h3>
				<p class="why__text">من أواني الطهي للمنظفات والتخزين، كل احتياجات البيت في مكان واحد.</p>
			</div>
			<div class="why__item">
				<span class="why__num">02</span>
				<span class="why__icon"><?php echo abou_nakhra_svg_icon( 'spark', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<h3 class="why__title">منتجات مختارة بعناية</h3>
				<p class="why__text">بنختار المنتجات اللي تناسب استخدام البيت المصري اليومي وتدوم طويلاً.</p>
			</div>
			<div class="why__item">
				<span class="why__num">03</span>
				<span class="why__icon"><?php echo abou_nakhra_svg_icon( 'tag', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<h3 class="why__title">أسعار تناسب كل بيت</h3>
				<p class="why__text">خيارات متنوعة تناسب الميزانيات المختلفة بأفضل قيمة مقابل السعر.</p>
			</div>
			<div class="why__item">
				<span class="why__num">04</span>
				<span class="why__icon"><?php echo abou_nakhra_svg_icon( 'chat', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<h3 class="why__title">تواصل سهل ومباشر</h3>
				<p class="why__text">اسألنا عن أي منتج على التليفون أو واتساب وهنرد على استفسارك فوراً.</p>
			</div>
		</div>
	</div>
</section>

<!-- 9. WHATSAPP CTA BAND -->
<section class="section cta-band reveal">
	<div class="container">
		<div class="cta-band__inner">
			<div>
				<h2 class="cta-band__title">محتاج مساعدة في اختيار منتج؟</h2>
				<p>تواصل معنا على واتساب وهنساعدك تختار الأنسب لبيتك وللميزانية اللي تناسبك.</p>
			</div>
			<a class="btn btn--whatsapp btn--lg" href="<?php echo esc_url( abou_nakhra_wa_link( 'مرحباً سنتر أبو نخرة، محتاج مساعدة في اختيار منتج.' ) ); ?>" target="_blank" rel="noopener">
				<?php echo abou_nakhra_svg_icon( 'wa', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span>راسلنا على واتساب</span>
			</a>
		</div>
	</div>
</section>

<?php get_footer(); ?>
