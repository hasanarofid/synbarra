<?php

namespace Database\Seeders;

use App\Models\Growth\Asset;
use App\Models\Growth\FinancialRecord;
use App\Models\Growth\Goal;
use App\Models\Growth\Habit;
use App\Models\Growth\HabitLog;
use App\Models\Growth\JournalEntry;
use App\Models\Growth\MandalaArea;
use App\Models\Growth\Milestone;
use App\Models\Growth\ProgressLog;
use App\Models\Growth\Review;
use App\Models\Growth\Task;
use App\Models\Growth\Vision;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class PersonalGrowthSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'admin@synbarra.com')->first()
            ?? User::where('email', 'hasanarofid@gmail.com')->first()
            ?? User::first();

        if (! $user) {
            return;
        }

        $vision = Vision::firstOrCreate(
            ['user_id' => $user->id, 'year' => 2027],
            [
                'title' => 'Menjadi Global Software Engineer, Membangun Synbarra, dan Menuju Financial Freedom',
                'subtitle' => 'Tujuan Utama 2027 • Hasan Arofid',
                'description' => 'Fokus eksekusi terukur di 8 area kehidupan utama untuk karir remote global, penguasaan bahasa Inggris profesional, pertumbuhan Synbarra & SaaS, serta kemandirian finansial.',
                'is_active' => true,
                'notes' => 'Diselaraskan dengan Mandala Chart 2027.',
            ]
        );

        $areasData = [
            [
                'position' => 1,
                'name' => 'Global Career',
                'icon' => 'Globe',
                'color' => '#04D2C5',
                'priority' => 1,
                'annual_target' => 'Target kontrak remote luar negeri 2027 dengan 3–5 portfolio internasional.',
                'description' => 'Memperkuat skill backend & system design, latihan technical interview, CV & case study.',
                'goal_title' => 'Apply & Lolos Kontrak Global Remote Engineer',
                'goal_target' => 100,
                'goal_current' => 18,
                'goal_unit' => 'lamaran',
            ],
            [
                'position' => 2,
                'name' => 'English Mastery',
                'icon' => 'MessageSquare',
                'color' => '#0EA5E9',
                'priority' => 1,
                'annual_target' => 'Percaya diri dalam client meeting & interview berbahasa Inggris (Juni 2027).',
                'description' => 'Listening 30 menit/hari, Speaking 20 menit/hari, vocabulary teknis & bisnis.',
                'goal_title' => 'Latihan Speaking & Listening Bahasa Inggris Profesional',
                'goal_target' => 100,
                'goal_current' => 24,
                'goal_unit' => 'jam',
            ],
            [
                'position' => 3,
                'name' => 'Technical Excellence',
                'icon' => 'Code2',
                'color' => '#10B981',
                'priority' => 2,
                'annual_target' => 'Naik level ke Senior / Lead Engineer (Laravel, Vue/React, React Native, Docker, AI workflow).',
                'description' => 'System design, database caching/queue, reusable library, clean architecture.',
                'goal_title' => 'Kuasai System Design & AI Development Workflow',
                'goal_target' => 12,
                'goal_current' => 4,
                'goal_unit' => 'modul',
            ],
            [
                'position' => 4,
                'name' => 'Synbarra Business',
                'icon' => 'Building2',
                'color' => '#01232B',
                'priority' => 1,
                'annual_target' => 'Target omzet Synbarra Rp250.000.000 (5–10 klien baru Indonesia & Malaysia).',
                'description' => 'SOP penjualan, proposal, maintenance recurring revenue, dan tim freelance.',
                'goal_title' => 'Akuisisi Klien Baru Synbarra (ID & MY)',
                'goal_target' => 10,
                'goal_current' => 3,
                'goal_unit' => 'klien',
            ],
            [
                'position' => 5,
                'name' => 'SaaS & Product',
                'icon' => 'Layers',
                'color' => '#8B5CF6',
                'priority' => 2,
                'annual_target' => 'Validasi dan kembangkan produk SaaS (InvoiceRapi, Synbarra Speak, Field Service).',
                'description' => 'Product-market fit, user onboarding, dan recurring SaaS revenue.',
                'goal_title' => 'Rilis & Validasi Berbayar InvoiceRapi & Synbarra Speak',
                'goal_target' => 50,
                'goal_current' => 15,
                'goal_unit' => 'user aktif',
            ],
            [
                'position' => 6,
                'name' => 'Financial Freedom',
                'icon' => 'Wallet',
                'color' => '#059669',
                'priority' => 1,
                'annual_target' => 'Dana darurat ≥ 6 bulan pengeluaran, investasi rutin, dan aset produktif bertumbuh.',
                'description' => 'Pisahkan keuangan pribadi & bisnis, kontrol pengeluaran, dan tingkatkan multiple income.',
                'goal_title' => 'Bangun Dana Darurat Pribadi (6 Bulan Pengeluaran)',
                'goal_target' => 60000000,
                'goal_current' => 25000000,
                'goal_unit' => 'IDR',
            ],
            [
                'position' => 7,
                'name' => 'Personal Branding',
                'icon' => 'Award',
                'color' => '#F59E0B',
                'priority' => 2,
                'annual_target' => 'Konsisten membangun reputasi internasional di LinkedIn, GitHub, dan Portfolio.',
                'description' => 'Kumpulkan testimoni, case study klien, dan artikel teknis.',
                'goal_title' => 'Publikasi Case Study & Konten Teknis Internasional',
                'goal_target' => 24,
                'goal_current' => 6,
                'goal_unit' => 'artikel',
            ],
            [
                'position' => 8,
                'name' => 'Health & Discipline',
                'icon' => 'HeartPulse',
                'color' => '#EC4899',
                'priority' => 1,
                'annual_target' => 'Turunkan berat badan ≥ 5 kg, tidur 7–8 jam, olahraga rutin & work-life balance.',
                'description' => 'Rutin olahraga 2–3x/minggu, IF 16:8, konsumsi vitamin, quality time bersama keluarga.',
                'goal_title' => 'Olahraga Rutin & Manajemen Energi Sepanjang 2027',
                'goal_target' => 120,
                'goal_current' => 36,
                'goal_unit' => 'sesi',
            ],
        ];

        $createdGoals = [];
        foreach ($areasData as $data) {
            $pct = round(($data['goal_current'] / $data['goal_target']) * 100, 2);

            $area = MandalaArea::firstOrCreate(
                ['user_id' => $user->id, 'vision_id' => $vision->id, 'slug' => Str::slug($data['name'])],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'icon' => $data['icon'],
                    'color' => $data['color'],
                    'priority' => $data['priority'],
                    'position' => $data['position'],
                    'annual_target' => $data['annual_target'],
                    'current_progress' => $pct,
                    'status' => 'active',
                ]
            );

            $goal = Goal::firstOrCreate(
                ['user_id' => $user->id, 'vision_id' => $vision->id, 'mandala_area_id' => $area->id, 'title' => $data['goal_title']],
                [
                    'description' => $data['description'],
                    'period_type' => 'yearly',
                    'goal_type' => 'measurable',
                    'progress_mode' => 'manual',
                    'start_date' => '2027-01-01',
                    'due_date' => '2027-12-31',
                    'target_value' => $data['goal_target'],
                    'current_value' => $data['goal_current'],
                    'unit' => $data['goal_unit'],
                    'progress_percentage' => $pct,
                    'priority' => $data['priority'] === 1 ? 'high' : 'medium',
                    'status' => 'in_progress',
                    'notes' => 'Target utama area ' . $data['name'],
                ]
            );

            $createdGoals[] = $goal;

            if ($goal->progressLogs()->count() === 0) {
                ProgressLog::create([
                    'user_id' => $user->id,
                    'goal_id' => $goal->id,
                    'previous_value' => 0,
                    'new_value' => $data['goal_current'],
                    'previous_percentage' => 0,
                    'new_percentage' => $pct,
                    'source' => 'manual',
                    'notes' => 'Baseline awal perencanaan 2027',
                    'logged_at' => now()->subDays(7),
                ]);
            }
        }

        // Seed Milestones & Sub-goals for first goal
        $careerGoal = $createdGoals[0] ?? null;
        if ($careerGoal && $careerGoal->milestones()->count() === 0) {
            Milestone::create([
                'user_id' => $user->id,
                'goal_id' => $careerGoal->id,
                'title' => 'Finalisasi Resume ATS & 4 Case Study Portfolio',
                'due_date' => now()->addDays(14)->toDateString(),
                'is_completed' => true,
                'completed_at' => now()->subDays(1),
                'sort_order' => 1,
            ]);
            Milestone::create([
                'user_id' => $user->id,
                'goal_id' => $careerGoal->id,
                'title' => 'Latihan 20 Mock Technical & System Design Interview',
                'due_date' => now()->addDays(45)->toDateString(),
                'is_completed' => false,
                'sort_order' => 2,
            ]);
        }

        // Seed Priority Focus & Action Plan Tasks
        if (Task::where('user_id', $user->id)->count() === 0) {
            $tasks = [
                [
                    'goal_id' => $createdGoals[0]->id ?? null,
                    'title' => 'Kirim 5 lamaran Senior Full-Stack Remote terkurasi (LinkedIn & Wellfound)',
                    'priority' => 'critical',
                    'status' => 'in_progress',
                    'due_date' => Carbon::today()->toDateString(),
                    'estimated_duration' => 60,
                    'is_priority_focus' => true,
                ],
                [
                    'goal_id' => $createdGoals[1]->id ?? null,
                    'title' => 'Speaking shadowing 20 menit topik System Design & Client Update',
                    'priority' => 'high',
                    'status' => 'pending',
                    'due_date' => Carbon::today()->toDateString(),
                    'estimated_duration' => 25,
                    'is_priority_focus' => true,
                ],
                [
                    'goal_id' => $createdGoals[3]->id ?? null,
                    'title' => 'Follow-up proposal klien & audit pipeline Synbarra',
                    'priority' => 'high',
                    'status' => 'pending',
                    'due_date' => Carbon::today()->addDay()->toDateString(),
                    'estimated_duration' => 45,
                    'is_priority_focus' => true,
                ],
                [
                    'goal_id' => $createdGoals[5]->id ?? null,
                    'title' => 'Review anggaran bulanan pribadi vs kas bisnis Synbarra',
                    'priority' => 'medium',
                    'status' => 'completed',
                    'due_date' => Carbon::today()->subDays(1)->toDateString(),
                    'estimated_duration' => 30,
                    'actual_duration' => 25,
                    'completion_date' => now()->subDay(),
                    'is_priority_focus' => false,
                ],
            ];
            foreach ($tasks as $t) {
                Task::create(array_merge($t, [
                    'user_id' => $user->id,
                    'start_date' => Carbon::today()->toDateString(),
                ]));
            }
        }

        // Seed Habits
        if (Habit::where('user_id', $user->id)->count() === 0) {
            $habits = [
                ['name' => 'English Listening (Podcast / Meeting)', 'frequency' => 'daily', 'target_duration' => 30, 'target_count' => 1],
                ['name' => 'English Speaking Practice & Shadowing', 'frequency' => 'daily', 'target_duration' => 20, 'target_count' => 1],
                ['name' => 'Deep Coding & System Design Practice', 'frequency' => 'weekdays', 'target_duration' => 60, 'target_count' => 1],
                ['name' => 'Exercise (Treadmill / Pound Fit)', 'frequency' => 'weekly', 'target_duration' => 45, 'target_count' => 3],
                ['name' => 'Daily Planning & Financial Check', 'frequency' => 'daily', 'target_duration' => 15, 'target_count' => 1],
            ];
            foreach ($habits as $idx => $h) {
                $habit = Habit::create(array_merge($h, [
                    'user_id' => $user->id,
                    'start_date' => Carbon::today()->subDays(14)->toDateString(),
                    'is_active' => true,
                ]));
                if ($idx < 3) {
                    for ($d = 3; $d >= 1; $d--) {
                        HabitLog::create([
                            'user_id' => $user->id,
                            'habit_id' => $habit->id,
                            'log_date' => Carbon::today()->subDays($d)->toDateString(),
                            'status' => 'completed',
                            'completed' => true,
                            'actual_duration' => $h['target_duration'],
                        ]);
                    }
                }
            }
        }

        // Seed Personal Financial Records & Assets (strictly separated from Synbarra corporate accounting)
        if (FinancialRecord::where('user_id', $user->id)->count() === 0) {
            $monthStart = Carbon::today()->startOfMonth();
            FinancialRecord::create([
                'user_id' => $user->id,
                'type' => 'income',
                'category' => 'salary',
                'title' => 'Gaji / Retainer Engineering Bulanan',
                'amount' => 18000000,
                'record_date' => $monthStart->copy()->addDays(1)->toDateString(),
                'is_personal' => true,
            ]);
            FinancialRecord::create([
                'user_id' => $user->id,
                'type' => 'income',
                'category' => 'freelance_income',
                'title' => 'Dividen / Proyek Freelance Pribadi',
                'amount' => 6500000,
                'record_date' => $monthStart->copy()->addDays(10)->toDateString(),
                'is_personal' => true,
            ]);
            FinancialRecord::create([
                'user_id' => $user->id,
                'type' => 'expense',
                'category' => 'living_expenses',
                'title' => 'Kebutuhan Keluarga & Rumah Tangga',
                'amount' => 8500000,
                'record_date' => $monthStart->copy()->addDays(5)->toDateString(),
                'is_personal' => true,
            ]);
            FinancialRecord::create([
                'user_id' => $user->id,
                'type' => 'savings',
                'category' => 'savings',
                'title' => 'Alokasi Dana Darurat Bulanan',
                'amount' => 5000000,
                'record_date' => $monthStart->copy()->addDays(6)->toDateString(),
                'is_personal' => true,
            ]);
        }

        if (Asset::where('user_id', $user->id)->count() === 0) {
            Asset::create([
                'user_id' => $user->id,
                'name' => 'Tabungan Dana Darurat',
                'asset_type' => 'asset',
                'category' => 'emergency_fund',
                'amount' => 25000000,
                'valuation_date' => Carbon::today()->toDateString(),
            ]);
            Asset::create([
                'user_id' => $user->id,
                'name' => 'Reksa Dana & SBN',
                'asset_type' => 'asset',
                'category' => 'investment',
                'amount' => 35000000,
                'valuation_date' => Carbon::today()->toDateString(),
            ]);
        }

        if (JournalEntry::where('user_id', $user->id)->count() === 0) {
            JournalEntry::create([
                'user_id' => $user->id,
                'related_goal_id' => $createdGoals[0]->id ?? null,
                'title' => 'Menyelaraskan Roadmap Karir Global 2027',
                'content' => 'Portfolio internasional sudah online di synbarra.com/hasan-arofid. Langkah berikutnya adalah konsistensi melamar posisi remote dan latihan speaking 20 menit setiap hari.',
                'entry_type' => 'daily',
                'entry_date' => Carbon::today()->toDateString(),
                'mood' => 'focused',
                'tags' => ['career', 'mandala-2027', 'execution'],
                'is_private' => true,
            ]);
        }

        if (Review::where('user_id', $user->id)->count() === 0) {
            Review::create([
                'user_id' => $user->id,
                'vision_id' => $vision->id,
                'review_type' => 'weekly',
                'period_label' => 'Week ' . Carbon::today()->weekOfYear . ' - ' . Carbon::today()->year,
                'period_start' => Carbon::today()->startOfWeek()->toDateString(),
                'period_end' => Carbon::today()->endOfWeek()->toDateString(),
                'overall_rating' => 8,
                'summary' => 'Fondasi sistem Personal Growth OS dan portfolio internasional sudah siap digunakan.',
                'answers' => [
                    'accomplished' => 'Menyelesaikan optimasi portfolio internasional & struktur Mandala 2027.',
                    'learned' => 'Konsistensi eksekusi harian lebih penting daripada rencana yang terlalu rumit.',
                    'failed' => 'Durasi latihan speaking sempat terlewat 1 hari karena jadwal deploy.',
                    'obstacles' => 'Manajemen waktu antara proyek klien dan pengembangan produk internal.',
                    'improve' => 'Terapkan time-blocking pagi untuk English & lamaran remote.',
                    'next_priorities' => [
                        'Kirim 10 lamaran remote terkurasi',
                        'Selesaikan 5 sesi speaking shadowing',
                        'Review cashflow pribadi akhir bulan',
                    ],
                ],
            ]);
        }
    }
}
