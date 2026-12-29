<script setup>
import { onMounted, ref } from 'vue';
import GrowthNotifications from '@/Components/GrowthNotifications.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { 
  LayoutDashboard, 
  Settings as SettingsIcon, 
  ShoppingBag, 
  ShoppingCart,
  ExternalLink,
  Menu, 
  X, 
  LogOut, 
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  ListTodo,
  Users,
  BarChart3,
  Grid3x3,
  Target,
  CheckSquare,
  Flame,
  TrendingUp,
  Wallet,
  BookOpen,
  CalendarCheck,
  CalendarRange,
  FileBarChart2,
  Sliders,
  Sun,
  Moon
} from '@lucide/vue';

const page = usePage();
const user = page.props.auth.user;

const isSidebarOpen = ref(false);
const isSidebarCollapsed = ref(false);
const isUserMenuOpen = ref(false);
const isDarkMode = ref(false);

onMounted(() => {
  const saved = localStorage.getItem('synbarra_theme');
  if (saved === 'dark') {
    isDarkMode.value = true;
    document.documentElement.classList.add('dark');
  }
});

const toggleDarkMode = () => {
  isDarkMode.value = !isDarkMode.value;
  if (isDarkMode.value) {
    document.documentElement.classList.add('dark');
    localStorage.setItem('synbarra_theme', 'dark');
  } else {
    document.documentElement.classList.remove('dark');
    localStorage.setItem('synbarra_theme', 'light');
  }
};

const navigation = [
  { name: 'Dashboard', href: route('admin.dashboard'), icon: LayoutDashboard, current: route().current('admin.dashboard') },
  { name: 'Roadmap Sprint 30 Hari', href: route('admin.roadmap.index'), icon: ListTodo, current: route().current('admin.roadmap.*') },
  { name: 'Leads & Prospek', href: route('admin.leads.index'), icon: Users, current: route().current('admin.leads.*') },
  { name: 'Katalog Produk', href: route('admin.products.index'), icon: ShoppingBag, current: route().current('admin.products.*') },
  { name: 'Pesanan Masuk (OMS)', href: route('admin.orders.index'), icon: ShoppingCart, current: route().current('admin.orders.*') },
  { name: 'GEO & SEO Trafik', href: route('admin.seo-geo.index'), icon: BarChart3, current: route().current('admin.seo-geo.*') },
  { name: 'Synbarra Speak CMS', href: route('admin.english-coach.index'), icon: ListTodo, current: route().current('admin.english-coach.*') },
  { name: 'Pengaturan Toko', href: route('admin.settings.index'), icon: SettingsIcon, current: route().current('admin.settings.*') },
];

const growthNavigation = [
  { name: 'Dashboard', href: route('admin.growth.dashboard'), icon: LayoutDashboard, current: route().current('admin.growth.dashboard') },
  { name: 'Daily Execution', href: route('admin.growth.daily'), icon: CalendarCheck, current: route().current('admin.growth.daily*') },
  { name: 'Mandala Chart', href: route('admin.growth.mandala'), icon: Grid3x3, current: route().current('admin.growth.mandala*') },
  { name: 'Goals & Targets', href: route('admin.growth.goals'), icon: Target, current: route().current('admin.growth.goals*') },
  { name: 'Action Plans', href: route('admin.growth.tasks'), icon: CheckSquare, current: route().current('admin.growth.tasks*') },
  { name: 'Habits Tracker', href: route('admin.growth.habits'), icon: Flame, current: route().current('admin.growth.habits*') },
  { name: 'Progress Tracking', href: route('admin.growth.progress'), icon: TrendingUp, current: route().current('admin.growth.progress*') },
  { name: 'Financial Freedom', href: route('admin.growth.finance'), icon: Wallet, current: route().current('admin.growth.finance*') },
  { name: 'Journal', href: route('admin.growth.journal'), icon: BookOpen, current: route().current('admin.growth.journal*') },
  { name: 'Weekly Review', href: route('admin.growth.reviews.weekly'), icon: CalendarCheck, current: route().current('admin.growth.reviews.weekly') },
  { name: 'Monthly Review', href: route('admin.growth.reviews.monthly'), icon: CalendarRange, current: route().current('admin.growth.reviews.monthly') },
  { name: 'Reports', href: route('admin.growth.reports'), icon: FileBarChart2, current: route().current('admin.growth.reports*') },
  { name: 'Settings', href: route('admin.growth.settings'), icon: Sliders, current: route().current('admin.growth.settings*') },
];

