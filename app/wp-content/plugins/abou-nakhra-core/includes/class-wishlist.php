<?php
/**
 * Storefront Wishlist (User Meta + Guest Cookie sync).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abou_Nakhra_Wishlist {

	public const COOKIE_NAME = 'an_wishlist_ids';
	public const META_KEY    = '_an_wishlist';

	public static function init(): void {
		add_action( 'wp_login', array( __CLASS__, 'merge_cookie_on_login' ), 10, 2 );
		add_shortcode( 'abou_nakhra_wishlist', array( __CLASS__, 'render_shortcode' ) );
	}

	public static function get_ids(): array {
		$ids = array();
		if ( is_user_logged_in() ) {
			$meta = get_user_meta( get_current_user_id(), self::META_KEY, true );
			if ( is_array( $meta ) ) {
				$ids = $meta;
			}
		} elseif ( ! empty( $_COOKIE[ self::COOKIE_NAME ] ) ) {
			$raw = sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE_NAME ] ) );
			$ids = explode( ',', $raw );
		}

		return array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
	}

	public static function save_ids( array $ids ): array {
		$clean = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), self::META_KEY, $clean );
		}
		if ( ! headers_sent() ) {
			setcookie(
				self::COOKIE_NAME,
				implode( ',', $clean ),
				array(
					'expires'  => time() + ( 30 * DAY_IN_SECONDS ),
					'path'     => COOKIEPATH ?: '/',
					'httponly' => false,
					'samesite' => 'Lax',
				)
			);
		}
		return $clean;
	}

	public static function toggle( int $product_id ): array {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array( 'ok' => false, 'error' => 'المنتج غير موجود.' );
		}
		$ids   = self::get_ids();
		$added = false;
		if ( in_array( $product_id, $ids, true ) ) {
			$ids = array_values( array_diff( $ids, array( $product_id ) ) );
		} else {
			$ids[] = $product_id;
			$added = true;
		}
		$saved = self::save_ids( $ids );

		return array(
			'ok'    => true,
			'added' => $added,
			'ids'   => $saved,
			'count' => count( $saved ),
		);
	}

	public static function merge_cookie_on_login( string $user_login, WP_User $user ): void {
		if ( empty( $_COOKIE[ self::COOKIE_NAME ] ) ) {
			return;
		}
		$cookie_ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE_NAME ] ) ) ) ) );
		$user_ids   = get_user_meta( $user->ID, self::META_KEY, true );
		$user_ids   = is_array( $user_ids ) ? $user_ids : array();
		$merged     = array_values( array_unique( array_merge( $user_ids, $cookie_ids ) ) );
		update_user_meta( $user->ID, self::META_KEY, $merged );
	}

	public static function render_shortcode(): string {
		$ids = self::get_ids();
		ob_start();
		if ( empty( $ids ) ) {
			?>
			<div class="empty card">
				<div class="empty__icon" aria-hidden="true">♡</div>
				<h2 class="empty__title">قائمة المفضلة فارغة</h2>
				<p class="empty__text">أضف المنتجات التي تعجبك لحفظها والرجوع إليها بسهولة في أي وقت.</p>
				<div class="empty__actions">
					<a class="btn btn--primary" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">تصفح المنتجات</a>
				</div>
			</div>
			<?php
			return (string) ob_get_clean();
		}

		$products = wc_get_products(
			array(
				'include' => $ids,
				'limit'   => count( $ids ),
				'status'  => 'publish',
			)
		);
		echo '<div class="pgrid">';
		foreach ( $products as $product ) {
			if ( function_exists( 'abou_nakhra_render_product_card' ) ) {
				abou_nakhra_render_product_card( $product );
			} else {
				echo '<div class="card"><a href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $product->get_name() ) . '</a></div>';
			}
		}
		echo '</div>';
		return (string) ob_get_clean();
	}
}
