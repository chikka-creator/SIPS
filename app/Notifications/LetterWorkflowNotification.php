<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LetterWorkflowNotification extends Notification
{
    use Queueable;

    /**
     * Payload hanya menyimpan letter_id + event + teks pesan.
     * URL TIDAK disimpan: tautan dibuat saat render/controller dengan
     * route('letters.show', ...) agar tidak rusak oleh perubahan
     * APP_URL/host/port (penyebab bug 404 notifikasi seed).
     */
    public function __construct(
        public int $letterId,
        public string $letterTitle,
        public string $message,
        public string $status,
        public string $event = 'updated',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'letter_id' => $this->letterId,
            'title' => $this->letterTitle,
            'message' => $this->message,
            'status' => $this->status,
            'event' => $this->event,
        ];
    }
}
