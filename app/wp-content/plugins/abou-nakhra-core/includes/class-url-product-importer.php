<?php
/**
 * Product URL Importer for سنتر أبو نخرة.
 * Fetches & parses structured product metadata (Shopify JSON, JSON-LD, OpenGraph, DOM)
 * with strict SSRF & image MIME validation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_URL_Product_Importer {

	/**
	 * Validate URL is public http/https and does not target loopback, private, link-local, or cloud metadata IPs.
	 */
	public static function validate_public_url( string $raw_url ): array {
		$url = trim( $raw_url );
		if ( '' === $url ) {
			return array( 'ok' => false, 'error' => 'يرجى إدخال رابط المنتج أولاً.' );
		}

		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return array( 'ok' => false, 'error' => 'صيغة الرابط غير صحيحة.' );
		}

		$scheme = strtolower( (string) $parts['scheme'] );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return array( 'ok' => false, 'error' => 'يُسمح فقط بروابط http أو https.' );
		}

		$host = strtolower( trim( (string) $parts['host'], '[]' ) );
		if ( 'localhost' === $host || str_ends_with( $host, '.local' ) || str_ends_with( $host, '.internal' ) ) {
			return array( 'ok' => false, 'error' => 'غير مسموح باستيراد روابط الشبكة المحلية.' );
		}

		// Check raw IP host or DNS-resolved IPs against private & reserved ranges (SSRF protection).
		$ips = array();
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			$ips[] = $host;
		} else {
			$resolved = gethostbynamel( $host );
			if ( is_array( $resolved ) && ! empty( $resolved ) ) {
				$ips = $resolved;
			} elseif ( function_exists( 'dns_get_record' ) ) {
				$aaaa = @dns_get_record( $host, DNS_AAAA ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				if ( is_array( $aaaa ) ) {
					foreach ( $aaaa as $rec ) {
						if ( ! empty( $rec['ipv6'] ) ) {
							$ips[] = $rec['ipv6'];
						}
					}
				}
			}
		}

		if ( empty( $ips ) ) {
			return array( 'ok' => false, 'error' => 'تعذر الوصول إلى هذا النطاق أو اسم الموقع غير صحيح.' );
		}

		foreach ( $ips as $ip ) {
			if ( false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return array( 'ok' => false, 'error' => 'غير مسموح بالوصول إلى عناوين الشبكة الداخلية أو المحجوزة.' );
			}
		}

		if ( ! wp_http_validate_url( $url ) ) {
			return array( 'ok' => false, 'error' => 'تعذر التحقق من أمان الرابط المدخل.' );
		}

		return array( 'ok' => true, 'url' => $url );
	}

	/**
	 * Fetch remote product URL safely and extract structured fields.
	 */
	public static function fetch_and_parse( string $raw_url ): array {
		$check = self::validate_public_url( $raw_url );
		if ( empty( $check['ok'] ) ) {
			return $check;
		}
		$url = (string) $check['url'];

		// Fast path for Shopify product URLs: /products/<handle>.json
		$parts = wp_parse_url( $url );
		$path  = (string) ( $parts['path'] ?? '' );
		if ( preg_match( '#/products/([^/?#]+?)/?$#i', $path ) ) {
			$shopify_url = $parts['scheme'] . '://' . $parts['host'] . ( ! empty( $parts['port'] ) ? ':' . $parts['port'] : '' ) . rtrim( $path, '/' ) . '.json';
			$sh_check    = self::validate_public_url( $shopify_url );
			if ( ! empty( $sh_check['ok'] ) ) {
				$sh_resp = wp_safe_remote_get(
					$shopify_url,
					array(
						'timeout'             => 3,
						'redirection'         => 2,
						'limit_response_size' => 1024 * 1024,
						'reject_unsafe_urls'  => true,
						'headers'             => array( 'Accept' => 'application/json' ),
					)
				);
				if ( ! is_wp_error( $sh_resp ) && 200 === (int) wp_remote_retrieve_response_code( $sh_resp ) ) {
					$decoded = json_decode( (string) wp_remote_retrieve_body( $sh_resp ), true );
					if ( is_array( $decoded ) && ! empty( $decoded['product']['title'] ) ) {
						return self::normalize_shopify_payload( $decoded['product'], $url );
					}
				}
			}
		}

		$resp = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 15,
				'redirection'         => 3,
				'limit_response_size' => 2 * 1024 * 1024,
				'reject_unsafe_urls'  => true,
				'headers'             => array(
					'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
					'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
					'Accept-Language' => 'ar-EG,ar;q=0.9,en-US;q=0.8,en;q=0.7',
				),
			)
		);

		if ( is_wp_error( $resp ) ) {
			return array( 'ok' => false, 'error' => 'تعذر الاتصال بالرابط: ' . $resp->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $resp );
		if ( $code < 200 || $code >= 300 ) {
			return array(
				'ok'    => false,
				'error' => sprintf( 'الموقع المصدر أعاد رمز خطأ (%d) أو يمنع الجلب التلقائي. يمكنك إدخال البيانات يدوياً.', $code ),
			);
		}

		$body = (string) wp_remote_retrieve_body( $resp );
		if ( '' === trim( $body ) ) {
			return array( 'ok' => false, 'error' => 'استجاب الرابط بمحتوى فارغ.' );
		}

		return self::parse_html( $body, $url );
	}

	private static function normalize_shopify_payload( array $p, string $source_url ): array {
		$variant  = ! empty( $p['variants'][0] ) && is_array( $p['variants'][0] ) ? $p['variants'][0] : array();
		$cur      = self::parse_price_number( (string) ( $variant['price'] ?? '' ) );
		$compare  = self::parse_price_number( (string) ( $variant['compare_at_price'] ?? '' ) );
		$prices   = self::resolve_price_pair( $cur, $compare );
		$imgs     = array();
		foreach ( (array) ( $p['images'] ?? array() ) as $im ) {
			if ( ! empty( $im['src'] ) ) {
				$imgs[] = self::absolutize_url( (string) $im['src'], $source_url );
			}
		}
		$desc_html  = wp_kses_post( (string) ( $p['body_html'] ?? '' ) );
		$short_desc = wp_trim_words( wp_strip_all_tags( $desc_html ), 32, '...' );

		return array(
			'ok'                => true,
			'source_url'        => $source_url,
			'name'              => sanitize_text_field( (string) ( $p['title'] ?? '' ) ),
			'regular_price'     => $prices['regular'],
			'sale_price'        => $prices['sale'],
			'sku'               => sanitize_text_field( (string) ( $variant['sku'] ?? '' ) ),
			'brand'             => sanitize_text_field( (string) ( $p['vendor'] ?? '' ) ),
			'short_description' => $short_desc,
			'description'       => $desc_html,
			'images'            => array_values( array_slice( array_unique( array_filter( $imgs ) ), 0, 10 ) ),
		);
	}

	/**
	 * Parse product metadata from HTML (JSON-LD Product -> OpenGraph/Meta -> DOM fallbacks).
	 */
	public static function parse_html( string $html, string $source_url = '' ): array {
		$name        = '';
		$desc        = '';
		$short_desc  = '';
		$sku         = '';
		$brand       = '';
		$cur_price   = 0.0;
		$orig_price  = 0.0;
		$raw_images  = array();

		$prev = libxml_use_internal_errors( true );
		$dom  = new DOMDocument();
		$safe = '<?xml encoding="utf-8" ?>' . $html;
		@$dom->loadHTML( $safe, LIBXML_NOWARNING | LIBXML_NOERROR ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		$xpath = new DOMXPath( $dom );

		// 1. JSON-LD extraction
		$ld_nodes = $xpath->query( '//script[@type="application/ld+json"]' );
		if ( $ld_nodes ) {
			foreach ( $ld_nodes as $node ) {
				$json = json_decode( trim( (string) $node->textContent ), true );
				if ( ! is_array( $json ) ) {
					continue;
				}
				$product_ld = self::find_product_jsonld( $json );
				if ( ! $product_ld ) {
					continue;
				}
				if ( '' === $name && ! empty( $product_ld['name'] ) ) {
					$name = sanitize_text_field( (string) $product_ld['name'] );
				}
				if ( '' === $desc && ! empty( $product_ld['description'] ) ) {
					$desc = trim( wp_strip_all_tags( (string) $product_ld['description'] ) );
				}
				if ( '' === $sku ) {
					$sku = sanitize_text_field( (string) ( $product_ld['sku'] ?? ( $product_ld['mpn'] ?? '' ) ) );
				}
				if ( '' === $brand && ! empty( $product_ld['brand'] ) ) {
					$brand = is_array( $product_ld['brand'] )
						? sanitize_text_field( (string) ( $product_ld['brand']['name'] ?? '' ) )
						: sanitize_text_field( (string) $product_ld['brand'] );
				}
				foreach ( self::extract_jsonld_images( $product_ld['image'] ?? null ) as $im ) {
					$raw_images[] = $im;
				}
				if ( ! empty( $product_ld['offers'] ) ) {
					$offer_prices = self::extract_jsonld_prices( $product_ld['offers'] );
					if ( $offer_prices['current'] > 0 && 0.0 === $cur_price ) {
						$cur_price = $offer_prices['current'];
					}
					if ( $offer_prices['original'] > 0 && 0.0 === $orig_price ) {
						$orig_price = $offer_prices['original'];
					}
				}
			}
		}

		// 2. Meta tags (OpenGraph / Product / Twitter)
		$meta = array();
		$m_nodes = $xpath->query( '//meta[@property or @name]' );
		if ( $m_nodes ) {
			foreach ( $m_nodes as $m ) {
				$k = strtolower( trim( (string) ( $m->getAttribute( 'property' ) ?: $m->getAttribute( 'name' ) ) ) );
				$v = trim( (string) $m->getAttribute( 'content' ) );
				if ( '' !== $k && '' !== $v && ! isset( $meta[ $k ] ) ) {
					$meta[ $k ] = $v;
				}
			}
		}

		if ( '' === $name ) {
			$name = sanitize_text_field( (string) ( $meta['og:title'] ?? ( $meta['twitter:title'] ?? '' ) ) );
		}
		if ( '' === $desc ) {
			$desc = sanitize_textarea_field( (string) ( $meta['og:description'] ?? ( $meta['description'] ?? '' ) ) );
		}
		if ( '' === $brand ) {
			$brand = sanitize_text_field( (string) ( $meta['product:brand'] ?? ( $meta['og:brand'] ?? '' ) ) );
		}
		if ( '' === $sku ) {
			$sku = sanitize_text_field( (string) ( $meta['product:retailer_item_id'] ?? ( $meta['product:sku'] ?? '' ) ) );
		}
		foreach ( array( 'og:image:secure_url', 'og:image', 'twitter:image' ) as $mk ) {
			if ( ! empty( $meta[ $mk ] ) ) {
				$raw_images[] = $meta[ $mk ];
			}
		}
		if ( 0.0 === $cur_price ) {
			foreach ( array( 'product:sale_price:amount', 'product:price:amount', 'og:price:amount' ) as $pk ) {
				if ( ! empty( $meta[ $pk ] ) ) {
					$p_num = self::parse_price_number( $meta[ $pk ] );
					if ( $p_num > 0 ) {
						$cur_price = $p_num;
						break;
					}
				}
			}
		}
		if ( 0.0 === $orig_price && ! empty( $meta['product:original_price:amount'] ) ) {
			$orig_price = self::parse_price_number( $meta['product:original_price:amount'] );
		}

		// 3. DOM fallbacks
		if ( '' === $name ) {
			$h1 = $xpath->query( '//h1' );
			if ( $h1 && $h1->length > 0 ) {
				$name = sanitize_text_field( trim( (string) $h1->item( 0 )->textContent ) );
			} else {
				$t = $xpath->query( '//title' );
				if ( $t && $t->length > 0 ) {
					$raw_title = trim( (string) $t->item( 0 )->textContent );
					$parts     = preg_split( '/\s*[|\-–—]\s*/', $raw_title );
					$name      = sanitize_text_field( trim( (string) ( $parts[0] ?? $raw_title ) ) );
				}
			}
		}

		if ( 0.0 === $cur_price ) {
			// Check itemprop="price" or WooCommerce summary price
			$p_nodes = $xpath->query( '//*[@itemprop="price"]/@content | //*[@itemprop="price"] | //*[contains(@class,"summary")]//*[contains(@class,"price")]//ins | //*[contains(@class,"summary")]//*[contains(@class,"woocommerce-Price-amount")] | //*[contains(@class,"pdp__price")]//*[contains(@class,"price__now")]' );
			if ( $p_nodes ) {
				foreach ( $p_nodes as $pn ) {
					$cand = self::parse_price_number( (string) $pn->textContent );
					if ( $cand > 0 ) {
						$cur_price = $cand;
						break;
					}
				}
			}
		}
		if ( 0.0 === $orig_price ) {
			$del_nodes = $xpath->query( '//*[contains(@class,"summary")]//*[contains(@class,"price")]//del | //*[contains(@class,"pdp__price")]//*[contains(@class,"price__old")]' );
			if ( $del_nodes ) {
				foreach ( $del_nodes as $dn ) {
					$cand = self::parse_price_number( (string) $dn->textContent );
					if ( $cand > 0 ) {
						$orig_price = $cand;
						break;
					}
				}
			}
		}
		if ( 0.0 === $cur_price ) {
			$plain = wp_strip_all_tags( $html );
			if ( preg_match( '/([0-9٠-٩][0-9٠-٩,\.٬٫]{0,14})\s*(?:ج\.م|جنيه|جنية|EGP|ر\.س)/ui', $plain, $m ) ) {
				$cur_price = self::parse_price_number( $m[1] );
			} elseif ( preg_match( '/(?:EGP|ج\.م|جنيه|جنية|ر\.س)\s*([0-9٠-٩][0-9٠-٩,\.٬٫]{0,14})/ui', $plain, $m ) ) {
				$cur_price = self::parse_price_number( $m[1] );
			}
		}

		// Additional product gallery images in DOM
		$img_nodes = $xpath->query( '//*[contains(@class,"woocommerce-product-gallery__image")]//@data-large_image | //*[contains(@class,"gallery__track")]//img/@src | //*[@itemprop="image"]/@src | //main//img/@src' );
		if ( $img_nodes ) {
			foreach ( $img_nodes as $in ) {
				$raw_images[] = (string) $in->textContent;
			}
		}

		$images = array();
		foreach ( $raw_images as $ri ) {
			$abs = self::absolutize_url( trim( (string) $ri ), $source_url );
			if ( '' === $abs || str_starts_with( $abs, 'data:' ) || preg_match( '/\.(svg|ico)(\?|$)/i', $abs ) ) {
				continue;
			}
			if ( preg_match( '/(logo|favicon|sprite|placeholder)/i', $abs ) ) {
				continue;
			}
			if ( ! in_array( $abs, $images, true ) ) {
				$images[] = $abs;
			}
			if ( count( $images ) >= 10 ) {
				break;
			}
		}

		$prices     = self::resolve_price_pair( $cur_price, $orig_price );
		$short_desc = '' !== $desc ? wp_trim_words( $desc, 28, '...' ) : '';

		if ( '' === $name && empty( $images ) ) {
			return array(
				'ok'    => false,
				'error' => 'لم نتمكن من استخراج بيانات منتج واضحة من هذا الرابط. تأكد من أنه رابط صفحة منتج مباشرة.',
			);
		}

		return array(
			'ok'                => true,
			'source_url'        => $source_url,
			'name'              => $name,
			'regular_price'     => $prices['regular'],
			'sale_price'        => $prices['sale'],
			'sku'               => $sku,
			'brand'             => $brand,
			'short_description' => $short_desc,
			'description'       => $desc,
			'images'            => $images,
		);
	}

	private static function find_product_jsonld( array $node ): ?array {
		$type = $node['@type'] ?? '';
		$types = is_array( $type ) ? $type : array( $type );
		foreach ( $types as $t ) {
			if ( in_array( (string) $t, array( 'Product', 'ProductGroup' ), true ) ) {
				return $node;
			}
		}
		if ( ! empty( $node['@graph'] ) && is_array( $node['@graph'] ) ) {
			foreach ( $node['@graph'] as $child ) {
				if ( is_array( $child ) ) {
					$found = self::find_product_jsonld( $child );
					if ( $found ) {
						return $found;
					}
				}
			}
		}
		foreach ( $node as $k => $v ) {
			if ( is_int( $k ) && is_array( $v ) ) {
				$found = self::find_product_jsonld( $v );
				if ( $found ) {
					return $found;
				}
			}
		}
		return null;
	}

	private static function extract_jsonld_images( $img_field ): array {
		if ( is_string( $img_field ) ) {
			return array( $img_field );
		}
		if ( ! is_array( $img_field ) ) {
			return array();
		}
		$out = array();
		if ( ! empty( $img_field['url'] ) ) {
			$out[] = (string) $img_field['url'];
		} elseif ( ! empty( $img_field['contentUrl'] ) ) {
			$out[] = (string) $img_field['contentUrl'];
		} else {
			foreach ( $img_field as $item ) {
				foreach ( self::extract_jsonld_images( $item ) as $u ) {
					$out[] = $u;
				}
			}
		}
		return $out;
	}

	private static function extract_jsonld_prices( array $offers ): array {
		$list = isset( $offers['@type'] ) || isset( $offers['price'] ) || isset( $offers['lowPrice'] )
			? array( $offers )
			: $offers;

		$current  = 0.0;
		$original = 0.0;
		foreach ( $list as $off ) {
			if ( ! is_array( $off ) ) {
				continue;
			}
			foreach ( array( 'price', 'lowPrice' ) as $k ) {
				if ( ! empty( $off[ $k ] ) ) {
					$p = self::parse_price_number( (string) $off[ $k ] );
					if ( $p > 0 && ( 0.0 === $current || $p < $current ) ) {
						$current = $p;
					}
				}
			}
			if ( ! empty( $off['highPrice'] ) ) {
				$hp = self::parse_price_number( (string) $off['highPrice'] );
				if ( $hp > $original ) {
					$original = $hp;
				}
			}
			if ( ! empty( $off['priceSpecification'] ) && is_array( $off['priceSpecification'] ) ) {
				$specs = isset( $off['priceSpecification']['price'] ) ? array( $off['priceSpecification'] ) : $off['priceSpecification'];
				foreach ( $specs as $sp ) {
					if ( ! is_array( $sp ) || empty( $sp['price'] ) ) {
						continue;
					}
					$sp_price = self::parse_price_number( (string) $sp['price'] );
					$sp_type  = (string) ( $sp['priceType'] ?? '' );
					if ( str_contains( $sp_type, 'ListPrice' ) || str_contains( $sp_type, 'Strikethrough' ) ) {
						if ( $sp_price > $original ) {
							$original = $sp_price;
						}
					} elseif ( $sp_price > 0 && 0.0 === $current ) {
						$current = $sp_price;
					}
				}
			}
		}
		return array( 'current' => $current, 'original' => $original );
	}

	private static function parse_price_number( string $raw ): float {
		$str = strtr( $raw, array( '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٬' => ',', '٫' => '.' ) );
		if ( ! preg_match( '/([0-9][0-9,\.]*)/', $str, $m ) ) {
			return 0.0;
		}
		$num = str_replace( ',', '', $m[1] );
		$val = (float) $num;
		return $val > 0 ? round( $val, 2 ) : 0.0;
	}

	private static function resolve_price_pair( float $current, float $original ): array {
		if ( $original > 0 && $current > 0 && $current < $original ) {
			return array(
				'regular' => (string) $original,
				'sale'    => (string) $current,
			);
		}
		if ( $current > 0 ) {
			return array(
				'regular' => (string) $current,
				'sale'    => '',
			);
		}
		if ( $original > 0 ) {
			return array(
				'regular' => (string) $original,
				'sale'    => '',
			);
		}
		return array( 'regular' => '', 'sale' => '' );
	}

	private static function absolutize_url( string $rel, string $base ): string {
		if ( '' === $rel ) {
			return '';
		}
		if ( preg_match( '#^https?://#i', $rel ) ) {
			return $rel;
		}
		$b = wp_parse_url( $base );
		if ( ! is_array( $b ) || empty( $b['scheme'] ) || empty( $b['host'] ) ) {
			return $rel;
		}
		$origin = $b['scheme'] . '://' . $b['host'] . ( ! empty( $b['port'] ) ? ':' . $b['port'] : '' );
		if ( str_starts_with( $rel, '//' ) ) {
			return $b['scheme'] . ':' . $rel;
		}
		if ( str_starts_with( $rel, '/' ) ) {
			return $origin . $rel;
		}
		$dir = isset( $b['path'] ) ? rtrim( dirname( $b['path'] ), '/\\' ) : '';
		return $origin . $dir . '/' . ltrim( $rel, './' );
	}

	/**
	 * Safely download an external product image and store it in WordPress Media Library.
	 */
	public static function sideload_image_url( string $raw_url, int $post_id = 0 ): int {
		$check = self::validate_public_url( $raw_url );
		if ( empty( $check['ok'] ) ) {
			return 0;
		}
		$url = (string) $check['url'];

		$resp = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 12,
				'redirection'         => 3,
				'limit_response_size' => 5 * 1024 * 1024,
				'reject_unsafe_urls'  => true,
				'headers'             => array(
					'User-Agent' => 'Mozilla/5.0 (compatible; AbouNakhraImporter/1.1)',
				),
			)
		);

		if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
			return 0;
		}

		$bytes = wp_remote_retrieve_body( $resp );
		if ( '' === $bytes || strlen( $bytes ) < 128 ) {
			return 0;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$path_part = (string) wp_parse_url( $url, PHP_URL_PATH );
		$base_name = sanitize_file_name( wp_basename( $path_part ) );
		if ( '' === $base_name || false === strpos( $base_name, '.' ) ) {
			$ctype = strtolower( (string) wp_remote_retrieve_header( $resp, 'content-type' ) );
			$ext   = str_contains( $ctype, 'webp' ) ? 'webp' : ( str_contains( $ctype, 'png' ) ? 'png' : 'jpg' );
			$base_name = 'imported-' . wp_generate_password( 6, false, false ) . '.' . $ext;
		}

		$tmp = wp_tempnam( $base_name );
		if ( ! $tmp ) {
			return 0;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $tmp, $bytes );

		$checked = wp_check_filetype_and_ext(
			$tmp,
			$base_name,
			array(
				'jpg|jpeg' => 'image/jpeg',
				'png'      => 'image/png',
				'webp'     => 'image/webp',
				'gif'      => 'image/gif',
			)
		);
		if ( empty( $checked['type'] ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return 0;
		}

		$file_array = array(
			'name'     => $base_name,
			'tmp_name' => $tmp,
		);
		$att_id     = media_handle_sideload( $file_array, $post_id );
		if ( is_wp_error( $att_id ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return 0;
		}
		return (int) $att_id;
	}
}
