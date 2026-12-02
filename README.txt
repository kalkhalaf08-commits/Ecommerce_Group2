# E-Commerce Microservices & Observability System (Group 2)
مشروع مقرر تطبيقات الإنترنت — نظام التجارة الإلكترونية والمراقبة اللحظية

نظام تجارة إلكترونية متكامل مبني وفق معمارية الخدمات المصغرة (Microservices Architecture)، يدمج بين معالجة الطلبات المتزامنة وغير المتزامنة، وتوزيع الأحمال، والتتبع الموزع، ومنظومة مراقبة وتنبيهات لحظية متكاملة.

---

## البنية المعمارية للنظام (System Architecture)

| الخدمة / المكون | التقنية المستخدمة | الدور في النظام |
| :--- | :--- | :--- |
| API Gateway / Load Balancer | Nginx | توزيع الطلبات الواردة بالتساوي (Round-Robin) على حاويات التطبيق |
| Core E-Commerce Service | Laravel (PHP) — 3 Replicas | إدارة المستخدمين، المنتجات، السلة، والطلبات (shop-app) |
| Frontend Application | React (Vite) | واجهة المستخدم التفاعلية للمتجر (my-react-app) |
| Inventory Microservice | Java + gRPC | إدارة المخزون والتحقق من التوفر عبر اتصال عالي الأداء (gRPC) |
| Message Broker | RabbitMQ | معالجة المهام الخلفية غير المتزامنة (notifications + DLQ) |
| Database & Cache | MySQL + Redis | تخزين البيانات الأساسية وتجميع المقاييس اللحظية عبر Redis Pipelines |
| Observability & Alerting | Prometheus + Grafana | جمع المقاييس، عرض لوحات الأداء، وإطلاق التنبيهات التلقائية |

---

## الميزات الهندسية المنفذة (Requirements 1 – 6)

* التواصل بين الخدمات (gRPC & REST): ربط خدمة المتجر (Laravel) بخدمة المخزون (Java) عبر بروتوكول gRPC لضمان سرعة التحقق من الكميات وتحديثها.
* التوسع الأفقي وتوزيع الأحمال (Horizontal Scaling): تشغيل 3 نسخ متطابقة (3 Replicas) من خدمة shop-app خلف موزع أحمال Nginx لضمان الاستقرار تحت الضغط.
* المعالجة غير المتزامنة والموثوقية (Async Queues & DLQ): فصل إرسال الإشعارات عبر طوابير RabbitMQ مع دعم طابور الرسائل الفاشلة (Dead Letter Queue) لمنع ضياع المهام.
* التسجيل المهيكل والتتبع (Structured Logging & Tracing): تنسيق السجلات بصيغة JSON، وإخفاء البيانات الحساسة تلقائياً (SensitiveDataMasker / LogMasker)، وتتبع مسار الطلبات عبر الخدمات.
* المراقبة وقواعد التنبيه (Observability & Alerting):
  * تصدير مقاييس الأداء (http_requests_total و http_request_duration_seconds) لقياس زمن الاستجابة (p50, p95, p99).
  * لوحة مراقبة مجهزة تلقائياً في Grafana (shop-observability).
  * قواعد تنبيه ذكية في Prometheus (HighErrorRate عند تجاوز أخطاء 5xx نسبة 5%، و QueuePileUp عند تراكم الرسائل في الطابور).

---

## طريقة التشغيل (How to Run)

1. تشغيل جميع الحاويات وبناء الخدمات من المجلد الرئيسي للمشروع:
docker compose up -d --build
2. التأكد من حالة الحاويات العاملة:
docker compose ps
---

## روابط الوصول والمراقبة (Endpoints & Dashboards)

* واجهة المتجر (Frontend): http://localhost:5173
* لوحة المراقبة الرسومية (Grafana): http://localhost:3000
* محرك المقاييس والتنبيهات (Prometheus): http://localhost:9091
* واجهة إدارة الطوابير (RabbitMQ Management): http://localhost:15672
