<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Laptop, MessageCircle, Building2, HeartPulse, Coins, Code2, Sprout, Users, Target, Plus, X, Check } from '@lucide/vue';

const props = defineProps({ vision: Object, years: Array, areas: Array, preview: Array, defaultTitle: String });
const icons = { Laptop, MessageCircle, Building2, HeartPulse, Coins, Code2, Sprout, Users, Target };
const year = computed(() => props.vision?.year ?? 2027);
const isPreview = computed(() => props.preview.length > 0);
const canApply = computed(() => year.value === 2027 && !props.areas.some(area => area.actions));
const slots = computed(() => {
  const cells = Array(8).fill(null);
  const extras = [];
  for (const area of isPreview.value ? props.preview : props.areas) {
    const index = area.position - 1;
    if (index >= 0 && index < 8 && !cells[index]) cells[index] = area;
    else extras.push(area);
  }
  return [...cells, ...extras];
});
const active = computed(() => props.areas.filter(area => area.status === 'active'));
const actions = computed(() => active.value.flatMap(area => area.actions || []).filter(Boolean));
const average = (items, count) => {
  if (!count) return 0;
  const value = items.reduce((sum, item) => sum + (item?.progress || 0), 0) / count;
  return value === 100 ? 100 : Math.min(99.9, Math.round(value * 10) / 10);
};
const areaProgress = area => average(area.actions || [], 8);
const overall = computed(() => average(actions.value, 8 * active.value.length));
const completed = computed(() => actions.value.filter(item => item.progress === 100).length);
const template = useForm({});
const selected = ref(null);
const dialog = ref('');
let refreshTimer;
onMounted(() => {
  refreshTimer = setInterval(() => {
    if (!document.hidden && !dialog.value && year.value === 2027 && !template.processing) {
      router.reload({ only: ['areas'], preserveScroll: true });
    }
  }, 30000);
});
onUnmounted(() => clearInterval(refreshTimer));
const actionIndex = ref(0);
const actionForm = useForm({ title: '', progress: 0, note: '' });
const areaForm = useForm({ vision_id: '', name: '', position: 1, priority: 1, color: '#C6F1B9', annual_target: '', description: '', status: 'active' });
const form = computed(() => dialog.value === 'action' ? actionForm : areaForm);

function textColor(color) {
  const [r, g, b] = [1, 3, 5].map(offset => parseInt(color.slice(offset, offset + 2), 16));
  return r * 0.299 + g * 0.587 + b * 0.114 < 140 ? '#fff' : '#052d28';
}

function applyTemplate() {
  if (props.areas.length && !confirm('Ganti nama, warna, posisi dan target area lama dengan template 2027? Goal dan habit SaaS dipindahkan ke Synbarra. Riwayat progres tetap tersimpan.')) return;
  template.post(route('admin.growth.mandala.template'));
}

function editArea(area, position) {
  selected.value = area;
  areaForm.reset().clearErrors();
  areaForm.vision_id = props.vision.id;
  areaForm.position = position;
  if (area) {
    for (const key of Object.keys(areaForm.data())) areaForm[key] = area[key];
  }
  dialog.value = 'area';
}

function editAction(area, index) {
  selected.value = area;
  actionIndex.value = index;
  actionForm.reset().clearErrors();
  const action = area.actions?.[index];
  if (action) Object.assign(actionForm, { title: action.title, progress: action.progress, note: action.note });
  dialog.value = 'action';
}

function save() {
  const options = { preserveScroll: true, onSuccess: () => { dialog.value = ''; } };
  if (dialog.value === 'action') {
    actionForm.patch(route('admin.growth.mandala.actions.update', [selected.value.id, actionIndex.value]), options);
  } else if (selected.value) {
    areaForm.put(route('admin.growth.mandala.areas.update', selected.value.id), options);
  } else {
    areaForm.post(route('admin.growth.mandala.areas.store'), options);
  }
}

function deleteArea() {
  if (confirm(`Hapus area kosong “${selected.value.name}”?`)) {
    areaForm.delete(route('admin.growth.mandala.areas.destroy', selected.value.id), { preserveScroll: true, onSuccess: () => { dialog.value = ''; } });
  }
}
</script>

