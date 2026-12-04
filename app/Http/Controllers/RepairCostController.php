<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AnnualBudget;
use App\Models\RepairCostRequest;
use App\Models\Vendor;
use App\Models\WorkOrder;
use App\Support\PrivateFilePath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class RepairCostController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $filters = $request->validate([
            'status' => ['nullable', 'in:menunggu,diverifikasi,disetujui,ditolak,dicairkan'],
        ]);
        $requests = RepairCostRequest::query()
            ->with([
                'complaint:id,nomor,judul,lokasi,sarana_id',
                'complaint.facility:id,nama,lokasi',
                'workOrder:id,pengaduan_id,teknisi_id',
                'requestedBy:id,name',
                'verifiedBy:id,name',
                'approvedBy:id,name',
                'disbursedBy:id,name',
                'vendor:id,name',
            ])
            ->when($user?->isTechnician(), fn ($query) => $query->whereHas('workOrder', fn ($workOrders) => $workOrders->where('teknisi_id', $user->id)))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status_pengajuan', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('budget-requests.index', [
            'requests' => $requests,
            'filters' => $filters,
            'isAdmin' => $user?->isSuperAdmin() || $user?->isComplaintAdmin(),
            'routePrefix' => $user?->isSuperAdmin() ? 'admin' : ($user?->isComplaintAdmin() ? 'complaint-admin' : ($user?->isTechnician() ? 'teknisi' : 'management')),
        ]);
    }

    public function create(WorkOrder $workOrder): View
    {
        $user = Auth::user();
        abort_unless($user?->isSuperAdmin() || $user?->isComplaintAdmin() || ($user?->isTechnician() && (int) $workOrder->teknisi_id === (int) $user->id), 403);
        abort_unless($workOrder->status_kerja === 'butuh_biaya', 404);

        $workOrder->load(['complaint.facility', 'technician']);
        $vendors = Vendor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $routePrefix = $user?->isSuperAdmin() ? 'admin' : ($user?->isComplaintAdmin() ? 'complaint-admin' : 'teknisi');

        return view('budget-requests.create', compact('workOrder', 'routePrefix', 'vendors'));
    }

    public function store(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user?->isSuperAdmin() || $user?->isComplaintAdmin() || ($user?->isTechnician() && (int) $workOrder->teknisi_id === (int) $user->id), 403);
        abort_unless($workOrder->status_kerja === 'butuh_biaya', 404);

        $validated = $request->validate([
            'estimasi_biaya' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'rincian_sparepart' => ['required', 'string', 'max:5000'],
            'vendor_id' => ['nullable', Rule::exists('vendors', 'id')->where('is_active', true)],
        ]);

        DB::transaction(function () use ($workOrder, $validated): void {
            $lockedWorkOrder = WorkOrder::query()->lockForUpdate()->findOrFail($workOrder->id);
            $hasOpenRequest = $lockedWorkOrder->costRequests()
                ->whereIn('status_pengajuan', ['menunggu', 'diverifikasi', 'disetujui'])
                ->exists();

            if ($hasOpenRequest) {
                abort(409, 'Pengajuan biaya aktif sudah tersedia untuk perintah kerja ini.');
            }

            $lockedWorkOrder->costRequests()->create([
                'pengaduan_id' => $lockedWorkOrder->pengaduan_id,
                'diajukan_oleh' => Auth::id(),
                'estimasi_biaya' => $validated['estimasi_biaya'],
                'rincian_sparepart' => $validated['rincian_sparepart'],
                'vendor_id' => $validated['vendor_id'] ?? null,
                'status_pengajuan' => 'menunggu',
            ]);

            Activity::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Mengajukan biaya perbaikan untuk '.$lockedWorkOrder->complaint->nomor,
                'referensi' => $lockedWorkOrder->complaint->id,
            ]);
        });

        $routePrefix = $user?->isSuperAdmin() ? 'admin' : ($user?->isComplaintAdmin() ? 'complaint-admin' : 'teknisi');

        $year = now()->year;
        $budget = AnnualBudget::query()->where('year', $year)->first();
        $spent = (int) RepairCostRequest::query()
            ->where('status_pengajuan', 'dicairkan')
            ->whereYear('dicairkan_pada', $year)
            ->sum('estimasi_biaya');
        $redirect = redirect()->route($routePrefix.'.budget-requests.index')
            ->with('success', 'Pengajuan biaya berhasil dibuat.');

        if ($budget && $spent + $validated['estimasi_biaya'] > $budget->amount) {
            $redirect->with('warning', 'Pengajuan ini membuat proyeksi pengeluaran tahun '.$year.' melebihi pagu sebesar Rp '.number_format($spent + $validated['estimasi_biaya'] - $budget->amount, 0, ',', '.').'.');
        }

        return $redirect;
    }

    public function verify(RepairCostRequest $repairCostRequest): RedirectResponse
    {
        abort_unless(Auth::user()?->isTreasurer(), 403);

        DB::transaction(function () use ($repairCostRequest): void {
            $lockedRequest = RepairCostRequest::query()->lockForUpdate()->findOrFail($repairCostRequest->id);
            abort_unless($lockedRequest->status_pengajuan === 'menunggu', 409, 'Pengajuan sudah berubah dan tidak dapat diverifikasi.');
            $lockedRequest->update([
                'status_pengajuan' => 'diverifikasi',
                'diverifikasi_oleh' => Auth::id(),
                'diverifikasi_pada' => now(),
            ]);
        });

        return back()->with('success', 'Pengajuan biaya berhasil diverifikasi.');
    }

    public function approve(RepairCostRequest $repairCostRequest): RedirectResponse
    {
        abort_unless(Auth::user()?->role === 'kasek', 403);

        DB::transaction(function () use ($repairCostRequest): void {
            $lockedRequest = RepairCostRequest::query()->lockForUpdate()->findOrFail($repairCostRequest->id);
            abort_unless($lockedRequest->status_pengajuan === 'diverifikasi', 409, 'Pengajuan harus diverifikasi bendahara terlebih dahulu.');
            $lockedRequest->update([
                'status_pengajuan' => 'disetujui',
                'disetujui_oleh' => Auth::id(),
                'disetujui_pada' => now(),
            ]);
        });

        return back()->with('success', 'Pengajuan biaya berhasil disetujui.');
    }

    public function disburse(Request $request, RepairCostRequest $repairCostRequest): RedirectResponse
    {
        abort_unless(Auth::user()?->isTreasurer(), 403);

        $validated = $request->validate([
            'foto_nota' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $photoPath = null;

        try {
            DB::transaction(function () use ($repairCostRequest, $validated, &$photoPath): void {
                $lockedRequest = RepairCostRequest::query()->lockForUpdate()->findOrFail($repairCostRequest->id);
                abort_unless($lockedRequest->status_pengajuan === 'disetujui', 409, 'Hanya pengajuan yang disetujui kepala sekolah yang dapat dicairkan.');
                $photoPath = $validated['foto_nota']->store('repair-receipts', 'local');

                if (! is_string($photoPath)) {
                    throw new RuntimeException('Bukti nota gagal disimpan.');
                }

                $lockedRequest->update([
                    'status_pengajuan' => 'dicairkan',
                    'dicairkan_oleh' => Auth::id(),
                    'dicairkan_pada' => now(),
                    'foto_nota' => $photoPath,
                ]);
                $lockedRequest->workOrder()->update(['status_kerja' => 'diproses']);
                $lockedRequest->complaint()->update(['status' => 'diproses']);
            });
        } catch (Throwable $exception) {
            if ($photoPath !== null && ! Storage::disk('local')->delete($photoPath)) {
                report(new RuntimeException('Uploaded receipt photo could not be removed after persistence failed.'));
            }

            throw $exception;
        }

        return back()->with('success', 'Pencairan biaya dan bukti nota berhasil dicatat.');
    }

    public function receipt(RepairCostRequest $repairCostRequest): BinaryFileResponse
    {
        abort_unless(filled($repairCostRequest->foto_nota), 404);
        abort_unless(PrivateFilePath::isSafe($repairCostRequest->foto_nota), 404);

        $localDisk = Storage::disk('local');
        if ($localDisk->exists($repairCostRequest->foto_nota)) {
            return response()->file($localDisk->path($repairCostRequest->foto_nota));
        }

        $publicDisk = Storage::disk('public');
        abort_unless($publicDisk->exists($repairCostRequest->foto_nota), 404);

        return response()->file($publicDisk->path($repairCostRequest->foto_nota));
    }
}
