# سنتر أبو نخرة — Abou Nakhra Store (WordPress + WooCommerce)

متجر إلكتروني متكامل باللغة العربية واتجاه RTL مبني على WordPress وWooCommerce مع دعم HPOS، إدارة مخزون ذرية ضد البيع الزائد، حالات طلبات مصرية مخصصة، الطلب السريع عبر واتساب، استيراد وتصدير CSV/Excel، وجاهزية لبوابة Paymob.

---

## النشر السريع على Coolify (Docker Compose)

تم تجهيز المستودع بملفات `Dockerfile` و`docker-compose.yaml` و`docker/entrypoint-abou-nakhra.sh` للعمل مباشرة على Coolify بدون الحاجة إلى رفع كلمات مرور أو ملفات خادم محلية على GitHub:

1. في لوحة **Coolify**، أنشئ مشروعاً جديداً واضغط **New Resource** -> **Public Repository** (أو عبر **GitHub App** إذا حولت المستودع إلى خاص لاحقاً).
2. أدخل رابط المستودع: `https://github.com/Hazemabouseafa/abounakhrastore` واختر الفرع `main`.
3. في **Build Pack** اختر **`Docker Compose`** (سيقرأ ملف `docker-compose.yaml` تلقائياً ويبني خدمة `wordpress` مع `mariadb:11.4`).
4. في إعدادات خدمة `wordpress` أضف الدومين المطلوب (أو استخدم الدومين التلقائي من Coolify).
   - يقوم Coolify تلقائياً بتوليد وحقن المتغيرات التالية بأمان:
     - `SERVICE_PASSWORD_MYSQL`
     - `SERVICE_PASSWORD_MYSQLROOT`
     - `SERVICE_PASSWORD_WPADMIN`
     - `SERVICE_URL_WORDPRESS` و`SERVICE_FQDN_WORDPRESS`
5. اضغط **Deploy**.

عند أول تشغيل تقوم الحاوية آلياً بـ:
- انتظار جاهزية قاعدة بيانات MariaDB.
- توليد مفاتيح الأمان (`Salts`) عشوائياً وحفظها في وحدة التخزين الدائمة `/var/www/html/wp-content/uploads/.an-salts.php`.
- تثبيت WordPress بالعربية (`ar`) مع تفعيل WooCommerce `11.3.1` وHPOS والقالب `abou-nakhra` والإضافة `abou-nakhra-core`.
- إنشاء صفحات المتجر والسياسات ومنطقة شحن مصر وعينات الاختبار (يمكن تعطيل عينات الاختبار لاحقاً بضبط `SEED_SAMPLE_CATALOG=false` في متغيرات البيئة).

### الدخول إلى لوحة الإدارة بعد النشر على Coolify
- افتح `https://your-domain.com/wp-admin/`.
- اسم المستخدم الافتراضي: `abounakhra_admin` (أو قيمة `WP_ADMIN_USER`).
- كلمة المرور: من تبويب **Environment Variables** في خدمة WordPress داخل Coolify تحت المتغير **`SERVICE_PASSWORD_WPADMIN`**.

### خطوات ما بعد النشر
1. أدخل بيانات بوابة **Paymob** الحقيقية من: **سنتر أبو نخرة -> إعدادات المتجر**.
2. حدد أسعار الشحن الفعلية داخل المدينة وللمحافظات من: **سنتر أبو نخرة -> مناطق الشحن**.
3. احذف أو استبدل منتجات عينة الاختبار (`SKU: SMPL-*`) عند استيراد كتالوج المتجر الفعلي عبر **استيراد وتصدير CSV**.

---

## البنية البرمجية داخل المستودع

- `app/wp-content/themes/abou-nakhra/` — القالب المخصص ونظام التصميم (`RTL` + خطوط مستضافة محلياً).
- `app/wp-content/plugins/abou-nakhra-core/` — منطق الأعمال (المخزون الذري، الطلبات المصرية، واتساب، الشحن، Paymob، CSV، المفضلة، الصلاحيات، لوحة الإدارة).
- `app/wp-content/uploads/abou-nakhra-samples/` — صور عينات الاختبار.
- `data/sample-testing-catalog.csv` — ملف كتالوج عينات الاختبار.
- `scripts/` — سكربتات التهيئة والاختبارات وإدارة البيئة المحلية على Windows.
- `documentation/` — توثيق التدقيق البصري المرجعي (`reference-design-audit.md`) وإرشادات التشغيل (`deployment-and-operations.md`).
- `Dockerfile`, `docker-compose.yaml`, `docker/` — حزمة التشغيل والنشر على Coolify.
