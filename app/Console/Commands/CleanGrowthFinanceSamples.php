<?php

namespace App\Console\Commands;

use App\Models\Growth\Asset;
use App\Models\Growth\FinancialRecord;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanGrowthFinanceSamples extends Command
{
    protected $signature = 'growth:finance-samples {email} {--apply : Arsipkan enam data contoh yang cocok}';
    protected $description = 'Periksa data keuangan contoh PersonalGrowthSeeder tanpa mengubah data secara default.';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->firstOrFail();
        return DB::transaction(function () use ($user) {
            $records = FinancialRecord::where('user_id', $user->id)->where('is_personal', true)
                ->whereNull('notes')->whereColumn('created_at', 'updated_at')->lockForUpdate()->get();
            $assets = Asset::where('user_id', $user->id)->whereNull('notes')
                ->whereColumn('created_at', 'updated_at')->lockForUpdate()->get();
            $matches = [];
            foreach ($records->where('title', 'Gaji / Retainer Engineering Bulanan') as $salary) {
                $month = $salary->record_date->copy()->startOfMonth();
                $group = [];
                foreach ([
                    ['Gaji / Retainer Engineering Bulanan', 'income', 'salary', 18000000, 1],
                    ['Dividen / Proyek Freelance Pribadi', 'income', 'freelance_income', 6500000, 10],
                    ['Kebutuhan Keluarga & Rumah Tangga', 'expense', 'living_expenses', 8500000, 5],
                    ['Alokasi Dana Darurat Bulanan', 'savings', 'savings', 5000000, 6],
                ] as [$title, $type, $category, $amount, $offset]) {
                    $rows = $records->where('title', $title)->where('type', $type)->where('category', $category)
                        ->where('amount', $amount)->filter(fn ($r) => $r->record_date->isSameDay($month->copy()->addDays($offset))
                            && $r->created_at->betweenIncluded($salary->created_at, $salary->created_at->copy()->addSeconds(5)));
                    if ($rows->count() !== 1) {
                        continue 2;
                    }
                    $group[] = $rows->first();
                }
                foreach ([['Tabungan Dana Darurat', 'emergency_fund', 25000000], ['Reksa Dana & SBN', 'investment', 35000000]] as [$name, $category, $amount]) {
                    $rows = $assets->where('name', $name)->where('category', $category)->where('asset_type', 'asset')
                        ->where('amount', $amount)->filter(fn ($a) => $a->valuation_date->isSameDay($salary->created_at)
                            && $a->created_at->betweenIncluded($salary->created_at, $salary->created_at->copy()->addSeconds(5)));
                    if ($rows->count() !== 1) {
                        continue 2;
                    }
                    $group[] = $rows->first();
                }
                $matches[] = $group;
            }
            if (count($matches) !== 1) {
                $this->warn('Tidak ditemukan satu set lengkap dan unik. Tidak ada data yang diubah.');
                return self::FAILURE;
            }
            $this->table(['ID', 'Nama', 'Tanggal', 'Nominal'], array_map(fn ($row) => [
                $row->id, $row->title ?? $row->name, ($row->record_date ?? $row->valuation_date)->toDateString(), $row->amount,
            ], $matches[0]));
            if (! $this->option('apply')) {
                $this->info('Pratinjau saja. Gunakan --apply setelah memverifikasi data contoh.');
                return self::SUCCESS;
            }
            foreach ($matches[0] as $row) {
                $row->delete();
            }
            $this->info('Enam data contoh diarsipkan (soft delete).');
            return self::SUCCESS;
        });
    }
}