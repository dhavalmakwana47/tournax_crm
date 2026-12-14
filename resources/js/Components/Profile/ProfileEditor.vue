<template>
  <div class="space-y-6 max-w-4xl mx-auto">
    <!-- Account Summary Card -->
    <div :class="['rounded-2xl p-5 sm:p-6 border flex flex-col sm:flex-row sm:items-center justify-between gap-4', cardClass]">
      <div class="flex items-center gap-4 min-w-0">
        <div :class="['w-14 h-14 rounded-2xl border overflow-hidden flex items-center justify-center text-lg font-bold uppercase flex-shrink-0', avatarClass]">
          <img
            v-if="displayAvatarUrl"
            :src="displayAvatarUrl"
            :alt="profile.name"
            class="w-full h-full object-cover"
          />
          <span v-else>{{ initials }}</span>
        </div>
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <h3 :class="['text-base sm:text-lg font-bold truncate', headingTextClass]">
              {{ profile.name }}
            </h3>
            <span
              v-if="profile.username"
              :class="['text-xs font-mono px-2 py-0.5 rounded-md border', pillClass]"
            >
              @{{ profile.username }}
            </span>
          </div>
          <div class="flex flex-wrap items-center gap-2 mt-1 text-xs">
            <span :class="mutedTextClass">{{ profile.email }}</span>
            <span
              v-if="profile.email_verified_at"
              class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/25"
            >
              <i class="bi bi-patch-check-fill"></i> Verified
            </span>
            <span
              v-if="profile.google_connected"
              class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-300 border border-sky-500/25"
            >
              <i class="bi bi-google"></i> Google Connected
            </span>
          </div>
          <div :class="['flex flex-wrap items-center gap-3 mt-1.5 text-[11px]', subtleTextClass]">
            <span v-if="profile.role">
              <i class="bi bi-shield-check mr-1"></i>{{ profile.role }}
            </span>
            <span v-if="profile.created_at">
              <i class="bi bi-calendar3 mr-1"></i>Joined {{ formatDate(profile.created_at) }}
            </span>
            <span v-if="profile.last_login_at">
              <i class="bi bi-clock mr-1"></i>Last login {{ formatDate(profile.last_login_at, true) }}
            </span>
          </div>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
        <a
          href="#change-password"
          :class="['inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl border transition-colors', secondaryBtnClass]"
        >
          <i class="bi bi-key"></i>
          <span>{{ passwordSectionTitle }}</span>
        </a>
        <Link
          v-if="variant === 'organizer'"
          href="/organizer/organization"
          :class="['inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl border transition-colors', secondaryBtnClass]"
        >
          <i class="bi bi-building"></i>
          <span>Organisation Info</span>
        </Link>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
      <!-- Personal Profile Form -->
      <form
        @submit.prevent="submitProfile"
        novalidate
        :class="['rounded-2xl p-5 sm:p-6 border space-y-5', cardClass]"
      >
        <div>
          <h4 :class="['text-sm font-bold flex items-center gap-2', headingTextClass]">
            <i :class="['bi bi-person-vcard', accentIconClass]"></i>
            <span>Account Details</span>
          </h4>
          <p :class="['text-xs mt-1', mutedTextClass]">
            Update your public display name and handle. Email changes are disabled to protect your account.
          </p>
        </div>

        <!-- Locked Email Address -->
        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label :class="['block text-xs font-semibold', labelTextClass]">
              Email Address
            </label>
            <span :class="['inline-flex items-center gap-1 text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded border', lockedBadgeClass]">
              <i class="bi bi-lock-fill"></i>
              Non-editable
            </span>
          </div>
          <div class="relative">
            <input
              :value="profile.email"
              type="email"
              disabled
              readonly
              aria-readonly="true"
              :class="['w-full rounded-xl px-3.5 py-2.5 pr-10 text-sm border cursor-not-allowed opacity-75', lockedInputClass]"
            />
            <i :class="['bi bi-lock-fill absolute right-3.5 top-1/2 -translate-y-1/2 text-xs', subtleTextClass]"></i>
          </div>
          <p :class="['text-[11px] mt-1.5', subtleTextClass]">
            Your login email is permanently bound to this account and cannot be edited.
          </p>
        </div>

        <!-- Display Name -->
        <div>
          <label for="profile-name" :class="['block text-xs font-semibold mb-1.5', labelTextClass]">
            Full Name <span class="text-red-400">*</span>
          </label>
          <input
            id="profile-name"
            v-model="profileForm.name"
            type="text"
            required
            maxlength="100"
            autocomplete="name"
            placeholder="Enter your name"
            :class="['w-full rounded-xl px-3.5 py-2.5 text-sm border focus:outline-none transition-colors', inputClass]"
          />
          <p v-if="profileForm.errors.name" class="text-xs text-red-400 mt-1.5">
            {{ profileForm.errors.name }}
          </p>
        </div>

        <!-- Username -->
        <div>
          <label for="profile-username" :class="['block text-xs font-semibold mb-1.5', labelTextClass]">
            Username <span :class="['font-normal', subtleTextClass]">(optional)</span>
          </label>
          <div class="relative">
            <span :class="['absolute left-3.5 top-1/2 -translate-y-1/2 text-sm select-none', subtleTextClass]">@</span>
            <input
              id="profile-username"
              v-model="profileForm.username"
              type="text"
              maxlength="50"
              autocomplete="username"
              placeholder="e.g. shadow_igl"
              :class="['w-full rounded-xl pl-8 pr-3.5 py-2.5 text-sm border focus:outline-none transition-colors', inputClass]"
            />
          </div>
          <p v-if="profileForm.errors.username" class="text-xs text-red-400 mt-1.5">
            {{ profileForm.errors.username }}
          </p>
          <p v-else :class="['text-[11px] mt-1.5', subtleTextClass]">
            3–50 characters using letters, numbers, dots, underscores, or hyphens.
          </p>
        </div>

        <!-- Character Avatar Picker (20 BGMI / Free Fire Presets) -->
        <div v-if="avatarOptions.length > 0" class="pt-1 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <label :class="['block text-xs font-semibold', labelTextClass]">
              Character Avatar
            </label>
            <button
              type="button"
              @click="randomizeAvatar"
              :class="['inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1 rounded-lg border cursor-pointer transition-colors', secondaryBtnClass]"
            >
              <i class="bi bi-shuffle"></i>
              <span>Randomize</span>
            </button>
          </div>
          <div class="grid grid-cols-5 sm:grid-cols-10 gap-2">
            <button
              v-for="(optionUrl, idx) in avatarOptions"
              :key="optionUrl"
              type="button"
              @click="profileForm.avatar = optionUrl"
              :class="[
                'aspect-square rounded-xl overflow-hidden border-2 transition cursor-pointer relative',
                profileForm.avatar === optionUrl
                  ? (isPlayer ? 'border-cyan-400 ring-2 ring-cyan-400/35 scale-105' : 'border-accent ring-2 ring-accent/35 scale-105')
                  : 'border-transparent opacity-75 hover:opacity-100 hover:border-slate-600',
              ]"
              :title="`Character Avatar #${idx + 1}`"
            >
              <img :src="optionUrl" :alt="`Character Avatar ${idx + 1}`" class="w-full h-full object-cover" />
            </button>
          </div>
          <p v-if="profileForm.errors.avatar" class="text-xs text-red-400">
            {{ profileForm.errors.avatar }}
          </p>
        </div>

        <!-- Optional Personal Google Gemini API Key (Organizer) -->
        <div v-if="variant === 'organizer'" class="pt-1 border-t border-line/70 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5">
              <label for="profile-gemini-key" :class="['block text-xs font-semibold', labelTextClass]">
                Google Gemini API Key <span :class="['font-normal', subtleTextClass]">(optional)</span>
              </label>
              <button
                type="button"
                @click="showGeminiGuide = !showGeminiGuide"
                class="w-5 h-5 rounded-full bg-elevated hover:bg-line border border-line text-sky-400 hover:text-sky-300 flex items-center justify-center cursor-pointer transition-colors"
                title="How to get a Google Gemini API key"
                aria-label="How to get a Google Gemini API key"
              >
                <i class="bi bi-info text-xs font-bold"></i>
              </button>
            </div>
            <span
              v-if="profile.has_gemini_api_key"
              class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/25"
            >
              <i class="bi bi-shield-lock-fill"></i>
              Saved ({{ profile.gemini_api_key_masked }})
            </span>
          </div>

          <!-- Clickable "i" Instructions Panel -->
          <div
            v-if="showGeminiGuide"
            class="p-3.5 rounded-xl bg-sky-950/30 border border-sky-500/35 text-[11px] text-zinc-200 space-y-2"
          >
            <div class="flex items-center justify-between gap-2">
              <span class="font-bold text-sky-300 flex items-center gap-1.5">
                <i class="bi bi-stars"></i>
                How to get your free Google Gemini API Key
              </span>
              <button
                type="button"
                @click="showGeminiGuide = false"
                class="text-zinc-400 hover:text-zinc-100 cursor-pointer"
                aria-label="Close instructions"
              >
                <i class="bi bi-x-lg"></i>
              </button>
            </div>
            <ol class="list-decimal list-inside space-y-1 text-zinc-300 leading-relaxed">
              <li>
                Open
                <a
                  href="https://aistudio.google.com/apikey"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="text-sky-400 underline hover:text-sky-300"
                >Google AI Studio (aistudio.google.com/apikey)</a>
                and sign in with your Google account.
              </li>
              <li>Click <strong>Create API Key</strong> and select or create a Google Cloud project.</li>
              <li>Copy the generated key (starts with <code class="text-sky-300">AIza...</code>) and paste it below.</li>
              <li>Click <strong>Save Profile</strong>. Your key is stored encrypted and will be used instead of the shared server key.</li>
            </ol>
          </div>

          <div class="relative">
            <input
              id="profile-gemini-key"
              v-model="profileForm.gemini_api_key"
              :type="showGeminiKey ? 'text' : 'password'"
              maxlength="255"
              autocomplete="off"
              :placeholder="profile.has_gemini_api_key ? 'Leave blank to keep saved key, or paste a new key' : 'AIza... (paste your Gemini API key)'"
              :class="['w-full rounded-xl px-3.5 py-2.5 pr-10 text-sm font-mono border focus:outline-none transition-colors', inputClass]"
            />
            <button
              type="button"
              @click="showGeminiKey = !showGeminiKey"
              :class="['absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer', subtleTextClass]"
              :title="showGeminiKey ? 'Hide key' : 'Show key'"
            >
              <i :class="['bi', showGeminiKey ? 'bi-eye-slash' : 'bi-eye']"></i>
            </button>
          </div>
          <p v-if="profileForm.errors.gemini_api_key" class="text-xs text-red-400 mt-1">
            {{ profileForm.errors.gemini_api_key }}
          </p>

          <label
            v-if="profile.has_gemini_api_key"
            class="inline-flex items-center gap-2 text-[11px] text-zinc-400 hover:text-red-300 cursor-pointer select-none pt-0.5"
          >
            <input
              v-model="profileForm.clear_gemini_api_key"
              type="checkbox"
              class="rounded border-line bg-canvas text-red-500 focus:ring-0"
            />
            <span>Remove my saved Gemini API key (fall back to platform AI quota)</span>
          </label>
        </div>

        <div class="pt-2 flex items-center justify-end gap-3">
          <button
            type="submit"
            :disabled="profileForm.processing || !profileForm.isDirty"
            :class="['px-4 py-2.5 rounded-xl text-xs font-semibold transition-colors disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer inline-flex items-center gap-2', primaryBtnClass]"
          >
            <i :class="['bi', profileForm.processing ? 'bi-arrow-repeat animate-spin' : 'bi-check2-circle']"></i>
            <span>{{ profileForm.processing ? 'Saving...' : 'Save Profile' }}</span>
          </button>
        </div>
      </form>

      <!-- Change Password Form -->
      <form
        id="change-password"
        @submit.prevent="submitPassword"
        novalidate
        :class="['rounded-2xl p-5 sm:p-6 border space-y-5 scroll-mt-24', cardClass]"
      >
        <div>
          <h4 :class="['text-sm font-bold flex items-center gap-2', headingTextClass]">
            <i :class="['bi bi-key', accentIconClass]"></i>
            <span>{{ passwordSectionTitle }}</span>
          </h4>
          <p :class="['text-xs mt-1', mutedTextClass]">
            {{ hasPassword
              ? 'Update your login password anytime using your current password.'
              : 'You signed in with Google. Set a password if you also want to log in with your email and password.' }}
          </p>
        </div>

        <!-- Current Password (only when account already has a password) -->
        <div v-if="hasPassword">
          <label for="current-password" :class="['block text-xs font-semibold mb-1.5', labelTextClass]">
            Current Password <span class="text-red-400">*</span>
          </label>
          <div class="relative">
            <input
              id="current-password"
              v-model="passwordForm.current_password"
              :type="showCurrentPassword ? 'text' : 'password'"
              required
              autocomplete="current-password"
              placeholder="Enter current password"
              :class="['w-full rounded-xl px-3.5 py-2.5 pr-10 text-sm border focus:outline-none transition-colors', inputClass]"
            />
            <button
              type="button"
              @click="showCurrentPassword = !showCurrentPassword"
              :class="['absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer', subtleTextClass]"
              :aria-label="showCurrentPassword ? 'Hide current password' : 'Show current password'"
            >
              <i :class="['bi', showCurrentPassword ? 'bi-eye-slash' : 'bi-eye']"></i>
            </button>
          </div>
          <p v-if="passwordForm.errors.current_password" class="text-xs text-red-400 mt-1.5">
            {{ passwordForm.errors.current_password }}
          </p>
        </div>

        <!-- New Password -->
        <div>
          <label for="new-password" :class="['block text-xs font-semibold mb-1.5', labelTextClass]">
            New Password <span class="text-red-400">*</span>
          </label>
          <div class="relative">
            <input
              id="new-password"
              v-model="passwordForm.password"
              :type="showNewPassword ? 'text' : 'password'"
              required
              minlength="8"
              autocomplete="new-password"
              placeholder="Enter new password"
              :class="['w-full rounded-xl px-3.5 py-2.5 pr-10 text-sm border focus:outline-none transition-colors', inputClass]"
            />
            <button
              type="button"
              @click="showNewPassword = !showNewPassword"
              :class="['absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer', subtleTextClass]"
              :aria-label="showNewPassword ? 'Hide new password' : 'Show new password'"
            >
              <i :class="['bi', showNewPassword ? 'bi-eye-slash' : 'bi-eye']"></i>
            </button>
          </div>
          <p v-if="passwordForm.errors.password" class="text-xs text-red-400 mt-1.5">
            {{ passwordForm.errors.password }}
          </p>

          <!-- Password Strength Requirements -->
          <div class="grid grid-cols-2 gap-1.5 mt-2.5 text-[11px]">
            <div
              v-for="rule in passwordChecks"
              :key="rule.label"
              class="flex items-center gap-1.5"
            >
              <i
                :class="[
                  'bi text-xs',
                  rule.passed ? 'bi-check-circle-fill text-emerald-400' : 'bi-circle text-zinc-600',
                ]"
              ></i>
              <span :class="rule.passed ? 'text-emerald-300' : subtleTextClass">{{ rule.label }}</span>
            </div>
          </div>
        </div>

        <!-- Confirm New Password -->
        <div>
          <label for="confirm-password" :class="['block text-xs font-semibold mb-1.5', labelTextClass]">
            Confirm New Password <span class="text-red-400">*</span>
          </label>
          <div class="relative">
            <input
              id="confirm-password"
              v-model="passwordForm.password_confirmation"
              :type="showConfirmPassword ? 'text' : 'password'"
              required
              minlength="8"
              autocomplete="new-password"
              placeholder="Re-enter new password"
              :class="['w-full rounded-xl px-3.5 py-2.5 pr-10 text-sm border focus:outline-none transition-colors', inputClass]"
            />
            <button
              type="button"
              @click="showConfirmPassword = !showConfirmPassword"
              :class="['absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer', subtleTextClass]"
              :aria-label="showConfirmPassword ? 'Hide confirm password' : 'Show confirm password'"
            >
              <i :class="['bi', showConfirmPassword ? 'bi-eye-slash' : 'bi-eye']"></i>
            </button>
          </div>
          <p v-if="passwordMismatch" class="text-xs text-red-400 mt-1.5">
            Passwords do not match.
          </p>
          <p v-else-if="passwordForm.password_confirmation && passwordForm.password === passwordForm.password_confirmation" class="text-xs text-emerald-400 mt-1.5">
            <i class="bi bi-check2 mr-1"></i>Passwords match
          </p>
        </div>

        <div class="pt-2 flex items-center justify-end">
          <button
            type="submit"
            :disabled="passwordForm.processing || !canSubmitPassword"
            :class="['px-4 py-2.5 rounded-xl text-xs font-semibold transition-colors disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer inline-flex items-center gap-2', secondaryBtnClass]"
          >
            <i :class="['bi', passwordForm.processing ? 'bi-arrow-repeat animate-spin' : 'bi-shield-lock']"></i>
            <span>{{ passwordSubmitLabel }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import {
  applyValidationErrors,
  validateStrongPassword,
  validateUsernameHandle,
} from '../../Utils/formValidation';

const props = defineProps({
  profile: {
    type: Object,
    required: true,
  },
  updateUrl: {
    type: String,
    required: true,
  },
  passwordUrl: {
    type: String,
    required: true,
  },
  variant: {
    type: String,
    default: 'organizer',
  },
  avatarOptions: {
    type: Array,
    default: () => [],
  },
});

const profileForm = useForm({
  name: props.profile?.name || '',
  username: props.profile?.username || '',
  avatar: props.profile?.avatar || '',
  gemini_api_key: '',
  clear_gemini_api_key: false,
});

watch(
  () => [props.profile?.name, props.profile?.username, props.profile?.avatar, props.profile?.has_gemini_api_key],
  ([newName, newUsername, newAvatar]) => {
    profileForm.defaults({
      name: newName || '',
      username: newUsername || '',
      avatar: newAvatar || '',
      gemini_api_key: '',
      clear_gemini_api_key: false,
    });
    profileForm.name = newName || '';
    profileForm.username = newUsername || '';
    profileForm.avatar = newAvatar || '';
    profileForm.gemini_api_key = '';
    profileForm.clear_gemini_api_key = false;
  },
);

const displayAvatarUrl = computed(() => profileForm.avatar || props.profile?.avatar || '');

function randomizeAvatar() {
  if (!props.avatarOptions.length) return;
  const pool = props.avatarOptions.filter((url) => url !== profileForm.avatar);
  const candidates = pool.length > 0 ? pool : props.avatarOptions;
  const pick = candidates[Math.floor(Math.random() * candidates.length)];
  profileForm.avatar = pick;
}

const showGeminiKey = ref(false);
const showGeminiGuide = ref(false);

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
});

