<?php
/**
 * Homepage Template — Exact 9-section visual sequence of سنتر أبو نخرة.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$store      = abou_nakhra_get_store_data();
$hp         = abou_nakhra_get_homepage_data();
$shop_url   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$logo_mark  = ABOU_NAKHRA_THEME_URI . '/assets/images/brand/logo-mark.png';

$hero_cfg   = $hp['hero'];
$hero_desk  = ! empty( $hero_cfg['desktop_image_id'] )
	? (string) wp_get_attachment_image_url( (int) $hero_cfg['desktop_image_id'], 'full' )
	: ABOU_NAKHRA_THEME_URI . '/assets/images/banners/hero-desktop.webp';
$hero_mob   = ! empty( $hero_cfg['mobile_image_id'] )
	? (string) wp_get_attachment_image_url( (int) $hero_cfg['mobile_image_id'], 'full' )
	: ABOU_NAKHRA_THEME_URI . '/assets/images/banners/hero-mobile.webp';

// Ordered home categories (1st = الأجهزة الإلكترونية by default, customizable via Overview).
$ordered_home_cats = abou_nakhra_get_ordered_categories( false, true );
if ( empty( $ordered_home_cats ) ) {
	$ordered_home_cats = abou_nakhra_get_ordered_categories( true, false );
}
$cats_cfg   = $hp['cats_section'];
$cats_limit = (int) ( $cats_cfg['limit'] ?? 6 );
$home_cats  = $cats_limit > 0 ? array_slice( $ordered_home_cats, 0, $cats_limit ) : $ordered_home_cats;
$hero_chips = array_slice( $ordered_home_cats, 0, max( 1, (int) ( $hero_cfg['chips_limit'] ?? 6 ) ) );

// Rail 1: Best Sellers (customizable title, source & limit).
$best_cfg     = $hp['best_rail'];
$best_sellers = abou_nakhra_query_rail_products( (string) $best_cfg['source'], (int) $best_cfg['limit'] );

// Spotlight ("نظافة البيت") card & opposite products.
$sp_cfg       = $hp['spotlight'];
$sp_cat_slug  = sanitize_title( (string) ( $sp_cfg['cat_slug'] ?? 'cleaning' ) );
$sp_cat       = '' !== $sp_cat_slug ? get_term_by( 'slug', $sp_cat_slug, 'product_cat' ) : null;
$sp_limit     = max( 2, (int) ( $sp_cfg['limit'] ?? 6 ) );
$sp_manual    = array_filter( array_map( 'intval', (array) ( $sp_cfg['product_ids'] ?? array() ) ) );
if ( ! empty( $sp_manual ) ) {
	$sp_products = wc_get_products( array( 'include' => $sp_manual, 'status' => 'publish', 'orderby' => 'include', 'limit' => count( $sp_manual ) ) );
} else {
	$sp_query_args = array( 'limit' => $sp_limit, 'status' => 'publish' );
	if ( $sp_cat instanceof WP_Term ) {
		$sp_query_args['category'] = array( $sp_cat->slug );
	}
	$sp_products = wc_get_products( $sp_query_args );
}

// Rail 2: New Arrivals (customizable title, source & limit).
$new_cfg      = $hp['new_rail'];
$new_arrivals = abou_nakhra_query_rail_products( (string) $new_cfg['source'], (int) $new_cfg['limit'] );

// Resolve category or product thumbnail cleanly.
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

$pick_img = static function ( string $cat_slug, int $fallback_idx = 0 ) use ( $best_sellers ): string {
	if ( '' !== $cat_slug ) {
		$prods = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'category' => array( $cat_slug ) ) );
		if ( ! empty( $prods ) && $prods[0]->get_image_id() ) {
			return (string) wp_get_attachment_image_url( $prods[0]->get_image_id(), 'woocommerce_thumbnail' );
		}
		$term = get_term_by( 'slug', $cat_slug, 'product_cat' );
		if ( $term instanceof WP_Term ) {
			$tid = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			if ( $tid ) {
				$tu = wp_get_attachment_image_url( $tid, 'woocommerce_thumbnail' );
				if ( $tu ) {
					return (string) $tu;
				}
			}
		}
	}
	if ( isset( $best_sellers[ $fallback_idx ] ) && $best_sellers[ $fallback_idx ]->get_image_id() ) {
		return (string) wp_get_attachment_image_url( $best_sellers[ $fallback_idx ]->get_image_id(), 'woocommerce_thumbnail' );
	}
	return wc_placeholder_img_src( 'woocommerce_thumbnail' );
};

$resolve_link = static function ( string $cat_slug, string $custom_url ) use ( $shop_url ): string {
	if ( '' !== trim( $custom_url ) ) {
		return $custom_url;
	}
	if ( '' !== $cat_slug ) {
		$link = get_term_link( $cat_slug, 'product_cat' );
		if ( ! is_wp_error( $link ) ) {
			return (string) $link;
		}
	}
	return $shop_url;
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
				<span><?php echo esc_html( $hero_cfg['kicker'] ?: $store['store_name_ar'] ); ?></span>
			</div>

			<h1 class="hero__title">
				<?php echo esc_html( $hero_cfg['title'] ); ?>
				<?php if ( '' !== $hero_cfg['accent'] ) : ?>
					<span class="hero__accent"><?php echo esc_html( $hero_cfg['accent'] ); ?></span>
				<?php endif; ?>
			</h1>

			<p class="hero__text"><?php echo esc_html( $hero_cfg['text'] ); ?></p>

			<div class="hero__ctas">
				<a class="btn btn--primary btn--lg" href="<?php echo esc_url( $hero_cfg['cta1_url'] ?: $shop_url ); ?>">
					<span><?php echo esc_html( $hero_cfg['cta1_text'] ?: 'تسوّق الآن' ); ?></span>
					<?php echo abou_nakhra_svg_icon( 'arrow-l', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
				<?php if ( '' !== $hero_cfg['cta2_text'] ) : ?>
					<a class="btn btn--glass btn--lg" href="<?php echo esc_url( $hero_cfg['cta2_url'] ?: '#categories' ); ?>"><?php echo esc_html( $hero_cfg['cta2_text'] ); ?></a>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $hero_cfg['show_chips'] ) && ! empty( $hero_chips ) ) : ?>
				<div class="hero__chips">
					<?php foreach ( $hero_chips as $cat ) : ?>
						<a href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
$ticker_cfg = isset( $hp['hero_ticker'] ) && is_array( $hp['hero_ticker'] ) ? $hp['hero_ticker'] : array();
$ticker_raw = (string) ( $ticker_cfg['text'] ?? '' );
$ticker_txt = class_exists( 'Abou_Nakhra_Homepage_Settings' )
	? trim( Abou_Nakhra_Homepage_Settings::decode_emoji_text( $ticker_raw ) )
	: trim( $ticker_raw );
$ticker_badge = class_exists( 'Abou_Nakhra_Homepage_Settings' )
	? trim( Abou_Nakhra_Homepage_Settings::decode_emoji_text( (string) ( $ticker_cfg['badge'] ?? '' ) ) )
	: trim( (string) ( $ticker_cfg['badge'] ?? '' ) );
$ticker_theme  = in_array( $ticker_cfg['theme'] ?? 'red', array( 'red', 'royal', 'dark' ), true ) ? (string) $ticker_cfg['theme'] : 'red';
$ticker_sticky = ! isset( $ticker_cfg['sticky'] ) || ! empty( $ticker_cfg['sticky'] );
$ticker_motion = in_array( $ticker_cfg['motion'] ?? 'auto', array( 'auto', 'scroll' ), true ) ? (string) $ticker_cfg['motion'] : 'auto';
$ticker_speed  = min( 60, max( 10, (int) ( $ticker_cfg['speed'] ?? 26 ) ) );

if ( ! empty( $ticker_cfg['enabled'] ) && '' !== $ticker_txt ) :
	$ticker_parts = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n|\s*\|\s*/', $ticker_txt ) ?: array() ) ) );
	if ( empty( $ticker_parts ) ) {
		$ticker_parts = array( $ticker_txt );
	}
	$ticker_repeat_unit = implode( '   ◆   ', $ticker_parts );
	?>
	<!-- 1B. HERO PROMO MARQUEE TICKER -->
	<div
		class="hticker hticker--<?php echo esc_attr( $ticker_theme ); ?>"
		data-hero-ticker
		data-sticky="<?php echo $ticker_sticky ? '1' : '0'; ?>"
		data-motion="<?php echo esc_attr( $ticker_motion ); ?>"
		style="--ticker-duration: <?php echo esc_attr( (string) $ticker_speed ); ?>s;"
	>
		<div class="hticker__bar">
			<div class="container hticker__shell">
				<?php if ( '' !== $ticker_badge ) : ?>
					<span class="hticker__badge"><?php echo esc_html( $ticker_badge ); ?></span>
				<?php endif; ?>

				<div class="hticker__viewport">
					<div class="hticker__track" data-ticker-track>
						<div class="hticker__group">
							<span class="hticker__item"><?php echo esc_html( $ticker_repeat_unit ); ?></span>
							<span class="hticker__sep" aria-hidden="true">◆</span>
							<span class="hticker__item" aria-hidden="true"><?php echo esc_html( $ticker_repeat_unit ); ?></span>
							<span class="hticker__sep" aria-hidden="true">◆</span>
						</div>
						<div class="hticker__group" aria-hidden="true">
							<span class="hticker__item"><?php echo esc_html( $ticker_repeat_unit ); ?></span>
							<span class="hticker__sep">◆</span>
							<span class="hticker__item"><?php echo esc_html( $ticker_repeat_unit ); ?></span>
							<span class="hticker__sep">◆</span>
						</div>
						<div class="hticker__group" aria-hidden="true">
							<span class="hticker__item"><?php echo esc_html( $ticker_repeat_unit ); ?></span>
							<span class="hticker__sep">◆</span>
							<span class="hticker__item"><?php echo esc_html( $ticker_repeat_unit ); ?></span>
							<span class="hticker__sep">◆</span>
						</div>
					</div>
				</div>

				<button type="button" class="hticker__toggle" data-ticker-toggle aria-label="إيقاف الشريط المتحرك مؤقتاً" title="إيقاف / تشغيل الشريط">
					<span class="hticker__toggle-ico" aria-hidden="true">⏸</span>
					<span class="visually-hidden">إيقاف أو تشغيل الشريط المتحرك</span>
				</button>
			</div>
		</div>
	</div>
