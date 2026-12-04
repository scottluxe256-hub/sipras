<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ProcurementRecord;
use App\Models\RepairCostRequest;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiProcurementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeProcurement($request);
        $records = ProcurementRecord::query()
            ->with(['vendor:id,name', 'recorder:id,name', 'repairCostRequest.complaint:id,nomor'])
            ->latest('purchased_at')
            ->paginate(20);

        return response()->json([
            'data' => $records->getCollection()->map(fn (ProcurementRecord $record): array => [
                'id' => $record->id,
                'reference' => $record->reference,
                'description' => $record->description,
                'amount' => $record->amount,
                'purchased_at' => $record->purchased_at?->toDateString(),
                'vendor' => $record->vendor ? ['id' => $record->vendor->id, 'name' => $record->vendor->name] : null,
                'recorded_by' => $record->recorder ? ['id' => $record->recorder->id, 'name' => $record->recorder->name] : null,
                'complaint_number' => $record->repairCostRequest?->complaint?->nomor,
            ]),
            'meta' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
            ],
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'disbursed_requests' => RepairCostRequest::query()
                ->where('status_pengajuan', 'dicairkan')
                ->with('complaint:id,nomor')
                ->latest()
                ->limit(100)
                ->get()
                ->map(fn (RepairCostRequest $costRequest): array => [
                    'id' => $costRequest->id,
                    'complaint_number' => $costRequest->complaint?->nomor,
                    'description' => $costRequest->rincian_sparepart,
                ]),
        ]);
    }

    public function storeVendor(Request $request): JsonResponse
    {
        $this->authorizeProcurement($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);
        $vendor = Vendor::create($validated);

        return response()->json(['data' => $vendor], 201);
    }

    public function storeRecord(Request $request): JsonResponse
    {
        $this->authorizeProcurement($request);
        $validated = $request->validate([
            'vendor_id' => ['required', 'exists:vendors,id'],
            'repair_cost_request_id' => ['nullable', 'exists:pengajuan_biayas,id'],
            'reference' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'purchased_at' => ['required', 'date', 'before_or_equal:today'],
        ]);
        $costRequest = isset($validated['repair_cost_request_id'])
            ? RepairCostRequest::query()->whereKey($validated['repair_cost_request_id'])->where('status_pengajuan', 'dicairkan')->firstOrFail()
            : null;
        $record = ProcurementRecord::create([
            ...$validated,
            'work_order_id' => $costRequest?->perintah_kerja_id,
            'recorded_by' => $request->user()->id,
        ]);

        return response()->json(['data' => $record->load('vendor:id,name')], 201);
    }

    private function authorizeProcurement(Request $request): void
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->isTreasurer(), 403);
    }
}
