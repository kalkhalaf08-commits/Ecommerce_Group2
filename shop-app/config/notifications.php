<?php

/*
|--------------------------------------------------------------------------
| إعدادات الإشعارات (Requirement 4)
|--------------------------------------------------------------------------
*/

return [
    // بريد الاختبار: يستقبل إشعارات الطلبات عندما لا يملك الزبون بريداً (حسابات الهاتف)
    'fallback_email' => env('NOTIFICATION_FALLBACK_EMAIL'),
    // محاكاة عمل ثقيل (مثل معالجة دفع وهمية) داخل العامل، بالثواني.
    'simulated_work_seconds' => (int) env('NOTIFICATION_SIMULATED_WORK_SECONDS', 3),

    // لعرض مسار الـ DLQ عملياً: عند true تفشل كل مهمة فشلاً دائماً.
    'force_failure' => (bool) env('NOTIFICATION_FORCE_FAILURE', false),
];
