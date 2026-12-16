<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { BookOpen, CheckCircle2, FileText, Layers, Plus, Users, X } from '@lucide/vue';

const props = defineProps({
  tracks: Array,
  assessmentItems: Array,
  stats: Object,
});

const activeTab = ref('curriculum'); // curriculum | assessment
const showCreateModal = ref(false);

const form = useForm({
  track_id: props.tracks?.[0]?.id || '',
  title: '',
  difficulty: 'intermediate',
  lesson_type: 'business_chat',
  estimated_minutes: 6,
  situation_brief: '',
  client_prompt_text: '',
  key_phrases: '',
});

const submitLesson = () => {
  form.post(route('admin.english-coach.lessons.store'), {
    onSuccess: () => {
      showCreateModal.value = false;
      form.reset('title', 'situation_brief', 'client_prompt_text', 'key_phrases');
    },
  });
};

const toggleStatus = (lessonId) => {
  router.patch(route('admin.english-coach.lessons.toggle', lessonId), {}, { preserveScroll: true });
};
</script>

<template>
  <AdminLayout>
    <Head title="Synbarra Speak CMS - Admin" />

    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Synbarra Speak CMS</h1>
          <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Kelola 5 Learning Tracks, 12+ Lesson Business Chat, dan Bank Soal Placement Assessment.
          </p>
        </div>

        <button
          type="button"
          @click="showCreateModal = true"
          class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#01232B] text-white text-xs font-bold hover:bg-[#023844] transition"
        >
          <Plus class="w-4 h-4" />
          <span>Tambah Lesson</span>
        </button>
      </div>

      <!-- Summary Stats -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-white border border-slate-200 flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold text-slate-500">Total Learners</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ stats.learners_count }}</p>
          </div>
          <Users class="w-6 h-6 text-[#04D2C5]" />
        </div>
        <div class="p-4 rounded-2xl bg-white border border-slate-200 flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold text-slate-500">Assessment Selesai</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ stats.completed_assessments }}</p>
          </div>
          <CheckCircle2 class="w-6 h-6 text-emerald-600" />
        </div>
        <div class="p-4 rounded-2xl bg-white border border-slate-200 flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold text-slate-500">Learning Tracks</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ stats.tracks_count }}</p>
          </div>
          <Layers class="w-6 h-6 text-blue-600" />
        </div>
        <div class="p-4 rounded-2xl bg-white border border-slate-200 flex items-center justify-between">
          <div>
            <p class="text-xs font-semibold text-slate-500">Published Lessons</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ stats.published_lessons }}</p>
          </div>
          <BookOpen class="w-6 h-6 text-violet-600" />
        </div>
      </div>

      <!-- Tabs -->
      <div class="flex gap-2">
        <button
          type="button"
          @click="activeTab = 'curriculum'"
          :class="['px-4 py-2 rounded-xl text-xs font-bold transition', activeTab === 'curriculum' ? 'bg-[#01232B] text-white' : 'bg-white border border-slate-200 text-slate-600']"
        >
          Kurikulum (5 Tracks)
        </button>
        <button
          type="button"
          @click="activeTab = 'assessment'"
          :class="['px-4 py-2 rounded-xl text-xs font-bold transition', activeTab === 'assessment' ? 'bg-[#01232B] text-white' : 'bg-white border border-slate-200 text-slate-600']"
        >
          Bank Soal Placement ({{ assessmentItems.length }})
        </button>
      </div>

      <!-- Curriculum Tracks & Lessons -->
      <div v-if="activeTab === 'curriculum'" class="space-y-5">
        <div v-for="track in tracks" :key="track.id" class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
          <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div>
              <span class="text-[10px] font-bold uppercase tracking-wider text-[#04D2C5] bg-[#01232B] px-2 py-0.5 rounded-full">Track {{ track.code }}</span>
              <h2 class="text-base font-extrabold text-slate-900 mt-1">{{ track.title }}</h2>
              <p class="text-xs text-slate-500">{{ track.subtitle }}</p>
            </div>
            <span class="text-xs font-bold text-slate-600">{{ track.lessons.length }} Lesson</span>
          </div>

          <div class="divide-y divide-slate-100">
            <div v-for="lesson in track.lessons" :key="lesson.id" class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-slate-50/70">
              <div class="min-w-0">
                <p class="text-xs font-bold text-slate-900">
                  {{ lesson.lesson_number }}. {{ lesson.title }}
                </p>
                <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ lesson.client_prompt_text }}</p>
              </div>
              <div class="flex items-center gap-2 shrink-0">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 uppercase">{{ lesson.difficulty }}</span>
                <button
                  type="button"
                  @click="toggleStatus(lesson.id)"
                  :class="['px-2.5 py-1 rounded-full text-[10px] font-bold transition', lesson.status === 'published' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800']"
                >
                  {{ lesson.status }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Assessment Items -->
      <div v-if="activeTab === 'assessment'" class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100">
        <div v-for="item in assessmentItems" :key="item.id" class="p-5 space-y-1.5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-900">{{ item.title }}</span>
            <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-blue-50 text-blue-700">{{ item.module_type }}</span>
          </div>
          <p class="text-xs text-slate-600 italic">"{{ item.prompt_text }}"</p>
          <p class="text-[11px] text-slate-500">{{ item.question_text }}</p>
        </div>
      </div>
    </div>

    <!-- Create Lesson Modal -->
    <Teleport to="body">
      <div v-if="showCreateModal" class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-2xl">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-bold text-slate-900">Tambah Lesson Baru</h3>
            <button type="button" @click="showCreateModal = false" class="p-1 text-slate-400 hover:text-slate-700">
              <X class="w-5 h-5" />
            </button>
          </div>

          <form @submit.prevent="submitLesson" class="space-y-3 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Track</label>
              <select v-model="form.track_id" class="w-full rounded-xl border-slate-200">
                <option v-for="t in tracks" :key="t.id" :value="t.id">{{ t.code }} - {{ t.title }}</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Judul Lesson</label>
              <input v-model="form.title" type="text" required class="w-full rounded-xl border-slate-200" placeholder="Contoh: Negotiating Scope Changes" />
            </div>
            <div class="grid grid-cols-3 gap-2">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Difficulty</label>
                <select v-model="form.difficulty" class="w-full rounded-xl border-slate-200">
                  <option value="beginner">Beginner</option>
                  <option value="elementary">Elementary</option>
                  <option value="intermediate">Intermediate</option>
                  <option value="advanced">Advanced</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Tipe</label>
                <select v-model="form.lesson_type" class="w-full rounded-xl border-slate-200">
                  <option value="business_chat">Business Chat</option>
                  <option value="listening">Listening</option>
                  <option value="speaking">Speaking</option>
                  <option value="roleplay">Roleplay</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Menit</label>
                <input v-model.number="form.estimated_minutes" type="number" min="2" max="30" class="w-full rounded-xl border-slate-200" />
              </div>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Situation Brief</label>
              <textarea v-model="form.situation_brief" rows="2" required class="w-full rounded-xl border-slate-200"></textarea>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Pesan / Stimulus Client</label>
              <textarea v-model="form.client_prompt_text" rows="2" required class="w-full rounded-xl border-slate-200"></textarea>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Key Phrases (1 per baris)</label>
              <textarea v-model="form.key_phrases" rows="2" class="w-full rounded-xl border-slate-200"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
              <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-100">Batal</button>
              <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-xl bg-[#01232B] text-white font-bold">
                {{ form.processing ? 'Menyimpan...' : 'Simpan Lesson' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </AdminLayout>
</template>