const logout = () => {
  router.post(route('logout'));
};
</script>

<template>
  <div class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 font-sans antialiased relative selection:bg-teal-600 selection:text-white">
    <!-- Mobile Sidebar Backdrop -->
    <div 
      v-if="isSidebarOpen" 
      @click="isSidebarOpen = false" 
      class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs lg:hidden transition-opacity"
    ></div>

    <!-- Sidebar for Mobile and Desktop -->
    <aside 
      :class="[
        isSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        isSidebarCollapsed ? 'lg:w-20' : 'lg:w-72',
        'fixed top-0 bottom-0 left-0 z-50 w-72 bg-white dark:bg-slate-900 border-r border-slate-200/80 dark:border-slate-800 transition-all duration-300 ease-in-out lg:fixed flex flex-col justify-between shadow-xs'
      ]"
    >
      <div class="flex flex-col min-h-0 flex-1">
        <!-- Sidebar Header / Logo -->
        <div :class="[isSidebarCollapsed ? 'lg:px-0 lg:justify-center' : 'px-6 justify-between', 'flex items-center h-16 shrink-0 border-b border-slate-200/80 dark:border-slate-800']">
          <Link :href="route('admin.dashboard')" class="flex items-center gap-3 min-w-0">
            <div class="p-1 bg-[#01232B] rounded-lg shadow-2xs shrink-0 flex items-center justify-center">
              <img src="/icons/icon-192.png" alt="Synbarra" class="w-7 h-7 object-contain" />
            </div>
            <div :class="[isSidebarCollapsed ? 'lg:hidden' : 'block', 'transition-opacity duration-300 min-w-0']">
              <h1 class="text-sm font-extrabold tracking-tight text-[#01232B] dark:text-white uppercase">
                SYNBARRA <span class="text-[#04D2C5]">ADMIN</span>
              </h1>
              <p class="text-[10px] text-[#04D2C5] font-semibold tracking-wide truncate">Technologies Panel</p>
            </div>
          </Link>
          <button 
            @click="isSidebarOpen = false" 
            class="p-2 text-slate-400 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 lg:hidden"
          >
            <X class="w-5 h-5" />
          </button>
        </div>

        <!-- Navigation Links -->
        <nav class="px-3 py-4 space-y-1 overflow-y-auto flex-1">
          <p v-if="!isSidebarCollapsed" class="px-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
            Synbarra Business
          </p>
          <Link 
            v-for="item in navigation" 
            :key="item.name" 
            :href="item.href"
            :class="[
              item.current 
                ? 'bg-[#01232B] text-[#00F1DE] border-r-4 border-[#00F1DE] font-bold shadow-xs' 
                : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white border-r-4 border-transparent font-medium',
              isSidebarCollapsed ? 'lg:justify-center lg:px-0' : 'px-4',
              'group flex items-center py-2.5 text-sm rounded-l-xl transition-all duration-200'
            ]"
            :title="isSidebarCollapsed ? item.name : ''"
          >
            <component 
              :is="item.icon" 
              :class="[
                item.current ? 'text-[#00F1DE]' : 'text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200',
                isSidebarCollapsed ? 'lg:mr-0' : 'mr-3',
                'h-4 w-4 flex-shrink-0 transition-transform duration-200 group-hover:scale-105'
              ]" 
            />
            <span :class="[isSidebarCollapsed ? 'lg:hidden' : 'block', 'whitespace-nowrap']">{{ item.name }}</span>
          </Link>

          <div class="pt-4 pb-1">
            <p v-if="!isSidebarCollapsed" class="px-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-teal-600 dark:text-[#04D2C5]">
              Personal Growth OS
            </p>
            <div v-else class="mx-3 border-t border-slate-200 dark:border-slate-800"></div>
          </div>

          <Link 
            v-for="item in growthNavigation" 
            :key="'growth-' + item.name" 
            :href="item.href"
            :class="[
              item.current 
                ? 'bg-[#01232B] text-[#00F1DE] border-r-4 border-[#00F1DE] font-bold shadow-xs' 
                : 'text-slate-600 dark:text-slate-300 hover:bg-teal-50/70 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white border-r-4 border-transparent font-medium',
              isSidebarCollapsed ? 'lg:justify-center lg:px-0' : 'px-4',
              'group flex items-center py-2 text-[13px] rounded-l-xl transition-all duration-200'
            ]"
            :title="isSidebarCollapsed ? item.name : ''"
          >
            <component 
              :is="item.icon" 
              :class="[
                item.current ? 'text-[#00F1DE]' : 'text-slate-400 group-hover:text-teal-600 dark:group-hover:text-[#04D2C5]',
                isSidebarCollapsed ? 'lg:mr-0' : 'mr-3',
                'h-4 w-4 flex-shrink-0 transition-transform duration-200 group-hover:scale-105'
              ]" 
            />
            <span :class="[isSidebarCollapsed ? 'lg:hidden' : 'block', 'whitespace-nowrap']">{{ item.name }}</span>
          </Link>
        </nav>
      </div>

      <!-- Sidebar Footer / Template Owner & Profile -->
      <div :class="[isSidebarCollapsed ? 'lg:p-2' : 'p-4', 'border-t border-slate-200/80 bg-slate-50/60']">
        <!-- Storefront Quick Link -->
        <div v-if="!isSidebarCollapsed" class="mb-3">
          <a
            href="/"
            target="_blank"
            class="w-full flex items-center justify-center gap-2 py-2 px-3 text-xs font-semibold rounded-xl bg-[#01232B] text-white hover:text-[#00F1DE] border border-transparent hover:border-[#00F1DE]/40 transition"
          >
            <ExternalLink class="w-3.5 h-3.5 text-[#00F1DE]" />
            <span>Kunjungi Website</span>
          </a>
        </div>

        <div :class="[isSidebarCollapsed ? 'lg:px-0 lg:justify-center' : 'px-1 justify-between', 'mb-3 flex items-center text-[10px] text-slate-400 font-semibold uppercase tracking-wider']">
          <div v-if="!isSidebarCollapsed" class="flex items-center gap-1">
            <a href="https://synbarra.com" target="_blank" class="text-slate-500 hover:text-[#01232B] transition-colors normal-case">
              Synbarra Technologies &bull; 2026
            </a>
          </div>
          <!-- Collapse Toggle for Desktop -->
          <div class="hidden lg:block">
            <button 
              @click="isSidebarCollapsed = !isSidebarCollapsed"
              class="p-1 bg-white hover:bg-slate-100 border border-slate-200 rounded-md text-slate-400 hover:text-slate-700 transition cursor-pointer"
              title="Toggle Sidebar"
            >
              <ChevronLeft v-if="!isSidebarCollapsed" class="w-3.5 h-3.5" />
              <ChevronRight v-else class="w-3.5 h-3.5" />
            </button>
          </div>
        </div>

        <!-- User Profile -->
        <div :class="[isSidebarCollapsed ? 'lg:px-0 lg:justify-center' : 'px-1 gap-2.5', 'flex items-center pt-2.5 border-t border-slate-200/60']">
          <div class="w-8 h-8 rounded-full bg-blue-50 flex items-center justify-center font-bold text-blue-600 border border-blue-200 shrink-0 text-xs">
            {{ user.name.charAt(0).toUpperCase() }}
          </div>
          <div :class="[isSidebarCollapsed ? 'lg:hidden' : 'block', 'flex-1 min-w-0']">
            <p class="text-xs font-bold text-slate-800 truncate">{{ user.name }}</p>
            <p class="text-[10px] text-slate-500 truncate">{{ user.email }}</p>
          </div>
          <button 
            :class="[isSidebarCollapsed ? 'lg:hidden' : 'block']"
            @click="logout" 
            title="Keluar"
            class="p-1.5 text-slate-400 rounded-lg hover:bg-rose-50 hover:text-rose-600 transition-colors cursor-pointer"
          >
            <LogOut class="w-4 h-4" />
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div 
      :class="[
        isSidebarCollapsed ? 'lg:pl-20' : 'lg:pl-72',
        'flex flex-col min-h-screen transition-all duration-300 ease-in-out'
      ]"
    >
      <!-- Top header bar (Sticky Clean Glassmorphic) -->
      <header class="flex items-center justify-between h-16 px-4 md:px-8 border-b border-slate-200/80 dark:border-slate-800 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md sticky top-0 z-30 shadow-2xs">
        <div class="flex items-center gap-4 flex-1 max-w-md">
          <button 
            @click="isSidebarOpen = true" 
            class="p-2 text-slate-500 rounded-lg hover:bg-slate-100 hover:text-slate-800 lg:hidden"
            aria-label="Toggle Menu"
          >
            <Menu class="w-5 h-5" />
          </button>
          
          <div class="hidden sm:flex items-center gap-2">
            <span class="text-xs font-semibold text-slate-400">Panel:</span>
            <span class="text-xs font-bold text-slate-800">{{ user.name }}</span>
            <span class="text-[10px] px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold border border-blue-200/60">
              Verified Merchant
            </span>
          </div>
        </div>

        <!-- Right Header Elements -->
        <div class="flex items-center gap-2 sm:gap-3">
          <!-- Light/Dark Toggle -->
          <GrowthNotifications v-if="route().current('admin.growth.*')" />
          <button
            @click="toggleDarkMode"
            type="button"
            class="p-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition"
            :title="isDarkMode ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
          >
            <Sun v-if="isDarkMode" class="w-4 h-4 text-amber-400" />
            <Moon v-else class="w-4 h-4" />
          </button>
          <!-- Server Status Indicator -->
          <div class="hidden xs:flex items-center gap-1.5 px-3 py-1 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-full text-[10px] font-bold uppercase tracking-wider">
            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
            System Live
          </div>

          <!-- Direct Storefront Button -->
          <a
            href="/"
            target="_blank"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition shadow-xs"
          >
            <span>Toko Online</span>
            <ExternalLink class="w-3.5 h-3.5" />
          </a>

          <!-- Profile dropdown -->
          <div class="relative">
            <button 
              @click="isUserMenuOpen = !isUserMenuOpen"
              class="flex items-center gap-2 p-1 sm:px-2.5 sm:py-1.5 rounded-xl hover:bg-slate-100 border border-transparent hover:border-slate-200 transition-all text-slate-700"
            >
              <div class="w-7 h-7 rounded-lg bg-blue-50 border border-blue-200 text-blue-700 font-bold flex items-center justify-center text-xs">
                {{ user.name.charAt(0).toUpperCase() }}
              </div>
              <ChevronDown class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': isUserMenuOpen }" />
            </button>
            <div 
              v-if="isUserMenuOpen" 
              @click="isUserMenuOpen = false" 
              class="fixed inset-0 z-10"
            ></div>
            <div 
              v-if="isUserMenuOpen" 
              class="absolute right-0 mt-2 w-48 rounded-2xl bg-white border border-slate-200 shadow-xl py-1.5 z-20 overflow-hidden transform origin-top-right transition-all"
            >
              <Link 
                :href="route('profile.edit')" 
                class="block px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
              >
                Pengaturan Akun
              </Link>
              <button 
                @click="logout" 
                class="w-full text-left block px-4 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors border-t border-slate-100"
              >
                Keluar
              </button>
            </div>
          </div>
        </div>
      </header>

      <!-- Main Panel Page -->
      <main class="flex-1 p-4 sm:p-6 md:p-8 bg-slate-50 dark:bg-slate-950">
        <!-- Toast Notification Alert -->
        <div v-if="$page.props.flash?.success" class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between shadow-2xs">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span class="text-xs sm:text-sm font-semibold">{{ $page.props.flash.success }}</span>
          </div>
        </div>
        <div v-if="$page.props.flash?.error" class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl flex items-center justify-between shadow-2xs">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
            <span class="text-xs sm:text-sm font-semibold">{{ $page.props.flash.error }}</span>
          </div>
        </div>

        <slot />
      </main>
    </div>
  </div>
</template>
