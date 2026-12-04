<template>
  <Head title="Notifications" />

  <PlayerLayout>
    <template #title>Notifications</template>
    <template #subtitle>All live alerts for your squad entries, room credentials, match schedules, and results.</template>

    <template #actions>
      <div class="flex flex-wrap items-center gap-2.5">
        <button
          v-if="browserAlertsEnabled && browserPermission === 'default'"
          type="button"
          @click="enableBrowserNotifications"
          :disabled="subscribingPush"
          class="bg-slate-900 hover:bg-slate-800 border border-slate-700 text-cyan-300 text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all cursor-pointer inline-flex items-center gap-1.5 disabled:opacity-50"
        >
          <i class="bi bi-bell-plus"></i>{{ webPushEnabled ? 'Enable Desktop & Background Alerts' : 'Enable Desktop Alerts' }}
        </button>

        <div
          v-else-if="browserAlertsEnabled && browserPermission === 'granted'"
          class="flex flex-wrap items-center gap-2"
        >
          <button
            v-if="webPushEnabled && !webPushSubscribed"
            type="button"
            @click="activateBackgroundPush"
            :disabled="subscribingPush"
            class="bg-cyan-500/15 hover:bg-cyan-500/25 border border-cyan-500/35 text-cyan-300 text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all cursor-pointer inline-flex items-center gap-1.5 disabled:opacity-50"
          >
            <i class="bi bi-broadcast"></i>{{ subscribingPush ? 'Enabling...' : 'Enable Closed-Tab Push' }}
          </button>

          <button
            type="button"
            @click="sendTestDesktopAlert"
            :disabled="testingPush"
            class="bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 text-emerald-300 text-xs font-bold px-3.5 py-2.5 rounded-xl transition-all cursor-pointer inline-flex items-center gap-1.5 disabled:opacity-50"
            title="Send a sample OS desktop/background popup notification"
          >
            <i class="bi bi-display"></i>{{ testingPush ? 'Sending...' : (webPushSubscribed ? 'Test Background Push' : 'Test Desktop Alert') }}
          </button>
        </div>

        <span
          v-else-if="browserAlertsEnabled && browserPermission === 'denied'"
          class="bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs font-semibold px-3 py-2 rounded-xl inline-flex items-center gap-1.5"
          title="Open your browser site settings (lock/tune icon in address bar) and set Notifications to Allow"
        >
          <i class="bi bi-slash-circle"></i>Desktop Alerts Blocked in Browser
        </span>

        <span
          v-else-if="browserAlertsEnabled && browserPermission === 'unsupported'"
          class="bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs font-semibold px-3 py-2 rounded-xl inline-flex items-center gap-1.5"
        >
          <i class="bi bi-shield-exclamation"></i>Desktop Alerts Require HTTPS or localhost
        </span>

        <span
          v-else-if="!browserAlertsEnabled"
          class="bg-slate-900 border border-slate-800 text-slate-400 text-xs font-semibold px-3 py-2 rounded-xl inline-flex items-center gap-1.5"
        >
          <i class="bi bi-bell-slash"></i>Desktop Alerts Disabled by Admin
        </span>

        <button
          v-if="unreadCount > 0"
          type="button"
          @click="markAllAsRead"
          :disabled="markingAll"
          class="bg-cyan-500 hover:bg-cyan-400 active:scale-95 disabled:opacity-50 text-slate-950 text-xs font-extrabold px-4 py-2.5 rounded-xl transition-all cursor-pointer shadow-lg shadow-cyan-500/10 inline-flex items-center gap-1.5"
        >
          <i class="bi bi-check2-all"></i>
          <span>{{ markingAll ? 'Marking...' : 'Mark All as Read' }}</span>
        </button>
      </div>
    </template>

    <div class="space-y-6">
      <!-- Summary & Legend Bar -->
      <div class="bg-slate-900/60 border border-slate-800/80 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
          <span class="px-3 py-1.5 rounded-xl bg-cyan-500/15 border border-cyan-500/35 text-xs font-extrabold text-cyan-300 tabular-nums">
            {{ unreadCount }} Unread
          </span>
          <span
            v-if="pagination.total > 0"
            class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-xs font-semibold text-slate-300 tabular-nums"
          >
            Showing {{ pagination.from }}–{{ pagination.to }} of {{ pagination.total }}
          </span>
          <span
            v-else
            class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-xs font-semibold text-slate-400 tabular-nums"
          >
            0 Notifications
          </span>
          <span
            v-if="pusherEnabled"
            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/10 border border-emerald-500/25 text-[11px] font-bold text-emerald-300"
          >
            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span> Pusher Live Active
          </span>
        </div>

        <!-- Color Legend -->
        <div class="flex flex-wrap items-center gap-4 text-[11px] font-semibold">
          <span class="inline-flex items-center gap-1.5 text-cyan-300">
            <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span> Unread (Highlighted)
          </span>
          <span class="inline-flex items-center gap-1.5 text-slate-400">
            <span class="w-2.5 h-2.5 rounded-full bg-slate-600"></span> Read
          </span>
        </div>
      </div>

      <!-- Notification Cards List -->
      <div v-if="items.length > 0" class="space-y-3">
        <button
          v-for="item in items"
          :key="item.id"
          type="button"
          @click="openNotification(item)"
          :class="[
            'w-full text-left rounded-2xl p-4 sm:p-5 transition-all cursor-pointer flex items-start gap-3.5 sm:gap-4 border',
            !item.isRead
              ? 'bg-cyan-950/35 hover:bg-cyan-950/50 border-cyan-500/45 border-l-4 border-l-cyan-400 shadow-lg shadow-cyan-500/5'
              : 'bg-slate-900/45 hover:bg-slate-900/80 border-slate-800/80 border-l-4 border-l-slate-700 opacity-80 hover:opacity-100'
          ]"
        >
          <!-- Icon -->
          <div
            :class="[
              'w-10 h-10 sm:w-11 sm:h-11 rounded-xl border flex items-center justify-center shrink-0 mt-0.5',
              !item.isRead
                ? 'bg-cyan-500/20 border-cyan-400/40 text-cyan-300'
                : 'bg-slate-950 border-slate-800 text-slate-500'
            ]"
          >
            <i :class="['bi text-base', item.icon || 'bi-bell-fill']"></i>
          </div>

          <!-- Content -->
          <div class="min-w-0 flex-1 space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex flex-wrap items-center gap-2">
                <span
                  :class="[
                    'text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md',
                    !item.isRead
                      ? 'bg-cyan-400 text-slate-950'
                      : 'bg-slate-800 text-slate-400 border border-slate-700'
                  ]"
                >
                  {{ !item.isRead ? 'Unread' : 'Read' }}
                </span>

                <span
                  :class="[
                    'text-[10px] font-bold uppercase tracking-wider',
                    !item.isRead ? 'text-cyan-300' : 'text-slate-500'
                  ]"
                >
                  {{ item.typeLabel }}
                </span>
              </div>

              <span class="text-[11px] font-medium text-slate-400">
                {{ item.createdAtHuman }}
              </span>
            </div>

            <h3
              :class="[
                'text-sm sm:text-base leading-snug break-words',
                !item.isRead ? 'font-extrabold text-white' : 'font-semibold text-slate-300'
              ]"
            >
              {{ item.title }}
            </h3>

            <p
              :class="[
                'text-xs leading-relaxed break-words',
                !item.isRead ? 'text-slate-200' : 'text-slate-400'
              ]"
            >
              {{ item.message }}
            </p>

            <div class="pt-1 flex items-center justify-between text-[11px]">
              <span
                :class="[
                  'inline-flex items-center gap-1 font-bold',
                  !item.isRead ? 'text-cyan-300' : 'text-slate-400'
                ]"
              >
                Open <i class="bi bi-arrow-right text-[10px]"></i>
              </span>
            </div>
          </div>
        </button>
      </div>

      <!-- Pagination Footer -->
      <div
        v-if="pagination.last_page > 1"
        class="bg-slate-900/60 border border-slate-800/80 rounded-2xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
      >
        <p class="text-xs text-slate-400 tabular-nums">
          Page <span class="font-semibold text-slate-200">{{ pagination.current_page }}</span>
          of <span class="font-semibold text-slate-200">{{ pagination.last_page }}</span>
          · Showing <span class="font-semibold text-slate-200">{{ pagination.from }}</span>–<span class="font-semibold text-slate-200">{{ pagination.to }}</span>
          of <span class="font-semibold text-slate-200">{{ pagination.total }}</span> notifications
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
          <button
            type="button"
            :disabled="pagination.current_page <= 1"
            @click="goToPage(pagination.current_page - 1)"
            class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-800 bg-slate-950 text-slate-300 hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors"
          >
            Prev
          </button>

          <template v-for="(p, idx) in visiblePages" :key="`notif-pg-${idx}`">
            <span
              v-if="p === '...'"
              class="px-2 py-1.5 text-xs font-semibold text-slate-500 select-none"
            >
              ...
            </span>
            <button
              v-else
              type="button"
              @click="goToPage(p)"
              :class="[
                'px-3 py-1.5 rounded-lg text-xs font-bold border transition-colors cursor-pointer tabular-nums',
                p === pagination.current_page
                  ? 'bg-cyan-500 border-cyan-400 text-slate-950'
                  : 'bg-slate-950 border-slate-800 text-slate-300 hover:bg-slate-800',
              ]"
            >
              {{ p }}
            </button>
          </template>

          <button
            type="button"
            :disabled="pagination.current_page >= pagination.last_page"
            @click="goToPage(pagination.current_page + 1)"
            class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-800 bg-slate-950 text-slate-300 hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors"
          >
            Next
          </button>
        </div>
      </div>

      <!-- Empty State -->
      <div v-if="items.length === 0" class="bg-slate-900/60 border border-dashed border-slate-800 rounded-2xl p-10 text-center space-y-3">
        <div class="w-12 h-12 rounded-2xl bg-slate-950 border border-slate-800 text-cyan-400 flex items-center justify-center mx-auto text-xl">
          <i class="bi bi-bell"></i>
        </div>
        <h3 class="text-base font-extrabold text-white">No Notifications Yet</h3>
        <p class="text-xs text-slate-400 max-w-md mx-auto leading-relaxed">
          When organizers approve your squad, unlock custom Room IDs/Passwords, or post match results, your alerts will appear here.
        </p>
        <Link
          href="/player/dashboard"
          class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-bold text-cyan-400 transition-colors"
        >
          Back to Dashboard <i class="bi bi-arrow-right text-[10px]"></i>
        </Link>
      </div>
    </div>
  </PlayerLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import axios from 'axios';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PlayerLayout from '../../Layouts/PlayerLayout.vue';
