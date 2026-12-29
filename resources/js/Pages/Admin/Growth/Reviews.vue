<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { CalendarCheck, Plus, Trash2, X } from '@lucide/vue';

const props = defineProps({
  active_type: String,
  vision: Object,
  reviews: Array,
  weekly_summary: Object,
});

const showModal = ref(false);
const editing = ref(null);
const reviewType = ref(props.active_type || 'weekly');

const form = ref({
  vision_id: props.vision?.id || null,
  review_type: props.active_type || 'weekly',
  period_label: '',
  period_start: new Date().toISOString().slice(0, 10),
  period_end: new Date().toISOString().slice(0, 10),
  overall_rating: 8,
  summary: '',
  answers: {
    accomplished: '',
    learned: '',
    failed: '',
    obstacles: '',
    improve: '',
    next_priorities_text: '',
    // Monthly
    goals_achieved: '',
    goals_missed: '',
    financial_evaluation: '',
    english_improvement: '',
    career_development: '',
    business_development: '',
    next_month_strategy: '',
    // Quarterly
    strategic_evaluation: '',
    target_adjustments: '',
    goal_continuation: '',
    goal_cancellation: '',
    new_priorities: '',
  },
});

const switchTab = (type) => {
  reviewType.value = type;
  if (type === 'weekly') {
    router.get(route('admin.growth.reviews.weekly'));
  } else {
    router.get(route('admin.growth.reviews.monthly'), { tab: type });
  }
};

const defaults = JSON.parse(JSON.stringify(form.value));
const openCreate = (review = null) => {
  const week = props.weekly_summary;
  editing.value = review || (week && props.reviews.find(r => r.period_start === week.start));
  form.value = JSON.parse(JSON.stringify(defaults));
  form.value.review_type = reviewType.value;
  form.value.period_label = reviewType.value === 'weekly'
    ? `Minggu ${week.start} – ${week.end}`
    : (reviewType.value === 'monthly' ? new Date().toISOString().slice(0, 7) : 'Q' + Math.ceil((new Date().getMonth() + 1) / 3) + ' ' + new Date().getFullYear());
  if (week) {
    form.value.period_start = week.start;
    form.value.period_end = week.end;
    form.value.answers.next_priorities_text = week.next_priorities.join('\n');
  }
  if (editing.value) {
    const r = editing.value;
    Object.assign(form.value, { period_label: r.period_label, period_start: r.period_start, period_end: r.period_end,
      overall_rating: r.overall_rating, summary: r.summary });
    Object.assign(form.value.answers, r.answers);
    form.value.answers.next_priorities_text = (r.answers?.next_priorities || []).join('\n');
  }
  showModal.value = true;
};

const submitReview = () => {
  const answers = { ...form.value.answers };
  if (form.value.review_type === 'weekly') {
    answers.next_priorities = (answers.next_priorities_text || '')
      .split('\n')
      .map((s) => s.trim())
      .filter(Boolean)
      .slice(0, 3);
  }
  const submit = editing.value ? router.put.bind(router) : router.post.bind(router);
  const url = editing.value ? route('admin.growth.reviews.update', editing.value.id) : route('admin.growth.reviews.store');
  submit(url, {
    vision_id: form.value.vision_id,
    review_type: form.value.review_type,
    period_label: form.value.period_label,
    period_start: form.value.period_start,
    period_end: form.value.period_end,
    overall_rating: form.value.overall_rating,
    summary: form.value.summary,
    answers,
  }, {
    onSuccess: () => { showModal.value = false; },
  });
};

const deleteReview = (r) => {
  if (confirm(`Hapus review "${r.period_label}"?`)) {
    router.delete(route('admin.growth.reviews.destroy', r.id), { preserveScroll: true });
  }
};
</script>

