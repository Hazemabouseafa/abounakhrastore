<?php
/**
 * Secure REST API Endpoints for Storefront & Admin Operations.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_REST_API {

	public const NAMESPACE = 'abou-nakhra/v1';

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'handle_search' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/cart',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'handle_get_cart' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/cart/add',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_add_to_cart' ),
				'permission_callback' => array( __CLASS__, 'verify_rest_nonce' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/cart/update',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_update_cart' ),
				'permission_callback' => array( __CLASS__, 'verify_rest_nonce' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/whatsapp/order',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_whatsapp_order' ),
				'permission_callback' => array( __CLASS__, 'verify_rest_nonce' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/wishlist/toggle',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_wishlist_toggle' ),
				'permission_callback' => array( __CLASS__, 'verify_rest_nonce' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/paymob/webhook',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_paymob_webhook' ),
				'permission_callback' => '__return_true', // HMAC-SHA512 verified inside callback.
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/stock-adjust',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_admin_stock_adjust' ),
				'permission_callback' => static fn() => Abou_Nakhra_Roles::can_manage_stock() || current_user_can( 'manage_woocommerce' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/import-batch',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_admin_import_batch' ),
				'permission_callback' => static fn() => Abou_Nakhra_Roles::can_import_export() || current_user_can( 'manage_woocommerce' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/fetch-product-url',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_admin_fetch_product_url' ),
				'permission_callback' => static fn() => Abou_Nakhra_Roles::can_create_products() || current_user_can( 'manage_woocommerce' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/fetch-amazon-product',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_admin_fetch_amazon_product' ),
				'permission_callback' => static fn() => Abou_Nakhra_Roles::can_create_products() || current_user_can( 'manage_woocommerce' ),
			)
		);
	}

	public static function verify_rest_nonce( WP_REST_Request $request ): bool {
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! $nonce ) {
			$nonce = $request->get_param( '_wpnonce' );
		}
		return (bool) wp_verify_nonce( (string) $nonce, 'wp_rest' );
	}

	private static function ensure_wc_session(): void {
		if ( function_exists( 'wc_load_cart' ) && null === WC()->cart ) {
			wc_load_cart();
		}
	}

	public static function handle_search( WP_REST_Request $request ): WP_REST_Response {
		$q   = sanitize_text_field( (string) $request->get_param( 'q' ) );
		$cat = sanitize_text_field( (string) $request->get_param( 'category' ) );

		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 8,
			's'              => $q,
		);
		if ( '' !== $cat ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'slug',
					'terms'    => $cat,
				),
			);
		}

		$query = new WP_Query( $args );
		$items = array();

		foreach ( $query->posts as $post ) {
			$prod = wc_get_product( $post->ID );
			if ( ! $prod ) {
				continue;
			}
			$img = $prod->get_image_id()
				? wp_get_attachment_image_url( $prod->get_image_id(), 'woocommerce_thumbnail' )
				: wc_placeholder_img_src( 'woocommerce_thumbnail' );

			$items[] = array(
				'id'         => $prod->get_id(),
				'name'       => $prod->get_name(),
				'url'        => $prod->get_permalink(),
				'price'      => (float) $prod->get_price(),
				'price_html' => Abou_Nakhra_Store_Settings::format_egp( (float) $prod->get_price() ),
				'image'      => $img,
				'in_stock'   => $prod->is_in_stock(),
			);
		}

		return new WP_REST_Response(
			array(
				'ok'    => true,
				'items' => $items,
				'total' => (int) $query->found_posts,
			),
			200
		);
	}

	public static function cart_payload(): array {
		self::ensure_wc_session();
		$cart  = WC()->cart;
		$items = array();

		if ( $cart ) {
			$cart->calculate_totals();
			foreach ( $cart->get_cart() as $key => $item ) {
				$prod = $item['data'] ?? null;
				if ( ! $prod instanceof WC_Product ) {
					continue;
				}
				$img = $prod->get_image_id()
					? wp_get_attachment_image_url( $prod->get_image_id(), 'woocommerce_thumbnail' )
					: wc_placeholder_img_src( 'woocommerce_thumbnail' );

				$items[] = array(
					'key'        => $key,
					'product_id' => (int) $item['product_id'],
					'var_id'     => (int) ( $item['variation_id'] ?? 0 ),
					'name'       => $prod->get_name(),
					'url'        => $prod->get_permalink(),
					'image'      => $img,
					'qty'        => (int) $item['quantity'],
					'unit_price' => Abou_Nakhra_Store_Settings::format_egp( (float) $prod->get_price() ),
					'line_total' => Abou_Nakhra_Store_Settings::format_egp( (float) ( $item['line_total'] ?? 0 ) ),
				);
			}
		}

		$subtotal = $cart ? (float) $cart->get_subtotal() : 0.0;

		return array(
			'ok'            => true,
			'count'         => $cart ? (int) $cart->get_cart_contents_count() : 0,
			'subtotal'      => $subtotal,
			'subtotal_html' => Abou_Nakhra_Store_Settings::format_egp( $subtotal ),
			'items'         => $items,
			'cart_url'      => wc_get_cart_url(),
			'checkout_url'  => wc_get_checkout_url(),
		);
	}

	public static function handle_get_cart(): WP_REST_Response {
		return new WP_REST_Response( self::cart_payload(), 200 );
	}

	public static function handle_add_to_cart( WP_REST_Request $request ): WP_REST_Response {
		self::ensure_wc_session();
		$product_id   = absint( $request->get_param( 'product_id' ) );
		$variation_id = absint( $request->get_param( 'variation_id' ) );
		$qty          = max( 1, absint( $request->get_param( 'quantity' ) ?: 1 ) );
		$variation    = $request->get_param( 'variation' );
		$variation    = is_array( $variation ) ? array_map( 'sanitize_text_field', $variation ) : array();

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return new WP_REST_Response( array( 'ok' => false, 'error' => 'المنتج غير موجود.' ), 404 );
		}

		// Populate variation attributes when adding by variation_id alone, or default to first in-stock variation from card click.
		if ( $product->is_type( 'variable' ) ) {
			if ( $variation_id > 0 ) {
				$v = wc_get_product( $variation_id );
				if ( ! ( $v instanceof WC_Product_Variation ) || (int) $v->get_parent_id() !== $product_id ) {
					return new WP_REST_Response( array( 'ok' => false, 'error' => 'خيار المنتج المحدد غير صالح.' ), 400 );
				}
				if ( ! $v->is_in_stock() ) {
					return new WP_REST_Response( array( 'ok' => false, 'error' => 'نفد هذا الخيار حالياً من المخزون.' ), 400 );
				}
				if ( empty( $variation ) ) {
					$variation = $v->get_variation_attributes();
				}
			} else {
				foreach ( $product->get_children() as $child_id ) {
					$v = wc_get_product( $child_id );
					if ( $v instanceof WC_Product_Variation && $v->is_in_stock() ) {
						$variation_id = $child_id;
						$variation    = $v->get_variation_attributes();
						break;
					}
				}
				if ( 0 === $variation_id ) {
					return new WP_REST_Response( array( 'ok' => false, 'error' => 'نفد هذا المنتج بجميع خياراته حالياً.' ), 400 );
				}
			}
		}

		$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $qty, $variation_id );
		if ( ! $passed ) {
			$notices = wc_get_notices( 'error' );
			wc_clear_notices();
			$msg = ! empty( $notices ) ? wp_strip_all_tags( (string) ( $notices[0]['notice'] ?? '' ) ) : 'تعذر إضافة المنتج للسلة.';
			return new WP_REST_Response( array( 'ok' => false, 'error' => $msg ), 400 );
		}

		$cart_key = WC()->cart->add_to_cart( $product_id, $qty, $variation_id, $variation );
		if ( ! $cart_key ) {
			return new WP_REST_Response( array( 'ok' => false, 'error' => 'لم يتمكن النظام من إضافة المنتج للسلة.' ), 400 );
		}

		$payload          = self::cart_payload();
		$payload['added'] = array(
			'name'  => $product->get_name(),
			'image' => $product->get_image_id() ? wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' ) : wc_placeholder_img_src(),
		);
		return new WP_REST_Response( $payload, 200 );
	}

	public static function handle_update_cart( WP_REST_Request $request ): WP_REST_Response {
		self::ensure_wc_session();
		$action = sanitize_key( (string) $request->get_param( 'action' ) );
		if ( 'clear' === $action ) {
			WC()->cart->empty_cart();
			return new WP_REST_Response( self::cart_payload(), 200 );
		}

		$cart_key = sanitize_text_field( (string) $request->get_param( 'key' ) );
		$qty      = (int) $request->get_param( 'quantity' );
		if ( '' === $cart_key || ! isset( WC()->cart->get_cart()[ $cart_key ] ) ) {
			return new WP_REST_Response( array( 'ok' => false, 'error' => 'العنصر غير موجود في السلة.' ), 404 );
		}

		if ( $qty <= 0 ) {
			WC()->cart->remove_cart_item( $cart_key );
		} else {
			$item   = WC()->cart->get_cart()[ $cart_key ];
			$target = ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : (int) $item['product_id'];
			$prod   = wc_get_product( $target );
			if ( $prod && $prod->managing_stock() && ! $prod->backorders_allowed() ) {
				$avail = (int) $prod->get_stock_quantity();
				if ( $qty > $avail ) {
					return new WP_REST_Response( array( 'ok' => false, 'error' => sprintf( 'الكمية المتاحة %d قطعة فقط.', max( 0, $avail ) ) ), 400 );
				}
			}
			WC()->cart->set_quantity( $cart_key, $qty, true );
		}

		return new WP_REST_Response( self::cart_payload(), 200 );
	}

	public static function handle_whatsapp_order( WP_REST_Request $request ): WP_REST_Response {
		self::ensure_wc_session();
		$res = Abou_Nakhra_WhatsApp::create_order_from_cart( $request->get_params() );
		if ( empty( $res['ok'] ) ) {
			return new WP_REST_Response( $res, 400 );
		}
		return new WP_REST_Response( $res, 200 );
	}

	public static function handle_wishlist_toggle( WP_REST_Request $request ): WP_REST_Response {
		$product_id = absint( $request->get_param( 'product_id' ) );
		$res        = Abou_Nakhra_Wishlist::toggle( $product_id );
		return new WP_REST_Response( $res, ! empty( $res['ok'] ) ? 200 : 400 );
	}

	public static function handle_paymob_webhook( WP_REST_Request $request ): WP_REST_Response {
		$hmac    = sanitize_text_field( (string) $request->get_param( 'hmac' ) );
		$payload = $request->get_json_params();
		if ( ! is_array( $payload ) ) {
			$payload = $request->get_params();
		}
		$res = Abou_Nakhra_Payment_Paymob::process_webhook( $payload, $hmac );
		return new WP_REST_Response( $res, ! empty( $res['ok'] ) ? 200 : (int) ( $res['code'] ?? 400 ) );
	}

	public static function handle_admin_stock_adjust( WP_REST_Request $request ): WP_REST_Response {
		$product_id = absint( $request->get_param( 'product_id' ) );
		$new_qty    = (int) $request->get_param( 'new_qty' );
		$reason     = sanitize_text_field( (string) ( $request->get_param( 'reason' ) ?: 'تعديل يدوي من لوحة التحكم' ) );
		$note       = sanitize_textarea_field( (string) ( $request->get_param( 'note' ) ?: '' ) );

		$res = Abou_Nakhra_Inventory::adjust_stock( $product_id, $new_qty, $reason, $note, 'manual_adjustment' );
		return new WP_REST_Response( $res, ! empty( $res['ok'] ) ? 200 : 400 );
	}

	public static function handle_admin_import_batch( WP_REST_Request $request ): WP_REST_Response {
		$job_key    = sanitize_text_field( (string) $request->get_param( 'job_key' ) );
		$batch_size = max( 5, min( 100, absint( $request->get_param( 'batch_size' ) ?: 25 ) ) );
		$res        = Abou_Nakhra_CSV_Import_Export::process_batch( $job_key, $batch_size );
		return new WP_REST_Response( $res, ! empty( $res['ok'] ) ? 200 : 400 );
	}

	public static function handle_admin_fetch_product_url( WP_REST_Request $request ): WP_REST_Response {
		$url = trim( (string) $request->get_param( 'url' ) );
		$res = Abou_Nakhra_URL_Product_Importer::fetch_and_parse( $url );
		return new WP_REST_Response( $res, ! empty( $res['ok'] ) ? 200 : 400 );
	}

	public static function handle_admin_fetch_amazon_product( WP_REST_Request $request ): WP_REST_Response {
		$url_or_asin = trim( (string) $request->get_param( 'url_or_asin' ) );
		$marketplace = sanitize_text_field( (string) ( $request->get_param( 'marketplace' ) ?: 'amazon.eg' ) );
		$raw_html    = (string) ( $request->get_param( 'raw_html' ) ?: '' );
		$res         = Abou_Nakhra_URL_Product_Importer::fetch_amazon_product( $url_or_asin, $marketplace, $raw_html );
		return new WP_REST_Response( $res, ! empty( $res['ok'] ) ? 200 : 400 );
	}
}
