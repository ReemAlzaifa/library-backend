# واجهة API لاستعارة الكتب (Library Borrowing API)

واجهة REST (Laravel 12 + Sanctum) مع لوحة تحكم ويب صغيرة لصاحب المكتبة، لتطبيق استعارة الكتب. تطبيق Flutter موجود في مستودع `library-mobile`.

النسخة الإنكليزية: README.md

## التقنيات

- PHP 8.2 أو أحدث، وLaravel 12، وLaravel Sanctum (توكن للـ API وجلسة session للوحة الويب)
- MySQL / MariaDB (اسم القاعدة `library`)
- لوحة الويب: Blade مع Bootstrap 5.3.3 من CDN (jsDelivr)، فيلزم اتصال بالإنترنت لتحميل التنسيق، ولا يلزم Node.js
- الاختبارات: PHPUnit على SQLite بالذاكرة (لا يلزم MySQL لتشغيلها)

مجرّب على: PHP 8.2.12 (XAMPP) وComposer 2.10.3 وMariaDB 10.4.32 وWindows PowerShell 5.1.

## التشغيل السريع

~~~powershell
git clone https://github.com/janaabouhousin-jna/library-backend.git
cd library-backend
composer install
copy .env.example .env
php artisan key:generate
~~~

1. شغّل MySQL / MariaDB (من XAMPP شغّل وحدة MySQL) وأنشئ قاعدة بيانات فارغة باسم `library`.
2. راجع قيم `DB_*` في ملف `.env`. الافتراضي: host `127.0.0.1` وport `3306` والمستخدم `root` وكلمة مرور فارغة.
3. أنشئ الجداول والبيانات التجريبية. هذا الأمر يحذف كل جداول القاعدة:

~~~powershell
php artisan migrate:fresh --seed
php artisan serve
~~~

الـ API الآن على `http://127.0.0.1:8000/api/v1` واللوحة على `http://127.0.0.1:8000/login`.

ملاحظات:

- الـ session والـ cache والـ queue تستخدم driver اسمه `database` (انظر `.env.example`)، لذلك نفّذ الـ migrations قبل فتح اللوحة.
- الـ Seeders ترفض العمل عندما يكون `APP_ENV=production`.
- الأمر `copy` لويندوز، وعلى macOS/Linux استخدم `cp`.

## حسابات التجربة

| الدور | الاسم | رقم الهاتف | كلمة المرور |
|---|---|---|---|
| owner (صاحب المكتبة) | Library Owner | `0990000001` | `123456` |
| borrower (مستعير) | Ahmad | `0991234567` | `123456` |

كلمات المرور هذه للتطوير المحلي فقط.

حسابا التجربة مؤكَّدا الإيميل مسبقاً (`owner@readrelay.test` و`ahmad@readrelay.test`) ويدخلان برقم الهاتف. أما الحسابات الجديدة عبر `POST /auth/register` فيجب تأكيد إيميلها أولاً، ويظهر الكود في `storage/logs/laravel.log` عندما يكون `MAIL_MAILER=log`.

البيانات التجريبية: 5 تصنيفات و15 كتاباً (كتاب "The Selfish Gene" كميته 0 لتجربة نفاد الكمية)، وطلب واحد للمستعير Ahmad (`preparing` و`unpaid` ودفع نقدي): Clean Code × 1 و1984 × 2، والمجموع 35.48.

## استخدام الـ API

- الرابط الأساسي: `http://127.0.0.1:8000/api/v1`
- أرسل `Accept: application/json`. واختر اللغة بالهيدر `Accept-Language: ar` أو `en`.
- المصادقة: `POST /auth/register` ينشئ حساباً غير مؤكَّد ويرسل كوداً من 6 أرقام إلى الإيميل (بدون token)، و`POST /auth/verify-email` يؤكّده ويرجع الـ token. و`POST /auth/login` يرجع token للحسابات المؤكَّدة (الحسابات القديمة بدون إيميل تبقى تدخل)، أرسله بالهيدر `Authorization: Bearer <token>`. تنتهي صلاحية التوكن بعد `SANCTUM_EXPIRATION` دقيقة (الافتراضي 10080 أي 7 أيام).
- شكل الرد: نجاح `{ "success": true, "message": "...", "data": ... }` وخطأ `{ "success": false, "message": "...", "errors": ... }`. أكواد الحالة المستخدمة: 200 و201 و401 و403 و404 و422 و429 و500.
- حدود الطلبات: تسجيل الدخول 5 بالدقيقة لكل (هاتف + IP)، والتسجيل 10 بالدقيقة لكل IP، وتأكيد الإيميل 10 بالدقيقة لكل (هاتف + IP)، وإعادة إرسال الكود 3 بالدقيقة لكل (هاتف + IP) مع فاصل 60 ثانية بين كل كود، وإنشاء الطلبات 10 بالدقيقة لكل مستخدم، ورفع إثبات الدفع 10 بالدقيقة لكل مستخدم.

