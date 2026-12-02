<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestockRequest extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['product_variant_id', 'user_id', 'phone', 'notified_at'];

    protected $casts = ['notified_at' => 'datetime'];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
