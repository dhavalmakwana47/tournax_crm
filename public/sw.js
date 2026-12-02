self.addEventListener('install', () => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

self.addEventListener('push', (event) => {
  let payload = {};
  if (event.data) {
    try {
      payload = event.data.json();
    } catch {
      payload = {
        title: 'TournaX Update',
        message: event.data.text(),
      };
    }
  }

  const title = payload.title || 'TournaX Update';
  const targetUrl = payload.actionUrl || '/player/notifications';

  const options = {
    body: payload.message || '',
    icon: '/icon-192.png',
    badge: '/favicon-32x32.png',
    tag: payload.tag || (payload.id ? `tournax-notif-${payload.id}` : 'tournax-update'),
    renotify: false,
    data: {
      url: targetUrl,
      notificationId: payload.id || null,
    },
  };

  event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();

  const relativePath = event.notification.data?.url || '/player/notifications';
  const targetUrl = new URL(relativePath, self.location.origin).href;

  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
      for (const client of windowClients) {
        if (new URL(client.url).origin === self.location.origin) {
          if (typeof client.navigate === 'function') {
            return client.navigate(targetUrl).then((navigated) => (navigated || client).focus());
          }
          return client.focus();
        }
      }

      return self.clients.openWindow(targetUrl);
    }),
  );
});

