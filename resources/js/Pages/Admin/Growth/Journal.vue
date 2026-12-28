<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { BookOpen, Plus, Lock, Edit3, Trash2, X } from '@lucide/vue';

const props = defineProps({
  entries: Array,
  goals: Array,
  filters: Object,
});

const showModal = ref(false);
const editingEntry = ref(null);

const filterForm = ref({
  search: props.filters?.search || '',
  entry_type: props.filters?.entry_type || '',
  date: props.filters?.date || '',
});

const form = useForm({
  related_goal_id: '',
  title: '',
  content: '',
  entry_type: 'daily',
  entry_date: new Date().toISOString().slice(0, 10),
  mood: 'focused',
  tagsText: '',
  is_private: true,
});

const applyFilters = () => {
  router.get(route('admin.growth.journal'), filterForm.value, { preserveState: true, preserveScroll: true });
};

const openCreate = () => {
  editingEntry.value = null;
  form.reset();
  form.entry_date = new Date().toISOString().slice(0, 10);
  form.is_private = true;
  showModal.value = true;
};

const openEdit = (e) => {
  editingEntry.value = e;
  form.related_goal_id = e.related_goal_id || '';
  form.title = e.title;
  form.content = e.content;
  form.entry_type = e.entry_type;
  form.entry_date = e.entry_date;
  form.mood = e.mood || '';
  form.tagsText = (e.tags || []).join(', ');
  form.is_private = e.is_private;
  showModal.value = true;
};

const submitEntry = () => {
  const payload = {
    related_goal_id: form.related_goal_id || null,
    title: form.title,
    content: form.content,
    entry_type: form.entry_type,
    entry_date: form.entry_date,
    mood: form.mood,
    tags: form.tagsText.split(',').map((s) => s.trim()).filter(Boolean),
    is_private: form.is_private,
  };

  if (editingEntry.value) {
    router.put(route('admin.growth.journal.update', editingEntry.value.id), payload, {
      onSuccess: () => { showModal.value = false; },
    });
  } else {
    router.post(route('admin.growth.journal.store'), payload, {
      onSuccess: () => { showModal.value = false; },
    });
  }
};

const deleteEntry = (e) => {
  if (confirm(`Hapus catatan "${e.title}"?`)) {
    router.delete(route('admin.growth.journal.destroy', e.id), { preserveScroll: true });
  }
};
</script>

<template>
  <Head title="Journal — Personal Growth OS" />

  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <BookOpen class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
            <span>Personal Journal</span>
          </h1>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            Catatan harian, refleksi, pelajaran penting, dan pencapaian.
          </p>
        </div>

        <button @click="openCreate" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">
          <Plus class="w-4 h-4" />
          <span>Tulis Jurnal</span>
        </button>
      </div>

      <!-- Filters -->
      <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-4 gap-3">
        <input v-model="filterForm.search" @keyup.enter="applyFilters" type="text" placeholder="Cari judul atau isi..." class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs" />
        <select v-model="filterForm.entry_type" @change="applyFilters" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
          <option value="">Semua Kategori</option>
          <option value="daily">Daily Journal</option>
          <option value="weekly_reflection">Weekly Reflection</option>
          <option value="monthly_reflection">Monthly Reflection</option>
          <option value="lessons_learned">Lessons Learned</option>
          <option value="achievement">Achievement</option>
          <option value="personal_notes">Personal Notes</option>
        </select>
        <input v-model="filterForm.date" @change="applyFilters" type="date" class="rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs" />
        <button @click="applyFilters" class="rounded-xl bg-teal-600 text-white text-xs font-bold py-2">Terapkan</button>
      </div>

      <!-- Entries -->
      <div class="space-y-4">
        <div v-for="e in entries" :key="e.id" class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800">
          <div class="flex items-start justify-between gap-3">
            <div>
              <div class="flex flex-wrap items-center gap-2 text-[11px]">
                <span class="px-2.5 py-0.5 rounded-full font-bold bg-teal-50 dark:bg-teal-950 text-teal-700 dark:text-[#04D2C5] uppercase">
                  {{ e.entry_type.replace('_', ' ') }}
                </span>
                <span class="text-slate-500">{{ e.entry_date }}</span>
                <span v-if="e.mood" class="text-slate-500">&bull; Mood: {{ e.mood }}</span>
                <span v-if="e.is_private" class="inline-flex items-center gap-1 text-slate-400"><Lock class="w-3 h-3" /> Private</span>
              </div>
              <h3 class="text-base font-bold text-slate-900 dark:text-white mt-2">{{ e.title }}</h3>
            </div>
            <div class="flex items-center gap-1">
              <button @click="openEdit(e)" class="p-1.5 text-slate-400 hover:text-teal-600"><Edit3 class="w-4 h-4" /></button>
              <button @click="deleteEntry(e)" class="p-1.5 text-slate-400 hover:text-rose-600"><Trash2 class="w-4 h-4" /></button>
            </div>
          </div>

          <p class="text-sm text-slate-700 dark:text-slate-300 mt-3 whitespace-pre-line leading-relaxed">{{ e.content }}</p>

          <div v-if="e.tags?.length || e.related_goal" class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-2">
            <span v-if="e.related_goal" class="text-[11px] font-semibold text-teal-700 dark:text-[#04D2C5]">
              Goal: {{ e.related_goal.title }}
            </span>
            <span v-for="tag in (e.tags || [])" :key="tag" class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[10px] text-slate-600 dark:text-slate-300">
              #{{ tag }}
            </span>
          </div>
        </div>
        <div v-if="!entries.length" class="bg-white dark:bg-slate-900 rounded-2xl p-10 text-center border border-slate-200 dark:border-slate-800 text-sm text-slate-500">
          Belum ada catatan jurnal.
        </div>
      </div>

      <!-- Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showModal = false">
        <form @submit.prevent="submitEntry" class="w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-bold">{{ editingEntry ? 'Edit Jurnal' : 'Tulis Jurnal Baru' }}</h3>
            <button type="button" @click="showModal = false"><X class="w-4 h-4" /></button>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Judul</label>
            <input v-model="form.title" type="text" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm" />
          </div>
          <div class="grid grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-semibold mb-1">Kategori</label>
              <select v-model="form.entry_type" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
                <option value="daily">Daily Journal</option>
                <option value="weekly_reflection">Weekly Reflection</option>
                <option value="monthly_reflection">Monthly Reflection</option>
                <option value="lessons_learned">Lessons Learned</option>
                <option value="achievement">Achievement</option>
                <option value="personal_notes">Personal Notes</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Tanggal</label>
              <input v-model="form.entry_date" type="date" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Mood</label>
              <input v-model="form.mood" type="text" placeholder="focused / grateful" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Isi Jurnal</label>
            <textarea v-model="form.content" rows="6" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-sm"></textarea>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold mb-1">Goal Terkait</label>
              <select v-model="form.related_goal_id" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs">
                <option value="">Tidak ada</option>
                <option v-for="g in goals" :key="g.id" :value="g.id">{{ g.title }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Tags (pisahkan koma)</label>
              <input v-model="form.tagsText" type="text" placeholder="career, english, focus" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs" />
            </div>
          </div>
          <label class="flex items-center gap-2 text-xs font-semibold">
            <input v-model="form.is_private" type="checkbox" class="rounded text-teal-600" />
            <span>Tandai sebagai Private Entry</span>
          </label>
          <div class="flex justify-end gap-2">
            <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">Simpan Jurnal</button>
          </div>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>
