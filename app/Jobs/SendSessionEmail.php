<?php

namespace App\Jobs;

use App\Models\EmailTemplate;
use App\Models\PhotoSession;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendSessionEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [60, 300, 600];

    public function __construct(
        public PhotoSession $session,
        public string $templateKey
    ) {}

    public function handle(): void
    {
        $template = EmailTemplate::getTemplate($this->templateKey);

        if (!$template) {
            Log::warning("Email template not found", ['key' => $this->templateKey]);
            return;
        }

        $variables = $this->buildVariables();
        $rendered = $template->render($variables);

        try {
            Mail::html($rendered['body'], function ($message) use ($rendered) {
                $message->to($this->session->client_email, $this->session->client_name)
                    ->subject($rendered['subject']);
            });

            $this->session->logActivity(
                'email_sent',
                "Email sent: {$template->name}",
                'system'
            );

            Log::info("Email sent successfully", [
                'session_id' => $this->session->id,
                'template' => $this->templateKey,
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to send email", [
                'session_id' => $this->session->id,
                'template' => $this->templateKey,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    private function buildVariables(): array
    {
        return [
            'client_name' => $this->session->client_name,
            'client_email' => $this->session->client_email,
            'access_code' => $this->session->access_code,
            'gallery_url' => route('gallery.show', ['code' => $this->session->access_code]),
            'session_date' => $this->session->session_date->format(Setting::get('date_format', 'M j, Y')),
            'session_location' => $this->session->session_location ?? '',
            'expiration_date' => $this->session->access_expires_at->format(Setting::get('date_format', 'M j, Y')),
            'business_name' => Setting::get('business_name', 'Photography Studio'),
            'primary_color' => Setting::get('primary_color', '#3B82F6'),
            'proofs_count' => (string) $this->session->proofs_count,
            'finals_count' => (string) $this->session->finals_count,
            'selections_count' => (string) $this->session->selections_count,
            'thank_you_message' => Setting::get('thank_you_message', 'Thank you!'),
            'admin_url' => route('admin.sessions.show', $this->session),
        ];
    }
}
