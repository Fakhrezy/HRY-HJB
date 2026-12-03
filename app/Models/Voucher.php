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

    public static function findCode(?string $code): ?self
    {
        return $code ? self::where('code', strtoupper(trim($code)))->first() : null;
    }

    /** Alasan voucher tidak bisa dipakai, atau null jika berlaku (FR-18). */
    public function problem(int $subtotal, ?User $user): ?string
    {
        $reseller = (bool) $user?->isApprovedReseller();

        return match (true) {
            // Voucher reseller tampak tidak ada bagi non-reseller, agar kodenya tidak bisa ditebak.
            ! $this->is_active, $this->starts_at?->isFuture(), $this->audience === 'reseller' && ! $reseller => 'Kode voucher tidak valid.',
            (bool) $this->ends_at?->isPast() => 'Voucher sudah berakhir.',
            $this->quota !== null && $this->used_count >= $this->quota => 'Kuota voucher sudah habis.',
            $this->audience === 'retail' && $reseller => 'Voucher ini tidak berlaku untuk reseller.',
            $subtotal < $this->min_subtotal => 'Minimal belanja '.rupiah($this->min_subtotal).' untuk voucher ini.',
            default => null,
        };
    }
}
