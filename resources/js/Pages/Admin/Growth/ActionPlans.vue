<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { CheckSquare, Plus, CheckCircle2, Trash2, Calendar, Kanban, List, Clock, Star, X } from '@lucide/vue';

const props = defineProps({
  tasks: Array,
  goals: Array,
  filters: Object,
});

const viewMode = ref('daily'); // daily | weekly | kanban | calendar
const showModal = ref(false);

const form = useForm({
  goal_id: '',
  title: '',
  description: '',
  start_date: new Date().toISOString().slice(0, 10),
  due_date: new Date().toISOString().slice(0, 10),
  priority: 'medium',
  status: 'pending',
  estimated_duration: 30,
  is_priority_focus: false,
});

const todayStr = new Date().toISOString().slice(0, 10);

const displayedTasks = computed(() => {
  if (viewMode.value === 'daily') {
    return props.tasks.filter((t) => !t.due_date || t.due_date <= todayStr || t.is_priority_focus);
  }
  if (viewMode.value === 'weekly') {
    const next7 = new Date();
    next7.setDate(next7.getDate() + 7);
    const next7Str = next7.toISOString().slice(0, 10);
    return props.tasks.filter((t) => !t.due_date || t.due_date <= next7Str);
  }
  return props.tasks;
});

const kanbanColumns = computed(() => [
  { key: 'pending', label: 'Pending', items: props.tasks.filter((t) => t.status === 'pending') },
  { key: 'in_progress', label: 'In Progress', items: props.tasks.filter((t) => t.status === 'in_progress') },
  { key: 'completed', label: 'Completed', items: props.tasks.filter((t) => t.status === 'completed') },
]);

const calendarGroups = computed(() => {
  const map = {};
  for (const t of props.tasks) {
    const key = t.due_date || 'Tanpa Tanggal';
    if (!map[key]) map[key] = [];
    map[key].push(t);
  }
  return Object.entries(map).sort(([a], [b]) => a.localeCompare(b));
});

const submitTask = () => {
  form.post(route('admin.growth.tasks.store'), {
    onSuccess: () => {
      form.reset('title', 'description', 'is_priority_focus');
      showModal.value = false;
    },
  });
};

const toggleTask = (t) => {
  router.patch(route('admin.growth.tasks.toggle', t.id), {}, { preserveScroll: true });
};

const updateStatus = (t, status) => {
  router.put(route('admin.growth.tasks.update', t.id), {
    goal_id: t.goal_id,
    title: t.title,
    priority: t.priority,
    status,
    due_date: t.due_date,
    is_priority_focus: t.is_priority_focus,
  }, { preserveScroll: true });
};

const deleteTask = (t) => {
  if (confirm(`Hapus task "${t.title}"?`)) {
    router.delete(route('admin.growth.tasks.destroy', t.id), { preserveScroll: true });
  }
};
</script>

