<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\Asset;
use App\Models\Growth\FinancialRecord;
use App\Models\Growth\Goal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class FinanceController extends BaseGrowthController
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $month = $request->input('month', Carbon::today()->format('Y-m'));
        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $records = FinancialRecord::where('user_id', $user->id)
            ->whereBetween('record_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderByDesc('record_date')
            ->get();

        $income = (float) $records->where('type', 'income')->sum('amount');
        $expenses = (float) $records->where('type', 'expense')->sum('amount');
        $savings = (float) $records->whereIn('type', ['savings', 'investment'])->sum('amount');
        $cashflow = $income - $expenses;
        $savingsRate = $income > 0 ? round((($savings + max(0, $cashflow - $savings)) / $income) * 100, 1) : 0;

        $assets = Asset::where('user_id', $user->id)->orderByDesc('amount')->get();
        $totalAssets = (float) $assets->where('asset_type', 'asset')->sum('amount');
        $totalLiabilities = (float) $assets->where('asset_type', 'liability')->sum('amount');

        $financialGoals = Goal::where('user_id', $user->id)
            ->whereHas('mandalaArea', fn ($q) => $q->where('slug', 'like', '%financial%'))
            ->orderBy('due_date')
            ->get();

        return Inertia::render('Admin/Growth/FinancialFreedom', [
            'month' => $month,
            'records' => $records,
            'assets' => $assets,
            'financial_goals' => $financialGoals,
            'metrics' => [
                'monthly_income' => $income,
                'monthly_expenses' => $expenses,
                'monthly_savings' => $savings,
                'monthly_cashflow' => $cashflow,
                'savings_rate' => $savingsRate,
                'total_assets' => $totalAssets,
                'total_liabilities' => $totalLiabilities,
                'net_worth' => $totalAssets - $totalLiabilities,
            ],
        ]);
    }

    public function storeRecord(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:income,expense,savings,investment'],
            'category' => ['required', 'in:salary,freelance_income,synbarra_income,saas_income,investment_income,living_expenses,business_expenses,savings,investment_contributions'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'record_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        FinancialRecord::create(array_merge($validated, [
            'user_id' => $request->user()->id,
            'is_personal' => true,
        ]));

        return back()->with('success', 'Catatan keuangan pribadi tersimpan.');
    }

    public function destroyRecord(FinancialRecord $record): RedirectResponse
    {
        $this->authorizeOwnership($record);
        $record->delete();

        return back()->with('success', 'Catatan keuangan dihapus.');
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'asset_type' => ['required', 'in:asset,liability'],
            'category' => ['required', 'string', 'max:64'],
            'amount' => ['required', 'numeric', 'min:0'],
            'valuation_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        Asset::create(array_merge($validated, [
            'user_id' => $request->user()->id,
        ]));

        return back()->with('success', 'Aset / liabilitas berhasil ditambahkan.');
    }

    public function destroyAsset(Asset $asset): RedirectResponse
    {
        $this->authorizeOwnership($asset);
        $asset->delete();

        return back()->with('success', 'Item aset/liabilitas dihapus.');
    }
}
