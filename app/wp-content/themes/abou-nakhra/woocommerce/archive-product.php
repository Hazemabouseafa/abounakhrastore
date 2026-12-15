<?php
/**
 * Shop / Category / Search Catalog Template matching reference /products layout.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

// phpcs:disable WordPress.Security.NonceVerification.Recommended
$current_cat = is_product_category() ? get_queried_object() : null;
$search_q    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$price_band  = isset( $_GET['price_band'] ) ? sanitize_key( wp_unslash( $_GET['price_band'] ) ) : '';
$on_sale     = ! empty( $_GET['on_sale'] );
$in_stock    = ! empty( $_GET['in_stock'] );
$orderby     = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'menu_order';
// phpcs:enable

$shop_url = wc_get_page_permalink( 'shop' ) ?: home_url( '/shop/' );
$cats     = abou_nakhra_get_ordered_categories( false, false );

$total_all = (int) ( wp_count_posts( 'product' )->publish ?? 0 );
$page_title = $current_cat instanceof WP_Term ? $current_cat->name : ( '' !== $search_q ? 'نتائج البحث: ' . $search_q : 'كل المنتجات' );
$base_action = $current_cat instanceof WP_Term ? get_term_link( $current_cat ) : $shop_url;

global $wp_query;
$display_query = $wp_query;
$needs_fallback = false;
$no_active_filters = ( '' === $search_q && '' === $price_band && ! $on_sale && ! $in_stock );
$first_post_type = ! empty( $wp_query->posts[0] ) ? get_post_type( $wp_query->posts[0] ) : '';

if ( is_page( 'shop' ) || ( $wp_query->have_posts() && 'product' !== $first_post_type ) || ( ! is_shop() && ! is_product_category() && ! is_product_tag() && '' === $search_q ) ) {
	$needs_fallback = true;
} elseif ( ! $wp_query->have_posts() && $no_active_filters ) {
	if ( $current_cat instanceof WP_Term ) {
		$needs_fallback = ( (int) $current_cat->count > 0 );
	} else {
		$needs_fallback = ( $total_all > 0 );
	}
}

if ( $needs_fallback ) {
	$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
	if ( 1 === $paged && preg_match( '#/shop/page/(\d+)#', (string) ( $_SERVER['REQUEST_URI'] ?? '' ), $pm ) ) {
		$paged = max( 1, (int) $pm[1] );
	}
	$fb_args = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 16,
		'paged'          => $paged,
	);
	if ( '' !== $search_q ) {
		$fb_args['s'] = $search_q;
	}
	if ( function_exists( 'abou_nakhra_catalog_filter_args' ) ) {
		$fb_filters = abou_nakhra_catalog_filter_args( $price_band, $on_sale, $in_stock );
		if ( ! empty( $fb_filters['meta_query'] ) ) {
			$fb_args['meta_query'] = $fb_filters['meta_query'];
		}
		if ( isset( $fb_filters['post__in'] ) ) {
			$fb_args['post__in'] = $fb_filters['post__in'];
		}
	}
	if ( $current_cat instanceof WP_Term ) {
		$fb_args['tax_query'] = array(
			array(
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => $current_cat->term_id,
				'include_children' => true,
			),
		);
	}
	if ( 'popularity' === $orderby ) {
		$fb_args['meta_key'] = 'total_sales';
		$fb_args['orderby']  = 'meta_value_num';
		$fb_args['order']    = 'DESC';
	} elseif ( 'date' === $orderby ) {
		$fb_args['orderby'] = 'date';
		$fb_args['order']   = 'DESC';
	} elseif ( 'price' === $orderby ) {
		$fb_args['meta_key'] = '_price';
		$fb_args['orderby']  = 'meta_value_num';
		$fb_args['order']    = 'ASC';
	} elseif ( 'price-desc' === $orderby ) {
		$fb_args['meta_key'] = '_price';
		$fb_args['orderby']  = 'meta_value_num';
		$fb_args['order']    = 'DESC';
	} else {
		$fb_args['orderby'] = 'menu_order title';
		$fb_args['order']   = 'ASC';
	}
	$display_query = new WP_Query( $fb_args );
}

$found_count = (int) $display_query->found_posts;

$render_filters_form = static function ( string $form_id ) use ( $base_action, $shop_url, $cats, $current_cat, $total_all, $price_band, $on_sale, $in_stock, $search_q, $orderby ) {
	?>
	<form id="<?php echo esc_attr( $form_id ); ?>" class="filters" method="get" action="<?php echo esc_url( $base_action ); ?>">
		<?php if ( '' !== $search_q ) : ?>
			<input type="hidden" name="s" value="<?php echo esc_attr( $search_q ); ?>">
			<input type="hidden" name="post_type" value="product">
		<?php endif; ?>
		<?php if ( '' !== $orderby ) : ?>
			<input type="hidden" name="orderby" value="<?php echo esc_attr( $orderby ); ?>">
		<?php endif; ?>

		<fieldset class="filters__group">
			<legend class="filters__legend">الأقسام</legend>
			<a class="filters__option <?php echo ! $current_cat ? 'is-checked' : ''; ?>" href="<?php echo esc_url( $shop_url ); ?>">
				<span class="filters__name">كل المنتجات</span>
				<span class="filters__count"><?php echo esc_html( (string) $total_all ); ?></span>
			</a>
			<?php foreach ( $cats as $cat ) : ?>
				<?php $is_cur = ( $current_cat instanceof WP_Term && $current_cat->term_id === $cat->term_id ); ?>
				<a class="filters__option <?php echo $is_cur ? 'is-checked' : ''; ?>" href="<?php echo esc_url( get_term_link( $cat ) ); ?>">
					<span class="filters__name"><?php echo esc_html( $cat->name ); ?></span>
					<span class="filters__count"><?php echo esc_html( (string) $cat->count ); ?></span>
				</a>
			<?php endforeach; ?>
		</fieldset>

		<fieldset class="filters__group">
			<legend class="filters__legend">السعر</legend>
			<?php
			$bands = array(
				''          => 'كل الأسعار',
				'under_100' => 'أقل من 100 ج.م',
				'100_500'   => 'من 100 إلى 500 ج.م',
				'500_2000'  => 'من 500 إلى 2,000 ج.م',
				'over_2000' => 'أكثر من 2,000 ج.م',
			);
			foreach ( $bands as $val => $lbl ) :
				?>
				<label class="filters__option <?php echo $price_band === $val ? 'is-checked' : ''; ?>">
					<input type="radio" name="price_band" value="<?php echo esc_attr( $val ); ?>" <?php checked( $price_band, $val ); ?>>
					<span class="filters__name"><?php echo esc_html( $lbl ); ?></span>
				</label>
			<?php endforeach; ?>
		</fieldset>

		<fieldset class="filters__group">
			<legend class="filters__legend">التوفر والعروض</legend>
			<label class="filters__option <?php echo $on_sale ? 'is-checked' : ''; ?>">
				<input type="checkbox" name="on_sale" value="1" <?php checked( $on_sale ); ?>>
				<span class="filters__name">العروض والخصومات فقط</span>
			</label>
			<label class="filters__option <?php echo $in_stock ? 'is-checked' : ''; ?>">
				<input type="checkbox" name="in_stock" value="1" <?php checked( $in_stock ); ?>>
				<span class="filters__name">المتوفر بالمخزون فقط</span>
			</label>
		</fieldset>

		<div style="display:flex;gap:8px;">
			<button type="submit" class="btn btn--primary btn--sm" style="flex:1;">تطبيق</button>
			<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( $shop_url ); ?>">مسح</a>
		</div>
	</form>
	<?php
};
?>

<section class="page-hero">
	<div class="container">
		<?php
		$crumbs = array( array( 'label' => 'الرئيسية', 'url' => home_url( '/' ) ) );
		if ( $current_cat instanceof WP_Term ) {
			$crumbs[] = array( 'label' => 'المنتجات', 'url' => $shop_url );
			$crumbs[] = array( 'label' => $current_cat->name );
		} else {
			$crumbs[] = array( 'label' => 'المنتجات' );
		}
		abou_nakhra_breadcrumbs( $crumbs );
		?>
		<h1 class="page-title"><?php echo esc_html( $page_title ); ?></h1>
		<p class="page-sub">تصفح تشكيلة سنتر أبو نخرة من مستلزمات البيت والمطبخ.</p>
	</div>
</section>

<div class="container">
	<!-- Mobile Category Chips -->
	<div class="chips-scroll" aria-label="تصفية سريعة للأقسام">
		<a class="chip <?php echo ! $current_cat ? 'is-active' : ''; ?>" href="<?php echo esc_url( $shop_url ); ?>">الكل</a>
		<?php foreach ( $cats as $cat ) : ?>
			<a class="chip <?php echo ( $current_cat instanceof WP_Term && $current_cat->term_id === $cat->term_id ) ? 'is-active' : ''; ?>" href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
		<?php endforeach; ?>
	</div>

	<div class="catalog">
		<aside class="catalog__side" aria-label="فلاتر المنتجات">
			<div class="catalog__side-inner">
				<div class="catalog__side-head">
					<h2>الفلاتر</h2>
				</div>
				<?php $render_filters_form( 'an-desktop-filters' ); ?>
			</div>
		</aside>

		<div class="catalog__main">
			<div class="toolbar">
				<search>
					<form class="toolbar__search" method="get" action="<?php echo esc_url( $base_action ); ?>">
						<?php echo abou_nakhra_svg_icon( 'search', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<label for="an-catalog-search" class="visually-hidden">ابحث في المنتجات</label>
						<input id="an-catalog-search" type="search" name="s" value="<?php echo esc_attr( $search_q ); ?>" placeholder="ابحث في المنتجات...">
						<input type="hidden" name="post_type" value="product">
					</form>
				</search>

				<div class="toolbar__row">
					<span class="toolbar__count"><?php echo esc_html( $found_count . ' منتج' ); ?></span>
					<div class="toolbar__controls">
						<button type="button" class="btn btn--outline btn--sm toolbar__filter-btn" data-open-dialog="an-filter-sheet">
							<?php echo abou_nakhra_svg_icon( 'filter', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span>الفلاتر</span>
						</button>

						<form class="select" method="get" action="<?php echo esc_url( $base_action ); ?>">
							<?php if ( '' !== $search_q ) : ?><input type="hidden" name="s" value="<?php echo esc_attr( $search_q ); ?>"><input type="hidden" name="post_type" value="product"><?php endif; ?>
							<?php if ( '' !== $price_band ) : ?><input type="hidden" name="price_band" value="<?php echo esc_attr( $price_band ); ?>"><?php endif; ?>
							<?php if ( $on_sale ) : ?><input type="hidden" name="on_sale" value="1"><?php endif; ?>
							<?php if ( $in_stock ) : ?><input type="hidden" name="in_stock" value="1"><?php endif; ?>
							<label for="an-sort-select" class="visually-hidden">ترتيب حسب</label>
							<select id="an-sort-select" name="orderby" onchange="this.form.submit()">
								<option value="menu_order" <?php selected( $orderby, 'menu_order' ); ?>>المميزة</option>
								<option value="popularity" <?php selected( $orderby, 'popularity' ); ?>>الأكثر مبيعاً</option>
								<option value="date" <?php selected( $orderby, 'date' ); ?>>الأحدث</option>
								<option value="price" <?php selected( $orderby, 'price' ); ?>>السعر: من الأقل للأعلى</option>
								<option value="price-desc" <?php selected( $orderby, 'price-desc' ); ?>>السعر: من الأعلى للأقل</option>
							</select>
						</form>
					</div>
				</div>
			</div>

			<?php if ( $display_query->have_posts() ) : ?>
				<div class="pgrid">
					<?php
					while ( $display_query->have_posts() ) :
						$display_query->the_post();
						$prod = wc_get_product( get_the_ID() );
						if ( $prod instanceof WC_Product ) {
							abou_nakhra_render_product_card( $prod );
						}
					endwhile;
					if ( $display_query !== $wp_query ) {
						wp_reset_postdata();
					}
					?>
				</div>
				<div class="woocommerce-pagination">
					<?php
					$cur_paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
					echo wp_kses_post(
						paginate_links(
							array(
								'type'      => 'list',
								'current'   => $cur_paged,
								'total'     => max( 1, (int) $display_query->max_num_pages ),
								'prev_text' => '‹',
								'next_text' => '›',
							)
						)
					);
					?>
				</div>
			<?php else : ?>
				<div class="empty card">
					<div class="empty__icon" aria-hidden="true">🔍</div>
					<h2 class="empty__title">لا توجد منتجات مطابقة</h2>
					<p class="empty__text">جرّب تعديل الفلاتر أو البحث بكلمة أخرى.</p>
					<div class="empty__actions">
						<a class="btn btn--primary" href="<?php echo esc_url( $shop_url ); ?>">عرض كل المنتجات</a>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>

<!-- Mobile Filter Bottom Sheet -->
<dialog id="an-filter-sheet" class="drawer-dialog drawer drawer--bottom fsheet" aria-label="فلاتر المنتجات">
	<div class="drawer__panel" tabindex="-1">
		<div class="drawer__head">
			<h2 class="drawer__title">تصفية المنتجات</h2>
			<button type="button" class="icon-btn" data-close-dialog aria-label="إغلاق" autofocus>
				<?php echo abou_nakhra_svg_icon( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
		<div class="drawer__body">
			<?php $render_filters_form( 'an-mobile-filters' ); ?>
		</div>
	</div>
</dialog>

<?php get_footer(); ?>
