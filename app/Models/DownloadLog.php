<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DownloadLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'photo_session_id',
        'photo_id',
        'download_type',
        'resolution',
        'ip_address',
        'user_agent',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(PhotoSession::class, 'photo_session_id');
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Photo::class);
    }

    public static function logDownload(
        int $sessionId,
        string $downloadType,
        string $resolution = 'full',
        ?int $photoId = null
    ): self {
        return static::create([
            'photo_session_id' => $sessionId,
            'photo_id' => $photoId,
            'download_type' => $downloadType,
            'resolution' => $resolution,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
