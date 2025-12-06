<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'name',
        'subject',
        'body',
        'available_variables',
        'is_active',
    ];

    protected $casts = [
        'available_variables' => 'array',
        'is_active' => 'boolean',
    ];

    public static array $defaultTemplates = [
        'gallery_created' => [
            'name' => 'Gallery Created',
            'subject' => 'Your photos are ready to view - {{business_name}}',
            'body' => '<p>Hi {{client_name}},</p>
<p>Your photo gallery is ready! You can view and select your favorite photos using the link below.</p>
<p><strong>Access Code:</strong> {{access_code}}</p>
<p><a href="{{gallery_url}}" style="display: inline-block; background-color: {{primary_color}}; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;">View Your Gallery</a></p>
<p>This gallery will be available until {{expiration_date}}.</p>
<p>If you have any questions, please don\'t hesitate to reach out.</p>
<p>Best regards,<br>{{business_name}}</p>',
            'available_variables' => ['client_name', 'access_code', 'gallery_url', 'session_date', 'session_location', 'expiration_date', 'business_name', 'primary_color'],
        ],
        'proofs_ready' => [
            'name' => 'Proofs Ready',
            'subject' => 'Your proof photos are ready for review - {{business_name}}',
            'body' => '<p>Hi {{client_name}},</p>
<p>Great news! Your proof photos are ready for review. You have {{proofs_count}} photos to look through.</p>
<p><strong>Access Code:</strong> {{access_code}}</p>
<p><a href="{{gallery_url}}" style="display: inline-block; background-color: {{primary_color}}; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;">Select Your Favorites</a></p>
<p>Browse through your photos and click the heart icon to mark your favorites. Once you\'re done, click "Submit Selections" and we\'ll get started on editing your chosen photos.</p>
<p>Best regards,<br>{{business_name}}</p>',
            'available_variables' => ['client_name', 'access_code', 'gallery_url', 'proofs_count', 'business_name', 'primary_color'],
        ],
        'selections_received' => [
            'name' => 'Selections Received (To Photographer)',
            'subject' => '{{client_name}} has selected their favorite photos',
            'body' => '<p>{{client_name}} has submitted their photo selections.</p>
<p><strong>Session:</strong> {{session_date}} - {{session_location}}</p>
<p><strong>Photos Selected:</strong> {{selections_count}} of {{proofs_count}}</p>
<p><a href="{{admin_url}}" style="display: inline-block; background-color: {{primary_color}}; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;">View Selections</a></p>',
            'available_variables' => ['client_name', 'client_email', 'session_date', 'session_location', 'selections_count', 'proofs_count', 'admin_url', 'primary_color'],
        ],
        'finals_ready' => [
            'name' => 'Finals Ready',
            'subject' => 'Your edited photos are ready to download! - {{business_name}}',
            'body' => '<p>Hi {{client_name}},</p>
<p>Your edited photos are ready! You can now download your {{finals_count}} final photos.</p>
<p><strong>Access Code:</strong> {{access_code}}</p>
<p><a href="{{gallery_url}}" style="display: inline-block; background-color: {{primary_color}}; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;">Download Your Photos</a></p>
<p>{{thank_you_message}}</p>
<p>Best regards,<br>{{business_name}}</p>',
            'available_variables' => ['client_name', 'access_code', 'gallery_url', 'finals_count', 'thank_you_message', 'business_name', 'primary_color'],
        ],
        'reminder' => [
            'name' => 'Selection Reminder',
            'subject' => 'Don\'t forget to select your favorite photos - {{business_name}}',
            'body' => '<p>Hi {{client_name}},</p>
<p>Just a friendly reminder that your photo gallery is waiting for you! You have {{proofs_count}} photos to review and select from.</p>
<p><strong>Access Code:</strong> {{access_code}}</p>
<p><a href="{{gallery_url}}" style="display: inline-block; background-color: {{primary_color}}; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;">View Your Gallery</a></p>
<p>This gallery will expire on {{expiration_date}}, so don\'t wait too long!</p>
<p>Best regards,<br>{{business_name}}</p>',
            'available_variables' => ['client_name', 'access_code', 'gallery_url', 'proofs_count', 'expiration_date', 'business_name', 'primary_color'],
        ],
    ];

    public static function getTemplate(string $key): ?self
    {
        return static::where('key', $key)->where('is_active', true)->first();
    }

    public function render(array $variables): array
    {
        $subject = $this->subject;
        $body = $this->body;

        foreach ($variables as $key => $value) {
            $placeholder = '{{' . $key . '}}';
            $subject = str_replace($placeholder, $value, $subject);
            $body = str_replace($placeholder, $value, $body);
        }

        return [
            'subject' => $subject,
            'body' => $body,
        ];
    }

    public static function seedDefaults(): void
    {
        foreach (static::$defaultTemplates as $key => $template) {
            static::firstOrCreate(
                ['key' => $key],
                [
                    'name' => $template['name'],
                    'subject' => $template['subject'],
                    'body' => $template['body'],
                    'available_variables' => $template['available_variables'],
                    'is_active' => true,
                ]
            );
        }
    }
}
