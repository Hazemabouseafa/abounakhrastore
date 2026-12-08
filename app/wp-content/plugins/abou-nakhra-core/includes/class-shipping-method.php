<?php
/**
 * WooCommerce Shipping Method implementation for سنتر أبو نخرة.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WC_Shipping_Abou_Nakhra' ) && class_exists( 'WC_Shipping_Method' ) ) {
	class WC_Shipping_Abou_Nakhra extends WC_Shipping_Method {
		public function __construct( $instance_id = 0 ) {
			$this->id                 = 'abou_nakhra_shipping';
			$this->instance_id        = absint( $instance_id );
			$this->method_title       = 'مناطق شحن سنتر أبو نخرة';
			$this->method_description = 'حساب تكلفة الشحن والاستلام من السنتر وفق المناطق المحددة في لوحة التحكم.';
			$this->supports           = array( 'shipping-zones', 'instance-settings' );
			$this->enabled            = 'yes';
			$this->title              = 'الشحن والاستلام';
		}

		public function calculate_shipping( $package = array() ): void {
			$state    = $package['destination']['state'] ?? '';
			$subtotal = (float) ( $package['contents_cost'] ?? 0 );
			$zones    = Abou_Nakhra_Shipping::get_zones( true );

			foreach ( $zones as $zone ) {
				if ( 'delivery' === $zone['type'] && ! empty( $zone['governorates'] ) && '' !== $state ) {
					if ( ! in_array( $state, (array) $zone['governorates'], true ) ) {
						continue;
					}
				}
				$calc = Abou_Nakhra_Shipping::resolve_zone_rate( $zone['id'], $state, $subtotal );
				if ( $calc ) {
					$this->add_rate(
						array(
							'id'    => $this->id . ':' . $zone['id'],
							'label' => $calc['label'],
							'cost'  => $calc['cost'],
						)
					);
				}
			}
		}
	}
}
