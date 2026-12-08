<?php
/**
 * WooCommerce Paymob Payment Gateway class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WC_Gateway_Abou_Nakhra_Paymob' ) && class_exists( 'WC_Payment_Gateway' ) ) {
	class WC_Gateway_Abou_Nakhra_Paymob extends WC_Payment_Gateway {
		public function __construct() {
			$this->id                 = 'abou_nakhra_paymob';
			$this->method_title       = 'Paymob (الدفع الإلكتروني — مصر)';
			$this->method_description = 'بوابة الدفع الإلكتروني Paymob (بطاقات / محافظ إلكترونية) بوضع الاختبار مع التحقق عبر HMAC.';
			$this->has_fields         = false;

			$this->init_form_fields();
			$this->init_settings();

			$settings          = Abou_Nakhra_Store_Settings::get_all();
			$this->enabled     = ( ! empty( $settings['paymob_enabled'] ) && Abou_Nakhra_Payment_Paymob::is_configured() ) ? 'yes' : 'no';
			$this->title       = $this->get_option( 'title', 'الدفع الإلكتروني عبر Paymob' );
			$this->description = $this->get_option( 'description', 'دفع إلكتروني آمن بالبطاقة البنكية أو المحفظة الإلكترونية عبر Paymob.' );

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		}

		public function init_form_fields(): void {
			$this->form_fields = array(
				'title'       => array(
					'title'   => 'العنوان للعميل',
					'type'    => 'text',
					'default' => 'الدفع الإلكتروني عبر Paymob',
				),
				'description' => array(
					'title'   => 'الوصف',
					'type'    => 'textarea',
					'default' => 'دفع إلكتروني آمن بالبطاقة البنكية عبر Paymob (تُضبط المفاتيح من صفحة إعدادات سنتر أبو نخرة).',
				),
			);
		}

		public function is_available(): bool {
			$s = Abou_Nakhra_Store_Settings::get_all();
			if ( empty( $s['paymob_enabled'] ) || ! Abou_Nakhra_Payment_Paymob::is_configured() ) {
				return false;
			}
			return parent::is_available();
		}

		public function process_payment( $order_id ): array {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return array( 'result' => 'failure' );
			}

			if ( ! Abou_Nakhra_Payment_Paymob::is_configured() ) {
				wc_add_notice( 'بوابة الدفع الإلكتروني غير مفعّلة بعد (مفاتيح Paymob غير مكتملة).', 'error' );
				return array( 'result' => 'failure' );
			}

			$s            = Abou_Nakhra_Store_Settings::get_all();
			$amount_cents = (int) round( (float) $order->get_total() * 100 );

			$auth_res = wp_remote_post(
				'https://accept.paymob.com/api/auth/tokens',
				array(
					'timeout' => 20,
					'headers' => array( 'Content-Type' => 'application/json' ),
					'body'    => wp_json_encode( array( 'api_key' => $s['paymob_api_key'] ) ),
				)
			);
			if ( is_wp_error( $auth_res ) ) {
				wc_add_notice( 'تعذر الاتصال بخادم الدفع حالياً.', 'error' );
				return array( 'result' => 'failure' );
			}
			$auth_body  = json_decode( wp_remote_retrieve_body( $auth_res ), true );
			$auth_token = $auth_body['token'] ?? '';
			if ( '' === $auth_token ) {
				wc_add_notice( 'فشل مصادقة بوابة الدفع.', 'error' );
				return array( 'result' => 'failure' );
			}

			$merchant_ref = $order->get_id() . '-' . time();
			$reg_res      = wp_remote_post(
				'https://accept.paymob.com/api/ecommerce/orders',
				array(
					'timeout' => 20,
					'headers' => array( 'Content-Type' => 'application/json' ),
					'body'    => wp_json_encode(
						array(
							'auth_token'        => $auth_token,
							'delivery_needed'   => false,
							'amount_cents'      => $amount_cents,
							'currency'          => 'EGP',
							'merchant_order_id' => $merchant_ref,
							'items'             => array(),
						)
					),
				)
			);
			$reg_body     = is_wp_error( $reg_res ) ? array() : json_decode( wp_remote_retrieve_body( $reg_res ), true );
			$paymob_order = $reg_body['id'] ?? '';
			if ( '' === (string) $paymob_order ) {
				wc_add_notice( 'تعذر إنشاء معاملة الدفع لدى Paymob.', 'error' );
				return array( 'result' => 'failure' );
			}

			$pk_res = wp_remote_post(
				'https://accept.paymob.com/api/acceptance/payment_keys',
				array(
					'timeout' => 20,
					'headers' => array( 'Content-Type' => 'application/json' ),
					'body'    => wp_json_encode(
						array(
							'auth_token'     => $auth_token,
							'amount_cents'   => $amount_cents,
							'expiration'     => 3600,
							'order_id'       => $paymob_order,
							'currency'       => 'EGP',
							'integration_id' => absint( $s['paymob_integration_id'] ),
							'billing_data'   => array(
								'first_name'   => $order->get_billing_first_name() ?: 'Customer',
								'last_name'    => 'AbouNakhra',
								'phone_number' => $order->get_billing_phone() ?: '+201000000000',
								'email'        => $order->get_billing_email() ?: 'customer@abou-nakhra.local',
								'city'         => $order->get_billing_city() ?: 'Egypt',
								'country'      => 'EG',
								'street'       => $order->get_billing_address_1() ?: 'N/A',
								'building'     => 'N/A',
								'floor'        => 'N/A',
								'apartment'    => 'N/A',
							),
						)
					),
				)
			);
			$pk_body     = is_wp_error( $pk_res ) ? array() : json_decode( wp_remote_retrieve_body( $pk_res ), true );
			$payment_key = $pk_body['token'] ?? '';
			if ( '' === $payment_key ) {
				wc_add_notice( 'تعذر توليد رمز الدفع من Paymob.', 'error' );
				return array( 'result' => 'failure' );
			}

			$order->update_status( 'pending', 'بانتظار إتمام الدفع عبر Paymob.' );
			$order->update_meta_data( '_an_paymob_order_id', (string) $paymob_order );
			$order->save();

			$iframe_url = 'https://accept.paymob.com/api/acceptance/iframes/' . rawurlencode( (string) $s['paymob_iframe_id'] ) . '?payment_token=' . rawurlencode( $payment_key );
			return array(
				'result'   => 'success',
				'redirect' => $iframe_url,
			);
		}
	}
}
