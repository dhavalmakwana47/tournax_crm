<template>
  <div class="space-y-4">
    <div class="relative flex items-center justify-center">
      <span class="h-px w-full bg-line"></span>
      <span class="bg-surface px-3 text-[11px] font-medium uppercase tracking-wider text-zinc-500">
        or
      </span>
      <span class="h-px w-full bg-line"></span>
    </div>

    <a
      :href="`/portal/auth/google/redirect?role=${encodeURIComponent(role)}`"
      class="w-full rounded-xl border border-line bg-elevated hover:bg-line/70 px-4 py-3 text-sm font-semibold text-zinc-100 transition-colors flex items-center justify-center gap-2.5"
    >
      <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
        <path
          fill="#EA4335"
          d="M12 10.2v3.9h5.4c-.2 1.3-1.5 3.9-5.4 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.5 14.6 2.6 12 2.6 6.8 2.6 2.6 6.8 2.6 12s4.2 9.4 9.4 9.4c5.4 0 9-3.8 9-9.1 0-.6-.1-1.1-.2-1.6H12z"
        />
        <path
          fill="#34A853"
          d="M3.7 7.6l3.2 2.3C7.8 8 9.7 6.6 12 6.6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.5 14.6 2.6 12 2.6 8.3 2.6 5.1 4.7 3.7 7.6z"
        />
        <path
          fill="#FBBC05"
          d="M12 21.4c2.5 0 4.6-.8 6.2-2.2l-2.9-2.4c-.8.5-1.9.9-3.3.9-2.5 0-4.7-1.7-5.5-4l-3.2 2.5c1.5 3.1 4.7 5.2 8.7 5.2z"
        />
        <path
          fill="#4285F4"
          d="M21 12.3c0-.6-.1-1.2-.2-1.7H12v3.9h5.1c-.2 1.2-.9 2.2-1.9 2.9l2.9 2.4c1.7-1.6 2.9-4 2.9-7.5z"
        />
      </svg>
      <span>{{ label }} ({{ role === 'organizer' ? 'Organizer' : 'Player' }})</span>
    </a>
  </div>
</template>

<script setup>
defineProps({
  role: {
    type: String,
    default: 'player',
  },
  label: {
    type: String,
    default: 'Continue with Google',
  },
});
</script>

