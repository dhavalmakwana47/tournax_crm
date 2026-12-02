import { onMounted, onUnmounted, ref, toValue, watch } from 'vue';
import axios from 'axios';
import Pusher from 'pusher-js';
import { router } from '@inertiajs/vue3';

export function urlBase64ToUint8Array(base64String) {
  const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
  const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
  const rawData = window.atob(base64);
  const outputArray = new Uint8Array(rawData.length);

  for (let i = 0; i < rawData.length; i += 1) {
    outputArray[i] = rawData.charCodeAt(i);
  }

  return outputArray;
}

export async function getWebPushSubscription() {
  if (
    typeof window === 'undefined'
    || !('serviceWorker' in navigator)
    || !('PushManager' in window)
  ) {
    return null;
  }

  const registration = await navigator.serviceWorker.register('/sw.js');
  await navigator.serviceWorker.ready;

  return registration.pushManager.getSubscription();
}

export async function syncWebPushSubscription(vapidPublicKey) {
  if (
    !vapidPublicKey
    || typeof window === 'undefined'
    || !('serviceWorker' in navigator)
    || !('PushManager' in window)
    || window.Notification?.permission !== 'granted'
  ) {
    return false;
  }

  const registration = await navigator.serviceWorker.register('/sw.js');
  await navigator.serviceWorker.ready;

  let subscription = await registration.pushManager.getSubscription();
  if (!subscription) {
    subscription = await registration.pushManager.subscribe({
      userVisibleOnly: true,
      applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
    });
  }

  const json = subscription.toJSON();
  if (!json?.endpoint || !json?.keys?.p256dh || !json?.keys?.auth) {
    return false;
  }

  await axios.post('/player/push-subscriptions', {
    endpoint: json.endpoint,
    public_key: json.keys.p256dh,
    auth_token: json.keys.auth,
    content_encoding: 'aes128gcm',
  });

  window.dispatchEvent(new CustomEvent('tournax:webpush-synced', { detail: { subscribed: true } }));

  return true;
}

export async function unsubscribeWebPush() {
  try {
    const subscription = await getWebPushSubscription();
    if (!subscription) {
      return;
    }

    const endpoint = subscription.endpoint;
    await Promise.allSettled([
      axios.delete('/player/push-subscriptions', { data: { endpoint } }),
      subscription.unsubscribe(),
    ]);
    window.dispatchEvent(new CustomEvent('tournax:webpush-synced', { detail: { subscribed: false } }));
  } catch {
    // Never block sign-out if Service Worker cleanup fails
  }
}

export function triggerBrowserNotification({ title, body, actionUrl, tag }) {
  if (
    typeof window === 'undefined'
    || !('Notification' in window)
    || window.Notification.permission !== 'granted'
  ) {
    return false;
  }

  try {
    const alert = new window.Notification(title || 'TournaX Update', {
      body: body || '',
      icon: '/icon-192.png',
      badge: '/favicon-32x32.png',
      tag: tag || undefined,
      requireInteraction: false,
    });
    alert.onclick = () => {
      window.focus();
      alert.close();
      if (actionUrl) {
        router.visit(actionUrl);
      }
    };
    return true;
  } catch {
    return false;
  }
}

