<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\RepairCostRequest;
use App\Models\WorkOrder;
use App\Support\PrivateFilePath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ApiRepairCostController extends Controller
{
    public function workOrders(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->isComplaintAdmin() || $user->isTechnician(), 403);

        $orders = WorkOrder::query()
            ->with([
                'complaint:id,nomor,judul,lokasi,status',
                'technician:id,name',
                'sparePartUsages.sparePart:id,code,name,unit',
            ])
            ->when($user->isTechnician(), fn ($query) => $query->where('teknisi_id', $user->id))
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->isComplaintAdmin() || $user->isTechnician() || $user->isManagement(), 403);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['menunggu', 'diverifikasi', 'disetujui', 'ditolak', 'dicairkan'])],
        ]);
        $requests = RepairCostRequest::query()
            ->with([
                'complaint:id,nomor,judul,lokasi,sarana_id',
                'complaint.facility:id,nama,lokasi',
                'workOrder:id,pengaduan_id,teknisi_id,status_kerja',
                'requestedBy:id,name',
                'verifiedBy:id,name',
                'approvedBy:id,name',
                'disbursedBy:id,name',
            ])
            ->when($user->isTechnician(), fn ($query) => $query->whereHas(
                'workOrder',
                fn ($workOrders) => $workOrders->where('teknisi_id', $user->id),
            ))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status_pengajuan', $status))
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => $requests->items(),
            'meta' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
            ],
        ]);
    }

    public function store(Request $request, WorkOrder $workOrder): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user->isSuperAdmin()
                || $user->isComplaintAdmin()
                || ($user->isTechnician() && (int) $workOrder->teknisi_id === (int) $user->id),
            403,
        );
        abort_unless($workOrder->status_kerja === 'butuh_biaya', 404);
        $validated = $request->validate([
            'estimasi_biaya' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'rincian_sparepart' => ['required', 'string', 'max:5000'],
        ]);

        $requestRecord = DB::transaction(function () use ($workOrder, $validated, $user): RepairCostRequest {
            $lockedWorkOrder = WorkOrder::query()->lockForUpdate()->findOrFail($workOrder->id);
            abort_unless($lockedWorkOrder->status_kerja === 'butuh_biaya', 409, 'Perintah kerja tidak lagi menunggu pengajuan biaya.');
            $hasOpenRequest = $lockedWorkOrder->costRequests()
                ->whereIn('status_pengajuan', ['menunggu', 'diverifikasi', 'disetujui'])
                ->exists();
            abort_if($hasOpenRequest, 409, 'Pengajuan biaya aktif sudah tersedia untuk perintah kerja ini.');

            $requestRecord = $lockedWorkOrder->costRequests()->create([
                'pengaduan_id' => $lockedWorkOrder->pengaduan_id,
                'diajukan_oleh' => $user->id,
                'estimasi_biaya' => $validated['estimasi_biaya'],
                'rincian_sparepart' => $validated['rincian_sparepart'],
                'status_pengajuan' => 'menunggu',
            ]);
            Activity::create([
                'user_id' => $user->id,
                'aktivitas' => 'Mengajukan biaya perbaikan untuk '.$lockedWorkOrder->complaint->nomor,
                'referensi' => $lockedWorkOrder->complaint->id,
            ]);

            return $requestRecord;
        });

        return response()->json([
            'data' => $requestRecord->load(['complaint:id,nomor,judul,lokasi,sarana_id', 'workOrder:id,pengaduan_id,teknisi_id']),
        ], 201);
    }

    public function verify(Request $request, RepairCostRequest $repairCostRequest): JsonResponse
    {
        abort_unless($request->user()->isTreasurer(), 403);
        DB::transaction(function () use ($request, $repairCostRequest): void {
            $record = RepairCostRequest::query()->lockForUpdate()->findOrFail($repairCostRequest->id);
            abort_unless($record->status_pengajuan === 'menunggu', 409, 'Pengajuan sudah berubah dan tidak dapat diverifikasi.');
            $record->update([
                'status_pengajuan' => 'diverifikasi',
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_pada' => now(),
            ]);
        });

        return response()->json(['message' => 'Pengajuan biaya berhasil diverifikasi.']);
    }

    public function approve(Request $request, RepairCostRequest $repairCostRequest): JsonResponse
    {
        abort_unless($request->user()->role === 'kasek', 403);
        DB::transaction(function () use ($request, $repairCostRequest): void {
            $record = RepairCostRequest::query()->lockForUpdate()->findOrFail($repairCostRequest->id);
            abort_unless($record->status_pengajuan === 'diverifikasi', 409, 'Pengajuan harus diverifikasi bendahara terlebih dahulu.');
            $record->update([
                'status_pengajuan' => 'disetujui',
                'disetujui_oleh' => $request->user()->id,
                'disetujui_pada' => now(),
            ]);
        });

        return response()->json(['message' => 'Pengajuan biaya berhasil disetujui.']);
    }

    public function disburse(Request $request, RepairCostRequest $repairCostRequest): JsonResponse
    {
        abort_unless($request->user()->isTreasurer(), 403);
        $validated = $request->validate([
            'foto_nota' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        $photoPath = null;

        try {
            DB::transaction(function () use ($request, $repairCostRequest, $validated, &$photoPath): void {
                $record = RepairCostRequest::query()->lockForUpdate()->findOrFail($repairCostRequest->id);
                abort_unless($record->status_pengajuan === 'disetujui', 409, 'Hanya pengajuan yang disetujui kepala sekolah yang dapat dicairkan.');
                $photoPath = $validated['foto_nota']->store('repair-receipts', 'local');
                if (! is_string($photoPath)) {
                    throw new RuntimeException('Bukti nota gagal disimpan.');
                }

                $record->update([
                    'status_pengajuan' => 'dicairkan',
                    'dicairkan_oleh' => $request->user()->id,
                    'dicairkan_pada' => now(),
                    'foto_nota' => $photoPath,
                ]);
                $record->workOrder()->update(['status_kerja' => 'diproses']);
                $record->complaint()->update(['status' => 'diproses']);
            });
        } catch (Throwable $exception) {
            if ($photoPath !== null && ! Storage::disk('local')->delete($photoPath)) {
                report(new RuntimeException('Uploaded receipt photo could not be removed after persistence failed.'));
            }

            throw $exception;
        }

        return response()->json(['message' => 'Pencairan biaya dan bukti nota berhasil dicatat.']);
    }

    public function receipt(Request $request, RepairCostRequest $repairCostRequest): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->isComplaintAdmin() || $user->isManagement(), 403);
        abort_unless(filled($repairCostRequest->foto_nota), 404);
        abort_unless(PrivateFilePath::isSafe($repairCostRequest->foto_nota), 404);
        abort_unless(Storage::disk('local')->exists($repairCostRequest->foto_nota), 404);

        return response()->file(Storage::disk('local')->path($repairCostRequest->foto_nota));
    }
}
