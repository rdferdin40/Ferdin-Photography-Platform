<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'photo_session_id',
        'user_id',
        'actor_type',
        'action',
        'description',
        'metadata',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(PhotoSession::class, 'photo_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getIconAttribute(): string
    {
        return match($this->action) {
            'session_created' => 'folder-plus',
            'proofs_uploaded' => 'upload',
            'client_accessed' => 'eye',
            'selections_submitted' => 'heart',
            'finals_uploaded' => 'check-circle',
            'finals_downloaded' => 'download',
            'email_sent' => 'mail',
            'session_archived' => 'archive',
            'session_deleted' => 'trash',
            'session_restored' => 'refresh',
            'expiration_extended' => 'calendar',
            default => 'activity',
        };
    }

    public function getColorAttribute(): string
    {
        return match($this->actor_type) {
            'admin' => 'blue',
            'client' => 'green',
            'system' => 'gray',
            default => 'gray',
        };
    }

    public function scopeRecent($query, int $limit = 20)
    {
        return $query->orderBy('created_at', 'desc')->limit($limit);
    }
}
