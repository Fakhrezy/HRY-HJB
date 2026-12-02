<?php

namespace App\Exceptions;

use App\Models\ProductVariant;
use RuntimeException;

class InsufficientStock extends RuntimeException
{
    public function __construct(public ProductVariant $variant, public int $available)
    {
        parent::__construct("Stok {$variant->sku} tidak cukup (tersisa {$available}).");
    }
}