## الـ Endpoints

| الطريقة | المسار | الصلاحية | الوظيفة |
|---|---|---|---|
| POST | `/auth/register` | عام | تسجيل حساب مستعير جديد (يرسل كود تحقق إلى الإيميل، بدون token) |
| POST | `/auth/verify-email` | عام | تأكيد الإيميل بالكود المكوّن من 6 أرقام (يرجع token) |
| POST | `/auth/resend-code` | عام | إعادة إرسال كود التحقق |
| POST | `/auth/login` | عام | تسجيل الدخول برقم الهاتف وكلمة المرور (يرجع token، ويجب أن يكون الإيميل مؤكَّداً) |
| POST | `/auth/logout` | أي مستخدم مسجّل | حذف الـ token الحالي |
| GET | `/auth/me` | أي مستخدم مسجّل | بيانات المستخدم الحالي |
| PUT | `/profile` | أي مستخدم مسجّل | تعديل الاسم واللغة |
| POST | `/device-token` | أي مستخدم مسجّل | حفظ device token للإشعارات |
| GET | `/categories` | أي مستخدم مسجّل | قائمة التصنيفات |
| POST | `/categories` | صاحب المكتبة | إضافة تصنيف |
| GET | `/books` | أي مستخدم مسجّل | قائمة الكتب (ترقيم، فلتر تصنيف، بحث) |
| GET | `/books/{book}` | أي مستخدم مسجّل | تفاصيل كتاب |
| POST | `/books` | صاحب المكتبة | إضافة كتاب |
| PUT | `/books/{book}` | صاحب المكتبة | تعديل كتاب |
| DELETE | `/books/{book}` | صاحب المكتبة | حذف كتاب |
| GET | `/orders` | أي مستخدم مسجّل | قائمة الطلبات (المستعير: طلباته، والمالك: الكل) |
| POST | `/orders` | المستعير | إنشاء طلب |
| GET | `/orders/{order}` | صاحب المكتبة / المستعير (طلبه فقط) | تفاصيل طلب |
| PATCH | `/orders/{order}/status` | صاحب المكتبة | تغيير الحالة للأمام فقط: preparing ثم sent ثم received. المستعير يتابع الحالة فقط (محاولة التغيير ترجع 403) |
| PATCH | `/orders/{order}/payment` | صاحب المكتبة | تغيير حالة الدفع (paid / unpaid) |
| GET | `/payment-info` | أي مستخدم مسجّل | معلومات حساب المكتبة للدفع بالتحويل |
| POST | `/orders/{order}/payment-proof` | المستعير | رفع إثبات التحويل (ملف PDF بالحقل `proof`) لطلب `transfer` غير مدفوع |
| GET | `/orders/{order}/payment-proof` | صاحب المكتبة / المستعير (طلبه فقط) | تنزيل ملف الإثبات (يرجع PDF وليس JSON) |
| GET | `/notifications` | أي مستخدم مسجّل | قائمة إشعاراتي |
| PATCH | `/notifications/{notification}/read` | أي مستخدم مسجّل | تعليم إشعار كمقروء |
| GET | `/favorites` | المستعير | قائمة الكتب المفضلة |
| POST | `/favorites/{book}` | المستعير | إضافة كتاب للمفضلة |
| DELETE | `/favorites/{book}` | المستعير | إزالة كتاب من المفضلة |
| GET | `/reports/summary` | صاحب المكتبة | ملخص الطلبات والكتب المستعارة لفترة زمنية |
| GET | `/reports/top-books` | صاحب المكتبة | الكتب الأكثر استعارة لفترة زمنية (مرتبة حسب الكمية، `limit` من 1 إلى 50، الافتراضي 10) |

التفاصيل الكاملة للطلب والرد: `docs/api/openapi.json`.

## قواعد العمل

