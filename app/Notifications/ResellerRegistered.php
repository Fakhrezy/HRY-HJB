<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class ResellerRegistered extends ShopNotification
{
    public function __construct(public User $reseller, public bool $toAdmin = false)
    {
        parent::__construct();
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->toAdmin) {
            return (new MailMessage)->subject('Reseller baru: '.$this->reseller->name)
                ->line("{$this->reseller->name} ({$this->reseller->phone}) mendaftar sebagai reseller dan menunggu persetujuan.");
        }

        return (new MailMessage)->subject('Pendaftaran reseller diterima')
            ->greeting('Halo '.$this->reseller->name.',')
            ->line('Terima kasih sudah mendaftar sebagai reseller Hureeya Hijab. Pendaftaran Anda sedang kami cek.')
            ->line('Kami akan mengabari lewat email dan WhatsApp setelah akun disetujui.');
    }

    public function toWhatsApp(object $notifiable): string
    {
        return $this->toAdmin
            ? "👤 Reseller baru: {$this->reseller->name} · {$this->reseller->phone}\nMenunggu persetujuan di panel admin."
            : "Halo {$this->reseller->name}, pendaftaran reseller Hureeya Hijab sudah kami terima dan sedang dicek. Kami kabari lagi setelah disetujui. 🙏";
    }
}
