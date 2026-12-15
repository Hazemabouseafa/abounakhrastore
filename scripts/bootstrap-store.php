<?php
/**
 * Idempotent Store Bootstrapper for سنتر أبو نخرة:
 * - Creates/updates Arabic storefront & policy pages (sets Cart/Checkout/Account to classic shortcodes)
 * - Registers Egypt WooCommerce Shipping Zone with abou_nakhra_shipping
 * - Creates & describes reference product categories + Section 07 subcategories
 * - Generates data/sample-testing-catalog.csv from official reference catalog & imports via Abou_Nakhra_CSV_Import_Export
 * - Assigns reference category thumbnails & best-seller rankings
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

$wc_titles = array(
	'woocommerce_shop_page_id'      => array( 'title' => 'المنتجات', 'slug' => 'shop' ),
	'woocommerce_cart_page_id'      => array( 'title' => 'سلة التسوق', 'slug' => 'cart' ),
	'woocommerce_checkout_page_id'  => array( 'title' => 'إتمام الطلب', 'slug' => 'checkout' ),
	'woocommerce_myaccount_page_id' => array( 'title' => 'حسابي', 'slug' => 'my-account' ),
);
foreach ( $wc_titles as $opt => $cfg ) {
	$existing_by_slug = get_page_by_path( $cfg['slug'] );
	$pid              = (int) get_option( $opt );
	if ( $existing_by_slug instanceof WP_Post && 'publish' === $existing_by_slug->post_status ) {
		update_option( $opt, $existing_by_slug->ID );
		wp_update_post(
			array(
				'ID'         => $existing_by_slug->ID,
				'post_title' => $cfg['title'],
			)
		);
	} elseif ( $pid > 0 ) {
		wp_update_post(
			array(
				'ID'          => $pid,
				'post_title'  => $cfg['title'],
				'post_name'   => $cfg['slug'],
				'post_status' => 'publish',
			)
		);
	}
}
update_option( 'woocommerce_shop_page_display', '' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_store_pages_only', 'no' );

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

// 4. Create & update reference Product Categories + Section 07 subcategories.
$cat_defs = array(
	array( 'slug' => 'cookware',             'name' => 'أواني الطهي',             'parent' => 0, 'desc' => 'حلل وأطقم جرانيت وستانلس' ),
	array( 'slug' => 'kitchen-tools',        'name' => 'أدوات المطبخ',            'parent' => 0, 'desc' => 'أدوات تحضير وتنظيم يومية' ),
	array( 'slug' => 'serving-decor',        'name' => 'التقديم والديكور',        'parent' => 0, 'desc' => 'صواني وأطباق تزيّن سفرتك' ),
	array( 'slug' => 'storage-furniture',    'name' => 'التخزين والأثاث',         'parent' => 0, 'desc' => 'وحدات تخزين وقطع للبيت' ),
	array( 'slug' => 'cleaning',             'name' => 'المنظفات والعناية',       'parent' => 0, 'desc' => 'منظفات ومستلزمات العناية بالبيت' ),
	array( 'slug' => 'small-appliances',     'name' => 'الأجهزة المنزلية الصغيرة', 'parent' => 0, 'desc' => 'غلايات وأجهزة كهربائية عملية للمطبخ والبيت' ),
	array( 'slug' => 'home-supplies',        'name' => 'مستلزمات المنزل',         'parent' => 0, 'desc' => 'مستلزمات وتجهيزات يومية لكل بيت مصري' ),
	array( 'slug' => 'storage-organization', 'name' => 'التخزين والتنظيم',        'parent' => 'storage-furniture', 'desc' => 'حلول ومنظمات عملية للمطبخ والحمام' ),
	array( 'slug' => 'tableware',            'name' => 'أطقم السفرة',             'parent' => 'serving-decor',     'desc' => 'أطقم تقديم وسفرة بتصميمات عصرية' ),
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
		wp_update_term( $existing_term->term_id, 'product_cat', array( 'description' => $cd['desc'] ) );
	} else {
		$inserted = wp_insert_term(
			$cd['name'],
			'product_cat',
			array(
				'slug'        => $cd['slug'],
				'parent'      => $parent_id,
				'description' => $cd['desc'],
			)
		);
		if ( ! is_wp_error( $inserted ) && ! empty( $inserted['term_id'] ) ) {
			$cat_term_ids[ $cd['slug'] ] = (int) $inserted['term_id'];
		}
	}
}

// 5. Generate complete reference catalog CSV (33 rows: 28 products + 5 color variations) & import.
$sample_rows = array(
	array( 'SMPL-001', 'طقم حلل جرانيت سولينجن 10 قطع', 'simple', '', 'أواني الطهي', '', '', '6600', '5950', '14', 'instock', 'publish', 'طقم جرانيت رمادي داكن بمقابض بلمسة خشبية، يضم حللًا بأكثر من مقاس مع مقلاة وصينية.', 'طقم متكامل لمطبخك من سولينجن بتصميم مضلّع أنيق ومقابض بلمسة خشبية. مناسب للطبخ اليومي والعزومات، ويمنح مطبخك مظهرًا عصريًا متناسقًا.', 'local://abou-nakhra-samples/solingen-granite-set-1.webp', '', 'Solingen CBH', '1', 'عدد القطع: 10 قطع|4 حلل مقاسات 20 – 24 – 28 – 32 سم|مقلاة مقاس 28 سم|صينية مقاس 28 سم|الخامة: جرانيت', '2026-11-28', '1' ),
	array( 'SMPL-002', 'طقم صواني تقديم متداخلة بنقشة الأوراق', 'variable', '', 'التقديم والديكور|التقديم والديكور > أطقم السفرة', 'أخضر|أحمر|رمادي', '', '', '', '', 'instock', 'publish', 'صواني تقديم مستطيلة بمقاسات متدرجة ونقشة أوراق رقيقة. متوفرة بثلاثة ألوان.', 'طقم صواني يدخل بعضه في بعض لتوفير المساحة، مثالي للتقديم اليومي وتجهيز الضيافة.', 'local://abou-nakhra-samples/leaf-serving-tray-set-1.webp', 'local://abou-nakhra-samples/leaf-serving-tray-set-2.webp|local://abou-nakhra-samples/leaf-serving-tray-set-3.webp', '', '1', 'صواني متدرجة المقاس تدخل في بعضها|الألوان المعروضة: أخضر، أحمر، رمادي', '2026-11-25', '1' ),
	array( 'SMPL-002-GRN', '', 'variation', 'SMPL-002', '', 'أخضر', '', '1100', '950', '10', 'instock', 'publish', '', '', 'local://abou-nakhra-samples/leaf-serving-tray-set-1.webp', '', '', '', '', '', '1' ),
	array( 'SMPL-002-RED', '', 'variation', 'SMPL-002', '', 'أحمر', '', '1100', '950', '8', 'instock', 'publish', '', '', 'local://abou-nakhra-samples/leaf-serving-tray-set-2.webp', '', '', '', '', '', '1' ),
	array( 'SMPL-002-GRY', '', 'variation', 'SMPL-002', '', 'رمادي', '', '1100', '950', '6', 'instock', 'publish', '', '', 'local://abou-nakhra-samples/leaf-serving-tray-set-3.webp', '', '', '', '', '', '1' ),
	array( 'SMPL-003', 'أدوات مطبخ سيليكون بيد خشبية', 'simple', '', 'أدوات المطبخ', '', '', '165', '', '25', 'instock', 'publish', 'مغارف ومصافي وفرش سيليكون بألوان هادئة ويد خشبية. السعر للقطعة.', 'أدوات سيليكون بألوان أنيقة تحافظ على أوانيك من الخدوش، بيد خشبية مريحة في الاستخدام.', 'local://abou-nakhra-samples/silicone-wood-utensils-1.webp', 'local://abou-nakhra-samples/silicone-wood-utensils-2.webp', '', '1', 'رأس سيليكون ويد خشبية|أنواع متعددة: مغرفة، مصفاة، فرشاة، ملعقة|السعر للقطعة الواحدة', '2026-11-22', '1' ),
	array( 'SMPL-004', 'غلاية شاي بصفارة – أسود لامع', 'simple', '', 'أواني الطهي|الأجهزة المنزلية الصغيرة', 'أسود', '', '4800', '', '7', 'instock', 'publish', 'غلاية بتصميم ريترو أنيق ولون أسود لامع بيد علوية.', 'غلاية بتصميم كلاسيكي مميز تزيّن مطبخك وتناسب جلسات الشاي والقهوة اليومية.', 'local://abou-nakhra-samples/whistling-kettle-black-1.webp', 'local://abou-nakhra-samples/whistling-kettle-black-2.webp', 'SMEG', '1', 'الماركة الظاهرة: SMEG|اللون: أسود لامع', '2026-11-15', '1' ),
	array( 'SMPL-005', 'دولاب أدراج قماش – 5 أدراج', 'simple', '', 'التخزين والأثاث|التخزين والأثاث > التخزين والتنظيم', '', '', '1850', '', '9', 'instock', 'publish', 'وحدة تخزين بإطار معدني أسود وأدراج قماش رمادية بمقابض خشبية.', 'تنظيم أنيق للملابس والمستلزمات في غرف النوم والأطفال والممرات، بسطح علوي لوضع الديكور.', 'local://abou-nakhra-samples/fabric-drawer-cabinet-1.webp', '', '', '1', 'عدد الأدراج: 5 (درجان صغيران و3 كبيرة)|إطار معدني وأدراج قماش|مقابض بلون خشبي', '2026-11-12', '1' ),
	array( 'SMPL-006', 'علبة خبز معدنية برسومات البيوت', 'variable', '', 'أدوات المطبخ|مستلزمات المنزل', 'أبيض|وردي', '', '', '', '', 'instock', 'publish', 'علبة خبز بغطاء منزلق ومقبض، برسومات بيوت ملونة. متوفرة بأكثر من لون.', 'تحفظ الخبز والمخبوزات بشكل مرتب وتضيف لمسة مبهجة لرخامة المطبخ.', 'local://abou-nakhra-samples/house-print-bread-box-1.webp', 'local://abou-nakhra-samples/house-print-bread-box-2.webp', '', '1', 'غطاء بمقبض معدني|الألوان المعروضة: أبيض، وردي', '2026-12-02', '1' ),
	array( 'SMPL-006-WHT', '', 'variation', 'SMPL-006', '', 'أبيض', '', '750', '', '10', 'instock', 'publish', '', '', 'local://abou-nakhra-samples/house-print-bread-box-1.webp', '', '', '', '', '', '1' ),
	array( 'SMPL-006-PNK', '', 'variation', 'SMPL-006', '', 'وردي', '', '750', '', '8', 'instock', 'publish', '', '', 'local://abou-nakhra-samples/house-print-bread-box-2.webp', '', '', '', '', '', '1' ),
	array( 'SMPL-007', 'طبق فاكهة زجاج بقاعدة ذهبية', 'simple', '', 'التقديم والديكور|التقديم والديكور > أطقم السفرة', '', '', '690', '', '11', 'instock', 'publish', 'طبق زجاجي بحواف متموجة على قاعدة ذهبية لامعة، للفاكهة والتقديم والديكور.', 'قطعة أنيقة تجمع بين الزجاج المحفور والقاعدة الذهبية، تضيف فخامة لسفرتك أو ركن الضيافة.', 'local://abou-nakhra-samples/gold-glass-footed-bowl-1.webp', 'local://abou-nakhra-samples/gold-glass-footed-bowl-2.webp|local://abou-nakhra-samples/gold-glass-footed-bowl-3.webp', '', '1', 'زجاج بنقشة بارزة وحواف متموجة|قاعدة بلون ذهبي', '2026-11-18', '1' ),
	array( 'SMPL-008', 'طقم حلل فيفالدي أنكا ستانلس 11 قطعة', 'simple', '', 'أواني الطهي', '', '', '6850', '', '5', 'instock', 'publish', 'طقم ستانلس ستيل من فيفالدي يضم حللًا بأغطية وكسرولة ومقلاة.', 'طقم أنكا من فيفالدي مصنوع من الستانلس ستيل، تصميم كلاسيكي يناسب كل المطابخ ويسهل تنظيفه.', 'local://abou-nakhra-samples/vivaldi-anka-cookware-set-1.webp', '', 'Vivaldi', '1', 'الماركة: Vivaldi – موديل Anka|عدد القطع: 11 قطعة (حسب العبوة)|الخامة: ستانلس ستيل 18/10 Cr.Ni', '2026-10-12', '1' ),
	array( 'SMPL-009', 'طقم حلل كوركماز ألفا جراندي ستانلس', 'simple', '', 'أواني الطهي', '', '', '13500', '', '4', 'instock', 'publish', 'طقم حلل ستانلس ستيل لامع بأغطية من كوركماز، بمقاسات متعددة.', 'طقم ألفا جراندي من كوركماز بلمعة الستانلس المميزة وأحجام متنوعة تكفي احتياجات البيت كلها.', 'local://abou-nakhra-samples/korkmaz-alfa-grande-set-1.webp', '', 'Korkmaz', '1', 'الماركة: Korkmaz – موديل Alfa Grande|الخامة: ستانلس ستيل|حلل بأغطية بأحجام متعددة', '2026-09-30', '1' ),
	array( 'SMPL-010', 'منظف رغوي متعدد الأغراض', 'simple', '', 'المنظفات والعناية|مستلزمات المنزل', '', '', '79', '', '35', 'instock', 'publish', 'بخاخ رغوي لتنظيف أسطح البيت المختلفة.', 'منظف رغوي عملي لأسطح المطبخ والحمام ومختلف الأسطح المنزلية.', 'local://abou-nakhra-samples/multipurpose-foam-cleaner-1.webp', '', '', '1', 'الحجم: 650 مل', '2026-11-20', '1' ),
	array( 'SMPL-011', 'أقراص تنظيف الغسالة – 12 قرص', 'simple', '', 'المنظفات والعناية|مستلزمات المنزل', '', '', '55', '', '28', 'instock', 'publish', 'أقراص فوّارة لتنظيف حوض الغسالة.', 'تساعد في الحفاظ على نظافة حوض الغسالة من الداخل.', 'local://abou-nakhra-samples/washer-cleaning-tablets-1.webp', '', '', '1', 'عدد الأقراص: 12|الوزن: 180 جم (حسب العبوة)', '2026-11-01', '1' ),
	array( 'SMPL-012', 'صينية خبز كربون ستيل غير لاصقة', 'simple', '', 'أدوات المطبخ', '', '', '340', '', '18', 'instock', 'publish', 'صينية مستطيلة عميقة بطبقة غير لاصقة، للكيك والمخبوزات والأكلات.', 'صينية متينة من الكربون ستيل بطبقات حماية وطلاء غير لاصق يسهّل إخراج الأكل وتنظيف الصينية.', 'local://abou-nakhra-samples/carbon-steel-baking-tray-1.webp', 'local://abou-nakhra-samples/carbon-steel-baking-tray-2.webp', '', '1', 'الخامة: كربون ستيل|طلاء غير لاصق مع طبقات حماية|الشكل: مستطيل عميق', '2026-10-02', '1' ),
	array( 'SMPL-013', 'طقم قواعد أكواب بامبو – 6 قطع', 'simple', '', 'التقديم والديكور|التقديم والديكور > أطقم السفرة', '', '', '230', '', '20', 'instock', 'publish', 'قواعد أكواب من البامبو الطبيعي بحافة بارزة، تُرصّ فوق بعضها.', 'تحمي الطاولات من آثار الأكواب الساخنة والباردة وتضيف لمسة طبيعية دافئة.', 'local://abou-nakhra-samples/bamboo-coaster-set-1.webp', 'local://abou-nakhra-samples/bamboo-coaster-set-2.webp', '', '1', 'عدد القطع: 6|الخامة: بامبو طبيعي|حافة بارزة وتصميم قابل للرص', '2026-09-25', '1' ),
	array( 'SMPL-014', 'كبسولات غسيل مركزة 5 في 1', 'simple', '', 'المنظفات والعناية|مستلزمات المنزل', '', '', '69', '', '30', 'instock', 'publish', 'كبسولات غسيل مركزة برائحة الليتشي في عبوة قابلة للغلق.', 'كبسولات عملية للغسيل اليومي تمنح الملابس رائحة منعشة.', 'local://abou-nakhra-samples/laundry-beads-5in1-1.webp', '', '', '0', '5 في 1 (حسب العبوة)|الرائحة: ليتشي', '2026-12-03', '1' ),
	array( 'SMPL-015', 'حلة جرانيت بغطاء – أخضر زيتي', 'simple', '', 'أواني الطهي', 'أخضر', '', '1250', '', '12', 'instock', 'publish', 'حلة بتصميم مضلّع ولون أخضر هادئ، بغطاء ومقبض بلمسة خشبية.', 'حلة بلون عصري تضيف لمسة هادئة لمطبخك، بمقبضين جانبيين وغطاء محكم.', 'local://abou-nakhra-samples/sage-granite-pot-1.webp', '', '', '0', 'اللون: أخضر زيتي|غطاء بمقبض بلمسة خشبية', '2026-12-01', '1' ),
	array( 'SMPL-016', 'عناقيد عنب ديكور بحبل جوت', 'simple', '', 'التقديم والديكور|التقديم والديكور > أطقم السفرة', '', '', '165', '', '16', 'instock', 'publish', 'عناقيد عنب ديكور بلونين أخضر وبنفسجي مع حبل جوت للتعليق أو الترتيب.', 'قطعة ديكور مبهجة تناسب ركن المطبخ أو السفرة أو الأرفف.', 'local://abou-nakhra-samples/decorative-grapes-1.webp', '', '', '0', 'الألوان: أخضر وبنفسجي|حبل جوت طبيعي', '2026-11-30', '1' ),
	array( 'SMPL-017', 'غطاء بوتاجاز مطبوع – تصميم Kitchen', 'simple', '', 'أدوات المطبخ|مستلزمات المنزل', '', '', '420', '', '22', 'instock', 'publish', 'غطاء لسطح البوتاجاز برسومات زهور وفراشات بألوان مبهجة.', 'يغطي سطح البوتاجاز ليمنحه شكلًا مرتبًا ومبهجًا عند عدم الاستخدام.', 'local://abou-nakhra-samples/printed-stove-cover-1.webp', '', '', '0', 'تصميم مطبوع: زهور وفراشات وكلمة Kitchen', '2026-11-10', '1' ),
	array( 'SMPL-018', 'بوف قطيفة دائري – نبيتي', 'simple', '', 'التخزين والأثاث|التخزين والأثاث > التخزين والتنظيم', 'نبيتي', '', '560', '', '6', 'instock', 'publish', 'بوف دائري مكسو بالقطيفة بلون نبيتي وحلقات ذهبية أنيقة.', 'قطعة أثاث صغيرة تضيف دفئًا وفخامة للريسبشن أو غرفة النوم أو التسريحة.', 'local://abou-nakhra-samples/velvet-pouf-burgundy-1.webp', '', '', '0', 'الكسوة: قطيفة|اللون: نبيتي مع حلقات ذهبية', '2026-11-08', '1' ),
	array( 'SMPL-019', 'طقم حلل ستانلس ستيل مع مقلاة', 'simple', '', 'أواني الطهي', '', '', '5400', '4950', '8', 'instock', 'publish', 'حلل ستانلس بأغطية ومقابض جانبية، مع كسرولة بيد طويلة ومقلاة.', 'طقم عملي بتصميم بسيط وأنيق يجمع الحلل الأساسية التي يحتاجها كل مطبخ في مكان واحد.', 'local://abou-nakhra-samples/stainless-cookware-set-1.webp', '', '', '0', 'الخامة: ستانلس ستيل|يشمل حللًا بأغطية وكسرولة ومقلاة', '2026-11-05', '1' ),
	array( 'SMPL-020', 'بخاخ منظف أسطح المطبخ', 'simple', '', 'المنظفات والعناية|مستلزمات المنزل', '', '', '55', '', '40', 'instock', 'publish', 'بخاخ مخصص لتنظيف أسطح المطبخ والبوتاجاز من الدهون.', 'يساعدك في الحفاظ على نظافة أسطح المطبخ والبوتاجاز بسهولة.', 'local://abou-nakhra-samples/kitchen-surface-cleaner-1.webp', '', '', '0', 'مخصص لأسطح المطبخ', '2026-11-03', '1' ),
	array( 'SMPL-021', 'جل تنظيف التواليت – 14 كبسولة', 'simple', '', 'المنظفات والعناية|مستلزمات المنزل', '', '', '49', '', '32', 'instock', 'publish', 'كبسولات جل ذائبة لتنظيف وتعطير التواليت برائحة الورد.', 'استخدام سهل: كبسولة واحدة تذوب لتنظيف وتعطير التواليت.', 'local://abou-nakhra-samples/toilet-power-gel-1.webp', '', '', '0', 'عدد الكبسولات: 14|الرائحة: ورد', '2026-10-30', '1' ),
	array( 'SMPL-022', 'حامل إسفنج للحنفية', 'simple', '', 'أدوات المطبخ|التخزين والأثاث > التخزين والتنظيم', '', '', '195', '', '45', 'instock', 'publish', 'سلة معدنية تُركّب على الحنفية لتنظيم الإسفنج والسلك وتوفير مساحة الحوض.', 'حل بسيط لترتيب الحوض: يُثبّت على الحنفية ويحفظ الإسفنج والسلك بعيدًا عن سطح الحوض.', 'local://abou-nakhra-samples/sink-faucet-caddy-1.webp', 'local://abou-nakhra-samples/sink-faucet-caddy-2.webp', '', '0', 'يُركّب على عمود الحنفية|سلة معدنية مفرغة', '2026-10-28', '1' ),
	array( 'SMPL-023', 'وحدة تخزين حمام رفيعة', 'simple', '', 'التخزين والأثاث|التخزين والأثاث > التخزين والتنظيم', '', '', '2400', '2150', '9', 'instock', 'publish', 'وحدة رفيعة بأدراج شفافة تستغل المساحات الضيقة بجانب الحوض أو التواليت.', 'حل ذكي لتنظيم مستلزمات الحمام في أضيق المساحات مع رؤية واضحة للمحتويات.', 'local://abou-nakhra-samples/slim-bathroom-cabinet-1.webp', '', '', '0', 'تصميم رفيع للمساحات الضيقة|أدراج بواجهات شفافة|اللون: أبيض', '2026-10-25', '1' ),
	array( 'SMPL-024', 'طقم حلل جرانيت قصيرة – قطعتين', 'simple', '', 'أواني الطهي', '', '', '1690', '', '7', 'instock', 'publish', 'حلتان قصيرتان من الجرانيت بمقابض معدنية، مناسبتان للفرن والصواني.', 'حلل قصيرة واسعة مثالية للمكرونة بالبشاميل والصواني والأكلات العائلية.', 'local://abou-nakhra-samples/granite-shallow-casseroles-1.webp', '', '', '0', 'عدد القطع الظاهرة: حلتان|الخامة: جرانيت|مقابض جانبية معدنية', '2026-10-20', '1' ),
	array( 'SMPL-025', 'طشت / بانيو قابل للطي', 'simple', '', 'التخزين والأثاث|مستلزمات المنزل', '', '', '495', '430', '15', 'instock', 'publish', 'طشت بيضاوي قابل للطي بلونين أبيض ورمادي، يوفّر المساحة عند التخزين.', 'عملي للاستحمام والغسيل والتخزين، ويُطوى بسهولة ليشغل مساحة أقل.', 'local://abou-nakhra-samples/collapsible-tub-1.webp', '', '', '0', 'تصميم قابل للطي|مقابض جانبية|اللون: أبيض ورمادي', '2026-10-15', '1' ),
	array( 'SMPL-026', 'صواني تقديم مزخرفة – ذهبي وفضي', 'simple', '', 'التقديم والديكور|التقديم والديكور > أطقم السفرة', '', '', '480', '', '14', 'instock', 'publish', 'تشكيلة صواني تقديم بزخارف ذهبية وفضية وأشكال متعددة. السعر للقطعة.', 'صواني ضيافة بلمسة فاخرة للمناسبات والعزومات، بأشكال مستطيلة وبيضاوية ودائرية.', 'local://abou-nakhra-samples/decorative-serving-trays-1.webp', '', '', '0', 'أشكال متعددة: مستطيل، بيضاوي، دائري|زخارف بلون ذهبي وفضي|السعر للقطعة الواحدة', '2026-10-08', '1' ),
	array( 'SMPL-027', 'مناديل تنظيف وتلميع الأحذية', 'simple', '', 'المنظفات والعناية|مستلزمات المنزل', '', '', '39', '', '50', 'instock', 'publish', 'مناديل مبللة لتنظيف وتلميع الأحذية بسرعة.', 'عبوة عملية بغطاء محكم، مناسبة للاستخدام في البيت أو أثناء التنقل.', 'local://abou-nakhra-samples/shoe-shine-wipes-1.webp', '', '', '0', 'عبوة بغطاء قابل للغلق', '2026-09-20', '1' ),
	array( 'SMPL-028', 'طقم حلقات تشكيل كيك ستانلس – 4 مقاسات', 'simple', '', 'أدوات المطبخ', '', '', '285', '', '19', 'instock', 'publish', 'أربع حلقات ستانلس بمقاسات مختلفة لتشكيل الكيك والحلويات والسلطات.', 'حلقات تشكيل عملية للحلويات المنزلية والتقديم الأنيق، بأقطار وارتفاعات مختلفة.', 'local://abou-nakhra-samples/cake-rings-set-1.webp', '', '', '0', 'قطر 10 سم × ارتفاع 5 سم|قطر 10 سم × ارتفاع 3 سم|قطر 8 سم × ارتفاع 3 سم|قطر 7.5 سم × ارتفاع 4 سم', '2026-09-18', '1' ),
);

$csv_path = dirname( ABSPATH ) . '/data/sample-testing-catalog.csv';
$fh       = fopen( $csv_path, 'wb' );
fwrite( $fh, "\xEF\xBB\xBF" );
fputcsv(
	$fh,
	array( 'sku', 'name', 'type', 'parent_sku', 'categories', 'color', 'size', 'regular_price', 'sale_price', 'stock_qty', 'stock_status', 'status', 'short_description', 'description', 'image_url', 'gallery_urls', 'brand', 'featured', 'specs', 'added_at', 'is_sample' )
);
foreach ( $sample_rows as $r ) {
	fputcsv( $fh, $r );
}
fclose( $fh );

$seed_sample_env = getenv( 'SEED_SAMPLE_CATALOG' );
$should_seed_csv = ( false === $seed_sample_env || '' === $seed_sample_env || ! in_array( strtolower( (string) $seed_sample_env ), array( '0', 'false', 'no', 'off' ), true ) );

if ( $should_seed_csv ) {
	$job = Abou_Nakhra_CSV_Import_Export::create_job_from_file( $csv_path, 1 );
	if ( ! empty( $job['ok'] ) ) {
		do {
			$batch = Abou_Nakhra_CSV_Import_Export::process_batch( $job['job_key'], 50 );
		} while ( ! empty( $batch['ok'] ) && empty( $batch['done'] ) );
		echo "CSV_IMPORT_RES: created={$batch['created_count']} updated={$batch['updated_count']} errors={$batch['error_count']}\n";
	}

	// 6. Apply exact Best Sellers / sales ranking from reference catalog.
	$sales_ranks = array(
		'SMPL-001' => 60,
		'SMPL-002' => 59,
		'SMPL-003' => 58,
		'SMPL-004' => 57,
		'SMPL-005' => 56,
		'SMPL-006' => 35,
		'SMPL-007' => 35,
		'SMPL-008' => 35,
		'SMPL-009' => 35,
		'SMPL-010' => 55,
		'SMPL-011' => 54,
		'SMPL-012' => 53,
		'SMPL-013' => 52,
		'SMPL-014' => 2,
		'SMPL-015' => 2,
		'SMPL-016' => 2,
		'SMPL-017' => 2,
		'SMPL-018' => 2,
		'SMPL-019' => 2,
		'SMPL-020' => 2,
		'SMPL-021' => 2,
		'SMPL-022' => 2,
		'SMPL-023' => 2,
		'SMPL-024' => 2,
		'SMPL-025' => 2,
		'SMPL-026' => 2,
		'SMPL-027' => 2,
		'SMPL-028' => 2,
	);
	foreach ( $sales_ranks as $rsku => $sales ) {
		$pid = (int) wc_get_product_id_by_sku( $rsku );
		if ( $pid > 0 ) {
			$p = wc_get_product( $pid );
			if ( $p ) {
				$p->set_total_sales( (int) $sales );
				$p->save();
			}
		}
	}

	// 7. Assign exact reference category thumbnails.
	$cat_thumbs = array(
		'cookware'             => array( 'sku' => 'SMPL-001', 'gallery_idx' => -1 ),
		'kitchen-tools'        => array( 'sku' => 'SMPL-003', 'gallery_idx' => -1 ),
		'serving-decor'        => array( 'sku' => 'SMPL-007', 'gallery_idx' => 0 ), // gold-glass-footed-bowl-2.webp
		'storage-furniture'    => array( 'sku' => 'SMPL-005', 'gallery_idx' => -1 ),
		'cleaning'             => array( 'sku' => 'SMPL-014', 'gallery_idx' => -1 ), // laundry-beads-5in1-1.webp
		'small-appliances'     => array( 'sku' => 'SMPL-004', 'gallery_idx' => -1 ),
		'home-supplies'        => array( 'sku' => 'SMPL-006', 'gallery_idx' => -1 ),
		'storage-organization' => array( 'sku' => 'SMPL-023', 'gallery_idx' => -1 ),
		'tableware'            => array( 'sku' => 'SMPL-026', 'gallery_idx' => -1 ),
	);
	foreach ( $cat_thumbs as $cslug => $cfg ) {
		$term = get_term_by( 'slug', $cslug, 'product_cat' );
		$pid  = (int) wc_get_product_id_by_sku( $cfg['sku'] );
		if ( $term instanceof WP_Term && $pid > 0 ) {
			$prod = wc_get_product( $pid );
			if ( $prod ) {
				$thumb_id = 0;
				if ( $cfg['gallery_idx'] >= 0 ) {
					$gal      = $prod->get_gallery_image_ids();
					$thumb_id = isset( $gal[ $cfg['gallery_idx'] ] ) ? (int) $gal[ $cfg['gallery_idx'] ] : 0;
				}
				if ( ! $thumb_id ) {
					$thumb_id = (int) $prod->get_image_id();
				}
				if ( $thumb_id > 0 ) {
					update_term_meta( $term->term_id, 'thumbnail_id', $thumb_id );
				}
			}
		}
	}
} else {
	echo "CSV_IMPORT_RES: skipped (SEED_SAMPLE_CATALOG=false)\n";
}

if ( function_exists( 'wc_update_product_lookup_tables_column' ) ) {
	wp_update_term_count( array_values( $cat_term_ids ), 'product_cat' );
}
flush_rewrite_rules( true );
echo "BOOTSTRAP_COMPLETE\n";
