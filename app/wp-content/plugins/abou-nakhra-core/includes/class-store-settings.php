<?php
/**
 * Central Store Settings & Helpers for سنتر أبو نخرة.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_Store_Settings {

	public const OPTION_KEY = 'abou_nakhra_store_settings';

	public static function defaults(): array {
		return array(
			'store_name_ar'          => 'سنتر أبو نخرة',
			'store_name_en'          => 'Abou Nakhra Store',
			'address_ar'             => 'سنتر أبو نخرة - أول شارع التلفزيون - بجوار بنك مصر الإسلامي.',
			'address_en'             => 'Abou Nakhra Center - First of Television St - Next to Banque Misr Islamic.',
			'hours_ar'               => 'يومياً من 10 صباحًا – 10 مساءً (الإجازة الأسبوعية: الجمعة)',
			'hours_en'               => 'Daily 10 AM – 10 PM (Weekly holiday: Friday)',
			'weekly_holiday'         => 'الجمعة',
			'announcement_enabled'   => true,
			'announcement_text'      => 'الشحن داخل أسوان فقط حالياً',
			'whatsapp_numbers'       => array( '+201030820303', '+201060636979' ),
			'whatsapp_default'       => '+201030820303',
			'telegram_url'           => 'https://t.me/abonakrh',
			'facebook_url'           => '',
			'instagram_url'          => '',
			'tiktok_url'             => '',
			'low_stock_threshold'    => 5,
			'out_of_stock_behavior'  => 'hide_buy_show_badge',
			'login_max_attempts'     => 6,
			'login_lockout_minutes'  => 15,
			'paymob_enabled'         => false,
			'paymob_test_mode'       => true,
			'paymob_api_key'         => '',
			'paymob_integration_id'  => '',
			'paymob_iframe_id'       => '',
			'paymob_hmac_secret'     => '',
		);
	}

	public static function seed_defaults(): void {
		$current = get_option( self::OPTION_KEY );
		if ( ! is_array( $current ) ) {
			update_option( self::OPTION_KEY, self::defaults(), false );
		} else {
			update_option( self::OPTION_KEY, wp_parse_args( $current, self::defaults() ), false );
		}
	}

	public static function get_all(): array {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::defaults() );
	}

	public static function get( string $key, $fallback = null ) {
		$all = self::get_all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	public static function update( array $new_values ): array {
		$current = self::get_all();
		$clean   = array();

		$text_fields = array(
			'store_name_ar',
			'store_name_en',
			'address_ar',
			'address_en',
			'hours_ar',
			'hours_en',
			'weekly_holiday',
			'announcement_text',
			'out_of_stock_behavior',
			'paymob_integration_id',
			'paymob_iframe_id',
		);

		foreach ( $text_fields as $field ) {
			if ( isset( $new_values[ $field ] ) ) {
				$clean[ $field ] = sanitize_text_field( wp_unslash( (string) $new_values[ $field ] ) );
			}
		}

		$url_fields = array( 'telegram_url', 'facebook_url', 'instagram_url', 'tiktok_url' );
		foreach ( $url_fields as $field ) {
			if ( isset( $new_values[ $field ] ) ) {
				$val             = trim( (string) wp_unslash( $new_values[ $field ] ) );
				$clean[ $field ] = '' === $val ? '' : esc_url_raw( $val );
			}
		}

		if ( isset( $new_values['whatsapp_numbers'] ) ) {
			$raw_nums = is_array( $new_values['whatsapp_numbers'] )
				? $new_values['whatsapp_numbers']
				: preg_split( '/[\r\n,]+/', (string) wp_unslash( $new_values['whatsapp_numbers'] ) );

			$valid_nums = array();
			foreach ( (array) $raw_nums as $num ) {
				$normalized = self::normalize_eg_phone( (string) $num );
				if ( '' !== $normalized ) {
					$valid_nums[] = $normalized;
				}
			}
			$valid_nums = array_values( array_unique( $valid_nums ) );
			if ( ! empty( $valid_nums ) ) {
				$clean['whatsapp_numbers'] = $valid_nums;
			}
		}

		if ( isset( $new_values['whatsapp_default'] ) ) {
			$def = self::normalize_eg_phone( (string) wp_unslash( $new_values['whatsapp_default'] ) );
			if ( '' !== $def ) {
				$clean['whatsapp_default'] = $def;
			}
		}

		foreach ( array( 'low_stock_threshold', 'login_max_attempts', 'login_lockout_minutes' ) as $int_field ) {
			if ( isset( $new_values[ $int_field ] ) ) {
				$clean[ $int_field ] = max( 1, absint( $new_values[ $int_field ] ) );
			}
		}

		if ( array_key_exists( 'announcement_enabled', $new_values ) ) {
			$clean['announcement_enabled'] = (bool) $new_values['announcement_enabled'];
		}
		if ( array_key_exists( 'paymob_enabled', $new_values ) ) {
			$clean['paymob_enabled'] = (bool) $new_values['paymob_enabled'];
		}
		if ( array_key_exists( 'paymob_test_mode', $new_values ) ) {
			$clean['paymob_test_mode'] = (bool) $new_values['paymob_test_mode'];
		}

		// Preserve secret fields unless explicitly replaced with a non-empty, non-masked string.
		foreach ( array( 'paymob_api_key', 'paymob_hmac_secret' ) as $secret_field ) {
			if ( isset( $new_values[ $secret_field ] ) ) {
				$raw_secret = trim( (string) wp_unslash( $new_values[ $secret_field ] ) );
				if ( '' !== $raw_secret && false === strpos( $raw_secret, '••••' ) ) {
					$clean[ $secret_field ] = sanitize_text_field( $raw_secret );
				}
			}
		}

		$merged = wp_parse_args( $clean, $current );
		if ( ! in_array( $merged['whatsapp_default'], $merged['whatsapp_numbers'], true ) && ! empty( $merged['whatsapp_numbers'] ) ) {
			$merged['whatsapp_default'] = $merged['whatsapp_numbers'][0];
		}

		update_option( self::OPTION_KEY, $merged, false );

		// Sync low-stock threshold with WooCommerce core setting.
		update_option( 'woocommerce_notify_low_stock_amount', (string) $merged['low_stock_threshold'] );

		return $merged;
	}

	public static function normalize_eg_phone( string $phone ): string {
		$digits = preg_replace( '/\D+/', '', trim( $phone ) );
		if ( '' === $digits ) {
			return '';
		}
		if ( str_starts_with( $digits, '0020' ) ) {
			$digits = substr( $digits, 2 );
		}
		if ( str_starts_with( $digits, '01' ) && 11 === strlen( $digits ) ) {
			$digits = '20' . substr( $digits, 1 );
		} elseif ( str_starts_with( $digits, '1' ) && 10 === strlen( $digits ) ) {
			$digits = '20' . $digits;
		}
		if ( ! preg_match( '/^201[0125]\d{8}$/', $digits ) ) {
			return '';
		}
		return '+' . $digits;
	}

	public static function is_valid_eg_phone( string $phone ): bool {
		return '' !== self::normalize_eg_phone( $phone );
	}

	public static function format_egp( float $amount ): string {
		$decimals = ( floor( $amount ) === $amount ) ? 0 : 2;
		return number_format_i18n( $amount, $decimals ) . ' ج.م';
	}

	public static function mask_secret( string $secret ): string {
		if ( '' === $secret ) {
			return '';
		}
		$len = strlen( $secret );
		if ( $len <= 6 ) {
			return str_repeat( '•', $len );
		}
		return '••••••••' . substr( $secret, -4 );
	}
}
