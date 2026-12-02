<?php

declare(strict_types=1);

namespace App\Modules\Orders\Models;
use App\Modules\Products\Models\Product;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Modules\Orders\Database\factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
/**
 * Price/name are SNAPSHOTS taken at purchase time, so later catalogue edits never rewrite history.
 */
class OrderItem extends Model
{
    use HasUuids, HasFactory;
    protected $table = 'order_items';

    protected $fillable = ['order_id', 'product_id', 'unit_price', 'quantity', 'product_snapshot'];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'quantity' => 'integer',
            'product_snapshot' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected static function newFactory()
    {
        return OrderItemFactory::new();
    }
}
