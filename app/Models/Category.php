<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('nav'));
        static::deleted(fn () => Cache::forget('nav'));
    }

    /**
     * Kategori induk aktif + sub-kategori aktif, dengan jumlah produk aktif
     * (products_total = milik sendiri + anak). Untuk navbar, footer, beranda.
     */
    public static function nav(): Collection
    {
        return Cache::rememberForever('nav', function () {
            $all = static::where('is_active', true)
                ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('sort')
                ->get();

            return $all->whereNull('parent_id')->map(function (Category $parent) use ($all) {
                $children = $all->where('parent_id', $parent->id)->values();
                $parent->setRelation('children', $children);
                $parent->products_total = $parent->products_count + $children->sum('products_count');

                return $parent;
            })->values();
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
