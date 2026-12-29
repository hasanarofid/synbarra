self.addEventListener('push', event => {
  event.waitUntil(self.registration.showNotification('Synbarra · Personal Growth', {
    body: 'Ada pengingat baru. Buka Daily Execution untuk melihat jadwal.',
    icon: '/favicon.png', tag: 'growth-reminder',
  }));
});

self.addEventListener('notificationclick', event => {
  event.notification.close();
  event.waitUntil(self.clients.openWindow('/admin/growth/daily'));
});