<?php endif; ?>

<!-- 2. SHOP BY CATEGORY ROW -->
<section class="section section--cats reveal" id="categories">
	<div class="container">
		<div class="section-head">
			<div>
				<h2 class="section-title"><span class="spark" aria-hidden="true"></span><span><?php echo esc_html( $cats_cfg['title'] ?: 'تسوّق حسب القسم' ); ?></span></h2>
				<p class="section-text"><?php echo esc_html( $cats_cfg['subtitle'] ?: 'اختار القسم وابدأ التصفح' ); ?></p>
			</div>
			<a class="link-arrow" href="<?php echo esc_url( $shop_url ); ?>">
				<span>عرض الكل</span>
				<?php echo abou_nakhra_svg_icon( 'arrow-l', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>

		<?php
		$cat_count     = count( $home_cats );
		$is_cat_scroll = $cat_count > 6;
		$cats_cols     = max( 1, min( 6, $cat_count ) );
		?>
		<div class="rail rail--cats <?php echo $is_cat_scroll ? 'rail--cats-scroll' : ''; ?>" style="--cats-cols:<?php echo esc_attr( (string) $cats_cols ); ?>;">
			<div class="rail__track">
				<?php foreach ( $home_cats as $i => $cat ) : ?>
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
			<?php if ( $is_cat_scroll ) : ?>
				<button type="button" class="rail__btn rail__btn--prev" aria-label="السابق"><?php echo abou_nakhra_svg_icon( 'chev-r', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button type="button" class="rail__btn rail__btn--next" aria-label="التالي"><?php echo abou_nakhra_svg_icon( 'chev-l', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<?php endif; ?>
		</div>
	</div>
</section>

<!-- 3. BEST SELLERS RAIL -->
<section class="section reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<h2 class="section-title"><span class="spark" aria-hidden="true"></span><span><?php echo esc_html( $best_cfg['title'] ?: 'الأكثر طلبًا' ); ?></span></h2>
				<p class="section-text"><?php echo esc_html( $best_cfg['subtitle'] ); ?></p>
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
<?php
$promo_slides = array_values(
	array_filter(
		(array) ( $hp['promo_slides'] ?? array() ),
		static fn( $sl ) => is_array( $sl ) && ( ! isset( $sl['enabled'] ) || ! empty( $sl['enabled'] ) )
	)
);
if ( ! empty( $promo_slides ) ) :
?>
<section class="section section--tight reveal">
	<div class="container">
		<div class="promo" role="region" aria-label="عروض الأقسام المميزة">
			<div class="promo__stage">
				<?php foreach ( $promo_slides as $si => $sl ) : ?>
					<?php
					$slide_cat = (string) ( $sl['cat_slug'] ?? '' );
					$slide_url = $resolve_link( $slide_cat, (string) ( $sl['custom_url'] ?? '' ) );
					$tone      = (string) ( $sl['tone'] ?? '' );
					$cta_cls   = ( 'promo__slide--sky' === $tone || 'promo__slide--yellow' === $tone ) ? 'btn--outline' : 'btn--light';
					$img_a     = ! empty( $sl['img_a_id'] )
						? (string) wp_get_attachment_image_url( (int) $sl['img_a_id'], 'medium' )
						: $pick_img( $slide_cat, $si * 2 );
					$img_b     = ! empty( $sl['img_b_id'] )
						? (string) wp_get_attachment_image_url( (int) $sl['img_b_id'], 'medium' )
						: $pick_img( $slide_cat, $si * 2 + 1 );
					?>
					<div class="promo__slide <?php echo esc_attr( $tone . ( 0 === $si ? ' is-active' : '' ) ); ?>">
						<div class="promo__copy">
							<span class="promo__eyebrow"><?php echo esc_html( $sl['eyebrow'] ); ?></span>
							<h2 class="promo__title"><?php echo esc_html( $sl['title'] ); ?></h2>
							<p><?php echo esc_html( $sl['desc'] ); ?></p>
							<a class="btn <?php echo esc_attr( $cta_cls ); ?>" href="<?php echo esc_url( $slide_url ); ?>"><?php echo esc_html( $sl['btn_text'] ?: 'تسوّق القسم' ); ?></a>
						</div>
						<div class="promo__art" aria-hidden="true">
							<div class="promo__ring"></div>
							<img class="promo__img promo__img--a" src="<?php echo esc_url( $img_a ); ?>" alt="" width="280" height="280" loading="lazy">
							<img class="promo__img promo__img--b" src="<?php echo esc_url( $img_b ); ?>" alt="" width="160" height="160" loading="lazy">
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="promo__controls">
				<button type="button" class="promo__arrow promo__prev" aria-label="السابق"><?php echo abou_nakhra_svg_icon( 'chev-r', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button type="button" class="promo__arrow promo__next" aria-label="التالي"><?php echo abou_nakhra_svg_icon( 'chev-l', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<div class="promo__dots">
					<?php foreach ( $promo_slides as $si => $sl ) : ?>
						<button type="button" class="promo__dot <?php echo 0 === $si ? 'is-active' : ''; ?>" aria-label="الشريحة <?php echo esc_attr( (string) ( $si + 1 ) ); ?>"></button>
					<?php endforeach; ?>
				</div>
				<button type="button" class="promo__arrow promo__pause" aria-label="إيقاف العرض التلقائي" aria-pressed="false">⏸</button>
			</div>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- 5. SPOTLIGHT CARD ("نظافة البيت") & OPPOSITE PRODUCTS -->
<?php $sp_url = $resolve_link( $sp_cat_slug, (string) ( $sp_cfg['custom_url'] ?? '' ) ); ?>
<section class="section spotlight reveal">
	<div class="container">
		<div class="spotlight__grid">
			<div class="spotlight__panel">
				<span class="spotlight__eyebrow"><?php echo esc_html( $sp_cfg['eyebrow'] ); ?></span>
				<h2 class="spotlight__title"><?php echo esc_html( $sp_cfg['title'] ); ?></h2>
				<p><?php echo esc_html( $sp_cfg['desc'] ); ?></p>
				<a class="btn btn--light btn--sm" href="<?php echo esc_url( $sp_url ); ?>"><?php echo esc_html( $sp_cfg['btn_text'] ?: 'عرض الكل' ); ?></a>
				<div class="spotlight__stack" aria-hidden="true">
					<?php foreach ( array_slice( $sp_products, 0, 3 ) as $cp ) : ?>
						<?php $cimg = $cp->get_image_id() ? wp_get_attachment_image_url( $cp->get_image_id(), 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' ); ?>
						<img src="<?php echo esc_url( $cimg ); ?>" alt="" width="92" height="92" loading="lazy">
					<?php endforeach; ?>
				</div>
			</div>

			<div class="rail spotlight__rail">
				<div class="rail__track">
					<?php foreach ( $sp_products as $cp ) : ?>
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

<!-- 6. 3-UP CATEGORY PROMO TILES ("رتّب بيتك بذكاء" & Sibling Cards) -->
<?php
$tiles = array_values(
	array_filter(
		(array) ( $hp['tiles'] ?? array() ),
		static fn( $tl ) => is_array( $tl ) && ( ! isset( $tl['enabled'] ) || ! empty( $tl['enabled'] ) )
	)
);
if ( ! empty( $tiles ) ) :
?>
<section class="section section--tight reveal">
	<div class="container">
		<div class="rail rail--tiles">
			<div class="rail__track">
				<?php foreach ( $tiles as $ti => $tl ) : ?>
					<?php
					$t_cat = (string) ( $tl['cat_slug'] ?? '' );
					$turl  = $resolve_link( $t_cat, (string) ( $tl['custom_url'] ?? '' ) );
					$timg  = ! empty( $tl['image_id'] )
						? (string) wp_get_attachment_image_url( (int) $tl['image_id'], 'medium' )
						: $pick_img( $t_cat, $ti + 1 );
					?>
					<div class="rail__item">
						<a class="tile <?php echo esc_attr( (string) ( $tl['tone'] ?? '' ) ); ?>" href="<?php echo esc_url( $turl ); ?>">
							<div class="tile__copy">
								<span class="tile__tag"><?php echo esc_html( $tl['tag'] ); ?></span>
								<h3 class="tile__title"><?php echo esc_html( $tl['title'] ); ?></h3>
								<span class="tile__cta">
									<span><?php echo esc_html( $tl['cta_text'] ?: 'تصفح الآن' ); ?></span>
									<?php echo abou_nakhra_svg_icon( 'arrow-l', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</span>
							</div>
							<img class="tile__img" src="<?php echo esc_url( $timg ); ?>" alt="" width="240" height="190" loading="lazy">
						</a>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- 7. NEW ARRIVALS RAIL -->
<section class="section reveal">
	<div class="container">
		<div class="section-head">
			<div>
				<h2 class="section-title"><span class="spark" aria-hidden="true"></span><span><?php echo esc_html( $new_cfg['title'] ?: 'وصل حديثًا' ); ?></span></h2>
				<p class="section-text"><?php echo esc_html( $new_cfg['subtitle'] ); ?></p>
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
