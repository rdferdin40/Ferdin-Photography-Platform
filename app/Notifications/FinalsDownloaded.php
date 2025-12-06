<?php

namespace App\Notifications;

use App\Models\PhotoSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FinalsDownloaded extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public PhotoSession $session
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'finals_downloaded',
            'session_id' => $this->session->id,
            'client_name' => $this->session->client_name,
            'message' => "{$this->session->client_name} downloaded their photos",
            'url' => route('admin.sessions.show', $this->session),
        ];
    }
}
