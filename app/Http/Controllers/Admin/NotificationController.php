<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = auth()->user()->notifications()->paginate(25);

        return view('admin.notifications.index', compact('notifications'));
    }

    public function unread()
    {
        $notifications = auth()->user()
            ->unreadNotifications()
            ->limit(10)
            ->get();

        return response()->json([
            'count' => auth()->user()->unreadNotifications()->count(),
            'notifications' => $notifications->map(fn($n) => [
                'id' => $n->id,
                'type' => class_basename($n->type),
                'data' => $n->data,
                'created_at' => $n->created_at->diffForHumans(),
                'read_at' => $n->read_at,
            ]),
        ]);
    }

    public function markAsRead(Request $request)
    {
        $notification = auth()->user()
            ->notifications()
            ->find($request->id);

        if ($notification) {
            $notification->markAsRead();
        }

        return response()->json(['success' => true]);
    }

    public function markAllAsRead()
    {
        auth()->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }
}
