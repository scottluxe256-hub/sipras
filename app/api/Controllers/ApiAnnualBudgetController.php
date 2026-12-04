<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AnnualBudget;
use App\Models\RepairCostRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiAnnualBudgetController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isManagement() || $user->isSuperAdmin() || $user->isComplaintAdmin(), 403);
        $validated = $request->validate(['year' => ['nullable', 'integer', 'between:2000,2100']]);
        $year = (int) ($validated['year'] ?? now()->year);
        $budget = AnnualBudget::query()->where('year', $year)->first();
        $spent = (int) RepairCostRequest::query()
            ->where('status_pengajuan', 'dicairkan')
            ->whereYear('dicairkan_pada', $year)
            ->sum('estimasi_biaya');
        $amount = $budget?->amount;
        $percentage = $amount !== null && $amount > 0 ? round($spent / $amount * 100, 1) : null;
        $overBudget = $amount !== null && $spent > $amount;

        return response()->json(['data' => [
            'year' => $year,
            'amount' => $amount,
            'spent' => $spent,
            'remaining' => $amount !== null ? $amount - $spent : null,
            'usage_percent' => $percentage,
            'warning' => $overBudget,
            'over_budget' => $overBudget,
            'note' => $budget?->note,
            'can_update' => $user->isSuperAdmin() || $user->role === 'kasek',
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || $user->role === 'kasek', 403);
        $validated = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'amount' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $budget = AnnualBudget::updateOrCreate(
            ['year' => $validated['year']],
            ['amount' => $validated['amount'], 'note' => $validated['note'] ?? null, 'updated_by' => $request->user()->id],
        );

        return response()->json(['data' => $budget]);
    }
}
