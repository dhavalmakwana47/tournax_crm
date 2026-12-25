<template>
  <svg
    v-if="variant === 'trophy'"
    viewBox="0 0 96 96"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    :class="sizeClass"
    aria-hidden="true"
  >
    <polygon points="6,6 76,6 90,20 90,90 6,90" fill="#14171D" stroke="#D4A853" stroke-opacity="0.45" stroke-width="2" />
    <path d="M6 6H48" stroke="#F5D487" stroke-width="2.5" />
    <path d="M22 24H74" stroke="#2A2F38" stroke-width="1.5" stroke-dasharray="3 3" />
    <path d="M33 26H63V42C63 50.2843 56.2843 57 48 57C39.7157 57 33 50.2843 33 42V26Z" fill="#1A1D24" stroke="#D4A853" stroke-width="2.2" />
    <path d="M33 31H24C24 39.5 27.5 44 33 45" stroke="#F5D487" stroke-width="2" stroke-linecap="round" />
    <path d="M63 31H72C72 39.5 68.5 44 63 45" stroke="#F5D487" stroke-width="2" stroke-linecap="round" />
    <path d="M48 57V66" stroke="#D4A853" stroke-width="2.5" stroke-linecap="round" />
    <rect x="36" y="66" width="24" height="6" rx="1" fill="#1A1D24" stroke="#D4A853" stroke-width="1.5" />
    <path d="M48 34L50.4 38.8L55.7 39.6L51.8 43.3L52.7 48.6L48 46.1L43.3 48.6L44.2 43.3L40.3 39.6L45.6 38.8L48 34Z" fill="#D4A853" fill-opacity="0.28" stroke="#F5D487" stroke-width="1.5" stroke-linejoin="round" />
    <rect x="70" y="18" width="6" height="6" fill="#10B981" />
  </svg>

  <svg
    v-else-if="variant === 'helmet'"
    viewBox="0 0 96 96"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    :class="sizeClass"
    aria-hidden="true"
  >
    <polygon points="6,6 76,6 90,20 90,90 6,90" fill="#14171D" stroke="#D4A853" stroke-opacity="0.45" stroke-width="2" />
    <path d="M6 6H48" stroke="#F5D487" stroke-width="2.5" />
    <path d="M26 49C26 35.1929 35.8497 25 48 25C60.1503 25 70 35.1929 70 49V62C70 65.3137 67.3137 68 64 68H32C28.6863 68 26 65.3137 26 62V49Z" fill="#1A1D24" stroke="#D4A853" stroke-width="2.2" />
    <rect x="33" y="42" width="30" height="14" rx="2" fill="#0B0C10" stroke="#F5D487" stroke-width="1.8" />
    <path d="M40 49H56" stroke="#10B981" stroke-width="2" stroke-linecap="round" />
    <path d="M48 20V25" stroke="#F5D487" stroke-width="2.2" stroke-linecap="round" />
    <rect x="68" y="21" width="6" height="6" fill="#D4A853" />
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
    <polygon points="6,6 76,6 90,20 90,90 6,90" fill="#14171D" stroke="#D4A853" stroke-opacity="0.45" stroke-width="2" />
    <path d="M6 6H48" stroke="#F5D487" stroke-width="2.5" />
    <path d="M26 34L48 22L70 34V62L48 74L26 62V34Z" fill="#1A1D24" stroke="#D4A853" stroke-width="2.2" stroke-linejoin="round" />
    <path d="M26 34L48 46L70 34" stroke="#F5D487" stroke-width="2" stroke-linejoin="round" />
    <path d="M48 46V74" stroke="#D4A853" stroke-width="2" />
    <path d="M37 28L59 40" stroke="#10B981" stroke-width="2" stroke-linecap="round" />
    <rect x="45.5" y="19.5" width="5" height="5" fill="#F5D487" />
  </svg>

  <svg
    v-else-if="variant === 'headset'"
    viewBox="0 0 96 96"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    :class="sizeClass"
    aria-hidden="true"
  >
    <polygon points="6,6 76,6 90,20 90,90 6,90" fill="#14171D" stroke="#D4A853" stroke-opacity="0.45" stroke-width="2" />
    <path d="M6 6H48" stroke="#F5D487" stroke-width="2.5" />
    <path d="M27 51V46C27 34.402 36.402 25 48 25C59.598 25 69 34.402 69 46V51" stroke="#D4A853" stroke-width="2.5" stroke-linecap="round" />
    <rect x="22" y="47" width="10" height="17" rx="2" fill="#1A1D24" stroke="#F5D487" stroke-width="2" />
    <rect x="64" y="47" width="10" height="17" rx="2" fill="#1A1D24" stroke="#F5D487" stroke-width="2" />
    <path d="M68 64C67 69 61 72 52 72H47" stroke="#10B981" stroke-width="2" stroke-linecap="round" />
    <rect x="42.5" y="69.5" width="5" height="5" fill="#10B981" />
  </svg>

  <svg
    v-else-if="variant === 'shield'"
    viewBox="0 0 96 96"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    :class="sizeClass"
    aria-hidden="true"
  >
    <polygon points="6,6 76,6 90,20 90,90 6,90" fill="#14171D" stroke="#D4A853" stroke-opacity="0.45" stroke-width="2" />
    <path d="M6 6H48" stroke="#F5D487" stroke-width="2.5" />
    <path d="M48 22L70 30V47C70 60.5 60.4 70.6 48 75C35.6 70.6 26 60.5 26 47V30L48 22Z" fill="#1A1D24" stroke="#D4A853" stroke-width="2.2" stroke-linejoin="round" />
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
    <polygon points="6,6 76,6 90,20 90,90 6,90" fill="#14171D" stroke="#D4A853" stroke-opacity="0.45" stroke-width="2" />
    <path d="M6 6H48" stroke="#F5D487" stroke-width="2.5" />
    <rect x="20" y="25" width="18" height="10" rx="1" fill="#1A1D24" stroke="#F5D487" stroke-width="1.8" />
    <rect x="20" y="43" width="18" height="10" rx="1" fill="#1A1D24" stroke="#F5D487" stroke-width="1.8" />
    <rect x="20" y="61" width="18" height="10" rx="1" fill="#1A1D24" stroke="#F5D487" stroke-width="1.8" />
    <path d="M38 30H48V48H38M48 39H58" stroke="#D4A853" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
    <path d="M38 66H52V48" stroke="#2A2F38" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
    <rect x="58" y="39" width="18" height="18" rx="1" fill="#D4A853" fill-opacity="0.2" stroke="#D4A853" stroke-width="2" />
    <rect x="64" y="45" width="6" height="6" fill="#10B981" />
  </svg>

  <svg
    v-else
    viewBox="0 0 96 96"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    :class="sizeClass"
    aria-hidden="true"
  >
    <polygon points="6,6 76,6 90,20 90,90 6,90" fill="#14171D" stroke="#D4A853" stroke-opacity="0.45" stroke-width="2" />
    <path d="M6 6H48" stroke="#F5D487" stroke-width="2.5" />
    <circle cx="48" cy="48" r="22" stroke="#D4A853" stroke-width="2" stroke-dasharray="4 4" />
    <circle cx="48" cy="48" r="13" fill="#1A1D24" stroke="#F5D487" stroke-width="2" />
    <path d="M48 20V30M48 66V76M20 48H30M66 48H76" stroke="#D4A853" stroke-width="2" stroke-linecap="round" />
    <rect x="44" y="44" width="8" height="8" fill="#10B981" />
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
