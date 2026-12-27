<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';
import {
  CASE_STUDIES,
  EDUCATION_HISTORY,
  EXPERIENCES,
  LANGUAGES,
  PORTFOLIO_OWNER,
  SKILL_GROUPS,
} from '@/data/hasanPortfolioData';

const printResume = () => {
  window.print();
};
</script>

<template>
  <div class="min-h-screen bg-slate-100 py-8 px-4 print:bg-white print:p-0 text-slate-900">
    <Head title="Resume — Akhmad Hasan Arofid | Senior Full-Stack Engineer" />

    <!-- Screen Toolbar (hidden when printing to PDF) -->
    <div class="max-w-3xl mx-auto mb-4 flex items-center justify-between print:hidden">
      <Link
        href="/hasan-arofid"
        class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-[#01232B]"
      >
        <ArrowLeft class="w-4 h-4" />
        <span>Back to Portfolio</span>
      </Link>

      <button
        type="button"
        @click="printResume"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#01232B] text-white text-xs font-semibold hover:bg-[#023844] transition"
      >
        <Printer class="w-4 h-4 text-[#04D2C5]" />
        <span>Save as PDF / Print</span>
      </button>
    </div>

    <!-- ATS-Friendly Resume Sheet -->
    <article class="max-w-3xl mx-auto bg-white p-8 sm:p-12 shadow-sm print:shadow-none border border-slate-200 print:border-0 space-y-5">
      <header class="border-b border-slate-300 pb-4 space-y-1.5">
        <h1 class="text-2xl font-extrabold tracking-tight text-[#01232B]">
          {{ PORTFOLIO_OWNER.name.toUpperCase() }}
        </h1>
        <p class="text-sm font-semibold text-[#059669]">
          {{ PORTFOLIO_OWNER.title }} — {{ PORTFOLIO_OWNER.subHeadline }}
        </p>
        <p class="text-xs text-slate-600 flex flex-wrap gap-x-2.5 gap-y-1">
          <span>{{ PORTFOLIO_OWNER.location }} (Remote Worldwide)</span>
          <span>•</span>
          <span>{{ PORTFOLIO_OWNER.email }}</span>
          <span>•</span>
          <span>github.com/hasanarofid</span>
          <span>•</span>
          <span>linkedin.com/in/hasan-arofid</span>
        </p>
      </header>

      <section class="space-y-1.5">
        <h2 class="text-xs font-bold uppercase tracking-wider text-[#01232B] border-b border-slate-200 pb-1">
          Professional Summary
        </h2>
        <p class="text-xs leading-relaxed text-slate-700">
          Senior Full-Stack Engineer with 7+ years of software engineering experience designing, developing, and maintaining scalable web applications, RESTful APIs, mobile applications, and business-critical systems. Specialized in PHP (Laravel, Yii, CodeIgniter), Node.js, Vue.js, React, and React Native. Experienced in SaaS architecture, enterprise applications, real-time systems, IoT integrations, healthcare workflows, database optimization, and Linux production deployment.
        </p>
      </section>

      <section class="space-y-1.5">
        <h2 class="text-xs font-bold uppercase tracking-wider text-[#01232B] border-b border-slate-200 pb-1">
          Technical Expertise
        </h2>
        <div class="text-xs text-slate-700 space-y-1 leading-relaxed">
          <p v-for="group in SKILL_GROUPS" :key="group.title">
            <strong>{{ group.title }}:</strong> {{ group.items.join(', ') }}
          </p>
        </div>
      </section>

      <section class="space-y-3">
        <h2 class="text-xs font-bold uppercase tracking-wider text-[#01232B] border-b border-slate-200 pb-1">
          Experience
        </h2>

        <div v-for="exp in EXPERIENCES" :key="exp.period" class="space-y-1">
          <div class="flex justify-between text-xs font-bold text-slate-900">
            <span>{{ exp.role }} — {{ exp.company }}</span>
            <span class="font-normal text-slate-500">{{ exp.period }}</span>
          </div>
          <ul class="list-disc list-inside text-xs text-slate-700 space-y-0.5">
            <li v-for="item in exp.contributions" :key="item">{{ item }}</li>
          </ul>
        </div>
      </section>

      <section class="space-y-2">
        <h2 class="text-xs font-bold uppercase tracking-wider text-[#01232B] border-b border-slate-200 pb-1">
          Selected Projects
        </h2>
        <ul class="list-disc list-inside text-xs text-slate-700 space-y-1">
          <li v-for="proj in CASE_STUDIES" :key="proj.slug">
            <strong>{{ proj.title }}</strong> ({{ proj.stack.slice(0, 4).join(', ') }}): {{ proj.tagline }}
          </li>
        </ul>
      </section>

      <section class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
        <div class="space-y-1">
          <h2 class="text-xs font-bold uppercase tracking-wider text-[#01232B] border-b border-slate-200 pb-1">
            Education
          </h2>
          <div v-for="edu in EDUCATION_HISTORY" :key="edu.degree" class="text-xs text-slate-700">
            <p class="font-bold text-slate-900">{{ edu.degree }}</p>
            <p>{{ edu.institution }} ({{ edu.period }})</p>
          </div>
        </div>

        <div class="space-y-1">
          <h2 class="text-xs font-bold uppercase tracking-wider text-[#01232B] border-b border-slate-200 pb-1">
            Languages
          </h2>
          <ul class="text-xs text-slate-700 space-y-0.5">
            <li v-for="lang in LANGUAGES" :key="lang.name">
              <strong>{{ lang.name }}:</strong> {{ lang.level }}
            </li>
          </ul>
        </div>
      </section>
    </article>
  </div>
</template>
