<template>
  <Head title="Create Portal Account - TournaX" />

  <div class="min-h-screen bg-canvas text-zinc-100 flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-md rounded-2xl border border-line bg-surface p-6 sm:p-8">
      <div class="text-center mb-6">
        <Link href="/" class="text-2xl font-bold tracking-tight text-white">
          Tourna<span class="text-accent">X</span>
        </Link>
        <p class="mt-1.5 text-sm text-zinc-400">Create your portal account</p>
      </div>

      <form @submit.prevent="submit" novalidate class="space-y-4">
        <div>
          <label class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-2">
            Account Role
          </label>
          <div class="grid grid-cols-2 gap-3">
            <button
              type="button"
              @click="form.role = 'player'"
              :class="[
                'flex flex-col items-center justify-center rounded-xl border p-3 text-center transition-colors cursor-pointer',
                form.role === 'player'
                  ? 'border-accent bg-accent/15 text-white'
                  : 'border-line bg-elevated text-zinc-400 hover:text-zinc-200',
              ]"
            >
              <i class="bi bi-controller text-lg mb-1"></i>
              <span class="text-xs font-semibold">Player</span>
            </button>

            <button
              type="button"
              @click="form.role = 'organizer'"
              :class="[
                'flex flex-col items-center justify-center rounded-xl border p-3 text-center transition-colors cursor-pointer',
                form.role === 'organizer'
                  ? 'border-accent bg-accent/15 text-white'
                  : 'border-line bg-elevated text-zinc-400 hover:text-zinc-200',
              ]"
            >
              <i class="bi bi-trophy text-lg mb-1"></i>
              <span class="text-xs font-semibold">Organizer</span>
            </button>
          </div>
          <p v-if="form.errors.role" class="mt-1 text-xs text-rose-400">{{ form.errors.role }}</p>
        </div>

        <div>
          <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">
            Full Name
          </label>
          <input
            id="name"
            v-model="form.name"
            type="text"
            required
            placeholder="Alex Mercer"
            class="w-full rounded-xl border border-line bg-elevated px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
          />
          <p v-if="form.errors.name" class="mt-1 text-xs text-rose-400">{{ form.errors.name }}</p>
        </div>

        <div>
          <label for="username" class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">
            Username
          </label>
          <input
            id="username"
            v-model="form.username"
            type="text"
            required
            placeholder="alex_esports"
            class="w-full rounded-xl border border-line bg-elevated px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
          />
          <p class="mt-1 text-[11px] text-zinc-500">Letters, numbers, dashes, or underscores only.</p>
          <p v-if="form.errors.username" class="mt-1 text-xs text-rose-400">{{ form.errors.username }}</p>
        </div>

        <div>
          <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">
            Email Address
          </label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            required
            placeholder="you@example.com"
            class="w-full rounded-xl border border-line bg-elevated px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
          />
          <p class="mt-1 text-[11px] text-zinc-500">We will send a 6-digit OTP to verify this address.</p>
          <p v-if="form.errors.email" class="mt-1 text-xs text-rose-400">{{ form.errors.email }}</p>
        </div>

        <div>
          <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">
            Password
          </label>
          <PasswordInput
            id="password"
            v-model="form.password"
            autocomplete="new-password"
            required
          />
          <p class="mt-1 text-[11px] text-zinc-500">Min. 8 chars with uppercase, lowercase, number, and symbol.</p>
          <p v-if="form.errors.password" class="mt-1 text-xs text-rose-400">{{ form.errors.password }}</p>
        </div>

        <div>
          <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-zinc-400 mb-1.5">
            Confirm Password
          </label>
          <PasswordInput
            id="password_confirmation"
            v-model="form.password_confirmation"
            autocomplete="new-password"
            required
          />
          <p v-if="form.errors.password_confirmation" class="mt-1 text-xs text-rose-400">{{ form.errors.password_confirmation }}</p>
        </div>

        <button
          type="submit"
          :disabled="form.processing"
          class="w-full rounded-xl bg-accent px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50 flex items-center justify-center gap-2 cursor-pointer"
        >
          <span v-if="form.processing">Sending Verification OTP...</span>
          <span v-else>Register &amp; Send OTP</span>
          <i class="bi bi-arrow-right text-xs"></i>
        </button>
      </form>

      <div class="mt-4">
        <GoogleAuthButton :role="form.role" label="Sign up with Google" />
      </div>

      <div class="mt-6 border-t border-line pt-4 flex flex-col gap-2 text-center text-xs">
        <Link
          :href="`/portal/login?role=${form.role}`"
          class="font-medium text-zinc-400 hover:text-white transition-colors"
        >
          Already verified? Sign in
        </Link>
        <Link
          href="/portal/verify-otp"
          class="font-medium text-accent hover:text-white transition-colors"
        >
          Have an OTP code already? Verify email
        </Link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GoogleAuthButton from '../../Components/Auth/GoogleAuthButton.vue';
import PasswordInput from '../../Components/Auth/PasswordInput.vue';
import {
  applyValidationErrors,
  isValidEmail,
  validateStrongPassword,
  validateUsernameHandle,
} from '../../Utils/formValidation';

const props = defineProps({
  preselectedRole: {
    type: String,
    default: 'player',
  },
});

const form = useForm({
  role: 'player',
  name: '',
  username: '',
  email: '',
  password: '',
  password_confirmation: '',
});

onMounted(() => {
  if (props.preselectedRole === 'organizer' || props.preselectedRole === 'player') {
    form.role = props.preselectedRole;
  }
});

const submit = () => {
  const pwdError = validateStrongPassword(form.password);
  const confirmError = !pwdError && form.password !== form.password_confirmation
    ? 'Password confirmation does not match.'
    : null;

  const valid = applyValidationErrors(form, {
    name: form.name.trim() ? null : 'Please enter your full name.',
    username: validateUsernameHandle(form.username, { required: true, min: 1, max: 50 }),
    email: isValidEmail(form.email) ? null : 'Please enter a valid email address.',
    password: pwdError,
    password_confirmation: confirmError,
  });

  if (!valid) return;

  form.post('/portal/register', {
    onFinish: () => form.reset('password', 'password_confirmation'),
  });
};
</script>
