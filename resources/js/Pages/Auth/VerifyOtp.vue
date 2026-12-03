<template>
  <Head title="Verify Email OTP - TournaX" />

  <div class="min-h-screen bg-canvas text-zinc-100 flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-md rounded-2xl border border-line bg-surface p-6 sm:p-8">
      <div class="text-center mb-6">
        <Link href="/" class="text-2xl font-bold tracking-tight text-white">
          Tourna<span class="text-accent">X</span>
        </Link>
        <h1 class="mt-3 text-lg font-semibold text-white">Verify Your Email</h1>
        <p class="mt-1 text-xs text-zinc-400">
          Enter the 6-digit OTP sent to your email address to activate your account.
        </p>
      </div>

      <div
        v-if="flashSuccess"
        class="mb-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-2.5 text-xs text-emerald-300"
      >
        {{ flashSuccess }}
      </div>

      <div
        v-if="flashError || otpError || emailError"
        class="mb-4 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2.5 text-xs text-rose-300"
      >
        {{ flashError || otpError || emailError }}
      </div>

      <form @submit.prevent="submit" novalidate class="space-y-4">
        <div>
          <label for="verify-email" class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">
            Email Address
          </label>
          <input
            id="verify-email"
            v-model="form.email"
            type="email"
            required
            placeholder="you@example.com"
            class="w-full rounded-xl border border-line bg-elevated px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
          />
          <p v-if="emailError" class="mt-1 text-xs text-rose-400">{{ emailError }}</p>
        </div>

        <div>
          <label for="verify-otp" class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">
            6-Digit Verification OTP
          </label>
          <UidInput
            id="verify-otp"
            v-model="form.otp"
            :max-length="6"
            required
            placeholder="000000"
            input-class="w-full rounded-xl border border-line bg-elevated px-3.5 py-3 text-center font-mono text-lg tracking-[0.35em] text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
          />
          <p v-if="otpError" class="mt-1 text-xs text-rose-400">{{ otpError }}</p>
        </div>

        <button
          type="submit"
          :disabled="form.processing"
          class="w-full rounded-xl bg-accent px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer"
        >
          <span v-if="form.processing">Verifying OTP...</span>
          <span v-else>Verify Email &amp; Continue</span>
        </button>
      </form>

      <div class="mt-5 flex items-center justify-between border-t border-line pt-4 text-xs">
        <button
          type="button"
          @click="resend"
          :disabled="resendForm.processing || !form.email || cooldownRemaining > 0"
          class="font-semibold text-accent hover:text-white disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
        >
          <span v-if="resendForm.processing">Sending...</span>
          <span v-else-if="cooldownRemaining > 0">Resend OTP ({{ cooldownRemaining }}s)</span>
          <span v-else>Resend OTP</span>
        </button>

        <Link
          :href="`/portal/login?role=${role || 'player'}`"
          class="text-zinc-400 hover:text-white transition-colors"
        >
          Back to Login
        </Link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onUnmounted, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import UidInput from '../../Components/Form/UidInput.vue';
import { applyValidationErrors, isValidEmail } from '../../Utils/formValidation';

const props = defineProps({
  email: {
    type: String,
    default: '',
  },
  role: {
    type: String,
    default: 'player',
  },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const form = useForm({
  email: props.email || '',
  otp: '',
});

const resendForm = useForm({
  email: props.email || '',
});

const otpError = computed(() => form.errors.otp || resendForm.errors.otp);
const emailError = computed(() => form.errors.email || resendForm.errors.email);

const cooldownRemaining = ref(0);
let cooldownTimer = null;

const startCooldown = (seconds = 60) => {
  if (cooldownTimer) clearInterval(cooldownTimer);
  cooldownRemaining.value = seconds;
  cooldownTimer = setInterval(() => {
    if (cooldownRemaining.value <= 1) {
      cooldownRemaining.value = 0;
      clearInterval(cooldownTimer);
      cooldownTimer = null;
      return;
    }
    cooldownRemaining.value -= 1;
  }, 1000);
};

onUnmounted(() => {
  if (cooldownTimer) clearInterval(cooldownTimer);
});

const submit = () => {
  resendForm.clearErrors();
  if (!applyValidationErrors(form, {
    email: isValidEmail(form.email) ? null : 'Please enter a valid email address.',
    otp: /^\d{6}$/.test(form.otp.trim()) ? null : 'Please enter the exact 6-digit verification OTP.',
  })) {
    return;
  }

  form.post('/portal/verify-otp');
};

const resend = () => {
  form.clearErrors();
  resendForm.email = form.email;
  if (!applyValidationErrors(resendForm, {
    email: isValidEmail(resendForm.email) ? null : 'Please enter a valid email address.',
  })) {
    return;
  }

  resendForm.post('/portal/resend-otp', {
    onSuccess: () => startCooldown(60),
  });
};
</script>