export function usePusherNotifications({ userId, initialUnreadCount = 0, pusherConfig }) {
  const notifications = ref([]);
  const unreadCount = ref(Number(initialUnreadCount) || 0);
  const connectionStatus = ref('idle');
  const loading = ref(false);
  const liveToast = ref(null);
  const webPushSubscribed = ref(false);
  const browserPermission = ref(
    typeof window !== 'undefined' && 'Notification' in window
      ? window.Notification.permission
      : 'unsupported',
  );

  let pusher = null;
  let channel = null;
  let toastTimer = null;

  async function fetchInbox() {
    if (!userId) return;
    loading.value = true;
    try {
      const { data } = await axios.get('/player/notifications/feed');
      notifications.value = Array.isArray(data.notifications) ? data.notifications.slice(0, 10) : [];
      unreadCount.value = Number(data.unreadCount ?? 0);
    } catch {
      // Keep existing state cleanly on transient error
    } finally {
      loading.value = false;
    }
  }

  async function markRead(notificationId) {
    const target = notifications.value.find((item) => item.id === notificationId);
    if (target && !target.isRead) {
      target.isRead = true;
      unreadCount.value = Math.max(0, unreadCount.value - 1);
    }
    try {
      const { data } = await axios.patch(`/player/notifications/${notificationId}/read`);
      if (typeof data?.unreadCount === 'number') {
        unreadCount.value = data.unreadCount;
      }
    } catch {
      // Non-blocking
    }
  }

  async function markAllRead() {
    notifications.value.forEach((item) => {
      item.isRead = true;
    });
    unreadCount.value = 0;
    try {
      await axios.post('/player/notifications/read-all');
    } catch {
      // Non-blocking
    }
  }

  async function enableBrowserNotifications() {
    if (typeof window === 'undefined' || !('Notification' in window)) {
      browserPermission.value = 'unsupported';
      return 'unsupported';
    }
    try {
      const result = await window.Notification.requestPermission();
      browserPermission.value = result;
      return result;
    } catch {
      return browserPermission.value;
    }
  }

  function dismissToast() {
    liveToast.value = null;
    if (toastTimer) {
      clearTimeout(toastTimer);
      toastTimer = null;
    }
  }

  function showNativeNotification(payload) {
    const config = toValue(pusherConfig);
    if (!config?.browser_alerts_enabled) {
      return;
    }

    triggerBrowserNotification({
      title: payload.title || 'TournaX Update',
      body: payload.message || '',
      actionUrl: payload.actionUrl,
      tag: payload.id ? `tournax-notif-${payload.id}` : undefined,
    });
  }

  function handleIncomingNotification(payload) {
    if (!payload) return;
    if (!notifications.value.some((item) => item.id === payload.id)) {
      notifications.value.unshift(payload);
      notifications.value = notifications.value.slice(0, 10);
      unreadCount.value += 1;
    }

    window.dispatchEvent(new CustomEvent('tournax:notification-received', { detail: payload }));

    liveToast.value = payload;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      liveToast.value = null;
    }, 7000);

    showNativeNotification(payload);
  }

  function handleExternalSync(event) {
    if (typeof event?.detail?.unreadCount === 'number') {
      unreadCount.value = event.detail.unreadCount;
    } else {
      fetchInbox();
    }
  }

  function disconnectPusher() {
    if (channel) {
      channel.unbind_all();
      channel = null;
    }
    if (pusher) {
      pusher.unsubscribe(`private-player.user.${userId}`);
      pusher.disconnect();
      pusher = null;
    }
  }

  function subscribePusher() {
    const config = toValue(pusherConfig);
    if (!config?.enabled || !config?.key || !userId) {
      disconnectPusher();
      connectionStatus.value = 'polling';
      return;
    }

    if (pusher) {
      return;
    }

    const csrfToken = typeof document !== 'undefined'
      ? document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      : '';

    connectionStatus.value = 'connecting';
    pusher = new Pusher(config.key, {
      cluster: config.cluster || 'ap2',
      forceTLS: true,
      channelAuthorization: {
        endpoint: '/broadcasting/auth',
        transport: 'ajax',
        headers: {
          'X-CSRF-TOKEN': csrfToken,
          Accept: 'application/json',
        },
      },
    });

    pusher.connection.bind('connected', () => {
      connectionStatus.value = 'connected';
    });
    pusher.connection.bind('disconnected', () => {
      connectionStatus.value = 'disconnected';
    });
    pusher.connection.bind('error', () => {
      connectionStatus.value = 'error';
    });

    channel = pusher.subscribe(`private-player.user.${userId}`);
    channel.bind('player.notification.created', handleIncomingNotification);
  }

  function handleWebPushSynced(event) {
    webPushSubscribed.value = Boolean(event?.detail?.subscribed);
  }

  async function initWebPush() {
    const config = toValue(pusherConfig);
    if (!config?.webpush_enabled || !config?.vapid_public_key) {
      return;
    }
    try {
      webPushSubscribed.value = await syncWebPushSubscription(config.vapid_public_key);
    } catch {
      // Non-blocking fallback when permission not granted or browser blocks SW
    }
  }

  watch(
    () => {
      const config = toValue(pusherConfig);
      return [Boolean(config?.enabled), config?.key, config?.cluster];
    },
    () => {
      subscribePusher();
    },
  );

  watch(
    () => {
      const config = toValue(pusherConfig);
      return [Boolean(config?.webpush_enabled), config?.vapid_public_key];
    },
    () => {
      initWebPush();
    },
  );

  onMounted(() => {
    fetchInbox();
    subscribePusher();
    initWebPush();
    window.addEventListener('tournax:notifications-sync', handleExternalSync);
    window.addEventListener('tournax:webpush-synced', handleWebPushSynced);
  });

  onUnmounted(() => {
    window.removeEventListener('tournax:notifications-sync', handleExternalSync);
    window.removeEventListener('tournax:webpush-synced', handleWebPushSynced);
    if (toastTimer) clearTimeout(toastTimer);
    disconnectPusher();
  });

  return {
    notifications,
    unreadCount,
    connectionStatus,
    loading,
    liveToast,
    browserPermission,
    webPushSubscribed,
    fetchInbox,
    markRead,
    markAllRead,
    enableBrowserNotifications,
    dismissToast,
  };
}
