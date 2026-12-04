<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $notifications = $request->user()
            ->notifications()
            ->with('complaint:id,nomor')
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => $notifications->getCollection()->map(fn (Notification $notification): array => [
                'id' => $notification->id,
                'judul' => $notification->judul,
                'pesan' => $notification->pesan,
                'dibaca_pada' => $notification->dibaca_pada?->toISOString(),
                'created_at' => $notification->created_at?->toISOString(),
                'complaint_id' => $notification->complaint_id,
                'complaint_nomor' => $notification->complaint?->nomor,
            ]),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
                'unread_count' => $request->user()->notifications()->whereNull('dibaca_pada')->count(),
            ],
        ]);
    }

    public function markAsRead(Request $request, Notification $notification): JsonResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->id, 404);
        $notification->update(['dibaca_pada' => $notification->dibaca_pada ?? now()]);

        return response()->json(['message' => 'Notifikasi ditandai sudah dibaca.']);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()
            ->notifications()
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return response()->json(['message' => 'Semua notifikasi ditandai sudah dibaca.']);
    }
}
