<?php

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Modules\Orders\Database\factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Order extends Model
{
    use HasUuids, HasFactory;
    protected $table = 'orders';

    protected $fillable = ['user_id', 'reservation_id', 'status', 'total_amount', 'order_number'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'total_amount' => 'decimal:2',
        ];
    }

    public static function booted()
    {
        static::creating(function ($order) {
            $order->order_number = static::generateOrderNumber();
        });
    }
    private static function generateOrderNumber(): int
    {
        do {
            $number = random_int(100000000000000, 999999999999999);
        } while (self::where('order_number', $number)->exists());
        return $number;
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function newFactory()
    {
        return OrderFactory::new();
    }

}
