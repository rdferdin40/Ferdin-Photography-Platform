<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendSessionEmail;
use App\Models\PhotoSession;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SessionController extends Controller
{
    public function index(Request $request)
    {
        $query = PhotoSession::query()->with('user');

        // Search
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        // Status filter
        if ($request->filled('status')) {
            match ($request->status) {
                'active' => $query->active(),
                'awaiting_selection' => $query->awaitingSelection(),
                'ready_for_finals' => $query->readyForFinals(),
                'completed' => $query->completed(),
                'expired' => $query->expired(),
                'archived' => $query->archived(),
                default => null,
            };
        } else {
            // Default: exclude archived
            $query->where('status', '!=', 'archived');
        }

        // Sort
        $sortField = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $sessions = $query->paginate(25)->withQueryString();

        return view('admin.sessions.index', compact('sessions'));
    }

    public function create()
    {
        $defaults = [
            'package_type' => Setting::get('default_package_type'),
            'expiration_days' => Setting::get('default_expiration_days', 730),
        ];

        return view('admin.sessions.create', compact('defaults'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'client_email' => 'required|email|max:255',
            'session_date' => 'required|date',
            'session_location' => 'nullable|string|max:255',
            'package_type' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:5000',
            'expiration_days' => 'nullable|integer|min:1|max:3650',
            'send_email' => 'boolean',
        ]);

        $session = PhotoSession::create([
            'user_id' => auth()->id(),
            'client_name' => $validated['client_name'],
            'client_email' => $validated['client_email'],
            'session_date' => $validated['session_date'],
            'session_location' => $validated['session_location'] ?? null,
            'package_type' => $validated['package_type'] ?? Setting::get('default_package_type'),
            'notes' => $validated['notes'] ?? null,
            'access_expires_at' => now()->addDays($validated['expiration_days'] ?? Setting::get('default_expiration_days', 730)),
            'status' => 'active',
        ]);

        // Create storage directories
        Storage::disk('photos')->makeDirectory("{$session->id}/proofs/full");
        Storage::disk('photos')->makeDirectory("{$session->id}/proofs/web");
        Storage::disk('photos')->makeDirectory("{$session->id}/proofs/watermarked");
        Storage::disk('photos')->makeDirectory("{$session->id}/finals/full");
        Storage::disk('photos')->makeDirectory("{$session->id}/finals/web");

        // Log activity
        $session->logActivity('session_created', "Session created for {$session->client_name}", 'admin');

        // Send email if requested
        if ($request->boolean('send_email', true)) {
            SendSessionEmail::dispatch($session, 'gallery_created');
        }

        return redirect()
            ->route('admin.sessions.show', $session)
            ->with('success', 'Session created successfully.');
    }

    public function show(PhotoSession $session)
    {
        $session->load([
            'proofs' => fn($q) => $q->processed()->sorted(),
            'finals' => fn($q) => $q->processed()->sorted(),
            'activityLogs' => fn($q) => $q->orderBy('created_at', 'desc')->limit(50),
        ]);

        return view('admin.sessions.show', compact('session'));
    }

    public function edit(PhotoSession $session)
    {
        return view('admin.sessions.edit', compact('session'));
    }

    public function update(Request $request, PhotoSession $session)
    {
        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'client_email' => 'required|email|max:255',
            'session_date' => 'required|date',
            'session_location' => 'nullable|string|max:255',
            'package_type' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:5000',
        ]);

        $session->update($validated);

        $session->logActivity('session_updated', 'Session details updated', 'admin');

        return redirect()
            ->route('admin.sessions.show', $session)
            ->with('success', 'Session updated successfully.');
    }

    public function destroy(PhotoSession $session)
    {
        $session->logActivity('session_deleted', 'Session moved to trash', 'admin');
        $session->delete();

        return redirect()
            ->route('admin.sessions.index')
            ->with('success', 'Session moved to trash. It will be permanently deleted after 30 days.');
    }

    public function archive(PhotoSession $session)
    {
        $session->update(['status' => 'archived']);
        $session->logActivity('session_archived', 'Session archived', 'admin');

        return back()->with('success', 'Session archived successfully.');
    }

    public function restore(PhotoSession $session)
    {
        $session->restore();
        $session->updateStatus();
        $session->logActivity('session_restored', 'Session restored from trash', 'admin');

        return redirect()
            ->route('admin.sessions.show', $session)
            ->with('success', 'Session restored successfully.');
    }

    public function extendExpiration(Request $request, PhotoSession $session)
    {
        $validated = $request->validate([
            'days' => 'required|integer|min:1|max:3650',
        ]);

        $session->update([
            'access_expires_at' => $session->access_expires_at->addDays($validated['days']),
        ]);

        if ($session->status === 'expired') {
            $session->updateStatus();
        }

        $session->logActivity(
            'expiration_extended',
            "Expiration extended by {$validated['days']} days",
            'admin'
        );

        return back()->with('success', 'Expiration extended successfully.');
    }

    public function resendAccessEmail(PhotoSession $session)
    {
        SendSessionEmail::dispatch($session, 'gallery_created');

        $session->logActivity('email_sent', 'Access email resent', 'admin');

        return back()->with('success', 'Access email resent to client.');
    }

    public function exportSelections(PhotoSession $session)
    {
        $selections = $session->selectedProofs()->processed()->get();

        $csv = "Filename,Selected At\n";
        foreach ($selections as $photo) {
            $csv .= "\"{$photo->original_filename}\",\"{$photo->selected_at}\"\n";
        }

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', "attachment; filename=\"selections-{$session->access_code}.csv\"");
    }

    public function markAllSelected(PhotoSession $session)
    {
        $session->proofs()
            ->where('is_selected', false)
            ->where('processing_status', 'completed')
            ->update([
                'is_selected' => true,
                'selected_at' => now(),
            ]);

        $session->updateCounts();
        $session->updateStatus();

        $session->logActivity(
            'selections_submitted',
            'All proofs marked as selected by admin',
            'admin',
            ['count' => $session->proofs_count]
        );

        return back()->with('success', 'All proofs marked as selected.');
    }

    public function bulkArchive(Request $request)
    {
        $validated = $request->validate([
            'session_ids' => 'required|array',
            'session_ids.*' => 'exists:photo_sessions,id',
        ]);

        PhotoSession::whereIn('id', $validated['session_ids'])
            ->update(['status' => 'archived']);

        return back()->with('success', count($validated['session_ids']) . ' sessions archived.');
    }

    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'session_ids' => 'required|array',
            'session_ids.*' => 'exists:photo_sessions,id',
        ]);

        PhotoSession::whereIn('id', $validated['session_ids'])->delete();

        return back()->with('success', count($validated['session_ids']) . ' sessions moved to trash.');
    }

    public function trashed()
    {
        $sessions = PhotoSession::onlyTrashed()
            ->orderBy('deleted_at', 'desc')
            ->paginate(25);

        return view('admin.sessions.trashed', compact('sessions'));
    }

    public function forceDelete(PhotoSession $session)
    {
        // Delete all photos and their files
        foreach ($session->photos as $photo) {
            $photo->deleteFiles();
            $photo->forceDelete();
        }

        // Delete the session's storage directory
        Storage::disk('photos')->deleteDirectory($session->id);

        $session->forceDelete();

        return redirect()
            ->route('admin.sessions.trashed')
            ->with('success', 'Session permanently deleted.');
    }
}
