<?php
/**
 * Abou Nakhra Store Theme Functions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ABOU_NAKHRA_THEME_VERSION', '1.0.0' );
define( 'ABOU_NAKHRA_THEME_DIR', get_template_directory() );
define( 'ABOU_NAKHRA_THEME_URI', get_template_directory_uri() );

require_once ABOU_NAKHRA_THEME_DIR . '/inc/template-tags.php';

add_action( 'after_setup_theme', static function () {
	load_theme_textdomain( 'abou-nakhra', ABOU_NAKHRA_THEME_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 480,
			'single_image_width'    => 900,
			'product_grid'          => array(
				'default_rows'    => 4,
				'default_columns' => 4,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus(
		array(
			'primary' => 'القائمة الرئيسية',
			'footer'  => 'روابط الفوتر السريعة',
		)
	);
} );

// Enqueue self-hosted fonts, exact design system CSS, and deferred storefront JS.
add_action( 'wp_enqueue_scripts', static function () {
	$fonts_css = ABOU_NAKHRA_THEME_DIR . '/assets/css/fonts.css';
	$main_css  = ABOU_NAKHRA_THEME_DIR . '/assets/css/design-system.css';
	$main_js   = ABOU_NAKHRA_THEME_DIR . '/assets/js/storefront.js';

	wp_enqueue_style(
		'abou-nakhra-fonts',
		ABOU_NAKHRA_THEME_URI . '/assets/css/fonts.css',
		array(),
		file_exists( $fonts_css ) ? (string) filemtime( $fonts_css ) : ABOU_NAKHRA_THEME_VERSION
	);
	wp_enqueue_style(
		'abou-nakhra-design',
		ABOU_NAKHRA_THEME_URI . '/assets/css/design-system.css',
		array( 'abou-nakhra-fonts' ),
		file_exists( $main_css ) ? (string) filemtime( $main_css ) : ABOU_NAKHRA_THEME_VERSION
	);

	wp_enqueue_script(
		'abou-nakhra-storefront',
		ABOU_NAKHRA_THEME_URI . '/assets/js/storefront.js',
		array(),
		file_exists( $main_js ) ? (string) filemtime( $main_js ) : ABOU_NAKHRA_THEME_VERSION,
		true
	);

	$store_data = abou_nakhra_get_store_data();
	wp_localize_script(
		'abou-nakhra-storefront',
		'AbouNakhraConfig',
		array(
			'restUrl'      => esc_url_raw( rest_url( 'abou-nakhra/v1' ) ),
			'nonce'        => wp_create_nonce( 'wp_rest' ),
			'shopUrl'      => esc_url_raw( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' ) ),
			'cartUrl'      => esc_url_raw( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ) ),
			'checkoutUrl'  => esc_url_raw( function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' ) ),
			'whatsappNums' => $store_data['whatsapp_numbers'],
			'whatsappDef'  => $store_data['whatsapp_default'],
		)
	);
}, 30 );

// Remove non-essential WordPress emoji & embed overhead for 2000-product storefront speed.
add_action( 'init', static function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_generator' );
} );

/**
 * Build shared meta_query & post__in filters for WooCommerce shop/archive queries.
 */
function abou_nakhra_catalog_filter_args( string $price_band, bool $on_sale, bool $in_stock, array $existing_meta = array() ): array {
	$meta_query = $existing_meta;
	if ( '' !== $price_band ) {
		if ( 'under_100' === $price_band ) {
			$meta_query[] = array( 'key' => '_price', 'value' => 100, 'compare' => '<', 'type' => 'NUMERIC' );
		} elseif ( '100_500' === $price_band ) {
			$meta_query[] = array( 'key' => '_price', 'value' => array( 100, 500 ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' );
		} elseif ( '500_2000' === $price_band ) {
			$meta_query[] = array( 'key' => '_price', 'value' => array( 500, 2000 ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' );
		} elseif ( 'over_2000' === $price_band ) {
			$meta_query[] = array( 'key' => '_price', 'value' => 2000, 'compare' => '>', 'type' => 'NUMERIC' );
		}
	}

	if ( $in_stock ) {
		$meta_query[] = array( 'key' => '_stock_status', 'value' => 'instock' );
	}

	$out = array( 'meta_query' => $meta_query );
	if ( $on_sale && function_exists( 'wc_get_product_ids_on_sale' ) ) {
		$sale_ids        = wc_get_product_ids_on_sale();
		$out['post__in'] = ! empty( $sale_ids ) ? $sale_ids : array( 0 );
	}
	return $out;
}

// Catalog query filtering: price ranges, on_sale, search, sorting.
add_action( 'woocommerce_product_query', static function ( WP_Query $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$price_band = isset( $_GET['price_band'] ) ? sanitize_key( wp_unslash( $_GET['price_band'] ) ) : '';
	$on_sale    = ! empty( $_GET['on_sale'] );
	$in_stock   = ! empty( $_GET['in_stock'] );

	$filters = abou_nakhra_catalog_filter_args( $price_band, $on_sale, $in_stock, (array) $query->get( 'meta_query' ) );
	if ( ! empty( $filters['meta_query'] ) ) {
		$query->set( 'meta_query', $filters['meta_query'] );
	}
	if ( isset( $filters['post__in'] ) ) {
		$query->set( 'post__in', $filters['post__in'] );
	}

	// Optimize shop grid pagination (16 per page for crisp 4x4 grid & fast queries on 2000 products).
	$query->set( 'posts_per_page', 16 );
	// phpcs:enable
} );

// Display Arabic currency label ج.م across storefront WooCommerce tables while preserving EGP ISO code.
add_filter( 'woocommerce_currency_symbol', static function ( string $symbol, string $currency ): string {
	if ( ! is_admin() && 'EGP' === $currency ) {
		return 'ج.م';
	}
	return $symbol;
}, 20, 2 );

// Guarantee RTL HTML attributes & body class across every storefront page, user profile, and environment.
add_filter( 'language_attributes', static function ( string $output ): string {
	if ( is_admin() ) {
		return $output;
	}
	if ( preg_match( '/\bdir=["\'][^"\']*["\']/i', $output ) ) {
		$output = (string) preg_replace( '/\bdir=["\'][^"\']*["\']/i', 'dir="rtl"', $output );
	} else {
		$output = 'dir="rtl" ' . $output;
	}
	return $output;
}, 99 );

add_filter( 'body_class', static function ( array $classes ): array {
	if ( ! is_admin() && ! in_array( 'rtl', $classes, true ) ) {
		$classes[] = 'rtl';
	}
	return $classes;
}, 99 );

// Security headers on frontend HTML responses.
add_action( 'send_headers', static function () {
	if ( headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
} );

// Guarantee /shop and /shop/ render WooCommerce product catalog even if WP resolved as page or 404.
add_filter( 'template_include', static function ( string $template ): string {
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$req_path     = trim( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
	$is_shop_path = ( 'shop' === $req_path || 1 === preg_match( '#^shop/page/\d+$#', $req_path ) );
	if ( function_exists( 'is_shop' ) && ! is_shop() && ( is_page( 'shop' ) || $is_shop_path ) ) {
		$custom = ABOU_NAKHRA_THEME_DIR . '/woocommerce/archive-product.php';
		if ( file_exists( $custom ) ) {
			global $wp_query;
			if ( $wp_query instanceof WP_Query ) {
				status_header( 200 );
				$wp_query->is_404               = false;
				$wp_query->is_archive           = true;
				$wp_query->is_post_type_archive = true;
			}
			return $custom;
		}
	}
	return $template;
}, 99 );
