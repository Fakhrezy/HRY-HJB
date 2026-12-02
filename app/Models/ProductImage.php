<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    protected $guarded = ['id'];

    /** Foto seeder ada di public/img, unggahan admin di disk public. */
    public function getUrlAttribute(): string
    {
        return str_starts_with($this->path, 'img/') ? asset($this->path) : Storage::disk('public')->url($this->path);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
