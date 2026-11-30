<template>
  <svg
    v-if="variant === 'trophy'"
    viewBox="0 0 96 96"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    :class="sizeClass"
    aria-hidden="true"
  >
    <rect x="6" y="6" width="84" height="84" rx="20" fill="#181B20" stroke="#2A2F38" stroke-width="2" />
    <path d="M22 24H74" stroke="#2A2F38" stroke-width="1.5" stroke-dasharray="3 3" />
    <path d="M33 26H63V42C63 50.2843 56.2843 57 48 57C39.7157 57 33 50.2843 33 42V26Z" fill="#1F232A" stroke="#3B6FD8" stroke-width="2.2" />
    <path d="M33 31H24C24 39.5 27.5 44 33 45" stroke="#5B86DF" stroke-width="2" stroke-linecap="round" />
    <path d="M63 31H72C72 39.5 68.5 44 63 45" stroke="#5B86DF" stroke-width="2" stroke-linecap="round" />
    <path d="M48 57V66" stroke="#3B6FD8" stroke-width="2.5" stroke-linecap="round" />
    <rect x="36" y="66" width="24" height="6" rx="3" fill="#2A2F38" stroke="#3B6FD8" stroke-width="1.5" />
    <path d="M48 34L50.4 38.8L55.7 39.6L51.8 43.3L52.7 48.6L48 46.1L43.3 48.6L44.2 43.3L40.3 39.6L45.6 38.8L48 34Z" fill="#3B6FD8" fill-opacity="0.25" stroke="#7AA2F7" stroke-width="1.5" stroke-linejoin="round" />
    <circle cx="75" cy="21" r="4" fill="#10B981" />
  </svg>

  <svg
    v-else-if="variant === 'helmet'"
    viewBox="0 0 96 96"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    :class="sizeClass"
    aria-hidden="true"
  >
    <rect x="6" y="6" width="84" height="84" rx="20" fill="#181B20" stroke="#2A2F38" stroke-width="2" />
    <path d="M26 49C26 35.1929 35.8497 25 48 25C60.1503 25 70 35.1929 70 49V62C70 65.3137 67.3137 68 64 68H32C28.6863 68 26 65.3137 26 62V49Z" fill="#1F232A" stroke="#3B6FD8" stroke-width="2.2" />
    <rect x="33" y="42" width="30" height="14" rx="4" fill="#111317" stroke="#5B86DF" stroke-width="1.8" />
    <path d="M40 49H56" stroke="#10B981" stroke-width="2" stroke-linecap="round" />
    <path d="M48 20V25" stroke="#5B86DF" stroke-width="2.2" stroke-linecap="round" />
    <circle cx="71" cy="25" r="3.5" fill="#3B6FD8" />
    <path d="M22 46H26M70 46H74" stroke="#2A2F38" stroke-width="3" stroke-linecap="round" />
  </svg>

  <svg
    v-else-if="variant === 'crate'"
    viewBox="0 0 96 96"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    :class="sizeClass"
    aria-hidden="true"
  >
    <rect x="6" y="6" width="84" height="84" rx="20" fill="#181B20" stroke="#2A2F38" stroke-width="2" />
    <path d="M26 34L48 22L70 34V62L48 74L26 62V34Z" fill="#1F232A" stroke="#3B6FD8" stroke-width="2.2" stroke-linejoin="round" />
    <path d="M26 34L48 46L70 34" stroke="#5B86DF" stroke-width="2" stroke-linejoin="round" />
    <path d="M48 46V74" stroke="#3B6FD8" stroke-width="2" />
    <path d="M37 28L59 40" stroke="#10B981" stroke-width="2" stroke-linecap="round" />
    <circle cx="48" cy="22" r="2.5" fill="#7AA2F7" />
  </svg>

  <svg
    v-else-if="variant === 'headset'"
    viewBox="0 0 96 96"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    :class="sizeClass"
    aria-hidden="true"
  >
    <rect x="6" y="6" width="84" height="84" rx="20" fill="#181B20" stroke="#2A2F38" stroke-width="2" />
    <path d="M27 51V46C27 34.402 36.402 25 48 25C59.598 25 69 34.402 69 46V51" stroke="#3B6FD8" stroke-width="2.5" stroke-linecap="round" />
    <rect x="22" y="47" width="10" height="17" rx="5" fill="#1F232A" stroke="#5B86DF" stroke-width="2" />
    <rect x="64" y="47" width="10" height="17" rx="5" fill="#1F232A" stroke="#5B86DF" stroke-width="2" />
    <path d="M68 64C67 69 61 72 52 72H47" stroke="#10B981" stroke-width="2" stroke-linecap="round" />
    <circle cx="45" cy="72" r="2.5" fill="#10B981" />
  </svg>

  <svg
    v-else-if="variant === 'shield'"
    viewBox="0 0 96 96"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    :class="sizeClass"
    aria-hidden="true"
  >
    <rect x="6" y="6" width="84" height="84" rx="20" fill="#181B20" stroke="#2A2F38" stroke-width="2" />
    <path d="M48 22L70 30V47C70 60.5 60.4 70.6 48 75C35.6 70.6 26 60.5 26 47V30L48 22Z" fill="#1F232A" stroke="#3B6FD8" stroke-width="2.2" stroke-linejoin="round" />
    <path d="M40 48L45.5 53.5L57 42" stroke="#10B981" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
  </svg>

  <svg
    v-else-if="variant === 'bracket'"
    viewBox="0 0 96 96"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    :class="sizeClass"
    aria-hidden="true"
  >
    <rect x="6" y="6" width="84" height="84" rx="20" fill="#181B20" stroke="#2A2F38" stroke-width="2" />
    <rect x="20" y="25" width="18" height="10" rx="3" fill="#1F232A" stroke="#5B86DF" stroke-width="1.8" />
    <rect x="20" y="43" width="18" height="10" rx="3" fill="#1F232A" stroke="#5B86DF" stroke-width="1.8" />
    <rect x="20" y="61" width="18" height="10" rx="3" fill="#1F232A" stroke="#5B86DF" stroke-width="1.8" />
    <path d="M38 30H48V48H38M48 39H58" stroke="#3B6FD8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
    <path d="M38 66H52V48" stroke="#2A2F38" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
    <rect x="58" y="39" width="18" height="18" rx="4" fill="#3B6FD8" fill-opacity="0.2" stroke="#3B6FD8" stroke-width="2" />
    <circle cx="67" cy="48" r="3" fill="#10B981" />
  </svg>

  <svg
    v-else
    viewBox="0 0 96 96"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    :class="sizeClass"
    aria-hidden="true"
  >
    <rect x="6" y="6" width="84" height="84" rx="20" fill="#181B20" stroke="#2A2F38" stroke-width="2" />
    <circle cx="48" cy="48" r="22" stroke="#3B6FD8" stroke-width="2" stroke-dasharray="4 4" />
    <circle cx="48" cy="48" r="13" fill="#1F232A" stroke="#5B86DF" stroke-width="2" />
    <path d="M48 20V30M48 66V76M20 48H30M66 48H76" stroke="#3B6FD8" stroke-width="2" stroke-linecap="round" />
    <circle cx="48" cy="48" r="4" fill="#10B981" />
  </svg>
</template>

<script setup>
defineProps({
  variant: {
    type: String,
    default: 'trophy',
  },
  sizeClass: {
    type: String,
    default: 'w-14 h-14',
  },
});
</script>