<template>
  <Head title="Action Plans — Personal Growth OS" />

  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <CheckSquare class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
            <span>Action Plans &amp; Tasks</span>
          </h1>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            Eksekusi harian, mingguan, Kanban, dan kalender deadline.
          </p>
        </div>

        <button
          @click="showModal = true"
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold cursor-pointer"
        >
          <Plus class="w-4 h-4" />
          <span>Quick Task</span>
        </button>
      </div>

      <!-- View Switcher -->
      <div class="flex flex-wrap items-center gap-2">
        <button
          v-for="tab in [
            { id: 'daily', label: 'Daily', icon: List },
            { id: 'weekly', label: 'Weekly', icon: Clock },
            { id: 'kanban', label: 'Kanban', icon: Kanban },
            { id: 'calendar', label: 'Calendar', icon: Calendar },
          ]"
          :key="tab.id"
          @click="viewMode = tab.id"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition"
          :class="viewMode === tab.id ? 'bg-[#01232B] text-[#00F1DE]' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300'"
        >
          <component :is="tab.icon" class="w-3.5 h-3.5" />
          <span>{{ tab.label }}</span>
        </button>
      </div>

      <!-- Daily / Weekly List -->
      <div v-if="viewMode === 'daily' || viewMode === 'weekly'" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 divide-y divide-slate-100 dark:divide-slate-800">
        <div v-for="t in displayedTasks" :key="t.id" class="p-4 flex items-center justify-between gap-3">
          <div class="flex items-start gap-3 min-w-0">
            <button @click="toggleTask(t)" class="mt-0.5 shrink-0">
              <CheckCircle2 class="w-5 h-5" :class="t.status === 'completed' ? 'text-emerald-500' : 'text-slate-300 hover:text-teal-500'" />
            </button>
            <div class="min-w-0">
              <p class="text-sm font-semibold" :class="t.status === 'completed' ? 'line-through text-slate-400' : 'text-slate-800 dark:text-slate-100'">
                {{ t.title }}
              </p>
              <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px] text-slate-500">
                <span v-if="t.is_priority_focus" class="inline-flex items-center gap-1 text-amber-600 font-bold"><Star class="w-3 h-3" /> Focus</span>
                <span v-if="t.goal" class="px-2 py-0.5 rounded bg-teal-50 dark:bg-teal-950 text-teal-700 dark:text-[#04D2C5]">{{ t.goal.title }}</span>
                <span v-if="t.due_date">Due: {{ t.due_date }}</span>
                <span v-if="t.estimated_duration">{{ t.estimated_duration }}m</span>
              </div>
            </div>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 dark:bg-slate-800">{{ t.priority }}</span>
            <button @click="deleteTask(t)" class="p-1.5 text-slate-400 hover:text-rose-600"><Trash2 class="w-4 h-4" /></button>
          </div>
        </div>
        <div v-if="!displayedTasks.length" class="p-8 text-center text-sm text-slate-500">Belum ada task untuk tampilan ini.</div>
      </div>

      <!-- Kanban View -->
      <div v-else-if="viewMode === 'kanban'" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div v-for="col in kanbanColumns" :key="col.key" class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800">
          <div class="flex items-center justify-between mb-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ col.label }}</h3>
            <span class="text-xs font-bold text-teal-600">{{ col.items.length }}</span>
          </div>
          <div class="space-y-2.5">
            <div v-for="t in col.items" :key="t.id" class="p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 space-y-2">
              <p class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ t.title }}</p>
              <div class="flex items-center justify-between text-[10px] text-slate-500">
                <span>{{ t.due_date || 'No date' }}</span>
                <select :value="t.status" @change="updateStatus(t, $event.target.value)" class="rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-900 text-[10px] py-0.5">
                  <option value="pending">Pending</option>
                  <option value="in_progress">In Progress</option>
                  <option value="completed">Completed</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Calendar Date View -->
      <div v-else class="space-y-4">
        <div v-for="[date, items] in calendarGroups" :key="date" class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800">
          <h3 class="text-xs font-extrabold text-teal-700 dark:text-[#04D2C5] mb-2">{{ date }}</h3>
          <div class="space-y-2">
            <div v-for="t in items" :key="t.id" class="flex items-center justify-between text-xs p-2 rounded-lg bg-slate-50 dark:bg-slate-800/50">
              <div class="flex items-center gap-2">
                <button @click="toggleTask(t)">
                  <CheckCircle2 class="w-4 h-4" :class="t.status === 'completed' ? 'text-emerald-500' : 'text-slate-300'" />
                </button>
                <span :class="{ 'line-through text-slate-400': t.status === 'completed' }">{{ t.title }}</span>
              </div>
              <span class="uppercase text-[10px] font-bold text-slate-500">{{ t.priority }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Task Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showModal = false">
        <form @submit.prevent="submitTask" class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-bold">Tambah Task Baru</h3>
            <button type="button" @click="showModal = false"><X class="w-4 h-4" /></button>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Judul Task</label>
            <input v-model="form.title" type="text" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Goal Terkait</label>
            <select v-model="form.goal_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
              <option value="">Tanpa Goal</option>
              <option v-for="g in goals" :key="g.id" :value="g.id">{{ g.title }}</option>
            </select>
          </div>
          <div class="grid grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-semibold mb-1">Due Date</label>
              <input v-model="form.due_date" type="date" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Prioritas</label>
              <select v-model="form.priority" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="critical">Critical</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Estimasi (mnt)</label>
              <input v-model.number="form.estimated_duration" type="number" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
          </div>
          <label class="flex items-center gap-2 text-xs font-semibold">
            <input v-model="form.is_priority_focus" type="checkbox" class="rounded text-teal-600" />
            <span>Jadikan Priority Focus Hari Ini</span>
          </label>
          <div class="flex justify-end gap-2">
            <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">Simpan Task</button>
          </div>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>
