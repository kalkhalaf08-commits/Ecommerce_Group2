# المشروع الموحّد: مشروع طلب3 + الطلب الرابع (PostgreSQL)

## أولاً: الأخطاء التي وجدتها وأصلحتها

| # | الخطأ | أين كان | الإصلاح |
|---|---|---|---|
| 1 | `.env` يطلب PostgreSQL وخادمين `primary-main-db` و`replica-main-db`، والـ compose يشغّل MariaDB فقط | `docker-compose.yml` و`.env` | أضفت خدمتي PostgreSQL بنفس الأسماء والبيانات، وأبقيت MariaDB لخدمة المخزون فقط |
| 2 | لا توجد نسخة قراءة حقيقية (الخادم الفارغ بلا نسخ) | `shop-app/docker-compose.yaml` | نسخة تأخذ `pg_basebackup` تلقائياً ثم تتلقى التغييرات (`replica/entrypoint.sh`) |
| 3 | الـ Dockerfile لا يثبت حزم Composer، فلا يوجد `vendor` داخل الحاوية | `shop-app/Dockerfile` | أضفت Composer وتثبيت الحزم أثناء البناء |
| 4 | PHP-FPM يعمل على 9000 بلا خادم ويب، فلا يصل أي طلب HTTP | الـ compose | أضفت خدمة `nginx` وربطتها بـ `shop-app:9000` |
| 5 | Redis مذكور في `.env` (`CACHE_STORE=redis`) بلا خدمة | الـ compose | أضفت خدمة `redis` |
| 6 | دالة `announce()` معلّقة بالتعليق، فلا يُطلق حدث الطلب الجديد أبداً ولا يصل أي إشعار | `OrderService.php` | فعّلتها، واستدعيتها بعد نجاح الحفظ فقط |
| 7 | المُنشئ لا يحتوي `events` و`logger` اللازمين للإعلان | `OrderService.php` | أضفتهما (الاستيراد موجود أصلاً) |
| 8 | مجلد `bootstrap/` غير موجود، فلا يمكن تسجيل `BroadcastServiceProvider` | `bootstrap/providers.php` | سجّلته من داخل `NotificationsServiceProvider` بدل تعديل bootstrap |
| 9 | رفع صورة المنتج موجود أصلاً في نسختك (`UploadImageToS3`) | — | **لم أضف شيئاً**، لتفادي تكرار الميزة وكسرها |

## ثانياً: مكان كل ملف

**ملفات جديدة (أنشأتها):**
- `shop-app/config/rabbitmq.php`، `shop-app/config/notifications.php`، `shop-app/config/broadcasting.php`، `shop-app/config/reverb.php`
- `shop-app/app/Modules/Notifications/Support/DeadLetterPublisher.php`
- `shop-app/app/Modules/Notifications/Console/SetupRabbitMqTopologyCommand.php`
- `shop-app/app/Modules/Orders/Events/OrderPlacedBroadcast.php`، `OrderStatusChangedBroadcast.php`
- `shop-app/app/Providers/BroadcastServiceProvider.php`، `shop-app/routes/channels.php`
- `docker/postgres/primary/01-replication.sh`، `docker/postgres/replica/entrypoint.sh`
- `my-react-app/src/lib/echo.js`، `src/hooks/useAdminOrderFeed.js`، `src/hooks/useOrderStatusLive.js`

**ملفات معدّلة:**
- `shop-app/Dockerfile`، `shop-app/nginx.conf`، `docker-compose.yml` (الجذر)
- `shop-app/app/Modules/Orders/Services/OrderService.php`
- `shop-app/app/Modules/Notifications/Jobs/SendOrderPlacedNotificationJob.php`
- `shop-app/app/Modules/Notifications/Providers/NotificationsServiceProvider.php`
- `my-react-app/package.json`، `src/api/http.js`، `src/pages/OrdersPage.jsx`، `src/shop/MyOrderPage.jsx`، `src/pages/ProductFormModal.jsx`، `src/utils/orderStatus.js`، `.env.example`

**ملف يمكن حذفه (لا يُستخدم):** `shop-app/docker-compose.yaml` كان ملفاً منفصلاً، والتشغيل الآن من الجذر فقط.

## ثالثاً: أوامر التشغيل بالترتيب

**1) إضافة الحزم إلى Laravel (مرة واحدة، قبل البناء):**
```powershell
cd "C:\...\my_project_perfor\shop-app"
docker run --rm -v "${PWD}:/app" -w /app composer:2 composer require vladimir-yuldashev/laravel-queue-rabbitmq laravel/reverb --ignore-platform-reqs
```
**مهم:** يجب أن يتم هذا قبل البناء، لأن الصورة تثبّت الحزم من `composer.lock`.