<template>
  <Head :title="`Mandala Chart ${year}`" />
  <AdminLayout>
    <section class="mandala space-y-4 text-slate-900 dark:text-slate-100">
      <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <p class="text-sm font-semibold">Personal &amp; Business</p>
          <h1 class="text-2xl font-extrabold text-teal-800 dark:text-teal-300 sm:text-3xl">Mandala Chart <span class="text-green-700 dark:text-lime-300">{{ year }}</span></h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <select aria-label="Tahun Mandala" class="rounded-xl border-slate-300 text-sm dark:bg-slate-800" :value="year" @change="router.get(route('admin.growth.mandala'), { year: $event.target.value })">
            <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
          </select>
          <button v-if="canApply" class="primary" :disabled="template.processing" @click="applyTemplate">Terapkan template 2027</button>
          <Link v-if="vision" class="text-sm font-semibold text-teal-700 dark:text-teal-300" :href="route('admin.growth.settings')">Edit visi</Link>
        </div>
      </header>
      <p class="text-sm text-slate-600 dark:text-slate-300">
        <template v-if="isPreview">Pratinjau. Terapkan template untuk menyimpan dan mengedit 64 aksi.</template>
        <template v-else>Klik aksi untuk mencatat progres. Klik nama area untuk melihat goal dan mengedit area.</template>
      </p>
      <p v-if="template.errors.template" role="alert" class="text-rose-600">{{ template.errors.template }}</p>
      <div class="board">
        <article class="vision">
          <h2 class="text-lg font-bold">Tujuan Utama {{ year }}</h2>
          <Target class="w-12 h-12" />
          <p class="text-xl font-bold leading-snug">{{ vision?.title || defaultTitle }}</p>
          <div v-if="!isPreview" class="text-sm font-semibold">
            {{ overall }}% progres aksi · {{ completed }}/{{ active.length * 8 }} selesai
            <progress class="mt-2 block w-full accent-lime-300" :value="overall" max="100" />
          </div>
        </article>
        <template v-for="(area, pos) in slots" :key="area?.id ? `area-${area.id}` : `slot-${pos}`">
          <article v-if="area" class="area" :class="{ inactive: area.status === 'inactive' }">
            <template v-for="i in 8" :key="i">
              <button v-if="i === 5" class="center" :style="{ backgroundColor: area.color, color: textColor(area.color) }" :disabled="isPreview" @click="editArea(area, pos + 1)">
                <component :is="icons[area.icon] || Target" class="w-8 h-8" />
                <h3>{{ area.name }}</h3>
                <span v-if="!isPreview" class="text-xs">{{ area.status === 'inactive' ? 'Nonaktif' : `${areaProgress(area)}%` }}</span>
              </button>
              <button class="action" :class="{ done: area.actions?.[i-1]?.progress === 100 }" :disabled="isPreview || area.status === 'inactive'" @click="editAction(area, i-1)">
                <span v-if="area.actions?.[i-1]">{{ area.actions[i-1].title }}</span>
                <span v-else class="flex flex-col items-center text-teal-700 dark:text-teal-300"><Plus class="w-4 h-4" />Tambah aksi</span>
                <strong v-if="!isPreview && area.actions?.[i-1]" class="flex items-center gap-1 text-xs text-teal-800 dark:text-teal-200">
                  <Check v-if="area.actions[i-1].progress === 100" class="w-4 h-4" />{{ area.actions[i-1].progress }}%
                </strong>
              </button>
            </template>
          </article>
          <button v-else class="min-h-32 rounded-xl border-2 border-dashed border-teal-500 text-sm font-bold text-teal-700 dark:text-teal-300" @click="editArea(null, pos + 1)">+ Tambah area {{ pos + 1 }}</button>
        </template>
      </div>
    </section>
    <Modal :show="!!dialog" :closeable="!form.processing" @close="dialog = ''">
      <form class="editor space-y-4 p-5 text-slate-900 dark:bg-slate-900 dark:text-slate-100" @submit.prevent="save">
        <div class="flex items-center justify-between gap-2">
          <h2 class="font-bold">{{ dialog === 'action' ? selected.name : selected ? 'Edit area' : 'Tambah area' }}</h2>
          <button type="button" aria-label="Tutup" :disabled="form.processing" @click="dialog = ''"><X /></button>
        </div>
        <template v-if="dialog === 'action'">
          <label>Aksi<input v-model="actionForm.title" maxlength="160" required /></label>
          <label>Progres (%)<input v-model.number="actionForm.progress" type="number" min="0" max="100" step="0.01" required /></label>
          <button type="button" class="text-sm font-bold text-teal-700 dark:text-teal-300" @click="actionForm.progress = 100">Tandai selesai</button>
          <label>Catatan terbaru<textarea v-model="actionForm.note" maxlength="1000" rows="3" /></label>
        </template>
        <template v-else>
          <label>Nama area<input v-model="areaForm.name" maxlength="120" required /></label>
          <div class="grid grid-cols-3 gap-2">
            <label>Posisi<input v-model.number="areaForm.position" type="number" min="1" max="8" required /></label>
            <label>Prioritas<input v-model.number="areaForm.priority" type="number" min="1" max="5" required /></label>
            <label>Warna<input v-model="areaForm.color" type="color" class="h-10" /></label>
          </div>
          <label>Target tahunan<textarea v-model="areaForm.annual_target" rows="2" /></label>
          <label>Deskripsi<textarea v-model="areaForm.description" rows="2" /></label>
          <template v-if="selected">
            <label>Status<select v-model="areaForm.status"><option value="active">Aktif</option><option value="inactive">Nonaktif</option></select></label>
            <div class="space-y-2 border-t pt-3 text-sm">
              <Link class="font-bold text-teal-700 dark:text-teal-300" :href="route('admin.growth.goals', { year, area_id: selected.id })">Goals &amp; Targets · {{ selected.current_progress }}% (rata-rata goal)</Link>
              <p v-for="goal in selected.goals" :key="goal.id">{{ goal.title }} · {{ goal.progress_percentage }}%</p>
              <p v-if="!selected.goals.length">Belum ada goal.</p>
            </div>
          </template>
        </template>
        <p v-for="error in form.errors" :key="error" role="alert" class="text-sm text-rose-600">{{ error }}</p>
        <div class="flex justify-between gap-2">
          <button v-if="dialog === 'area' && selected && !selected.actions && !selected.goals.length" type="button" class="text-sm text-rose-600" :disabled="form.processing" @click="deleteArea">Hapus area</button>
          <button class="primary ml-auto" :disabled="form.processing">Simpan</button>
        </div>
      </form>
    </Modal>
  </AdminLayout>
