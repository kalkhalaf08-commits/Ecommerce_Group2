<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    use HasUuids;
    protected $table = 'files';
    protected $fillable = ['owner_id', 'owner_type', 'filename', 'url'];

    public function owner()
    {
        return $this->morphTo();
    }
}
