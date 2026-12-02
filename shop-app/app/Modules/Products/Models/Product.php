<?php

declare(strict_types=1);

namespace App\Modules\Products\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\File;
use App\Modules\Products\Database\factories\ProductFactory;
class Product extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'products';

    protected $fillable = ['sku', 'slug', 'category_id', 'name', 'description', 'price', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function images()
    {
        return $this->morphMany(File::class, 'owner');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    protected static function newFactory()
    {
        return ProductFactory::new();
    }



}
