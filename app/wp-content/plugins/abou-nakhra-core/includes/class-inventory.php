<?php
/**
 * Inventory Control, Stock Ledger & Atomic Concurrency Protection.
 * WooCommerce remains the primary inventory source of truth.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_Inventory {

	public static function init(): void {
		// Server-side cart & checkout validation.
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_add_to_cart' ), 20, 4 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'validate_cart_stock' ) );
		add_action( 'woocommerce_checkout_process', array( __CLASS__, 'validate_checkout_stock' ) );

		// Atomic concurrent reservation during order creation / reduction.
		add_action( 'woocommerce_checkout_order_created', array( __CLASS__, 'reserve_order_stock_atomically' ), 5, 1 );
		add_filter( 'woocommerce_can_reduce_order_stock', array( __CLASS__, 'guard_duplicate_stock_reduction' ), 10, 2 );
		add_filter( 'woocommerce_can_restore_order_stock', array( __CLASS__, 'guard_duplicate_stock_restoration' ), 10, 2 );

		// Log WooCommerce stock reductions & restorations cleanly (HPOS-safe).
		add_action( 'woocommerce_reduce_order_stock', array( __CLASS__, 'after_wc_reduce_stock' ), 20, 1 );
		add_action( 'woocommerce_restore_order_stock', array( __CLASS__, 'after_wc_restore_stock' ), 20, 1 );

		// Automatic stock restoration on cancel/fail/refund at priority 5 (runs once before WC core hook).
		add_action( 'woocommerce_order_status_cancelled', array( __CLASS__, 'maybe_restore_stock_for_order' ), 5, 2 );
		add_action( 'woocommerce_order_status_failed', array( __CLASS__, 'maybe_restore_stock_for_order' ), 5, 2 );
		add_action( 'woocommerce_order_status_refunded', array( __CLASS__, 'maybe_restore_stock_for_order' ), 5, 2 );
	}

	private static function invalidate_product_caches( int $product_id ): void {
		wc_delete_product_transients( $product_id );
		wp_cache_delete( $product_id, 'post_meta' );
		clean_post_cache( $product_id );
		if ( class_exists( '\Automattic\WooCommerce\Internal\Caches\ProductCache' ) && function_exists( 'wc_get_container' ) ) {
			try {
				$pc = wc_get_container()->get( \Automattic\WooCommerce\Internal\Caches\ProductCache::class );
				if ( $pc && method_exists( $pc, 'remove' ) ) {
					$pc->remove( $product_id );
				}
			} catch ( \Throwable $e ) {
				// Ignore if container cache disabled.
			}
		}
	}

	public static function validate_add_to_cart( bool $passed, int $product_id, int $quantity, int $variation_id = 0 ): bool {
		if ( ! $passed ) {
			return false;
		}
		$target_id = $variation_id > 0 ? $variation_id : $product_id;
		$product   = wc_get_product( $target_id );
		if ( ! $product ) {
			return false;
		}
		if ( ! $product->is_in_stock() ) {
			wc_add_notice( sprintf( 'المنتج "%s" غير متوفر حالياً في المخزون.', $product->get_name() ), 'error' );
			return false;
		}
		if ( $product->managing_stock() && ! $product->backorders_allowed() ) {
			$in_cart = 0;
			if ( WC()->cart ) {
				foreach ( WC()->cart->get_cart() as $item ) {
					$item_target = ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : (int) $item['product_id'];
					if ( $item_target === $target_id ) {
						$in_cart += (int) $item['quantity'];
					}
				}
			}
			$avail = (int) $product->get_stock_quantity();
			if ( ( $in_cart + $quantity ) > $avail ) {
				wc_add_notice(
					sprintf( 'الكمية المتاحة من "%s" هي %d قطعة فقط.', $product->get_name(), max( 0, $avail ) ),
					'error'
				);
				return false;
			}
		}
		return true;
	}

	public static function validate_cart_stock(): void {
		if ( ! WC()->cart ) {
			return;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			$product = $item['data'] ?? null;
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$qty = (int) $item['quantity'];
			if ( ! $product->is_in_stock() ) {
				wc_add_notice( sprintf( 'عذراً، المنتج "%s" نفد من المخزون.', $product->get_name() ), 'error' );
				continue;
			}
			if ( $product->managing_stock() && ! $product->backorders_allowed() ) {
				$fresh = wc_get_product( $product->get_id() );
				$avail = $fresh ? (int) $fresh->get_stock_quantity() : 0;
				if ( $qty > $avail ) {
					wc_add_notice(
						sprintf( 'الكمية المطلوبة من "%s" (%d) تتجاوز المتاح حالياً (%d).', $product->get_name(), $qty, max( 0, $avail ) ),
						'error'
					);
				}
			}
		}
	}

	public static function validate_checkout_stock(): void {
		self::validate_cart_stock();
	}

	/**
	 * Atomic row-locked reservation for all items in a WC_Order.
	 * Prevents overselling during simultaneous checkouts or WhatsApp order submissions.
	 *
	 * @throws Exception When stock is insufficient under lock.
	 */
	public static function reserve_order_stock_atomically( WC_Order $order, string $source = 'checkout' ): void {
		if ( 'yes' === $order->get_meta( '_an_stock_deducted', true ) ) {
			return;
		}

		global $wpdb;
		$items_to_lock = array();
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$qty = (int) $item->get_quantity();
			if ( $qty <= 0 ) {
				continue;
			}
			$target_id = $item->get_variation_id() > 0 ? (int) $item->get_variation_id() : (int) $item->get_product_id();
			$product   = wc_get_product( $target_id );
			if ( ! $product || ! $product->managing_stock() || $product->backorders_allowed() ) {
				continue;
			}
			$items_to_lock[ $target_id ] = ( $items_to_lock[ $target_id ] ?? 0 ) + $qty;
		}

		if ( empty( $items_to_lock ) ) {
			return;
		}

		// Consistent ascending ID lock order prevents MySQL deadlocks.
		ksort( $items_to_lock );

		$wpdb->query( 'START TRANSACTION' );
		$deducted = array();

		try {
			foreach ( $items_to_lock as $target_id => $qty ) {
				$lookup_table = $wpdb->prefix . 'wc_product_meta_lookup';
				$row          = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT pm.meta_value AS stock_val
						 FROM {$wpdb->postmeta} pm
						 WHERE pm.post_id = %d AND pm.meta_key = '_stock'
						 LIMIT 1 FOR UPDATE",
						$target_id
					)
				);

				$current_stock = $row ? (int) round( (float) $row->stock_val ) : 0;
				if ( $current_stock < $qty ) {
					$prod_obj = wc_get_product( $target_id );
					$pname    = $prod_obj ? $prod_obj->get_name() : ( '#' . $target_id );
					throw new Exception( sprintf( 'عذراً، نفدت الكمية المطلوبة من "%s" (المتاح: %d).', $pname, max( 0, $current_stock ) ) );
				}

				$new_stock = $current_stock - $qty;

				// Atomic conditional update directly in DB.
				$updated = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->postmeta}
						 SET meta_value = %s
						 WHERE post_id = %d AND meta_key = '_stock' AND CAST(meta_value AS SIGNED) >= %d",
						(string) $new_stock,
						$target_id,
						$qty
					)
				);

				if ( ! $updated ) {
					throw new Exception( 'تعذر حجز المخزون بسبب تزامن طلبات أخرى. يرجى تحديث السلة والمحاولة مجدداً.' );
				}

				$stock_status = $new_stock > 0 ? 'instock' : 'outofstock';
				$wpdb->update(
					$wpdb->postmeta,
					array( 'meta_value' => $stock_status ),
					array( 'post_id' => $target_id, 'meta_key' => '_stock_status' ),
					array( '%s' ),
					array( '%d', '%s' )
				);
				$wpdb->update(
					$lookup_table,
					array(
						'stock_quantity' => $new_stock,
						'stock_status'   => $stock_status,
					),
					array( 'product_id' => $target_id ),
					array( '%d', '%s' ),
					array( '%d' )
				);

				$deducted[] = array(
					'target_id' => $target_id,
					'prev'      => $current_stock,
					'delta'     => -$qty,
					'new'       => $new_stock,
				);
			}

			$wpdb->query( 'COMMIT' );
		} catch ( Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			throw $e;
		}

		// Clear caches & record movement ledger after commit.
		foreach ( $deducted as $entry ) {
			self::invalidate_product_caches( $entry['target_id'] );
			$prod = wc_get_product( $entry['target_id'] );
			$pid  = $prod && $prod->is_type( 'variation' ) ? $prod->get_parent_id() : $entry['target_id'];
			$vid  = $prod && $prod->is_type( 'variation' ) ? $entry['target_id'] : 0;

			self::log_movement(
				$pid,
				$vid,
				$prod ? (string) $prod->get_sku() : '',
				$entry['prev'],
				$entry['delta'],
				$entry['new'],
				'حجز مخزون لطلب #' . $order->get_order_number(),
				'خصم ذري آمن عند إنشاء الطلب',
				$order->get_id(),
				$source
			);

			// Also mark line item _reduced_stock so WooCommerce stays 100% synced.
			foreach ( $order->get_items() as $item ) {
				if ( $item instanceof WC_Order_Item_Product ) {
					$tid = $item->get_variation_id() > 0 ? (int) $item->get_variation_id() : (int) $item->get_product_id();
					if ( $tid === $entry['target_id'] ) {
						$item->add_meta_data( '_reduced_stock', abs( $entry['delta'] ), true );
						$item->save();
					}
				}
			}
		}

		$order->update_meta_data( '_an_stock_deducted', 'yes' );
		$order->update_meta_data( '_an_stock_restored', 'no' );
		$order->update_meta_data( '_order_stock_reduced', 'yes' );
		$order->get_data_store()->set_stock_reduced( $order->get_id(), true );
		$order->add_order_note( 'تم خصم وحجز المخزون ذرياً ومنع البيع الزائد.' );
		$order->save();
	}

	public static function guard_duplicate_stock_reduction( bool $can_reduce, WC_Order $order ): bool {
		$fresh = wc_get_order( $order->get_id() );
		if ( $fresh && 'yes' === $fresh->get_meta( '_an_stock_deducted', true ) ) {
			return false;
		}
		return $can_reduce;
	}

	public static function guard_duplicate_stock_restoration( bool $can_restore, WC_Order $order ): bool {
		$fresh = wc_get_order( $order->get_id() );
		$check = $fresh ?: $order;
		if ( 'yes' === $check->get_meta( '_an_stock_restored', true ) ) {
			return false;
		}
		if ( 'yes' !== $check->get_meta( '_an_stock_deducted', true ) && 'yes' !== $check->get_meta( '_order_stock_reduced', true ) ) {
			return false;
		}
		return $can_restore;
	}

	public static function after_wc_reduce_stock( WC_Order $order ): void {
		if ( 'yes' === $order->get_meta( '_an_stock_deducted', true ) ) {
			return;
		}
		$order->update_meta_data( '_an_stock_deducted', 'yes' );
		$order->update_meta_data( '_an_stock_restored', 'no' );
		$order->get_data_store()->set_stock_reduced( $order->get_id(), true );
		$order->save();
	}

	public static function after_wc_restore_stock( WC_Order $order ): void {
		if ( 'yes' === $order->get_meta( '_an_stock_restored', true ) ) {
			return;
		}
		$order->update_meta_data( '_an_stock_restored', 'yes' );
		$order->update_meta_data( '_an_stock_deducted', 'no' );
		$order->get_data_store()->set_stock_reduced( $order->get_id(), false );
		$order->save();
	}

	/**
	 * Idempotently restore stock when an order is cancelled, failed, or refunded.
	 */
	public static function maybe_restore_stock_for_order( int $order_id, ?WC_Order $order = null ): void {
		$fresh_order = wc_get_order( $order_id );
		if ( ! $fresh_order instanceof WC_Order ) {
			return;
		}
		$fresh_order->read_meta_data( true );

		if ( 'yes' === $fresh_order->get_meta( '_an_stock_restored', true ) ) {
			return;
		}
		$wc_reduced = (bool) $fresh_order->get_data_store()->get_stock_reduced( $order_id );
		if ( ! $wc_reduced && 'yes' !== $fresh_order->get_meta( '_an_stock_deducted', true ) ) {
			return;
		}

		// Mark restored BEFORE updating stock so any re-entrant or parallel hook sees restored=yes.
		$fresh_order->update_meta_data( '_an_stock_restored', 'yes' );
		$fresh_order->update_meta_data( '_an_stock_deducted', 'no' );
		$fresh_order->update_meta_data( '_order_stock_reduced', 'no' );
		$fresh_order->get_data_store()->set_stock_reduced( $order_id, false );
		$fresh_order->save();

		$restored_any = false;
		foreach ( $fresh_order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$qty_reduced = (int) $item->get_meta( '_reduced_stock', true );
			$qty         = $qty_reduced > 0 ? $qty_reduced : (int) $item->get_quantity();
			if ( $qty <= 0 ) {
				continue;
			}
			$target_id = $item->get_variation_id() > 0 ? (int) $item->get_variation_id() : (int) $item->get_product_id();
			self::invalidate_product_caches( $target_id );
			$product = wc_get_product( $target_id );
			if ( ! $product || ! $product->managing_stock() ) {
				continue;
			}

			$prev_qty = (int) $product->get_stock_quantity();
			$new_qty  = wc_update_product_stock( $product, $qty, 'increase' );
			self::invalidate_product_caches( $target_id );

			if ( ! is_wp_error( $new_qty ) && null !== $new_qty ) {
				$restored_any = true;
				$item->delete_meta_data( '_reduced_stock' );
				$item->save();

				self::log_movement(
					$product->is_type( 'variation' ) ? $product->get_parent_id() : $target_id,
					$product->is_type( 'variation' ) ? $target_id : 0,
					(string) $product->get_sku(),
					$prev_qty,
					$qty,
					(int) $new_qty,
					'إعادة مخزون تلقائية للطلب #' . $fresh_order->get_order_number(),
					'استعادة المخزون بعد تغيير الحالة إلى ' . wc_get_order_status_name( $fresh_order->get_status() ),
					$fresh_order->get_id(),
					'cancellation_restore'
				);
			}
		}

		if ( $restored_any ) {
			$fresh_order->add_order_note( 'تمت استعادة كميات المخزون المحجوزة تلقائياً بدون تكرار.' );
			$fresh_order->save();
		}
	}

	/**
	 * Manual adjustment with reason, user attribution & ledger logging.
	 */
	public static function adjust_stock( int $target_id, int $new_qty, string $reason, string $note = '', string $source = 'manual_adjustment' ): array {
		$product = wc_get_product( $target_id );
		if ( ! $product ) {
			return array( 'ok' => false, 'error' => 'المنتج غير موجود.' );
		}

		$new_qty  = max( 0, $new_qty );
		$prev_qty = $product->managing_stock() ? (int) $product->get_stock_quantity() : 0;

		$product->set_manage_stock( true );
		$product->set_stock_quantity( $new_qty );
		$product->set_stock_status( $new_qty > 0 ? 'instock' : 'outofstock' );
		$product->save();
		self::invalidate_product_caches( $target_id );

		$pid = $product->is_type( 'variation' ) ? $product->get_parent_id() : $target_id;
		$vid = $product->is_type( 'variation' ) ? $target_id : 0;

		self::log_movement(
			$pid,
			$vid,
			(string) $product->get_sku(),
			$prev_qty,
			$new_qty - $prev_qty,
			$new_qty,
			$reason,
			$note,
			0,
			$source
		);

		return array(
			'ok'       => true,
			'prev_qty' => $prev_qty,
			'new_qty'  => $new_qty,
		);
	}

	public static function log_movement(
		int $product_id,
		int $variation_id,
		string $sku,
		?int $previous_qty,
		int $qty_delta,
		?int $new_qty,
		string $reason,
		string $note = '',
		int $order_id = 0,
		string $source = 'manual'
	): void {
		global $wpdb;
		$table = $wpdb->prefix . 'an_stock_movements';
		$wpdb->insert(
			$table,
			array(
				'product_id'   => $product_id,
				'variation_id' => $variation_id,
				'sku'          => sanitize_text_field( $sku ),
				'previous_qty' => $previous_qty,
				'qty_delta'    => $qty_delta,
				'new_qty'      => $new_qty,
				'reason'       => sanitize_text_field( $reason ),
				'note'         => sanitize_textarea_field( $note ),
				'order_id'     => $order_id,
				'user_id'      => get_current_user_id(),
				'source'       => sanitize_key( $source ),
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%s', '%s' )
		);
	}

	public static function get_movements( int $limit = 100, int $product_id = 0 ): array {
		global $wpdb;
		$table = $wpdb->prefix . 'an_stock_movements';
		if ( $product_id > 0 ) {
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT m.*, u.display_name AS user_name
					 FROM {$table} m
					 LEFT JOIN {$wpdb->users} u ON u.ID = m.user_id
					 WHERE m.product_id = %d OR m.variation_id = %d
					 ORDER BY m.id DESC LIMIT %d",
					$product_id,
					$product_id,
					$limit
				),
				ARRAY_A
			) ?: array();
		}
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.*, u.display_name AS user_name
				 FROM {$table} m
				 LEFT JOIN {$wpdb->users} u ON u.ID = m.user_id
				 ORDER BY m.id DESC LIMIT %d",
				$limit
			),
			ARRAY_A
		) ?: array();
	}

	public static function get_low_stock_products( int $limit = 50 ): array {
		$threshold = (int) Abou_Nakhra_Store_Settings::get( 'low_stock_threshold', 5 );
		global $wpdb;
		$lookup = $wpdb->prefix . 'wc_product_meta_lookup';
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID AS product_id, p.post_title, l.sku, l.stock_quantity, l.stock_status
				 FROM {$lookup} l
				 INNER JOIN {$wpdb->posts} p ON p.ID = l.product_id
				 WHERE p.post_status = 'publish'
				   AND l.stock_quantity IS NOT NULL
				   AND l.stock_quantity <= %d
				 ORDER BY l.stock_quantity ASC
				 LIMIT %d",
				$threshold,
				$limit
			),
			ARRAY_A
		) ?: array();
	}
}