import {
  getWebPushSubscription,
  syncWebPushSubscription,
  triggerBrowserNotification,
} from '../../Composables/usePusherNotifications';

const props = defineProps({
  inbox: {
    type: Object,
    default: () => ({
      unreadCount: 0,
      notifications: [],
      pagination: {
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: 0,
        from: null,
        to: null,
      },
    }),
  },
});

const page = usePage();
const items = ref([...(props.inbox?.notifications ?? [])]);
const unreadCount = ref(Number(props.inbox?.unreadCount ?? 0));
const pagination = computed(() => ({
  current_page: Number(props.inbox?.pagination?.current_page ?? 1),
  last_page: Number(props.inbox?.pagination?.last_page ?? 1),
  per_page: Number(props.inbox?.pagination?.per_page ?? 10),
  total: Number(props.inbox?.pagination?.total ?? items.value.length),
  from: props.inbox?.pagination?.from ?? (items.value.length > 0 ? 1 : 0),
  to: props.inbox?.pagination?.to ?? items.value.length,
}));
const visiblePages = computed(() => {
  const total = pagination.value.last_page;
  const current = pagination.value.current_page;
  if (total <= 7) {
    return Array.from({ length: total }, (_, idx) => idx + 1);
  }
  const pages = [1];
  const start = Math.max(2, current - 1);
  const end = Math.min(total - 1, current + 1);
  if (start > 2) pages.push('...');
  for (let p = start; p <= end; p++) pages.push(p);
  if (end < total - 1) pages.push('...');
  pages.push(total);
  return pages;
});
const markingAll = ref(false);
const browserPermission = ref(
  typeof window !== 'undefined' && 'Notification' in window
    ? window.Notification.permission
    : 'unsupported',
);

