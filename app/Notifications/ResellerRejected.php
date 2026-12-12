<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class ResellerRejected extends ShopNotification
{
    public function __construct(public User $reseller, public ?string $reason = null)
    {
        parent::__construct();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('Pendaftaran reseller belum disetujui')
            ->greeting('Halo '.$this->reseller->name.',')
            ->line('Mohon maaf, pendaftaran reseller Anda belum bisa kami setujui.');

        return $this->reason ? $mail->line('Alasan: '.$this->reason) : $mail;
    }

    public function toWhatsApp(object $notifiable): string
    {
        return "Halo {$this->reseller->name}, mohon maaf pendaftaran reseller Hureeya Hijab Anda belum bisa kami setujui."
            .($this->reason ? "\nAlasan: {$this->reason}" : '');
    }
}
