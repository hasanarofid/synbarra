<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Modal from '@/Components/Modal.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { CalendarCheck, Plus, X } from '@lucide/vue';

const props = defineProps({ date: String, today: String, timezone: String, notes: String, items: Array, score: Object,
  week: Object, tasks: Array, goals: Array, deadlines: Array, reminders: Object, types: Object });
const priorities = computed(() => props.items.filter(i => i.mit_slot).sort((a, b) => a.mit_slot - b.mit_slot));
const labels = { low: 'Rendah', medium: 'Sedang', high: 'Tinggi', critical: 'Kritis' };
const weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const zones = Intl.supportedValuesOf?.('timeZone') ?? ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura', 'UTC'];
const daily = useForm({ date: props.date, notes: props.notes });
const reminders = useForm({ timezone: props.timezone, schedules: JSON.parse(JSON.stringify(props.reminders)) });
const add = useForm({ date: props.date, task_id: '', title: '', goal_id: '', priority: 'high', estimated_duration: 30, mit: true });
const check = useForm({ title: '', goal_id: '', priority: '', estimated_duration: 30, mit: false, completed: false, actual_duration: null, notes: '', obstacles: '', reschedule: '' });
const selected = ref(null);
const goalOptions = computed(() => {
  const options = props.goals.map(goal => ({ id: goal.id, label: [goal.mandala_area?.name, goal.title].filter(Boolean).join(' · ') }));
  const current = selected.value?.task.goal;
  if (current && !options.some(option => option.id === current.id)) options.unshift({ id: current.id, label: current.title });
  return options;
});
const visible = ref(false);
const form = computed(() => selected.value ? check : add);
const canEdit = item => !item.rescheduled_to && !item.task.deleted_at && item.task.status !== 'cancelled';
const chooseDate = date => { if (date) router.get(route('admin.growth.daily'), { date }); };
watch(() => props.date, date => { daily.date = date; daily.notes = props.notes; add.date = date; });
function open(item = null) {
  selected.value = item;
  form.value.reset().clearErrors();
  if (item) {
    Object.assign(check, { title: item.title, goal_id: item.task.goal_id ?? '', priority: item.priority, estimated_duration: item.estimated_duration, mit: !!item.mit_slot,
      completed: !!item.completed_at, actual_duration: item.actual_duration, notes: item.notes, obstacles: item.obstacles });
  } else {
    add.date = props.date;
    add.mit = priorities.value.length < 3;
  }
  visible.value = true;
}
function selectTask() {
  const task = props.tasks.find(t => t.id === add.task_id);
  add.goal_id = '';
  add.title = '';
  if (task) {
    add.estimated_duration = task.estimated_duration || 30;
    add.priority = task.priority;
    if (!task.goal_id) add.mit = false;
  }
}
function save() {
  const options = { preserveScroll: true, onSuccess: () => { visible.value = false; } };
  if (selected.value) check.patch(route('admin.growth.daily.check-in', selected.value.id), options);
  else add.post(route('admin.growth.daily.store'), options);
}
</script>

