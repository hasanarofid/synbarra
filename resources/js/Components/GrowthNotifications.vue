<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, X } from '@lucide/vue';

const open = ref(false);
const userId = usePage().props.auth.user.id;
const browserEnabled = ref(false);
const inbox = ref({ items: [], unread: 0 });
const error = ref('');
const busy = ref(false);
let timer;

async function refresh() {
  if (document.hidden) return;
  try {
    inbox.value = (await window.axios.get(route('admin.growth.notifications'))).data;
    browserEnabled.value = window.Notification?.permission === 'granted' && !!localStorage.getItem(`growth-browser-${userId}`);
    if (!browserEnabled.value) return;
    for (const item of inbox.value.items.filter(row => row.notify)) {
      const { data } = await window.axios.post(route('admin.growth.notifications.claim', item.id));
      if (!data.claimed) continue;
      const options = { body: item.title, tag: `growth-${item.id}`, icon: '/favicon.png' };
      const worker = await navigator.serviceWorker?.getRegistration('/admin/growth/');
      if (worker) await worker.showNotification('Synbarra', options);
      else new Notification('Synbarra', options);
    }
  } catch { error.value = 'Notifikasi belum tersedia. Coba lagi.'; }
}

async function enable() {
  busy.value = true;
  error.value = '';
  try {
    if (!window.Notification || await Notification.requestPermission() !== 'granted') {
      error.value = 'Izin browser tidak tersedia. Pengingat tetap ada di sini.';
      return;
    }
    localStorage.setItem(`growth-browser-${userId}`, '1');
    browserEnabled.value = true;
    if (navigator.serviceWorker && window.PushManager && inbox.value.public_key) {
      const worker = await navigator.serviceWorker.register('/growth-sw.js', { scope: '/admin/growth/' });
      const sub = await worker.pushManager.getSubscription() || await worker.pushManager.subscribe({
        userVisibleOnly: true, applicationServerKey: inbox.value.public_key,
      });
      await window.axios.put(route('admin.growth.reminders.subscription'), { endpoint: sub.endpoint });
    }
    await refresh();
  } catch { error.value = 'Push gagal. Pengingat tetap tersedia di aplikasi.'; }
  finally { busy.value = false; }
}

async function disable() {
  try {
    localStorage.removeItem(`growth-browser-${userId}`);
    browserEnabled.value = false;
    await window.axios.put(route('admin.growth.reminders.subscription'), { endpoint: null });
    const worker = await navigator.serviceWorker?.getRegistration('/admin/growth/');
    const sub = await worker?.pushManager.getSubscription();
    await sub?.unsubscribe();
    await refresh();
  } catch { error.value = 'Gagal menonaktifkan push.'; }
}

async function read(item) {
  try {
    await window.axios.patch(route('admin.growth.notifications.read', item.id));
    await refresh();
  } catch { error.value = 'Gagal menandai sudah dibaca.'; }
}

onMounted(() => {
  refresh();
  timer = setInterval(refresh, 60000);
  document.addEventListener('visibilitychange', refresh);
});
onUnmounted(() => {
  clearInterval(timer);
  document.removeEventListener('visibilitychange', refresh);
});
</script>

<template>
  <button type="button" aria-label="Pusat notifikasi" :aria-expanded="open" class="relative rounded-xl border p-2 dark:border-slate-700" @click="open = !open; refresh()">
    <Bell class="h-4 w-4" />
    <span v-if="inbox.unread" class="absolute -right-1 -top-1 rounded-full bg-rose-600 px-1 text-[10px] text-white">{{ inbox.unread }}</span>
  </button>
  <section v-if="open" class="absolute right-3 top-14 z-50 max-h-[75dvh] w-[min(92vw,360px)] overflow-auto rounded-2xl border bg-white p-4 shadow-xl dark:border-slate-700 dark:bg-slate-900" @keydown.esc="open = false">
    <div class="flex items-center justify-between"><h2 class="font-bold">Pengingat</h2><button aria-label="Tutup" @click="open = false"><X class="h-4 w-4" /></button></div>
    <button class="my-3 text-sm font-bold text-teal-700 dark:text-teal-300" :disabled="busy" @click="inbox.push_enabled || browserEnabled ? disable() : enable()">
      {{ inbox.push_enabled ? 'Matikan Web Push' : browserEnabled ? 'Matikan notifikasi browser' : inbox.public_key ? 'Aktifkan Web Push' : 'Izinkan notifikasi saat tab terbuka' }}
    </button>
    <p v-if="error" role="alert" class="text-xs text-rose-600">{{ error }}</p>
    <p v-if="!inbox.items.length" class="py-3 text-sm text-slate-500">Belum ada pengingat.</p>
    <button v-for="item in inbox.items" :key="item.id" class="flex w-full justify-between border-t py-3 text-left text-sm dark:border-slate-700" @click="read(item)">
      <span :class="item.read ? 'text-slate-500' : 'font-bold'">{{ item.title }}</span><span class="text-xs">{{ item.time }}</span>
    </button>
    <Link class="mt-2 block text-sm font-bold text-teal-700 dark:text-teal-300" :href="route('admin.growth.daily')" @click="open = false">Buka Daily Execution</Link>
  </section>
</template>