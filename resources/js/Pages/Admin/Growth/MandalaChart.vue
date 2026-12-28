<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Grid3x3, Plus, Edit3, Target, CheckCircle2, X, Trash2 } from '@lucide/vue';

const props = defineProps({
  vision: Object,
  areas: Array,
});

const selectedArea = ref(null);
const showAreaModal = ref(false);
const editingArea = ref(null);

const areaForm = useForm({
  vision_id: props.vision?.id || '',
  name: '',
  description: '',
  icon: 'Target',
  color: '#04D2C5',
  priority: 1,
  position: 1,
  annual_target: '',
  status: 'active',
});

// Build 3x3 Mandala grid: index 4 is center Vision, surrounding 8 slots are areas ordered by position
const gridCells = computed(() => {
  const sorted = [...(props.areas || [])].sort((a, b) => a.position - b.position);
  const cells = [];
  let areaIdx = 0;
  for (let i = 0; i < 9; i++) {
    if (i === 4) {
      cells.push({ type: 'vision', data: props.vision });
    } else {
      cells.push({ type: 'area', data: sorted[areaIdx] || null, slot: i < 4 ? i + 1 : i });
      areaIdx++;
    }
  }
  return cells;
});

const openCreateArea = (slot = null) => {
  editingArea.value = null;
  areaForm.reset();
  areaForm.vision_id = props.vision?.id || '';
  areaForm.position = slot || (props.areas?.length || 0) + 1;
  areaForm.status = 'active';
  showAreaModal.value = true;
};

const openEditArea = (area) => {
  editingArea.value = area;
  areaForm.vision_id = area.vision_id;
  areaForm.name = area.name;
  areaForm.description = area.description || '';
  areaForm.icon = area.icon || 'Target';
  areaForm.color = area.color || '#04D2C5';
  areaForm.priority = area.priority || 1;
  areaForm.position = area.position || 1;
  areaForm.annual_target = area.annual_target || '';
  areaForm.status = area.status || 'active';
  showAreaModal.value = true;
};

const submitArea = () => {
  if (editingArea.value) {
    areaForm.put(route('admin.growth.mandala.areas.update', editingArea.value.id), {
      onSuccess: () => { showAreaModal.value = false; },
    });
  } else {
    areaForm.post(route('admin.growth.mandala.areas.store'), {
      onSuccess: () => { showAreaModal.value = false; },
    });
  }
};

const deleteArea = (area) => {
  if (confirm(`Nonaktifkan / hapus area "${area.name}"?`)) {
    router.delete(route('admin.growth.mandala.areas.destroy', area.id), {
      onSuccess: () => { selectedArea.value = null; },
    });
  }
};
</script>

