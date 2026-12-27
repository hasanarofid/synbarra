<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';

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
    <article class="max-w-3xl mx-auto bg-white p-8 sm:p-12 shadow-sm print:shadow-none border border-slate-200 print:border-0 space-y-6">
      <header class="border-b border-slate-300 pb-4 space-y-1.5">
        <h1 class="text-2xl font-extrabold tracking-tight text-[#01232B]">
          AKHMAD HASAN AROFID
        </h1>
        <p class="text-sm font-semibold text-[#059669]">
          Senior Full-Stack Engineer
        </p>
        <p class="text-xs text-slate-600 flex flex-wrap gap-x-3 gap-y-1">
          <span>Surabaya, Indonesia (Remote Worldwide)</span>
          <span>•</span>
          <span>hasanarofid@gmail.com</span>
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
          Senior Full-Stack Engineer with 7+ years of professional experience designing, developing, and maintaining scalable web applications, RESTful APIs, mobile applications, and business-critical systems. Specialized in PHP (Laravel, Yii, CodeIgniter), Node.js, Vue.js, React, and React Native. Experienced in building SaaS platforms, IoT integrations, healthcare systems, and enterprise ERP/HRIS applications.
        </p>
      </section>

      <section class="space-y-1.5">
        <h2 class="text-xs font-bold uppercase tracking-wider text-[#01232B] border-b border-slate-200 pb-1">
          Technical Skills
        </h2>
        <div class="text-xs text-slate-700 space-y-1 leading-relaxed">
          <p><strong>Backend:</strong> PHP 8.x, Laravel, Yii, CodeIgniter, Node.js, RESTful APIs, Sanctum, OAuth2, Multi-Tenant Architecture</p>
          <p><strong>Frontend &amp; Mobile:</strong> Vue.js 3, Inertia.js, React, React Native, Expo, TypeScript, Tailwind CSS</p>
          <p><strong>Databases &amp; Infra:</strong> MySQL, PostgreSQL, Redis, Linux VPS, Nginx, Docker, GitHub Actions CI/CD, PHPUnit</p>
          <p><strong>Integrations:</strong> LLM APIs (Gemini / OpenAI), Google Sign-In, Firebase FCM, Payment &amp; IoT/GPS Telemetry</p>
        </div>
      </section>

      <section class="space-y-3">
        <h2 class="text-xs font-bold uppercase tracking-wider text-[#01232B] border-b border-slate-200 pb-1">
          Selected Experience &amp; Production Systems
        </h2>

        <div class="space-y-1">
          <div class="flex justify-between text-xs font-bold text-slate-900">
            <span>Founder &amp; Senior Full-Stack Engineer — Synbarra Technologies</span>
            <span class="font-normal text-slate-500">2024 – Present</span>
          </div>
          <ul class="list-disc list-inside text-xs text-slate-700 space-y-1">
            <li>Built <strong>Synbarra InvoiceRapi</strong> (invoicerapi.synbarra.com), a multi-tenant SaaS invoicing &amp; milestone installment platform with Laravel 13, Vue 3, MySQL, Google OAuth, and automated CI/CD.</li>
            <li>Architected <strong>Synbarra Speak</strong>, a React Native (Expo SDK 58) + Laravel Sanctum AI English coaching app with server-side Google ID token verification and Gemini AI evaluation.</li>
            <li>Developed <strong>AMTECH EV Mobile</strong> field operations &amp; GPS tracking app with React Native and Laravel API.</li>
          </ul>
        </div>

        <div class="space-y-1">
          <div class="flex justify-between text-xs font-bold text-slate-900">
            <span>Senior Full-Stack Software Engineer — Enterprise &amp; Custom Software</span>
            <span class="font-normal text-slate-500">2019 – 2024</span>
          </div>
          <ul class="list-disc list-inside text-xs text-slate-700 space-y-1">
            <li>Designed and delivered business-critical ERP, HRIS &amp; Payroll, healthcare, and IoT-integrated platforms using PHP (Laravel, Yii, CodeIgniter), Node.js, Vue.js, and React.</li>
            <li>Led database schema design, API performance optimization, and Linux VPS / Nginx production deployments.</li>
          </ul>
        </div>
      </section>
    </article>
  </div>
</template>
