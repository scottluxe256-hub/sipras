<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\SparePart;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApiSparePartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->isComplaintAdmin() || $user->isTechnician(), 403);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'stock' => ['nullable', 'in:all,low'],
        ]);
        $parts = SparePart::query()
            ->when($user->isTechnician(), fn ($query) => $query->where('is_active', true))
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(
                fn ($partQuery) => $partQuery->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%'),
            ))
            ->when(($filters['stock'] ?? 'all') === 'low', fn ($query) => $query->whereColumn('stock', '<=', 'minimum_stock'))
            ->with(['movements' => fn ($query) => $query->with('user:id,name')->latest()->limit(5)])
            ->orderBy('name')
            ->paginate(20);

        return response()->json([
            'data' => $parts->getCollection()->map(fn (SparePart $part): array => $this->partData($part)),
            'meta' => [
                'current_page' => $parts->currentPage(),
                'last_page' => $parts->lastPage(),
                'per_page' => $parts->perPage(),
                'total' => $parts->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->isComplaintAdmin(), 403);
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:60', 'unique:spare_parts,code'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:40'],
            'minimum_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'opening_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        $part = DB::transaction(function () use ($validated, $user): SparePart {
            $part = SparePart::create([
                'code' => $validated['code'],
                'name' => $validated['name'],
                'unit' => $validated['unit'],
                'stock' => $validated['opening_stock'],
                'minimum_stock' => $validated['minimum_stock'],
            ]);
            if ($part->stock > 0) {
                $part->movements()->create([
                    'user_id' => $user->id,
                    'type' => 'incoming',
                    'quantity' => $part->stock,
                    'note' => 'Stok awal',
                ]);
            }
            Activity::create([
                'user_id' => $user->id,
                'aktivitas' => 'Menambahkan sparepart '.$part->code,
                'referensi' => $part->id,
            ]);

            return $part;
        });

        return response()->json(['data' => $this->partData($part->load('movements.user:id,name'))], 201);
    }

    public function receive(Request $request, SparePart $sparePart): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->isComplaintAdmin(), 403);
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($sparePart, $validated, $request): void {
            $part = SparePart::query()->lockForUpdate()->findOrFail($sparePart->id);
            $part->increment('stock', $validated['quantity']);
            $part->movements()->create([
                'user_id' => $request->user()->id,
                'type' => 'incoming',
                'quantity' => $validated['quantity'],
                'note' => $validated['note'] ?? null,
            ]);
        });

        return response()->json(['data' => $this->partData($sparePart->fresh())]);
    }

    public function useOnWorkOrder(Request $request, WorkOrder $workOrder): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user->isSuperAdmin() || $user->isComplaintAdmin()
                || ($user->isTechnician() && (int) $workOrder->teknisi_id === (int) $user->id),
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
        });

        return response()->json(['message' => 'Pemakaian sparepart tercatat dan stok diperbarui.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function partData(SparePart $part): array
    {
        return [
            'id' => $part->id,
            'code' => $part->code,
            'name' => $part->name,
            'unit' => $part->unit,
            'stock' => $part->stock,
            'minimum_stock' => $part->minimum_stock,
            'is_active' => $part->is_active,
            'is_low_stock' => $part->isLowStock(),
            'movements' => $part->relationLoaded('movements')
                ? $part->movements->map(fn ($movement): array => [
                    'id' => $movement->id,
                    'type' => $movement->type,
                    'quantity' => $movement->quantity,
                    'note' => $movement->note,
                    'user' => $movement->user ? ['id' => $movement->user->id, 'name' => $movement->user->name] : null,
                    'created_at' => $movement->created_at,
                ])->all()
                : [],
        ];
    }
}
