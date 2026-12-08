<?php
/**
 * WhatsApp Integration & Order Pre-Creation for سنتر أبو نخرة.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_WhatsApp {

	public static function init(): void {
		// Shortcodes & helpers ready for theme & WooCommerce.
	}

	public static function get_numbers(): array {
		$nums = Abou_Nakhra_Store_Settings::get( 'whatsapp_numbers', array( '+201030820303', '+201060636979' ) );
		return is_array( $nums ) && ! empty( $nums ) ? array_values( $nums ) : array( '+201030820303' );
	}

	public static function get_default_number(): string {
		$default = (string) Abou_Nakhra_Store_Settings::get( 'whatsapp_default', '+201030820303' );
		$nums    = self::get_numbers();
		return in_array( $default, $nums, true ) ? $default : $nums[0];
	}

	public static function to_wa_digits( string $number ): string {
		$norm = Abou_Nakhra_Store_Settings::normalize_eg_phone( $number );
		if ( '' === $norm ) {
			$norm = self::get_default_number();
		}
		return ltrim( $norm, '+' );
	}

	public static function build_wa_url( string $message, string $number = '' ): string {
		$digits = self::to_wa_digits( '' !== $number ? $number : self::get_default_number() );
		return 'https://wa.me/' . $digits . '?text=' . rawurlencode( $message );
	}

	public static function get_product_url( WC_Product $product, string $number = '' ): string {
		$msg = sprintf(
			"مرحباً سنتر أبو نخرة، أستفسر عن المنتج:\n- الاسم: %s\n- السعر: %s\n- الرابط: %s",
			$product->get_name(),
			Abou_Nakhra_Store_Settings::format_egp( (float) $product->get_price() ),
			$product->get_permalink()
		);
		return self::build_wa_url( $msg, $number );
	}

	/**
	 * Create a real HPOS WooCommerce order in `pending-confirm` BEFORE opening WhatsApp.
	 * Prevents duplicate orders via idempotency key and enforces atomic stock checks.
	 */
	public static function create_order_from_cart( array $payload ): array {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return array( 'ok' => false, 'error' => 'سلة التسوق غير متاحة حالياً.' );
		}
		WC()->cart->calculate_totals();
		if ( WC()->cart->is_empty() ) {
			return array( 'ok' => false, 'error' => 'سلة التسوق فارغة.' );
		}

		$name        = sanitize_text_field( (string) ( $payload['name'] ?? '' ) );
		$phone_raw   = sanitize_text_field( (string) ( $payload['phone'] ?? '' ) );
		$wa_raw      = sanitize_text_field( (string) ( $payload['whatsapp'] ?? '' ) );
		$gov         = sanitize_text_field( (string) ( $payload['governorate'] ?? '' ) );
		$city        = sanitize_text_field( (string) ( $payload['city'] ?? '' ) );
		$address     = sanitize_text_field( (string) ( $payload['address'] ?? '' ) );
		$landmark    = sanitize_text_field( (string) ( $payload['landmark'] ?? '' ) );
		$notes       = sanitize_textarea_field( (string) ( $payload['notes'] ?? '' ) );
		$target_num  = sanitize_text_field( (string) ( $payload['target_whatsapp'] ?? self::get_default_number() ) );
		$ship_zone   = sanitize_text_field( (string) ( $payload['shipping_zone_id'] ?? '' ) );
		$idem_key    = sanitize_text_field( (string) ( $payload['idempotency_key'] ?? '' ) );

		if ( '' === $name || '' === $phone_raw || '' === $city || '' === $address ) {
			return array( 'ok' => false, 'error' => 'يرجى استكمال الاسم ورقم الموبايل والمدينة والعنوان بالتفصيل.' );
		}

		$norm_phone = Abou_Nakhra_Store_Settings::normalize_eg_phone( $phone_raw );
		if ( '' === $norm_phone ) {
			return array( 'ok' => false, 'error' => 'يرجى إدخال رقم موبايل مصري صحيح.' );
		}
		$norm_wa = '' !== trim( $wa_raw ) ? Abou_Nakhra_Store_Settings::normalize_eg_phone( $wa_raw ) : $norm_phone;
		if ( '' === $norm_wa ) {
			return array( 'ok' => false, 'error' => 'رقم الواتساب المدخل غير صحيح.' );
		}

		// Prevent duplicate order creation using idempotency key (HPOS-safe wc_get_orders).
		if ( '' !== $idem_key ) {
			$existing = wc_get_orders(
				array(
					'limit'      => 1,
					'meta_key'   => '_an_idempotency_key',
					'meta_value' => $idem_key,
				)
			);
			if ( ! empty( $existing ) && $existing[0] instanceof WC_Order ) {
				$existing_order = $existing[0];
				$msg            = self::format_order_message( $existing_order );
				return array(
					'ok'           => true,
					'duplicate'    => true,
					'order_id'     => $existing_order->get_id(),
					'order_number' => $existing_order->get_order_number(),
					'status'       => $existing_order->get_status(),
					'whatsapp_url' => self::build_wa_url( $msg, $target_num ),
				);
			}
		}

		// Resolve valid configured target WhatsApp number.
		$allowed_targets = self::get_numbers();
		$chosen_target   = Abou_Nakhra_Store_Settings::normalize_eg_phone( $target_num );
		if ( ! in_array( $chosen_target, $allowed_targets, true ) ) {
			$chosen_target = self::get_default_number();
		}

		$order = wc_create_order(
			array(
				'status'      => 'pending-confirm',
				'customer_id' => get_current_user_id(),
			)
		);
		if ( is_wp_error( $order ) ) {
			return array( 'ok' => false, 'error' => $order->get_error_message() );
		}

		try {
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				$prod = $cart_item['data'] ?? null;
				if ( ! $prod instanceof WC_Product ) {
					continue;
				}
				$qty = max( 1, (int) $cart_item['quantity'] );
				$order->add_product(
					$prod,
					$qty,
					array(
						'variation' => $cart_item['variation'] ?? array(),
					)
				);
			}

			$order->set_address(
				array(
					'first_name' => $name,
					'phone'      => $norm_phone,
					'email'      => is_user_logged_in() ? wp_get_current_user()->user_email : ( 'wa+' . time() . '@abou-nakhra.local' ),
					'country'    => 'EG',
					'state'      => $gov,
					'city'       => $city,
					'address_1'  => $address,
				),
				'billing'
			);
			$order->set_address(
				array(
					'first_name' => $name,
					'country'    => 'EG',
					'state'      => $gov,
					'city'       => $city,
					'address_1'  => $address,
				),
				'shipping'
			);

			// Add shipping item from dynamic shipping zone config.
			$shipping_calc = Abou_Nakhra_Shipping::resolve_zone_rate( $ship_zone, $gov, (float) WC()->cart->get_subtotal() );
			if ( null !== $shipping_calc ) {
				$ship_item = new WC_Order_Item_Shipping();
				$ship_item->set_method_title( $shipping_calc['label'] );
				$ship_item->set_method_id( 'abou_nakhra_shipping:' . $shipping_calc['id'] );
				$ship_item->set_total( (float) $shipping_calc['cost'] );
				$order->add_item( $ship_item );
			}

			$order->set_payment_method( 'cod' );
			$order->set_payment_method_title( 'طلب عبر واتساب (الدفع عند الاستلام / التنسيق)' );
			$order->set_customer_note( $notes );
			$order->update_meta_data( '_billing_whatsapp', $norm_wa );
			$order->update_meta_data( '_billing_landmark', $landmark );
			$order->update_meta_data( '_an_order_channel', 'whatsapp' );
			$order->update_meta_data( '_an_whatsapp_target', $chosen_target );
			if ( '' !== $idem_key ) {
				$order->update_meta_data( '_an_idempotency_key', $idem_key );
			}

			$order->calculate_totals();
			$order->save();

			// Reserve stock atomically BEFORE redirecting to WhatsApp (without confirming order).
			Abou_Nakhra_Inventory::reserve_order_stock_atomically( $order, 'whatsapp_order' );
			$order->add_order_note( 'تم إنشاء الطلب عبر زر واتساب بحالة "قيد التأكيد" — لم يتم التأكيد تلقائياً.' );
			$order->save();

			WC()->cart->empty_cart();
		} catch ( Exception $e ) {
			// Clean up failed incomplete order.
			$order->delete( true );
			return array( 'ok' => false, 'error' => $e->getMessage() );
		}

		$msg = self::format_order_message( $order );

		return array(
			'ok'           => true,
			'duplicate'    => false,
			'order_id'     => $order->get_id(),
			'order_number' => $order->get_order_number(),
			'status'       => $order->get_status(),
			'whatsapp_url' => self::build_wa_url( $msg, $chosen_target ),
		);
	}

	public static function format_order_message( WC_Order $order ): string {
		$govs       = Abou_Nakhra_Orders::egypt_governorates();
		$state_code = $order->get_billing_state();
		$gov_name   = $govs[ $state_code ] ?? $state_code;

		$lines   = array();
		$lines[] = 'طلب جديد من متجر سنتر أبو نخرة';
		$lines[] = 'رقم الطلب المرجعي: #' . $order->get_order_number();
		$lines[] = '--------------------';
		$lines[] = 'المنتجات:';

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$lines[] = sprintf(
				'• %s × %d — %s',
				$item->get_name(),
				(int) $item->get_quantity(),
				Abou_Nakhra_Store_Settings::format_egp( (float) $item->get_total() )
			);
		}

		$lines[] = '--------------------';
		$lines[] = 'الإجمالي الفرعي: ' . Abou_Nakhra_Store_Settings::format_egp( (float) $order->get_subtotal() );
		if ( $order->get_shipping_method() ) {
			$ship_val = (float) $order->get_shipping_total();
			$lines[]  = 'الشحن (' . $order->get_shipping_method() . '): ' . ( $ship_val > 0 ? Abou_Nakhra_Store_Settings::format_egp( $ship_val ) : 'مجاناً / يُحدد عند التأكيد' );
		}
		$lines[] = 'الإجمالي: ' . Abou_Nakhra_Store_Settings::format_egp( (float) $order->get_total() );
		$lines[] = '--------------------';
		$lines[] = 'بيانات العميل:';
		$lines[] = 'الاسم: ' . $order->get_billing_first_name();
		$lines[] = 'الموبايل: ' . $order->get_billing_phone();
		$wa      = $order->get_meta( '_billing_whatsapp', true );
		if ( $wa && $wa !== $order->get_billing_phone() ) {
			$lines[] = 'واتساب: ' . $wa;
		}
		$lines[] = 'المحافظة: ' . $gov_name;
		$lines[] = 'المدينة: ' . $order->get_billing_city();
		$lines[] = 'العنوان: ' . $order->get_billing_address_1();
		$lm      = $order->get_meta( '_billing_landmark', true );
		if ( $lm ) {
			$lines[] = 'علامة مميزة: ' . $lm;
		}
		if ( $order->get_customer_note() ) {
			$lines[] = 'ملاحظات: ' . $order->get_customer_note();
		}

		return implode( "\n", $lines );
	}
}
