<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class ResellerApproved extends ShopNotification
{
    public function __construct(public User $reseller)
    {
        parent::__construct();
    }

    private function level(): string
    {
        return $this->reseller->resellerLevel?->name ?? '-';
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Akun reseller Anda disetujui')
            ->greeting('Halo '.$this->reseller->name.',')
            ->line('Akun reseller Anda sudah disetujui dengan level **'.$this->level().'**. Harga grosir sudah bisa Anda lihat setelah masuk.')
            ->action('Masuk', route('login'));
    }

    public function toWhatsApp(object $notifiable): string
    {
        return "Halo {$this->reseller->name}, akun reseller Hureeya Hijab Anda sudah disetujui (level {$this->level()}). 🎉\nMasuk untuk melihat harga grosir: ".route('login');
    }
}
