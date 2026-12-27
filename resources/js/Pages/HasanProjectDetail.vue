<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
  ArrowLeft,
  CheckCircle2,
  ExternalLink,
  Github,
  Layers,
  ShieldAlert,
} from 'lucide-vue-next';
import { CASE_STUDIES, PORTFOLIO_OWNER } from '@/data/hasanPortfolioData';

const props = defineProps<{
  slug: string;
}>();

const project = computed(
  () => CASE_STUDIES.find((item) => item.slug === props.slug) ?? CASE_STUDIES[0]
);
</script>

<template>
  <div class="min-h-screen bg-[#F8FAFC] text-[#0F172A] antialiased">
    <Head>
      <title>{{ project.title }} — Case Study | Akhmad Hasan Arofid</title>
      <meta name="description" :content="project.tagline" />
      <link rel="canonical" :href="`https://synbarra.com/hasan-arofid/projects/${project.slug}`" />
    </Head>

    <header class="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-slate-200/80">
      <div class="w-[92%] md:w-[90%] max-w-[1140px] mx-auto h-16 flex items-center justify-between">
        <Link
          href="/hasan-arofid"
          class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-700 hover:text-[#01232B] transition"
        >
          <ArrowLeft class="w-4 h-4" />
          <span>Back to Portfolio</span>
        </Link>

        <div class="flex items-center gap-2">
          <a
            v-if="project.repoUrl"
            :href="project.repoUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:border-slate-400"
          >
            <Github class="w-3.5 h-3.5" />
            <span>GitHub</span>
          </a>
          <a
            v-if="project.liveUrl"
            :href="project.liveUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#01232B] text-white text-xs font-semibold hover:bg-[#023844]"
          >
            <span>Live Site</span>
            <ExternalLink class="w-3.5 h-3.5 text-[#04D2C5]" />
          </a>
        </div>
      </div>
    </header>

    <main class="w-[92%] md:w-[90%] max-w-[1140px] mx-auto py-12 sm:py-16 space-y-10">
      <!-- Case Study Header -->
      <section class="rounded-3xl bg-[#01232B] text-white p-7 sm:p-12 space-y-5">
        <div class="flex flex-wrap items-center gap-3">
          <span class="px-3 py-1 rounded-full bg-[#023844] border border-[#04D2C5]/40 text-[#04D2C5] font-mono text-xs font-bold uppercase">
            {{ project.categoryLabel }}
          </span>
          <span class="px-3 py-1 rounded-full bg-white/10 text-xs font-semibold text-slate-200">
            {{ project.status }}
          </span>
        </div>

        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
          {{ project.title }}
        </h1>
        <p class="text-base sm:text-lg text-slate-200 max-w-3xl leading-relaxed">
          {{ project.tagline }}
        </p>

        <div class="pt-2 text-xs sm:text-sm text-slate-300 flex flex-wrap gap-6">
          <div>
            <span class="text-slate-400">Role: </span>
            <span class="font-semibold text-white">{{ project.role }}</span>
          </div>
          <div>
            <span class="text-slate-400">Engineer: </span>
            <span class="font-semibold text-white">{{ PORTFOLIO_OWNER.name }}</span>
          </div>
        </div>
      </section>

      <!-- Overview & Business Problem -->
      <section class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 space-y-3">
          <h2 class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
            Overview
          </h2>
          <p class="text-sm sm:text-base text-slate-700 leading-relaxed">
            {{ project.overview }}
          </p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 space-y-3">
          <h2 class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
            Business Problem
          </h2>
          <p class="text-sm sm:text-base text-slate-700 leading-relaxed">
            {{ project.businessProblem }}
          </p>
        </div>
      </section>

      <!-- System Architecture & Technical Implementation -->
      <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 space-y-6">
        <div class="space-y-2">
          <h2 class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
            System Architecture
          </h2>
          <p class="text-sm sm:text-base text-slate-700 leading-relaxed">
            {{ project.systemArchitecture }}
          </p>
        </div>

        <div class="border-t border-slate-100 pt-6 space-y-3">
          <h2 class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
            Technical Implementation &amp; My Role
          </h2>
          <ul class="space-y-2.5 text-sm sm:text-base text-slate-700 leading-relaxed">
            <li
              v-for="item in project.technicalContributions"
              :key="item"
              class="flex items-start gap-2.5"
            >
              <CheckCircle2 class="w-4 h-4 text-[#059669] mt-1 shrink-0" />
              <span>{{ item }}</span>
            </li>
          </ul>
        </div>
      </section>

      <!-- Challenges & Solutions -->
      <section class="space-y-4">
        <h2 class="text-xl font-bold text-[#01232B]">Challenges &amp; Solutions</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div
            v-for="(pair, idx) in project.challengesAndSolutions"
            :key="idx"
            class="bg-white rounded-2xl border border-slate-200/80 p-6 space-y-3"
          >
            <div class="flex items-start gap-2 text-sm font-bold text-[#01232B]">
              <ShieldAlert class="w-4 h-4 text-amber-600 mt-0.5 shrink-0" />
              <span>{{ pair.challenge }}</span>
            </div>
            <div class="flex items-start gap-2 text-sm text-slate-600 leading-relaxed">
              <Layers class="w-4 h-4 text-[#059669] mt-0.5 shrink-0" />
              <span>{{ pair.solution }}</span>
            </div>
          </div>
        </div>
      </section>

      <!-- Technology Stack -->
      <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 space-y-4">
        <h2 class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
          Technology Stack
        </h2>
        <div class="flex flex-wrap gap-2">
          <span
            v-for="tech in project.stack"
            :key="tech"
            class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-800 font-mono text-xs sm:text-sm font-medium"
          >
            {{ tech }}
          </span>
        </div>
      </section>
    </main>
  </div>
</template>
