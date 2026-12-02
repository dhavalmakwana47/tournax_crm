<template>
  <div class="relative">
    <!-- Direct Link Bell Icon to /player/notifications -->
    <Link
      href="/player/notifications"
      aria-label="Open notifications page"
      :class="[
        'relative inline-flex items-center justify-center w-10 h-10 rounded-xl border transition-colors',
        page.url.startsWith('/player/notifications')
          ? 'bg-cyan-500/15 border-cyan-500/40 text-cyan-300'
          : 'bg-slate-950/80 hover:bg-slate-800 border-slate-800 text-slate-200'
      ]"
      title="Notifications"
    >
      <i class="bi bi-bell-fill text-base"></i>

      <span
        v-if="unreadCount > 0"
        class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-cyan-500 text-slate-950 text-[10px] font-black flex items-center justify-center shadow"
      >
        {{ unreadCount > 99 ? '99+' : unreadCount }}
      </span>
    </Link>

    <!-- Real-Time Incoming Pusher Toast -->
    <Teleport to="body">
      <div
        v-if="liveToast"
        class="fixed bottom-4 inset-x-3 sm:inset-x-auto sm:bottom-5 sm:right-5 sm:w-96 bg-slate-900/95 backdrop-blur-md border border-cyan-500/40 rounded-2xl p-4 shadow-2xl shadow-black/75 z-[9999] flex items-start gap-3"
      >
        <div class="w-9 h-9 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-400 flex items-center justify-center shrink-0">
          <i :class="['bi text-sm', liveToast.icon || 'bi-bell-fill']"></i>
        </div>
        <div class="min-w-0 flex-1">
          <p class="text-xs font-extrabold text-white leading-snug break-words">{{ liveToast.title }}</p>
          <p class="text-[11px] text-slate-300 mt-0.5 leading-relaxed break-words">{{ liveToast.message }}</p>
          <button
            type="button"
            @click="openToastTarget"
            class="mt-2 text-[11px] font-bold text-cyan-400 hover:text-cyan-300 cursor-pointer inline-flex items-center gap-1"
          >
            View Details <i class="bi bi-arrow-right text-[10px]"></i>
          </button>
        </div>
        <button
          type="button"
          @click="dismissToast"
          class="text-slate-500 hover:text-white p-1 cursor-pointer shrink-0"
          aria-label="Dismiss notification"
        >
          <i class="bi bi-x-lg text-xs"></i>
        </button>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { usePusherNotifications } from '../../Composables/usePusherNotifications';

const page = usePage();

const resolvedPusherConfig = computed(() => ({
  ...(page.props.pusher || {}),
  enabled: Boolean(page.props.pusher?.notifications_enabled ?? page.props.pusher?.enabled),
  browser_alerts_enabled: Boolean(page.props.pusher?.browser_alerts_enabled),
}));

const {
  unreadCount,
  liveToast,
  markRead,
  dismissToast,
} = usePusherNotifications({
  userId: page.props.auth?.user?.id,
  initialUnreadCount: page.props.auth?.user?.unread_notifications_count ?? 0,
  pusherConfig: resolvedPusherConfig,
});

async function openToastTarget() {
  const toast = liveToast.value;
  dismissToast();
  if (!toast) return;
  if (!toast.isRead) {
    await markRead(toast.id);
  }
  router.visit(toast.actionUrl || '/player/notifications');
}
</script>
