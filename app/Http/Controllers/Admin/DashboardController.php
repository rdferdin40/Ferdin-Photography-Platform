<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Photo;
use App\Models\PhotoSession;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'active_sessions' => PhotoSession::active()->count(),
            'pending_selections' => PhotoSession::awaitingSelection()->count(),
            'new_selections' => PhotoSession::readyForFinals()
                ->where('selections_submitted_at', '>=', now()->subDays(7))
                ->count(),
            'storage_used' => $this->getStorageUsed(),
        ];

        $recentActivity = ActivityLog::with('session')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentActivity'));
    }

    private function getStorageUsed(): string
    {
        $bytes = Photo::sum('file_size');

        if ($bytes < 1024) {
            return $bytes . ' B';
        } elseif ($bytes < 1048576) {
            return round($bytes / 1024, 2) . ' KB';
        } elseif ($bytes < 1073741824) {
            return round($bytes / 1048576, 2) . ' MB';
        } else {
            return round($bytes / 1073741824, 2) . ' GB';
        }
    }
}
