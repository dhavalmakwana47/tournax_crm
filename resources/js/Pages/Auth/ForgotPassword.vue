<template>
  <Head title="Reset Password - TournaX" />

  <div class="min-h-screen bg-canvas text-zinc-100 flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-md rounded-2xl border border-line bg-surface p-6 sm:p-8">
      <div class="text-center mb-6">
        <Link href="/" class="text-2xl font-bold tracking-tight text-white">
          Tourna<span class="text-accent">X</span>
        </Link>
        <h1 class="mt-3 text-lg font-semibold text-white">
          {{ stepHeading }}
        </h1>
        <p class="mt-1 text-xs text-zinc-400">
          {{ stepSubtitle }}
        </p>
      </div>

      <!-- Step Progress Indicator -->
      <div class="mb-5 grid grid-cols-3 gap-2">
        <div
          v-for="item in stepPills"
          :key="item.key"
          :class="[
            'rounded-lg border px-2 py-1.5 text-center text-[11px] font-semibold transition-colors',
            currentStep === item.key
              ? 'border-accent bg-accent/15 text-white'
              : item.completed
                ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300'
                : 'border-line bg-elevated text-zinc-500',
          ]"
        >
          {{ item.label }}
        </div>
      </div>

      <div
        v-if="flashSuccess"
        class="mb-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-2.5 text-xs text-emerald-300"
      >
        {{ flashSuccess }}
      </div>

      <div
        v-if="activeError"
        class="mb-4 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2.5 text-xs text-rose-300"
      >
        {{ activeError }}
      </div>

      <!-- Step 1: Request Password Reset OTP -->
      <form v-if="currentStep === 'request'" @submit.prevent="submitRequestOtp" novalidate class="space-y-4">
        <div>
          <label class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-2">
            Portal Access Role
          </label>
          <div class="grid grid-cols-2 gap-3">
            <button
              type="button"
              @click="selectRole('player')"
              :class="[
                'flex flex-col items-center justify-center rounded-xl border p-3 text-center transition-colors cursor-pointer',
                selectedRole === 'player'
                  ? 'border-accent bg-accent/15 text-white'
                  : 'border-line bg-elevated text-zinc-400 hover:text-zinc-200',
              ]"
            >
              <i class="bi bi-controller text-lg mb-1"></i>
              <span class="text-xs font-semibold">Player Portal</span>
            </button>

            <button
              type="button"
              @click="selectRole('organizer')"
              :class="[
                'flex flex-col items-center justify-center rounded-xl border p-3 text-center transition-colors cursor-pointer',
                selectedRole === 'organizer'
                  ? 'border-accent bg-accent/15 text-white'
                  : 'border-line bg-elevated text-zinc-400 hover:text-zinc-200',
              ]"
            >
              <i class="bi bi-trophy text-lg mb-1"></i>
              <span class="text-xs font-semibold">Organizer Portal</span>
            </button>
          </div>
        </div>

        <div>
          <label for="forgot-email" class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">
            Registered Email Address
          </label>
          <input
            id="forgot-email"
            v-model="requestForm.email"
            type="email"
            required
            autocomplete="email"
            placeholder="you@example.com"
            class="w-full rounded-xl border border-line bg-elevated px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
          />
        </div>

        <button
          type="submit"
          :disabled="requestForm.processing"
          class="w-full rounded-xl bg-accent px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50 flex items-center justify-center gap-2 cursor-pointer"
        >
          <span v-if="requestForm.processing">Sending Reset OTP...</span>
          <span v-else>Send 6-Digit Reset OTP</span>
          <i class="bi bi-envelope text-xs"></i>
        </button>
      </form>

      <!-- Step 2: Verify 6-Digit Reset OTP -->
      <form v-else-if="currentStep === 'verify'" @submit.prevent="submitVerifyOtp" novalidate class="space-y-4">
        <div class="rounded-xl border border-line bg-elevated px-3.5 py-2.5 text-xs text-zinc-300 flex items-center justify-between gap-2">
          <div class="truncate">
            <span class="text-zinc-500 uppercase tracking-wider text-[10px] font-semibold mr-1.5">{{ selectedRole }}</span>
            <span class="font-medium text-white">{{ verifyForm.email }}</span>
          </div>
          <Link
            :href="`/portal/forgot-password?role=${selectedRole}&reset_flow=1`"
            class="shrink-0 text-accent hover:text-white font-semibold"
          >
            Change
          </Link>
        </div>

        <div>
          <label for="reset-otp" class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">
            6-Digit Reset OTP
          </label>
          <UidInput
            id="reset-otp"
            v-model="verifyForm.otp"
            :max-length="6"
            required
            placeholder="000000"
            input-class="w-full rounded-xl border border-line bg-elevated px-3.5 py-3 text-center font-mono text-lg tracking-[0.35em] text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
          />
        </div>

        <button
          type="submit"
          :disabled="verifyForm.processing"
          class="w-full rounded-xl bg-accent px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer"
        >
          <span v-if="verifyForm.processing">Verifying OTP...</span>
          <span v-else>Verify Reset OTP</span>
        </button>

        <div class="flex items-center justify-between pt-1 text-xs">
          <button
            type="button"
            @click="submitResendOtp"
            :disabled="resendForm.processing || !verifyForm.email || cooldownRemaining > 0"
            class="font-semibold text-accent hover:text-white disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
          >
            <span v-if="resendForm.processing">Sending...</span>
            <span v-else-if="cooldownRemaining > 0">Resend OTP ({{ cooldownRemaining }}s)</span>
            <span v-else>Resend OTP</span>
          </button>

          <Link
            :href="`/portal/login?role=${selectedRole}`"
            class="text-zinc-400 hover:text-white transition-colors"
          >
            Back to Login
          </Link>
        </div>
      </form>

      <!-- Step 3: Set New Password -->
      <form v-else @submit.prevent="submitResetPassword" novalidate class="space-y-4">
        <div>
          <label for="new-password" class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">
            New Password
          </label>
          <PasswordInput
            id="new-password"
            v-model="resetForm.password"
            autocomplete="new-password"
            required
          />
          <p class="mt-1.5 text-[11px] text-zinc-500">
            Minimum 8 characters with uppercase, lowercase, number, and symbol.
          </p>
        </div>

        <div>
          <label for="confirm-password" class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">
            Confirm New Password
          </label>
          <PasswordInput
            id="confirm-password"
            v-model="resetForm.password_confirmation"
            autocomplete="new-password"
            required
          />
        </div>

        <button
          type="submit"
          :disabled="resetForm.processing"
          class="w-full rounded-xl bg-accent px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer"
        >
          <span v-if="resetForm.processing">Updating Password...</span>
          <span v-else>Save New Password</span>
        </button>
      </form>

      <div class="mt-6 border-t border-line pt-4 text-center">
        <Link
          :href="`/portal/login?role=${selectedRole}`"
          class="text-xs font-medium text-zinc-400 hover:text-white transition-colors"
        >
          Return to <span class="font-semibold text-accent">{{ selectedRole }}</span> login
        </Link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import PasswordInput from '../../Components/Auth/PasswordInput.vue';
