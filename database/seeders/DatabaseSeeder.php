<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\EmailTemplate;
use App\Models\Photo;
use App\Models\PhotoSession;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        $admin = User::create([
            'name' => 'Photographer',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);

        // Seed default settings
        $this->seedSettings();

        // Seed email templates
        EmailTemplate::seedDefaults();

        // Create storage directories
        Storage::disk('photos')->makeDirectory('');

        // Create sample sessions
        $this->createSampleSessions($admin);

        $this->command->info('Demo data seeded successfully!');
        $this->command->info('Admin login: admin@example.com / password');
    }

    private function seedSettings(): void
    {
        $settings = [
            ['key' => 'business_name', 'value' => 'Photography Studio', 'type' => 'string', 'group' => 'branding'],
            ['key' => 'primary_color', 'value' => '#3B82F6', 'type' => 'string', 'group' => 'branding'],
            ['key' => 'secondary_color', 'value' => '#1E40AF', 'type' => 'string', 'group' => 'branding'],
            ['key' => 'font_family', 'value' => 'Inter', 'type' => 'string', 'group' => 'branding'],
            ['key' => 'welcome_message', 'value' => 'Welcome to your photo gallery! Browse through your photos and select your favorites.', 'type' => 'string', 'group' => 'branding'],
            ['key' => 'thank_you_message', 'value' => 'Thank you for choosing us for your photography needs!', 'type' => 'string', 'group' => 'branding'],
            ['key' => 'default_expiration_days', 'value' => '730', 'type' => 'integer', 'group' => 'defaults'],
            ['key' => 'default_package_type', 'value' => 'Standard', 'type' => 'string', 'group' => 'defaults'],
            ['key' => 'watermark_text', 'value' => 'PROOF - DO NOT COPY', 'type' => 'string', 'group' => 'defaults'],
            ['key' => 'watermark_opacity', 'value' => '30', 'type' => 'integer', 'group' => 'defaults'],
            ['key' => 'image_quality', 'value' => '85', 'type' => 'integer', 'group' => 'defaults'],
            ['key' => 'max_image_width', 'value' => '1920', 'type' => 'integer', 'group' => 'defaults'],
            ['key' => 'grid_layout', 'value' => 'fixed', 'type' => 'string', 'group' => 'defaults'],
            ['key' => 'timezone', 'value' => 'UTC', 'type' => 'string', 'group' => 'account'],
            ['key' => 'date_format', 'value' => 'M j, Y', 'type' => 'string', 'group' => 'account'],
        ];

        foreach ($settings as $setting) {
            Setting::create($setting);
        }
    }

    private function createSampleSessions(User $admin): void
    {
        // Session 1: Active with proofs, no selections
        $session1 = PhotoSession::create([
            'user_id' => $admin->id,
            'client_name' => 'Sarah & Michael Johnson',
            'client_email' => 'sarah.johnson@example.com',
            'session_date' => now()->subDays(7),
            'session_location' => 'Central Park, NYC',
            'package_type' => 'Premium',
            'notes' => 'Engagement session. Couple prefers candid shots.',
            'access_code' => 'DEMO1234',
            'access_expires_at' => now()->addDays(730),
            'status' => 'awaiting_selection',
            'proofs_count' => 24,
        ]);

        $session1->logActivity('session_created', 'Session created for Sarah & Michael Johnson', 'admin');
        $session1->logActivity('proofs_uploaded', '24 proof photos uploaded', 'admin');

        // Session 2: Has selections made
        $session2 = PhotoSession::create([
            'user_id' => $admin->id,
            'client_name' => 'Emma Wilson',
            'client_email' => 'emma.wilson@example.com',
            'session_date' => now()->subDays(14),
            'session_location' => 'Studio A',
            'package_type' => 'Standard',
            'notes' => 'Headshots for LinkedIn.',
            'access_code' => 'DEMO5678',
            'access_expires_at' => now()->addDays(730),
            'status' => 'ready_for_finals',
            'proofs_count' => 15,
            'selections_count' => 8,
            'selections_submitted_at' => now()->subDays(3),
        ]);

        $session2->logActivity('session_created', 'Session created for Emma Wilson', 'admin');
        $session2->logActivity('proofs_uploaded', '15 proof photos uploaded', 'admin');
        $session2->logActivity('client_accessed', 'Client accessed the gallery', 'client');
        $session2->logActivity('selections_submitted', 'Client submitted 8 photo selections', 'client');

        // Session 3: Completed with finals
        $session3 = PhotoSession::create([
            'user_id' => $admin->id,
            'client_name' => 'The Martinez Family',
            'client_email' => 'martinez.family@example.com',
            'session_date' => now()->subDays(30),
            'session_location' => 'Riverside Park',
            'package_type' => 'Family Package',
            'notes' => 'Annual family photos. Include the dog!',
            'access_code' => 'DEMO9ABC',
            'access_expires_at' => now()->addDays(700),
            'status' => 'completed',
            'proofs_count' => 30,
            'selections_count' => 12,
            'finals_count' => 12,
            'downloads_count' => 3,
            'selections_submitted_at' => now()->subDays(20),
            'last_client_access_at' => now()->subDays(2),
        ]);

        $session3->logActivity('session_created', 'Session created for The Martinez Family', 'admin');
        $session3->logActivity('proofs_uploaded', '30 proof photos uploaded', 'admin');
        $session3->logActivity('client_accessed', 'Client accessed the gallery', 'client');
        $session3->logActivity('selections_submitted', 'Client submitted 12 photo selections', 'client');
        $session3->logActivity('finals_uploaded', '12 final photos uploaded', 'admin');
        $session3->logActivity('finals_downloaded', 'Client downloaded all finals', 'client');

        $this->command->info('Created 3 sample sessions:');
        $this->command->info("  - DEMO1234: Awaiting selection");
        $this->command->info("  - DEMO5678: Ready for finals");
        $this->command->info("  - DEMO9ABC: Completed");
    }
}
