<template>
  <PlayerLayout>
    <template #title>Profile Settings</template>
    <template #subtitle>Manage your account display name, handle, and security password.</template>

    <ProfileEditor
      :profile="profile"
      update-url="/player/profile"
      password-url="/player/profile/password"
      variant="player"
    />
  </PlayerLayout>
</template>

<script setup>
import PlayerLayout from '../../../Layouts/PlayerLayout.vue';
import ProfileEditor from '../../../Components/Profile/ProfileEditor.vue';

defineProps({
  profile: {
    type: Object,
    required: true,
  },
});
</script>

