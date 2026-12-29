<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import RupiahInput from '@/Components/RupiahInput.vue';
import { Target, Plus, Copy, Trash2, TrendingUp, CheckCircle2, Edit3, X, ListPlus } from '@lucide/vue';

const props = defineProps({
  vision: Object,
  areas: Array,
  goals: Array,
  filters: Object,
});

const showGoalModal = ref(false);
const showProgressModal = ref(false);
const showMilestoneModal = ref(false);
const showConvertModal = ref(false);
const activeGoal = ref(null);
const editingGoal = ref(null);
const isRupiah = unit => ['IDR', 'RP', 'RUPIAH'].includes(unit?.trim().toUpperCase());
const formatValue = (value, unit) => isRupiah(unit) ? `Rp ${value.toLocaleString('id-ID')}` : value;

const filterForm = ref({
  area_id: props.filters?.area_id || '',
  status: props.filters?.status || '',
  period_type: props.filters?.period_type || '',
});

const goalForm = useForm({
  vision_id: props.vision?.id || '',
  mandala_area_id: '',
  parent_goal_id: '',
  title: '',
  description: '',
  period_type: 'yearly',
  goal_type: 'measurable',
  progress_mode: 'manual',
  start_date: '2027-01-01',
  due_date: '2027-12-31',
  target_value: '',
  current_value: 0,
  unit: '',
  priority: 'high',
  status: 'in_progress',
  notes: '',
});

const progressForm = useForm({
  new_percentage: 0,
  new_value: '',
  notes: '',
});

const milestoneForm = useForm({
  title: '',
  due_date: '',
});

const convertForm = useForm({
  titlesText: '',
});

const applyFilters = () => {
  router.get(route('admin.growth.goals'), { ...filterForm.value, year: props.vision?.year }, { preserveState: true, preserveScroll: true });
};

const openCreateGoal = () => {
  editingGoal.value = null;
  goalForm.reset();
  goalForm.vision_id = props.vision?.id || '';
  showGoalModal.value = true;
};

const openEditGoal = (g) => {
  editingGoal.value = g;
  goalForm.vision_id = g.vision_id;
  goalForm.mandala_area_id = g.mandala_area_id || '';
  goalForm.parent_goal_id = g.parent_goal_id || '';
  goalForm.title = g.title;
  goalForm.description = g.description || '';
  goalForm.period_type = g.period_type;
  goalForm.goal_type = g.goal_type;
  goalForm.progress_mode = g.progress_mode;
  goalForm.start_date = g.start_date || '';
  goalForm.due_date = g.due_date || '';
  goalForm.target_value = g.target_value || '';
  goalForm.current_value = g.current_value || 0;
  goalForm.unit = g.unit || '';
  goalForm.priority = g.priority;
  goalForm.status = g.status;
  goalForm.notes = g.notes || '';
  showGoalModal.value = true;
};

const submitGoal = () => {
  if (editingGoal.value) {
    goalForm.put(route('admin.growth.goals.update', editingGoal.value.id), {
      onSuccess: () => { showGoalModal.value = false; },
    });
  } else {
    goalForm.post(route('admin.growth.goals.store'), {
      onSuccess: () => { showGoalModal.value = false; },
    });
  }
};

const openProgressModal = (g) => {
  activeGoal.value = g;
  progressForm.new_percentage = g.progress_percentage;
  progressForm.new_value = g.current_value ?? '';
  progressForm.notes = '';
  showProgressModal.value = true;
};

const submitProgress = () => {
  progressForm.post(route('admin.growth.goals.progress', activeGoal.value.id), {
    onSuccess: () => { showProgressModal.value = false; },
  });
};

const openMilestoneModal = (g) => {
  activeGoal.value = g;
  milestoneForm.reset();
  showMilestoneModal.value = true;
};

const submitMilestone = () => {
  milestoneForm.post(route('admin.growth.goals.milestones.store', activeGoal.value.id), {
    onSuccess: () => { milestoneForm.reset(); },
  });
};

const toggleMilestone = (m) => {
  router.patch(route('admin.growth.milestones.toggle', m.id), {}, { preserveScroll: true });
};

const openConvertModal = (g) => {
  activeGoal.value = g;
  convertForm.titlesText = '';
  showConvertModal.value = true;
};