const pusherEnabled = computed(() => Boolean(page.props.pusher?.notifications_enabled ?? page.props.pusher?.enabled));
const browserAlertsEnabled = computed(() => Boolean(page.props.pusher?.browser_alerts_enabled));
const webPushEnabled = computed(() => Boolean(page.props.pusher?.webpush_enabled && page.props.pusher?.vapid_public_key));
const vapidPublicKey = computed(() => page.props.pusher?.vapid_public_key || '');
const webPushSubscribed = ref(false);
const subscribingPush = ref(false);
const testingPush = ref(false);

watch(
  () => props.inbox,
  (next) => {
    items.value = [...(next?.notifications ?? [])];
    unreadCount.value = Number(next?.unreadCount ?? 0);
  },
  { deep: true },
);

function goToPage(targetPage) {
  if (
    targetPage < 1 ||
    targetPage > pagination.value.last_page ||
    targetPage === pagination.value.current_page
  ) {
    return;
  }

  router.get('/player/notifications', { page: targetPage }, {
    preserveScroll: false,
    preserveState: true,
  });
}

async function openNotification(item) {
  if (!item.isRead) {
    item.isRead = true;
    unreadCount.value = Math.max(0, unreadCount.value - 1);
    window.dispatchEvent(new CustomEvent('tournax:notifications-sync', {
      detail: { unreadCount: unreadCount.value },
    }));

    try {
      await axios.patch(`/player/notifications/${item.id}/read`);
    } catch {
      // Non-blocking fallback
    }
  }

  if (item.actionUrl) {
    router.visit(item.actionUrl);
  }
}

