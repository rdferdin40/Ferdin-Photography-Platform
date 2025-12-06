<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateDownloadZip;
use App\Jobs\SendSessionEmail;
use App\Models\DownloadLog;
use App\Models\Photo;
use App\Models\PhotoSession;
use App\Models\Setting;
use App\Notifications\SelectionsSubmitted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

class GalleryController extends Controller
{
    public function landing()
    {
        $branding = [
            'business_name' => Setting::get('business_name'),
            'logo_path' => Setting::get('logo_path'),
            'primary_color' => Setting::get('primary_color'),
        ];

        return view('gallery.landing', compact('branding'));
    }

    public function access(Request $request)
    {
        $code = strtoupper(trim($request->code));

        // Rate limiting: 5 attempts per minute per IP
        $key = 'gallery-access:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->withErrors([
                'code' => "Too many attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        RateLimiter::hit($key, 60);

        $session = PhotoSession::where('access_code', $code)->first();

        if (!$session) {
            return back()->withErrors([
                'code' => 'Invalid access code. Please check and try again.',
            ]);
        }

        if ($session->isExpired()) {
            return back()->withErrors([
                'code' => 'This gallery has expired. Please contact your photographer.',
            ]);
        }

        // Clear rate limiting on successful access
        RateLimiter::clear($key);

        // Store session access in cookie
        $cookie = cookie('gallery_session_' . $session->id, $session->access_code, 60 * 24 * 30);

        // Log client access
        $session->update(['last_client_access_at' => now()]);
        $session->logActivity('client_accessed', 'Client accessed the gallery', 'client');

        return redirect()
            ->route('gallery.show', ['code' => $code])
            ->withCookie($cookie);
    }

    public function show(Request $request, string $code)
    {
        $session = $this->getValidSession($code, $request);

        if (!$session) {
            return redirect()->route('gallery.landing');
        }

        $branding = [
            'business_name' => Setting::get('business_name'),
            'logo_path' => Setting::get('logo_path'),
            'primary_color' => Setting::get('primary_color'),
            'secondary_color' => Setting::get('secondary_color'),
            'font_family' => Setting::get('font_family'),
            'welcome_message' => Setting::get('welcome_message'),
            'thank_you_message' => Setting::get('thank_you_message'),
            'grid_layout' => Setting::get('grid_layout'),
        ];

        $proofs = $session->proofs()
            ->where('processing_status', 'completed')
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get();

        $finals = $session->finals()
            ->where('processing_status', 'completed')
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get();

        $selectionsCount = $proofs->where('is_selected', true)->count();

        return view('gallery.show', compact(
            'session',
            'branding',
            'proofs',
            'finals',
            'selectionsCount'
        ));
    }

    public function toggleSelection(Request $request, string $code, Photo $photo)
    {
        $session = $this->getValidSession($code, $request);

        if (!$session || $photo->photo_session_id !== $session->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($photo->type !== 'proof') {
            return response()->json(['error' => 'Can only select proof photos'], 400);
        }

        $photo->toggleSelection();

        return response()->json([
            'success' => true,
            'is_selected' => $photo->fresh()->is_selected,
            'selections_count' => $session->fresh()->selections_count,
        ]);
    }

    public function submitSelections(Request $request, string $code)
    {
        $session = $this->getValidSession($code, $request);

        if (!$session) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $selectionsCount = $session->selectedProofs()->count();

        if ($selectionsCount === 0) {
            return response()->json(['error' => 'Please select at least one photo'], 400);
        }

        // Update session
        $session->update([
            'selections_submitted_at' => now(),
        ]);
        $session->updateCounts();
        $session->updateStatus();

        // Log activity
        $session->logActivity(
            'selections_submitted',
            "Client submitted {$selectionsCount} photo selections",
            'client',
            ['count' => $selectionsCount]
        );

        // Notify photographer
        if ($session->user) {
            $session->user->notify(new SelectionsSubmitted($session));
        }

        return response()->json([
            'success' => true,
            'message' => 'Your selections have been submitted! You\'ll receive an email when your edited photos are ready.',
        ]);
    }

    public function clearSelections(Request $request, string $code)
    {
        $session = $this->getValidSession($code, $request);

        if (!$session) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $session->proofs()->update([
            'is_selected' => false,
            'selected_at' => null,
        ]);

        $session->updateCounts();

        return response()->json([
            'success' => true,
            'selections_count' => 0,
        ]);
    }

    public function downloadSingle(Request $request, string $code, Photo $photo, string $resolution = 'full')
    {
        $session = $this->getValidSession($code, $request);

        if (!$session || $photo->photo_session_id !== $session->id) {
            abort(403);
        }

        if ($photo->type !== 'final') {
            abort(403, 'Can only download final photos');
        }

        $path = $resolution === 'web' ? $photo->web_path : $photo->full_path;

        if (!$path || !Storage::disk('photos')->exists($path)) {
            abort(404);
        }

        // Log download
        DownloadLog::logDownload($session->id, 'single', $resolution, $photo->id);
        $session->updateCounts();
        $session->logActivity('finals_downloaded', "Client downloaded {$photo->original_filename}", 'client');

        return Storage::disk('photos')->download($path, $photo->original_filename);
    }

    public function downloadZip(Request $request, string $code, string $resolution = 'full')
    {
        $session = $this->getValidSession($code, $request);

        if (!$session) {
            abort(403);
        }

        $photos = $session->finals()->where('processing_status', 'completed')->get();

        if ($photos->isEmpty()) {
            abort(404, 'No photos available for download');
        }

        // Generate zip file
        $zipFilename = "photos-{$session->access_code}-{$resolution}.zip";
        $zipPath = "temp/{$zipFilename}";

        $zip = new \ZipArchive();
        $tempPath = storage_path("app/{$zipPath}");

        if (!is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        if ($zip->open($tempPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Could not create zip file');
        }

        foreach ($photos as $photo) {
            $path = $resolution === 'web' ? $photo->web_path : $photo->full_path;

            if ($path && Storage::disk('photos')->exists($path)) {
                $zip->addFromString(
                    $photo->original_filename,
                    Storage::disk('photos')->get($path)
                );
            }
        }

        $zip->close();

        // Log download
        DownloadLog::logDownload($session->id, 'zip_' . $resolution, $resolution);
        $session->updateCounts();
        $session->logActivity(
            'finals_downloaded',
            "Client downloaded all finals ({$resolution} resolution)",
            'client'
        );

        return response()->download($tempPath, $zipFilename)->deleteFileAfterSend(true);
    }

    private function getValidSession(string $code, Request $request): ?PhotoSession
    {
        $code = strtoupper(trim($code));
        $session = PhotoSession::where('access_code', $code)->first();

        if (!$session) {
            return null;
        }

        if ($session->isExpired()) {
            return null;
        }

        // Verify cookie for additional security
        $cookieCode = $request->cookie('gallery_session_' . $session->id);
        if ($cookieCode !== $code) {
            // Allow direct access with valid code, but set cookie
            cookie()->queue('gallery_session_' . $session->id, $code, 60 * 24 * 30);
        }

        return $session;
    }
}
