<?php

namespace Tests\Feature;

use App\Models\Growth\Asset;
use App\Models\Growth\FinancialRecord;
use App\Models\Growth\Habit;
use App\Models\Growth\Task;
use App\Models\Growth\Vision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalGrowthFinanceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 29)->startOfDay());
        $this->owner = User::factory()->create();
        $this->actingAs($this->owner);
        Vision::create(['user_id' => $this->owner->id, 'year' => 2027, 'title' => '2027', 'is_active' => true]);
    }

    private function samples(): void
    {
        foreach ([
            ['Gaji / Retainer Engineering Bulanan', 'income', 'salary', 18000000, '2026-12-02'],
            ['Dividen / Proyek Freelance Pribadi', 'income', 'freelance_income', 6500000, '2026-12-11'],
            ['Kebutuhan Keluarga & Rumah Tangga', 'expense', 'living_expenses', 8500000, '2026-12-06'],
            ['Alokasi Dana Darurat Bulanan', 'savings', 'savings', 5000000, '2026-12-07'],
        ] as [$title, $type, $category, $amount, $record_date]) {
            FinancialRecord::create(compact('title', 'type', 'category', 'amount', 'record_date') + ['user_id' => $this->owner->id]);
        }
        foreach ([['Tabungan Dana Darurat', 'emergency_fund', 25000000], ['Reksa Dana & SBN', 'investment', 35000000]] as [$name, $category, $amount]) {
            Asset::create(compact('name', 'category', 'amount') + ['user_id' => $this->owner->id, 'valuation_date' => '2026-12-29']);
        }
    }

    public function test_new_vision_starts_at_zero_without_erasing_prior_year(): void
    {
        $this->samples();
        $this->get(route('admin.growth.dashboard'))->assertInertia(fn ($page) => $page
            ->where('financial_overview.month', '2027-01')->where('financial_overview.monthly_income', 0)
            ->where('financial_overview.monthly_expenses', 0)->where('financial_overview.savings', 0)
            ->where('financial_overview.total_assets', 0)->where('financial_overview.net_worth', 0));
        $this->get(route('admin.growth.finance'))->assertInertia(fn ($page) => $page->has('records', 0)->has('assets', 0)
            ->where('default_date', '2027-01-01'));
        $this->get(route('admin.growth.reports'))->assertInertia(fn ($page) => $page->has('cashflow_series', 0));
        $this->get(route('admin.growth.finance', ['month' => '2026-12']))->assertInertia(fn ($page) => $page
            ->where('metrics.monthly_income', 24500000)->where('metrics.net_worth', 60000000)->has('records', 4));
    }

    public function test_amounts_and_categories_are_validated_and_personal_totals_match(): void
    {
        $data = ['type' => 'income', 'title' => 'Gaji', 'category' => 'salary', 'amount' => 10000000, 'record_date' => '2027-01-10'];
        $route = route('admin.growth.finance.records.store');
        $this->post($route, $data)->assertRedirect(route('admin.growth.finance', ['month' => '2027-01']));
        $this->post($route, [...$data, 'type' => 'expense', 'amount' => '1.000.000'])->assertSessionHasErrors(['amount', 'category']);
        $this->post($route, [...$data, 'type' => 'savings', 'category' => 'savings', 'amount' => 2500000])->assertSessionHasNoErrors();
        $this->post(route('admin.growth.finance.assets.store'), ['name' => 'Utang', 'category' => 'loan', 'asset_type' => 'liability', 'amount' => 1250000, 'valuation_date' => '2027-01-05'])->assertSessionHasNoErrors();
        $business = FinancialRecord::create($data + ['user_id' => $this->owner->id, 'is_personal' => false]);
        FinancialRecord::create($data + ['user_id' => User::factory()->create()->id]);
        $this->delete(route('admin.growth.finance.records.destroy', $business))->assertForbidden();
        $this->get(route('admin.growth.finance'))->assertInertia(fn ($page) => $page->has('records', 2)
            ->where('metrics.monthly_income', 10000000)->where('metrics.savings_rate', 25)->where('metrics.net_worth', -1250000));
        $this->get(route('admin.growth.dashboard'))->assertInertia(fn ($page) => $page
            ->where('financial_overview.monthly_income', 10000000)->where('financial_overview.net_worth', -1250000));
        $this->get(route('admin.growth.reports'))->assertInertia(fn ($page) => $page->where('cashflow_series.0.income', 10000000));
        $this->get(route('admin.growth.finance', ['month' => '2027-13']))->assertSessionHasErrors('month');
    }

    public function test_sample_cleanup_requires_exact_match_and_explicit_apply(): void
    {
        $this->samples();
        $real = Asset::create(['user_id' => $this->owner->id, 'name' => 'Aset asli', 'amount' => 50000, 'valuation_date' => '2026-12-29']);
        $args = ['email' => $this->owner->email];
        $this->artisan('growth:finance-samples', $args)->assertSuccessful();
        $this->assertSame(4, FinancialRecord::count());
        $this->artisan('growth:finance-samples', $args + ['--apply' => true])->assertSuccessful();
        $this->assertSame(0, FinancialRecord::count());
        $this->assertSame(4, FinancialRecord::onlyTrashed()->count());
        $this->assertSame(2, Asset::onlyTrashed()->count());
        $this->assertNotNull($real->fresh());
        $this->artisan('growth:finance-samples', $args + ['--apply' => true])->assertFailed();
    }

    public function test_modified_samples_are_not_archived(): void
    {
        $this->samples();
        Asset::firstOrFail()->update(['amount' => 123]);
        $this->artisan('growth:finance-samples', ['email' => $this->owner->email, '--apply' => true])->assertFailed();
        $this->assertSame(4, FinancialRecord::count());
        $this->assertSame(2, Asset::count());
    }

    public function test_dashboard_excludes_old_tasks_and_counts_weekly_habit_targets(): void
    {
        Task::create(['user_id' => $this->owner->id, 'title' => 'Lama', 'due_date' => '2026-12-28']);
        $habit = Habit::create(['user_id' => $this->owner->id, 'name' => 'Olahraga', 'frequency' => 'weekly', 'target_count' => 3, 'is_active' => true]);
        $this->post(route('admin.growth.habits.log', $habit), ['status' => 'completed'])->assertRedirect();
        $this->get(route('admin.growth.dashboard'))->assertInertia(fn ($page) => $page->has('priority_focus', 0)
            ->where('weekly_performance.tasks_pending', 0)->where('weekly_performance.habit_completion_rate', 33.3));
        $this->get(route('admin.growth.habits'))->assertInertia(fn ($page) => $page->where('summary.daily_done', 1));
    }
}