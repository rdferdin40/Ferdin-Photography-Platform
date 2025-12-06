<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Photo extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'photo_session_id',
        'type',
        'original_filename',
        'filename',
        'full_path',
        'web_path',
        'watermarked_path',
        'mime_type',
        'file_size',
        'width',
        'height',
        'processing_status',
        'processing_error',
        'is_selected',
        'selected_at',
        'sort_order',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'is_selected' => 'boolean',
        'selected_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(PhotoSession::class, 'photo_session_id');
    }

    public function isProof(): bool
    {
        return $this->type === 'proof';
    }

    public function isFinal(): bool
    {
        return $this->type === 'final';
    }

    public function isProcessed(): bool
    {
        return $this->processing_status === 'completed';
    }

    public function isPending(): bool
    {
        return $this->processing_status === 'pending';
    }

    public function isProcessing(): bool
    {
        return $this->processing_status === 'processing';
    }

    public function hasFailed(): bool
    {
        return $this->processing_status === 'failed';
    }

    public function getFullUrl(): ?string
    {
        if (!$this->full_path) {
            return null;
        }
        return route('photos.serve', ['photo' => $this->id, 'version' => 'full']);
    }

    public function getWebUrl(): ?string
    {
        if (!$this->web_path) {
            return null;
        }
        return route('photos.serve', ['photo' => $this->id, 'version' => 'web']);
    }

    public function getWatermarkedUrl(): ?string
    {
        if (!$this->watermarked_path) {
            return null;
        }
        return route('photos.serve', ['photo' => $this->id, 'version' => 'watermarked']);
    }

    public function getThumbnailUrl(): ?string
    {
        if ($this->isProof() && $this->watermarked_path) {
            return $this->getWatermarkedUrl();
        }
        return $this->getWebUrl() ?? $this->getFullUrl();
    }

    public function getDisplayUrl(): ?string
    {
        if ($this->isProof()) {
            return $this->getWatermarkedUrl() ?? $this->getWebUrl();
        }
        return $this->getWebUrl() ?? $this->getFullUrl();
    }

    public function getDownloadUrl(): ?string
    {
        return route('photos.download', ['photo' => $this->id]);
    }

    public function select(): void
    {
        $this->update([
            'is_selected' => true,
            'selected_at' => now(),
        ]);
        $this->session->updateCounts();
    }

    public function deselect(): void
    {
        $this->update([
            'is_selected' => false,
            'selected_at' => null,
        ]);
        $this->session->updateCounts();
    }

    public function toggleSelection(): void
    {
        if ($this->is_selected) {
            $this->deselect();
        } else {
            $this->select();
        }
    }

    public function deleteFiles(): void
    {
        $disk = Storage::disk('photos');

        if ($this->full_path && $disk->exists($this->full_path)) {
            $disk->delete($this->full_path);
        }
        if ($this->web_path && $disk->exists($this->web_path)) {
            $disk->delete($this->web_path);
        }
        if ($this->watermarked_path && $disk->exists($this->watermarked_path)) {
            $disk->delete($this->watermarked_path);
        }
    }

    public function getFileSizeForHumans(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function getDimensions(): string
    {
        if ($this->width && $this->height) {
            return "{$this->width} x {$this->height}";
        }
        return 'Unknown';
    }

    public function scopeProofs($query)
    {
        return $query->where('type', 'proof');
    }

    public function scopeFinals($query)
    {
        return $query->where('type', 'final');
    }

    public function scopeSelected($query)
    {
        return $query->where('is_selected', true);
    }

    public function scopeProcessed($query)
    {
        return $query->where('processing_status', 'completed');
    }

    public function scopePending($query)
    {
        return $query->where('processing_status', 'pending');
    }

    public function scopeSorted($query)
    {
        return $query->orderBy('sort_order')->orderBy('created_at');
    }

    protected static function booted(): void
    {
        static::deleting(function ($photo) {
            if ($photo->isForceDeleting()) {
                $photo->deleteFiles();
            }
        });
    }
}
