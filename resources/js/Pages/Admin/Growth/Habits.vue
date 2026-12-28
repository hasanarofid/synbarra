<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Flame, Plus, CheckCircle2, SkipForward, Trash2, X } from '@lucide/vue';

const props = defineProps({
  habits: Array,
  areas: Array,
  summary: Object,
});

const showModal = ref(false);

const form = useForm({
  mandala_area_id: '',
  name: '',
  description: '',
  frequency: 'daily',
  target_duration: 20,
  target_count: 1,
  is_active: true,
});

const submitHabit = () => {
  form.post(route('admin.growth.habits.store'), {
    onSuccess: () => {
      form.reset('name', 'description');
      showModal.value = false;
    },
  });
};

const logStatus = (habit, status) => {
  router.post(route('admin.growth.habits.log', habit.id), {
    log_date: props.summary.today_date,
    status,
  }, { preserveScroll: true });
};

const deleteHabit = (habit) => {
  if (confirm(`Hapus habit "${habit.name}"?`)) {
    router.delete(route('admin.growth.habits.destroy', habit.id), { preserveScroll: true });
  }
};
</script>

<template>
  <Head title="Habits Tracker — Personal Growth OS" />

  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <Flame class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
            <span>Habits Tracker</span>
          </h1>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            Bangun konsistensi harian. Skip terencana tidak memutus streak.
          </p>
        </div>

        <button @click="showModal = true" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold cursor-pointer">
          <Plus class="w-4 h-4" />
          <span>Tambah Habit</span>
        </button>
      </div>

      <!-- Daily Completion Summary -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
          <p class="text-xs text-slate-500 uppercase font-semibold">Hari Ini ({{ summary.today_date }})</p>
          <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ summary.daily_done }} / {{ summary.active_count }}</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
          <p class="text-xs text-slate-500 uppercase font-semibold">Daily Completion</p>
          <p class="text-2xl font-extrabold text-teal-700 dark:text-[#00F1DE] mt-1">{{ summary.daily_rate }}%</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
          <p class="text-xs text-slate-500 uppercase font-semibold">Habit Aktif</p>
          <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ summary.active_count }}</p>
        </div>
      </div>

      <!-- Habits List -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div v-for="h in habits" :key="h.id" class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 flex flex-col justify-between gap-4">
          <div>
            <div class="flex items-start justify-between gap-2">
              <div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-teal-50 dark:bg-teal-950 text-teal-700 dark:text-[#04D2C5]">
                  {{ h.frequency }} &bull; {{ h.target_duration || 0 }} mnt
                </span>
                <h3 class="text-base font-bold text-slate-900 dark:text-white mt-2">{{ h.name }}</h3>
                <p v-if="h.description" class="text-xs text-slate-500 mt-1">{{ h.description }}</p>
              </div>
              <button @click="deleteHabit(h)" class="p-1.5 text-slate-400 hover:text-rose-600"><Trash2 class="w-4 h-4" /></button>
            </div>

            <div class="grid grid-cols-4 gap-2 mt-4 text-center">
              <div class="p-2 rounded-xl bg-slate-50 dark:bg-slate-800/70">
                <p class="text-[10px] text-slate-400">Streak</p>
                <p class="text-sm font-extrabold text-amber-600">{{ h.current_streak }}d</p>
              </div>
              <div class="p-2 rounded-xl bg-slate-50 dark:bg-slate-800/70">
                <p class="text-[10px] text-slate-400">Best</p>
                <p class="text-sm font-extrabold text-teal-700 dark:text-[#00F1DE]">{{ h.longest_streak }}d</p>
              </div>
              <div class="p-2 rounded-xl bg-slate-50 dark:bg-slate-800/70">
                <p class="text-[10px] text-slate-400">Minggu</p>
                <p class="text-sm font-extrabold">{{ h.week_completed }}x</p>
              </div>
              <div class="p-2 rounded-xl bg-slate-50 dark:bg-slate-800/70">
                <p class="text-[10px] text-slate-400">Bulan</p>
                <p class="text-sm font-extrabold">{{ h.month_completed }}x</p>
              </div>
            </div>
          </div>

          <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-slate-800">
            <span class="text-xs font-semibold" :class="{
              'text-emerald-600': h.today_status === 'completed',
              'text-amber-600': h.today_status === 'skipped',
              'text-slate-400': h.today_status === 'pending',
            }">
              Status hari ini: {{ h.today_status }}
            </span>

            <div class="flex items-center gap-2">
              <button
                @click="logStatus(h, 'completed')"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold transition"
                :class="h.today_status === 'completed' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'"
              >
                <CheckCircle2 class="w-3.5 h-3.5" />
                <span>Done</span>
              </button>
              <button
                @click="logStatus(h, 'skipped')"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold transition"
                :class="h.today_status === 'skipped' ? 'bg-amber-500 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                title="Skip tanpa memutus streak"
              >
                <SkipForward class="w-3.5 h-3.5" />
                <span>Skip</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Create Habit Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showModal = false">
        <form @submit.prevent="submitHabit" class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-bold">Tambah Habit Baru</h3>
            <button type="button" @click="showModal = false"><X class="w-4 h-4" /></button>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Nama Habit</label>
            <input v-model="form.name" type="text" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Area Mandala</label>
            <select v-model="form.mandala_area_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
              <option value="">Umum</option>
              <option v-for="a in areas" :key="a.id" :value="a.id">{{ a.name }}</option>
            </select>
          </div>
          <div class="grid grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-semibold mb-1">Frekuensi</label>
              <select v-model="form.frequency" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="daily">Daily</option>
                <option value="weekdays">Weekdays</option>
                <option value="weekly">Weekly</option>
                <option value="custom">Custom</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Durasi (mnt)</label>
              <input v-model.number="form.target_duration" type="number" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Target Hit</label>
              <input v-model.number="form.target_count" type="number" min="1" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
          </div>
          <div class="flex justify-end gap-2">
            <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">Simpan Habit</button>
          </div>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>
