<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PhotoServeController extends Controller
{
    public function serve(Request $request, Photo $photo, string $version = 'web')
    {
        // Determine which path to serve
        $path = match ($version) {
            'full' => $photo->full_path,
            'web' => $photo->web_path ?? $photo->full_path,
            'watermarked' => $photo->watermarked_path ?? $photo->web_path,
            default => $photo->web_path ?? $photo->full_path,
        };

        if (!$path || !Storage::disk('photos')->exists($path)) {
            abort(404);
        }

        // Check authorization
        $session = $photo->session;

        // For admin users, allow access
        if (auth()->check()) {
            return $this->serveFile($path);
        }

        // For clients, verify they have access to this session
        $code = $request->cookie('gallery_session_' . $session->id);

        if ($code !== $session->access_code) {
            // Check if code is in the URL/request
            $requestCode = $request->route('code') ?? $request->get('code');
            if ($requestCode !== $session->access_code) {
                abort(403);
            }
        }

        // For proofs, only serve watermarked version to clients
        if ($photo->type === 'proof' && $version === 'full') {
            $path = $photo->watermarked_path ?? $photo->web_path;
        }

        return $this->serveFile($path);
    }

    public function download(Request $request, Photo $photo)
    {
        // Only allow downloading finals
        if ($photo->type !== 'final') {
            abort(403, 'Only final photos can be downloaded');
        }

        $session = $photo->session;

        // Check authorization
        if (!auth()->check()) {
            $code = $request->cookie('gallery_session_' . $session->id);
            if ($code !== $session->access_code) {
                abort(403);
            }
        }

        $path = $photo->full_path;

        if (!$path || !Storage::disk('photos')->exists($path)) {
            abort(404);
        }

        return Storage::disk('photos')->download($path, $photo->original_filename);
    }

    private function serveFile(string $path)
    {
        $disk = Storage::disk('photos');

        $mimeType = $disk->mimeType($path);
        $size = $disk->size($path);
        $lastModified = $disk->lastModified($path);

        return response($disk->get($path))
            ->header('Content-Type', $mimeType)
            ->header('Content-Length', $size)
            ->header('Cache-Control', 'private, max-age=31536000')
            ->header('ETag', md5($path . $lastModified));
    }
}
