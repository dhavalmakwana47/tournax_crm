<template>
  <OrganizerLayout>
    <template #title>Profile Settings</template>

    <ProfileEditor
      :profile="profile"
      update-url="/organizer/profile"
      password-url="/organizer/profile/password"
      variant="organizer"
    />
  </OrganizerLayout>
</template>

<script setup>
import OrganizerLayout from '../../../Layouts/OrganizerLayout.vue';
import ProfileEditor from '../../../Components/Profile/ProfileEditor.vue';

defineProps({
  profile: {
    type: Object,
    required: true,
  },
});
</script>

