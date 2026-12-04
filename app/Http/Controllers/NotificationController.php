<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function feed(): JsonResponse
    {
        $user = Auth::user();
        $unreadCount = $user->notifications()->whereNull('dibaca_pada')->count();
        $latest = $user->notifications()->latest()->first();

        return response()->json([
            'unread_count' => $unreadCount,
            'latest' => $latest === null ? null : [
                'id' => $latest->id,
                'judul' => $latest->judul,
                'pesan' => $latest->pesan,
                'complaint_id' => $latest->complaint_id,
                'created_at' => $latest->created_at?->toIso8601String(),
            ],
        ]);
    }

    public function index(): View
    {
        $notifications = Auth::user()->notifications()->latest()->paginate(15);

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead(Notification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === Auth::id(), 404);

        $notification->update(['dibaca_pada' => now()]);

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllAsRead(): RedirectResponse
    {
        Auth::user()
            ->notifications()
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function open(Notification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === Auth::id(), 404);

        if (! $notification->dibaca_pada) {
            $notification->update(['dibaca_pada' => now()]);
        }

        if (! $notification->complaint_id) {
            return redirect()->route('notifications.index');
        }

        $user = Auth::user();
        $route = match (true) {
            $user->isSuperAdmin() => 'admin.complaints.show',
            $user->isComplaintAdmin() => 'complaint-admin.complaints.show',
            $user->isGuru() => 'guru.complaints.show',
            $user->isTechnician() => 'complaints.show',
            default => 'user.complaints.show',
        };

        return redirect()->route($route, $notification->complaint_id);
    }
}
