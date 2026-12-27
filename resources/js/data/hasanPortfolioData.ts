export interface ProjectCaseStudy {
  slug: string;
  category: 'saas' | 'mobile' | 'enterprise';
  categoryLabel: string;
  title: string;
  role: string;
  status: 'Live in Production' | 'Active Development' | 'Deployed';
  tagline: string;
  overview: string;
  businessProblem: string;
  systemArchitecture: string;
  technicalContributions: string[];
  challengesAndSolutions: {
    challenge: string;
    solution: string;
  }[];
  stack: string[];
  liveUrl: string | null;
  repoUrl: string | null;
}

export const PORTFOLIO_OWNER = {
  name: 'Akhmad Hasan Arofid',
  shortName: 'Hasan Arofid',
  initials: 'HA',
  title: 'Senior Full-Stack Engineer',
  subHeadline: 'SaaS & Scalable Systems',
  heroDescription:
    'Designing and building scalable web applications, SaaS platforms, APIs, and enterprise solutions from architecture to production.',
  location: 'Surabaya, Indonesia',
  timezone: 'UTC+7',
  email: 'hasanarofid@gmail.com',
  github: 'https://github.com/hasanarofid',
  linkedin: 'https://linkedin.com/in/hasan-arofid',
  canonicalUrl: 'https://synbarra.com/hasan-arofid',
};

export const SKILL_GROUPS = [
  {
    title: 'Backend & API Architecture',
    icon: 'Server',
    items: [
      'PHP 8.x (Laravel, Yii, CodeIgniter)',
      'Node.js & Express.js',
      'REST APIs & JSON Contracts',
      'Authentication (Sanctum, OAuth2)',
      'Multi-Tenant SaaS Architecture',
    ],
  },
  {
    title: 'Frontend & Mobile Engineering',
    icon: 'Smartphone',
    items: [
      'Vue.js (Composition API, Inertia.js)',
      'React & TypeScript',
      'React Native & Expo',
      'Tailwind CSS',
      'Responsive & Accessible UI',
    ],
  },
  {
    title: 'Data, Cloud & DevOps',
    icon: 'Database',
    items: [
      'MySQL & PostgreSQL',
      'Redis',
      'Docker',
      'Linux VPS & Nginx',
      'GitHub Actions & CI/CD',
    ],
  },
  {
    title: 'Domain & AI Integrations',
    icon: 'Code2',
    items: [
      'Payment Gateway Integration',
      'IoT Integration',
      'WebSockets & Server-Sent Events',
      'LLM API Integration',
      'Gemini API & OpenAI API',
    ],
  },
] as const;

export const ENGINEERING_PRINCIPLES = [
  {
    title: 'System Architecture',
    description:
      'Designing maintainable, modular, and scalable software systems.',
  },
  {
    title: 'Performance Engineering',
    description:
      'Optimizing database queries, APIs, application performance, and production reliability.',
  },
  {
    title: 'Product Engineering',
    description:
      'Translating business requirements into practical and maintainable software solutions.',
  },
  {
    title: 'Remote Collaboration',
    description:
      'Working with distributed teams through asynchronous communication, documentation, and structured development workflows.',
  },
] as const;

export const EDUCATION_HISTORY = [
  {
    degree: 'Bachelor of Informatics Engineering',
    institution: 'Universitas 45 Surabaya',
    period: '2011–2015',
  },
] as const;

export const LANGUAGES = [
  {
    name: 'Indonesian',
    level: 'Native',
  },
  {
    name: 'English',
    level: 'Professional Working Proficiency (Written & Technical)',
  },
] as const;

export const EXPERIENCES = [
  {
    period: '2024 – Present',
    role: 'Founder & Lead Full-Stack Engineer',
    company: 'Synbarra Technologies (Independent Product Studio)',
    location: 'Surabaya, Indonesia (Remote)',
    responsibilities: [
      'Architect and ship multi-tenant SaaS products, mobile applications, and automated deployment pipelines from initial schema design to production VPS maintenance.',
      'Design unified RESTful APIs serving both Inertia/Vue web applications and React Native mobile clients.',
    ],
    contributions: [
      'Built Synbarra InvoiceRapi with strict tenant isolation, atomic milestone payment accounting, Google OAuth onboarding, and GitHub Actions CI/CD.',
      'Engineered Synbarra Speak (React Native + Laravel Sanctum) integrating Google ID token verification and Gemini AI evaluation workflows.',
    ],
  },
  {
    period: '2022 – 2024',
    role: 'Senior Full-Stack Engineer (Freelance & Contract)',
    company: 'Client & Enterprise Software Projects',
    location: 'Indonesia (Remote)',
    responsibilities: [
      'Delivered custom operational platforms, field mobile applications, and API integrations for EV operations, SMEs, and service businesses.',
      'Managed end-to-end delivery including requirements analysis, relational database design, backend/mobile implementation, and production server hardening.',
    ],
    contributions: [
      'Built AMTECH EV Field & Fleet mobile workflows with GPS verification, push notifications, and arm64-v8a Android APK build pipelines.',
      'Implemented multi-channel notification integrations, media management hubs, and automated reporting dashboards.',
    ],
  },
  {
    period: '2018 – 2022',
    role: 'Full-Stack Software Engineer',
    company: 'Web, Healthcare & Enterprise Systems',
    location: 'Surabaya, Indonesia',
    responsibilities: [
      'Developed and maintained business-critical enterprise web applications, RESTful APIs, healthcare workflows, and IoT-connected modules.',
      'Collaborated on database performance tuning, legacy PHP modernization, and third-party API integrations.',
    ],
    contributions: [
      'Delivered production modules across PHP (Laravel, Yii, CodeIgniter), Node.js, Vue.js, and React.',
      'Optimized MySQL/PostgreSQL queries and structured role-based access control for multi-department systems.',
    ],
  },
] as const;

