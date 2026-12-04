<?php

namespace App\Http\Controllers;

use App\Models\SparePart;
use App\Models\WorkOrder;
use App\Models\WorkOrderChecklist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        abort_unless($user && ($user->isSuperAdmin() || $user->isComplaintAdmin() || $user->isTechnician()), 403);

        $workOrders = WorkOrder::query()
            ->with([
                'complaint.user:id,name',
                'complaint.facility:id,nama,lokasi',
                'technician:id,name',
                'sparePartUsages.sparePart',
                'checklistItems',
            ])
            ->when($user->isTechnician(), fn ($query) => $query->where('teknisi_id', $user->id))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $workOrders->getCollection()->each(fn (WorkOrder $workOrder) => $workOrder->ensureChecklist());
        $workOrders->load('checklistItems');

        return view('work-orders.index', [
            'workOrders' => $workOrders,
            'spareParts' => SparePart::query()->where('is_active', true)->orderBy('name')->get(),
            'isAdmin' => $user->isSuperAdmin() || $user->isComplaintAdmin(),
            'routePrefix' => $user->isSuperAdmin() ? 'admin' : ($user->isComplaintAdmin() ? 'complaint-admin' : 'teknisi'),
        ]);
    }

    public function updateChecklist(Request $request, WorkOrder $workOrder, WorkOrderChecklist $item): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user?->isTechnician() || $user?->isSuperAdmin(), 403);
        abort_unless((int) $item->perintah_kerja_id === (int) $workOrder->id, 404);

        if ($user->isTechnician()) {
            abort_unless((int) $workOrder->teknisi_id === (int) $user->id, 404);
        }

        $validated = $request->validate([
            'is_done' => ['required', 'boolean'],
        ]);

        $item->update([
            'completed_at' => $validated['is_done'] ? ($item->completed_at ?? now()) : null,
        ]);

        return back()->with('success', 'Checklist pekerjaan diperbarui.');
    }
}
