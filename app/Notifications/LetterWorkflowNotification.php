<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LetterWorkflowNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $letterId,
        public string $letterTitle,
        public string $message,
        public string $status,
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
            'url' => route('letters.show', $this->letterId),
        ];
    }
}
