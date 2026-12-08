<?php
/**
 * Checkout Form Template — Exact reference layout + Egyptian fields + COD + Paymob + WhatsApp Pre-Order.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_before_checkout_form', $checkout );

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', 'يرجى تسجيل الدخول لإتمام الطلب.' ) );
	return;
}

$wa_numbers = class_exists( 'Abou_Nakhra_WhatsApp' ) ? Abou_Nakhra_WhatsApp::get_numbers() : array( '+201030820303' );
$wa_default = class_exists( 'Abou_Nakhra_WhatsApp' ) ? Abou_Nakhra_WhatsApp::get_default_number() : '+201030820303';
?>

<form name="checkout" method="post" class="checkout woocommerce-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data">
	<div class="cart-layout">
		<div>
			<div class="card">
				<?php if ( $checkout->get_checkout_fields() ) : ?>
					<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>
					<div id="customer_details">
						<?php do_action( 'woocommerce_checkout_billing' ); ?>
						<?php do_action( 'woocommerce_checkout_shipping' ); ?>
					</div>
					<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
				<?php endif; ?>

				<!-- WhatsApp Assisted Order Section (creates real HPOS order BEFORE opening WhatsApp) -->
				<div class="an-checkout-wa-box" id="whatsapp-order">
					<div>
						<strong>أو أكمل طلبك بسرعة عبر واتساب</strong>
						<p class="small muted">يتم تسجيل طلبك في المتجر أولاً برقم مرجعي وحالته "قيد التأكيد" قبل تحويلك لمحادثة واتساب.</p>
					</div>
					<?php if ( count( $wa_numbers ) > 1 ) : ?>
						<div class="field">
							<label class="field__label" for="an-wa-target-select">اختر رقم واتساب المبيعات</label>
							<select id="an-wa-target-select" class="field__control" dir="ltr">
								<?php foreach ( $wa_numbers as $num ) : ?>
									<option value="<?php echo esc_attr( $num ); ?>" <?php selected( $wa_default, $num ); ?>><?php echo esc_html( $num ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					<?php endif; ?>
					<div>
						<button type="button" id="an-whatsapp-order-btn" class="btn btn--whatsapp btn--block">
							<?php echo abou_nakhra_svg_icon( 'wa', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span>إنشاء الطلب والمتابعة على واتساب</span>
						</button>
						<div id="an-wa-order-status" class="small" style="margin-top:8px;"></div>
					</div>
				</div>
			</div>
		</div>

		<aside class="card summary">
			<h2 class="card__title">ملخص الطلب والدفع</h2>

			<ul class="mini-lines">
				<?php foreach ( WC()->cart->get_cart() as $cart_item ) : ?>
					<?php
					$prod = $cart_item['data'] ?? null;
					if ( ! $prod instanceof WC_Product ) {
						continue;
					}
					$img = $prod->get_image_id() ? wp_get_attachment_image_url( $prod->get_image_id(), 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' );
					?>
					<li>
						<div class="mini-lines__img">
							<img src="<?php echo esc_url( $img ); ?>" alt="" width="56" height="56">
							<span class="mini-lines__qty"><?php echo esc_html( (string) $cart_item['quantity'] ); ?></span>
						</div>
						<div class="mini-lines__name">
							<?php echo esc_html( $prod->get_name() ); ?>
						</div>
						<strong><?php echo esc_html( abou_nakhra_format_price( (float) $cart_item['line_subtotal'] ) ); ?></strong>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>
			<div id="order_review" class="woocommerce-checkout-review-order">
				<?php do_action( 'woocommerce_checkout_order_review' ); ?>
			</div>
			<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
		</aside>
	</div>
</form>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
