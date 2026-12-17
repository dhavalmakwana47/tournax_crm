import { onMounted, onUnmounted, ref } from 'vue';
import Pusher from 'pusher-js';

/**
 * Subscribe to public tournament live score updates via Pusher Channels.
 * Falls back cleanly when Pusher keys are not yet configured.
 */
export function usePusherLiveOverlay({ tournamentId, channelName = '', pusherConfig, onScoreEvent }) {
  const connectionStatus = ref('idle');
  const resolvedChannelName = channelName || (tournamentId ? `obs.tournament.${tournamentId}` : '');
  let pusher = null;
  let channel = null;

  onMounted(() => {
    if (!pusherConfig?.enabled || !pusherConfig?.key || !resolvedChannelName) {
      connectionStatus.value = 'polling';
      return;
    }

    connectionStatus.value = 'connecting';
    pusher = new Pusher(pusherConfig.key, {
      cluster: pusherConfig.cluster || 'ap2',
      forceTLS: true,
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

    channel = pusher.subscribe(resolvedChannelName);
    channel.bind('live-score.updated', (payload) => {
      if (typeof onScoreEvent === 'function') {
        onScoreEvent(payload);
      }
    });
  });

  onUnmounted(() => {
    if (channel) {
      channel.unbind_all();
    }
    if (pusher) {
      if (resolvedChannelName) {
        pusher.unsubscribe(resolvedChannelName);
      }
      pusher.disconnect();
    }
  });

  return {
    connectionStatus,
  };
}

