<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * [الطلب 3 - تدقيق] فهارس ناقصة (PostgreSQL لا يُنشئ فهرساً تلقائياً لمفاتيح FK).
 * CONCURRENTLY: لا يقفل الكتابة على الجداول الكبيرة، ويتطلب تعطيل المعاملة للمigration.
 */
return new class extends Migration {
    public $withinTransaction = false;

    public function up(): void
    {
        // فلترة المنتجات بالتصنيف + whereHas('category') + حذف cascade
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS products_category_active_idx ON products (category_id, is_active)');
        // التحقق من FK (restrictOnDelete) وربط المنتج بالطلبات
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS order_items_product_id_idx ON order_items (product_id)');
        // قائمة الطلبات للمسؤول: WHERE status = ? ORDER BY created_at DESC
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS orders_status_created_idx ON orders (status, created_at DESC)');
        // قائمة المنتجات الافتراضية: ORDER BY updated_at DESC
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS products_updated_at_idx ON products (updated_at DESC)');
        // بحث LIKE '%term%' لا يستفيد من btree: نحتاج pg_trgm + GIN
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS products_name_trgm_idx ON products USING gin (name gin_trgm_ops)');
    }

    public function down(): void
    {
        foreach (['products_category_active_idx', 'order_items_product_id_idx', 'orders_status_created_idx', 'products_updated_at_idx', 'products_name_trgm_idx'] as $i) {
            DB::statement("DROP INDEX CONCURRENTLY IF EXISTS {$i}");
        }
    }
};