<template>
  <Head title="Mandala Chart — Personal Growth OS" />

  <AdminLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <Grid3x3 class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
            <span>Dynamic 3&times;3 Mandala Chart</span>
          </h1>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            Pusat: Visi Tahunan &bull; 8 Area di sekelilingnya terhubung langsung ke Goals &amp; Sub-goals.
          </p>
        </div>

        <button
          v-if="vision"
          @click="openCreateArea()"
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold hover:opacity-90 transition cursor-pointer"
        >
          <Plus class="w-4 h-4" />
          <span>Tambah Mandala Area</span>
        </button>
      </div>

      <!-- 3x3 Mandala Matrix -->
      <div v-if="vision" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <template v-for="(cell, idx) in gridCells" :key="idx">
          <!-- Center Vision Cell -->
          <div
            v-if="cell.type === 'vision'"
            class="rounded-2xl p-6 bg-[#01232B] text-white border-2 border-[#00F1DE] shadow-md flex flex-col justify-between min-h-[210px]"
          >
            <div>
              <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#00F1DE]/15 text-[#00F1DE] text-[10px] font-bold uppercase tracking-wider">
                Visi Utama {{ cell.data.year }}
              </span>
              <h2 class="text-base sm:text-lg font-extrabold mt-3 leading-snug">
                {{ cell.data.title }}
              </h2>
              <p v-if="cell.data.description" class="text-xs text-slate-300 mt-2 line-clamp-3">
                {{ cell.data.description }}
              </p>
            </div>
            <div class="pt-3 mt-3 border-t border-[#0A3B43] flex items-center justify-between text-xs">
              <span class="text-slate-300">{{ areas.length }} Area Aktif</span>
              <Link :href="route('admin.growth.settings')" class="text-[#00F1DE] font-semibold hover:underline">
                Edit Visi
              </Link>
            </div>
          </div>

          <!-- Surrounding Area Cell -->
          <div
            v-else-if="cell.data"
            @click="selectedArea = cell.data"
            class="rounded-2xl p-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-teal-500 transition cursor-pointer flex flex-col justify-between min-h-[210px] shadow-2xs"
            :class="{ 'opacity-60': cell.data.status === 'inactive' }"
          >
            <div>
              <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                  <span
                    class="w-3 h-3 rounded-full shrink-0"
                    :style="{ backgroundColor: cell.data.color || '#04D2C5' }"
                  ></span>
                  <h3 class="text-sm font-bold text-slate-900 dark:text-white truncate">
                    {{ cell.data.position }}. {{ cell.data.name }}
                  </h3>
                </div>
                <button
                  @click.stop="openEditArea(cell.data)"
                  class="p-1.5 rounded-lg text-slate-400 hover:text-teal-600 hover:bg-slate-100 dark:hover:bg-slate-800"
                  title="Edit Area"
                >
                  <Edit3 class="w-3.5 h-3.5" />
                </button>
              </div>

              <p class="text-xs text-slate-600 dark:text-slate-300 mt-2 line-clamp-2">
                {{ cell.data.annual_target || cell.data.description }}
              </p>

              <!-- Top 3 nested goals preview -->
              <div class="mt-3 space-y-1.5">
                <div
                  v-for="goal in (cell.data.goals || []).slice(0, 3)"
                  :key="goal.id"
                  class="flex items-center justify-between text-[11px] px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-slate-800/70"
                >
                  <span class="truncate text-slate-700 dark:text-slate-200">{{ goal.title }}</span>
                  <span class="font-bold text-teal-700 dark:text-[#00F1DE] ml-2 shrink-0">{{ Math.round(goal.progress_percentage) }}%</span>
                </div>
              </div>
            </div>

            <div class="mt-4 pt-2 border-t border-slate-100 dark:border-slate-800">
              <div class="flex items-center justify-between text-xs mb-1">
                <span class="text-slate-500 dark:text-slate-400">{{ (cell.data.goals || []).length }} Goals</span>
                <span class="font-extrabold text-teal-700 dark:text-[#00F1DE]">{{ Math.round(cell.data.current_progress) }}%</span>
              </div>
              <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                <div
                  class="h-full rounded-full"
                  :style="{ width: Math.min(100, cell.data.current_progress) + '%', backgroundColor: cell.data.color || '#04D2C5' }"
                ></div>
              </div>
            </div>
          </div>

          <!-- Empty Slot -->
          <div
            v-else
            @click="openCreateArea(cell.slot)"
            class="rounded-2xl p-5 border-2 border-dashed border-slate-200 dark:border-slate-800 hover:border-teal-500 transition cursor-pointer flex flex-col items-center justify-center min-h-[210px] text-slate-400"
          >
            <Plus class="w-6 h-6 mb-1" />
            <span class="text-xs font-semibold">Tambah Area #{{ cell.slot }}</span>
          </div>
        </template>
      </div>

      <!-- Area Detail Drawer / Modal -->
      <div
        v-if="selectedArea"
        class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex justify-end"
        @click.self="selectedArea = null"
      >
        <div class="w-full max-w-lg bg-white dark:bg-slate-900 h-full p-6 overflow-y-auto shadow-2xl border-l border-slate-200 dark:border-slate-800">
          <div class="flex items-start justify-between gap-3 pb-4 border-b border-slate-200 dark:border-slate-800">
            <div>
              <span class="text-[10px] font-bold uppercase tracking-wider text-teal-600 dark:text-[#04D2C5]">
                Mandala Area #{{ selectedArea.position }}
              </span>
              <h2 class="text-lg font-bold text-slate-900 dark:text-white mt-0.5">{{ selectedArea.name }}</h2>
              <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ selectedArea.annual_target }}</p>
            </div>
            <button @click="selectedArea = null" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">
              <X class="w-5 h-5" />
            </button>
          </div>

          <div class="py-4 space-y-4">
            <div class="flex items-center justify-between">
              <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
                <Target class="w-4 h-4 text-teal-600" />
                <span>Goals &amp; Sub-goals</span>
              </h3>
              <Link
                :href="route('admin.growth.goals', { area_id: selectedArea.id })"
                class="text-xs font-bold text-teal-700 dark:text-[#04D2C5] hover:underline"
              >
                Kelola di Goals &rarr;
              </Link>
            </div>

            <div v-if="selectedArea.goals?.length" class="space-y-3">
              <div
                v-for="goal in selectedArea.goals"
                :key="goal.id"
                class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50"
              >
                <div class="flex items-center justify-between gap-2">
                  <p class="text-sm font-bold text-slate-900 dark:text-white">{{ goal.title }}</p>
                  <span class="text-xs font-extrabold text-teal-700 dark:text-[#00F1DE]">{{ Math.round(goal.progress_percentage) }}%</span>
                </div>
                <p v-if="goal.target_value" class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                  Target: {{ goal.current_value }} / {{ goal.target_value }} {{ goal.unit }}
                </p>

                <!-- Nested Sub-goals -->
                <div v-if="goal.sub_goals?.length" class="mt-3 pl-3 border-l-2 border-teal-400 space-y-1.5">
                  <div v-for="sub in goal.sub_goals" :key="sub.id" class="flex items-center justify-between text-xs">
                    <span class="text-slate-700 dark:text-slate-300">{{ sub.title }}</span>
                    <span class="font-semibold text-teal-600">{{ Math.round(sub.progress_percentage) }}%</span>
                  </div>
                </div>

                <!-- Tasks preview -->
                <div v-if="goal.tasks?.length" class="mt-3 space-y-1">
                  <div v-for="t in goal.tasks.slice(0, 4)" :key="t.id" class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                    <CheckCircle2 class="w-3.5 h-3.5" :class="t.status === 'completed' ? 'text-emerald-500' : 'text-slate-300'" />
                    <span :class="{ 'line-through text-slate-400': t.status === 'completed' }">{{ t.title }}</span>
                  </div>
                </div>
              </div>
            </div>
            <p v-else class="text-xs text-slate-500 py-6 text-center">Belum ada goal di area ini.</p>

            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between">
              <button
                @click="openEditArea(selectedArea)"
                class="px-3 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200"
              >
                Edit Area
              </button>
              <button
                @click="deleteArea(selectedArea)"
                class="inline-flex items-center gap-1 px-3 py-2 rounded-lg bg-rose-50 text-rose-600 text-xs font-bold"
              >
                <Trash2 class="w-3.5 h-3.5" />
                <span>Hapus Area</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Create / Edit Area Modal -->
      <div
        v-if="showAreaModal"
        class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
        @click.self="showAreaModal = false"
      >
        <form @submit.prevent="submitArea" class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">
              {{ editingArea ? 'Edit Mandala Area' : 'Tambah Mandala Area' }}
            </h3>
            <button type="button" @click="showAreaModal = false" class="p-1 text-slate-400"><X class="w-4 h-4" /></button>
          </div>

          <div>
            <label class="block text-xs font-semibold mb-1">Nama Area</label>
            <input v-model="areaForm.name" type="text" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>

          <div class="grid grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-semibold mb-1">Posisi (1-8)</label>
              <input v-model.number="areaForm.position" type="number" min="1" max="16" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Prioritas</label>
              <input v-model.number="areaForm.priority" type="number" min="1" max="5" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Warna</label>
              <input v-model="areaForm.color" type="color" class="w-full h-9 rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800" />
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold mb-1">Target Tahunan</label>
            <textarea v-model="areaForm.annual_target" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm"></textarea>
          </div>

          <div>
            <label class="block text-xs font-semibold mb-1">Deskripsi</label>
            <textarea v-model="areaForm.description" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm"></textarea>
          </div>

          <div v-if="editingArea">
            <label class="block text-xs font-semibold mb-1">Status</label>
            <select v-model="areaForm.status" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" @click="showAreaModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600">Batal</button>
            <button type="submit" :disabled="areaForm.processing" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">
              {{ areaForm.processing ? 'Menyimpan...' : 'Simpan Area' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>
