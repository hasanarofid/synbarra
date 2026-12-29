<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import RupiahInput from '@/Components/RupiahInput.vue';
import { TrendingUp, History } from '@lucide/vue';

const props = defineProps({
  goals: Array,
  logs: Array,
  selected_goal_id: Number,
});

const selectedGoalId = ref(props.selected_goal_id || (props.goals?.[0]?.id ?? ''));

const activeGoal = computed(() => props.goals.find((g) => g.id === Number(selectedGoalId.value)));
const isRupiah = computed(() => ['IDR', 'RP', 'RUPIAH'].includes(activeGoal.value?.unit?.trim().toUpperCase()));

const form = useForm({
  new_percentage: activeGoal.value?.progress_percentage ?? 0,
  new_value: activeGoal.value?.current_value ?? '',
  notes: '',
});

const selectGoal = (id) => {
  selectedGoalId.value = id;
  const g = props.goals.find((x) => x.id === Number(id));
  if (g) {
    form.new_percentage = g.progress_percentage;
    form.new_value = g.current_value ?? '';
  }
  router.get(route('admin.growth.progress'), { goal_id: id || undefined }, { preserveState: true, preserveScroll: true });
};

const submitUpdate = () => {
  if (!selectedGoalId.value) return;
  form.post(route('admin.growth.goals.progress', selectedGoalId.value), {
    onSuccess: () => { form.notes = ''; },
  });
};

// Build SVG polyline points for selected goal's chronological history
const chartPoints = computed(() => {
  const ordered = [...(props.logs || [])].reverse();
  if (ordered.length < 2) return '';
  const w = 520;
  const h = 140;
  return ordered
    .map((log, i) => {
      const x = 20 + (i / (ordered.length - 1)) * (w - 40);
      const y = h - 15 - ((Math.min(100, Math.max(0, log.new_percentage)) / 100) * (h - 30));
      return `${x.toFixed(1)},${y.toFixed(1)}`;
    })
    .join(' ');
});
</script>

<template>
  <Head title="Progress Tracking — Personal Growth OS" />

  <AdminLayout>
    <div class="space-y-6">
      <div>
        <h1 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
          <TrendingUp class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
          <span>Continuous Progress Tracking</span>
        </h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
          Setiap pembaruan tercatat sebagai log historis permanen — riwayat sebelumnya tidak pernah ditimpa.
        </p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Quick Progress Form -->
        <form @submit.prevent="submitUpdate" class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 space-y-4">
          <h2 class="text-sm font-bold">Catat Progress Baru</h2>
          <div>
            <label class="block text-xs font-semibold mb-1">Pilih Goal</label>
            <select :value="selectedGoalId" @change="selectGoal($event.target.value)" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
              <option value="">Semua Goals</option>
              <option v-for="g in goals" :key="g.id" :value="g.id">{{ g.title }} ({{ g.progress_percentage }}%)</option>
            </select>
          </div>
          <div v-if="activeGoal?.goal_type === 'measurable' && activeGoal?.target_value">
            <label class="block text-xs font-semibold mb-1">Nilai Baru (Target: {{ isRupiah ? 'Rp ' + activeGoal.target_value.toLocaleString('id-ID') : `${activeGoal.target_value} ${activeGoal.unit}` }})</label>
            <RupiahInput v-if="isRupiah" v-model="form.new_value" aria-label="Nilai Baru" />
            <input v-else v-model.number="form.new_value" type="number" min="0" step="0.01" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div v-else>
            <label class="block text-xs font-semibold mb-1">Persentase Baru (%)</label>
            <input v-model.number="form.new_percentage" type="number" min="0" max="100" step="0.01" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Catatan</label>
            <textarea v-model="form.notes" rows="3" required placeholder="Contoh: Menyelesaikan 10 jam latihan speaking minggu ini" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm"></textarea>
          </div>
          <button type="submit" :disabled="!selectedGoalId || form.processing" class="w-full py-2.5 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold disabled:opacity-50">
            Simpan Progress Log
          </button>
        </form>

        <!-- Chart + Historical Timeline -->
        <div class="lg:col-span-2 space-y-6">
          <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
            <h2 class="text-sm font-bold mb-3">Grafik Pertumbuhan Progress</h2>
            <div v-if="chartPoints" class="w-full overflow-x-auto">
              <svg viewBox="0 0 520 140" class="w-full h-36">
                <line x1="20" y1="125" x2="500" y2="125" stroke="#cbd5e1" stroke-dasharray="3 3" />
                <line x1="20" y1="70" x2="500" y2="70" stroke="#cbd5e1" stroke-dasharray="3 3" />
                <line x1="20" y1="15" x2="500" y2="15" stroke="#cbd5e1" stroke-dasharray="3 3" />
                <polyline fill="none" stroke="#04D2C5" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" :points="chartPoints" />
              </svg>
            </div>
            <p v-else class="text-xs text-slate-500 py-6 text-center">Minimal 2 catatan progress diperlukan untuk menampilkan grafik garis.</p>
          </div>

          <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
            <h2 class="text-sm font-bold flex items-center gap-2 mb-4">
              <History class="w-4 h-4 text-teal-600" />
              <span>Historical Progress Records</span>
            </h2>
            <div class="overflow-x-auto">
              <table class="w-full text-xs text-left">
                <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-200 dark:border-slate-800">
                  <tr>
                    <th class="py-2 pr-3">Tanggal</th>
                    <th class="py-2 pr-3">Goal</th>
                    <th class="py-2 pr-3">Perubahan</th>
                    <th class="py-2 pr-3">Sumber</th>
                    <th class="py-2">Catatan</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                  <tr v-for="log in logs" :key="log.id">
                    <td class="py-2.5 pr-3 whitespace-nowrap text-slate-500">{{ log.logged_at?.slice(0, 10) }}</td>
                    <td class="py-2.5 pr-3 font-semibold text-slate-800 dark:text-slate-100">{{ log.goal?.title }}</td>
                    <td class="py-2.5 pr-3 font-bold text-emerald-600 whitespace-nowrap">
                      {{ log.previous_percentage }}% &rarr; {{ log.new_percentage }}%
                    </td>
                    <td class="py-2.5 pr-3 uppercase text-[10px] text-slate-500">{{ log.source }}</td>
                    <td class="py-2.5 text-slate-600 dark:text-slate-300">{{ log.notes || '-' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
