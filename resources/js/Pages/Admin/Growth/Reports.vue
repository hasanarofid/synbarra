<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { FileBarChart2, Download, Printer } from '@lucide/vue';

const props = defineProps({
  vision: Object,
  areas: Array,
  progress_timeline: Array,
  cashflow_series: Array,
  habit_series: Array,
  goals_summary: Object,
});

const completionRate = computed(() => {
  if (!props.goals_summary?.total) return 0;
  return Math.round((props.goals_summary.completed / props.goals_summary.total) * 100);
});

const progressLinePoints = computed(() => {
  const arr = props.progress_timeline || [];
  if (arr.length < 2) return '';
  return arr.map((p, i) => {
    const x = 20 + (i / (arr.length - 1)) * 460;
    const y = 125 - ((Math.min(100, p.avg_progress) / 100) * 105);
    return `${x.toFixed(1)},${y.toFixed(1)}`;
  }).join(' ');
});

const maxCashflow = computed(() => {
  const vals = (props.cashflow_series || []).flatMap((c) => [c.income, c.expense]);
  return Math.max(1, ...vals);
});

const printPdf = () => {
  window.print();
};
</script>

<template>
  <Head title="Reports & Analytics — Personal Growth OS" />

  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <FileBarChart2 class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
            <span>Reports &amp; Analytics</span>
          </h1>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            Evaluasi tahunan, performa area Mandala, konsistensi habit, dan arus kas pribadi.
          </p>
        </div>

        <div class="flex items-center gap-2 print:hidden">
          <a
            :href="route('admin.growth.reports.export-csv', { year: vision?.year })"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold"
          >
            <Download class="w-4 h-4" />
            <span>Export CSV</span>
          </a>
          <button
            @click="printPdf"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold"
          >
            <Printer class="w-4 h-4" />
            <span>Print / PDF</span>
          </button>
        </div>
      </div>

      <!-- Summary Row -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
          <p class="text-xs text-slate-500 uppercase font-semibold">Goal Completion Rate</p>
          <p class="text-2xl font-extrabold text-teal-700 dark:text-[#00F1DE] mt-1">{{ completionRate }}%</p>
          <p class="text-xs text-slate-400 mt-1">{{ goals_summary.completed }} / {{ goals_summary.total }} goals selesai</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
          <p class="text-xs text-slate-500 uppercase font-semibold">Goals In Progress</p>
          <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ goals_summary.in_progress }}</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
          <p class="text-xs text-slate-500 uppercase font-semibold">Visi Aktif</p>
          <p class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-1 line-clamp-2">{{ vision?.title || '-' }}</p>
        </div>
      </div>

      <!-- Area Comparison & Progress Line Chart -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
          <h2 class="text-sm font-bold mb-4">Area Performance Comparison</h2>
          <div class="space-y-3">
            <div v-for="a in areas" :key="a.id">
              <div class="flex justify-between text-xs mb-1">
                <span class="font-semibold">{{ a.name }}</span>
                <span class="font-bold text-teal-700 dark:text-[#00F1DE]">{{ Math.round(a.current_progress) }}%</span>
              </div>
              <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full" :style="{ width: Math.min(100, a.current_progress) + '%', backgroundColor: a.color || '#04D2C5' }"></div>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
          <h2 class="text-sm font-bold mb-4">Monthly Progress Line Chart</h2>
          <div v-if="progressLinePoints">
            <svg viewBox="0 0 500 140" class="w-full h-40">
              <line x1="20" y1="125" x2="480" y2="125" stroke="#cbd5e1" stroke-dasharray="3 3" />
              <polyline fill="none" stroke="#04D2C5" stroke-width="3" stroke-linecap="round" :points="progressLinePoints" />
            </svg>
          </div>
          <p v-else class="text-xs text-slate-500 py-10 text-center">Butuh minimal 2 bulan data progress untuk grafik tren.</p>
        </div>
      </div>

      <!-- Financial Cashflow & Habit Consistency -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
          <h2 class="text-sm font-bold mb-4">Financial Cashflow (Income vs Expense)</h2>
          <div v-if="cashflow_series.length" class="space-y-3">
            <div v-for="c in cashflow_series" :key="c.month" class="space-y-1 text-xs">
              <div class="flex justify-between font-semibold">
                <span>{{ c.month }}</span>
                <span class="text-emerald-600">+Rp {{ c.income.toLocaleString('id-ID') }} / <span class="text-rose-600">-Rp {{ c.expense.toLocaleString('id-ID') }}</span></span>
              </div>
              <div class="flex gap-1 h-2.5">
                <div class="bg-emerald-500 rounded-l-full" :style="{ width: ((c.income / maxCashflow) * 100) + '%' }"></div>
                <div class="bg-rose-500 rounded-r-full" :style="{ width: ((c.expense / maxCashflow) * 100) + '%' }"></div>
              </div>
            </div>
          </div>
          <p v-else class="text-xs text-slate-500 py-8 text-center">Belum ada data transaksi finansial.</p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
          <h2 class="text-sm font-bold mb-4">Habit Consistency (14 Hari Terakhir)</h2>
          <div v-if="habit_series.length" class="flex items-end gap-2 h-36 pt-4">
            <div v-for="h in habit_series" :key="h.date" class="flex-1 flex flex-col items-center gap-1">
              <div class="w-full bg-teal-500 rounded-t-md" :style="{ height: Math.max(8, h.completed * 20) + 'px' }" :title="`${h.date}: ${h.completed} completed`"></div>
              <span class="text-[9px] text-slate-400 rotate-45 origin-left">{{ h.date.slice(5) }}</span>
            </div>
          </div>
          <p v-else class="text-xs text-slate-500 py-8 text-center">Belum ada log habit 14 hari terakhir.</p>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
