<?php
/**
 * Configurable Egyptian Shipping Zones & Store Pickup (no invented prices).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_Shipping {

	public const ZONES_OPTION = 'abou_nakhra_shipping_zones';

	public static function default_zones(): array {
		return array(
			array(
				'id'             => 'store_pickup',
				'name'           => 'استلام من السنتر — أول شارع التلفزيون',
				'type'           => 'pickup',
				'enabled'        => true,
				'governorates'   => array(),
				'cost'           => 0.0,
				'price_set'      => true,
				'free_threshold' => 0.0,
				'notes'          => 'استلام مباشر من الفرع (10 صباحًا – 10 مساءً عدا الجمعة)',
			),
			array(
				'id'             => 'inside_city',
				'name'           => 'التوصيل داخل المدينة',
				'type'           => 'delivery',
				'enabled'        => true,
				'governorates'   => array( 'EG-LX' ),
				'cost'           => null, // Admin sets actual fee in Dashboard; never fabricated.
				'price_set'      => false,
				'free_threshold' => 0.0,
				'notes'          => 'يُحدد سعر الشحن من لوحة الإدارة أو يُنسق عند تأكيد الطلب',
			),
			array(
				'id'             => 'egypt_governorates',
				'name'           => 'شحن باقي محافظات مصر',
				'type'           => 'delivery',
				'enabled'        => true,
				'governorates'   => array( 'EG-C', 'EG-GZ', 'EG-ALX', 'EG-ASN', 'EG-AST', 'EG-SHG', 'EG-KN', 'EG-BA' ),
				'cost'           => null,
				'price_set'      => false,
				'free_threshold' => 0.0,
				'notes'          => 'يُحدد سعر الشحن من لوحة الإدارة حسب المحافظة',
			),
		);
	}

	public static function seed_default_zones(): void {
		if ( false === get_option( self::ZONES_OPTION ) ) {
			update_option( self::ZONES_OPTION, self::default_zones(), false );
		}
	}

	public static function get_zones( bool $only_enabled = false ): array {
		$zones = get_option( self::ZONES_OPTION );
		if ( ! is_array( $zones ) ) {
			$zones = self::default_zones();
		}
		if ( $only_enabled ) {
			$zones = array_values(
				array_filter(
					$zones,
					static fn( $z ) => ! empty( $z['enabled'] )
				)
			);
		}
		return $zones;
	}

	public static function save_zones( array $zones ): array {
		$sanitized = array();
		foreach ( $zones as $zone ) {
			if ( empty( $zone['name'] ) ) {
				continue;
			}
			$id = ! empty( $zone['id'] ) ? sanitize_key( (string) $zone['id'] ) : sanitize_key( 'zone_' . wp_generate_password( 6, false, false ) );
			$type = ( isset( $zone['type'] ) && 'pickup' === $zone['type'] ) ? 'pickup' : 'delivery';
			$raw_cost = $zone['cost'] ?? '';
			$price_set = ( '' !== $raw_cost && null !== $raw_cost && is_numeric( $raw_cost ) );
			$cost = $price_set ? max( 0.0, (float) $raw_cost ) : null;
			if ( 'pickup' === $type && ! $price_set ) {
				$cost      = 0.0;
				$price_set = true;
			}

			$govs = array();
			if ( ! empty( $zone['governorates'] ) && is_array( $zone['governorates'] ) ) {
				foreach ( $zone['governorates'] as $g ) {
					$govs[] = sanitize_text_field( (string) $g );
				}
			}

			$sanitized[] = array(
				'id'             => $id,
				'name'           => sanitize_text_field( (string) $zone['name'] ),
				'type'           => $type,
				'enabled'        => ! empty( $zone['enabled'] ),
				'governorates'   => array_values( array_unique( $govs ) ),
				'cost'           => $cost,
				'price_set'      => $price_set,
				'free_threshold' => max( 0.0, (float) ( $zone['free_threshold'] ?? 0 ) ),
				'notes'          => sanitize_text_field( (string) ( $zone['notes'] ?? '' ) ),
			);
		}
		update_option( self::ZONES_OPTION, $sanitized, false );
		return $sanitized;
	}

	public static function resolve_zone_rate( string $zone_id, string $governorate, float $subtotal ): ?array {
		$zones = self::get_zones( true );
		if ( empty( $zones ) ) {
			return null;
		}
		$selected = null;
		foreach ( $zones as $z ) {
			if ( '' !== $zone_id && $z['id'] === $zone_id ) {
				$selected = $z;
				break;
			}
		}
		if ( null === $selected && '' !== $governorate ) {
			foreach ( $zones as $z ) {
				if ( 'delivery' === $z['type'] && in_array( $governorate, (array) $z['governorates'], true ) ) {
					$selected = $z;
					break;
				}
			}
		}
		if ( null === $selected ) {
			$selected = $zones[0];
		}

		$cost = ( ! empty( $selected['price_set'] ) && is_numeric( $selected['cost'] ) ) ? (float) $selected['cost'] : 0.0;
		$free = (float) ( $selected['free_threshold'] ?? 0 );
		if ( $free > 0 && $subtotal >= $free ) {
			$cost = 0.0;
		}

		$label = $selected['name'];
		if ( empty( $selected['price_set'] ) && 'delivery' === $selected['type'] ) {
			$label .= ' (يُحدد السعر عند التأكيد)';
		} elseif ( 0.0 === $cost && 'delivery' === $selected['type'] && $free > 0 && $subtotal >= $free ) {
			$label .= ' (شحن مجاني)';
		}

		return array(
			'id'        => $selected['id'],
			'label'     => $label,
			'cost'      => $cost,
			'price_set' => ! empty( $selected['price_set'] ),
			'type'      => $selected['type'],
		);
	}

	public static function init(): void {
		add_action( 'woocommerce_shipping_init', array( __CLASS__, 'load_shipping_method' ) );
		add_filter( 'woocommerce_shipping_methods', array( __CLASS__, 'register_shipping_method' ) );
	}

	public static function load_shipping_method(): void {
		require_once ABOU_NAKHRA_CORE_DIR . 'includes/class-shipping-method.php';
	}

	public static function register_shipping_method( array $methods ): array {
		$methods['abou_nakhra_shipping'] = 'WC_Shipping_Abou_Nakhra';
		return $methods;
	}
}
