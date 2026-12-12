<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\Stock;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    /** Status akhir: notifikasi berikutnya diabaikan agar stok tidak dilepas dua kali. */
    public const FINAL = ['paid', 'processing', 'shipped', 'completed', 'cancelled', 'rejected', 'expired'];

    public const STATUS_LABELS = [
        'awaiting_confirmation' => 'Menunggu konfirmasi',
        'pending_payment' => 'Menunggu pembayaran',
        'paid' => 'Dibayar',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'rejected' => 'Ditolak',
        'expired' => 'Kedaluwarsa',
    ];

    protected $guarded = ['id'];

    protected $hidden = ['access_token'];

    protected function casts(): array
    {
        return [
            'payment_expires_at' => 'datetime',
            'payment_reminded_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** Tautan lacak dengan token, bisa dibuka tamu tanpa login. */
    public function trackingUrl(): string
    {
        return route('orders.show', ['order' => $this, 'token' => $this->access_token]);
    }

    /** Pembeli (tamu atau member) dihubungi lewat email + HP yang diisi saat checkout. */
    public function customer(): AnonymousNotifiable
    {
        return Notification::route('mail', $this->email)->route('whatsapp', $this->phone);
    }

    public function canPay(): bool
    {
        return $this->status === 'pending_payment' && $this->payment_expires_at?->isFuture() && $this->midtrans_snap_token;
    }

    /**
     * Kembalikan stok dan kuota voucher yang ditahan order ini (expire/cancel/Snap gagal).
     * Pemanggil wajib memastikan hanya sekali (cek status di dalam transaksi + lockForUpdate).
     */
    public function release(): void
    {
        foreach ($this->items()->with('variant')->get() as $item) {
            if ($item->variant) {
                Stock::move($item->variant, $item->qty, 'order_released', $this->id);
            }
        }
        if ($this->voucher_code) {
            Voucher::where('code', $this->voucher_code)->where('used_count', '>', 0)->decrement('used_count');
        }
    }

    /** HRY-YYYYMMDD-XXXX; XXXX acak agar jumlah order harian tidak terbaca dari nomor. */
    public static function newNumber(): string
    {
        do {
            $number = 'HRY-'.now()->format('Ymd').'-'.Str::upper(Str::random(4));
        } while (self::where('number', $number)->exists());

        return $number;
    }
}