<template>
  <Head title="Daily Execution" />
  <AdminLayout>
    <div class="daily space-y-5 text-slate-800 dark:text-slate-100">
      <header class="flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="flex items-center gap-2 text-xl font-bold"><CalendarCheck class="text-teal-600" />Daily Execution</h1>
          <p class="text-xs text-slate-500 dark:text-slate-400">{{ timezone }} · Skor harian terpisah dari progres goal</p></div>
        <div class="flex flex-wrap items-center gap-2">
          <input type="date" aria-label="Tanggal rencana" :value="date" @change="chooseDate($event.target.value)" />
          <button class="text-sm font-bold text-teal-700 dark:text-teal-300" @click="chooseDate(today)">Hari ini</button>
          <button class="primary" @click="open()"><Plus class="size-4" />Tambah tugas</button>
        </div>
      </header>
      <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div v-for="[label, value] in [['Direncanakan', score.planned], ['Selesai', score.completed], ['Belum selesai', score.incomplete], ['Skor eksekusi', `${score.rate}%`]]" :key="label" class="panel">
          <p class="text-sm text-slate-500 dark:text-slate-400">{{ label }}</p><strong class="text-2xl">{{ value }}</strong>
        </div>
      </div>
      <section class="rounded-2xl bg-[#01232B] p-5 text-white">
        <h2>Prioritas utama · {{ priorities.length }}/3</h2>
        <div class="mt-3 grid gap-3 md:grid-cols-3">
          <button v-for="item in priorities" :key="item.id" class="rounded-xl bg-white/10 p-4 text-left" :disabled="!canEdit(item)" @click="open(item)">
            <span class="text-xs text-teal-200">{{ item.mit_slot }} · {{ item.task.goal?.title }}</span>
            <p class="font-bold">{{ item.title }}</p><span class="text-xs">{{ item.completed_at ? 'Selesai' : item.rescheduled_to ? 'Dijadwalkan ulang' : `${item.estimated_duration} menit` }}</span>
          </button>
          <button v-if="priorities.length < 3" class="rounded-xl border border-dashed border-teal-400 p-4 text-sm text-teal-200" @click="open()">+ Pilih prioritas</button>
        </div>
      </section>
      <div class="grid gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
          <section class="panel space-y-3">
            <h2>Checklist · {{ date }}</h2>
            <p v-if="!items.length" class="text-sm text-slate-500">Belum ada tugas. Pilih tugas Action Plans atau buat dari goal.</p>
            <button v-for="item in items" :key="item.id" class="flex w-full items-center gap-3 rounded-xl border p-3 text-left dark:border-slate-700" :disabled="!canEdit(item)" @click="open(item)">
              <span class="text-lg text-teal-600">{{ item.completed_at ? '✓' : '□' }}</span>
              <span class="min-w-0 flex-1"><strong :class="{ 'line-through': item.completed_at }">{{ item.title }}</strong>
                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ item.task.goal?.title }} · {{ labels[item.priority] }} · {{ item.actual_duration ?? '–' }}/{{ item.estimated_duration }} menit</span>
                <span v-if="item.rescheduled_to" class="text-xs text-amber-600">Dipindah ke {{ item.rescheduled_to }}</span>
                <span v-else-if="!canEdit(item)" class="text-xs text-slate-500">Diarsipkan atau dibatalkan</span>
              </span>
              <span v-if="canEdit(item)" class="text-xs font-bold text-teal-700 dark:text-teal-300">Check-in</span>
            </button>
            <form class="space-y-2" @submit.prevent="daily.put(route('admin.growth.daily.notes'), { preserveScroll: true })">
              <label>Catatan harian<textarea v-model="daily.notes" rows="3" maxlength="5000" /></label>
              <button class="primary" :disabled="daily.processing">Simpan catatan</button>
              <span v-if="daily.recentlySuccessful" class="ml-2 text-xs">Tersimpan</span>
            </form>
          </section>
          <section class="panel">
            <div class="flex flex-wrap justify-between gap-2"><h2>Performa mingguan · {{ week.rate }}%</h2>
              <Link class="text-sm text-teal-700 dark:text-teal-300" :href="route('admin.growth.reviews.weekly', { date })">Weekly Review</Link></div>
            <div class="mt-4 grid grid-cols-7 gap-2">
              <button v-for="(day, idx) in week.days" :key="day.date" class="text-center text-xs" :title="`${day.date}: ${day.rate}%`" @click="chooseDate(day.date)">
                <span class="block">{{ day.completed }}/{{ day.planned }}</span>
                <span class="my-2 flex h-24 items-end rounded-lg bg-slate-100 dark:bg-slate-800"><span class="w-full rounded-lg bg-teal-500" :style="{ height: day.rate + '%' }"></span></span>
                {{ weekdays[idx] }}<span class="block text-slate-500">{{ day.date.slice(8) }}</span>
              </button>
            </div>
          </section>
        </div>
        <aside class="space-y-5">
          <form class="panel space-y-4" @submit.prevent="reminders.put(route('admin.growth.reminders.update'), { preserveScroll: true })">
            <h2>Jadwal pengingat</h2>
            <label>Zona waktu<input v-model="reminders.timezone" list="zones" required /></label>
            <datalist id="zones"><option v-for="zone in zones" :key="zone" :value="zone" /></datalist>
            <fieldset v-for="(schedule, type) in reminders.schedules" :key="type" class="space-y-2 border-t pt-3 dark:border-slate-700">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="flex items-center gap-2"><input v-model="schedule.enabled" type="checkbox" />{{ types[type][0] }}</label>
                <input v-model="schedule.time" type="time" :aria-label="types[type][0]" required />
              </div>
              <div class="flex flex-wrap gap-1">
                <label v-for="(day, index) in weekdays" :key="day" class="cursor-pointer rounded-lg p-1.5 text-xs" :class="schedule.days.includes(index+1) ? 'bg-teal-700 text-white' : 'bg-slate-100 dark:bg-slate-800'">
                  <input v-model="schedule.days" type="checkbox" :value="index+1" class="sr-only" />{{ day }}
                </label>
              </div>
            </fieldset>
            <p class="text-xs text-slate-500">Aktifkan notifikasi browser lewat ikon lonceng. Jadwal mengikuti zona waktu di atas.</p>
            <p v-for="error in reminders.errors" :key="error" role="alert" class="text-xs text-rose-600">{{ error }}</p>
            <button class="primary" :disabled="reminders.processing">Simpan jadwal</button>
            <span v-if="reminders.recentlySuccessful" class="ml-2 text-xs">Tersimpan</span>
          </form>
          <section class="panel space-y-3"><h2>Tenggat terdekat</h2>
            <p v-if="!deadlines.length" class="text-sm text-slate-500">Belum ada tenggat.</p>
            <p v-for="goal in deadlines" :key="goal.id" class="text-sm">{{ goal.title }} <span class="block text-xs text-slate-500">{{ goal.due_date }}</span></p>
          </section>
        </aside>
      </div>
    </div>
    <Modal :show="visible" @close="visible = false">
      <form class="daily space-y-3 p-5 dark:bg-slate-900 dark:text-white" @submit.prevent="save">
        <div class="flex justify-between"><h2>{{ selected ? 'Edit tugas & Check-in' : 'Tambah tugas' }}</h2><button type="button" aria-label="Tutup" @click="visible = false"><X /></button></div>
        <template v-if="selected">
          <label>Judul tugas<input v-model.trim="check.title" maxlength="255" required /></label>
          <div><span class="text-sm font-semibold">Goal / aksi Mandala</span>
            <SearchableSelect v-model="check.goal_id" label="Goal / aksi Mandala" :options="goalOptions" placeholder="Tanpa goal" :required="check.mit" :disabled="!!selected.task.milestone_id" />
          </div>
        </template>
        <template v-if="!selected">
          <div><span class="text-sm font-semibold">Action Plans</span>
            <SearchableSelect v-model="add.task_id" label="Action Plans" placeholder="Buat tugas dari goal" :options="tasks.map(t => ({ id: t.id, label: t.title }))" @change="selectTask" />
          </div>
          <template v-if="!add.task_id">
            <div><span class="text-sm font-semibold">Goal / aksi Mandala</span>
              <SearchableSelect v-model="add.goal_id" label="Goal / aksi Mandala" placeholder="Pilih goal" :options="goalOptions" required />
            </div>
            <label>Tugas<input v-model="add.title" maxlength="255" required /></label>
          </template>
        </template>
        <div class="grid grid-cols-2 gap-3">
          <label>Prioritas<select v-model="form.priority"><option v-for="(label, key) in labels" :key="key" :value="key">{{ label }}</option></select></label>
          <label>Estimasi (menit)<input v-model.number="form.estimated_duration" type="number" min="1" max="1440" required /></label>
        </div>
        <label class="flex gap-2"><input v-model="form.mit" type="checkbox" :disabled="!form.mit && priorities.length >= 3" />Prioritas utama (MIT)</label>
        <template v-if="selected">
          <label class="flex gap-2"><input v-model="check.completed" type="checkbox" @change="check.reschedule = ''" />Selesai</label>
          <label>Durasi aktual (menit)<input v-model.number="check.actual_duration" type="number" min="0" max="1440" /></label>
          <label>Catatan progres<textarea v-model="check.notes" rows="2" maxlength="2000" /></label>
          <label>Hambatan<textarea v-model="check.obstacles" rows="2" maxlength="2000" /></label>
          <label v-if="!check.completed && !selected.completed_at">Jadwal ulang ke<input v-model="check.reschedule" type="date" /></label>
        </template>
        <p v-for="error in form.errors" :key="error" role="alert" class="text-xs text-rose-600">{{ error }}</p>
        <button class="primary" :disabled="form.processing">Simpan</button>
      </form>
    </Modal>
  </AdminLayout>
</template>

<style scoped>
.daily { overflow-wrap: anywhere; }
.daily h2 { font-weight: 800; }
.panel { min-width: 0; padding: 1.25rem; border-radius: 1rem; border: 1px solid #e2e8f0; background: white; }
.dark .panel { background: #0f172a; border-color: #334155; }
.daily label { font-size: .82rem; font-weight: 600; }
.daily :is(input:not([type=checkbox]),textarea,select) { border-radius: .65rem; border-color: #cbd5e1; font-size: .875rem; max-width: 100%; }
.daily label :is(input:not([type=checkbox]),textarea,select) { display: block; width: 100%; margin-top: .25rem; }
.dark .daily :is(input,textarea,select) { background: #1e293b; border-color: #475569; color-scheme: dark; }
.primary { display: inline-flex; align-items: center; gap: .4rem; padding: .65rem 1rem; background: #006557; color: white; border-radius: .75rem; font-size: .85rem; font-weight: 700; }
</style>