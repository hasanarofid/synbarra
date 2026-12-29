<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\Asset;
use App\Models\Growth\FinancialRecord;
use App\Models\Growth\Goal;
use App\Services\Growth\PersonalFinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FinanceController extends BaseGrowthController
{
    private const CATEGORIES = [
        'income' => ['salary' => 'Gaji', 'freelance_income' => 'Freelance', 'synbarra_income' => 'Synbarra (pribadi)', 'saas_income' => 'SaaS', 'investment_income' => 'Hasil investasi'],
        'expense' => ['living_expenses' => 'Kebutuhan hidup', 'business_expenses' => 'Biaya usaha pribadi'],
        'savings' => ['savings' => 'Tabungan'],
        'investment' => ['investment_contributions' => 'Setoran investasi'],
    ];

    public function index(Request $request, PersonalFinanceService $finance): Response
    {
        $user = $request->user();
        $validated = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $period = $finance->month($user->id, $this->resolveActiveVision($request)?->year, $validated['month'] ?? null);

        $financialGoals = Goal::where('user_id', $user->id)
            ->whereHas('vision', fn ($q) => $q->where('year', substr($period['month'], 0, 4)))
            ->whereHas('mandalaArea', fn ($q) => $q->where('slug', 'like', '%financial%'))
            ->orderBy('due_date')
            ->get();

        return Inertia::render('Admin/Growth/FinancialFreedom', $period + [
            'categories' => self::CATEGORIES,
            'financial_goals' => $financialGoals,
        ]);
    }

    public function storeRecord(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:income,expense,savings,investment'],
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES[$request->string('type')->toString()] ?? []))],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'record_date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string'],
        ]);

        FinancialRecord::create(array_merge($validated, [
            'user_id' => $request->user()->id,
            'is_personal' => true,
        ]));

        return to_route('admin.growth.finance', ['month' => substr($validated['record_date'], 0, 7)])->with('success', 'Catatan keuangan pribadi tersimpan.');
    }

    public function destroyRecord(FinancialRecord $record): RedirectResponse
    {
        $this->authorizeOwnership($record);
        abort_unless($record->is_personal, 403);
        $record->delete();

        return back()->with('success', 'Catatan keuangan dihapus.');
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'asset_type' => ['required', 'in:asset,liability'],
            'category' => ['required', 'string', 'max:64'],
            'amount' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'valuation_date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string'],
        ]);

        Asset::create(array_merge($validated, [
            'user_id' => $request->user()->id,
        ]));

        return to_route('admin.growth.finance', ['month' => substr($validated['valuation_date'], 0, 7)])->with('success', 'Aset / liabilitas berhasil ditambahkan.');
    }

    public function destroyAsset(Asset $asset): RedirectResponse
    {
        $this->authorizeOwnership($asset);
        $asset->delete();

        return back()->with('success', 'Item aset/liabilitas dihapus.');
    }
}
