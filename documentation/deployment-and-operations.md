# تشغيل المتجر محلياً، النسخ الاحتياطي، والتحضير للنشر على VPS (Abou Nakhra Store)

## 1. البيئة المحلية الحالية (Windows Localhost)

- **الرابط المحلي الحالي**: `http://localhost:8080/`
- **لوحة تحكم WordPress**: `http://localhost:8080/wp-admin/`
- **ملف بيانات الدخول المحلية الآمن (خارج مجلد الويب `app/`)**: `data/.local-credentials.json`
- **ملاحظة حول LocalWP والرابط `abou-nakhra-store.local`**:
  - لم يكن LocalWP مثبتاً على الجهاز ولا تتوفر صلاحيات Administrator لتعديل `C:\Windows\System32\drivers\etc\hosts` آلياً دون نافذة UAC.
  - تم إعداد بيئة محلية معزولة وآمنة 100% من نفس مكونات الإنتاج: **Apache 2.4.71 (Win64)** + **PHP 8.3.36 (ZTS)** + **MariaDB 11.4.14 (Win64)** مع فصل ملفات البيانات (`data/mysql`, `data/backups`) عن كود التطبيق (`app/`).
  - إذا رغبت مستقبلاً في استخدام `http://abou-nakhra-store.local` عبر LocalWP: ثبّت LocalWP كمسؤول، أنشئ موقعاً بنفس الاسم `abou-nakhra-store.local`، استورد أحدث نسخة قاعدة بيانات من `data/backups/<timestamp>/database.sql` (مع استبدال `http://localhost:8080` بـ `http://abou-nakhra-store.local` عبر `wp search-replace`) وانسخ `app/wp-content/themes/abou-nakhra`, `app/wp-content/plugins/abou-nakhra-core`, `app/wp-content/uploads`.

## 2. أوامر التشغيل والإيقاف والنسخ الاحتياطي

- **تشغيل المتجر محلياً**: `scripts\start-store.cmd` (أو `powershell -ExecutionPolicy Bypass -File scripts\start-store.ps1`)
- **إيقاف الخوادم المحلية**: `scripts\stop-store.cmd`
- **إنشاء نسخة احتياطية والتحقق منها**: `scripts\backup-store.cmd` (يحفظ `database.sql` + `uploads.zip` + `manifest.json` داخل `data/backups/<timestamp>/`)
- **تنفيذ أوامر WP-CLI**: `scripts\wp.cmd <command>`

## 3. متطلبات النشر لاحقاً على خادم VPS (Ubuntu 24.04 / Nginx أو Apache + MariaDB)

1. تأمين شهادة SSL/HTTPS عبر Let's Encrypt (`certbot`) وتحديث `WP_HOME` و`WP_SITEURL` إلى الدومين الإنتاجي.
2. نقل مجلدات الكود المستقلة فقط:
   - `app/wp-content/themes/abou-nakhra/`
   - `app/wp-content/plugins/abou-nakhra-core/`
   - `app/wp-content/uploads/`
3. استيراد نسخة قاعدة البيانات عبر `mariadb` ثم تنفيذ `wp search-replace 'http://localhost:8080' 'https://yourdomain.com' --all-tables`.
4. ضبط `WP_DEBUG = false` و`WP_DEBUG_LOG = false` أو تقييد الوصول إلى `debug.log` في خادم الإنتاج.
5. إكمال مفاتيح الدفع الإلكتروني في لوحة التحكم (`سنتر أبو نخرة -> إعدادات المتجر`):
   - `Paymob API Key`
   - `Paymob Integration ID`
   - `Paymob iFrame ID`
   - `Paymob HMAC Secret`
   وضبط رابط Webhook في حساب Paymob على: `https://yourdomain.com/wp-json/abou-nakhra/v1/paymob/webhook`
6. تحديد أسعار الشحن الفعلية للمناطق والمحافظات في `سنتر أبو نخرة -> مناطق الشحن` بدلاً من القيم المفتوحة غير المسعّرة مسبقاً.
7. إزالة أو إخفاء منتجات عينة الاختبار (`SKU: SMPL-*`) قبل استيراد الكتالوج الفعلي للمتجر (500–2000 منتج) عبر `سنتر أبو نخرة -> استيراد وتصدير CSV`.