</template>

<style scoped>
.mandala { container-type: inline-size; }
.board { display: grid; grid-template-columns: minmax(0, 1fr); gap: 5px; }
.vision, .area { border-radius: 14px; overflow: hidden; overflow-wrap: anywhere; }
.vision { display: flex; flex-direction: column; justify-content: center; align-items: center; gap: 14px; padding: 24px; text-align: center; background: linear-gradient(155deg, #005044, #006557); color: white; }
.area { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); grid-template-rows: repeat(3, 1fr); gap: 1px; background: #bcdcd3; border: 2px solid #16816b; }
.area button { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5px; padding: 9px 4px; min-height: 90px; line-height: 1.35; font-size: 12px; }
.action { background: #f0faf5; }
.action.done { background: #d2f6cb; }
.area .center { font-size: 14px; font-weight: 800; color: #052d28; }
.area button:enabled:hover, .area button:focus-visible { box-shadow: inset 0 0 0 3px #0d9488; }
.inactive { opacity: .65; }
.primary { padding: 10px 16px; background: #006557; color: white; border-radius: 12px; font-size: 14px; font-weight: 700; }
.editor label { display: block; font-size: 14px; font-weight: 600; }
.editor :is(input, select, textarea) { display: block; margin-top: 4px; width: 100%; border-radius: 10px; font-weight: 400; }
.dark .area { background: #335753; }
.dark .action { background: #102e31; }
.dark .action.done { background: #18533d; }
.dark .editor :is(input, select, textarea) { background: #1e293b; }
@container (min-width: 680px) {
  .board { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .vision { grid-column: 1 / -1; }
}
@container (min-width: 1020px) {
  .board { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .vision { grid-column: 2; grid-row: 2; }
  .area button { padding: 10px 7px; font-size: clamp(12px, .95cqw, 15px); }
  .area .center { font-size: clamp(14px, 1.2cqw, 19px); }
}
</style>