export const CASE_STUDIES: ProjectCaseStudy[] = [
  {
    slug: 'invoicerapi',
    category: 'saas',
    categoryLabel: 'Multi-Tenant SaaS',
    title: 'Synbarra InvoiceRapi',
    role: 'Founder & Lead Full-Stack Architect',
    status: 'Live in Production',
    tagline:
      'Multi-tenant SaaS invoicing & milestone installment platform for project-based service businesses.',
    overview:
      'Synbarra InvoiceRapi is a production SaaS platform designed for service businesses (agencies, photographers, event organizers, contractors, and freelancers) that bill clients in staged milestones—down payments, progress installments, and final settlement.',
    businessProblem:
      'Project-based service teams frequently track staged client payments in scattered spreadsheets and chat threads, leading to miscalculated outstanding balances, missed payment follow-ups, and inconsistent client documentation.',
    systemArchitecture:
      'Built as a multi-tenant Laravel 13 monolith paired with a Vue 3 + Inertia.js SPA frontend and MySQL relational storage. Deployed on Ubuntu Linux behind Nginx with automated Let’s Encrypt SSL and GitHub Actions SSH deployment.',
    technicalContributions: [
      'Implemented strict tenant_id data isolation across clients, projects, invoices, installments, and payment records.',
      'Enforced DECIMAL(15, 2) financial columns and DB::transaction atomic balance recalculation on partial payments and payment voids.',
      'Built Google OAuth2 onboarding with mandatory WhatsApp business profile setup and a Superadmin trial-tracking CRM.',
      'Created unauthenticated tokenized public client invoice links (/i/{token}) with installment breakdown and payment instructions.',
    ],
    challengesAndSolutions: [
      {
        challenge:
          'Preventing floating-point rounding drift and inconsistent outstanding balances when partial payments or payment voids occur.',
        solution:
          'Standardized all monetary fields to DECIMAL(15, 2) and centralized balance recalculation inside atomic database transactions with immutable audit logs instead of hard deletes.',
      },
      {
        challenge:
          'Ensuring superadmin platform operators bypass tenant business onboarding while tenant users cannot skip WhatsApp verification.',
        solution:
          'Added dedicated role checks and an EnsureOnboardingCompleted middleware enforced across workspace routes.',
      },
    ],
    stack: [
      'PHP 8.5',
      'Laravel 13',
      'Vue 3',
      'Inertia.js',
      'TypeScript',
      'Tailwind CSS',
      'MySQL',
      'Google OAuth',
      'GitHub Actions',
    ],
    liveUrl: 'https://invoicerapi.synbarra.com',
    repoUrl: 'https://github.com/hasanarofid/InvoiceRapi',
  },
  {
    slug: 'synbarra-speak',
    category: 'mobile',
    categoryLabel: 'Mobile & AI Coach',
    title: 'Synbarra Speak',
    role: 'Mobile & AI Backend Architect',
    status: 'Active Development',
    tagline:
      'AI-powered workplace English communication coach built with React Native and a unified Laravel API.',
    overview:
      'Synbarra Speak is a cross-platform mobile application focused on practical English communication for remote engineers, freelancers, and professionals working with international clients.',
    businessProblem:
      'Most language apps teach academic grammar out of context. Technical professionals need targeted practice for real scenarios such as replying to client inquiries, negotiating scope changes, and explaining project delays.',
    systemArchitecture:
      'Expo SDK 58 + React Native (TypeScript) mobile client communicating over HTTPS with the existing Synbarra Laravel 13 backend via versioned /api/v1/english-coach endpoints and Sanctum bearer authentication.',
    technicalContributions: [
      'Implemented server-side Google ID token verification (iss, aud, exp, sub) with explicit superadmin email allowlisting and Sanctum token issuance.',
      'Designed a 5-module workplace placement assessment that computes 4 independent skill scores (Business Writing, Listening, Speaking, Professional Vocabulary).',
      'Built a deterministic Learning Path Engine and 12-lesson Business Chat curriculum with a Vue Admin CMS for dynamic content management.',
      'Integrated Gemini AI server-side adapter with structured JSON output and deterministic heuristic fallback.',
    ],
    challengesAndSolutions: [
      {
        challenge:
          'Avoiding duplicate user identity systems while keeping AI API keys completely out of the mobile bundle.',
        solution:
          'Unified authentication on the existing Synbarra Laravel user model via Sanctum and isolated all Gemini API calls behind server-side Laravel service adapters.',
      },
      {
        challenge:
          'Android hardware back navigation closing the app prematurely and native Google Sign-In SHA-1 mismatches across Expo builds.',
        solution:
          'Implemented a centralized navigation history stack with Android BackHandler double-back exit guard and aligned the release APK signing keystore with Google Cloud OAuth credentials.',
      },
    ],
    stack: [
      'React Native',
      'Expo SDK 58',
      'TypeScript',
      'Laravel 13',
      'Laravel Sanctum',
      'Vue 3',
      'MySQL',
      'Gemini API',
    ],
    liveUrl: null,
    repoUrl: 'https://github.com/hasanarofid',
  },
  {
    slug: 'amtech-ev',
    category: 'mobile',
    categoryLabel: 'Field Operations Mobile',
    title: 'AMTECH EV Field & Fleet System',
    role: 'Full-Stack & Mobile Engineer',
    status: 'Deployed',
    tagline:
      'Field installer operations & GPS-verified service workflow mobile app for electric vehicle infrastructure.',
    overview:
      'Operational mobile application built with Expo Router and React Native to coordinate field technicians performing electric vehicle charger installations and maintenance.',
    businessProblem:
      'Field installation teams needed a reliable mobile workflow to verify on-site GPS coordinates, receive real-time job notifications, and submit installation reports directly to headquarters.',
    systemArchitecture:
      'Expo Router (TypeScript) mobile client communicating with a Laravel REST API backend, utilizing Expo Location for coordinate verification, Expo Notifications for push alerts, and arm64-v8a Gradle release builds.',
    technicalContributions: [
      'Implemented GPS location capture and permission workflows using expo-location for on-site verification.',
      'Integrated push notification handling via expo-notifications and Google Services configuration.',
      'Configured Expo prebuild and Gradle release build pipelines targeting arm64-v8a Android devices.',
    ],
    challengesAndSolutions: [
      {
        challenge:
          'Ensuring reliable mobile execution and clean native Android APK builds across Expo SDK upgrades.',
        solution:
          'Structured explicit Android permissions, config plugins, and repeatable prebuild + Gradle release scripts.',
      },
    ],
    stack: [
      'React Native',
      'Expo Router',
      'TypeScript',
      'Axios',
      'Expo Location',
      'Expo Notifications',
      'Laravel API',
    ],
    liveUrl: null,
    repoUrl: 'https://github.com/hasanarofid',
  },
  {
    slug: 'synbarra-platform',
    category: 'enterprise',
    categoryLabel: 'Core Platform & CMS',
    title: 'Synbarra Platform & Content Hub',
    role: 'Principal Full-Stack Engineer',
    status: 'Live in Production',
    tagline:
      'Modular Laravel + Vue platform uniting product showcase, lead CRM, API gateway, and SEO/GEO infrastructure.',
    overview:
      'Core web and API platform powering Synbarra Technologies, serving product catalogs, consultation lead capture, automated article scheduling, and backend APIs for mobile applications.',
    businessProblem:
      'Needed a unified, maintainable platform capable of serving public SEO/GEO-optimized pages, internal operations CRM, and mobile APIs without fragmenting databases or deployment pipelines.',
    systemArchitecture:
      'Laravel 13 modular monolith with Inertia.js + Vue 3 frontend, MySQL database, Laravel Scheduler cron pipelines, and Nginx reverse proxy with SSL termination on Ubuntu VPS.',
    technicalContributions: [
      'Built dynamic XML sitemaps (/sitemap.xml), Schema.org JSON-LD structured data, and /llms.txt for AI search crawlers.',
      'Configured Laravel Scheduler cron jobs for automated daily content publishing and admin analytics dashboards.',
      'Enforced canonical URL normalization and Nginx 301 redirects (www to apex) for clean Search Console indexing.',
    ],
    challengesAndSolutions: [
      {
        challenge:
          'A legacy static public/sitemap.xml file intercepted Nginx routing and prevented dynamic article/product URLs from being indexed.',
        solution:
          'Removed the static artifact, routed /sitemap.xml dynamically through SynbarraController, and added Nginx 301 host canonicalization.',
      },
    ],
    stack: [
      'PHP 8.3',
      'Laravel 13',
      'Vue 3',
      'Inertia.js',
      'MySQL',
      'Nginx',
      'Linux VPS',
      'GitHub Actions',
    ],
    liveUrl: 'https://synbarra.com',
    repoUrl: 'https://github.com/hasanarofid',
  },
];
