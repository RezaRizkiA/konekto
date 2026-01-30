<?php

namespace App\Notifications;

use App\Models\Expert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExpertApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Expert $expert
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('🎉 Selamat! Profil Expert Anda Telah Disetujui')
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line('Kabar baik! Profil expert Anda telah ditinjau dan disetujui oleh tim Konekto.')
            ->line('Sekarang profil Anda sudah aktif dan terlihat di platform. Pengguna dapat mulai mencari dan memesan konsultasi dengan Anda.')
            ->action('Masuk ke Dashboard', route('expert.dashboard'))
            ->line('Tips untuk memulai:')
            ->line('• Pastikan jadwal ketersediaan Anda sudah benar')
            ->line('• Lengkapi profil dengan foto profesional')
            ->line('• Mulai respons cepat terhadap permintaan booking')
            ->salutation('Selamat bergabung! 🚀');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'expert_approved',
            'title' => 'Profil Expert Disetujui',
            'message' => 'Selamat! Profil expert Anda telah disetujui. Anda sekarang bisa menerima booking.',
            'expert_id' => $this->expert->id,
        ];
    }
}
