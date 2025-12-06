<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PhotoSession extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'client_name',
        'client_email',
        'session_date',
        'session_location',
        'package_type',
        'notes',
        'access_code',
        'access_expires_at',
        'status',
        'proofs_count',
        'selections_count',
        'finals_count',
        'downloads_count',
        'last_client_access_at',
        'selections_submitted_at',
    ];

    protected $casts = [
        'session_date' => 'date',
        'access_expires_at' => 'datetime',
        'last_client_access_at' => 'datetime',
        'selections_submitted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($session) {
            if (empty($session->access_code)) {
                $session->access_code = self::generateAccessCode();
            }
            if (empty($session->access_expires_at)) {
                $session->access_expires_at = now()->addDays(
                    Setting::get('default_expiration_days', 730)
                );
            }
        });
    }

    public static function generateAccessCode(): string
    {
        $characters = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $characters[random_int(0, strlen($characters) - 1)];
            }
        } while (self::where('access_code', $code)->exists());

        return $code;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(Photo::class)->where('type', 'proof');
    }

    public function finals(): HasMany
    {
        return $this->hasMany(Photo::class)->where('type', 'final');
    }

    public function selectedProofs(): HasMany
    {
        return $this->hasMany(Photo::class)->where('type', 'proof')->where('is_selected', true);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->orderBy('created_at', 'desc');
    }

    public function downloadLogs(): HasMany
    {
        return $this->hasMany(DownloadLog::class);
    }

    public function isExpired(): bool
    {
        return $this->access_expires_at->isPast();
    }

    public function hasProofs(): bool
    {
        return $this->proofs_count > 0;
    }

    public function hasSelections(): bool
    {
        return $this->selections_count > 0;
    }

    public function hasFinals(): bool
    {
        return $this->finals_count > 0;
    }

    public function updateCounts(): void
    {
        $this->update([
            'proofs_count' => $this->proofs()->where('processing_status', 'completed')->count(),
            'selections_count' => $this->selectedProofs()->count(),
            'finals_count' => $this->finals()->where('processing_status', 'completed')->count(),
            'downloads_count' => $this->downloadLogs()->count(),
        ]);
    }

    public function updateStatus(): void
    {
        if ($this->isExpired()) {
            $this->update(['status' => 'expired']);
            return;
        }

        if ($this->hasFinals() && $this->downloads_count > 0) {
            $this->update(['status' => 'completed']);
        } elseif ($this->hasFinals()) {
            $this->update(['status' => 'completed']);
        } elseif ($this->hasSelections()) {
            $this->update(['status' => 'ready_for_finals']);
        } elseif ($this->hasProofs()) {
            $this->update(['status' => 'awaiting_selection']);
        } else {
            $this->update(['status' => 'active']);
        }
    }

    public function logActivity(string $action, string $description, string $actorType = 'system', ?array $metadata = null): ActivityLog
    {
        return $this->activityLogs()->create([
            'user_id' => auth()->id(),
            'actor_type' => $actorType,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    public function getStoragePath(): string
    {
        return "photos/{$this->id}";
    }

    public function scopeActive($query)
    {
        return $query->where('status', '!=', 'archived')
            ->where('status', '!=', 'expired')
            ->whereNull('deleted_at');
    }

    public function scopeAwaitingSelection($query)
    {
        return $query->where('status', 'awaiting_selection');
    }

    public function scopeReadyForFinals($query)
    {
        return $query->where('status', 'ready_for_finals');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', 'expired')
            ->orWhere('access_expires_at', '<', now());
    }

    public function scopeArchived($query)
    {
        return $query->where('status', 'archived');
    }

    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('client_name', 'like', "%{$search}%")
                ->orWhere('client_email', 'like', "%{$search}%")
                ->orWhere('access_code', 'like', "%{$search}%");
        });
    }

    public function getStatusBadgeAttribute(): array
    {
        return match($this->status) {
            'draft' => ['color' => 'gray', 'label' => 'Draft'],
            'active' => ['color' => 'blue', 'label' => 'Active'],
            'awaiting_selection' => ['color' => 'yellow', 'label' => 'Awaiting Selection'],
            'ready_for_finals' => ['color' => 'purple', 'label' => 'Ready for Finals'],
            'completed' => ['color' => 'green', 'label' => 'Completed'],
            'archived' => ['color' => 'gray', 'label' => 'Archived'],
            'expired' => ['color' => 'red', 'label' => 'Expired'],
            default => ['color' => 'gray', 'label' => ucfirst($this->status)],
        };
    }

    public function getGalleryUrl(): string
    {
        return route('gallery.access', ['code' => $this->access_code]);
    }
}
