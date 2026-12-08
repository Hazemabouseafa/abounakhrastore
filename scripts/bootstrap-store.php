<?php
/**
 * Idempotent Store Bootstrapper for سنتر أبو نخرة:
 * - Creates/updates Arabic storefront & policy pages (sets Cart/Checkout/Account to classic shortcodes)
 * - Registers Egypt WooCommerce Shipping Zone with abou_nakhra_shipping
 * - Creates required product categories (matching reference + Section 07)
 * - Generates data/sample-testing-catalog.csv & imports via Abou_Nakhra_CSV_Import_Export
 * - Assigns category thumbnails & sets sample Best Sellers sales counters
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 1. Ensure classic WooCommerce shortcodes on Cart, Checkout & My Account so custom templates render.
$wc_pages = array(
	'woocommerce_cart_page_id'      => '[woocommerce_cart]',
	'woocommerce_checkout_page_id'  => '[woocommerce_checkout]',
	'woocommerce_myaccount_page_id' => '[woocommerce_my_account]',
);
foreach ( $wc_pages as $opt => $shortcode ) {
	$pid = (int) get_option( $opt );
	if ( $pid > 0 ) {
		wp_update_post(
			array(
				'ID'           => $pid,
				'post_content' => $shortcode,
				'post_status'  => 'publish',
			)
		);
	}
}

// Rename WooCommerce default pages cleanly to Arabic titles.
$wc_titles = array(
	'woocommerce_shop_page_id'      => 'المنتجات',
	'woocommerce_cart_page_id'      => 'سلة التسوق',
	'woocommerce_checkout_page_id'  => 'إتمام الطلب',
	'woocommerce_myaccount_page_id' => 'حسابي',
);
foreach ( $wc_titles as $opt => $title ) {
	$pid = (int) get_option( $opt );
	if ( $pid > 0 ) {
		wp_update_post(
			array(
				'ID'         => $pid,
				'post_title' => $title,
			)
		);
	}
}

// 2. Create Storefront & Policy Pages idempotently.
$pages = array(
	array(
		'slug'     => 'about',
		'title'    => 'من نحن',
		'template' => 'page-about.php',
		'content'  => '<p>سنتر أبو نخرة — وجهتك الأولى للأدوات المنزلية ومستلزمات المطبخ في مصر.</p>',
	),
	array(
		'slug'     => 'contact',
		'title'    => 'تواصل معنا',
		'template' => 'page-contact.php',
		'content'  => '<p>تواصل مع سنتر أبو نخرة — أول شارع التلفزيون - بجوار بنك مصر الإسلامي.</p>',
	),
	array(
		'slug'     => 'wishlist',
		'title'    => 'قائمة المفضلة',
		'template' => '',
		'content'  => '[abou_nakhra_wishlist]',
	),
	array(
		'slug'     => 'order-tracking',
		'title'    => 'تتبع الطلب',
		'template' => '',
		'content'  => '[abou_nakhra_order_tracking]',
	),
	array(
		'slug'     => 'shipping-policy',
		'title'    => 'سياسة الشحن والتوصيل',
		'template' => '',
		'content'  => '<h2>مناطق الشحن والاستلام — سنتر أبو نخرة</h2>
<p>نوفر خيارات مرنة لتوصيل طلباتكم في جميع أنحاء مصر أو الاستلام المباشر من الفرع:</p>
<ul>
<li><strong>الاستلام من السنتر:</strong> متاح مجاناً من مقرنا في <strong>سنتر أبو نخرة - أول شارع التلفزيون - بجوار بنك مصر الإسلامي</strong> خلال ساعات العمل من 10 صباحًا حتى 10 مساءً يومياً عدا يوم الجمعة (الإجازة الأسبوعية).</li>
<li><strong>التوصيل داخل المدينة:</strong> توصيل سريع يتم تحديد رسومه وفق المنطقة المفعلة من لوحة الإدارة.</li>
<li><strong>الشحن للمحافظات المصرية:</strong> متاح لجميع محافظات الجمهورية مع مراجعة وتأكيد التفاصيل عبر الهاتف أو الواتساب قبل الشحن.</li>
</ul>',
	),
	array(
		'slug'     => 'return-policy',
		'title'    => 'سياسة الاستبدال والاسترجاع',
		'template' => '',
		'content'  => '<h2>شروط الاستبدال والاسترجاع</h2>
<p>نحرص في سنتر أبو نخرة على رضا عملائنا التام عن كل منتج:</p>
<ul>
<li>يمكن طلب الاستبدال أو الاسترجاع خلال 14 يوماً من تاريخ الاستلام بشرط بقاء المنتج في حالته الأصلية وبكامل تغليفه وملحقاته.</li>
<li>في حال وجود عيب صناعة أو تلف أثناء الشحن يتم الاستبدال الفوري دون أي رسوم إضافية على العميل.</li>
<li>للمساعدة في طلبات الاسترجاع يرجى التواصل معنا عبر الواتساب على الأرقام الرسمية: <span dir="ltr">+201030820303</span> أو <span dir="ltr">+201060636979</span>.</li>
</ul>',
	),
	array(
		'slug'     => 'privacy-policy',
		'title'    => 'سياسة الخصوصية',
		'template' => '',
		'content'  => '<h2>حماية بيانات العملاء</h2>
<p>يلتزم سنتر أبو نخرة بحماية خصوصية بيانات العملاء وعدم مشاركتها مع أي طرف خارجي إلا بالقدر اللازم لإتمام عملية الشحن والتوصيل.</p>
<ul>
<li>البيانات المطلوبة (الاسم، الهاتف، العنوان، المحافظة) تُستخدم حصراً لتأكيد الطلب وتوصيله ومتابعته.</li>
<li>لا يقوم المتجر بتخزين أي بيانات بطاقات بنكية على خوادمه مطلقاً؛ وفي حال الدفع الإلكتروني تتم العملية عبر بوابة معتمدة وآمنة.</li>
</ul>',
	),
	array(
		'slug'     => 'terms-and-conditions',
		'title'    => 'الشروط والأحكام',
		'template' => '',
		'content'  => '<h2>الشروط والأحكام</h2>
<p>باستخدامك متجر سنتر أبو نخرة الإلكتروني فإنك توافق على الشروط التالية:</p>
<ul>
<li>الأسعار معروضة بالجنيه المصري (EGP) وتخضع للتوافر الفعلي بالمخزون وقت تأكيد الطلب.</li>
<li>إنشاء طلب عبر الموقع أو عبر واتساب يضعه في حالة "قيد التأكيد" ويتم تأكيده بعد مراجعة التوافر والعنوان مع العميل.</li>
<li>مواعيد العمل الرسمية من الساعة 10 صباحًا حتى 10 مساءً، والإجازة الأسبوعية يوم الجمعة.</li>
</ul>',
	),
);

foreach ( $pages as $pg ) {
	$existing = get_page_by_path( $pg['slug'] );
	$post_arr = array(
		'post_title'   => $pg['title'],
		'post_name'    => $pg['slug'],
		'post_content' => $pg['content'],
		'post_status'  => 'publish',
		'post_type'    => 'page',
	);
	if ( $existing instanceof WP_Post ) {
		$post_arr['ID'] = $existing->ID;
		$pid            = wp_update_post( $post_arr );
	} else {
		$pid = wp_insert_post( $post_arr );
	}
	if ( $pid && ! empty( $pg['template'] ) ) {
		update_post_meta( $pid, '_wp_page_template', $pg['template'] );
	}
}

// 3. Configure Egypt WooCommerce Shipping Zone if missing.
if ( class_exists( 'WC_Shipping_Zones' ) ) {
	$zones     = WC_Shipping_Zones::get_zones();
	$has_egypt = false;
	foreach ( $zones as $z ) {
		if ( 'مصر' === ( $z['zone_name'] ?? '' ) ) {
			$has_egypt = true;
			break;
		}
	}
	if ( ! $has_egypt ) {
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( 'مصر' );
		$zone->set_zone_order( 1 );
		$zone->add_location( 'EG', 'country' );
		$zone_id = $zone->save();
		$zone->add_shipping_method( 'abou_nakhra_shipping' );
	}
}

// 4. Create Product Categories (exact 5 reference categories first + Section 07 categories).
$cat_defs = array(
	array( 'slug' => 'cookware',             'name' => 'أواني الطهي',             'parent' => 0 ),
	array( 'slug' => 'kitchen-tools',        'name' => 'أدوات المطبخ',            'parent' => 0 ),
	array( 'slug' => 'serving-decor',        'name' => 'التقديم والديكور',        'parent' => 0 ),
	array( 'slug' => 'storage-furniture',    'name' => 'التخزين والأثاث',         'parent' => 0 ),
	array( 'slug' => 'cleaning',             'name' => 'المنظفات والعناية',       'parent' => 0 ),
	array( 'slug' => 'small-appliances',     'name' => 'الأجهزة المنزلية الصغيرة', 'parent' => 0 ),
	array( 'slug' => 'home-supplies',        'name' => 'مستلزمات المنزل',         'parent' => 0 ),
	array( 'slug' => 'storage-organization', 'name' => 'التخزين والتنظيم',        'parent' => 'storage-furniture' ),
	array( 'slug' => 'tableware',            'name' => 'أطقم السفرة',             'parent' => 'serving-decor' ),
);

$cat_term_ids = array();
foreach ( $cat_defs as $cd ) {
	$parent_id = 0;
	if ( is_string( $cd['parent'] ) && isset( $cat_term_ids[ $cd['parent'] ] ) ) {
		$parent_id = $cat_term_ids[ $cd['parent'] ];
	}
	$existing_term = get_term_by( 'slug', $cd['slug'], 'product_cat' );
	if ( ! $existing_term ) {
		$existing_term = get_term_by( 'name', $cd['name'], 'product_cat' );
	}
	if ( $existing_term instanceof WP_Term ) {
		$cat_term_ids[ $cd['slug'] ] = (int) $existing_term->term_id;
	} else {
		$inserted = wp_insert_term(
			$cd['name'],
			'product_cat',
			array(
				'slug'   => $cd['slug'],
				'parent' => $parent_id,
			)
		);
		if ( ! is_wp_error( $inserted ) && ! empty( $inserted['term_id'] ) ) {
			$cat_term_ids[ $cd['slug'] ] = (int) $inserted['term_id'];
		}
	}
}

// 5. Generate clearly marked sample UI-testing CSV catalog & import through Abou_Nakhra_CSV_Import_Export.
$sample_rows = array(
	// Best sellers & primary showcase items (clearly marked SMPL- & is_sample=1)
	array( 'SMPL-001', 'طقم حلل جرانيت سولينجن 10 قطع', 'simple', '', 'أواني الطهي', 'رمادي|أسود', '10 قطع', '6600', '5950', '14', 'instock', 'publish', 'عينة اختبار للواجهة — طقم حلل جرانيت مقاوم للالتصاق 10 قطع.', 'local://abou-nakhra-samples/solingen-granite-set-1-sm.webp', '', '1' ),
	array( 'SMPL-002', 'طقم صواني تقديم متداخلة بنقشة الأوراق', 'variable', '', 'التقديم والديكور|التقديم والديكور > أطقم السفرة', 'أخضر|أحمر|رمادي', '', '', '', '', 'instock', 'publish', 'عينة اختبار للواجهة — صواني تقديم مستطيلة بمقاسات متدرجة ونقشة أوراق رقيقة. متوفرة بثلاثة ألوان.', 'local://abou-nakhra-samples/leaf-serving-tray-set-1.webp', 'local://abou-nakhra-samples/leaf-serving-tray-set-2.webp|local://abou-nakhra-samples/leaf-serving-tray-set-3.webp', '1' ),
	array( 'SMPL-002-GRN', '', 'variation', 'SMPL-002', '', 'أخضر', '', '1100', '950', '10', 'instock', 'publish', '', 'local://abou-nakhra-samples/leaf-serving-tray-set-1.webp', '', '1' ),
	array( 'SMPL-002-RED', '', 'variation', 'SMPL-002', '', 'أحمر', '', '1100', '950', '8', 'instock', 'publish', '', 'local://abou-nakhra-samples/leaf-serving-tray-set-2.webp', '', '1' ),
	array( 'SMPL-002-GRY', '', 'variation', 'SMPL-002', '', 'رمادي', '', '1100', '950', '6', 'instock', 'publish', '', 'local://abou-nakhra-samples/leaf-serving-tray-set-3.webp', '', '1' ),
	array( 'SMPL-003', 'أدوات مطبخ سيليكون بيد خشبية', 'simple', '', 'أدوات المطبخ', 'أخضر', '', '165', '', '25', 'instock', 'publish', 'عينة اختبار للواجهة — طقم أدوات مطبخ سيليكون مقاوم للحرارة بيد خشبية.', 'local://abou-nakhra-samples/silicone-wood-utensils-1-sm.webp', '', '1' ),
	array( 'SMPL-004', 'غلاية شاي بصفارة – أسود لامع', 'simple', '', 'أواني الطهي|الأجهزة المنزلية الصغيرة', 'أسود', '', '4800', '', '7', 'instock', 'publish', 'عينة اختبار للواجهة — غلاية شاي بصفارة تصميم أنيق أسود لامع.', 'local://abou-nakhra-samples/whistling-kettle-black-1-sm.webp', '', '1' ),
	array( 'SMPL-005', 'دولاب أدراج قماش – 5 أدراج', 'simple', '', 'التخزين والأثاث|التخزين والأثاث > التخزين والتنظيم', 'رمادي', '5 أدراج', '1450', '1290', '9', 'instock', 'publish', 'عينة اختبار للواجهة — وحدة تنظيم عملية بـ 5 أدراج قماش متينة.', 'local://abou-nakhra-samples/fabric-drawer-cabinet-1-sm.webp', '', '1' ),
	array( 'SMPL-006', 'علبة خبز معدنية برسومات البيوت', 'simple', '', 'أدوات المطبخ|مستلزمات المنزل', 'أبيض', '', '540', '', '12', 'instock', 'publish', 'عينة اختبار للواجهة — علبة حفظ الخبز المعدنية بتصميم عصري.', 'local://abou-nakhra-samples/house-print-bread-box-1-sm.webp', '', '1' ),
	array( 'SMPL-007', 'طبق فاكهة زجاج بقاعدة ذهبية', 'simple', '', 'التقديم والديكور|التقديم والديكور > أطقم السفرة', 'ذهبي', '', '690', '', '11', 'instock', 'publish', 'عينة اختبار للواجهة — طبق تقديم فاكهة زجاج فاخر بقاعدة ذهبية.', 'local://abou-nakhra-samples/gold-glass-footed-bowl-1-sm.webp', '', '1' ),
	array( 'SMPL-008', 'طقم حلل فيفالدي أنكا ستانلس 11 قطعة', 'simple', '', 'أواني الطهي', 'فضي', '11 قطعة', '7200', '6490', '5', 'instock', 'publish', 'عينة اختبار للواجهة — طقم حلل ستانلس ستيل 18/10 11 قطعة.', 'local://abou-nakhra-samples/vivaldi-anka-cookware-set-1-sm.webp', '', '1' ),
	array( 'SMPL-009', 'طقم حلل كوركماز ألفا جراندي ستانلس', 'simple', '', 'أواني الطهي', 'فضي', '', '8500', '', '4', 'instock', 'publish', 'عينة اختبار للواجهة — طقم حلل ستانلس تركي فاخر.', 'local://abou-nakhra-samples/korkmaz-alfa-grande-set-1-sm.webp', '', '1' ),
	array( 'SMPL-010', 'منظف رغوي متعدد الأغراض', 'simple', '', 'المنظفات والعناية|مستلزمات المنزل', '', '', '95', '85', '35', 'instock', 'publish', 'عينة اختبار للواجهة — منظف رغوي متعدد الاستخدامات للمطبخ والمنزل.', 'local://abou-nakhra-samples/multipurpose-foam-cleaner-1-sm.webp', '', '1' ),
	array( 'SMPL-011', 'أقراص تنظيف الغسالة – 12 قرص', 'simple', '', 'المنظفات والعناية|مستلزمات المنزل', '', '12 قرص', '135', '', '28', 'instock', 'publish', 'عينة اختبار للواجهة — أقراص فعالة لتنظيف وتعقيم الغسالات.', 'local://abou-nakhra-samples/washer-cleaning-tablets-1-sm.webp', '', '1' ),
	array( 'SMPL-012', 'صينية خبز كربون ستيل غير لاصقة', 'simple', '', 'أدوات المطبخ', 'أسود', '', '340', '', '18', 'instock', 'publish', 'عينة اختبار للواجهة — صينية فرن وخبز من الكربون ستيل.', 'local://abou-nakhra-samples/carbon-steel-baking-tray-1-sm.webp', '', '1' ),
	array( 'SMPL-013', 'طقم قواعد أكواب بامبو – 6 قطع', 'simple', '', 'التقديم والديكور', '', '6 قطع', '230', '', '20', 'instock', 'publish', 'عينة اختبار للواجهة — قواعد أكواب خشب بامبو طبيعي 6 قطع.', 'local://abou-nakhra-samples/bamboo-coaster-set-1-sm.webp', '', '1' ),
	array( 'SMPL-014', 'كبسولات غسيل مركزة 5 في 1', 'simple', '', 'المنظفات والعناية', '', '', '180', '155', '30', 'instock', 'publish', 'عينة اختبار للواجهة — كبسولات غسيل عالية التركيز برائحة منعشة.', 'local://abou-nakhra-samples/laundry-beads-5in1-1-sm.webp', '', '1' ),
	array( 'SMPL-015', 'حلة جرانيت بغطاء – أخضر زيتي', 'simple', '', 'أواني الطهي', 'أخضر', '', '980', '', '12', 'instock', 'publish', 'عينة اختبار للواجهة — حلة جرانيت مفردة بغطاء زجاجي.', 'local://abou-nakhra-samples/sage-granite-pot-1-sm.webp', '', '1' ),
	array( 'SMPL-016', 'عناقيد عنب ديكور بحبل جوت', 'simple', '', 'التقديم والديكور', '', '', '165', '', '16', 'instock', 'publish', 'عينة اختبار للواجهة — قطعة ديكور طبيعية بحبل الجوت.', 'local://abou-nakhra-samples/decorative-grapes-1-sm.webp', '', '1' ),
	array( 'SMPL-017', 'غطاء بوتاجاز مطبوع – تصميم Kitchen', 'simple', '', 'أدوات المطبخ|مستلزمات المنزل', '', '', '120', '', '22', 'instock', 'publish', 'عينة اختبار للواجهة — غطاء حماية للبوتاجاز مطبوع.', 'local://abou-nakhra-samples/printed-stove-cover-1-sm.webp', '', '1' ),
	array( 'SMPL-018', 'بوف قطيفة دائري – نبيتي', 'simple', '', 'التخزين والأثاث', 'نبيتي', '', '1150', '', '6', 'instock', 'publish', 'عينة اختبار للواجهة — بوف قطيفة دائري أنيق لغرف المعيشة.', 'local://abou-nakhra-samples/velvet-pouf-burgundy-1-sm.webp', '', '1' ),
	array( 'SMPL-019', 'طقم حلل ستانلس ستيل مع مقلاة', 'simple', '', 'أواني الطهي', 'فضي', '', '5400', '4950', '8', 'instock', 'publish', 'عينة اختبار للواجهة — طقم طهي ستانلس متكامل مع مقلاة.', 'local://abou-nakhra-samples/stainless-cookware-set-1-sm.webp', '', '1' ),
	array( 'SMPL-020', 'بخاخ منظف أسطح المطبخ', 'simple', '', 'المنظفات والعناية', '', '', '85', '', '40', 'instock', 'publish', 'عينة اختبار للواجهة — بخاخ إزالة دهون وتنظيف أسطح المطبخ.', 'local://abou-nakhra-samples/kitchen-surface-cleaner-1-sm.webp', '', '1' ),
	array( 'SMPL-021', 'جل تنظيف التواليت – 14 كبسولة', 'simple', '', 'المنظفات والعناية', '', '14 كبسولة', '110', '', '32', 'instock', 'publish', 'عينة اختبار للواجهة — جل معطر ومنظف للتواليت.', 'local://abou-nakhra-samples/toilet-power-gel-1-sm.webp', '', '1' ),
	array( 'SMPL-022', 'حامل إسفنج للحنفية', 'simple', '', 'أدوات المطبخ|التخزين والأثاث > التخزين والتنظيم', '', '', '75', '', '45', 'instock', 'publish', 'عينة اختبار للواجهة — منظم عملي لإسفنج وصابون الحوض.', 'local://abou-nakhra-samples/sink-faucet-caddy-1-sm.webp', '', '1' ),
	array( 'SMPL-023', 'وحدة تخزين حمام رفيعة', 'simple', '', 'التخزين والأثاث|التخزين والأثاث > التخزين والتنظيم', 'أبيض', '', '890', '790', '9', 'instock', 'publish', 'عينة اختبار للواجهة — وحدة تخزين رفيعة بعجلات للمساحات الضيقة.', 'local://abou-nakhra-samples/slim-bathroom-cabinet-1-sm.webp', '', '1' ),
	array( 'SMPL-024', 'طقم حلل جرانيت قصيرة – قطعتين', 'simple', '', 'أواني الطهي', 'رمادي', 'قطعتين', '2150', '', '7', 'instock', 'publish', 'عينة اختبار للواجهة — طقم طواجن وحلل جرانيت قصيرة قطعتين.', 'local://abou-nakhra-samples/granite-shallow-casseroles-1-sm.webp', '', '1' ),
	array( 'SMPL-025', 'طشت / بانيو قابل للطي', 'simple', '', 'التخزين والأثاث|مستلزمات المنزل', '', '', '285', '', '15', 'instock', 'publish', 'عينة اختبار للواجهة — حوض قابل للطي لتوفير المساحة.', 'local://abou-nakhra-samples/collapsible-tub-1-sm.webp', '', '1' ),
	array( 'SMPL-026', 'صواني تقديم مزخرفة – ذهبي وفضي', 'simple', '', 'التقديم والديكور|التقديم والديكور > أطقم السفرة', 'ذهبي|فضي', '', '480', '', '14', 'instock', 'publish', 'عينة اختبار للواجهة — صواني تقديم مزخرفة للمناسبات.', 'local://abou-nakhra-samples/decorative-serving-trays-1-sm.webp', '', '1' ),
	array( 'SMPL-027', 'مناديل تنظيف وتلميع الأحذية', 'simple', '', 'المنظفات والعناية|مستلزمات المنزل', '', '', '55', '', '50', 'instock', 'publish', 'عينة اختبار للواجهة — عبوة مناديل سريعة لتلميع الأحذية.', 'local://abou-nakhra-samples/shoe-shine-wipes-1-sm.webp', '', '1' ),
	array( 'SMPL-028', 'طقم حلقات تشكيل كيك ستانلس – 4 مقاسات', 'simple', '', 'أدوات المطبخ', 'فضي', '4 مقاسات', '195', '', '19', 'instock', 'publish', 'عينة اختبار للواجهة — 4 حلقات ستانلس لتشكيل الكيك والحلويات.', 'local://abou-nakhra-samples/cake-rings-set-1-sm.webp', '', '1' ),
);

$csv_path = dirname( ABSPATH ) . '/data/sample-testing-catalog.csv';
$fh       = fopen( $csv_path, 'wb' );
fwrite( $fh, "\xEF\xBB\xBF" );
fputcsv(
	$fh,
	array( 'sku', 'name', 'type', 'parent_sku', 'categories', 'color', 'size', 'regular_price', 'sale_price', 'stock_qty', 'stock_status', 'status', 'short_description', 'image_url', 'gallery_urls', 'is_sample' )
);
foreach ( $sample_rows as $r ) {
	fputcsv( $fh, $r );
}
fclose( $fh );

$seed_sample_env = getenv( 'SEED_SAMPLE_CATALOG' );
$should_seed_csv = ( false === $seed_sample_env || '' === $seed_sample_env || ! in_array( strtolower( (string) $seed_sample_env ), array( '0', 'false', 'no', 'off' ), true ) );

if ( $should_seed_csv ) {
	// Import via our real Abou_Nakhra_CSV_Import_Export pipeline.
	$job = Abou_Nakhra_CSV_Import_Export::create_job_from_file( $csv_path, 1 );
	if ( ! empty( $job['ok'] ) ) {
		do {
			$batch = Abou_Nakhra_CSV_Import_Export::process_batch( $job['job_key'], 50 );
		} while ( ! empty( $batch['ok'] ) && empty( $batch['done'] ) );
		echo "CSV_IMPORT_RES: created={$batch['created_count']} updated={$batch['updated_count']} errors={$batch['error_count']}\n";
	}
} else {
	echo "CSV_IMPORT_RES: skipped (SEED_SAMPLE_CATALOG=false)\n";
}

// 6. Mark Top 8 Best Sellers featured + realistic sample sales rank for Best Sellers ordering.
$featured_skus = array(
	'SMPL-001' => 45,
	'SMPL-002' => 42,
	'SMPL-003' => 38,
	'SMPL-004' => 35,
	'SMPL-005' => 31,
	'SMPL-006' => 28,
	'SMPL-007' => 25,
	'SMPL-008' => 22,
);
foreach ( $featured_skus as $fsku => $sales ) {
	$pid = (int) wc_get_product_id_by_sku( $fsku );
	if ( $pid > 0 ) {
		$p = wc_get_product( $pid );
		if ( $p ) {
			$p->set_featured( true );
			$p->set_total_sales( $sales );
			$p->save();
		}
	}
}

// 7. Assign category thumbnails from imported sample products.
$cat_thumb_sku = array(
	'cookware'             => 'SMPL-001',
	'kitchen-tools'        => 'SMPL-003',
	'serving-decor'        => 'SMPL-007',
	'storage-furniture'    => 'SMPL-005',
	'cleaning'             => 'SMPL-010',
	'small-appliances'     => 'SMPL-004',
	'home-supplies'        => 'SMPL-006',
	'storage-organization' => 'SMPL-023',
	'tableware'            => 'SMPL-026',
);
foreach ( $cat_thumb_sku as $cslug => $psku ) {
	$term = get_term_by( 'slug', $cslug, 'product_cat' );
	$pid  = (int) wc_get_product_id_by_sku( $psku );
	if ( $term instanceof WP_Term && $pid > 0 ) {
		$prod = wc_get_product( $pid );
		if ( $prod && $prod->get_image_id() ) {
			update_term_meta( $term->term_id, 'thumbnail_id', (int) $prod->get_image_id() );
		}
	}
}

// Refresh WooCommerce term counts & lookup tables.
if ( function_exists( 'wc_update_product_lookup_tables_column' ) ) {
	wp_update_term_count( array_values( $cat_term_ids ), 'product_cat' );
}
flush_rewrite_rules( true );
echo "BOOTSTRAP_COMPLETE\n";