const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);

const passwordChecks = computed(() => {
  const pwd = passwordForm.password || '';
  return [
    { label: '8+ characters', passed: pwd.length >= 8 },
    { label: 'Upper & lowercase', passed: /[a-z]/.test(pwd) && /[A-Z]/.test(pwd) },
    { label: 'At least 1 number', passed: /\d/.test(pwd) },
    { label: 'At least 1 symbol', passed: /[^A-Za-z0-9]/.test(pwd) },
  ];
});

const passwordMismatch = computed(() =>
  Boolean(passwordForm.password_confirmation)
  && passwordForm.password !== passwordForm.password_confirmation,
);

const hasPassword = computed(() => props.profile?.has_password ?? true);
const passwordSectionTitle = computed(() => (hasPassword.value ? 'Change Password' : 'Set Password'));
const passwordSubmitLabel = computed(() => {
  if (passwordForm.processing) {
    return hasPassword.value ? 'Updating...' : 'Setting...';
  }
  return hasPassword.value ? 'Update Password' : 'Set Password';
});

const canSubmitPassword = computed(() =>
  (!hasPassword.value || Boolean(passwordForm.current_password))
  && Boolean(passwordForm.password)
  && Boolean(passwordForm.password_confirmation)
  && !passwordMismatch.value,
);

