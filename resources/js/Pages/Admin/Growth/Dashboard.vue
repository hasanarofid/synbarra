<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import {
  Calendar,
  CheckCircle2,
  Clock,
  Flame,
  Grid3x3,
  Target,
  TrendingUp,
  Wallet,
  AlertTriangle,
  ArrowRight,
  Sparkles,
} from '@lucide/vue';

const props = defineProps({
  vision: Object,
  visions: Array,
  meta_info: Object,
  overall_progress: Object,
  life_areas: Array,
  weekly_performance: Object,
  financial_overview: Object,
  upcoming_deadlines: Array,
  recent_activities: Array,
  priority_focus: Array,
});

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(val || 0);
};

const switchYear = (year) => {
  router.get(route('admin.growth.dashboard'), { year }, { preserveScroll: true });
};

const toggleTask = (taskId) => {
  router.patch(route('admin.growth.tasks.toggle', taskId), {}, { preserveScroll: true });
};
</script>

<template>
  <Head title="Personal Growth OS — Dashboard" />

  <AdminLayout>
    <div class="space-y-6">
      <!-- Header Banner -->
      <div class="rounded-2xl bg-[#01232B] text-white p-6 md:p-7 shadow-sm border border-[#0A3B43]">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
          <div class="space-y-2 max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#022B31] border border-[#00F1DE]/30 text-[#00F1DE] text-xs font-semibold">
              <Sparkles class="w-3.5 h-3.5" />
              <span>Synbarra Personal Growth OS</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight">
              Selamat datang kembali, {{ $page.props.auth.user.name }}
            </h1>
            <p v-if="vision" class="text-sm text-slate-300 leading-relaxed">
              <span class="text-[#00F1DE] font-semibold">Visi {{ vision.year }}:</span> {{ vision.title }}
            </p>
            <p v-else class="text-sm text-amber-300">
              Belum ada Vision aktif. Buat Vision baru di menu Settings.
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-3">
            <div class="px-4 py-2.5 rounded-xl bg-[#022B31] border border-[#0A3B43] text-xs">
              <p class="text-slate-400">Tanggal & Kuartal</p>
              <p class="font-semibold text-white mt-0.5">{{ meta_info.today }} &bull; {{ meta_info.quarter }}</p>
            </div>
            <div v-if="visions?.length" class="px-3 py-2 rounded-xl bg-[#022B31] border border-[#0A3B43]">
              <label class="block text-[10px] uppercase tracking-wider text-slate-400">Tahun Visi</label>
              <select
                :value="vision?.year"
                @change="switchYear($event.target.value)"
                class="bg-transparent text-sm font-bold text-[#00F1DE] border-0 p-0 focus:ring-0 cursor-pointer"
              >
                <option v-for="v in visions" :key="v.id" :value="v.year" class="bg-[#01232B] text-white">
                  {{ v.year }}
                </option>
              </select>
            </div>
            <div class="px-4 py-2.5 rounded-xl bg-[#00F1DE]/10 border border-[#00F1DE]/40 text-right">
              <p class="text-[10px] uppercase tracking-wider text-[#00F1DE]">Overall Progress</p>
              <p class="text-xl font-extrabold text-white">{{ overall_progress.percentage }}%</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Top KPI Row: A. Overall Progress + C. Weekly Performance -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Goals</span>
            <Target class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
          </div>
          <p class="text-2xl font-extrabold mt-2 text-slate-900 dark:text-white">{{ overall_progress.total_goals }}</p>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            {{ overall_progress.completed_goals }} selesai &bull; {{ overall_progress.active_goals }} aktif
          </p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Overdue Goals</span>
            <AlertTriangle class="w-5 h-5 text-amber-500" />
          </div>
          <p class="text-2xl font-extrabold mt-2 text-slate-900 dark:text-white">{{ overall_progress.overdue_goals }}</p>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Perlu peninjauan deadline</p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Weekly Tasks</span>
            <CheckCircle2 class="w-5 h-5 text-emerald-600" />
          </div>
          <p class="text-2xl font-extrabold mt-2 text-slate-900 dark:text-white">
            {{ weekly_performance.tasks_completed }} <span class="text-sm font-medium text-slate-400">selesai</span>
          </p>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            {{ weekly_performance.tasks_pending }} task pending
          </p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-2xs">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Habit Consistency</span>
            <Flame class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
          </div>
          <p class="text-2xl font-extrabold mt-2 text-slate-900 dark:text-white">{{ weekly_performance.habit_completion_rate }}%</p>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            {{ weekly_performance.active_habits_count }} habit aktif minggu ini
          </p>
        </div>
      </div>

      <!-- G. Priority Focus + D. Financial Overview -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Priority Focus (Top 3) -->
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800 shadow-2xs">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h2 class="text-base font-bold text-slate-900 dark:text-white">Priority Focus Hari Ini</h2>
              <p class="text-xs text-slate-500 dark:text-slate-400">Tiga aksi terpenting untuk dieksekusi</p>
            </div>
            <Link :href="route('admin.growth.tasks')" class="inline-flex items-center gap-1 text-xs font-semibold text-teal-700 dark:text-[#04D2C5] hover:underline">
              <span>Semua Tasks</span>
              <ArrowRight class="w-3.5 h-3.5" />
            </Link>
          </div>

          <div v-if="priority_focus.length" class="space-y-3">
            <div
              v-for="task in priority_focus"
              :key="task.id"
              class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50"
            >
              <div class="flex items-start gap-3 min-w-0">
                <button
                  @click="toggleTask(task.id)"
                  class="mt-0.5 w-5 h-5 rounded-md border-2 border-teal-600 dark:border-[#04D2C5] flex items-center justify-center hover:bg-teal-50 dark:hover:bg-teal-950 shrink-0"
                  title="Tandai selesai"
                >
                  <CheckCircle2 v-if="task.status === 'completed'" class="w-4 h-4 text-teal-600" />
                </button>
                <div class="min-w-0">
                  <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ task.title }}</p>
                  <div class="flex flex-wrap items-center gap-2 mt-1 text-xs text-slate-500 dark:text-slate-400">
                    <span v-if="task.goal" class="px-2 py-0.5 rounded-md bg-teal-50 dark:bg-teal-950 text-teal-700 dark:text-[#04D2C5] font-medium">
                      {{ task.goal.title }}
                    </span>
                    <span v-if="task.due_date" class="inline-flex items-center gap-1">
                      <Calendar class="w-3 h-3" /> {{ task.due_date }}
                    </span>
                  </div>
                </div>
              </div>
              <span
                class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0"
                :class="{
                  'bg-rose-100 text-rose-700': task.priority === 'critical',
                  'bg-amber-100 text-amber-700': task.priority === 'high',
                  'bg-slate-200 text-slate-700': task.priority === 'medium' || task.priority === 'low',
                }"
              >
                {{ task.priority }}
              </span>
            </div>
          </div>
          <div v-else class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">
            Belum ada task prioritas aktif. Tambahkan di menu Action Plans.
          </div>
        </div>

        <!-- D. Financial Overview -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800 shadow-2xs flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-4">
              <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Financial Overview</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Keuangan pribadi · {{ financial_overview.month }}</p>
              </div>
              <Wallet class="w-5 h-5 text-emerald-600" />
            </div>

            <div class="space-y-3 text-sm">
              <div class="flex items-center justify-between">
                <span class="text-slate-500 dark:text-slate-400">Monthly Income</span>
                <span class="font-bold text-emerald-600">{{ formatCurrency(financial_overview.monthly_income) }}</span>
              </div>
              <div class="flex items-center justify-between">
                <span class="text-slate-500 dark:text-slate-400">Monthly Expenses</span>
                <span class="font-bold text-rose-600">{{ formatCurrency(financial_overview.monthly_expenses) }}</span>
              </div>
              <div class="flex items-center justify-between">
                <span class="text-slate-500 dark:text-slate-400">Monthly Savings</span>
                <span class="font-bold text-teal-600 dark:text-[#04D2C5]">{{ formatCurrency(financial_overview.savings) }}</span>
              </div>
              <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <span class="text-slate-500 dark:text-slate-400">Total Assets</span>
                <span class="font-semibold text-slate-800 dark:text-slate-200">{{ formatCurrency(financial_overview.total_assets) }}</span>
              </div>
              <div class="flex items-center justify-between">
                <span class="font-semibold text-slate-700 dark:text-slate-200">Net Worth</span>
                <span class="text-base font-extrabold text-[#01232B] dark:text-[#00F1DE]">{{ formatCurrency(financial_overview.net_worth) }}</span>
              </div>
            </div>
          </div>

          <Link
            :href="route('admin.growth.finance', { month: financial_overview.month })"
            class="mt-5 w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-teal-50 dark:hover:bg-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 transition"
          >
            <span>Kelola Financial Freedom</span>
            <ArrowRight class="w-3.5 h-3.5" />
          </Link>
        </div>
      </div>

      <!-- B. 8 Life Areas (Mandala Progress) -->
      <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800 shadow-2xs">
        <div class="flex items-center justify-between mb-5">
          <div class="flex items-center gap-2.5">
            <Grid3x3 class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
            <div>
              <h2 class="text-base font-bold text-slate-900 dark:text-white">Delapan Area Mandala</h2>
              <p class="text-xs text-slate-500 dark:text-slate-400">Progress dinamis berdasarkan goal tiap area</p>
            </div>
          </div>
          <Link :href="route('admin.growth.mandala', { year: vision?.year })" class="inline-flex items-center gap-1 text-xs font-semibold text-teal-700 dark:text-[#04D2C5] hover:underline">
            <span>Buka Mandala 3×3</span>
            <ArrowRight class="w-3.5 h-3.5" />
          </Link>
        </div>

        <div v-if="life_areas.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <Link
            v-for="area in life_areas"
            :key="area.id"
            :href="route('admin.growth.goals', { year: vision?.year, area_id: area.id })"
            :style="area.priority === 1 ? { borderTop: `4px solid ${area.color}` } : {}"
            class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 hover:border-teal-400 transition"
          >
            <div class="flex items-center justify-between gap-2 mb-2">
              <span class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate">{{ area.name }}</span>
              <span class="text-xs font-extrabold text-teal-700 dark:text-[#00F1DE]">{{ area.current_progress }}%</span>
            </div>
            <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden mb-2">
              <div
                class="h-full rounded-full transition-all duration-300"
                :style="{ width: Math.min(100, area.current_progress) + '%', backgroundColor: area.color || '#04D2C5' }"
              ></div>
            </div>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2">
              {{ area.goals_count }} goal &bull; {{ area.annual_target }}
            </p>
          </Link>
        </div>
        <div v-else class="py-8 text-center text-sm text-slate-500">
          Belum ada Mandala Area aktif.
        </div>
      </div>

      <!-- E. Upcoming Deadlines + F. Recent Activities -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800 shadow-2xs">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
              <Clock class="w-4 h-4 text-amber-500" />
              <span>Upcoming Deadlines</span>
            </h2>
            <Link :href="route('admin.growth.goals', { year: vision?.year })" class="text-xs font-semibold text-teal-700 dark:text-[#04D2C5] hover:underline">
              Kelola Goals
            </Link>
          </div>
          <div v-if="upcoming_deadlines.length" class="space-y-3">
            <div
              v-for="goal in upcoming_deadlines"
              :key="goal.id"
              class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-100 dark:border-slate-800"
            >
              <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate">{{ goal.title }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                  {{ goal.mandala_area?.name || 'Umum' }} &bull; Due: {{ goal.due_date }}
                </p>
              </div>
              <span class="text-xs font-bold text-teal-700 dark:text-[#00F1DE] shrink-0">{{ Math.round(goal.progress_percentage) }}%</span>
            </div>
          </div>
          <p v-else class="text-sm text-slate-500 py-6 text-center">Tidak ada deadline terdekat.</p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800 shadow-2xs">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
              <TrendingUp class="w-4 h-4 text-teal-600 dark:text-[#04D2C5]" />
              <span>Recent Progress Activities</span>
            </h2>
            <Link :href="route('admin.growth.progress')" class="text-xs font-semibold text-teal-700 dark:text-[#04D2C5] hover:underline">
              Riwayat Lengkap
            </Link>
          </div>
          <div v-if="recent_activities.length" class="space-y-3">
            <div
              v-for="act in recent_activities"
              :key="act.id"
              class="flex items-start justify-between gap-3 p-3 rounded-xl border border-slate-100 dark:border-slate-800"
            >
              <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate">{{ act.goal?.title || 'Goal' }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                  {{ act.notes || 'Progress update' }}
                </p>
              </div>
              <span class="text-xs font-bold text-emerald-600 shrink-0">
                {{ Math.round(act.previous_percentage) }}% &rarr; {{ Math.round(act.new_percentage) }}%
              </span>
            </div>
          </div>
          <p v-else class="text-sm text-slate-500 py-6 text-center">Belum ada aktivitas progress tercatat.</p>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
