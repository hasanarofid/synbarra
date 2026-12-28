<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Sliders, Plus, CheckCircle2, X } from '@lucide/vue';

const props = defineProps({
  visions: Array,
});

const showCreateModal = ref(false);

const createForm = useForm({
  year: 2028,
  title: '',
  subtitle: '',
  description: '',
  is_active: false,
});

const editForm = useForm({
  id: null,
  title: '',
  subtitle: '',
  description: '',
  is_active: true,
  notes: '',
});

const showEditModal = ref(false);

const submitCreate = () => {
  createForm.post(route('admin.growth.visions.store'), {
    onSuccess: () => {
      createForm.reset('title', 'subtitle', 'description');
      showCreateModal.value = false;
    },
  });
};

const openEdit = (v) => {
  editForm.id = v.id;
  editForm.title = v.title;
  editForm.subtitle = v.subtitle || '';
  editForm.description = v.description || '';
  editForm.is_active = v.is_active;
  editForm.notes = v.notes || '';
  showEditModal.value = true;
};

const submitEdit = () => {
  editForm.put(route('admin.growth.visions.update', editForm.id), {
    onSuccess: () => { showEditModal.value = false; },
  });
};
</script>

<template>
  <Head title="Growth OS Settings — Personal Growth OS" />

  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <Sliders class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
            <span>Annual Visions &amp; System Settings</span>
          </h1>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            Kelola perencanaan multi-tahun (2027, 2028, dst.) tanpa perubahan struktur database.
          </p>
        </div>

        <button @click="showCreateModal = true" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">
          <Plus class="w-4 h-4" />
          <span>Tambah Tahun Visi</span>
        </button>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div v-for="v in visions" :key="v.id" class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 space-y-3">
          <div class="flex items-center justify-between">
            <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-[#01232B] text-[#00F1DE]">
              Tahun {{ v.year }}
            </span>
            <span v-if="v.is_active" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600">
              <CheckCircle2 class="w-4 h-4" /> Active Vision
            </span>
          </div>
          <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ v.title }}</h2>
          <p v-if="v.description" class="text-xs text-slate-600 dark:text-slate-300">{{ v.description }}</p>
          <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs text-slate-500">
            <span>{{ v.mandala_areas_count }} Mandala Areas &bull; {{ v.goals_count }} Goals</span>
            <button @click="openEdit(v)" class="font-bold text-teal-700 dark:text-[#04D2C5] hover:underline">Edit Visi</button>
          </div>
        </div>
      </div>

      <!-- Create Vision Modal -->
      <div v-if="showCreateModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showCreateModal = false">
        <form @submit.prevent="submitCreate" class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-bold">Tambah Annual Vision</h3>
            <button type="button" @click="showCreateModal = false"><X class="w-4 h-4" /></button>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Tahun</label>
            <input v-model.number="createForm.year" type="number" min="2025" max="2050" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Visi Utama</label>
            <input v-model="createForm.title" type="text" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Deskripsi</label>
            <textarea v-model="createForm.description" rows="3" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm"></textarea>
          </div>
          <label class="flex items-center gap-2 text-xs font-semibold">
            <input v-model="createForm.is_active" type="checkbox" class="rounded text-teal-600" />
            <span>Jadikan Vision Aktif</span>
          </label>
          <div class="flex justify-end gap-2">
            <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-xl text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">Simpan</button>
          </div>
        </form>
      </div>

      <!-- Edit Vision Modal -->
      <div v-if="showEditModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showEditModal = false">
        <form @submit.prevent="submitEdit" class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-bold">Edit Vision</h3>
            <button type="button" @click="showEditModal = false"><X class="w-4 h-4" /></button>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Visi Utama</label>
            <input v-model="editForm.title" type="text" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Deskripsi</label>
            <textarea v-model="editForm.description" rows="3" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm"></textarea>
          </div>
          <label class="flex items-center gap-2 text-xs font-semibold">
            <input v-model="editForm.is_active" type="checkbox" class="rounded text-teal-600" />
            <span>Vision Aktif</span>
          </label>
          <div class="flex justify-end gap-2">
            <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-xl text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">Update</button>
          </div>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>