const submitProfile = () => {
  const valid = applyValidationErrors(profileForm, {
    name: profileForm.name.trim() ? null : 'Please enter your display name.',
    username: validateUsernameHandle(profileForm.username, { required: false, min: 3, max: 50, allowDot: true }),
  });
  if (!valid) return;

  profileForm.put(props.updateUrl, {
    preserveScroll: true,
    onSuccess: () => {
      profileForm.gemini_api_key = '';
      profileForm.clear_gemini_api_key = false;
      showGeminiKey.value = false;
    },
  });
};

const submitPassword = () => {
  const pwdError = validateStrongPassword(passwordForm.password);
  const fieldErrors = {
    password: pwdError,
  };
  if (hasPassword.value) {
    fieldErrors.current_password = passwordForm.current_password
      ? null
      : 'Please enter your current password.';
  }

  const valid = applyValidationErrors(passwordForm, fieldErrors);
  if (!valid || passwordMismatch.value) return;

  passwordForm
    .transform((data) => (hasPassword.value
      ? data
      : { password: data.password, password_confirmation: data.password_confirmation }))
    .put(props.passwordUrl, {
      preserveScroll: true,
      onSuccess: () => passwordForm.reset(),
    });
};

const initials = computed(() => {
  const name = props.profile?.name || 'U';
  const parts = name.trim().split(/\s+/);
  if (parts.length > 1) {
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }
  return name.slice(0, 2).toUpperCase();
});