async function markAllAsRead() {
  if (markingAll.value) return;
  markingAll.value = true;
  items.value.forEach((item) => {
    item.isRead = true;
  });
  unreadCount.value = 0;
  window.dispatchEvent(new CustomEvent('tournax:notifications-sync', {
    detail: { unreadCount: 0 },
  }));

  try {
    await axios.post('/player/notifications/read-all');
  } finally {
    markingAll.value = false;
  }
}

async function activateBackgroundPush() {
  if (!webPushEnabled.value || !vapidPublicKey.value) {
    return false;
  }
  subscribingPush.value = true;
  try {
    webPushSubscribed.value = await syncWebPushSubscription(vapidPublicKey.value);
    return webPushSubscribed.value;
  } catch {
    return false;
  } finally {
    subscribingPush.value = false;
  }
}

async function enableBrowserNotifications() {
  if (typeof window === 'undefined' || !('Notification' in window)) {
    return;
  }
  subscribingPush.value = true;
  try {
    browserPermission.value = await window.Notification.requestPermission();
    if (browserPermission.value === 'granted') {
      const subscribed = await activateBackgroundPush();
      if (!subscribed) {
        triggerBrowserNotification({
          title: 'TournaX Desktop Alerts Enabled',
          body: 'Live lobby credentials, match schedules, and squad updates will appear here.',
          actionUrl: '/player/notifications',
          tag: 'tournax-desktop-enabled',
        });
      } else {
        await sendTestDesktopAlert();
      }
    }
  } catch {
    // Ignore denied permission
  } finally {
    subscribingPush.value = false;
  }
}

async function sendTestDesktopAlert() {
  if (testingPush.value) return;
  testingPush.value = true;
  try {
    if (webPushEnabled.value && webPushSubscribed.value) {
      const { data } = await axios.post('/player/push-subscriptions/test');
      if (Number(data?.sent ?? 0) > 0) {
        return;
      }
    }

    if (!webPushEnabled.value || !webPushSubscribed.value) {
      triggerBrowserNotification({
        title: 'TournaX Desktop Test Alert',
        body: 'Desktop OS notifications are active for your Player Portal session.',
        actionUrl: '/player/notifications',
        tag: 'tournax-desktop-test',
      });
    }
  } catch {
    if (!webPushEnabled.value || !webPushSubscribed.value) {
      triggerBrowserNotification({
        title: 'TournaX Desktop Test Alert',
        body: 'Desktop OS notifications are active for your Player Portal session.',
        actionUrl: '/player/notifications',
        tag: 'tournax-desktop-test',
      });
    }
  } finally {
    testingPush.value = false;
  }
}

function handleLivePush(event) {
  const payload = event?.detail;
  if (!payload) {
    return;
  }
  unreadCount.value += 1;
  if (pagination.value.current_page !== 1 || items.value.some((existing) => existing.id === payload.id)) {
    return;
  }
  items.value = [payload, ...items.value].slice(0, pagination.value.per_page || 10);
}

function handleWebPushSynced(event) {
  webPushSubscribed.value = Boolean(event?.detail?.subscribed);
}

onMounted(async () => {
  window.addEventListener('tournax:notification-received', handleLivePush);
  window.addEventListener('tournax:webpush-synced', handleWebPushSynced);

  try {
    const existing = await getWebPushSubscription();
    webPushSubscribed.value = Boolean(existing);
    if (!existing && browserPermission.value === 'granted' && webPushEnabled.value) {
      await activateBackgroundPush();
    }
  } catch {
    // Ignore Service Worker lookup failures
  }
});

onBeforeUnmount(() => {
  window.removeEventListener('tournax:notification-received', handleLivePush);
  window.removeEventListener('tournax:webpush-synced', handleWebPushSynced);
});
</script>

