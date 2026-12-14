<template>
  <Head title="Player Profile & Game UIDs" />

  <PlayerLayout>
    <template #title>Profile Settings &amp; Game UIDs</template>
    <template #subtitle>Manage your account display name, handle, security password, and default per-game UIDs.</template>

    <div class="space-y-8">
      <ProfileEditor
        :profile="profile"
        :avatar-options="avatarOptions"
        update-url="/player/profile"
        password-url="/player/profile/password"
        variant="player"
      />

      <div id="game-profiles" class="max-w-4xl mx-auto scroll-mt-24">
        <GameUidManager
          :game-profiles="gameProfiles"
          :games="games"
          :player-roles="playerRoles"
        />
      </div>
    </div>
  </PlayerLayout>
</template>

<script setup>
import { Head } from '@inertiajs/vue3';
import PlayerLayout from '../../../Layouts/PlayerLayout.vue';
import ProfileEditor from '../../../Components/Profile/ProfileEditor.vue';
import GameUidManager from '../../../Components/Player/GameUidManager.vue';

defineProps({
  profile: {
    type: Object,
    required: true,
  },
  avatarOptions: {
    type: Array,
    default: () => [],
  },
  gameProfiles: {
    type: Array,
    default: () => [],
  },
  games: {
    type: Array,
    default: () => [],
  },
  playerRoles: {
    type: Array,
    default: () => [],
  },
});
</script>
