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

		$host = strtolower( (string) ( $parts['host'] ?? '' ) );
		if ( preg_match( '/(^|\.)(amazon\.|amzn\.)/i', $host ) ) {
			return self::parse_amazon_html( $body, $url );
		}

		return self::parse_html( $body, $url );
	}

	/**
	 * Fetch and parse a product specifically from Amazon (supports full Amazon URL, ASIN, or pasted page HTML).
	 */
	public static function fetch_amazon_product( string $raw_input, string $marketplace = 'amazon.eg', string $raw_html = '' ): array {
		$allowed_markets = array( 'amazon.eg', 'amazon.sa', 'amazon.ae', 'amazon.com', 'amazon.co.uk' );
		$market          = in_array( strtolower( trim( $marketplace ) ), $allowed_markets, true )
			? strtolower( trim( $marketplace ) )
			: 'amazon.eg';
		$input           = trim( $raw_input );
		$target_url      = '';

		if ( '' === $input && '' === trim( $raw_html ) ) {
			return array( 'ok' => false, 'error' => 'يرجى إدخال رابط منتج من Amazon أو رمز ASIN المكون من 10 أحرف.' );
		}

		if ( preg_match( '/^[A-Z0-9]{10}$/i', $input ) ) {
			$target_url = 'https://www.' . $market . '/dp/' . strtoupper( $input );
		} elseif ( '' !== $input ) {
			$check = self::validate_public_url( $input );
			if ( empty( $check['ok'] ) ) {
				return $check;
			}
			$host = strtolower( (string) wp_parse_url( (string) $check['url'], PHP_URL_HOST ) );
			if ( ! preg_match( '/(^|\.)(amazon\.(eg|sa|ae|com|co\.uk|de|fr|it|es)|amzn\.(to|eu))$/i', $host ) ) {
				return array( 'ok' => false, 'error' => 'الرابط المدخل ليس رابط Amazon صالحاً. استخدم رابط amazon.eg أو amazon.com أو أدخل رمز ASIN.' );
			}
			$target_url = (string) $check['url'];
		} else {
			$target_url = 'https://www.' . $market . '/';
		}

		// When merchant pastes Amazon page HTML after a CAPTCHA challenge in their browser, parse locally cleanly.
		if ( '' !== trim( $raw_html ) ) {
			return self::parse_amazon_html( $raw_html, $target_url );
		}

		$resp = wp_safe_remote_get(
			$target_url,
			array(
				'timeout'             => 18,
				'redirection'         => 4,
				'limit_response_size' => 3 * 1024 * 1024,
				'reject_unsafe_urls'  => true,
				'headers'             => array(
					'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
					'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
					'Accept-Language' => 'ar-EG,ar;q=0.9,en-US;q=0.8,en;q=0.7',
				),
			)
		);

		if ( is_wp_error( $resp ) ) {
			return array( 'ok' => false, 'error' => 'تعذر الاتصال بـ Amazon: ' . $resp->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $resp );
		$body = (string) wp_remote_retrieve_body( $resp );
		if ( self::is_amazon_captcha_page( $body ) || 503 === $code ) {
			return array(
				'ok'           => false,
				'captcha_gate' => true,
				'source_url'   => $target_url,
				'error'        => 'طلب موقع Amazon تحققاً أمنياً (CAPTCHA) من اتصال السيرفر. يمكنك فتح رابط المنتج في متصفحك ونسخ كود الصفحة (Ctrl+U ثم Ctrl+A ثم Ctrl+C) ولصقه في خيار «كود صفحة المنتج HTML» أدناه للاستيراد التلقائي فوراً.',
			);
		}
		if ( $code < 200 || $code >= 300 || '' === trim( $body ) ) {
			return array(
				'ok'    => false,
				'error' => sprintf( 'أعاد موقع Amazon رمز حالة (%d). تأكد من صحة الرابط أو استخدم استيراد كود الصفحة HTML.', $code ),
			);
		}

		return self::parse_amazon_html( $body, $target_url );
	}

	private static function is_amazon_captcha_page( string $html ): bool {
		if ( '' === $html ) {
			return false;
		}
		foreach ( array( 'errors/validateCaptcha', 'captchacharacters', 'Enter the characters you see below', "make sure you're not a robot", 'أدخل الأحرف التي تراها أدناه' ) as $sig ) {
			if ( false !== stripos( $html, $sig ) ) {
				return true;
			}
		}
		return false;
	}

	private static function upgrade_amazon_image_url( string $url ): string {
		$u = trim( $url );
		if ( '' === $u ) {
			return '';
		}
		if ( preg_match( '/(play-icon|transparent-pixel|sprite|loading|\.gif$)/i', $u ) ) {
			return '';
		}
		if ( preg_match( '/\._[^.]*_SL1[0-9]{3}_/i', $u ) ) {
			return $u;
		}
		// Convert small Amazon thumbnail modifiers like ._AC_US40_.jpg into high-res ._AC_SL1000_.jpg.
		$u = (string) preg_replace( '/\._[A-Za-z0-9_,]+_\.(jpe?g|png|webp)(\?.*)?$/i', '._AC_SL1000_.$1', $u );
		return $u;
	}

	/**
	 * Dedicated Amazon HTML & Twister JSON parser (title, prices, ASIN/SKU, brand, bullets, hi-res images & all colors).
	 */
	public static function parse_amazon_html( string $html, string $source_url ): array {
		if ( self::is_amazon_captcha_page( $html ) ) {
			return array(
				'ok'           => false,
				'captcha_gate' => true,
				'source_url'   => $source_url,
				'error'        => 'المحتوى المجلوب هو صفحة تحقق أمني (CAPTCHA) من Amazon وليس صفحة المنتج.',
			);
		}

		libxml_use_internal_errors( true );
		$dom = new DOMDocument();
		$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
		libxml_clear_errors();
		$xpath = new DOMXPath( $dom );

		// Canonical URL & ASIN resolution.
		$canonical = $source_url;
		$can_nodes = $xpath->query( '//link[@rel="canonical"]/@href' );
		if ( $can_nodes && $can_nodes->length > 0 ) {
			$cval = self::absolutize_url( trim( (string) $can_nodes->item( 0 )->textContent ), $source_url );
			if ( '' !== $cval ) {
				$canonical = $cval;
			}
		}

		$asin = '';
		if ( preg_match( '#/dp/([A-Z0-9]{10})#i', $canonical, $m ) || preg_match( '#/gp/product/([A-Z0-9]{10})#i', $canonical, $m ) ) {
			$asin = strtoupper( $m[1] );
		} elseif ( preg_match( '#/dp/([A-Z0-9]{10})#i', $source_url, $m ) ) {
			$asin = strtoupper( $m[1] );
		} else {
			$asin_nodes = $xpath->query( '//input[@id="ASIN"]/@value' );
			if ( $asin_nodes && $asin_nodes->length > 0 ) {
				$asin = strtoupper( sanitize_text_field( (string) $asin_nodes->item( 0 )->textContent ) );
			}
		}
		$sku = '' !== $asin ? 'AMZ-' . $asin : '';

		// Title.
		$name = '';
		$t_nodes = $xpath->query( '//*[@id="productTitle"] | //h1[@id="title"]' );
		if ( $t_nodes && $t_nodes->length > 0 ) {
			$name = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $t_nodes->item( 0 )->textContent ) ) );
		}
		if ( '' === $name ) {
			$og_t = $xpath->query( '//meta[@property="og:title"]/@content | //title' );
			if ( $og_t && $og_t->length > 0 ) {
				$name = trim( (string) preg_replace( '/^Amazon\.[a-z.]+\s*:\s*|\s*[:|\-]\s*Amazon\.[a-z.]+.*$/iu', '', wp_strip_all_tags( (string) $og_t->item( 0 )->textContent ) ) );
			}
		}
		$name = sanitize_text_field( $name );

		// Brand.
		$brand   = '';
		$b_nodes = $xpath->query( '//*[@id="bylineInfo"] | //tr[contains(@class,"po-brand")]//td[2]' );
		if ( $b_nodes && $b_nodes->length > 0 ) {
			$raw_b = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $b_nodes->item( 0 )->textContent ) ) );
			$raw_b = (string) preg_replace( '/^(?:Visit the\s+|Brand:\s+|زيارة متجر\s+|العلامة التجارية:\s+|الماركة:\s+)|(?:\s+Store)$/iu', '', $raw_b );
			$brand = sanitize_text_field( trim( $raw_b ) );
		}

		// Current & List/Original Prices.
		$cur_price  = 0.0;
		$orig_price = 0.0;
		$cur_nodes  = $xpath->query(
			'//*[@id="corePriceDisplay_desktop_feature_div"]//*[contains(@class,"priceToPay")]//*[contains(@class,"a-offscreen")] | '
			. '//*[@id="corePrice_feature_div"]//*[contains(@class,"a-price") and not(contains(@class,"a-text-price")) and not(@data-a-strike="true")]//*[contains(@class,"a-offscreen")] | '
			. '//*[contains(@class,"apexPriceToPay")]//*[contains(@class,"a-offscreen")] | '
			. '//*[@id="priceblock_ourprice" or @id="priceblock_dealprice" or @id="price_inside_buybox"]'
		);
		if ( $cur_nodes ) {
			foreach ( $cur_nodes as $pn ) {
				$cand = self::parse_price_number( (string) $pn->textContent );
				if ( $cand > 0 ) {
					$cur_price = $cand;
					break;
				}
			}
		}

		$orig_nodes = $xpath->query(
			'//*[@id="corePriceDisplay_desktop_feature_div"]//*[contains(@class,"basisPrice")]//*[contains(@class,"a-offscreen")] | '
			. '//*[contains(@class,"a-price") and @data-a-strike="true"]//*[contains(@class,"a-offscreen")]'
		);
		if ( $orig_nodes ) {
			foreach ( $orig_nodes as $dn ) {
				$cand = self::parse_price_number( (string) $dn->textContent );
				if ( $cand > 0 ) {
					$orig_price = $cand;
					break;
				}
			}
		}

		// Bullets & Descriptions.
		$bullets = array();
		$f_nodes = $xpath->query( '//*[@id="feature-bullets"]//li[not(contains(@id,"replacementParts"))]//*[contains(@class,"a-list-item")]' );
		if ( $f_nodes ) {
			foreach ( $f_nodes as $fn ) {
				$line = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $fn->textContent ) ) );
				if ( '' !== $line && mb_strlen( $line ) > 3 && false === stripos( $line, 'model number fits' ) ) {
					$bullets[] = '• ' . $line;
				}
			}
		}
		$short_desc = ! empty( $bullets ) ? sanitize_textarea_field( implode( "\n", array_slice( $bullets, 0, 2 ) ) ) : '';
		$desc       = ! empty( $bullets ) ? implode( "\n", array_slice( $bullets, 0, 12 ) ) : '';
		if ( '' === $desc ) {
			$pd = $xpath->query( '//*[@id="productDescription"] | //meta[@name="description"]/@content' );
			if ( $pd && $pd->length > 0 ) {
				$desc = sanitize_textarea_field( trim( (string) $pd->item( 0 )->textContent ) );
			}
		}
		if ( '' === $short_desc && '' !== $desc ) {
			$short_desc = wp_trim_words( $desc, 26, '...' );
		}

		// Images & Color-mapped Images from Amazon inline JSON scripts & DOM.
		$raw_images      = array();
		$color_image_map = array();
		if ( preg_match( "/['\"]colorImages['\"]\s*:\s*(\{[\s\S]*?\})\s*,\s*['\"]colorToAsin['\"]/i", $html, $cm ) ) {
			$json_try = str_replace( "'", '"', $cm[1] );
			$ci_data  = json_decode( $json_try, true );
			if ( is_array( $ci_data ) ) {
				foreach ( $ci_data as $ckey => $arr ) {
					if ( ! is_array( $arr ) ) {
						continue;
					}
					foreach ( $arr as $idx => $im ) {
						if ( ! is_array( $im ) ) {
							continue;
						}
						$u = self::upgrade_amazon_image_url( (string) ( $im['hiRes'] ?? ( $im['large'] ?? ( $im['mainUrl'] ?? '' ) ) ) );
						if ( '' !== $u ) {
							$raw_images[] = $u;
							if ( 'initial' !== (string) $ckey && 0 === (int) $idx ) {
								$color_image_map[ trim( (string) $ckey ) ] = $u;
							}
						}
					}
				}
			}
		}
		if ( preg_match_all( '#"(?:hiRes|large)"\s*:\s*"(https://[^"]+)"#i', $html, $hi_m ) ) {
			foreach ( $hi_m[1] as $hu ) {
				$u = self::upgrade_amazon_image_url( stripslashes( $hu ) );
				if ( '' !== $u ) {
					$raw_images[] = $u;
				}
			}
		}
		$dyn_nodes = $xpath->query( '//*[@id="landingImage"]/@data-a-dynamic-image' );
		if ( $dyn_nodes && $dyn_nodes->length > 0 ) {
			$dyn = json_decode( (string) $dyn_nodes->item( 0 )->textContent, true );
			if ( is_array( $dyn ) ) {
				$best_u = '';
				$best_a = 0;
				foreach ( $dyn as $du => $dims ) {
					$area = is_array( $dims ) ? ( (int) ( $dims[0] ?? 0 ) * (int) ( $dims[1] ?? 0 ) ) : 0;
					if ( $area >= $best_a ) {
						$best_a = $area;
						$best_u = (string) $du;
					}
				}
				if ( '' !== $best_u ) {
					array_unshift( $raw_images, $best_u );
				}
			}
		}
		$alt_imgs = $xpath->query( '//*[@id="altImages"]//img/@src | //*[@id="landingImage"]/@src' );
		if ( $alt_imgs ) {
			foreach ( $alt_imgs as $ai ) {
				$u = self::upgrade_amazon_image_url( self::absolutize_url( (string) $ai->textContent, $canonical ) );
				if ( '' !== $u ) {
					$raw_images[] = $u;
				}
			}
		}

		// Extract Amazon Colors from Twister JSON + Swatch List + Color Select + Specs Table.
		$colors_map = array();
		if ( preg_match( '/"dimensionValuesDisplayData"\s*:\s*(\{[\s\S]*?\})\s*,/i', $html, $dm ) ) {
			$dim_values = json_decode( $dm[1], true );
			$color_idx  = 0;
			if ( preg_match( '/"dimensions"\s*:\s*(\[[^\]]*\])/i', $html, $dims_m ) ) {
				$dim_names = json_decode( $dims_m[1], true );
				if ( is_array( $dim_names ) ) {
					foreach ( $dim_names as $di => $dname ) {
						if ( false !== stripos( (string) $dname, 'color' ) ) {
							$color_idx = (int) $di;
							break;
						}
					}
				}
			}
			if ( is_array( $dim_values ) ) {
				foreach ( $dim_values as $vals ) {
					if ( is_array( $vals ) && isset( $vals[ $color_idx ] ) ) {
						$c_label = trim( (string) $vals[ $color_idx ] );
						$c_img   = $color_image_map[ $c_label ] ?? '';
						self::merge_color_candidate( $colors_map, $c_label, $c_img );
					}
				}
			}
		}

		$sw_lis = $xpath->query( '//*[@id="variation_color_name"]//li' );
		if ( $sw_lis ) {
			foreach ( $sw_lis as $li ) {
				$c_img   = '';
				$im_node = $xpath->query( './/img/@src', $li );
				if ( $im_node && $im_node->length > 0 ) {
					$c_img = self::upgrade_amazon_image_url( (string) $im_node->item( 0 )->textContent );
				}
				$c_label = '';
				$alt_n   = $xpath->query( './/img/@alt', $li );
				if ( $alt_n && $alt_n->length > 0 ) {
					$c_label = trim( (string) $alt_n->item( 0 )->textContent );
				}
				if ( '' === $c_label ) {
					$raw_t   = (string) $li->getAttribute( 'title' );
					$c_label = trim( (string) preg_replace( '/^(?:Click to select|اضغط لتحديد)\s+/iu', '', $raw_t ) );
				}
				if ( '' === $c_label ) {
					$c_label = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $li->textContent ) ) );
				}
				if ( '' !== $c_label ) {
					self::merge_color_candidate( $colors_map, $c_label, $c_img ?: ( $color_image_map[ $c_label ] ?? '' ) );
				}
			}
		}

		$color_opts = $xpath->query( '//*[@id="native_dropdown_selected_color_name"]//option | //tr[contains(@class,"po-color")]//td[2]' );
		if ( $color_opts ) {
			foreach ( $color_opts as $co ) {
				$c_label = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $co->textContent ) ) );
				if ( '' !== $c_label ) {
					self::merge_color_candidate( $colors_map, $c_label, $color_image_map[ $c_label ] ?? '' );
				}
			}
		}

		// Clean & deduplicate image URLs.
		$images = array();
		foreach ( $raw_images as $ru ) {
			$abs = self::absolutize_url( trim( (string) $ru ), $canonical );
			if ( '' === $abs || ! preg_match( '#^https?://#i', $abs ) || in_array( $abs, $images, true ) ) {
				continue;
			}
			$images[] = $abs;
			if ( count( $images ) >= 12 ) {
				break;
			}
		}

		$prices = self::resolve_price_pair( $cur_price, $orig_price );
		if ( '' === $name && empty( $images ) && 0.0 === $cur_price ) {
			return array(
				'ok'    => false,
				'error' => 'لم نتمكن من قراءة تفاصيل المنتج من صفحة Amazon هذه. تأكد من أنها صفحة منتج صالحة أو انسخ كود الصفحة من متصفحك.',
			);
		}

		return array(
			'ok'                => true,
			'source_url'        => $canonical,
			'name'              => $name,
			'regular_price'     => $prices['regular'],
			'sale_price'        => $prices['sale'],
			'sku'               => $sku,
			'brand'             => $brand,
			'short_description' => $short_desc,
			'description'       => $desc,
			'images'            => $images,
			'colors'            => array_values( array_slice( $colors_map, 0, 15 ) ),
			'marketplace'       => strtolower( (string) wp_parse_url( $canonical, PHP_URL_HOST ) ),
		);
	}

	private static function normalize_shopify_payload( array $p, string $source_url ): array {
		$variant  = ! empty( $p['variants'][0] ) && is_array( $p['variants'][0] ) ? $p['variants'][0] : array();
		$cur      = self::parse_price_number( (string) ( $variant['price'] ?? '' ) );
		$compare  = self::parse_price_number( (string) ( $variant['compare_at_price'] ?? '' ) );
		$prices   = self::resolve_price_pair( $cur, $compare );
		$imgs     = array();
		$img_by_id = array();
		foreach ( (array) ( $p['images'] ?? array() ) as $im ) {
			if ( ! empty( $im['src'] ) ) {
				$abs    = self::absolutize_url( (string) $im['src'], $source_url );
				$imgs[] = $abs;
				if ( ! empty( $im['id'] ) ) {
					$img_by_id[ (string) $im['id'] ] = $abs;
				}
			}
		}

		// Detect Shopify color option (option1/option2/option3) & collect color variants.
		$color_opt_key = '';
		foreach ( (array) ( $p['options'] ?? array() ) as $opt ) {
			if ( ! is_array( $opt ) ) {
				continue;
			}
			$oname = strtolower( trim( (string) ( $opt['name'] ?? '' ) ) );
			if ( preg_match( '/(color|colour|اللون|لون)/iu', $oname ) ) {
				$pos           = max( 1, min( 3, (int) ( $opt['position'] ?? 1 ) ) );
				$color_opt_key = 'option' . $pos;
				break;
			}
		}

		$colors_map = array();
		if ( '' !== $color_opt_key ) {
			foreach ( (array) ( $p['variants'] ?? array() ) as $v ) {
				if ( ! is_array( $v ) || empty( $v[ $color_opt_key ] ) ) {
					continue;
				}
				$v_cur    = self::parse_price_number( (string) ( $v['price'] ?? '' ) );
				$v_comp   = self::parse_price_number( (string) ( $v['compare_at_price'] ?? '' ) );
				$v_prices = self::resolve_price_pair( $v_cur, $v_comp );
				$v_img    = '';
				if ( ! empty( $v['featured_image']['src'] ) ) {
					$v_img = self::absolutize_url( (string) $v['featured_image']['src'], $source_url );
				} elseif ( ! empty( $v['image_id'] ) && isset( $img_by_id[ (string) $v['image_id'] ] ) ) {
					$v_img = $img_by_id[ (string) $v['image_id'] ];
				}
				if ( '' !== $v_img ) {
					$imgs[] = $v_img;
				}
				$v_qty = isset( $v['inventory_quantity'] ) && is_numeric( $v['inventory_quantity'] )
					? (string) max( 0, (int) $v['inventory_quantity'] )
					: ( ( isset( $v['available'] ) && ! $v['available'] ) ? '0' : '' );
				self::merge_color_candidate(
					$colors_map,
					(string) $v[ $color_opt_key ],
					$v_img,
					$v_prices['regular'],
					$v_prices['sale'],
					$v_qty
				);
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
			'colors'            => array_values( $colors_map ),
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
		$colors_map  = array();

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
				if ( ! empty( $product_ld['color'] ) ) {
					$cvals = is_array( $product_ld['color'] )
						? $product_ld['color']
						: preg_split( '/\s*[,|،\/]\s*/u', (string) $product_ld['color'] );
					foreach ( (array) $cvals as $cv ) {
						self::merge_color_candidate( $colors_map, is_array( $cv ) ? (string) ( $cv['name'] ?? '' ) : (string) $cv );
					}
				}
				if ( ! empty( $product_ld['hasVariant'] ) && is_array( $product_ld['hasVariant'] ) ) {
					foreach ( $product_ld['hasVariant'] as $hv ) {
						if ( ! is_array( $hv ) ) {
							continue;
						}
						$hv_imgs = self::extract_jsonld_images( $hv['image'] ?? null );
						foreach ( $hv_imgs as $hi ) {
							$raw_images[] = $hi;
						}
						$hv_img_abs = ! empty( $hv_imgs[0] ) ? self::absolutize_url( (string) $hv_imgs[0], $source_url ) : '';
						$hv_offers  = ! empty( $hv['offers'] ) && is_array( $hv['offers'] ) ? self::extract_jsonld_prices( $hv['offers'] ) : array( 'current' => 0.0, 'original' => 0.0 );
						$hv_prices  = self::resolve_price_pair( (float) $hv_offers['current'], (float) $hv_offers['original'] );
						if ( 0.0 === $cur_price && (float) $hv_offers['current'] > 0 ) {
							$cur_price = (float) $hv_offers['current'];
						}
						if ( 0.0 === $orig_price && (float) $hv_offers['original'] > 0 ) {
							$orig_price = (float) $hv_offers['original'];
						}
						$hv_color = $hv['color'] ?? ( $hv['name'] ?? '' );
						if ( ! empty( $hv['color'] ) ) {
							$citems = is_array( $hv_color ) ? $hv_color : array( (string) $hv_color );
							foreach ( $citems as $ci ) {
								self::merge_color_candidate( $colors_map, (string) $ci, $hv_img_abs, $hv_prices['regular'], $hv_prices['sale'] );
							}
						}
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
		foreach ( array( 'product:color', 'og:color' ) as $ck ) {
			if ( ! empty( $meta[ $ck ] ) ) {
				foreach ( (array) preg_split( '/\s*[,|،\/]\s*/u', (string) $meta[ $ck ] ) as $mc ) {
					self::merge_color_candidate( $colors_map, (string) $mc );
				}
			}
		}

		// WooCommerce variations_form JSON extraction
		$wc_var_nodes = $xpath->query( '//form[contains(@class,"variations_form")]/@data-product_variations' );
		if ( $wc_var_nodes ) {
			foreach ( $wc_var_nodes as $vn ) {
				$decoded_vars = json_decode( html_entity_decode( (string) $vn->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), true );
				if ( ! is_array( $decoded_vars ) ) {
					continue;
				}
				foreach ( $decoded_vars as $dv ) {
					if ( ! is_array( $dv ) || empty( $dv['attributes'] ) || ! is_array( $dv['attributes'] ) ) {
						continue;
					}
					$color_val = '';
					foreach ( $dv['attributes'] as $ak => $av ) {
						if ( preg_match( '/(color|colour|لون)/i', (string) $ak ) && '' !== (string) $av ) {
							$color_val = rawurldecode( (string) $av );
							break;
						}
					}
					if ( '' === $color_val ) {
						continue;
					}
					$v_cur    = isset( $dv['display_price'] ) ? (float) $dv['display_price'] : 0.0;
					$v_orig   = isset( $dv['display_regular_price'] ) ? (float) $dv['display_regular_price'] : 0.0;
					$v_prices = self::resolve_price_pair( $v_cur, $v_orig );
					$v_img    = '';
					if ( ! empty( $dv['image']['full_src'] ) ) {
						$v_img = self::absolutize_url( (string) $dv['image']['full_src'], $source_url );
					} elseif ( ! empty( $dv['image']['url'] ) ) {
						$v_img = self::absolutize_url( (string) $dv['image']['url'], $source_url );
					}
					if ( '' !== $v_img ) {
						$raw_images[] = $v_img;
					}
					$v_qty = ( isset( $dv['max_qty'] ) && is_numeric( $dv['max_qty'] ) ) ? (string) max( 0, (int) $dv['max_qty'] ) : '';
					self::merge_color_candidate( $colors_map, $color_val, $v_img, $v_prices['regular'], $v_prices['sale'], $v_qty );
				}
			}
		}

		// DOM fallback for color <select> & swatches
		$sel_opts = $xpath->query( '//select[contains(translate(@name,"COLOR","color"),"color") or contains(@name,"لون") or contains(translate(@id,"COLOR","color"),"color")]//option' );
		if ( $sel_opts ) {
			foreach ( $sel_opts as $opt ) {
				$oval = trim( (string) $opt->getAttribute( 'value' ) );
				$otxt = trim( (string) $opt->textContent );
				if ( '' === $oval ) {
					continue;
				}
				self::merge_color_candidate( $colors_map, '' !== $otxt ? $otxt : rawurldecode( $oval ) );
			}
		}
		$swatch_nodes = $xpath->query( '//*[@data-attribute_name and contains(translate(@data-attribute_name,"COLOR","color"),"color")]//*[@data-value] | //*[contains(@class,"swatches")]//*[contains(@class,"swatch")] | //*[@data-color]' );
		if ( $swatch_nodes ) {
			foreach ( $swatch_nodes as $sn ) {
				$cand = trim( (string) ( $sn->getAttribute( 'data-color' ) ?: ( $sn->getAttribute( 'aria-label' ) ?: ( $sn->getAttribute( 'title' ) ?: $sn->textContent ) ) ) );
				if ( '' !== $cand ) {
					self::merge_color_candidate( $colors_map, $cand );
				}
			}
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
			'colors'            => array_values( array_slice( $colors_map, 0, 15 ) ),
		);
	}

	private static function merge_color_candidate( array &$map, string $raw_name, string $image = '', string $reg_price = '', string $sale_price = '', string $stock_qty = '' ): void {
		$clean = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $raw_name ) ) );
		if ( '' === $clean || mb_strlen( $clean ) > 40 ) {
			return;
		}
		$lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $clean ) : strtolower( $clean );
		if ( preg_match( '/^(اختر|choose|select|none|all|default|غير محدد|--)(\s|$)/iu', $lower ) ) {
			return;
		}

		$en_to_ar = array(
			'black'     => array( 'أسود', '#1c2026' ),
			'white'     => array( 'أبيض', '#f3f1ec' ),
			'red'       => array( 'أحمر', '#c8242c' ),
			'green'     => array( 'أخضر', '#b9d3a4' ),
			'olive'     => array( 'أخضر زيتي', '#6b7f53' ),
			'blue'      => array( 'أزرق', '#07518A' ),
			'sky blue'  => array( 'سماوي', '#55b4f9' ),
			'sky'       => array( 'سماوي', '#55b4f9' ),
			'navy'      => array( 'كحلي', '#04203f' ),
			'dark blue' => array( 'كحلي', '#04203f' ),
			'gray'      => array( 'رمادي', '#9c958e' ),
			'grey'      => array( 'رمادي', '#9c958e' ),
			'silver'    => array( 'فضي', '#c0c5ce' ),
			'gold'      => array( 'ذهبي', '#d4af37' ),
			'pink'      => array( 'وردي', '#f2c9cf' ),
			'rose'      => array( 'روز', '#e996a7' ),
			'burgundy'  => array( 'نبيتي', '#7a192a' ),
			'maroon'    => array( 'نبيتي', '#7a192a' ),
			'beige'     => array( 'بيج', '#e5d3b3' ),
			'cream'     => array( 'كريمي', '#f1ebe1' ),
			'brown'     => array( 'بني', '#6e472b' ),
			'yellow'    => array( 'أصفر', '#f9b93f' ),
			'orange'    => array( 'برتقالي', '#ea6d24' ),
			'purple'    => array( 'بنفسجي', '#6f42c1' ),
			'turquoise' => array( 'تركواز', '#1fb6aa' ),
			'teal'      => array( 'تركواز', '#1fb6aa' ),
		);

		$display_name = $clean;
		$hex          = '#9c958e';
		if ( isset( $en_to_ar[ $lower ] ) ) {
			$display_name = $en_to_ar[ $lower ][0];
			$hex          = $en_to_ar[ $lower ][1];
		} elseif ( function_exists( 'abou_nakhra_resolve_color_hex' ) ) {
			$hex = abou_nakhra_resolve_color_hex( $display_name );
		} else {
			$ar_palette = array(
				'أخضر'  => '#b9d3a4', 'أحمر' => '#c8242c', 'نبيتي' => '#7a192a', 'رمادي' => '#9c958e',
				'أسود'  => '#1c2026', 'ذهبي' => '#d4af37', 'فضي'  => '#c0c5ce', 'أزرق'  => '#07518A',
				'أبيض'  => '#f3f1ec', 'وردي' => '#f2c9cf', 'كحلي' => '#04203f', 'بيج'   => '#e5d3b3',
				'بني'   => '#6e472b', 'أصفر' => '#f9b93f', 'سماوي' => '#55b4f9', 'برتقالي' => '#ea6d24',
				'بنفسجي' => '#6f42c1', 'تركواز' => '#1fb6aa',
			);
			foreach ( $ar_palette as $k => $v ) {
				if ( false !== mb_strpos( $display_name, $k ) ) {
					$hex = $v;
					break;
				}
			}
		}

		$key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $display_name ) : strtolower( $display_name );
		if ( ! isset( $map[ $key ] ) ) {
			$map[ $key ] = array(
				'name'          => sanitize_text_field( $display_name ),
				'hex'           => $hex,
				'regular_price' => $reg_price,
				'sale_price'    => $sale_price,
				'stock_qty'     => $stock_qty,
				'image'         => $image,
			);
		} else {
			if ( '' === $map[ $key ]['image'] && '' !== $image ) {
				$map[ $key ]['image'] = $image;
			}
			if ( '' === $map[ $key ]['regular_price'] && '' !== $reg_price ) {
				$map[ $key ]['regular_price'] = $reg_price;
			}
			if ( '' === $map[ $key ]['sale_price'] && '' !== $sale_price ) {
				$map[ $key ]['sale_price'] = $sale_price;
			}
			if ( '' === $map[ $key ]['stock_qty'] && '' !== $stock_qty ) {
				$map[ $key ]['stock_qty'] = $stock_qty;
			}
		}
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