<template>
  <Head title="Review System — Personal Growth OS" />

  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <CalendarCheck class="w-5 h-5 text-teal-600 dark:text-[#04D2C5]" />
            <span>Structured Review System</span>
          </h1>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
            Evaluasi berkala mingguan, bulanan, dan kuartalan dengan arsip historis.
          </p>
        </div>

        <button @click="openCreate()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">
          <Plus class="w-4 h-4" />
          <span>Buat {{ reviewType }} Review</span>
        </button>
      </div>

      <!-- Tabs -->
      <div class="flex items-center gap-2">
        <button
          v-for="t in ['weekly', 'monthly', 'quarterly']"
          :key="t"
          @click="switchTab(t)"
          class="px-4 py-2 rounded-xl text-xs font-bold capitalize transition"
          :class="active_type === t ? 'bg-[#01232B] text-[#00F1DE]' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300'"
        >
          {{ t }} Review
        </button>
      </div>

      <section v-if="weekly_summary" class="rounded-2xl border bg-white p-5 dark:border-slate-700 dark:bg-slate-900 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 class="font-bold">{{ weekly_summary.start }} – {{ weekly_summary.end }}</h2>
          <input type="date" aria-label="Pilih minggu" :value="weekly_summary.start" class="rounded-lg text-sm dark:bg-slate-800" @change="router.get(route('admin.growth.reviews.weekly'), { date: $event.target.value })" />
        </div>
        <div class="grid grid-cols-2 gap-3 text-sm md:grid-cols-4">
          <p>Selesai <strong class="block text-xl">{{ weekly_summary.completed }}/{{ weekly_summary.planned }}</strong></p>
          <p>Terlewat <strong class="block text-xl">{{ weekly_summary.missed }}</strong></p>
          <p>English <strong class="block text-xl">{{ weekly_summary.english_minutes }} menit</strong></p>
          <p>Konsistensi <strong class="block text-xl">{{ weekly_summary.rate }}%</strong></p>
        </div>
        <p v-for="change in weekly_summary.changes" :key="change" class="text-sm">{{ change }}</p>
        <p class="text-sm">Prioritas berikutnya: {{ weekly_summary.next_priorities.join(', ') || 'Belum ada' }}</p>
      </section>
      <!-- Historical Reviews -->
      <div class="space-y-4">
        <div
          v-for="r in reviews.filter((x) => x.review_type === active_type)"
          :key="r.id"
          class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800 space-y-3"
        >
          <div class="flex items-start justify-between gap-3">
            <div>
              <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-teal-50 dark:bg-teal-950 text-teal-700 dark:text-[#04D2C5]">
                {{ r.review_type }} &bull; Rating {{ r.overall_rating || '-' }}/10
              </span>
              <h3 class="text-base font-bold text-slate-900 dark:text-white mt-2">{{ r.period_label }}</h3>
              <p class="text-xs text-slate-500">{{ r.period_start }} s/d {{ r.period_end }}</p>
            </div>
            <button class="text-sm text-teal-700 dark:text-teal-300" @click="openCreate(r)">Edit</button>
            <button @click="deleteReview(r)" class="p-1.5 text-slate-400 hover:text-rose-600"><Trash2 class="w-4 h-4" /></button>
          </div>

          <p v-if="r.summary" class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ r.summary }}</p>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 text-xs">
            <template v-for="(val, key) in (r.answers || {})" :key="key">
              <div v-if="key === 'execution' && val" class="text-sm">{{ val.completed }}/{{ val.planned }} selesai · {{ val.missed }} terlewat · {{ val.rate }}% · English {{ val.english_minutes }} menit
                <p v-for="change in val.changes" :key="change">{{ change }}</p>
              </div>
              <div v-else-if="val && (!Array.isArray(val) || val.length) && key !== 'next_priorities_text'" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                <p class="font-bold uppercase text-[10px] text-teal-700 dark:text-[#04D2C5] mb-1">{{ String(key).replaceAll('_', ' ') }}</p>
                <ul v-if="Array.isArray(val)" class="list-disc pl-4 space-y-0.5 text-slate-700 dark:text-slate-300">
                  <li v-for="(item, idx) in val" :key="idx">{{ item }}</li>
                </ul>
                <p v-else class="text-slate-700 dark:text-slate-300 whitespace-pre-line">{{ val }}</p>
              </div>
            </template>
          </div>
        </div>

        <div v-if="!reviews.filter((x) => x.review_type === active_type).length" class="bg-white dark:bg-slate-900 rounded-2xl p-10 text-center border border-slate-200 dark:border-slate-800 text-sm text-slate-500">
          Belum ada riwayat {{ active_type }} review.
        </div>
      </div>

      <!-- Create Review Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4" @click.self="showModal = false">
        <form @submit.prevent="submitReview" class="w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-2xl p-6 shadow-xl border border-slate-200 dark:border-slate-800 space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-base font-bold capitalize">{{ editing ? 'Edit' : 'Buat' }} {{ form.review_type }} Review</h3>
            <button type="button" @click="showModal = false"><X class="w-4 h-4" /></button>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="col-span-2 sm:col-span-1">
              <label class="block text-xs font-semibold mb-1">Label Periode</label>
              <input v-model="form.period_label" type="text" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Mulai</label>
              <input v-model="form.period_start" :readonly="form.review_type === 'weekly'" type="date" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Selesai</label>
              <input v-model="form.period_end" :readonly="form.review_type === 'weekly'" type="date" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Rating (1-10)</label>
              <input v-model.number="form.overall_rating" type="number" min="1" max="10" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs" />
            </div>
          </div>

          <template v-if="form.review_type === 'weekly'">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div><label class="block text-xs font-semibold mb-1">What did I accomplish?</label><textarea v-model="form.answers.accomplished" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">What did I learn?</label><textarea v-model="form.answers.learned" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">What did I fail?</label><textarea v-model="form.answers.failed" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">What obstacles did I face?</label><textarea v-model="form.answers.obstacles" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">What should I improve?</label><textarea v-model="form.answers.improve" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">Top 3 priorities for next week (per baris)</label><textarea v-model="form.answers.next_priorities_text" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
            </div>
          </template>

          <template v-else-if="form.review_type === 'monthly'">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div><label class="block text-xs font-semibold mb-1">Goals achieved</label><textarea v-model="form.answers.goals_achieved" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">Goals missed</label><textarea v-model="form.answers.goals_missed" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">Financial evaluation</label><textarea v-model="form.answers.financial_evaluation" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">English improvement</label><textarea v-model="form.answers.english_improvement" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">Career development</label><textarea v-model="form.answers.career_development" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">Business development</label><textarea v-model="form.answers.business_development" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div class="sm:col-span-2"><label class="block text-xs font-semibold mb-1">Next month's strategy</label><textarea v-model="form.answers.next_month_strategy" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
            </div>
          </template>

          <template v-else>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div><label class="block text-xs font-semibold mb-1">Strategic evaluation</label><textarea v-model="form.answers.strategic_evaluation" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">Target adjustments</label><textarea v-model="form.answers.target_adjustments" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">Goal continuation</label><textarea v-model="form.answers.goal_continuation" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div><label class="block text-xs font-semibold mb-1">Goal cancellation</label><textarea v-model="form.answers.goal_cancellation" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
              <div class="sm:col-span-2"><label class="block text-xs font-semibold mb-1">New priorities</label><textarea v-model="form.answers.new_priorities" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea></div>
            </div>
          </template>

          <div>
            <label class="block text-xs font-semibold mb-1">Ringkasan Evaluasi</label>
            <textarea v-model="form.summary" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 dark:bg-slate-800 text-xs"></textarea>
          </div>

          <div class="flex justify-end gap-2">
            <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl text-xs">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#01232B] text-[#00F1DE] text-xs font-bold">Simpan Review</button>
          </div>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>