const submitConvert = () => {
  const titles = convertForm.titlesText.split('\n').map((s) => s.trim()).filter(Boolean);
  router.post(route('admin.growth.goals.convert-tasks', activeGoal.value.id), { titles }, {
    onSuccess: () => { showConvertModal.value = false; },
  });
};

const duplicateGoal = (g) => {
  router.post(route('admin.growth.goals.duplicate', g.id), {}, { preserveScroll: true });
};

const deleteGoal = (g) => {
  if (confirm(`Hapus goal "${g.title}"?`)) {
    router.delete(route('admin.growth.goals.destroy', g.id), { preserveScroll: true });
  }
};
</script>

<template>
  <Head title="Goals & Targets — Personal Growth OS" />

  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <Target class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
            <span>Goals &amp; Target Management</span>
          </h1>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            Kelola goal terukur &amp; non-terukur, sub-goals, milestones, dan histori progress.
          </p>
        </div>

        <button
          v-if="vision"
          @click="openCreateGoal"
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold hover:opacity-90 transition cursor-pointer"
        >
          <Plus class="w-4 h-4" />
          <span>Buat Goal Baru</span>
        </button>
      </div>

      <!-- Filters -->
      <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-4 gap-3">
        <select v-model="filterForm.area_id" @change="applyFilters" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
          <option value="">Semua Area Mandala</option>
          <option v-for="a in areas" :key="a.id" :value="a.id">{{ a.name }}</option>
        </select>
        <select v-model="filterForm.period_type" @change="applyFilters" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
          <option value="">Semua Periode</option>
          <option value="yearly">Yearly</option>
          <option value="quarterly">Quarterly</option>
          <option value="monthly">Monthly</option>
          <option value="weekly">Weekly</option>
          <option value="custom">Custom</option>
        </select>
        <select v-model="filterForm.status" @change="applyFilters" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
          <option value="">Semua Status</option>
          <option value="not_started">Not Started</option>
          <option value="in_progress">In Progress</option>
          <option value="on_hold">On Hold</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
        </select>
        <button @click="filterForm = { area_id: '', status: '', period_type: '' }; applyFilters()" class="rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
          Reset Filter
        </button>
      </div>

      <!-- Goals List -->
      <div v-if="goals.length" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div
          v-for="g in goals"
          :key="g.id"
          class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-2xs flex flex-col justify-between"
        >
          <div>
            <div class="flex items-start justify-between gap-2">
              <div class="flex flex-wrap items-center gap-2">
                <span v-if="g.mandala_area" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-teal-50 dark:bg-teal-950 text-teal-700 dark:text-[#04D2C5]">
                  {{ g.mandala_area.name }}
                </span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                  {{ g.period_type }}
                </span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300">
                  {{ g.status.replace('_', ' ') }}
                </span>
              </div>
              <span class="text-sm font-extrabold text-teal-700 dark:text-[#00F1DE]">{{ g.progress_percentage }}%</span>
            </div>

            <h3 class="text-base font-bold text-slate-900 dark:text-white mt-3">{{ g.title }}</h3>
            <p v-if="g.parent_goal" class="text-[11px] text-slate-500 mt-0.5">
              Sub-goal dari: <span class="font-semibold">{{ g.parent_goal.title }}</span>
            </p>
            <p v-if="g.description" class="text-xs text-slate-600 dark:text-slate-300 mt-1.5 line-clamp-2">{{ g.description }}</p>

            <div class="mt-3">
              <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                <div class="h-full bg-teal-600 dark:bg-[#04D2C5] rounded-full transition-all" :style="{ width: Math.min(100, g.progress_percentage) + '%' }"></div>
              </div>
              <div class="flex flex-wrap gap-1 items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                <span v-if="g.goal_type === 'measurable' && g.target_value">
                  {{ formatValue(g.current_value, g.unit) }} / {{ formatValue(g.target_value, g.unit) }} {{ isRupiah(g.unit) ? '' : g.unit }}
                </span>
                <span v-else>Non-measurable ({{ g.progress_mode }})</span>
                <span v-if="g.due_date">Due: {{ g.due_date }}</span>
              </div>
            </div>

            <!-- Milestones quick checklist -->
            <div v-if="g.milestones?.length" class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800 space-y-1.5">
              <div v-for="m in g.milestones" :key="m.id" class="flex items-center gap-2 text-xs">
                <button @click="toggleMilestone(m)" class="shrink-0">
                  <CheckCircle2 class="w-4 h-4" :class="m.is_completed ? 'text-emerald-500' : 'text-slate-300'" />
                </button>
                <span :class="{ 'line-through text-slate-400': m.is_completed }">{{ m.title }}</span>
              </div>
            </div>
          </div>

          <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
              <button @click="openProgressModal(g)" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#01232B] text-[#00F1DE] text-[11px] font-bold">
                <TrendingUp class="w-3.5 h-3.5" />
                <span>Update Progress</span>
              </button>
              <button @click="openMilestoneModal(g)" class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-semibold">
                + Milestone ({{ g.milestones_count }})
              </button>
              <button @click="openConvertModal(g)" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-semibold">
                <ListPlus class="w-3.5 h-3.5" />
                <span>Buat Tasks</span>
              </button>
              <Link :href="route('admin.growth.progress', { goal_id: g.id })" class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-teal-700 dark:text-[#04D2C5] hover:underline">
                Histori ({{ g.progress_logs_count }})
              </Link>
            </div>

            <div class="flex items-center gap-1">
              <button @click="openEditGoal(g)" class="p-1.5 rounded-lg text-slate-400 hover:text-teal-600" title="Edit"><Edit3 class="w-4 h-4" /></button>
              <button @click="duplicateGoal(g)" class="p-1.5 rounded-lg text-slate-400 hover:text-teal-600" title="Duplicate"><Copy class="w-4 h-4" /></button>
              <button @click="deleteGoal(g)" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600" title="Hapus"><Trash2 class="w-4 h-4" /></button>
            </div>
          </div>
        </div>
      </div>
      <div v-else class="bg-white dark:bg-slate-900 rounded-2xl p-10 text-center border border-slate-200 dark:border-slate-800 text-sm text-slate-500">
        Tidak ada goal yang cocok dengan filter saat ini.
      </div>

      <!-- Create / Edit Goal Modal -->
      <div v-if="showGoalModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showGoalModal = false">
        <form @submit.prevent="submitGoal" class="w-full max-w-xl max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-bold">{{ editingGoal ? 'Edit Goal' : 'Buat Goal Baru' }}</h3>
            <button type="button" @click="showGoalModal = false"><X class="w-4 h-4" /></button>
          </div>

          <div>
            <label class="block text-xs font-semibold mb-1">Judul Goal</label>
            <input v-model="goalForm.title" type="text" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold mb-1">Mandala Area</label>
              <select v-model="goalForm.mandala_area_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="">Umum</option>
                <option v-for="a in areas" :key="a.id" :value="a.id">{{ a.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Parent Goal (Opsional)</label>
              <select v-model="goalForm.parent_goal_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="">Tidak ada (Top-level)</option>
                <option v-for="pg in goals" :key="pg.id" :value="pg.id">{{ pg.title }}</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-semibold mb-1">Periode</label>
              <select v-model="goalForm.period_type" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="yearly">Yearly</option>
                <option value="quarterly">Quarterly</option>
                <option value="monthly">Monthly</option>
                <option value="weekly">Weekly</option>
                <option value="custom">Custom</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Tipe Goal</label>
              <select v-model="goalForm.goal_type" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="measurable">Measurable</option>
                <option value="non_measurable">Non-measurable</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Aturan Progress</label>
              <select v-model="goalForm.progress_mode" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="manual">Manual</option>
                <option value="tasks">Otomatis dari Tasks</option>
                <option value="milestones">Otomatis dari Milestones</option>
              </select>
            </div>
          </div>

          <div v-if="goalForm.goal_type === 'measurable'" class="grid grid-cols-3 gap-3">
            <div v-if="!editingGoal">
              <label class="block text-xs font-semibold mb-1">Nilai Awal</label>
              <RupiahInput v-if="isRupiah(goalForm.unit)" v-model="goalForm.current_value" aria-label="Nilai Awal" />
              <input v-else v-model.number="goalForm.current_value" type="number" step="0.01" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Target Nilai</label>
              <RupiahInput v-if="isRupiah(goalForm.unit)" v-model="goalForm.target_value" aria-label="Target Nilai" />
              <input v-else v-model.number="goalForm.target_value" type="number" step="0.01" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Satuan (Unit)</label>
              <input v-model="goalForm.unit" type="text" placeholder="jam / IDR / klien" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div>
              <label class="block text-xs font-semibold mb-1">Start Date</label>
              <input v-model="goalForm.start_date" type="date" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Due Date</label>
              <input v-model="goalForm.due_date" type="date" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Prioritas</label>
              <select v-model="goalForm.priority" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="critical">Critical</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Status</label>
              <select v-model="goalForm.status" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="not_started">Not Started</option>
                <option value="in_progress">In Progress</option>
                <option value="on_hold">On Hold</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold mb-1">Deskripsi &amp; Catatan</label>
            <textarea v-model="goalForm.description" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm"></textarea>
          </div>

          <div class="flex justify-end gap-2">
            <button type="button" @click="showGoalModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold">Batal</button>
            <button type="submit" :disabled="goalForm.processing" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">Simpan Goal</button>
          </div>
        </form>
      </div>

      <!-- Update Progress Modal -->
      <div v-if="showProgressModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showProgressModal = false">
        <form @submit.prevent="submitProgress" class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <h3 class="text-base font-bold">Update Progress: {{ activeGoal?.title }}</h3>
          <p class="text-xs text-slate-500">Setiap update akan disimpan sebagai catatan historis baru di `progress_logs`.</p>
          <div v-if="activeGoal?.goal_type === 'measurable' && activeGoal?.target_value">
            <label class="block text-xs font-semibold mb-1">Nilai Saat Ini (Target: {{ formatValue(activeGoal.target_value, activeGoal.unit) }} {{ isRupiah(activeGoal.unit) ? '' : activeGoal.unit }})</label>
            <RupiahInput v-if="isRupiah(activeGoal.unit)" v-model="progressForm.new_value" aria-label="Nilai Saat Ini" />
            <input v-else v-model.number="progressForm.new_value" type="number" min="0" step="0.01" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div v-else>
            <label class="block text-xs font-semibold mb-1">Persentase Progress (%)</label>
            <input v-model.number="progressForm.new_percentage" type="number" min="0" max="100" step="0.01" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Catatan Kemajuan</label>
            <textarea v-model="progressForm.notes" rows="2" required placeholder="Apa yang sudah dicapai?" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm"></textarea>
          </div>
          <div class="flex justify-end gap-2">
            <button type="button" @click="showProgressModal = false" class="px-4 py-2 rounded-xl text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">Simpan Log Progress</button>
          </div>
        </form>
      </div>

      <!-- Milestone Modal -->
      <div v-if="showMilestoneModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showMilestoneModal = false">
        <form @submit.prevent="submitMilestone" class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <h3 class="text-base font-bold">Tambah Milestone: {{ activeGoal?.title }}</h3>
          <div>
            <label class="block text-xs font-semibold mb-1">Judul Milestone</label>
            <input v-model="milestoneForm.title" type="text" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Due Date</label>
            <input v-model="milestoneForm.due_date" type="date" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div class="flex justify-end gap-2">
            <button type="button" @click="showMilestoneModal = false" class="px-4 py-2 rounded-xl text-xs">Tutup</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">Tambah</button>
          </div>
        </form>
      </div>

      <!-- Convert Goal to Tasks Modal -->
      <div v-if="showConvertModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showConvertModal = false">
        <form @submit.prevent="submitConvert" class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <h3 class="text-base font-bold">Pecah Goal Menjadi Tasks</h3>
          <p class="text-xs text-slate-500">Masukkan satu task per baris untuk goal "{{ activeGoal?.title }}".</p>
          <textarea v-model="convertForm.titlesText" rows="5" required placeholder="Contoh:&#10;Riset 10 perusahaan remote&#10;Update CV versi ATS&#10;Kirim 5 lamaran" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm"></textarea>
          <div class="flex justify-end gap-2">
            <button type="button" @click="showConvertModal = false" class="px-4 py-2 rounded-xl text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">Buat Tasks</button>
          </div>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>
