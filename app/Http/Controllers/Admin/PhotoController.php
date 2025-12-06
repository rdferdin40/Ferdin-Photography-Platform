<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessPhotoUpload;
use App\Models\Photo;
use App\Models\PhotoSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PhotoController extends Controller
{
    public function uploadProofs(Request $request, PhotoSession $session)
    {
        $request->validate([
            'photos' => 'required|array|max:100',
            'photos.*' => 'required|image|mimes:jpeg,jpg,png,webp|max:51200', // 50MB max
        ]);

        $uploaded = [];

        foreach ($request->file('photos') as $file) {
            $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $fullPath = "{$session->id}/proofs/full/{$filename}";

            // Store original
            Storage::disk('photos')->put($fullPath, file_get_contents($file->getRealPath()));

            // Create photo record
            $photo = Photo::create([
                'photo_session_id' => $session->id,
                'type' => 'proof',
                'original_filename' => $file->getClientOriginalName(),
                'filename' => $filename,
                'full_path' => $fullPath,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'processing_status' => 'pending',
                'sort_order' => $session->proofs()->count(),
            ]);

            // Dispatch processing job
            ProcessPhotoUpload::dispatch($photo);

            $uploaded[] = [
                'id' => $photo->id,
                'filename' => $photo->original_filename,
                'status' => 'pending',
            ];
        }

        return response()->json([
            'success' => true,
            'message' => count($uploaded) . ' photos uploaded and queued for processing.',
            'photos' => $uploaded,
        ]);
    }

    public function uploadFinals(Request $request, PhotoSession $session)
    {
        $request->validate([
            'photos' => 'required|array|max:100',
            'photos.*' => 'required|image|mimes:jpeg,jpg,png,webp|max:102400', // 100MB max for finals
        ]);

        $uploaded = [];

        foreach ($request->file('photos') as $file) {
            $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $fullPath = "{$session->id}/finals/full/{$filename}";

            // Store original
            Storage::disk('photos')->put($fullPath, file_get_contents($file->getRealPath()));

            // Create photo record
            $photo = Photo::create([
                'photo_session_id' => $session->id,
                'type' => 'final',
                'original_filename' => $file->getClientOriginalName(),
                'filename' => $filename,
                'full_path' => $fullPath,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'processing_status' => 'pending',
                'sort_order' => $session->finals()->count(),
            ]);

            // Dispatch processing job
            ProcessPhotoUpload::dispatch($photo);

            $uploaded[] = [
                'id' => $photo->id,
                'filename' => $photo->original_filename,
                'status' => 'pending',
            ];
        }

        return response()->json([
            'success' => true,
            'message' => count($uploaded) . ' photos uploaded and queued for processing.',
            'photos' => $uploaded,
        ]);
    }

    public function processingStatus(PhotoSession $session)
    {
        $proofs = $session->proofs()->get(['id', 'original_filename', 'processing_status', 'processing_error']);
        $finals = $session->finals()->get(['id', 'original_filename', 'processing_status', 'processing_error']);

        $proofsStats = [
            'total' => $proofs->count(),
            'pending' => $proofs->where('processing_status', 'pending')->count(),
            'processing' => $proofs->where('processing_status', 'processing')->count(),
            'completed' => $proofs->where('processing_status', 'completed')->count(),
            'failed' => $proofs->where('processing_status', 'failed')->count(),
        ];

        $finalsStats = [
            'total' => $finals->count(),
            'pending' => $finals->where('processing_status', 'pending')->count(),
            'processing' => $finals->where('processing_status', 'processing')->count(),
            'completed' => $finals->where('processing_status', 'completed')->count(),
            'failed' => $finals->where('processing_status', 'failed')->count(),
        ];

        return response()->json([
            'proofs' => $proofsStats,
            'finals' => $finalsStats,
            'photos' => $proofs->merge($finals),
        ]);
    }

    public function destroy(Photo $photo)
    {
        $session = $photo->session;

        $photo->deleteFiles();
        $photo->forceDelete();

        $session->updateCounts();

        return back()->with('success', 'Photo deleted successfully.');
    }

    public function reorder(Request $request, PhotoSession $session)
    {
        $validated = $request->validate([
            'order' => 'required|array',
            'order.*' => 'integer|exists:photos,id',
        ]);

        foreach ($validated['order'] as $index => $photoId) {
            Photo::where('id', $photoId)
                ->where('photo_session_id', $session->id)
                ->update(['sort_order' => $index]);
        }

        return response()->json(['success' => true]);
    }

    public function retryProcessing(Photo $photo)
    {
        if ($photo->processing_status !== 'failed') {
            return back()->with('error', 'Photo is not in failed state.');
        }

        $photo->update([
            'processing_status' => 'pending',
            'processing_error' => null,
        ]);

        ProcessPhotoUpload::dispatch($photo);

        return back()->with('success', 'Photo requeued for processing.');
    }
}
