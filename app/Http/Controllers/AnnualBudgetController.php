<?php

namespace App\Http\Controllers;

use App\Models\AnnualBudget;
use App\Models\RepairCostRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AnnualBudgetController extends Controller
{
    public function index(): View
    {
        abort_unless(Auth::user()?->isManagement() || Auth::user()?->isSuperAdmin() || Auth::user()?->isComplaintAdmin(), 403);
        $year = (int) request()->integer('year', now()->year);
        abort_if($year < 2000 || $year > 2100, 422, 'Tahun anggaran tidak valid.');
        $budget = AnnualBudget::query()->where('year', $year)->first();
        $spent = (int) RepairCostRequest::query()
            ->where('status_pengajuan', 'dicairkan')
            ->whereYear('dicairkan_pada', $year)
            ->sum('estimasi_biaya');

        return view('budgets.index', compact('budget', 'spent', 'year'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin() || Auth::user()?->role === 'kasek', 403);
        $validated = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'amount' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        AnnualBudget::updateOrCreate(
            ['year' => $validated['year']],
            ['amount' => $validated['amount'], 'note' => $validated['note'] ?? null, 'updated_by' => Auth::id()],
        );

        return back()->with('success', 'Pagu anggaran tahunan berhasil disimpan.');
    }
}