import UidInput from '../../Components/Form/UidInput.vue';
import {
  applyValidationErrors,
  isValidEmail,
  validateStrongPassword,
} from '../../Utils/formValidation';

const props = defineProps({
  preselectedRole: {
    type: String,
    default: 'player',
  },
  email: {
    type: String,
    default: '',
  },
  resetToken: {
    type: String,
    default: '',
  },
  initialStep: {
    type: String,
    default: 'request',
  },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const selectedRole = ref(props.preselectedRole === 'organizer' ? 'organizer' : 'player');
const currentStep = ref(props.initialStep || 'request');
const cooldownRemaining = ref(0);
let cooldownTimer = null;

const requestForm = useForm({
  email: props.email || '',
  role: selectedRole.value,
});

const verifyForm = useForm({
  email: props.email || '',
  otp: '',
  role: selectedRole.value,
});

const resendForm = useForm({
  email: props.email || '',
  role: selectedRole.value,
});

const resetForm = useForm({
  reset_token: props.resetToken || '',
  role: selectedRole.value,
  password: '',
  password_confirmation: '',
});

watch(
  () => [props.initialStep, props.email, props.resetToken, props.preselectedRole],
  ([nextStep, nextEmail, nextToken, nextRole]) => {
    selectedRole.value = nextRole === 'organizer' ? 'organizer' : 'player';
    currentStep.value = nextStep || 'request';
    requestForm.role = selectedRole.value;
    verifyForm.role = selectedRole.value;
    resendForm.role = selectedRole.value;
    resetForm.role = selectedRole.value;
    if (nextEmail) {
      requestForm.email = nextEmail;
      verifyForm.email = nextEmail;
      resendForm.email = nextEmail;
    }
    if (nextToken) {
      resetForm.reset_token = nextToken;
    }
  },
);

function selectRole(role) {
  selectedRole.value = role;
  requestForm.role = role;
  verifyForm.role = role;
  resendForm.role = role;
  resetForm.role = role;
}

const stepPills = computed(() => [
  { key: 'request', label: '1. Email', completed: currentStep.value !== 'request' },
  { key: 'verify', label: '2. OTP', completed: currentStep.value === 'reset' },
  { key: 'reset', label: '3. Password', completed: false },
]);

const stepHeading = computed(() => {
  if (currentStep.value === 'verify') return 'Verify Reset OTP';
  if (currentStep.value === 'reset') return 'Create New Password';
  return 'Forgot Portal Password';
});

const stepSubtitle = computed(() => {
  if (currentStep.value === 'verify') {
    return 'Enter the 6-digit recovery code sent to your email address.';
  }
  if (currentStep.value === 'reset') {
    return `Set a new password for your ${selectedRole.value} account.`;
  }
  return 'Select your portal role and enter your verified email to receive a reset OTP.';
});

const activeError = computed(() => (
  flashError.value
  || requestForm.errors.email
  || requestForm.errors.role
  || verifyForm.errors.otp
  || verifyForm.errors.email
  || resendForm.errors.otp
  || resetForm.errors.password
  || resetForm.errors.reset_token
));

function startCooldown() {
  cooldownRemaining.value = 60;
  if (cooldownTimer) clearInterval(cooldownTimer);
  cooldownTimer = setInterval(() => {
    cooldownRemaining.value -= 1;
    if (cooldownRemaining.value <= 0) {
      clearInterval(cooldownTimer);
      cooldownTimer = null;
    }
  }, 1000);
}

function submitRequestOtp() {
  if (!applyValidationErrors(requestForm, {
    email: isValidEmail(requestForm.email) ? null : 'Please enter a valid email address.',
  })) {
    return;
  }

  requestForm.post('/portal/forgot-password', {
    preserveScroll: true,
    onSuccess: () => startCooldown(),
  });
}

function submitVerifyOtp() {
  const cleanOtp = verifyForm.otp.trim();
  if (!applyValidationErrors(verifyForm, {
    email: isValidEmail(verifyForm.email) ? null : 'Please enter a valid email address.',
    otp: /^\d{6}$/.test(cleanOtp) ? null : 'Please enter the exact 6-digit reset OTP.',
  })) {
    return;
  }

  verifyForm.post('/portal/forgot-password/verify-otp', {
    preserveScroll: true,
  });
}

function submitResendOtp() {
  resendForm.email = verifyForm.email;
  resendForm.role = selectedRole.value;
  if (!applyValidationErrors(resendForm, {
    email: isValidEmail(resendForm.email) ? null : 'Please enter a valid email address.',
  })) {
    return;
  }

  resendForm.post('/portal/forgot-password/resend', {
    preserveScroll: true,
    onSuccess: () => startCooldown(),
  });
}

function submitResetPassword() {
  const pwdError = validateStrongPassword(resetForm.password);
  const matchError = !pwdError && resetForm.password !== resetForm.password_confirmation
    ? 'Password confirmation does not match.'
    : null;

  if (!applyValidationErrors(resetForm, {
    reset_token: resetForm.reset_token ? null : 'Reset session expired. Please request a new OTP.',
    password: pwdError || matchError,
  })) {
    return;
  }

  resetForm.post('/portal/reset-password', {
    onFinish: () => resetForm.reset('password', 'password_confirmation'),
  });
}

onUnmounted(() => {
  if (cooldownTimer) clearInterval(cooldownTimer);
});
</script>

