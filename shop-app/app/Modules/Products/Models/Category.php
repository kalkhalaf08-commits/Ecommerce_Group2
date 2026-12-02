<?php

namespace App\Modules\Products\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use App\Models\File;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Modules\Products\Database\factories\CategoryFactory;
class Category extends Model
{
    use HasUuids, HasFactory;
    protected $table = 'categories';

    protected $fillable = ['parent_id', 'name', 'description', 'slug', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function image()
    {
        return $this->morphOne(File::class, 'owner');
    }

    protected static function newFactory()
    {
        return CategoryFactory::new();
    }
}
