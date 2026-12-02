<?php

/*
|--------------------------------------------------------------------------
| إعدادات RabbitMQ الموحدة
|--------------------------------------------------------------------------
| هذا الملف مصدر الحقيقة لأسماء الطوابير والـ Exchange الخاص بالـ DLQ.
| يستخدمه: أمر rabbitmq:topology (لإنشاء الطوابير)، والناشر الذي يرسل الرسائل الفاشلة.
*/

return [
    'host' => env('RABBITMQ_HOST', '127.0.0.1'),
    'port' => (int) env('RABBITMQ_PORT', 5672),
    'user' => env('RABBITMQ_USER', 'guest'),
    'password' => env('RABBITMQ_PASSWORD', 'guest'),
    'vhost' => env('RABBITMQ_VHOST', '/'),

    // الطوابير العادية: الإشعارات (بريد) والبث الفوري (Broadcast)
    // [إصلاح] العمال يستهلكون من notifications و broadcasts و default (انظر أمر الـ worker في docker-compose.yml)،
    // لكن الأمر rabbitmq:topology كان يُنشئ notifications فقط. فبعد أي إعادة تشغيل لـ RabbitMQ بلا بيانات قديمة تبقى الطوابير
    // الأخرى غير موجودة، ويسجّل RabbitMQ خطأ "not_found: no queue 'default'" كل ثانية من كل عامل.
    // الآن تُعلَن كلها (durable) عند بدء كل عامل. 'default' فعلية: SendOtpJob و UploadImageToS3 لا يحدّدان طابوراً.
    'queues' => ['notifications', 'broadcasts', 'default'],


    'dead_letter_exchange' => 'shop.dlx',
    'dead_letter_queue' => 'notifications.dlq',
    'dead_letter_routing_key' => 'notifications.dead',
];
