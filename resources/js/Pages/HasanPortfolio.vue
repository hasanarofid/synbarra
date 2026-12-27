<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
  ArrowUpRight,
  Check,
  Code2,
  Copy,
  Database,
  Download,
  ExternalLink,
  Github,
  Globe,
  Layers,
  Linkedin,
  Mail,
  MapPin,
  Server,
  Smartphone,
  Terminal,
} from 'lucide-vue-next';

const copied = ref(false);
const activeFilter = ref<'all' | 'saas' | 'mobile' | 'enterprise'>('all');
const isMounted = ref(false);

onMounted(() => {
  isMounted.value = true;
});

const copyEmail = async () => {
  try {
    await navigator.clipboard.writeText('hasanarofid@gmail.com');
    copied.value = true;
    setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch {
    window.location.href = 'mailto:hasanarofid@gmail.com';
  }
};

const skillGroups = [
  {
    title: 'Backend & API Architecture',
    icon: Server,
    items: [
      'PHP 8.x (Laravel, Yii, CodeIgniter)',
      'Node.js & Express / TypeScript',
      'RESTful API Design & Sanctum / OAuth2',
      'Multi-Tenant SaaS Architecture',
      'Queue Workers, Schedulers & Webhooks',
    ],
  },
  {
    title: 'Frontend & Mobile Engineering',
    icon: Smartphone,
    items: [
      'Vue.js 3 (Composition API, Inertia.js)',
      'React & TypeScript',
      'React Native & Expo (Android / iOS APK)',
      'Tailwind CSS & Design System Tokens',
      'Google Sign-In & FCM Push Notifications',
    ],
  },
  {
    title: 'Data, Cloud & DevOps',
    icon: Database,
    items: [
      'MySQL & PostgreSQL Schema Design',
      'Redis Caching & Session Management',
      'Linux VPS Administration & Nginx',
      'GitHub Actions CI/CD Pipelines',
      'SSL/TLS, Automated Testing (PHPUnit)',
    ],
  },
  {
    title: 'Domain & AI Integrations',
    icon: Code2,
    items: [
      'Billing, Invoicing & Payment Schedules',
      'IoT Device & GPS Telemetry Integrations',
      'Healthcare & Enterprise ERP Workflows',
      'LLM API Orchestration (Gemini / OpenAI)',
      'Technical SEO & GEO Optimization',
    ],
  },
];

const projects = [
  {
    id: 'invoicerapi',
    category: 'saas',
    title: 'Synbarra InvoiceRapi',
    role: 'Founder & Lead Full-Stack Architect',
    tagline: 'Multi-tenant SaaS invoicing & milestone installment platform for service businesses.',
    description:
      'Designed and shipped a production multi-tenant SaaS platform enabling service agencies, contractors, and freelancers to issue staged invoices (DP, milestones, final settlement) with strict decimal accounting, Google OAuth onboarding, and public client invoice portals.',
    highlights: [
      'Strict tenant isolation & atomic DB transactions for balance/installment calculations',
      'Google OAuth2 + mandatory WhatsApp business verification & 14-day Pro trial CRM',
      'Automated GitHub Actions CI/CD deployment to Ubuntu VPS with Nginx & SSL',
    ],
    stack: ['Laravel 13', 'Vue 3', 'Inertia.js', 'MySQL', 'Tailwind CSS', 'Google OAuth'],
    liveUrl: 'https://invoicerapi.synbarra.com',
    repoUrl: 'https://github.com/hasanarofid/InvoiceRapi',
  },
  {
    id: 'synbarra-speak',
    category: 'mobile',
    title: 'Synbarra Speak',
    role: 'Mobile & AI Backend Architect',
    tagline: 'AI-powered English communication coach for international remote work & client calls.',
    description:
      'Architected a cross-platform React Native (Expo SDK 58) mobile application backed by a unified Laravel 13 Sanctum API, featuring native Google Sign-In, a 5-module workplace placement assessment, 4-skill adaptive learning paths, and LLM-powered reply evaluation.',
    highlights: [
      'Server-side Google ID Token verification with role-based Sanctum bearer issuance',
      '4-skill independent profiling (Business Writing, Listening, Speaking, Pro Vocabulary)',
      'Gemini AI adapter for structured "Your Response → Better Response → Why?" coaching',
    ],
    stack: ['React Native', 'Expo SDK 58', 'TypeScript', 'Laravel Sanctum', 'Gemini AI'],
    liveUrl: null,
    repoUrl: 'https://github.com/hasanarofid',
  },
  {
    id: 'amtechev-mobile',
    category: 'mobile',
    title: 'AMTECH EV Field & Fleet System',
    role: 'Full-Stack & Mobile Engineer',
    tagline: 'Electric vehicle field installer & GPS operations mobile platform.',
    description:
      'Built an operational mobile application and backend workflow for electric vehicle field technicians, integrating real-time GPS location checks, push notifications, offline-friendly API synchronization, and production Android APK release pipelines.',
    highlights: [
      'Location-verified field installation workflows with Expo Location & Secure Auth',
      'Push notification delivery pipeline via Expo Notifications & FCM',
      'Automated arm64-v8a Android APK compilation & release management',
    ],
    stack: ['React Native', 'Expo Router', 'TypeScript', 'Laravel API', 'GPS / FCM'],
    liveUrl: null,
    repoUrl: 'https://github.com/hasanarofid',
  },
  {
    id: 'synbarra-platform',
    category: 'enterprise',
    title: 'Synbarra Platform & Content Hub',
    role: 'Principal Full-Stack Engineer',
    tagline: 'Modular Laravel + Vue platform powering SaaS APIs, CRM, and automated SEO/GEO publishing.',
    description:
      'Engineered the core Synbarra multi-purpose platform uniting storefront OMS, lead CRM, dynamic XML sitemaps, Generative Engine Optimization (/llms.txt), and scheduled AI content pipelines on Linux VPS.',
    highlights: [
      'Dynamic sitemap.xml, JSON-LD structured data, and /llms.txt for AI search engines',
      'Automated daily Laravel scheduler pipelines & admin management portal in Vue 3',
      'Centralized authentication & API gateway serving web and mobile clients',
    ],
    stack: ['PHP 8.3', 'Laravel 13', 'Vue 3', 'MySQL', 'Nginx', 'GitHub Actions'],
    liveUrl: 'https://synbarra.com',
    repoUrl: 'https://github.com/hasanarofid',
  },
];

const filteredProjects = () => {
  if (activeFilter.value === 'all') return projects;
  return projects.filter((p) => p.category === activeFilter.value);
};

const experiences = [
  {
    period: '2024 — Present',
    role: 'Founder & Senior Full-Stack Engineer',
    company: 'Synbarra Technologies',
    location: 'Surabaya, Indonesia (Remote)',
    points: [
      'Architected and launched multiple production SaaS and mobile platforms using Laravel, Vue 3, and React Native.',
      'Designed multi-tenant database schemas, Sanctum/OAuth2 authentication pipelines, and automated GitHub Actions CI/CD workflows.',
      'Built AI-assisted developer & communication products integrating Gemini/OpenAI APIs with strict server-side secret isolation.',
    ],
  },
  {
    period: '2019 — 2024',
    role: 'Senior Full-Stack Software Engineer',
    company: 'Enterprise & Custom Software Delivery',
    location: 'Indonesia (Hybrid / Remote)',
    points: [
      'Delivered business-critical web systems, RESTful APIs, ERP/HRIS modules, healthcare workflows, and IoT integrations using PHP (Laravel, Yii, CodeIgniter) and Node.js.',
      'Led end-to-end technical design from relational database modeling (MySQL/PostgreSQL) to frontend implementation in Vue.js and React.',
      'Improved system reliability, query performance, and deployment consistency across Linux VPS and cloud environments.',
    ],
  },
];
</script>

<template>
  <div class="min-h-screen bg-[#F8FAFC] text-[#0F172A] antialiased selection:bg-[#04D2C5]/25 selection:text-[#01232B]">
    <Head>
      <title>Akhmad Hasan Arofid — Senior Full-Stack Engineer</title>
      <meta
        name="description"
        content="Senior Full-Stack Engineer with 7+ years of experience building scalable web applications, SaaS platforms, RESTful APIs, mobile applications (React Native), and business-critical systems."
      />
      <meta property="og:title" content="Akhmad Hasan Arofid — Senior Full-Stack Engineer" />
      <meta
        property="og:description"
        content="Building scalable software, SaaS platforms, and business-critical applications. Open to international remote opportunities."
      />
      <meta property="og:url" content="https://synbarra.com/hasan-arofid" />
      <meta property="og:type" content="profile" />
    </Head>

    <!-- Minimalist Personal Navigation -->
    <header class="sticky top-0 z-40 bg-white/85 backdrop-blur-md border-b border-slate-200/80">
      <div class="max-w-5xl mx-auto px-5 sm:px-8 h-16 flex items-center justify-between">
        <a href="#top" class="flex items-center gap-2.5 group">
          <div class="w-8 h-8 rounded-lg bg-[#01232B] text-[#04D2C5] font-mono font-bold text-xs flex items-center justify-center tracking-tight border border-[#04D2C5]/30">
            HA
          </div>
          <span class="font-semibold text-sm text-[#01232B] tracking-tight">
            Hasan Arofid
          </span>
        </a>

        <nav class="hidden md:flex items-center gap-7 text-xs font-medium text-slate-600">
          <a href="#summary" class="hover:text-[#01232B] transition">About</a>
          <a href="#skills" class="hover:text-[#01232B] transition">Tech Stack</a>
          <a href="#projects" class="hover:text-[#01232B] transition">Projects</a>
          <a href="#experience" class="hover:text-[#01232B] transition">Experience</a>
          <a href="#contact" class="hover:text-[#01232B] transition">Contact</a>
        </nav>

        <div class="flex items-center gap-2.5">
          <Link
            href="/hasan-arofid/resume"
            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#01232B] text-white text-xs font-semibold hover:bg-[#023844] transition"
          >
            <Download class="w-3.5 h-3.5 text-[#04D2C5]" />
            <span>Resume</span>
          </Link>
        </div>
      </div>
    </header>

    <main id="top" class="max-w-5xl mx-auto px-5 sm:px-8">
      <!-- SECTION 1 — HERO -->
      <section
        :class="[
          'pt-14 pb-16 sm:pt-20 sm:pb-24 border-b border-slate-200/80 transition-all duration-700',
          isMounted ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-3',
        ]"
      >
        <div class="flex flex-col-reverse md:flex-row md:items-center md:justify-between gap-8">
          <div class="max-w-2xl space-y-5">
            <!-- Availability Badge -->
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs font-semibold">
              <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-500 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-600"></span>
              </span>
              <span>Open to International Remote Opportunities</span>
            </div>

            <div class="space-y-2">
              <p class="text-xs font-mono uppercase tracking-[0.18em] text-[#059669] font-bold">
                Akhmad Hasan Arofid
              </p>
              <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-[#01232B] leading-[1.12]">
                Senior Full-Stack Engineer
              </h1>
            </div>

            <p class="text-base sm:text-lg text-slate-600 leading-relaxed">
              Building scalable software, SaaS platforms, and business-critical applications.
            </p>

            <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-slate-500">
              <span class="inline-flex items-center gap-1.5">
                <MapPin class="w-4 h-4 text-[#059669]" />
                Based in Surabaya, Indonesia (UTC+7)
              </span>
              <span class="inline-flex items-center gap-1.5">
                <Terminal class="w-4 h-4 text-[#059669]" />
                7+ Years Engineering Experience
              </span>
            </div>

            <!-- CTAs & Social Icons -->
            <div class="pt-2 flex flex-wrap items-center gap-3">
              <a
                href="#projects"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#01232B] text-white text-xs sm:text-sm font-semibold hover:bg-[#023844] shadow-xs transition"
              >
                <span>View My Projects</span>
                <ArrowUpRight class="w-4 h-4 text-[#04D2C5]" />
              </a>

              <Link
                href="/hasan-arofid/resume"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white border border-slate-300 text-[#01232B] text-xs sm:text-sm font-semibold hover:border-[#059669] hover:text-[#059669] transition"
              >
                <Download class="w-4 h-4" />
                <span>Download Resume</span>
              </Link>

              <a
                href="#contact"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-slate-600 hover:text-[#01232B] text-xs sm:text-sm font-semibold transition"
              >
                <Mail class="w-4 h-4" />
                <span>Contact Me</span>
              </a>
            </div>

            <div class="pt-2 flex items-center gap-3">
              <a
                href="https://github.com/hasanarofid"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-medium text-slate-700 hover:border-slate-400 hover:text-[#01232B] transition"
                aria-label="GitHub Profile"
              >
                <Github class="w-4 h-4" />
                <span>github.com/hasanarofid</span>
              </a>
              <a
                href="https://linkedin.com/in/hasan-arofid"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-medium text-slate-700 hover:border-slate-400 hover:text-[#01232B] transition"
                aria-label="LinkedIn Profile"
              >
                <Linkedin class="w-4 h-4 text-[#0A66C2]" />
                <span>in/hasan-arofid</span>
              </a>
            </div>
          </div>

          <!-- Clean Initials-Based Avatar -->
          <div class="shrink-0 self-start md:self-center">
            <div class="w-28 h-28 sm:w-36 sm:h-36 rounded-2xl bg-[#01232B] border-2 border-[#04D2C5]/40 shadow-lg flex flex-col items-center justify-center relative overflow-hidden">
              <div class="absolute inset-0 bg-gradient-to-br from-[#04D2C5]/15 via-transparent to-transparent"></div>
              <span class="font-mono text-3xl sm:text-4xl font-extrabold text-white tracking-tight relative">
                HA
              </span>
              <span class="text-[10px] font-mono uppercase tracking-widest text-[#04D2C5] mt-1 relative">
                Full-Stack
              </span>
            </div>
          </div>
        </div>
      </section>

      <!-- SECTION 2 — PROFESSIONAL SUMMARY -->
      <section id="summary" class="py-14 sm:py-16 border-b border-slate-200/80">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
          <div class="md:col-span-4">
            <p class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
              01 / Summary
            </p>
            <h2 class="text-2xl font-bold text-[#01232B] mt-1.5 tracking-tight">
              Engineering Focus
            </h2>
          </div>

          <div class="md:col-span-8 bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs space-y-4 text-sm sm:text-base text-slate-700 leading-relaxed">
            <p>
              Senior Full-Stack Engineer with <strong class="text-[#01232B]">7+ years of professional experience</strong> designing, developing, and maintaining scalable web applications, RESTful APIs, mobile applications, and business-critical systems.
            </p>
            <p>
              Specialized in <strong class="text-[#01232B]">PHP (Laravel, Yii, CodeIgniter), Node.js, Vue.js, React, and React Native</strong>.
            </p>
            <p>
              Experienced in building <strong class="text-[#01232B]">SaaS platforms, IoT integrations, healthcare systems, and enterprise ERP/HRIS workflows</strong>—owning everything from relational database modeling and clean API boundaries to production deployment and automated CI/CD.
            </p>
          </div>
        </div>
      </section>

      <!-- SECTION 3 — TECHNICAL SKILLS -->
      <section id="skills" class="py-14 sm:py-16 border-b border-slate-200/80">
        <div class="space-y-8">
          <div>
            <p class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
              02 / Technical Expertise
            </p>
            <h2 class="text-2xl font-bold text-[#01232B] mt-1.5 tracking-tight">
              Core Engineering Stack
            </h2>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div
              v-for="group in skillGroups"
              :key="group.title"
              class="bg-white rounded-2xl border border-slate-200/80 p-6 space-y-3.5 hover:border-[#04D2C5] transition"
            >
              <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-[#01232B] text-[#04D2C5] flex items-center justify-center">
                  <component :is="group.icon" class="w-4 h-4" />
                </div>
                <h3 class="text-sm font-bold text-[#01232B]">{{ group.title }}</h3>
              </div>

              <ul class="space-y-2 text-xs sm:text-sm text-slate-600">
                <li v-for="item in group.items" :key="item" class="flex items-start gap-2">
                  <span class="w-1.5 h-1.5 rounded-full bg-[#04D2C5] mt-2 shrink-0"></span>
                  <span>{{ item }}</span>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </section>

      <!-- SECTION 4 — FEATURED PROJECTS -->
      <section id="projects" class="py-14 sm:py-16 border-b border-slate-200/80">
        <div class="space-y-8">
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
              <p class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
                03 / Selected Work
              </p>
              <h2 class="text-2xl font-bold text-[#01232B] mt-1.5 tracking-tight">
                Production Systems & Projects
              </h2>
            </div>

            <div class="flex flex-wrap gap-1.5">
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
                  'px-3 py-1.5 rounded-lg text-xs font-semibold transition',
                  activeFilter === tab.id
                    ? 'bg-[#01232B] text-white'
                    : 'bg-white border border-slate-200 text-slate-600 hover:border-slate-300',
                ]"
              >
                {{ tab.label }}
              </button>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <article
              v-for="project in filteredProjects()"
              :key="project.id"
              class="bg-white rounded-2xl border border-slate-200/80 p-6 flex flex-col justify-between space-y-5 hover:shadow-md hover:border-[#04D2C5]/80 transition"
            >
              <div class="space-y-3">
                <div class="flex items-start justify-between gap-3">
                  <div>
                    <span class="text-[11px] font-mono uppercase tracking-wider text-[#059669] font-bold">
                      {{ project.role }}
                    </span>
                    <h3 class="text-lg font-bold text-[#01232B] mt-0.5">
                      {{ project.title }}
                    </h3>
                  </div>

                  <div class="flex items-center gap-1.5 shrink-0">
                    <a
                      v-if="project.repoUrl"
                      :href="project.repoUrl"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="p-2 rounded-lg border border-slate-200 text-slate-600 hover:text-[#01232B] hover:border-slate-400 transition"
                      title="GitHub Repository"
                    >
                      <Github class="w-4 h-4" />
                    </a>
                    <a
                      v-if="project.liveUrl"
                      :href="project.liveUrl"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="p-2 rounded-lg bg-[#01232B] text-[#04D2C5] hover:bg-[#023844] transition"
                      title="Live Production URL"
                    >
                      <ExternalLink class="w-4 h-4" />
                    </a>
                  </div>
                </div>

                <p class="text-xs font-semibold text-slate-800">
                  {{ project.tagline }}
                </p>

                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                  {{ project.description }}
                </p>

                <ul class="space-y-1.5 pt-1 text-xs text-slate-600">
                  <li v-for="hl in project.highlights" :key="hl" class="flex items-start gap-2">
                    <Layers class="w-3.5 h-3.5 text-[#059669] mt-0.5 shrink-0" />
                    <span>{{ hl }}</span>
                  </li>
                </ul>
              </div>

              <div class="pt-3 border-t border-slate-100 flex flex-wrap gap-1.5">
                <span
                  v-for="tech in project.stack"
                  :key="tech"
                  class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 font-mono text-[11px] font-medium"
                >
                  {{ tech }}
                </span>
              </div>
            </article>
          </div>
        </div>
      </section>

      <!-- SECTION 5 — EXPERIENCE -->
      <section id="experience" class="py-14 sm:py-16 border-b border-slate-200/80">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
          <div class="md:col-span-4">
            <p class="text-xs font-mono uppercase tracking-widest text-[#059669] font-bold">
              04 / Experience
            </p>
            <h2 class="text-2xl font-bold text-[#01232B] mt-1.5 tracking-tight">
              Career Timeline
            </h2>
          </div>

          <div class="md:col-span-8 space-y-5">
            <div
              v-for="exp in experiences"
              :key="exp.period"
              class="bg-white rounded-2xl border border-slate-200/80 p-6 space-y-3"
            >
              <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                <div>
                  <h3 class="text-base font-bold text-[#01232B]">{{ exp.role }}</h3>
                  <p class="text-xs font-semibold text-[#059669]">
                    {{ exp.company }} · {{ exp.location }}
                  </p>
                </div>
                <span class="text-xs font-mono font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-md self-start sm:self-auto">
                  {{ exp.period }}
                </span>
              </div>

              <ul class="space-y-2 text-xs sm:text-sm text-slate-600 leading-relaxed">
                <li v-for="pt in exp.points" :key="pt" class="flex items-start gap-2">
                  <span class="w-1.5 h-1.5 rounded-full bg-[#01232B] mt-2 shrink-0"></span>
                  <span>{{ pt }}</span>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </section>

      <!-- SECTION 6 — CONTACT -->
      <section id="contact" class="py-14 sm:py-20">
        <div class="rounded-3xl bg-[#01232B] text-white p-8 sm:p-12 flex flex-col md:flex-row md:items-center justify-between gap-8">
          <div class="max-w-xl space-y-3">
            <p class="text-xs font-mono uppercase tracking-widest text-[#04D2C5] font-bold">
              05 / Let’s Work Together
            </p>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
              Open for International Remote Roles & Technical Consulting
            </h2>
            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
              Looking for a Senior Full-Stack Engineer who can own architecture, backend APIs, and modern web/mobile delivery? Let’s connect.
            </p>
          </div>

          <div class="flex flex-col gap-3 shrink-0 min-w-[240px]">
            <a
              href="mailto:hasanarofid@gmail.com"
              class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#04D2C5] text-[#01232B] text-xs sm:text-sm font-bold hover:bg-[#00F1DE] transition"
            >
              <Mail class="w-4 h-4" />
              <span>hasanarofid@gmail.com</span>
            </a>

            <button
              type="button"
              @click="copyEmail"
              class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-white/10 border border-white/15 text-white text-xs font-semibold hover:bg-white/15 transition"
            >
              <Check v-if="copied" class="w-4 h-4 text-[#04D2C5]" />
              <Copy v-else class="w-4 h-4" />
              <span>{{ copied ? 'Email Copied!' : 'Copy Email Address' }}</span>
            </button>

            <div class="flex items-center justify-center gap-4 pt-1 text-xs text-slate-300">
              <a href="https://github.com/hasanarofid" target="_blank" rel="noopener noreferrer" class="hover:text-[#04D2C5] transition inline-flex items-center gap-1">
                <Github class="w-3.5 h-3.5" /> GitHub
              </a>
              <a href="https://linkedin.com/in/hasan-arofid" target="_blank" rel="noopener noreferrer" class="hover:text-[#04D2C5] transition inline-flex items-center gap-1">
                <Linkedin class="w-3.5 h-3.5" /> LinkedIn
              </a>
              <Link href="/" class="hover:text-[#04D2C5] transition inline-flex items-center gap-1">
                <Globe class="w-3.5 h-3.5" /> Synbarra
              </Link>
            </div>
          </div>
        </div>
      </section>
    </main>

    <footer class="border-t border-slate-200/80 py-6 text-center text-xs text-slate-500">
      <div class="max-w-5xl mx-auto px-5 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-2">
        <span>© {{ new Date().getFullYear() }} Akhmad Hasan Arofid — Surabaya, Indonesia.</span>
        <span class="font-mono text-[11px] text-slate-400">synbarra.com/hasan-arofid</span>
      </div>
    </footer>
  </div>
</template>
