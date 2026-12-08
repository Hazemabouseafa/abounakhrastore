<?php
/**
 * Egyptian Checkout Fields, Custom Order Statuses, HPOS Meta, Tracking & Printable Invoices.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_Orders {

	public static function egypt_governorates(): array {
		return array(
			'EG-LX'  => 'الأقصر',
			'EG-C'   => 'القاهرة',
			'EG-GZ'  => 'الجيزة',
			'EG-ALX' => 'الإسكندرية',
			'EG-ASN' => 'أسوان',
			'EG-AST' => 'أسيوط',
			'EG-BH'  => 'البحيرة',
			'EG-BNS' => 'بني سويف',
			'EG-DK'  => 'الدقهلية',
			'EG-DT'  => 'دمياط',
			'EG-FYM' => 'الفيوم',
			'EG-GH'  => 'الغربية',
			'EG-IS'  => 'الإسماعيلية',
			'EG-KFS' => 'كفر الشيخ',
			'EG-MT'  => 'مطروح',
			'EG-MN'  => 'المنيا',
			'EG-MNF' => 'المنوفية',
			'EG-WAD' => 'الوادي الجديد',
			'EG-SIN' => 'شمال سيناء',
			'EG-PTS' => 'بورسعيد',
			'EG-KB'  => 'القليوبية',
			'EG-KN'  => 'قنا',
			'EG-BA'  => 'البحر الأحمر',
			'EG-SHR' => 'الشرقية',
			'EG-SHG' => 'سوهاج',
			'EG-JS'  => 'جنوب سيناء',
			'EG-SUZ' => 'السويس',
		);
	}

	public static function custom_statuses(): array {
		return array(
			'wc-pending-confirm' => array(
				'label' => 'قيد التأكيد',
				'count' => 'قيد التأكيد <span class="count">(%s)</span>',
			),
			'wc-ready-pickup'    => array(
				'label' => 'جاهز للاستلام',
				'count' => 'جاهز للاستلام <span class="count">(%s)</span>',
			),
			'wc-shipped'         => array(
				'label' => 'تم الشحن',
				'count' => 'تم الشحن <span class="count">(%s)</span>',
			),
		);
	}

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_order_statuses' ) );
		add_filter( 'wc_order_statuses', array( __CLASS__, 'add_order_statuses_to_wc' ) );
		add_filter( 'woocommerce_valid_order_statuses_for_payment', array( __CLASS__, 'include_custom_statuses' ) );
		add_filter( 'woocommerce_reports_order_statuses', array( __CLASS__, 'include_report_statuses' ) );

		// Egyptian checkout fields & states (priority 999 overrides locale['EG'] defaults cleanly).
		add_filter( 'woocommerce_states', array( __CLASS__, 'filter_egypt_states' ) );
		add_filter( 'woocommerce_get_country_locale', array( __CLASS__, 'filter_egypt_country_locale' ), 999 );
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'customize_checkout_fields' ), 999 );
		add_filter( 'woocommerce_get_privacy_policy_text', array( __CLASS__, 'arabic_privacy_policy_text' ), 20, 2 );
		add_action( 'woocommerce_checkout_process', array( __CLASS__, 'validate_checkout_fields' ) );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save_checkout_meta' ), 20, 2 );

		// Admin order details display (HPOS compatible).
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( __CLASS__, 'render_admin_order_meta' ) );

		// Printable invoice action & frontend order tracking shortcode.
		add_action( 'admin_post_an_print_invoice', array( __CLASS__, 'handle_print_invoice' ) );
		add_shortcode( 'abou_nakhra_order_tracking', array( __CLASS__, 'render_order_tracking_shortcode' ) );
	}

	public static function register_order_statuses(): void {
		foreach ( self::custom_statuses() as $slug => $data ) {
			register_post_status(
				$slug,
				array(
					'label'                     => $data['label'],
					'public'                    => true,
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					/* translators: %s: count */
					'label_count'               => _n_noop(
						$data['count'],
						$data['count'],
						'abou-nakhra-core'
					),
				)
			);
		}
	}

	public static function add_order_statuses_to_wc( array $statuses ): array {
		$ordered = array();
		foreach ( $statuses as $key => $label ) {
			$ordered[ $key ] = $label;
			if ( 'wc-pending' === $key ) {
				$ordered['wc-pending-confirm'] = 'قيد التأكيد';
			}
			if ( 'wc-processing' === $key ) {
				$ordered['wc-ready-pickup'] = 'جاهز للاستلام';
				$ordered['wc-shipped']      = 'تم الشحن';
			}
		}
		return $ordered;
	}

	public static function include_custom_statuses( array $statuses ): array {
		$statuses[] = 'pending-confirm';
		return array_unique( $statuses );
	}

	public static function include_report_statuses( $statuses ) {
		if ( ! is_array( $statuses ) ) {
			return $statuses;
		}
		return array_unique( array_merge( $statuses, array( 'pending-confirm', 'ready-pickup', 'shipped', 'processing', 'completed' ) ) );
	}

	public static function filter_egypt_states( array $states ): array {
		$states['EG'] = self::egypt_governorates();
		return $states;
	}

	public static function filter_egypt_country_locale( array $locale ): array {
		$locale['EG'] = array(
			'country'   => array(
				'hidden'   => false,
				'required' => true,
				'class'    => array( 'form-row-wide', 'an-hidden-country' ),
				'priority' => 5,
			),
			'phone'     => array(
				'label'       => 'رقم الموبايل',
				'placeholder' => '01XXXXXXXXX',
				'required'    => true,
				'hidden'      => false,
				'class'       => array( 'form-row-last' ),
				'priority'    => 20,
			),
			'state'     => array(
				'label'    => 'المحافظة',
				'required' => true,
				'hidden'   => false,
				'class'    => array( 'form-row-first' ),
				'priority' => 30,
			),
			'city'      => array(
				'label'       => 'المدينة / المركز / المنطقة',
				'placeholder' => 'مثال: الأقصر - شارع التلفزيون',
				'required'    => true,
				'hidden'      => false,
				'class'       => array( 'form-row-last' ),
				'priority'    => 40,
			),
			'address_1' => array(
				'label'       => 'العنوان بالتفصيل',
				'placeholder' => 'الشارع، رقم العقار، الدور، الشقة',
				'required'    => true,
				'hidden'      => false,
				'class'       => array( 'form-row-wide' ),
				'priority'    => 50,
			),
			'postcode'  => array(
				'required' => false,
				'hidden'   => true,
				'priority' => 90,
			),
		);
		return $locale;
	}

	public static function arabic_privacy_policy_text( string $text, string $type ): string {
		return 'سيتم استخدام بياناتك الشخصية لمعالجة طلبك وتأكيد الشحن والتوصيل في متجر سنتر أبو نخرة وفقاً لـ [privacy_policy].';
	}

	public static function customize_checkout_fields( array $fields ): array {
		// Simplify billing form to single full-name + Egyptian delivery details (no duplicate "(اختياري)").
		if ( isset( $fields['billing']['billing_first_name'] ) ) {
			$fields['billing']['billing_first_name']['label']       = 'الاسم بالكامل';
			$fields['billing']['billing_first_name']['placeholder'] = 'الاسم الثلاثي أو الكامل';
			$fields['billing']['billing_first_name']['required']    = true;
			$fields['billing']['billing_first_name']['class']       = array( 'form-row-first' );
			$fields['billing']['billing_first_name']['priority']    = 10;
		}
		unset( $fields['billing']['billing_last_name'] );
		unset( $fields['billing']['billing_company'] );
		unset( $fields['billing']['billing_address_2'] );
		unset( $fields['billing']['billing_postcode'] );

		if ( isset( $fields['billing']['billing_phone'] ) ) {
			$fields['billing']['billing_phone']['label']       = 'رقم الموبايل';
			$fields['billing']['billing_phone']['placeholder'] = '01XXXXXXXXX';
			$fields['billing']['billing_phone']['required']    = true;
			$fields['billing']['billing_phone']['class']       = array( 'form-row-last' );
			$fields['billing']['billing_phone']['priority']    = 20;
		}

		$fields['billing']['billing_whatsapp'] = array(
			'type'        => 'tel',
			'label'       => 'رقم الواتساب',
			'placeholder' => '01XXXXXXXXX — أو نفس الموبايل',
			'required'    => false,
			'class'       => array( 'form-row-first' ),
			'priority'    => 25,
		);

		if ( isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['billing_email']['label']       = 'البريد الإلكتروني';
			$fields['billing']['billing_email']['placeholder'] = 'example@mail.com';
			$fields['billing']['billing_email']['required']    = false;
			$fields['billing']['billing_email']['class']       = array( 'form-row-last' );
			$fields['billing']['billing_email']['priority']    = 28;
		}

		if ( isset( $fields['billing']['billing_country'] ) ) {
			$fields['billing']['billing_country']['default']  = 'EG';
			$fields['billing']['billing_country']['class']    = array( 'form-row-wide', 'an-hidden-country' );
			$fields['billing']['billing_country']['priority'] = 5;
		}

		if ( isset( $fields['billing']['billing_state'] ) ) {
			$fields['billing']['billing_state']['label']    = 'المحافظة';
			$fields['billing']['billing_state']['required'] = true;
			$fields['billing']['billing_state']['class']    = array( 'form-row-first' );
			$fields['billing']['billing_state']['priority'] = 30;
		}

		if ( isset( $fields['billing']['billing_city'] ) ) {
			$fields['billing']['billing_city']['label']       = 'المدينة / المركز / المنطقة';
			$fields['billing']['billing_city']['placeholder'] = 'مثال: الأقصر - شارع التلفزيون';
			$fields['billing']['billing_city']['required']    = true;
			$fields['billing']['billing_city']['class']       = array( 'form-row-last' );
			$fields['billing']['billing_city']['priority']    = 40;
		}

		if ( isset( $fields['billing']['billing_address_1'] ) ) {
			$fields['billing']['billing_address_1']['label']       = 'العنوان بالتفصيل';
			$fields['billing']['billing_address_1']['placeholder'] = 'الشارع، رقم العقار، الدور، الشقة';
			$fields['billing']['billing_address_1']['required']    = true;
			$fields['billing']['billing_address_1']['class']       = array( 'form-row-wide' );
			$fields['billing']['billing_address_1']['priority']    = 50;
		}

		$fields['billing']['billing_landmark'] = array(
			'type'        => 'text',
			'label'       => 'علامة مميزة للعنوان',
			'placeholder' => 'مثال: بجوار بنك مصر الإسلامي',
			'required'    => false,
			'class'       => array( 'form-row-wide' ),
			'priority'    => 60,
		);

		if ( isset( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments']['label']       = 'ملاحظات الطلب';
			$fields['order']['order_comments']['placeholder'] = 'أوقات التوصيل المفضلة أو أي تعليمات إضافية';
		}

		return $fields;
	}

	public static function validate_checkout_fields(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies checkout nonce before this hook.
		$phone = isset( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : '';
		if ( ! Abou_Nakhra_Store_Settings::is_valid_eg_phone( $phone ) ) {
			wc_add_notice( 'يرجى إدخال رقم موبايل مصري صحيح (مثال: 010XXXXXXXX).', 'error' );
		}

		$wa = isset( $_POST['billing_whatsapp'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['billing_whatsapp'] ) ) ) : '';
		if ( '' !== $wa && ! Abou_Nakhra_Store_Settings::is_valid_eg_phone( $wa ) ) {
			wc_add_notice( 'يرجى إدخال رقم واتساب مصري صحيح أو تركه فارغاً لاستخدام رقم الموبايل.', 'error' );
		}
		// phpcs:enable
	}

	public static function save_checkout_meta( WC_Order $order, array $data ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies checkout nonce.
		$phone    = sanitize_text_field( wp_unslash( $_POST['billing_phone'] ?? $order->get_billing_phone() ) );
		$whatsapp = trim( sanitize_text_field( wp_unslash( $_POST['billing_whatsapp'] ?? '' ) ) );
		if ( '' === $whatsapp ) {
			$whatsapp = $phone;
		}
		$landmark = sanitize_text_field( wp_unslash( $_POST['billing_landmark'] ?? '' ) );

		$norm_phone = Abou_Nakhra_Store_Settings::normalize_eg_phone( $phone );
		$norm_wa    = Abou_Nakhra_Store_Settings::normalize_eg_phone( $whatsapp );

		$order->update_meta_data( '_billing_whatsapp', '' !== $norm_wa ? $norm_wa : $whatsapp );
		$order->update_meta_data( '_billing_landmark', $landmark );
		$order->update_meta_data( '_an_order_channel', 'website' );
		if ( '' !== $norm_phone ) {
			$order->set_billing_phone( $norm_phone );
		}
		// Fall back to deterministic guest reference email if email was left blank.
		if ( '' === trim( (string) $order->get_billing_email() ) ) {
			$order->set_billing_email( 'customer+' . time() . '@abou-nakhra.local' );
		}
		// phpcs:enable
	}

	public static function render_admin_order_meta( WC_Order $order ): void {
		$wa       = $order->get_meta( '_billing_whatsapp', true );
		$landmark = $order->get_meta( '_billing_landmark', true );
		$channel  = $order->get_meta( '_an_order_channel', true ) ?: 'website';
		$txn_id   = $order->get_meta( '_an_paymob_txn_id', true );

		echo '<div class="an-order-meta-box" style="margin-top:12px;padding:10px 12px;background:#f8f5f0;border:1px solid #e6e0d6;border-radius:8px;">';
		echo '<p><strong>قناة الطلب:</strong> ' . esc_html( 'whatsapp' === $channel ? 'واتساب' : 'الموقع الإلكتروني' ) . '</p>';
		if ( $wa ) {
			echo '<p><strong>رقم الواتساب:</strong> <span dir="ltr">' . esc_html( $wa ) . '</span></p>';
		}
		if ( $landmark ) {
			echo '<p><strong>علامة مميزة:</strong> ' . esc_html( $landmark ) . '</p>';
		}
		if ( $txn_id ) {
			echo '<p><strong>رقم معاملة الدفع:</strong> <code>' . esc_html( $txn_id ) . '</code></p>';
		}
		$invoice_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=an_print_invoice&order_id=' . $order->get_id() ),
			'an_print_invoice_' . $order->get_id()
		);
		echo '<p><a href="' . esc_url( $invoice_url ) . '" target="_blank" class="button button-secondary">طباعة الفاتورة</a></p>';
		echo '</div>';
	}

	public static function handle_print_invoice(): void {
		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		if ( ! $order_id || ! check_admin_referer( 'an_print_invoice_' . $order_id ) ) {
			wp_die( 'طلب غير صالح.', 403 );
		}
		if ( ! current_user_can( 'abou_manage_orders' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'ليست لديك صلاحية عرض الفاتورة.', 403 );
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			wp_die( 'الطلب غير موجود.', 404 );
		}

		$settings   = Abou_Nakhra_Store_Settings::get_all();
		$govs       = self::egypt_governorates();
		$state_code = $order->get_billing_state();
		$gov_name   = $govs[ $state_code ] ?? $state_code;
		$wa         = $order->get_meta( '_billing_whatsapp', true );
		$landmark   = $order->get_meta( '_billing_landmark', true );

		header( 'Content-Type: text/html; charset=utf-8' );
		?>
		<!DOCTYPE html>
		<html lang="ar" dir="rtl">
		<head>
			<meta charset="utf-8">
			<title>فاتورة طلب #<?php echo esc_html( $order->get_order_number() ); ?> — <?php echo esc_html( $settings['store_name_ar'] ); ?></title>
			<style>
				body{font-family:Tahoma,Arial,sans-serif;background:#f8f5f0;color:#0d1b2e;margin:0;padding:24px;}
				.sheet{max-width:820px;margin:0 auto;background:#fff;border:1px solid #e6e0d6;border-radius:16px;padding:28px;}
				.head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #053566;padding-bottom:16px;margin-bottom:20px;}
				.brand h1{margin:0 0 6px;color:#053566;font-size:22px;}
				.brand p{margin:2px 0;font-size:13px;color:#47546a;}
				.meta{text-align:left;font-size:13px;}
				.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;}
				.box{background:#f8f5f0;border:1px solid #e6e0d6;border-radius:10px;padding:14px;font-size:13px;line-height:1.8;}
				.box h2{margin:0 0 8px;font-size:14px;color:#053566;}
				table{width:100%;border-collapse:collapse;margin-bottom:18px;}
				th,td{border:1px solid #e6e0d6;padding:10px 12px;text-align:right;font-size:13px;}
				th{background:#053566;color:#fff;}
				.totals{width:320px;margin-right:auto;border:1px solid #e6e0d6;border-radius:10px;padding:12px 16px;background:#f8f5f0;}
				.totals div{display:flex;justify-content:space-between;padding:5px 0;font-size:14px;}
				.totals .grand{border-top:1px dashed #d6cfc3;margin-top:6px;padding-top:8px;font-weight:700;color:#c40f13;font-size:16px;}
				.print-bar{text-align:center;margin-bottom:14px;}
				.print-btn{background:#053566;color:#fff;border:0;border-radius:999px;padding:10px 24px;cursor:pointer;font-weight:700;}
				@media print{.print-bar{display:none;}body{background:#fff;padding:0;}.sheet{border:0;}}
			</style>
		</head>
		<body>
			<div class="print-bar">
				<button type="button" class="print-btn" onclick="window.print()">طباعة الفاتورة</button>
			</div>
			<div class="sheet">
				<div class="head">
					<div class="brand">
						<h1><?php echo esc_html( $settings['store_name_ar'] ); ?></h1>
						<p><?php echo esc_html( $settings['address_ar'] ); ?></p>
						<p>واتساب: <span dir="ltr"><?php echo esc_html( implode( ' / ', (array) $settings['whatsapp_numbers'] ) ); ?></span></p>
					</div>
					<div class="meta">
						<div><strong>رقم الطلب:</strong> #<?php echo esc_html( $order->get_order_number() ); ?></div>
						<div><strong>التاريخ:</strong> <?php echo esc_html( $order->get_date_created() ? $order->get_date_created()->date_i18n( 'Y-m-d H:i' ) : '' ); ?></div>
						<div><strong>الحالة:</strong> <?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></div>
					</div>
				</div>
				<div class="grid">
					<div class="box">
						<h2>بيانات العميل</h2>
						<div><strong>الاسم:</strong> <?php echo esc_html( trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ); ?></div>
						<div><strong>الموبايل:</strong> <span dir="ltr"><?php echo esc_html( $order->get_billing_phone() ); ?></span></div>
						<?php if ( $wa ) : ?>
							<div><strong>واتساب:</strong> <span dir="ltr"><?php echo esc_html( $wa ); ?></span></div>
						<?php endif; ?>
					</div>
					<div class="box">
						<h2>بيانات التوصيل والدفع</h2>
						<div><strong>المحافظة / المدينة:</strong> <?php echo esc_html( $gov_name . ' — ' . $order->get_billing_city() ); ?></div>
						<div><strong>العنوان:</strong> <?php echo esc_html( $order->get_billing_address_1() ); ?></div>
						<?php if ( $landmark ) : ?>
							<div><strong>علامة مميزة:</strong> <?php echo esc_html( $landmark ); ?></div>
						<?php endif; ?>
						<div><strong>طريقة الدفع:</strong> <?php echo esc_html( $order->get_payment_method_title() ?: 'الدفع عند الاستلام' ); ?></div>
					</div>
				</div>
				<table>
					<thead>
						<tr>
							<th>المنتج</th>
							<th>SKU</th>
							<th>الكمية</th>
							<th>سعر الوحدة</th>
							<th>الإجمالي</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $order->get_items() as $item ) : ?>
							<?php
							if ( ! $item instanceof WC_Order_Item_Product ) {
								continue;
							}
							$prod = $item->get_product();
							$qty  = max( 1, (int) $item->get_quantity() );
							$unit = (float) $item->get_total() / $qty;
							?>
							<tr>
								<td><?php echo esc_html( $item->get_name() ); ?></td>
								<td><?php echo esc_html( $prod ? $prod->get_sku() : '—' ); ?></td>
								<td><?php echo esc_html( (string) $qty ); ?></td>
								<td><?php echo esc_html( Abou_Nakhra_Store_Settings::format_egp( $unit ) ); ?></td>
								<td><?php echo esc_html( Abou_Nakhra_Store_Settings::format_egp( (float) $item->get_total() ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<div class="totals">
					<div><span>الإجمالي الفرعي</span><span><?php echo esc_html( Abou_Nakhra_Store_Settings::format_egp( (float) $order->get_subtotal() ) ); ?></span></div>
					<div><span>الشحن (<?php echo esc_html( $order->get_shipping_method() ?: 'يُحدد' ); ?>)</span><span><?php echo esc_html( Abou_Nakhra_Store_Settings::format_egp( (float) $order->get_shipping_total() ) ); ?></span></div>
					<div class="grand"><span>الإجمالي النهائي</span><span><?php echo esc_html( Abou_Nakhra_Store_Settings::format_egp( (float) $order->get_total() ) ); ?></span></div>
				</div>
			</div>
		</body>
		</html>
		<?php
		exit;
	}

	public static function render_order_tracking_shortcode(): string {
		$order_num = '';
		$phone     = '';
		$result    = null;
		$error     = '';

		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['an_track_nonce'] ) ) {
			if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['an_track_nonce'] ) ), 'an_track_order' ) ) {
				$order_num = ltrim( sanitize_text_field( wp_unslash( $_POST['order_number'] ?? '' ) ), '#' );
				$phone     = sanitize_text_field( wp_unslash( $_POST['order_phone'] ?? '' ) );

				$order_id = absint( $order_num );
				$order    = $order_id ? wc_get_order( $order_id ) : null;
				if ( $order instanceof WC_Order ) {
					$saved_phone = Abou_Nakhra_Store_Settings::normalize_eg_phone( (string) $order->get_billing_phone() );
					$input_phone = Abou_Nakhra_Store_Settings::normalize_eg_phone( $phone );
					if ( '' !== $input_phone && ( $saved_phone === $input_phone || trim( (string) $order->get_billing_phone() ) === trim( $phone ) ) ) {
						$result = $order;
					} else {
						$error = 'رقم الهاتف غير مطابق لرقم الطلب.';
					}
				} else {
					$error = 'لم يتم العثور على طلب بهذا الرقم.';
				}
			} else {
				$error = 'انتهت صلاحية الجلسة، يرجى إعادة المحاولة.';
			}
		}

		ob_start();
		?>
		<div class="card">
			<h2 class="card__title">تتبع حالة طلبك</h2>
			<form method="post" class="form-grid">
				<?php wp_nonce_field( 'an_track_order', 'an_track_nonce' ); ?>
				<div class="field">
					<label class="field__label" for="an-track-id">رقم الطلب</label>
					<input class="field__control" type="text" id="an-track-id" name="order_number" value="<?php echo esc_attr( $order_num ); ?>" placeholder="مثال: 1024" required>
				</div>
				<div class="field">
					<label class="field__label" for="an-track-phone">رقم الموبايل المسجل</label>
					<input class="field__control" type="tel" id="an-track-phone" name="order_phone" value="<?php echo esc_attr( $phone ); ?>" placeholder="01XXXXXXXXX" required autocomplete="tel">
				</div>
				<div class="form-grid__full">
					<button type="submit" class="btn btn--primary">عرض حالة الطلب</button>
				</div>
			</form>

			<?php if ( $error ) : ?>
				<div class="demo-banner" role="alert"><?php echo esc_html( $error ); ?></div>
			<?php endif; ?>

			<?php if ( $result instanceof WC_Order ) : ?>
				<div class="pdp__buy" style="margin-top:20px;">
					<div><strong>رقم الطلب:</strong> #<?php echo esc_html( $result->get_order_number() ); ?></div>
					<div><strong>الحالة الحالية:</strong> <span class="badge badge--best"><?php echo esc_html( wc_get_order_status_name( $result->get_status() ) ); ?></span></div>
					<div><strong>الإجمالي:</strong> <?php echo esc_html( Abou_Nakhra_Store_Settings::format_egp( (float) $result->get_total() ) ); ?></div>
					<div><strong>تاريخ الطلب:</strong> <?php echo esc_html( $result->get_date_created() ? $result->get_date_created()->date_i18n( 'Y-m-d H:i' ) : '' ); ?></div>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
