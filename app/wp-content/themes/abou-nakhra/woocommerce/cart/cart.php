<?php
/**
 * WooCommerce Cart Template styled to match reference .cart-layout & .summary.
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' );

if ( WC()->cart->is_empty() ) :
	?>
	<div class="empty card">
		<div class="empty__icon" aria-hidden="true">🛍️</div>
		<h2 class="empty__title">سلة التسوق فارغة</h2>
		<p class="empty__text">لم تقم بإضافة أي منتجات إلى سلة التسوق بعد.</p>
		<div class="empty__actions">
			<a class="btn btn--primary btn--lg" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">تصفح المنتجات</a>
		</div>
	</div>
	<?php
	return;
endif;
?>

<form class="woocommerce-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
	<?php do_action( 'woocommerce_before_cart_table' ); ?>
	<div class="cart-layout">
		<div>
			<div class="cart-list">
				<?php
				foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
					$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
					if ( ! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0 ) {
						continue;
					}
					$permalink = $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '';
					$img_url   = $_product->get_image_id() ? wp_get_attachment_image_url( $_product->get_image_id(), 'woocommerce_thumbnail' ) : wc_placeholder_img_src();
					?>
					<div class="cline">
						<div class="cline__media">
							<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $_product->get_name() ); ?>" width="96" height="96">
						</div>
						<div class="cline__info">
							<a class="cline__name" href="<?php echo esc_url( $permalink ?: '#' ); ?>"><?php echo esc_html( $_product->get_name() ); ?></a>
							<span class="cline__unit">سعر القطعة: <?php echo esc_html( abou_nakhra_format_price( (float) $_product->get_price() ) ); ?></span>
							<div class="cline__row">
								<div>
									<label class="visually-hidden" for="cart-qty-<?php echo esc_attr( $cart_item_key ); ?>">الكمية</label>
									<input
										id="cart-qty-<?php echo esc_attr( $cart_item_key ); ?>"
										type="number"
										class="field__control"
										style="width:90px;min-height:40px;padding:6px 10px;"
										name="cart[<?php echo esc_attr( $cart_item_key ); ?>][qty]"
										value="<?php echo esc_attr( (string) $cart_item['quantity'] ); ?>"
										min="0"
										step="1"
									>
								</div>
								<strong class="cline__total"><?php echo esc_html( abou_nakhra_format_price( (float) $cart_item['line_subtotal'] ) ); ?></strong>
							</div>
						</div>
						<a
							class="cline__remove"
							href="<?php echo esc_url( wc_get_cart_remove_url( $cart_item_key ) ); ?>"
							aria-label="حذف <?php echo esc_attr( $_product->get_name() ); ?>"
						>
							<?php echo abou_nakhra_svg_icon( 'trash', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="cart-list__foot" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-top:16px;">
				<a class="btn btn--outline btn--sm" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">متابعة التسوق</a>
				<button type="submit" class="btn btn--light btn--sm" name="update_cart" value="تحديث السلة" style="border-color:var(--line-2);">تحديث الكميات</button>
			</div>
			<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
		</div>

		<aside class="card summary">
			<h2 class="card__title">ملخص الطلب</h2>
			<div class="sum-row">
				<span>الإجمالي الفرعي (<?php echo esc_html( (string) WC()->cart->get_cart_contents_count() ); ?> قطعة)</span>
				<strong><?php echo esc_html( abou_nakhra_format_price( (float) WC()->cart->get_subtotal() ) ); ?></strong>
			</div>
			<div class="sum-row">
				<span>الشحن</span>
				<span class="muted small">يُحدد في صفحة إتمام الطلب</span>
			</div>
			<div class="sum-row sum-row--total">
				<span>الإجمالي المبدئي</span>
				<strong><?php echo esc_html( abou_nakhra_format_price( (float) WC()->cart->get_total( 'edit' ) ) ); ?></strong>
			</div>
			<a class="btn btn--primary btn--lg btn--block" href="<?php echo esc_url( wc_get_checkout_url() ); ?>">إتمام الطلب</a>
			<a class="btn btn--whatsapp btn--block" style="margin-top:10px;" href="<?php echo esc_url( wc_get_checkout_url() . '#whatsapp-order' ); ?>">
				<?php echo abou_nakhra_svg_icon( 'wa', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span>إرسال الطلب عبر واتساب</span>
			</a>
		</aside>
	</div>
</form>

<?php do_action( 'woocommerce_after_cart' ); ?>