**2) تثبيت حزم React:**
```powershell
cd "C:\...\my_project_perfor\my-react-app"
npm install
```

**3) تشغيل الخدمات:**
```powershell
cd "C:\...\my_project_perfor"
docker compose up -d --build
```
انتظر حتى تصبح `primary-main-db` و`redis` و`rabbitmq` بحالة `healthy`، ثم:

**4) الهجرات على PostgreSQL:**
```powershell
docker compose exec shop-app php artisan migrate --force
```

**5) إنشاء الطوابير (يحدث تلقائياً عند بدء العامل، ويمكن تنفيذه يدوياً):**
```powershell
docker compose exec shop-app php artisan rabbitmq:topology
```

## رابعاً: الاختبارات

### اختبار القاعدة والنسخة (PostgreSQL)

```powershell
# الأساسي يعرف أن النسخة متصلة
docker compose exec primary-main-db psql -U main-service-db-un -d main-service-db -c "SELECT client_addr, state FROM pg_stat_replication;"

# النسخة في وضع القراءة فقط
docker compose exec replica-main-db psql -U main-service-db-un -d main-service-db -c "SELECT pg_is_in_recovery();"
```
المتوقع: صف واحد بحالة `streaming`، و`pg_is_in_recovery` = `t`.

**اختبار التكرار الفعلي:** أنشئ طلباً، ثم اقرأ الطلب من النسخة:
```powershell
docker compose exec replica-main-db psql -U main-service-db-un -d main-service-db -c "SELECT COUNT(*) FROM orders;"
```
يجب أن يتطابق العدد مع الأساسي.

### الجزء الأول من الطلب الرابع (RabbitMQ)

افتح `http://localhost:15672` (guest/guest) و`http://localhost:8025` (Mailpit)، وأنشئ الطلبات من واجهة الزبون.

| الاختبار | الخطوات | المتوقع |
|---|---|---|
| الرد الفوري | أنشئ طلباً | يرد الخادم دون انتظار البريد (نحو ثانية) |
| الرسالة تنتظر | `docker compose stop notification-worker`، ثم أنشئ طلباً | `notifications` = Ready 1 |
| الإرسال | `docker compose start notification-worker` | بريد في Mailpit، وحالة `sent` في `notification_records` |
| عدة رسائل | أوقف العامل، أنشئ 3 طلبات، شغّله | 3 بريدات دون فقد |
| إعادة المحاولة | `docker compose stop mailpit`، أنشئ طلباً، ثم `start mailpit` | `failed` ثم `sent` |
| الـ DLQ | غيّر `NOTIFICATION_FORCE_FAILURE` إلى `"true"` في العامل، وأعد تشغيله | رسالة في `notifications.dlq` |

**ملاحظة:** مهلة إعادة المحاولة 10 ثوانٍ ثم 60 ثم 300. للعرض السريع غيّر `backoff()` مؤقتاً إلى `[1, 2, 3]`.

**فحص سجل الإشعارات:**
```powershell
docker compose exec primary-main-db psql -U main-service-db-un -d main-service-db -c "SELECT id, status, sent_at FROM notification_records ORDER BY id DESC LIMIT 5;"
```

## خامساً: ما لم يُنفَّذ بعد (من الطلب الثالث)

هذه بنود الطلب الثالث، ولم أتعامل معها في هذا التنفيذ لأن المطلوب الآن الطلب الرابع:
- ETag ليس مُربوطاً بأي مسار (الـ Middleware موجود في `app/Http/Middleware`).
- `products-slow` و`products-fast` غير موجودين.
- سكربتات k6 غير موجودة.
- Observer للمنتج غير موجود، والإبطال يتم يدوياً في الخدمة.
- عرض N+1 بطيء للمقارنة غير موجود.

## سادساً: حدود يجب معرفتها

- **لم أشغّل هذا التنفيذ.** لا توجد بيئة PHP أو Docker عندي، لذلك فحصت الأقواس وصياغة الملفات فقط.
- **أسماء ميزات الحزم:** تحقق من توقيعات دوال `laravel-queue-rabbitmq` و`reverb` بعد التثبيت، فهي ما تحدد نجاح الاختبار.
- **التوقيت:** النسخة تحتاج بضع ثوانٍ بعد أول تشغيل لتأخذ نسخة كاملة، فإن فشلت `replica-main-db` في البداية أعد تشغيلها.
- **الحد الأمني:** كلمات المرور في الـ compose للتجربة فقط، وتُغيَّر قبل النشر.
