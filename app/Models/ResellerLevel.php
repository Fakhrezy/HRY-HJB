<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'discount_percent', 'sort'])]
class ResellerLevel extends Model
{
    protected function casts(): array
    {
        return ['discount_percent' => 'decimal:2'];
    }
}
