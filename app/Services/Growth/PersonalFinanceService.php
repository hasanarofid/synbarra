<?php

namespace App\Services\Growth;

use App\Models\Growth\Asset;
use App\Models\Growth\FinancialRecord;
use Illuminate\Support\Carbon;

class PersonalFinanceService
{
    public function month(int $userId, ?int $year, ?string $month = null): array
    {
        $today = Carbon::today('Asia/Jakarta');
        $period = $month ? Carbon::createFromFormat('!Y-m', $month, 'Asia/Jakarta') : $today->copy()->startOfMonth();
        if (! $month && $year && $year !== $today->year) {
            $period->setDate($year, $year > $today->year ? 1 : 12, 1);
        }
        $end = $period->copy()->endOfMonth()->toDateString();
        $records = FinancialRecord::where('user_id', $userId)->where('is_personal', true)
            ->whereBetween('record_date', [$period->toDateString(), $end])
            ->orderByDesc('record_date')->orderByDesc('id')->get();
        $assets = Asset::where('user_id', $userId)
            ->whereBetween('valuation_date', [$period->copy()->startOfYear()->toDateString(), $end])
            ->orderByDesc('amount')->get();
        $income = $records->where('type', 'income')->sum('amount');
        $expenses = $records->where('type', 'expense')->sum('amount');
        $savings = $records->whereIn('type', ['savings', 'investment'])->sum('amount');
        $totalAssets = $assets->where('asset_type', 'asset')->sum('amount');
        $liabilities = $assets->where('asset_type', 'liability')->sum('amount');

        return [
            'month' => $period->format('Y-m'),
            'default_date' => $period->isSameMonth($today) ? $today->toDateString() : $period->toDateString(),
            'records' => $records,
            'assets' => $assets,
            'metrics' => [
                'monthly_income' => $income,
                'monthly_expenses' => $expenses,
                'monthly_savings' => $savings,
                'monthly_cashflow' => $income - $expenses,
                'savings_rate' => $income > 0 ? round($savings / $income * 100, 1) : 0,
                'total_assets' => $totalAssets,
                'total_liabilities' => $liabilities,
                'net_worth' => $totalAssets - $liabilities,
            ],
        ];
    }
}