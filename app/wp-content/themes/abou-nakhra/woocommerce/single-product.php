<?php
/**
 * Single Product Detail Page (PDP) matching reference gallery, swatches, buy box, WhatsApp ask, specs & related rail.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$product = wc_get_product( get_the_ID() );
	if ( ! $product instanceof WC_Product ) {
		continue;
	}

	$shop_url = wc_get_page_permalink( 'shop' );
	$terms    = get_the_terms( $product->get_id(), 'product_cat' );
	$main_cat = ( is_array( $terms ) && ! empty( $terms ) ) ? $terms[0] : null;

	$img_ids = array();
	if ( $product->get_image_id() ) {
		$img_ids[] = (int) $product->get_image_id();
	}
	foreach ( $product->get_gallery_image_ids() as $gid ) {
		$img_ids[] = (int) $gid;
	}
	$img_ids = array_values( array_unique( $img_ids ) );
	if ( empty( $img_ids ) ) {
		$img_urls = array( wc_placeholder_img_src( 'woocommerce_single' ) );
	} else {
		$img_urls = array_map( static fn( $aid ) => (string) wp_get_attachment_image_url( $aid, 'woocommerce_single' ), $img_ids );
	}

	$reg_price = (float) $product->get_regular_price();
	$cur_price = (float) $product->get_price();
	$variations = array();
	$default_vid = 0;

	if ( $product->is_type( 'variable' ) ) {
		$reg_price = (float) $product->get_variation_regular_price( 'min', true );
		$cur_price = (float) $product->get_variation_price( 'min', true );
		foreach ( $product->get_children() as $cid ) {
			$var = wc_get_product( $cid );
			if ( $var instanceof WC_Product_Variation ) {
				$label_parts = array_filter( $var->get_variation_attributes() );
				$var_img_id  = (int) $var->get_image_id();
				$var_img_url = $var_img_id ? (string) wp_get_attachment_image_url( $var_img_id, 'woocommerce_single' ) : '';
				if ( '' !== $var_img_url && ! in_array( $var_img_url, $img_urls, true ) ) {
					$img_urls[] = $var_img_url;
				}
				$variations[] = array(
					'id'        => $cid,
					'label'     => ! empty( $label_parts ) ? implode( ' — ', $label_parts ) : ( '#' . $cid ),
					'price'     => abou_nakhra_format_price( (float) $var->get_price() ),
					'in_stock'  => $var->is_in_stock(),
					'color_val' => (string) $var->get_attribute( 'color' ),
					'img_url'   => $var_img_url,
				);
				if ( 0 === $default_vid && $var->is_in_stock() ) {
					$default_vid = $cid;
				}
			}
		}
	}

	$savings  = ( $product->is_on_sale() && $reg_price > $cur_price ) ? ( $reg_price - $cur_price ) : 0;
	$sale_pct = ( $savings > 0 && $reg_price > 0 ) ? (int) round( ( $savings / $reg_price ) * 100 ) : 0;
	$wa_ask   = class_exists( 'Abou_Nakhra_WhatsApp' ) ? Abou_Nakhra_WhatsApp::get_product_url( $product ) : abou_nakhra_wa_link( 'أستفسر عن: ' . $product->get_name() );
	$in_stock = $product->is_in_stock();
	$wished   = class_exists( 'Abou_Nakhra_Wishlist' ) && in_array( $product->get_id(), Abou_Nakhra_Wishlist::get_ids(), true );

	$related_ids    = wc_get_related_products( $product->get_id(), 8 );
	$related        = array_filter( array_map( 'wc_get_product', $related_ids ) );
	$custom_hex_map = $product->get_meta( '_an_color_hexes', true );
	$custom_hex_map = is_array( $custom_hex_map ) ? $custom_hex_map : array();
	$simple_colors  = '';
	if ( empty( $variations ) ) {
		$simple_colors = trim( (string) $product->get_attribute( 'color' ) );
	}
	$brand_name = (string) $product->get_meta( '_an_brand', true );
	$specs_list = $product->get_meta( '_an_specs', true );
	if ( ! is_array( $specs_list ) ) {
		$specs_list = array();
	}
	?>

<div class="container pdp">
	<?php
	$crumbs = array(
		array( 'label' => 'الرئيسية', 'url' => home_url( '/' ) ),
		array( 'label' => 'المنتجات', 'url' => $shop_url ),
	);
	if ( $main_cat instanceof WP_Term ) {
		$crumbs[] = array( 'label' => $main_cat->name, 'url' => get_term_link( $main_cat ) );
	}
	$crumbs[] = array( 'label' => $product->get_name() );
	abou_nakhra_breadcrumbs( $crumbs );
	?>

	<div class="pdp__grid">
		<!-- Gallery -->
		<div class="gallery">
			<div class="gallery__viewer">
				<div class="pcard__badges pdp__badges">
					<?php if ( ! $in_stock ) : ?>
						<span class="badge badge--out">نفد المخزون</span>
					<?php elseif ( $sale_pct > 0 ) : ?>
						<span class="badge badge--sale">خصم <?php echo esc_html( (string) $sale_pct ); ?>%</span>
					<?php endif; ?>
					<?php if ( $product->is_featured() ) : ?>
						<span class="badge badge--best">الأكثر طلبًا</span>
					<?php endif; ?>
				</div>

				<div class="gallery__track">
					<?php foreach ( $img_urls as $idx => $u ) : ?>
						<div class="gallery__slide">
							<img src="<?php echo esc_url( $u ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" width="720" height="720" <?php echo 0 === $idx ? 'fetchpriority="high"' : 'loading="lazy"'; ?>>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( count( $img_urls ) > 1 ) : ?>
					<button type="button" class="gallery__arrow gallery__arrow--prev" aria-label="الصورة السابقة"><?php echo abou_nakhra_svg_icon( 'chev-r', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					<button type="button" class="gallery__arrow gallery__arrow--next" aria-label="الصورة التالية"><?php echo abou_nakhra_svg_icon( 'chev-l', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					<span class="gallery__count">1 / <?php echo esc_html( (string) count( $img_urls ) ); ?></span>
				<?php endif; ?>
			</div>

			<?php if ( count( $img_urls ) > 1 ) : ?>
				<div class="gallery__thumbs">
					<?php foreach ( $img_urls as $idx => $u ) : ?>
						<button type="button" class="gallery__thumb <?php echo 0 === $idx ? 'is-active' : ''; ?>" aria-label="صورة <?php echo esc_attr( (string) ( $idx + 1 ) ); ?>">
							<img src="<?php echo esc_url( $u ); ?>" alt="" width="78" height="78" loading="lazy">
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<!-- Info -->
		<div class="pdp__info">
			<?php if ( $main_cat instanceof WP_Term ) : ?>
				<a class="pdp__cat" href="<?php echo esc_url( get_term_link( $main_cat ) ); ?>"><?php echo esc_html( $main_cat->name ); ?></a>
			<?php endif; ?>

			<h1 class="pdp__title"><?php echo esc_html( $product->get_name() ); ?></h1>

			<?php if ( '' !== $brand_name || $product->get_sku() ) : ?>
				<div class="pdp__brand">
					<?php if ( '' !== $brand_name ) : ?>
						<span>الماركة: <strong><?php echo esc_html( $brand_name ); ?></strong></span>
					<?php endif; ?>
					<?php if ( '' !== $brand_name && $product->get_sku() ) : ?>
						<span> · </span>
					<?php endif; ?>
					<?php if ( $product->get_sku() ) : ?>
						<span>رمز المنتج (SKU): <code dir="ltr"><?php echo esc_html( $product->get_sku() ); ?></code></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="pdp__price price price--lg">
				<span class="price__now"><?php echo esc_html( abou_nakhra_format_price( $cur_price ) ); ?></span>
				<?php if ( $savings > 0 ) : ?>
					<del class="price__old"><?php echo esc_html( abou_nakhra_format_price( $reg_price ) ); ?></del>
					<span class="pdp__save">وفّر <?php echo esc_html( abou_nakhra_format_price( $savings ) ); ?></span>
				<?php endif; ?>
			</div>

			<?php if ( $product->get_short_description() ) : ?>
				<div class="pdp__short"><?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?></div>
			<?php endif; ?>

			<?php if ( ! empty( $variations ) ) : ?>
				<div>
					<div class="pdp__label">الخيارات والألوان المتاحة:</div>
					<div class="swatches">
						<?php foreach ( $variations as $vi => $v ) : ?>
							<?php
							$bg     = abou_nakhra_resolve_color_hex( (string) $v['color_val'], $custom_hex_map );
							$txt    = abou_nakhra_is_dark_hex( $bg ) ? '#fff' : '#0d1b2e';
							$is_def = ( $v['id'] === $default_vid || ( 0 === $default_vid && 0 === $vi ) );
							?>
							<button
								type="button"
								class="swatch <?php echo $is_def ? 'is-active' : ''; ?>"
								style="--swatch: <?php echo esc_attr( $bg ); ?>;color:<?php echo esc_attr( $txt ); ?>;"
								data-var-option="<?php echo esc_attr( $v['label'] ); ?>"
								data-var-id="<?php echo esc_attr( (string) $v['id'] ); ?>"
								data-var-price="<?php echo esc_attr( $v['price'] ); ?>"
								<?php if ( ! empty( $v['img_url'] ) ) : ?>
									data-var-img="<?php echo esc_url( $v['img_url'] ); ?>"
								<?php endif; ?>
								<?php echo ! $v['in_stock'] ? 'disabled' : ''; ?>
							><?php echo esc_html( $v['label'] ); ?></button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php elseif ( '' !== $simple_colors ) : ?>
				<div>
					<div class="pdp__label">الألوان المتوفرة:</div>
					<div class="swatches">
						<?php foreach ( array_filter( array_map( 'trim', preg_split( '/\s*[|,]\s*/', $simple_colors ) ?: array() ) ) as $cname ) : ?>
							<?php
							$bg  = abou_nakhra_resolve_color_hex( $cname, $custom_hex_map );
							$txt = abou_nakhra_is_dark_hex( $bg ) ? '#fff' : '#0d1b2e';
							?>
							<span class="swatch is-active" style="--swatch: <?php echo esc_attr( $bg ); ?>;color:<?php echo esc_attr( $txt ); ?>;display:inline-flex;align-items:center;justify-content:center;"><?php echo esc_html( $cname ); ?></span>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<input type="hidden" id="an-pdp-variation" value="<?php echo esc_attr( (string) $default_vid ); ?>">

			<div class="pdp__buy">
				<div>
					<div class="pdp__label">الكمية</div>
					<div class="qty js-qty-stepper">
						<button type="button" class="qty__btn" data-qty-dec aria-label="إنقاص">-</button>
						<input type="hidden" id="an-pdp-qty" value="1">
						<span class="qty__value">1</span>
						<button type="button" class="qty__btn" data-qty-inc aria-label="زيادة">+</button>
					</div>
					<?php if ( $product->managing_stock() ) : ?>
						<span class="small muted" style="margin-inline-start:12px;">
							<?php echo $in_stock ? esc_html( 'المتاح: ' . (int) $product->get_stock_quantity() . ' قطعة' ) : 'نفد من المخزون'; ?>
						</span>
					<?php endif; ?>
				</div>

				<div class="pdp__btns">
					<button
						type="button"
						class="btn btn--primary btn--lg"
						data-add-to-cart="<?php echo esc_attr( (string) $product->get_id() ); ?>"
						data-pdp-add
						<?php echo ! $in_stock ? 'disabled' : ''; ?>
					>
						<?php echo abou_nakhra_svg_icon( 'bag', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php echo $in_stock ? 'أضف للسلة' : 'غير متوفر'; ?></span>
					</button>
					<button
						type="button"
						class="btn btn--outline btn--lg"
						data-add-to-cart="<?php echo esc_attr( (string) $product->get_id() ); ?>"
						data-pdp-add
						data-buy-now
						<?php echo ! $in_stock ? 'disabled' : ''; ?>
					>
						<?php echo abou_nakhra_svg_icon( 'bolt', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span>اشترِ الآن</span>
					</button>
				</div>
			</div>

			<div style="display:flex;flex-wrap:wrap;gap:18px;align-items:center;">
				<a class="pdp__ask" href="<?php echo esc_url( $wa_ask ); ?>" target="_blank" rel="noopener">
					<?php echo abou_nakhra_svg_icon( 'wa', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>اسأل عن المنتج على واتساب</span>
				</a>
				<button type="button" class="link-btn" data-wishlist-toggle="<?php echo esc_attr( (string) $product->get_id() ); ?>">
					<?php echo abou_nakhra_svg_icon( 'heart', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo $wished ? 'في المفضلة' : 'أضف للمفضلة'; ?></span>
				</button>
			</div>

			<?php if ( $product->get_description() ) : ?>
				<div class="pdp__section">
					<h2 class="pdp__h2">الوصف</h2>
					<div><?php echo wp_kses_post( wpautop( $product->get_description() ) ); ?></div>
				</div>
			<?php endif; ?>

			<div class="pdp__section">
				<h2 class="pdp__h2">تفاصيل ومواصفات المنتج</h2>
				<ul class="specs">
					<?php foreach ( $specs_list as $spec_item ) : ?>
						<li><?php echo esc_html( (string) $spec_item ); ?></li>
					<?php endforeach; ?>
					<?php if ( empty( $specs_list ) && $product->get_attribute( 'color' ) ) : ?>
						<li>الألوان المتوفرة: <?php echo esc_html( $product->get_attribute( 'color' ) ); ?></li>
					<?php endif; ?>
					<?php if ( empty( $specs_list ) && $product->get_attribute( 'size' ) ) : ?>
						<li>المقاسات / القطع: <?php echo esc_html( $product->get_attribute( 'size' ) ); ?></li>
					<?php endif; ?>
					<li>الشحن والتوصيل متاح لمحافظات مصر أو الاستلام المباشر من السنتر.</li>
					<li>الدفع عند الاستلام أو التواصل المباشر عبر واتساب لتأكيد الطلب.</li>
				</ul>
			</div>
		</div>
	</div>

	<?php if ( ! empty( $related ) ) : ?>
		<section class="section">
			<div class="section-head">
				<h2 class="section-title"><span class="spark" aria-hidden="true"></span><span>منتجات مشابهة</span></h2>
				<a class="link-arrow" href="<?php echo esc_url( $shop_url ); ?>">عرض الكل <?php echo abou_nakhra_svg_icon( 'arrow-l', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			</div>
			<div class="rail">
				<div class="rail__track">
					<?php foreach ( $related as $rel ) : ?>
						<div class="rail__item"><?php abou_nakhra_render_product_card( $rel ); ?></div>
					<?php endforeach; ?>
				</div>
				<button type="button" class="rail__btn rail__btn--prev" aria-label="السابق"><?php echo abou_nakhra_svg_icon( 'chev-r', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button type="button" class="rail__btn rail__btn--next" aria-label="التالي"><?php echo abou_nakhra_svg_icon( 'chev-l', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			</div>
		</section>
	<?php endif; ?>
</div>

<!-- Mobile Fixed Buybar -->
<div class="buybar">
	<div class="buybar__price">
		<strong class="price__now"><?php echo esc_html( abou_nakhra_format_price( $cur_price ) ); ?></strong>
	</div>
	<button
		type="button"
		class="btn btn--primary"
		data-add-to-cart="<?php echo esc_attr( (string) $product->get_id() ); ?>"
		data-pdp-add
		<?php echo ! $in_stock ? 'disabled' : ''; ?>
	>
		<?php echo $in_stock ? 'أضف للسلة' : 'غير متوفر'; ?>
	</button>
</div>

<?php
endwhile;
get_footer();
