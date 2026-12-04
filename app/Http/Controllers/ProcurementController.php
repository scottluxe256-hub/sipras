<?php

namespace App\Http\Controllers;

use App\Models\ProcurementRecord;
use App\Models\RepairCostRequest;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProcurementController extends Controller
{
    public function index(): View
    {
        $this->authorizeProcurement();
        $records = ProcurementRecord::query()->with(['vendor', 'recorder', 'repairCostRequest.complaint'])->latest('purchased_at')->paginate(15);
        $vendors = Vendor::query()->where('is_active', true)->orderBy('name')->get();
        $vendorList = Vendor::query()->withSum('procurementRecords as total_spent', 'amount')->orderBy('name')->get();
        $requests = RepairCostRequest::query()->where('status_pengajuan', 'dicairkan')->with('complaint:id,nomor')->latest()->limit(100)->get();

        return view('procurement.index', compact('records', 'vendors', 'vendorList', 'requests'));
    }

    public function showVendor(Vendor $vendor): View
    {
        $this->authorizeProcurement();
        $this->ensureVendorAccessible($vendor);
        $records = $vendor->procurementRecords()
            ->with('repairCostRequest.complaint:id,nomor')
            ->latest('purchased_at')
            ->paginate(15);

        return view('procurement.vendor-show', compact('vendor', 'records'));
    }

    public function updateVendor(Request $request, Vendor $vendor): RedirectResponse
    {
        $this->authorizeProcurement();
        $this->ensureVendorAccessible($vendor);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $validated['is_active'] = $request->boolean('is_active', true);
        $vendor->update($validated);

        return back()->with('success', 'Data vendor berhasil diperbarui.');
    }

    public function destroyVendor(Vendor $vendor): RedirectResponse
    {
        $this->authorizeProcurement();
        $this->ensureVendorAccessible($vendor);

        if ($vendor->procurementRecords()->exists() || $vendor->repairCostRequests()->exists()) {
            $vendor->update(['is_active' => false]);

            return back()->with('success', 'Vendor dinonaktifkan karena masih memiliki riwayat transaksi.');
        }

        $vendor->delete();

        return redirect()->route(Auth::user()?->isSuperAdmin() ? 'admin.procurement.index' : 'management.procurement.index')
            ->with('success', 'Vendor berhasil dihapus.');
    }

    public function editRecord(ProcurementRecord $record): View
    {
        $this->authorizeProcurement();
        $vendors = Vendor::query()->where('is_active', true)->orderBy('name')->get();
        $requests = RepairCostRequest::query()->where('status_pengajuan', 'dicairkan')->with('complaint:id,nomor')->latest()->limit(100)->get();

        return view('procurement.record-edit', compact('record', 'vendors', 'requests'));
    }

    public function updateRecord(Request $request, ProcurementRecord $record): RedirectResponse
    {
        $this->authorizeProcurement();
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
        $record->update([
            ...$validated,
            'work_order_id' => $costRequest?->perintah_kerja_id,
        ]);

        return redirect()->route(Auth::user()?->isSuperAdmin() ? 'admin.procurement.index' : 'management.procurement.index')
            ->with('success', 'Catatan pembelian berhasil diperbarui.');
    }

    public function destroyRecord(ProcurementRecord $record): RedirectResponse
    {
        $this->authorizeProcurement();
        $record->delete();

        return back()->with('success', 'Catatan pembelian berhasil dihapus.');
    }

    public function storeVendor(Request $request): RedirectResponse
    {
        $this->authorizeProcurement();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);
        Vendor::create($validated);

        return back()->with('success', 'Vendor berhasil dicatat.');
    }

    public function storeRecord(Request $request): RedirectResponse
    {
        $this->authorizeProcurement();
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
        ProcurementRecord::create([
            ...$validated,
            'work_order_id' => $costRequest?->perintah_kerja_id,
            'recorded_by' => Auth::id(),
        ]);

        return back()->with('success', 'Catatan pembelian berhasil disimpan.');
    }

    private function authorizeProcurement(): void
    {
        abort_unless(Auth::user()?->isSuperAdmin() || Auth::user()?->isTreasurer(), 403);
    }

    private function ensureVendorAccessible(Vendor $vendor): void
    {
        abort_if($vendor->is_active === false && ! Auth::user()?->isSuperAdmin(), 404);
    }
}
