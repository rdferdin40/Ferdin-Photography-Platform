<?php

namespace App\Jobs;

use App\Models\Photo;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class ProcessPhotoUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 300;

    public function __construct(
        public Photo $photo
    ) {}

    public function handle(): void
    {
        $this->photo->update(['processing_status' => 'processing']);

        try {
            $disk = Storage::disk('photos');

            if (!$disk->exists($this->photo->full_path)) {
                throw new \Exception('Original file not found: ' . $this->photo->full_path);
            }

            // Get settings
            $quality = Setting::get('image_quality', 85);
            $maxWidth = Setting::get('max_image_width', 1920);

            // Load the original image
            $imageData = $disk->get($this->photo->full_path);
            $image = Image::make($imageData);

            // Get dimensions
            $width = $image->width();
            $height = $image->height();

            // Update photo dimensions
            $this->photo->update([
                'width' => $width,
                'height' => $height,
            ]);

            // Generate web version
            $webImage = clone $image;

            // Resize if larger than max width
            if ($webImage->width() > $maxWidth) {
                $webImage->resize($maxWidth, null, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
            }

            // Save as WEBP
            $webFilename = pathinfo($this->photo->filename, PATHINFO_FILENAME) . '.webp';
            $session = $this->photo->session;
            $typeFolder = $this->photo->type === 'proof' ? 'proofs' : 'finals';
            $webPath = "{$session->id}/{$typeFolder}/web/{$webFilename}";

            $disk->put($webPath, (string) $webImage->encode('webp', $quality));

            $this->photo->update(['web_path' => $webPath]);

            // For proofs, generate watermarked version
            if ($this->photo->type === 'proof') {
                $this->generateWatermarkedVersion($disk, $webImage, $session, $webFilename, $quality);
            }

            // Clean up
            $image->destroy();
            $webImage->destroy();

            $this->photo->update(['processing_status' => 'completed']);

            // Update session counts
            $session->updateCounts();

            Log::info("Photo processed successfully", ['photo_id' => $this->photo->id]);

        } catch (\Exception $e) {
            Log::error("Photo processing failed", [
                'photo_id' => $this->photo->id,
                'error' => $e->getMessage(),
            ]);

            $this->photo->update([
                'processing_status' => 'failed',
                'processing_error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    private function generateWatermarkedVersion($disk, $image, $session, $filename, $quality): void
    {
        $watermarkText = Setting::get('watermark_text', 'PROOF - DO NOT COPY');
        $opacity = Setting::get('watermark_opacity', 30);

        $watermarkedImage = clone $image;

        // Calculate font size based on image dimensions
        $imageWidth = $watermarkedImage->width();
        $imageHeight = $watermarkedImage->height();
        $diagonal = sqrt($imageWidth * $imageWidth + $imageHeight * $imageHeight);

        // Font size as percentage of diagonal
        $fontSize = max(20, min(100, $diagonal / 15));

        // Create watermark callback
        $watermarkedImage->text($watermarkText, $imageWidth / 2, $imageHeight / 2, function ($font) use ($fontSize, $opacity) {
            // Use default font (you can customize this)
            $font->size($fontSize);
            $font->color([255, 255, 255, $opacity / 100]);
            $font->align('center');
            $font->valign('middle');
            $font->angle(-30);
        });

        // Add a second watermark for larger coverage
        $watermarkedImage->text($watermarkText, $imageWidth / 4, $imageHeight / 4, function ($font) use ($fontSize, $opacity) {
            $font->size($fontSize * 0.7);
            $font->color([255, 255, 255, ($opacity * 0.7) / 100]);
            $font->align('center');
            $font->valign('middle');
            $font->angle(-30);
        });

        $watermarkedImage->text($watermarkText, $imageWidth * 3 / 4, $imageHeight * 3 / 4, function ($font) use ($fontSize, $opacity) {
            $font->size($fontSize * 0.7);
            $font->color([255, 255, 255, ($opacity * 0.7) / 100]);
            $font->align('center');
            $font->valign('middle');
            $font->angle(-30);
        });

        $watermarkedPath = "{$session->id}/proofs/watermarked/{$filename}";
        $disk->put($watermarkedPath, (string) $watermarkedImage->encode('webp', $quality));

        $this->photo->update(['watermarked_path' => $watermarkedPath]);

        $watermarkedImage->destroy();
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Photo processing job failed permanently", [
            'photo_id' => $this->photo->id,
            'error' => $exception->getMessage(),
        ]);

        $this->photo->update([
            'processing_status' => 'failed',
            'processing_error' => $exception->getMessage(),
        ]);
    }
}
