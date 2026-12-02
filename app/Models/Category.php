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
     * Cache berisi array biasa: store database Laravel 13 tidak meng-unserialize objek.
     */
    public static function nav(): Collection
    {
        $tree = Cache::rememberForever('nav', function () {
            $all = static::where('is_active', true)
                ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('sort')
                ->get(['id', 'parent_id', 'name', 'slug']);
            $row = fn (Category $c) => ['name' => $c->name, 'slug' => $c->slug, 'products_count' => $c->products_count];

            return $all->whereNull('parent_id')->map(function (Category $parent) use ($all, $row) {
                $children = $all->where('parent_id', $parent->id)->map($row)->values()->all();

                return $row($parent) + [
                    'children' => $children,
                    'products_total' => $parent->products_count + array_sum(array_column($children, 'products_count')),
                ];
            })->values()->all();
        });

        return collect($tree)->map(fn (array $c) => (object) ([
            'children' => collect($c['children'])->map(fn (array $k) => (object) $k),
        ] + $c));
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
