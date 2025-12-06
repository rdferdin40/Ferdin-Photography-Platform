<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
    ];

    protected static array $defaults = [
        // Branding
        'business_name' => 'Photography Studio',
        'logo_path' => null,
        'primary_color' => '#3B82F6',
        'secondary_color' => '#1E40AF',
        'font_family' => 'Inter',
        'welcome_message' => 'Welcome to your photo gallery! Browse through your photos and select your favorites.',
        'thank_you_message' => 'Thank you for choosing us for your photography needs!',

        // Session Defaults
        'default_expiration_days' => 730,
        'default_package_type' => 'Standard',
        'watermark_text' => 'PROOF - DO NOT COPY',
        'watermark_opacity' => 30,
        'image_quality' => 85,
        'max_image_width' => 1920,
        'grid_layout' => 'fixed',

        // Email
        'email_notifications_enabled' => true,
        'reminder_days' => 7,

        // Account
        'timezone' => 'UTC',
        'date_format' => 'M j, Y',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = Cache::remember("setting.{$key}", 3600, function () use ($key) {
            $setting = static::where('key', $key)->first();
            return $setting ? $setting->value : null;
        });

        if ($value === null) {
            return $default ?? (static::$defaults[$key] ?? null);
        }

        $setting = static::where('key', $key)->first();
        $type = $setting?->type ?? 'string';

        return match($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $value,
            'float' => (float) $value,
            'array', 'json' => is_array($value) ? $value : json_decode($value, true),
            default => $value,
        };
    }

    public static function set(string $key, mixed $value, string $type = 'string', string $group = 'general'): void
    {
        if (is_array($value)) {
            $value = json_encode($value);
            $type = 'array';
        } elseif (is_bool($value)) {
            $value = $value ? '1' : '0';
            $type = 'boolean';
        }

        static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'type' => $type,
                'group' => $group,
            ]
        );

        Cache::forget("setting.{$key}");
    }

    public static function getGroup(string $group): array
    {
        return static::where('group', $group)
            ->pluck('value', 'key')
            ->toArray();
    }

    public static function getAllWithDefaults(): array
    {
        $stored = static::all()->pluck('value', 'key')->toArray();
        return array_merge(static::$defaults, $stored);
    }

    public static function clearCache(): void
    {
        foreach (array_keys(static::$defaults) as $key) {
            Cache::forget("setting.{$key}");
        }
    }

    public static function getDefaults(): array
    {
        return static::$defaults;
    }
}
