<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Notification;
use App\Models\SparePart;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SparePartController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeManagement();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'stock' => ['nullable', 'in:all,low'],
        ]);
        $parts = SparePart::query()
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(
                fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%'),
            ))
            ->when(($filters['stock'] ?? 'all') === 'low', fn ($query) => $query->whereColumn('stock', '<=', 'minimum_stock'))
            ->with(['movements' => fn ($query) => $query->with('user:id,name', 'workOrder')->latest()->limit(5)])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('spare-parts.index', compact('parts', 'filters'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManagement();
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:60', 'unique:spare_parts,code'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:40'],
            'minimum_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'opening_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        DB::transaction(function () use ($validated): void {
            $part = SparePart::create([
                'code' => $validated['code'],
                'name' => $validated['name'],
                'unit' => $validated['unit'],
                'stock' => $validated['opening_stock'],
                'minimum_stock' => $validated['minimum_stock'],
            ]);

            if ($part->stock > 0) {
                $part->movements()->create([
                    'user_id' => Auth::id(),
                    'type' => 'incoming',
                    'quantity' => $part->stock,
                    'note' => 'Stok awal',
                ]);
            }

            Activity::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Menambahkan sparepart '.$part->code,
                'referensi' => $part->id,
            ]);
        });

        return back()->with('success', 'Sparepart berhasil ditambahkan.');
    }

    public function receive(Request $request, SparePart $sparePart): RedirectResponse
    {
        $this->authorizeManagement();
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($sparePart, $validated): void {
            $lockedPart = SparePart::query()->lockForUpdate()->findOrFail($sparePart->id);
            $lockedPart->increment('stock', $validated['quantity']);
            $lockedPart->movements()->create([
                'user_id' => Auth::id(),
                'type' => 'incoming',
                'quantity' => $validated['quantity'],
                'note' => $validated['note'] ?? null,
            ]);
        });

        return back()->with('success', 'Stok sparepart berhasil ditambahkan.');
    }

    public function storeUsage(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $user = Auth::user();
        abort_unless(
            $user !== null
                && ($user->isSuperAdmin()
                    || $user->isComplaintAdmin()
                    || ($user->isTechnician() && (int) $workOrder->teknisi_id === (int) $user->id)),
            403,
        );
        abort_if(in_array($workOrder->status_kerja, ['selesai', 'ditolak'], true), 409, 'Pekerjaan sudah ditutup.');

        $validated = $request->validate([
            'spare_part_id' => ['required', 'exists:spare_parts,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        DB::transaction(function () use ($workOrder, $validated, $user): void {
            $lockedWorkOrder = WorkOrder::query()->lockForUpdate()->findOrFail($workOrder->id);
            abort_if(in_array($lockedWorkOrder->status_kerja, ['selesai', 'ditolak'], true), 409, 'Pekerjaan sudah ditutup.');
            $part = SparePart::query()->lockForUpdate()->findOrFail($validated['spare_part_id']);

            if (! $part->is_active || $part->stock < $validated['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stok sparepart tidak mencukupi atau barang sudah dinonaktifkan.',
                ]);
            }

            $part->decrement('stock', $validated['quantity']);
            $part->refresh();
            $usage = $lockedWorkOrder->sparePartUsages()->firstOrNew(['spare_part_id' => $part->id]);
            $usage->quantity = (int) $usage->quantity + $validated['quantity'];
            $usage->save();
            $part->movements()->create([
                'user_id' => $user->id,
                'work_order_id' => $lockedWorkOrder->id,
                'type' => 'outgoing',
                'quantity' => $validated['quantity'],
                'note' => 'Pemakaian pada work order '.$lockedWorkOrder->id,
            ]);

            if ($part->isLowStock()) {
                User::query()
                    ->whereIn('role', ['admin', 'super_admin', 'admin_pengaduan'])
                    ->where('status', 'aktif')
                    ->each(fn (User $staff) => Notification::create([
                        'user_id' => $staff->id,
                        'judul' => 'Stok sparepart menipis',
                        'pesan' => $part->name.' ('.$part->code.') tersisa '.$part->stock.' unit, di bawah batas minimum '.$part->minimum_stock.'.',
                    ]));
            }
        });

        return back()->with('success', 'Pemakaian sparepart tercatat dan stok diperbarui.');
    }

    private function authorizeManagement(): void
    {
        abort_unless(Auth::user()?->isSuperAdmin() || Auth::user()?->isComplaintAdmin(), 403);
    }
}
