<?php
/**
 * Reusable Template Tags, SVG Icons & Product Card Renderer.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function abou_nakhra_get_store_data(): array {
	if ( class_exists( 'Abou_Nakhra_Store_Settings' ) ) {
		return Abou_Nakhra_Store_Settings::get_all();
	}
	return array(
		'store_name_ar'        => 'سنتر أبو نخرة',
		'store_name_en'        => 'Abou Nakhra Store',
		'address_ar'           => 'سنتر أبو نخرة - أول شارع التلفزيون - بجوار بنك مصر الإسلامي.',
		'hours_ar'             => 'يومياً من 10 صباحًا – 10 مساءً (الإجازة الأسبوعية: الجمعة)',
		'announcement_enabled' => true,
		'announcement_text'    => 'الشحن داخل أسوان فقط حالياً',
		'whatsapp_numbers'     => array( '+201030820303', '+201060636979' ),
		'whatsapp_default' => '+201030820303',
		'telegram_url'     => 'https://t.me/abonakrh',
		'facebook_url'     => '',
		'instagram_url'    => '',
		'tiktok_url'       => '',
	);
}

function abou_nakhra_get_homepage_data(): array {
	if ( class_exists( 'Abou_Nakhra_Homepage_Settings' ) ) {
		return Abou_Nakhra_Homepage_Settings::get_all();
	}
	return array(
		'hero'         => array(
			'kicker'           => 'سنتر أبو نخرة',
			'title'            => 'كل اللي بيتك محتاجه',
			'accent'           => 'في مكان واحد',
			'text'             => 'أواني طهي، أدوات مطبخ، منظفات وحلول تخزين مختارة بعناية، بأسعار تناسب كل بيت مصري.',
			'cta1_text'        => 'تسوّق الآن',
			'cta1_url'         => '',
			'cta2_text'        => 'استكشف الأقسام',
			'cta2_url'         => '#categories',
			'show_chips'       => true,
			'chips_limit'      => 6,
			'desktop_image_id' => 0,
			'mobile_image_id'  => 0,
		),
		'cats_section' => array(
			'title'    => 'تسوّق حسب القسم',
			'subtitle' => 'اختار القسم وابدأ التصفح',
			'limit'    => 6,
		),
		'best_rail'    => array( 'title' => 'الأكثر طلبًا', 'subtitle' => 'منتجات بيحبها عملاؤنا', 'source' => 'best_sellers', 'limit' => 8 ),
		'promo_slides' => array(),
		'spotlight'    => array( 'eyebrow' => 'المنظفات والعناية', 'title' => 'نظافة البيت', 'desc' => 'كل مستلزمات التنظيف اليومية بأسعار في المتناول وجودة مضمونة.', 'btn_text' => 'عرض الكل', 'cat_slug' => 'cleaning', 'custom_url' => '', 'limit' => 6, 'product_ids' => array() ),
		'tiles'        => array(),
		'new_rail'     => array( 'title' => 'وصل حديثًا', 'subtitle' => 'أحدث ما أضفناه للسنتر', 'source' => 'newest', 'limit' => 8 ),
		'hero_ticker'  => array(
			'enabled' => true,
			'sticky'  => true,
			'badge'   => '',
			'text'    => '🔥 الحق آخر عروض الأجهزة الكهربائية عندنا بأسعار حصرية ⚡ خصومات لفترة محدودة على أدوات المطبخ وأواني الطهي ✨ الشحن متاح داخل أسوان 🚚',
			'theme'   => 'red',
			'motion'  => 'auto',
			'speed'   => 26,
		),
	);
}

function abou_nakhra_get_ordered_categories( bool $top_level_only = false, bool $home_only = false ): array {
	if ( class_exists( 'Abou_Nakhra_Homepage_Settings' ) ) {
		return Abou_Nakhra_Homepage_Settings::get_ordered_categories( $top_level_only, $home_only );
	}
	$args = array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		'orderby'    => 'term_id',
		'order'      => 'ASC',
	);
	if ( $top_level_only ) {
		$args['parent'] = 0;
	}
	$terms = get_terms( $args );
	return is_wp_error( $terms ) ? array() : $terms;
}

function abou_nakhra_query_rail_products( string $source, int $limit = 8 ): array {
	$args = array(
		'limit'  => max( 1, $limit ),
		'status' => 'publish',
	);
	if ( str_starts_with( $source, 'cat:' ) ) {
		$slug = sanitize_title( substr( $source, 4 ) );
		if ( '' !== $slug ) {
			$args['category'] = array( $slug );
		}
	} elseif ( 'featured' === $source ) {
		$args['featured'] = true;
	} elseif ( 'on_sale' === $source && function_exists( 'wc_get_product_ids_on_sale' ) ) {
		$sale_ids        = wc_get_product_ids_on_sale();
		$args['include'] = ! empty( $sale_ids ) ? $sale_ids : array( 0 );
	} elseif ( 'newest' === $source ) {
		$args['orderby'] = 'date';
		$args['order']   = 'DESC';
	} else {
		$args['orderby']  = 'meta_value_num';
		$args['meta_key'] = 'total_sales';
		$args['order']    = 'DESC';
	}
	return wc_get_products( $args );
}

function abou_nakhra_color_palette_map(): array {
	return array(
		'أخضر'      => '#b9d3a4',
		'أخضر زيتي' => '#6b7f53',
		'زيتي'      => '#6b7f53',
		'أحمر'      => '#c8242c',
		'نبيتي'     => '#7a192a',
		'رمادي'     => '#9c958e',
		'رصاصي'     => '#9c958e',
		'أسود'      => '#1c2026',
		'ذهبي'      => '#d4af37',
		'فضي'       => '#c0c5ce',
		'سيلفر'     => '#c0c5ce',
		'أزرق'      => '#07518A',
		'سماوي'     => '#55b4f9',
		'كحلي'      => '#04203f',
		'أبيض'      => '#f3f1ec',
		'أوف وايت'  => '#f7f4ec',
		'وردي'      => '#f2c9cf',
		'كشمير'     => '#d7909b',
		'روز'       => '#e996a7',
		'بيج'       => '#e5d3b3',
		'بني'       => '#6e472b',
		'أصفر'      => '#f9b93f',
		'برتقالي'   => '#ea6d24',
		'بنفسجي'    => '#6f42c1',
		'موف'       => '#8b5fbf',
		'تركواز'    => '#1fb6aa',
		'green'     => '#b9d3a4',
		'olive'     => '#6b7f53',
		'red'       => '#c8242c',
		'burgundy'  => '#7a192a',
		'maroon'    => '#7a192a',
		'gray'      => '#9c958e',
		'grey'      => '#9c958e',
		'black'     => '#1c2026',
		'gold'      => '#d4af37',
		'silver'    => '#c0c5ce',
		'blue'      => '#07518A',
		'sky'       => '#55b4f9',
		'navy'      => '#04203f',
		'white'     => '#f3f1ec',
		'pink'      => '#f2c9cf',
		'rose'      => '#e996a7',
		'beige'     => '#e5d3b3',
		'cream'     => '#f1ebe1',
		'brown'     => '#6e472b',
		'yellow'    => '#f9b93f',
		'orange'    => '#ea6d24',
		'purple'    => '#6f42c1',
		'turquoise' => '#1fb6aa',
		'teal'      => '#1fb6aa',
	);
}

function abou_nakhra_resolve_color_hex( string $color_name, array $custom_map = array() ): string {
	$clean = trim( $color_name );
	if ( '' === $clean ) {
		return '#9c958e';
	}
	if ( isset( $custom_map[ $clean ] ) && preg_match( '/^#[0-9a-f]{3,6}$/i', (string) $custom_map[ $clean ] ) ) {
		return (string) $custom_map[ $clean ];
	}
	$map = abou_nakhra_color_palette_map();
	if ( isset( $map[ $clean ] ) ) {
		return $map[ $clean ];
	}
	$lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $clean ) : strtolower( $clean );
	if ( isset( $map[ $lower ] ) ) {
		return $map[ $lower ];
	}
	foreach ( $map as $key => $hex ) {
		if ( false !== mb_strpos( $lower, $key ) ) {
			return $hex;
		}
	}
	return '#9c958e';
}

function abou_nakhra_is_dark_hex( string $hex ): bool {
	$h = ltrim( trim( $hex ), '#' );
	if ( 3 === strlen( $h ) ) {
		$h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
	}
	if ( 6 !== strlen( $h ) || ! ctype_xdigit( $h ) ) {
		return false;
	}
	$r   = hexdec( substr( $h, 0, 2 ) );
	$g   = hexdec( substr( $h, 2, 2 ) );
	$b   = hexdec( substr( $h, 4, 2 ) );
	$lum = ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) / 255;
	return $lum < 0.52;
}

function abou_nakhra_format_price( float $amount ): string {
	$decimals = ( floor( $amount ) === $amount ) ? 0 : 2;
	return number_format_i18n( $amount, $decimals ) . ' ج.م';
}

function abou_nakhra_wa_link( string $message = '', string $number = '' ): string {
	$data   = abou_nakhra_get_store_data();
	$target = '' !== $number ? $number : (string) ( $data['whatsapp_default'] ?? '+201030820303' );
	$digits = preg_replace( '/\D+/', '', $target );
	$url    = 'https://wa.me/' . $digits;
	if ( '' !== $message ) {
		$url .= '?text=' . rawurlencode( $message );
	}
	return $url;
}

function abou_nakhra_svg_icon( string $name, int $size = 20 ): string {
	$s = (string) $size;
	$icons = array(
		'search'  => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>',
		'bag'     => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>',
		'menu'    => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>',
		'close'   => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>',
		'wa'      => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>',
		'arrow-l' => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>',
		'chev-l'  => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>',
		'chev-r'  => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>',
		'home'    => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
		'grid'    => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>',
		'info'    => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>',
		'chat'    => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
		'phone'   => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
		'pin'     => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>',
		'clock'   => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
		'heart'   => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>',
		'user'    => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
		'filter'  => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>',
		'trash'   => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>',
		'bolt'    => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
		'cube'    => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 16-9 5-9-5V8l9-5 9 5Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>',
		'spark'   => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/></svg>',
		'tag'     => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9 15 15 9"/><circle cx="9.5" cy="9.5" r=".5" fill="currentColor"/><circle cx="14.5" cy="14.5" r=".5" fill="currentColor"/></svg>',
		'gallery' => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>',
	);

	return $icons[ $name ] ?? '';
}

function abou_nakhra_breadcrumbs( array $items ): void {
	if ( empty( $items ) ) {
		return;
	}
	echo '<nav class="crumbs" aria-label="مسار التنقل"><ol>';
	$last = count( $items ) - 1;
	foreach ( $items as $i => $item ) {
		echo '<li>';
		if ( $i > 0 ) {
			echo '<span aria-hidden="true">‹</span>';
		}
		if ( $i === $last || empty( $item['url'] ) ) {
			echo '<span aria-current="page">' . esc_html( $item['label'] ) . '</span>';
		} else {
			echo '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['label'] ) . '</a>';
		}
		echo '</li>';
	}
	echo '</ol></nav>';
}

function abou_nakhra_render_product_card( WC_Product $product ): void {
	$id         = $product->get_id();
	$permalink  = $product->get_permalink();
	$img_id     = $product->get_image_id();
	$img_url    = $img_id ? wp_get_attachment_image_url( $img_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' );
	$gallery    = $product->get_gallery_image_ids();
	$photo_cnt  = ( $img_id ? 1 : 0 ) + count( $gallery );
	$terms      = get_the_terms( $id, 'product_cat' );
	$cat_name   = ( is_array( $terms ) && ! empty( $terms ) ) ? $terms[0]->name : 'مستلزمات المنزل';
	$in_stock   = $product->is_in_stock();
	$wishlist   = class_exists( 'Abou_Nakhra_Wishlist' ) ? Abou_Nakhra_Wishlist::get_ids() : array();
	$is_wished  = in_array( $id, $wishlist, true );

	$reg_price  = (float) $product->get_regular_price();
	$cur_price  = (float) $product->get_price();
	$sale_pct   = 0;
	if ( $product->is_on_sale() && $reg_price > 0 && $cur_price > 0 && $cur_price < $reg_price ) {
		$sale_pct = (int) round( ( ( $reg_price - $cur_price ) / $reg_price ) * 100 );
	} elseif ( $product->is_type( 'variable' ) ) {
		$reg_min = (float) $product->get_variation_regular_price( 'min', true );
		$cur_min = (float) $product->get_variation_price( 'min', true );
		if ( $reg_min > 0 && $cur_min > 0 && $cur_min < $reg_min ) {
			$sale_pct = (int) round( ( ( $reg_min - $cur_min ) / $reg_min ) * 100 );
		}
		$reg_price = $reg_min;
		$cur_price = $cur_min;
	}

	$is_new = false;
	$created = $product->get_date_created();
	if ( $created && ( time() - $created->getTimestamp() ) < ( 21 * DAY_IN_SECONDS ) ) {
		$is_new = true;
	}

	$color_hexes = array();
	$color_attr  = $product->get_attribute( 'color' );
	if ( '' !== $color_attr ) {
		$custom_hex_map = $product->get_meta( '_an_color_hexes', true );
		$custom_hex_map = is_array( $custom_hex_map ) ? $custom_hex_map : array();
		$parts          = preg_split( '/\s*[|,]\s*/', $color_attr ) ?: array();
		foreach ( array_slice( array_filter( array_map( 'trim', $parts ) ), 0, 6 ) as $cname ) {
			$color_hexes[] = abou_nakhra_resolve_color_hex( $cname, $custom_hex_map );
		}
	}
	?>
	<article class="pcard">
		<div class="pcard__media">
			<img
				class="pcard__img"
				src="<?php echo esc_url( $img_url ); ?>"
				alt="<?php echo esc_attr( $product->get_name() ); ?>"
				width="480"
				height="480"
				loading="lazy"
			>
			<div class="pcard__badges">
				<?php if ( ! $in_stock ) : ?>
					<span class="badge badge--out">نفد المخزون</span>
				<?php elseif ( $sale_pct > 0 ) : ?>
					<span class="badge badge--sale">خصم <?php echo esc_html( (string) $sale_pct ); ?>%</span>
				<?php elseif ( $product->is_featured() ) : ?>
					<span class="badge badge--best">الأكثر طلبًا</span>
				<?php elseif ( $is_new ) : ?>
					<span class="badge badge--new">جديد</span>
				<?php endif; ?>
			</div>

			<button
				type="button"
				class="pcard__wish <?php echo $is_wished ? 'is-wished' : ''; ?>"
				data-wishlist-toggle="<?php echo esc_attr( (string) $id ); ?>"
				aria-label="<?php echo esc_attr( $is_wished ? 'إزالة من المفضلة' : 'إضافة للمفضلة' ); ?>"
				aria-pressed="<?php echo $is_wished ? 'true' : 'false'; ?>"
			>
				<?php echo abou_nakhra_svg_icon( 'heart', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>

			<?php if ( ! empty( $color_hexes ) ) : ?>
				<div class="pcard__swatches" aria-hidden="true">
					<?php foreach ( $color_hexes as $hex ) : ?>
						<span style="background:<?php echo esc_attr( $hex ); ?>"></span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( $photo_cnt > 1 ) : ?>
				<span class="pcard__photos">
					<?php echo abou_nakhra_svg_icon( 'gallery', 13 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo 2 === $photo_cnt ? 'صورتين' : esc_html( $photo_cnt . ' صور' ); ?></span>
				</span>
			<?php endif; ?>
		</div>

		<div class="pcard__body">
			<span class="pcard__cat"><?php echo esc_html( $cat_name ); ?></span>
			<h3 class="pcard__title">
				<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
			</h3>
			<div class="pcard__foot">
				<div class="price price--sm">
					<span class="price__now"><?php echo esc_html( abou_nakhra_format_price( $cur_price ) ); ?></span>
					<?php if ( $sale_pct > 0 && $reg_price > $cur_price ) : ?>
						<del class="price__old"><?php echo esc_html( abou_nakhra_format_price( $reg_price ) ); ?></del>
					<?php endif; ?>
				</div>

				<?php if ( $in_stock ) : ?>
					<button
						type="button"
						class="pcard__add"
						data-add-to-cart="<?php echo esc_attr( (string) $id ); ?>"
						aria-label="<?php echo esc_attr( 'أضف ' . $product->get_name() . ' للسلة' ); ?>"
					>
						<?php echo abou_nakhra_svg_icon( 'bag', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span class="pcard__add-label">أضف للسلة</span>
					</button>
				<?php else : ?>
					<button type="button" class="pcard__add" disabled>غير متوفر</button>
				<?php endif; ?>
			</div>
		</div>
	</article>
	<?php
}