const formatDate = (iso, withTime = false) => {
  if (!iso) return '';
  const date = new Date(iso);
  if (Number.isNaN(date.getTime())) return '';
  return date.toLocaleString(undefined, withTime
    ? { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }
    : { month: 'short', day: 'numeric', year: 'numeric' });
};

const isPlayer = computed(() => props.variant === 'player');

const cardClass = computed(() =>
  isPlayer.value ? 'bg-slate-900/60 border-slate-800/80' : 'bg-surface border-line',
);
const headingTextClass = computed(() => (isPlayer.value ? 'text-white' : 'text-zinc-100'));
const labelTextClass = computed(() => (isPlayer.value ? 'text-slate-200' : 'text-zinc-200'));
const mutedTextClass = computed(() => (isPlayer.value ? 'text-slate-400' : 'text-zinc-400'));
const subtleTextClass = computed(() => (isPlayer.value ? 'text-slate-500' : 'text-zinc-500'));
const accentIconClass = computed(() => (isPlayer.value ? 'text-cyan-400' : 'text-accent'));
const avatarClass = computed(() =>
  isPlayer.value
    ? 'bg-cyan-500/15 border-cyan-500/30 text-cyan-300'
    : 'bg-elevated border-line text-zinc-100',
);
const pillClass = computed(() =>
  isPlayer.value
    ? 'bg-slate-950/60 border-slate-700 text-cyan-300'
    : 'bg-elevated border-line text-zinc-300',
);
const lockedBadgeClass = computed(() =>
  isPlayer.value
    ? 'bg-slate-950/80 border-slate-700 text-slate-400'
    : 'bg-elevated border-line text-zinc-400',
);
const lockedInputClass = computed(() =>
  isPlayer.value
    ? 'bg-slate-950/70 border-slate-800 text-slate-400'
    : 'bg-canvas border-line text-zinc-400',
);
const inputClass = computed(() =>
  isPlayer.value
    ? 'bg-slate-950/80 border-slate-800 text-white placeholder-slate-500 focus:border-cyan-500'
    : 'bg-canvas border-line text-zinc-100 placeholder-zinc-500 focus:border-accent',
);
const primaryBtnClass = computed(() =>
  isPlayer.value
    ? 'bg-cyan-500 hover:bg-cyan-400 text-slate-950 font-bold'
    : 'bg-accent hover:bg-accent-hover text-white',
);
const secondaryBtnClass = computed(() =>
  isPlayer.value
    ? 'bg-slate-800/80 hover:bg-slate-800 border-slate-700 text-slate-100'
    : 'bg-elevated hover:bg-line/70 border-line text-zinc-200',
);
</script>