- الأدوار: `owner` و`borrower`. التسجيل ينشئ دائماً حساب `borrower`.
- التحقق بالإيميل: التسجيل يتطلب إيميلاً. يبقى الحساب غير مؤكَّد (بدون token) حتى يُؤكَّد الكود المكوّن من 6 أرقام المرسل إلى الإيميل (صلاحيته 10 دقائق، و5 محاولات، و60 ثانية بين كل كود). الحسابات القديمة بدون إيميل تبقى تدخل.
- إنشاء الطلب للمستعير فقط. السيرفر يحسب الأسعار والمجموع ولا يعتمد على أي قيمة من التطبيق، والعملية كلها داخل DB transaction واحدة. طلب كمية أكبر من المتوفرة يرجع 422.
- حالة الطلب تتقدم للأمام فقط: `preparing` ثم `sent` ثم `received`. صاحب المكتبة وحده يغيّر الحالة، والمستعير يتابعها فقط (محاولته تغييرها ترجع 403).
- تُخصم الكميات مرة واحدة فقط عند الانتقال إلى `sent`، داخل transaction مع قفل الصفوف. وإذا لم تكفِ الكمية يرجع 422.
- حالة الدفع (`unpaid` / `paid`) يغيّرها صاحب المكتبة فقط. وطريقة الدفع `cash` أو `card` أو `transfer` (اختيار فقط، ولا تُخزَّن بيانات بطاقة).
- الدفع بالتحويل (`transfer`): `GET /payment-info` يرجع معلومات حساب المكتبة. بعد إنشاء الطلب يرفع المستعير إثبات التحويل كملف PDF فقط (حتى 5MB) بالحقل `proof` عبر `POST /orders/{order}/payment-proof`. الرفع اختياري ويمكن استبداله ما دام الطلب `unpaid`، وصاحب المكتبة يراجع الإثبات ويقرر `paid` يدوياً (لا يوجد تحقق آلي). وتنزيل الإثبات يرجع ملف PDF مباشرة (بدون غلاف JSON) ويحتاج الهيدر `Authorization: Bearer`.
- الإشعارات: الطلب الجديد يُشعر صاحب المكتبة، وتغيير حالة الطلب يُشعر المستعير. والنص حسب لغة المستلم.

## لوحة الويب (صاحب المكتبة)

- افتح `/login` وسجّل الدخول بحساب owner. حسابات المستعيرين تُرفض.
- بعد الدخول تصل إلى `/dashboard/report`: تقرير الطلبات لفترة زمنية (`from` / `to`) فيه إجمالي الطلبات وعدد الكتب المستعارة والطلبات حسب الحالة وجدول يومي. الافتراضي هو الشهر الحالي حتى اليوم (UTC)، والحد الأقصى للفترة 366 يوماً.
- زر اللغة (عربي / English) يبدّل اتجاه الصفحة (RTL / LTR). واللغة الافتراضية العربية.
- اللوحة تستخدم نفس الـ Services التي يستخدمها الـ API.
- قيد معروف: رسالتا خطأ الفترة (`to` قبل `from`، أو فترة أكبر من 366 يوماً) تظهران بالإنكليزية حتى في الصفحة العربية.

## تذكير الإرجاع

الأمر `php artisan reminders:send-returns` يرسل للمستعير إشعار `return_reminder` لعناصر الطلب القريبة من تاريخ الإرجاع أو المتأخرة، مرة واحدة لكل عنصر (يُسجَّل في `reminder_sent_at`). والنص يختلف بين: قبل الموعد، ويوم الموعد، ومتأخر.

الأمر مجدول يومياً الساعة 08:00 (حسب `app.timezone` وهو UTC حالياً). للتجربة المحلية شغّل `php artisan schedule:work`، وعلى سيرفر حقيقي أضف cron يشغّل `php artisan schedule:run` كل دقيقة.

## الاختبارات

~~~powershell
php artisan test
~~~

وقت كتابة هذا الملف: 73 اختباراً ناجحاً (371 assertion).

## التوثيق

الملف `docs/api/openapi.json` بصيغة OpenAPI 3.0.3 (اسمه "Library Borrowing API" والإصدار 1.0.0 وفيه 30 عملية). يمكن استيراده في ApiDog أو Postman أو Swagger. وأمثلة الـ JSON موجودة في `docs/api/examples/`: `books_list_response.json` و`create_order_request.json` و`create_order_transfer_request.json` و`login_response.json` و`notification.json` و`order_response.json` و`payment_info.json` و`register_response.json` و`report_summary.json` و`report_top_books.json` و`validation_error.json` و`verify_email_request.json`.

## مشاركة السيرفر مع الفريق (ngrok)

نزّل ngrok وأنشئ حساباً مجانياً وأضف الـ authtoken مرة واحدة. بعدها:

~~~powershell
ngrok config add-authtoken YOUR_AUTHTOKEN
php artisan serve
ngrok http 8000
~~~

في تطبيق الموبايل استخدم رابط HTTPS الذي يطبعه ngrok، متبوعاً بـ `/api/v1`، كرابط أساسي. وقد يتغيّر الرابط عند إعادة تشغيل ngrok.

## قواعد Git

- ممنوع الرفع المباشر على `main` أو `develop`؛ كل تعديل يمر عبر Pull Request مع مراجعة من عضو آخر.
- فرع لكل ميزة (`feature/...`) وبادئات الـ commits: `feat:` و`fix:` و`docs:` و`test:` و`chore:`.
- لا ترفع `.env` ولا `vendor/` أبداً.