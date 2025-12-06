<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = Setting::getAllWithDefaults();
        $emailTemplates = EmailTemplate::all();

        return view('admin.settings.index', compact('settings', 'emailTemplates'));
    }

    public function updateBranding(Request $request)
    {
        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'primary_color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'secondary_color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'font_family' => 'required|string|in:Inter,Lora,Poppins,Playfair Display,Roboto',
            'welcome_message' => 'nullable|string|max:1000',
            'thank_you_message' => 'nullable|string|max:1000',
            'logo' => 'nullable|image|mimes:jpeg,jpg,png|max:2048',
        ]);

        Setting::set('business_name', $validated['business_name'], 'string', 'branding');
        Setting::set('primary_color', $validated['primary_color'], 'string', 'branding');
        Setting::set('secondary_color', $validated['secondary_color'], 'string', 'branding');
        Setting::set('font_family', $validated['font_family'], 'string', 'branding');
        Setting::set('welcome_message', $validated['welcome_message'] ?? '', 'string', 'branding');
        Setting::set('thank_you_message', $validated['thank_you_message'] ?? '', 'string', 'branding');

        if ($request->hasFile('logo')) {
            // Delete old logo if exists
            $oldLogo = Setting::get('logo_path');
            if ($oldLogo && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }

            // Process and save new logo
            $image = Image::make($request->file('logo'));

            // Resize to max 200px height while maintaining aspect ratio
            $image->resize(null, 200, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });

            $filename = 'logo_' . time() . '.png';
            $path = 'branding/' . $filename;

            Storage::disk('public')->put($path, (string) $image->encode('png'));
            Setting::set('logo_path', $path, 'string', 'branding');
        }

        return back()->with('success', 'Branding settings updated successfully.');
    }

    public function removeLogo()
    {
        $logoPath = Setting::get('logo_path');

        if ($logoPath && Storage::disk('public')->exists($logoPath)) {
            Storage::disk('public')->delete($logoPath);
        }

        Setting::set('logo_path', null, 'string', 'branding');

        return back()->with('success', 'Logo removed successfully.');
    }

    public function updateDefaults(Request $request)
    {
        $validated = $request->validate([
            'default_expiration_days' => 'required|integer|min:30|max:3650',
            'default_package_type' => 'nullable|string|max:100',
            'watermark_text' => 'required|string|max:100',
            'watermark_opacity' => 'required|integer|min:10|max:50',
            'image_quality' => 'required|integer|min:70|max:95',
            'max_image_width' => 'required|integer|min:800|max:4000',
            'grid_layout' => 'required|string|in:fixed,masonry',
        ]);

        foreach ($validated as $key => $value) {
            $type = is_int($value) ? 'integer' : 'string';
            Setting::set($key, $value, $type, 'defaults');
        }

        return back()->with('success', 'Default settings updated successfully.');
    }

    public function updateEmailTemplate(Request $request, EmailTemplate $template)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:10000',
            'is_active' => 'boolean',
        ]);

        $template->update($validated);

        return back()->with('success', 'Email template updated successfully.');
    }

    public function testEmail(Request $request, EmailTemplate $template)
    {
        $request->validate([
            'test_email' => 'required|email',
        ]);

        // Send test email with dummy data
        $variables = [
            'client_name' => 'Test Client',
            'access_code' => 'TEST1234',
            'gallery_url' => url('/gallery/TEST1234'),
            'session_date' => now()->format('F j, Y'),
            'session_location' => 'Test Location',
            'expiration_date' => now()->addDays(730)->format('F j, Y'),
            'business_name' => Setting::get('business_name', 'Photography Studio'),
            'primary_color' => Setting::get('primary_color', '#3B82F6'),
            'proofs_count' => '24',
            'finals_count' => '12',
            'selections_count' => '12',
            'thank_you_message' => Setting::get('thank_you_message', 'Thank you!'),
            'admin_url' => url('/admin'),
            'client_email' => $request->test_email,
        ];

        $rendered = $template->render($variables);

        // Send the test email
        \Mail::html($rendered['body'], function ($message) use ($request, $rendered) {
            $message->to($request->test_email)
                ->subject('[TEST] ' . $rendered['subject']);
        });

        return back()->with('success', 'Test email sent to ' . $request->test_email);
    }

    public function updateAccount(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'timezone' => 'required|timezone',
            'date_format' => 'required|string|in:M j, Y,Y-m-d,d/m/Y,m/d/Y',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        Setting::set('timezone', $validated['timezone'], 'string', 'account');
        Setting::set('date_format', $validated['date_format'], 'string', 'account');

        return back()->with('success', 'Account settings updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);

        auth()->user()->update([
            'password' => bcrypt($validated['password']),
        ]);

        return back()->with('success', 'Password updated successfully.');
    }

    public function updateNotificationPreferences(Request $request)
    {
        $validated = $request->validate([
            'email_notifications_enabled' => 'boolean',
            'reminder_days' => 'nullable|integer|min:0|max:30',
        ]);

        Setting::set('email_notifications_enabled', $validated['email_notifications_enabled'] ?? false, 'boolean', 'notifications');
        Setting::set('reminder_days', $validated['reminder_days'] ?? 0, 'integer', 'notifications');

        return back()->with('success', 'Notification preferences updated successfully.');
    }

    public function storageInfo()
    {
        $totalSize = \App\Models\Photo::sum('file_size');
        $sessionStats = \App\Models\PhotoSession::withSum('photos', 'file_size')
            ->orderByDesc('photos_sum_file_size')
            ->limit(10)
            ->get();

        return response()->json([
            'total_size' => $totalSize,
            'total_size_formatted' => $this->formatBytes($totalSize),
            'sessions' => $sessionStats->map(fn($s) => [
                'id' => $s->id,
                'client_name' => $s->client_name,
                'size' => $s->photos_sum_file_size,
                'size_formatted' => $this->formatBytes($s->photos_sum_file_size),
            ]),
        ]);
    }

    private function formatBytes($bytes): string
    {
        if ($bytes < 1024) return $bytes . ' B';
        if ($bytes < 1048576) return round($bytes / 1024, 2) . ' KB';
        if ($bytes < 1073741824) return round($bytes / 1048576, 2) . ' MB';
        return round($bytes / 1073741824, 2) . ' GB';
    }
}
