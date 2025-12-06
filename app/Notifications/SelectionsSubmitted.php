<?php

namespace App\Notifications;

use App\Jobs\SendSessionEmail;
use App\Models\PhotoSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SelectionsSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public PhotoSession $session
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->session->client_name} has selected their favorite photos")
            ->greeting('New Photo Selections!')
            ->line("{$this->session->client_name} has submitted their photo selections.")
            ->line("**Session:** {$this->session->session_date->format('F j, Y')}")
            ->line("**Photos Selected:** {$this->session->selections_count} of {$this->session->proofs_count}")
            ->action('View Selections', route('admin.sessions.show', $this->session))
            ->line('Time to start editing!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'selections_submitted',
            'session_id' => $this->session->id,
            'client_name' => $this->session->client_name,
            'selections_count' => $this->session->selections_count,
            'proofs_count' => $this->session->proofs_count,
            'message' => "{$this->session->client_name} selected {$this->session->selections_count} photos",
            'url' => route('admin.sessions.show', $this->session),
        ];
    }
}
