<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
  ArrowRight,
  ArrowUpRight,
  BookOpen,
  Check,
  Code2,
  Copy,
  Database,
  Download,
  ExternalLink,
  Github,
  Globe,
  GraduationCap,
  Layers,
  Linkedin,
  Mail,
  MapPin,
  Menu,
  Server,
  Smartphone,
  Terminal,
  X,
} from 'lucide-vue-next';
import {
  CASE_STUDIES,
  EDUCATION_HISTORY,
  ENGINEERING_PRINCIPLES,
  EXPERIENCES,
  LANGUAGES,
  PORTFOLIO_OWNER,
  SKILL_GROUPS,
} from '@/data/hasanPortfolioData';

const copied = ref(false);
const mobileMenuOpen = ref(false);
const activeFilter = ref<'all' | 'saas' | 'mobile' | 'enterprise'>('all');

const iconMap = {
  Server,
  Smartphone,
  Database,
  Code2,
};

const filteredProjects = computed(() => {
  if (activeFilter.value === 'all') return CASE_STUDIES;
  return CASE_STUDIES.filter((p) => p.category === activeFilter.value);
});

const copyEmail = async () => {
  try {
    await navigator.clipboard.writeText(PORTFOLIO_OWNER.email);
    copied.value = true;
    setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch {
    window.location.href = `mailto:${PORTFOLIO_OWNER.email}`;
  }
};
</script>

<template>
  <div class="min-h-screen bg-[#F8FAFC] text-[#0F172A] antialiased overflow-x-hidden selection:bg-[#04D2C5]/25 selection:text-[#01232B]">
    <Head>
      <title>Akhmad Hasan Arofid | Senior Full-Stack Engineer</title>
      <meta
        name="description"
        content="Senior Full-Stack Engineer specializing in Laravel, Vue.js, Node.js, React Native, SaaS development, enterprise applications, and scalable software architecture."
      />
      <link rel="canonical" href="https://synbarra.com/hasan-arofid" />
      <meta property="og:title" content="Akhmad Hasan Arofid | Senior Full-Stack Engineer" />
      <meta
        property="og:description"
        content="Senior Full-Stack Engineer specializing in Laravel, Vue.js, Node.js, React Native, SaaS development, enterprise applications, and scalable software architecture."
      />
      <meta property="og:url" content="https://synbarra.com/hasan-arofid" />
      <meta property="og:type" content="profile" />
      <meta name="twitter:card" content="summary_large_image" />
      <meta name="twitter:title" content="Akhmad Hasan Arofid | Senior Full-Stack Engineer" />
      <meta
        name="twitter:description"
        content="Senior Full-Stack Engineer specializing in Laravel, Vue.js, Node.js, React Native, SaaS development, enterprise applications, and scalable software architecture."
      />
    </Head>

    <!-- Minimalist Personal Navigation -->
    <header class="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-slate-200/80">
      <div class="w-[92%] md:w-[90%] max-w-[1140px] mx-auto h-16 flex items-center justify-between gap-4">
        <a href="#top" class="flex items-center gap-2.5 shrink-0">
          <div class="w-8 h-8 rounded-lg bg-[#01232B] text-[#04D2C5] font-mono font-bold text-xs flex items-center justify-center tracking-tight border border-[#04D2C5]/30">
            {{ PORTFOLIO_OWNER.initials }}
          </div>
          <span class="font-semibold text-sm text-[#01232B] tracking-tight">
            {{ PORTFOLIO_OWNER.shortName }}
          </span>
        </a>

        <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-slate-600" aria-label="Portfolio sections">
          <a href="#summary" class="hover:text-[#01232B] transition">Summary</a>
          <a href="#skills" class="hover:text-[#01232B] transition">Expertise</a>
          <a href="#projects" class="hover:text-[#01232B] transition">Projects</a>
          <a href="#experience" class="hover:text-[#01232B] transition">Experience</a>
          <a href="#contact" class="hover:text-[#01232B] transition">Contact</a>
        </nav>

        <div class="flex items-center gap-2">
          <Link
            href="/hasan-arofid/resume"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#01232B] text-white text-xs sm:text-sm font-semibold hover:bg-[#023844] transition"
          >
            <Download class="w-3.5 h-3.5 text-[#04D2C5]" />
            <span>Resume</span>
          </Link>

          <button
            type="button"
            @click="mobileMenuOpen = !mobileMenuOpen"
            class="md:hidden p-2 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50"
            aria-label="Toggle navigation menu"
          >
            <X v-if="mobileMenuOpen" class="w-5 h-5" />
            <Menu v-else class="w-5 h-5" />
          </button>
        </div>
      </div>

      <!-- Mobile Menu -->
      <div v-if="mobileMenuOpen" class="md:hidden border-t border-slate-200 bg-white px-5 py-4 space-y-2 text-sm font-medium text-slate-700">
        <a href="#summary" @click="mobileMenuOpen = false" class="block py-1.5">Summary</a>
        <a href="#skills" @click="mobileMenuOpen = false" class="block py-1.5">Expertise</a>
        <a href="#projects" @click="mobileMenuOpen = false" class="block py-1.5">Projects</a>
        <a href="#experience" @click="mobileMenuOpen = false" class="block py-1.5">Experience</a>
        <a href="#contact" @click="mobileMenuOpen = false" class="block py-1.5">Contact</a>
      </div>
    </header>

    <main id="top" class="w-[92%] md:w-[90%] max-w-[1140px] mx-auto">
      <!-- SECTION 1 — HERO (Two-column Desktop Layout) -->
      <section class="py-12 sm:py-16 lg:py-20 border-b border-slate-200/80">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 lg:gap-12 items-center">
          <div class="md:col-span-8 space-y-5">
            <!-- Availability Badge -->
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200/90 text-emerald-800 text-xs font-semibold">
              <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-500 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-600"></span>
              </span>
              <span>Open to International Remote Opportunities</span>
            </div>

            <div class="space-y-2">
              <p class="text-xs sm:text-sm font-mono uppercase tracking-[0.16em] text-[#059669] font-bold">
                {{ PORTFOLIO_OWNER.name }}
              </p>
              <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-[#01232B] leading-[1.14]">
                Senior Full-Stack Engineer
                <span class="block text-slate-600 font-bold text-2xl sm:text-3xl lg:text-[2.2rem] mt-1.5">
                  SaaS &amp; Scalable Systems
                </span>
              </h1>
            </div>

            <p class="text-sm sm:text-base lg:text-[17px] text-slate-600 leading-relaxed max-w-2xl">
              {{ PORTFOLIO_OWNER.heroDescription }}
            </p>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs sm:text-sm font-medium text-slate-600">
              <span class="inline-flex items-center gap-1.5">
                <MapPin class="w-4 h-4 text-[#059669]" />
                Based in {{ PORTFOLIO_OWNER.location }} ({{ PORTFOLIO_OWNER.timezone }})
              </span>
              <span class="inline-flex items-center gap-1.5">
                <Terminal class="w-4 h-4 text-[#059669]" />
                7+ Years Engineering Experience
              </span>
            </div>

            <!-- Primary & Secondary CTAs -->
            <div class="pt-2 flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3">
              <a
                href="#projects"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#01232B] text-white text-sm font-semibold hover:bg-[#023844] transition"
              >
                <span>View Projects</span>
                <ArrowUpRight class="w-4 h-4 text-[#04D2C5]" />
              </a>

              <Link
                href="/hasan-arofid/resume"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-white border border-slate-300 text-[#01232B] text-sm font-semibold hover:border-[#059669] hover:text-[#059669] transition"
              >
                <Download class="w-4 h-4" />
                <span>Download Resume</span>
              </Link>

              <a
                href="#contact"
                class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl text-slate-700 hover:text-[#01232B] text-sm font-semibold transition"
              >
                <Mail class="w-4 h-4" />
                <span>Contact Me</span>
              </a>
            </div>

            <!-- GitHub & LinkedIn -->
            <div class="pt-1 flex flex-wrap items-center gap-3">
              <a
                :href="PORTFOLIO_OWNER.github"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-xs sm:text-sm font-medium text-slate-700 hover:border-slate-400 hover:text-[#01232B] transition"
                aria-label="GitHub Profile"
              >
                <Github class="w-4 h-4" />
                <span>GitHub</span>
              </a>
              <a
                :href="PORTFOLIO_OWNER.linkedin"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-xs sm:text-sm font-medium text-slate-700 hover:border-slate-400 hover:text-[#01232B] transition"
                aria-label="LinkedIn Profile"
              >
                <Linkedin class="w-4 h-4 text-[#0A66C2]" />
                <span>LinkedIn</span>
              </a>
            </div>
          </div>

          <!-- Right Column: Dark Teal Engineering Identity Card -->
          <div class="md:col-span-4 flex md:justify-end">
            <div class="w-full md:max-w-[300px] rounded-2xl bg-[#01232B] border border-[#04D2C5]/30 p-6 text-white shadow-sm space-y-5">
              <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-[#023844] border border-[#04D2C5]/40 flex items-center justify-center shrink-0">
                  <span class="font-mono text-2xl font-extrabold text-white tracking-tight">
                    {{ PORTFOLIO_OWNER.initials }}
                  </span>
                </div>
                <div>
                  <p class="text-sm font-bold text-white">{{ PORTFOLIO_OWNER.shortName }}</p>
                  <p class="text-xs text-[#04D2C5] font-mono">Full-Stack &amp; Mobile</p>
                </div>
              </div>

              <div class="border-t border-white/10 pt-4 space-y-2.5 text-xs sm:text-sm text-slate-200">
                <div class="flex justify-between">
                  <span class="text-slate-400">Primary Stack</span>
                  <span class="font-mono text-white">Laravel · Vue · RN</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-slate-400">Focus</span>
                  <span class="text-white">SaaS &amp; Enterprise</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-slate-400">Availability</span>
                  <span class="text-[#04D2C5] font-semibold">Remote / Async</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- SECTION 2 — PROFESSIONAL SUMMARY -->
      <section id="summary" class="py-12 sm:py-16 border-b border-slate-200/80">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 lg:gap-10 items-start">
          <div class="md:col-span-4">
            <p class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
              01 / Summary
            </p>
            <h2 class="text-2xl sm:text-3xl font-bold text-[#01232B] mt-1.5 tracking-tight">
              Engineering Capabilities
            </h2>
          </div>

          <div class="md:col-span-8 bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs space-y-4 text-sm sm:text-base text-slate-700 leading-relaxed">
            <p>
              Senior Full-Stack Engineer with <strong class="text-[#01232B]">7+ years of software engineering experience</strong> designing, developing, and maintaining scalable web applications, RESTful APIs, mobile applications, and business-critical enterprise systems.
            </p>
            <p>
              Core expertise spans <strong class="text-[#01232B]">full-stack development</strong> with PHP (Laravel, Yii, CodeIgniter), Node.js, Vue.js, React, and React Native—covering multi-tenant <strong class="text-[#01232B]">SaaS architecture</strong>, <strong class="text-[#01232B]">API development</strong>, and <strong class="text-[#01232B]">database optimization</strong>.
            </p>
            <p>
              Experienced in delivering <strong class="text-[#01232B]">real-time systems</strong>, <strong class="text-[#01232B]">IoT integrations</strong>, healthcare workflows, and end-to-end <strong class="text-[#01232B]">production deployment</strong> on Linux/Nginx with automated CI/CD pipelines.
            </p>
          </div>
        </div>
      </section>

      <!-- SECTION 3 — TECHNICAL EXPERTISE (2x2 Grid) -->
      <section id="skills" class="py-12 sm:py-16 border-b border-slate-200/80">
        <div class="space-y-8">
          <div>
            <p class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
              02 / Technical Expertise
            </p>
            <h2 class="text-2xl sm:text-3xl font-bold text-[#01232B] mt-1.5 tracking-tight">
              Verified Stack &amp; Architecture
            </h2>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div
              v-for="group in SKILL_GROUPS"
              :key="group.title"
              class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-7 space-y-4 shadow-2xs hover:border-[#04D2C5] transition"
            >
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#01232B] text-[#04D2C5] flex items-center justify-center shrink-0">
                  <component :is="iconMap[group.icon]" class="w-5 h-5" />
                </div>
                <h3 class="text-sm sm:text-base font-bold uppercase tracking-wide text-[#01232B]">
                  {{ group.title }}
                </h3>
              </div>

              <ul class="space-y-2.5 text-sm sm:text-[15px] text-slate-700 leading-relaxed">
                <li v-for="item in group.items" :key="item" class="flex items-start gap-2.5">
                  <span class="w-1.5 h-1.5 rounded-full bg-[#059669] mt-2.5 shrink-0"></span>
                  <span>{{ item }}</span>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </section>

      <!-- SECTION 4 — PROJECT SHOWCASE (2-Column Grid + Case Study Links) -->
      <section id="projects" class="py-12 sm:py-16 border-b border-slate-200/80">
        <div class="space-y-8">
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
              <p class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
                03 / Selected Work
              </p>
              <h2 class="text-2xl sm:text-3xl font-bold text-[#01232B] mt-1.5 tracking-tight">
                Featured Engineering Projects
              </h2>
            </div>

            <div class="flex flex-wrap gap-2">
              <button
                v-for="tab in [
                  { id: 'all', label: 'All' },
                  { id: 'saas', label: 'SaaS' },
                  { id: 'mobile', label: 'Mobile' },
                  { id: 'enterprise', label: 'Platform' },
                ]"
                :key="tab.id"
                type="button"
                @click="activeFilter = tab.id as any"
                :class="[
                  'px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition',
                  activeFilter === tab.id
                    ? 'bg-[#01232B] text-white'
                    : 'bg-white border border-slate-200 text-slate-600 hover:border-slate-300',
                ]"
              >
                {{ tab.label }}
              </button>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <article
              v-for="project in filteredProjects"
              :key="project.slug"
              class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-7 flex flex-col justify-between space-y-6 shadow-2xs hover:shadow-md hover:border-[#04D2C5]/80 transition"
            >
              <div class="space-y-4">
                <!-- Category & Status -->
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <span class="text-xs font-mono uppercase tracking-wider text-[#059669] font-bold">
                    {{ project.categoryLabel }}
                  </span>
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80">
                    {{ project.status }}
                  </span>
                </div>

                <!-- Title & Role -->
                <div>
                  <h3 class="text-xl font-bold text-[#01232B]">
                    {{ project.title }}
                  </h3>
                  <p class="text-xs sm:text-sm font-medium text-slate-500 mt-0.5">
                    Role: {{ project.role }}
                  </p>
                </div>

                <!-- Overview -->
                <p class="text-sm sm:text-[15px] text-slate-700 leading-relaxed">
                  {{ project.overview }}
                </p>

                <!-- Technical Contributions -->
                <div class="space-y-1.5">
                  <p class="text-xs font-mono uppercase tracking-wider text-slate-500 font-semibold">
                    Technical Contributions
                  </p>
                  <ul class="space-y-1.5 text-xs sm:text-sm text-slate-600 leading-relaxed">
                    <li v-for="hl in project.technicalContributions.slice(0, 2)" :key="hl" class="flex items-start gap-2">
                      <Layers class="w-4 h-4 text-[#059669] mt-0.5 shrink-0" />
                      <span>{{ hl }}</span>
                    </li>
                  </ul>
                </div>

                <!-- Key Challenge -->
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5 text-xs sm:text-sm text-slate-600 leading-relaxed">
                  <span class="font-semibold text-[#01232B]">Key Challenge: </span>
                  {{ project.challengesAndSolutions[0].challenge }}
                </div>
              </div>

              <!-- Stack & Actions -->
              <div class="space-y-4 pt-3 border-t border-slate-100">
                <div class="flex flex-wrap gap-1.5">
                  <span
                    v-for="tech in project.stack"
                    :key="tech"
                    class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 font-mono text-[11px] font-medium"
                  >
                    {{ tech }}
                  </span>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                  <Link
                    :href="`/hasan-arofid/projects/${project.slug}`"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#01232B] text-white text-xs sm:text-sm font-semibold hover:bg-[#023844] transition"
                  >
                    <span>View Case Study</span>
                    <ArrowRight class="w-4 h-4 text-[#04D2C5]" />
                  </Link>

                  <div class="flex items-center gap-2">
                    <a
                      v-if="project.repoUrl"
                      :href="project.repoUrl"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="p-2 rounded-lg border border-slate-200 text-slate-600 hover:text-[#01232B] hover:border-slate-400 transition"
                      :aria-label="`${project.title} GitHub Repository`"
                    >
                      <Github class="w-4 h-4" />
                    </a>
                    <a
                      v-if="project.liveUrl"
                      :href="project.liveUrl"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="p-2 rounded-lg border border-slate-200 text-slate-600 hover:text-[#059669] hover:border-[#059669] transition"
                      :aria-label="`${project.title} Live Site`"
                    >
                      <ExternalLink class="w-4 h-4" />
                    </a>
                  </div>
                </div>
              </div>
            </article>
          </div>
        </div>
      </section>

      <!-- SECTION 5 — EXPERIENCE TIMELINE -->
      <section id="experience" class="py-12 sm:py-16 border-b border-slate-200/80">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 lg:gap-10 items-start">
          <div class="md:col-span-4">
            <p class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
              04 / Experience
            </p>
            <h2 class="text-2xl sm:text-3xl font-bold text-[#01232B] mt-1.5 tracking-tight">
              Career Timeline
            </h2>
          </div>

          <div class="md:col-span-8 space-y-5">
            <div
              v-for="exp in EXPERIENCES"
              :key="exp.period"
              class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-7 space-y-4 shadow-2xs"
            >
              <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                  <h3 class="text-base sm:text-lg font-bold text-[#01232B]">{{ exp.role }}</h3>
                  <p class="text-xs sm:text-sm font-semibold text-[#059669]">
                    {{ exp.company }} · {{ exp.location }}
                  </p>
                </div>
                <span class="text-xs font-mono font-semibold text-slate-600 bg-slate-100 px-3 py-1 rounded-md self-start sm:self-auto shrink-0">
                  {{ exp.period }}
                </span>
              </div>

              <div class="space-y-3 text-sm text-slate-700 leading-relaxed">
                <div>
                  <p class="text-xs font-mono uppercase tracking-wider text-slate-400 font-semibold mb-1.5">
                    Responsibilities
                  </p>
                  <ul class="space-y-1.5">
                    <li v-for="res in exp.responsibilities" :key="res" class="flex items-start gap-2">
                      <span class="w-1.5 h-1.5 rounded-full bg-[#01232B] mt-2 shrink-0"></span>
                      <span>{{ res }}</span>
                    </li>
                  </ul>
                </div>

                <div>
                  <p class="text-xs font-mono uppercase tracking-wider text-slate-400 font-semibold mb-1.5">
                    Technical Contributions
                  </p>
                  <ul class="space-y-1.5">
                    <li v-for="contrib in exp.contributions" :key="contrib" class="flex items-start gap-2">
                      <span class="w-1.5 h-1.5 rounded-full bg-[#059669] mt-2 shrink-0"></span>
                      <span>{{ contrib }}</span>
                    </li>
                  </ul>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- SECTION 6 — ENGINEERING PRINCIPLES -->
      <section id="principles" class="py-12 sm:py-16 border-b border-slate-200/80">
        <div class="space-y-8">
          <div>
            <p class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
              05 / How I Work
            </p>
            <h2 class="text-2xl sm:text-3xl font-bold text-[#01232B] mt-1.5 tracking-tight">
              Engineering Principles
            </h2>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div
              v-for="item in ENGINEERING_PRINCIPLES"
              :key="item.title"
              class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 space-y-2 shadow-2xs"
            >
              <h3 class="text-xs font-mono uppercase tracking-wider font-bold text-[#059669]">
                {{ item.title }}
              </h3>
              <p class="text-sm text-slate-700 leading-relaxed">
                {{ item.description }}
              </p>
            </div>
          </div>
        </div>
      </section>

      <!-- SECTION 7 — EDUCATION & LANGUAGES -->
      <section id="education" class="py-12 sm:py-16 border-b border-slate-200/80">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-7 space-y-4 shadow-2xs">
            <div class="flex items-center gap-2.5">
              <div class="w-9 h-9 rounded-xl bg-[#01232B] text-[#04D2C5] flex items-center justify-center">
                <GraduationCap class="w-4 h-4" />
              </div>
              <h2 class="text-lg font-bold text-[#01232B]">Education</h2>
            </div>

            <div v-for="edu in EDUCATION_HISTORY" :key="edu.degree" class="space-y-1">
              <h3 class="text-sm sm:text-base font-bold text-[#01232B]">
                {{ edu.degree }}
              </h3>
              <p class="text-sm text-slate-600">{{ edu.institution }}</p>
              <p class="text-xs font-mono text-slate-500">{{ edu.period }}</p>
            </div>
          </div>

          <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-7 space-y-4 shadow-2xs">
            <div class="flex items-center gap-2.5">
              <div class="w-9 h-9 rounded-xl bg-[#01232B] text-[#04D2C5] flex items-center justify-center">
                <BookOpen class="w-4 h-4" />
              </div>
              <h2 class="text-lg font-bold text-[#01232B]">Languages</h2>
            </div>

            <ul class="space-y-2.5 text-sm text-slate-700">
              <li v-for="lang in LANGUAGES" :key="lang.name" class="flex items-center justify-between gap-4 border-b border-slate-100 pb-2 last:border-0 last:pb-0">
                <span class="font-semibold text-[#01232B]">{{ lang.name }}</span>
                <span class="text-xs sm:text-sm text-slate-600">{{ lang.level }}</span>
              </li>
            </ul>
          </div>
        </div>
      </section>

      <!-- SECTION 8 — CONTACT -->
      <section id="contact" class="py-12 sm:py-16">
        <div class="rounded-3xl bg-[#01232B] text-white p-7 sm:p-12 flex flex-col lg:flex-row lg:items-center justify-between gap-8">
          <div class="max-w-xl space-y-3">
            <p class="text-xs font-mono uppercase tracking-widest text-[#04D2C5] font-bold">
              06 / Contact
            </p>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
              Let’s Build Something Meaningful.
            </h2>
            <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
              Open to international remote opportunities, software engineering collaborations, and challenging technical projects.
            </p>
          </div>

          <div class="flex flex-col sm:flex-row lg:flex-col gap-3 shrink-0 lg:min-w-[260px]">
            <a
              :href="`mailto:${PORTFOLIO_OWNER.email}`"
              class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#04D2C5] text-[#01232B] text-sm font-bold hover:bg-[#00F1DE] transition"
            >
              <Mail class="w-4 h-4" />
              <span>Email Me</span>
            </a>

            <Link
              href="/hasan-arofid/resume"
              class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-white/10 border border-white/15 text-white text-sm font-semibold hover:bg-white/15 transition"
            >
              <Download class="w-4 h-4 text-[#04D2C5]" />
              <span>Download Resume</span>
            </Link>

            <div class="flex items-center justify-center gap-4 pt-1 text-xs sm:text-sm text-slate-300">
              <button type="button" @click="copyEmail" class="hover:text-[#04D2C5] transition inline-flex items-center gap-1">
                <Check v-if="copied" class="w-3.5 h-3.5 text-[#04D2C5]" />
                <Copy v-else class="w-3.5 h-3.5" />
                <span>{{ copied ? 'Copied' : PORTFOLIO_OWNER.email }}</span>
              </button>
              <a :href="PORTFOLIO_OWNER.github" target="_blank" rel="noopener noreferrer" class="hover:text-[#04D2C5] transition inline-flex items-center gap-1">
                <Github class="w-3.5 h-3.5" /> GitHub
              </a>
              <a :href="PORTFOLIO_OWNER.linkedin" target="_blank" rel="noopener noreferrer" class="hover:text-[#04D2C5] transition inline-flex items-center gap-1">
                <Linkedin class="w-3.5 h-3.5" /> LinkedIn
              </a>
            </div>
          </div>
        </div>
      </section>
    </main>

    <footer class="border-t border-slate-200/80 py-6 text-xs text-slate-500">
      <div class="w-[92%] md:w-[90%] max-w-[1140px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
        <span>© {{ new Date().getFullYear() }} {{ PORTFOLIO_OWNER.name }} — {{ PORTFOLIO_OWNER.location }}.</span>
        <div class="flex items-center gap-4">
          <Link href="/" class="hover:text-[#01232B] inline-flex items-center gap-1">
            <Globe class="w-3.5 h-3.5" /> Synbarra Technologies
          </Link>
          <span class="font-mono text-[11px] text-slate-400">synbarra.com/hasan-arofid</span>
        </div>
      </div>
    </footer>
  </div>
</template>
