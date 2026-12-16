<?php
/**
 * Homepage Sections, Category Display Ordering & Visual Customizer Engine for سنتر أبو نخرة.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_Homepage_Settings {

	public const OPTION_KEY         = 'abou_nakhra_homepage_settings';
	public const CATS_SEED_FLAG     = 'abou_nakhra_cats_v11_seeded';
	public const META_ORDER         = '_an_display_order';
	public const META_SHOW_HOME     = '_an_show_in_home';

	public static function init(): void {
		// Ensure Electronics category & initial display order exist even across upgrades/redeploys.
		if ( ! get_option( self::CATS_SEED_FLAG ) ) {
			add_action( 'init', array( __CLASS__, 'ensure_default_categories' ), 25 );
		}
	}

	public static function defaults(): array {
		return array(
			'hero' => array(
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
			'best_rail' => array(
				'title'    => 'الأكثر طلبًا',
				'subtitle' => 'منتجات بيحبها عملاؤنا',
				'source'   => 'best_sellers',
				'limit'    => 8,
			),
			'promo_slides' => array(
				array(
					'eyebrow'    => 'أواني الطهي',
					'title'      => 'أطقم حلل تكمّل مطبخك',
					'desc'       => 'جرانيت وستانلس وتيفال من ماركات موثوقة بأفضل أسعار الجملة والقطاعي.',
					'btn_text'   => 'تسوّق القسم',
					'cat_slug'   => 'cookware',
					'custom_url' => '',
					'tone'       => '',
					'img_a_id'   => 0,
					'img_b_id'   => 0,
					'enabled'    => true,
				),
				array(
					'eyebrow'    => 'التقديم والديكور',
					'title'      => 'سفرة تفرّح ضيوفك',
					'desc'       => 'صواني تقديم، أطقم سفرة، وقطع ديكور تضيف لمسة راقية لبيتك.',
					'btn_text'   => 'تسوّق القسم',
					'cat_slug'   => 'serving-decor',
					'custom_url' => '',
					'tone'       => 'promo__slide--red',
					'img_a_id'   => 0,
					'img_b_id'   => 0,
					'enabled'    => true,
				),
				array(
					'eyebrow'    => 'التخزين والأثاث',
					'title'      => 'رتّب بيتك بذكاء',
					'desc'       => 'منظمات مطبخ، وحدات تخزين، وحلول عملية تناسب كل مساحة.',
					'btn_text'   => 'تسوّق القسم',
					'cat_slug'   => 'storage-furniture',
					'custom_url' => '',
					'tone'       => 'promo__slide--sky',
					'img_a_id'   => 0,
					'img_b_id'   => 0,
					'enabled'    => true,
				),
				array(
					'eyebrow'    => 'المنظفات والعناية',
					'title'      => 'نظافة كل يوم',
					'desc'       => 'كبسولات غسيل، منظفات مطبخ، ومستلزمات عناية منزلية بأسعار التوفير.',
					'btn_text'   => 'تسوّق القسم',
					'cat_slug'   => 'cleaning',
					'custom_url' => '',
					'tone'       => 'promo__slide--yellow',
					'img_a_id'   => 0,
					'img_b_id'   => 0,
					'enabled'    => true,
				),
			),
			'spotlight' => array(
				'eyebrow'     => 'المنظفات والعناية',
				'title'       => 'نظافة البيت',
				'desc'        => 'كل مستلزمات التنظيف اليومية بأسعار في المتناول وجودة مضمونة.',
				'btn_text'    => 'عرض الكل',
				'cat_slug'    => 'cleaning',
				'custom_url'  => '',
				'limit'       => 6,
				'product_ids' => array(),
			),
			'tiles' => array(
				array(
					'tag'        => 'التخزين',
					'title'      => 'رتّب بيتك بذكاء',
					'cta_text'   => 'تصفح الآن',
					'cat_slug'   => 'storage-furniture',
					'custom_url' => '',
					'tone'       => '',
					'image_id'   => 0,
					'enabled'    => true,
				),
				array(
					'tag'        => 'التقديم والديكور',
					'title'      => 'سفرة تفرّح ضيوفك',
					'cta_text'   => 'تصفح الآن',
					'cat_slug'   => 'serving-decor',
					'custom_url' => '',
					'tone'       => 'tile--cream',
					'image_id'   => 0,
					'enabled'    => true,
				),
				array(
					'tag'        => 'أواني الطهي',
					'title'      => 'أطقم حلل تكمّل مطبخك',
					'cta_text'   => 'تصفح الآن',
					'cat_slug'   => 'cookware',
					'custom_url' => '',
					'tone'       => 'tile--dark',
					'image_id'   => 0,
					'enabled'    => true,
				),
			),
			'new_rail' => array(
				'title'    => 'وصل حديثًا',
				'subtitle' => 'أحدث ما أضفناه للسنتر',
				'source'   => 'newest',
				'limit'    => 8,
			),
			'hero_ticker' => array(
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

	public static function seed_defaults(): void {
		$current = get_option( self::OPTION_KEY );
		if ( ! is_array( $current ) ) {
			update_option( self::OPTION_KEY, self::defaults(), false );
		}
	}

	public static function get_all(): array {
		$defaults = self::defaults();
		$saved    = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$merged = array();
		foreach ( $defaults as $section => $def_val ) {
			if ( 'promo_slides' === $section || 'tiles' === $section ) {
				$merged[ $section ] = isset( $saved[ $section ] ) && is_array( $saved[ $section ] ) && ! empty( $saved[ $section ] )
					? array_values( $saved[ $section ] )
					: $def_val;
			} elseif ( isset( $saved[ $section ] ) && is_array( $saved[ $section ] ) ) {
				$merged[ $section ] = wp_parse_args( $saved[ $section ], $def_val );
			} else {
				$merged[ $section ] = $def_val;
			}
		}
		return $merged;
	}

	/**
	 * Restore numeric emoji entities if wpdb encoded 4-byte UTF-8 under legacy charset config.
	 */
	public static function decode_emoji_text( string $text ): string {
		if ( '' === $text || false === strpos( $text, '&#' ) ) {
			return $text;
		}
		return (string) preg_replace_callback(
			'/&#x([0-9a-fA-F]{4,6});/',
			static function ( array $m ): string {
				$cp = hexdec( $m[1] );
				if ( $cp >= 0x2000 && $cp <= 0x10FFFF && function_exists( 'mb_chr' ) ) {
					return (string) mb_chr( $cp, 'UTF-8' );
				}
				return $m[0];
			},
			$text
		);
	}

	public static function update_section( string $section, array $data ): array {
		$all = self::get_all();
		if ( array_key_exists( $section, $all ) ) {
			$all[ $section ] = $data;
			update_option( self::OPTION_KEY, $all, false );
		}
		return $all;
	}

	/**
	 * Idempotent migration: create "الأجهزة الإلكترونية" category at position #1
	 * and seed explicit _an_display_order & _an_show_in_home metadata on existing categories.
	 */
	public static function ensure_default_categories(): void {
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return;
		}

		$electronics = get_term_by( 'slug', 'electronics', 'product_cat' );
		if ( ! $electronics ) {
			$electronics = get_term_by( 'name', 'الأجهزة الإلكترونية', 'product_cat' );
		}

		if ( ! $electronics || is_wp_error( $electronics ) ) {
			$inserted = wp_insert_term(
				'الأجهزة الإلكترونية',
				'product_cat',
				array(
					'slug'        => 'electronics',
					'description' => 'أجهزة كهربائية وإلكترونية عملية للمنزل والمطبخ من سنتر أبو نخرة.',
				)
			);
			if ( ! is_wp_error( $inserted ) && ! empty( $inserted['term_id'] ) ) {
				$elec_id = (int) $inserted['term_id'];
				// Borrow starter appliance image if present until the owner uploads a dedicated one.
				$small_app = get_term_by( 'slug', 'small-appliances', 'product_cat' );
				if ( $small_app instanceof WP_Term ) {
					$ref_thumb = (int) get_term_meta( $small_app->term_id, 'thumbnail_id', true );
					if ( $ref_thumb > 0 ) {
						update_term_meta( $elec_id, 'thumbnail_id', $ref_thumb );
					}
				}
			}
		} else {
			$elec_id = (int) $electronics->term_id;
		}

		$default_order_map = array(
			'electronics'          => 1,
			'cookware'             => 2,
			'kitchen-tools'        => 3,
			'serving-decor'        => 4,
			'storage-furniture'    => 5,
			'cleaning'             => 6,
			'small-appliances'     => 7,
			'home-supplies'        => 8,
			'storage-organization' => 9,
			'tableware'            => 10,
		);

		$all_cats = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
				'orderby'    => 'term_id',
				'order'      => 'ASC',
			)
		);

		if ( ! is_wp_error( $all_cats ) ) {
			$fallback_idx = 20;
			foreach ( $all_cats as $cat ) {
				$existing_ord = get_term_meta( $cat->term_id, self::META_ORDER, true );
				if ( '' === $existing_ord || ! is_numeric( $existing_ord ) ) {
					$ord = $default_order_map[ $cat->slug ] ?? $fallback_idx++;
					update_term_meta( $cat->term_id, self::META_ORDER, (int) $ord );
					update_term_meta( $cat->term_id, 'order', (int) $ord );
				}
				if ( '' === get_term_meta( $cat->term_id, self::META_SHOW_HOME, true ) ) {
					update_term_meta( $cat->term_id, self::META_SHOW_HOME, 0 === (int) $cat->parent ? '1' : '0' );
				}
			}
		}

		if ( ! empty( $elec_id ) ) {
			update_term_meta( $elec_id, self::META_ORDER, 1 );
			update_term_meta( $elec_id, 'order', 1 );
			update_term_meta( $elec_id, self::META_SHOW_HOME, '1' );
		}

		update_option( self::CATS_SEED_FLAG, '1', false );
	}

	/**
	 * Fetch WooCommerce product categories sorted stably by custom display order (1, 2, 3...).
	 */
	public static function get_ordered_categories( bool $top_level_only = false, bool $home_only = false ): array {
		$query_args = array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			'orderby'    => 'term_id',
			'order'      => 'ASC',
		);
		if ( $top_level_only ) {
			$query_args['parent'] = 0;
		}
		$terms = get_terms( $query_args );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return array();
		}

		$list = array();
		foreach ( $terms as $term ) {
			if ( ! $term instanceof WP_Term ) {
				continue;
			}
			if ( $home_only ) {
				$show = get_term_meta( $term->term_id, self::META_SHOW_HOME, true );
				if ( '0' === $show || ( '' === $show && 0 !== (int) $term->parent ) ) {
					continue;
				}
			}
			$list[] = $term;
		}

		usort(
			$list,
			static function ( WP_Term $a, WP_Term $b ): int {
				$oa = get_term_meta( $a->term_id, self::META_ORDER, true );
				$ob = get_term_meta( $b->term_id, self::META_ORDER, true );
				$ia = ( '' !== $oa && is_numeric( $oa ) ) ? (int) $oa : 9999;
				$ib = ( '' !== $ob && is_numeric( $ob ) ) ? (int) $ob : 9999;
				if ( $ia === $ib ) {
					return $a->term_id <=> $b->term_id;
				}
				return $ia <=> $ib;
			}
		);

		return $list;
	}

	/**
	 * Save category position cleanly without duplicate colliding slots.
	 */
	public static function set_category_order( int $term_id, int $target_pos ): void {
		$target_pos = max( 1, $target_pos );
		$term       = get_term( $term_id, 'product_cat' );
		if ( ! $term instanceof WP_Term ) {
			return;
		}

		$ordered = self::get_ordered_categories( false, false );
		$others  = array();
		foreach ( $ordered as $item ) {
			if ( (int) $item->term_id !== $term_id ) {
				$others[] = (int) $item->term_id;
			}
		}

		$idx    = min( $target_pos - 1, count( $others ) );
		array_splice( $others, $idx, 0, array( $term_id ) );

		foreach ( $others as $i => $tid ) {
			$pos = $i + 1;
			update_term_meta( $tid, self::META_ORDER, $pos );
			update_term_meta( $tid, 'order', $pos );
			clean_term_cache( $tid, 'product_cat' );
		}
	}

	/**
	 * Safely handle single uploaded image from WP admin forms and return attachment ID (0 on empty/error).
	 */
	public static function handle_image_upload( string $file_key, int $post_id = 0 ): int {
		if ( empty( $_FILES[ $file_key ]['name'] ) || 0 !== (int) ( $_FILES[ $file_key ]['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			return 0;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$checked = wp_check_filetype_and_ext(
			$_FILES[ $file_key ]['tmp_name'],
			sanitize_file_name( $_FILES[ $file_key ]['name'] ),
			array(
				'jpg|jpeg' => 'image/jpeg',
				'png'      => 'image/png',
				'webp'     => 'image/webp',
				'gif'      => 'image/gif',
			)
		);
		if ( empty( $checked['type'] ) ) {
			return 0;
		}

		$att_id = media_handle_upload( $file_key, $post_id );
		return ( ! is_wp_error( $att_id ) && $att_id > 0 ) ? (int) $att_id : 0;
	}
}
