<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $guarded = ['id', 'used_count'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];
    }

    /** Kode selalu disimpan uppercase agar pencarian tidak peka huruf besar/kecil (FR-17). */
    protected function code(): Attribute
    {
        return Attribute::set(fn (string $v) => strtoupper(trim($v)));
    }
}
