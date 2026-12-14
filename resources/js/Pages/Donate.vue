<template>
  <Head title="Donate Us & Support TournaX — Fuel Grassroots Esports" />

  <PublicLayout>
    <div class="bg-canvas text-zinc-100 overflow-x-hidden">
      <!-- Hero & Mission Section -->
      <section class="max-w-7xl mx-auto px-4 sm:px-6 pt-10 pb-10 sm:pt-16 sm:pb-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
          <div class="lg:col-span-7 space-y-5 min-w-0">
            <div class="inline-flex items-center gap-2 px-3 py-1 bg-elevated border border-line text-rose-300 text-[11px] font-semibold uppercase tracking-wider rounded-full">
              <i class="bi bi-heart-fill text-rose-400"></i>
              <span>Support Community Esports</span>
            </div>

            <h1 class="text-3xl sm:text-5xl font-bold text-zinc-100 leading-tight tracking-tight">
              Help Keep Grassroots Esports
              <span class="text-accent block sm:inline">Accessible for Every Squad.</span>
            </h1>

            <p class="text-zinc-400 text-sm sm:text-base leading-relaxed max-w-2xl">
              TournaX is built for local BGMI, Free Fire MAX, COD Mobile, and Valorant organizers and players who want pro-grade brackets, custom room management, OCR scoreboard scanning, proof verification, and live OBS overlays without enterprise gatekeeping.
            </p>

            <p class="text-zinc-400 text-sm leading-relaxed max-w-2xl">
              Every contribution goes directly into cloud match servers, real-time leaderboard infrastructure, anti-dispute proof storage, and maintaining free organizer tiers for college clubs and grassroots scrims across India.
            </p>

            <!-- Impact Stats Ribbon -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 pt-4 border-t border-line max-w-xl">
              <div class="bg-surface border border-line rounded-xl p-4">
                <div class="text-xl sm:text-2xl font-bold font-mono text-zinc-100">
                  {{ formatInr(stats.total_raised) }}
                </div>
                <div class="text-[11px] text-zinc-500 mt-0.5">Community Raised</div>
              </div>
              <div class="bg-surface border border-line rounded-xl p-4">
                <div class="text-xl sm:text-2xl font-bold font-mono text-zinc-100">
                  {{ stats.supporters_count }}
                </div>
                <div class="text-[11px] text-zinc-500 mt-0.5">Verified Supporters</div>
              </div>
              <div class="col-span-2 sm:col-span-1 bg-surface border border-line rounded-xl p-4">
                <div class="text-xl sm:text-2xl font-bold font-mono text-emerald-400">
                  100%
                </div>
                <div class="text-[11px] text-zinc-500 mt-0.5">Verified INR Checkout</div>
              </div>
            </div>

            <!-- 3 Infrastructure Pillars -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
              <div
                v-for="pillar in pillars"
                :key="pillar.title"
                class="bg-surface border border-line rounded-xl p-4 space-y-2"
              >
                <div class="w-8 h-8 rounded-lg bg-elevated border border-line flex items-center justify-center text-accent">
                  <i :class="['bi', pillar.icon]"></i>
                </div>
                <h2 class="text-xs font-bold text-zinc-100">{{ pillar.title }}</h2>
                <p class="text-[11px] text-zinc-400 leading-relaxed">{{ pillar.desc }}</p>
              </div>
            </div>
          </div>

          <!-- Right Column: Interactive Donation Checkout Card -->
          <div class="lg:col-span-5 min-w-0">
            <!-- Success Receipt Banner -->
            <div
              v-if="receipt"
              class="bg-surface border border-emerald-500/40 rounded-2xl p-5 sm:p-7 space-y-5"
            >
              <div class="flex items-start gap-3">
                <div class="w-11 h-11 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 flex items-center justify-center shrink-0">
                  <i class="bi bi-patch-check-fill text-xl"></i>
                </div>
                <div>
                  <span class="text-[10px] font-semibold uppercase tracking-wider text-emerald-400">
                    Payment Verified
                  </span>
                  <h2 class="text-xl font-bold text-zinc-100 mt-0.5">Thank You for Supporting TournaX!</h2>
                  <p class="text-xs text-zinc-400 mt-1">
                    Your contribution has been recorded securely.
                  </p>
                </div>
              </div>

              <div class="bg-canvas border border-line rounded-xl p-4 space-y-2.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-zinc-500">Receipt Number</span>
                  <span class="font-mono font-semibold text-zinc-100">{{ receipt.receipt_number }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <span class="text-zinc-500">Contributor</span>
                  <span class="font-medium text-zinc-200">{{ receipt.donor_name }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <span class="text-zinc-500">Amount Paid</span>
                  <span class="font-mono font-bold text-emerald-400">{{ formatInr(receipt.amount) }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <span class="text-zinc-500">Payment ID</span>
                  <span class="font-mono text-zinc-400 truncate max-w-[190px]">{{ receipt.razorpay_payment_id }}</span>
                </div>
              </div>

              <button
                type="button"
                @click="resetAfterSuccess"
                class="w-full py-3 rounded-xl bg-elevated hover:bg-line border border-line text-zinc-100 text-xs font-semibold transition-colors cursor-pointer"
              >
                Make Another Contribution
              </button>
            </div>

            <!-- Donation Form -->
            <form
              v-else
              @submit.prevent="startDonationCheckout"
              class="bg-surface border border-line rounded-2xl p-5 sm:p-7 space-y-6"
            >
              <div class="flex items-center justify-between gap-3 border-b border-line pb-4">
                <div>
                  <h2 class="text-lg font-bold text-zinc-100">Make a Contribution</h2>
                  <p class="text-xs text-zinc-400 mt-0.5">Select a preset tier or enter any custom amount in INR.</p>
                </div>
                <span class="text-[11px] font-mono px-2.5 py-1 rounded-lg bg-elevated border border-line text-zinc-300">
                  {{ currency }}
                </span>
              </div>

              <!-- Global Alert -->
              <div
                v-if="errorMessage"
                class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-200 text-xs flex items-start gap-2.5"
              >
                <i class="bi bi-exclamation-triangle-fill text-rose-400 mt-0.5 shrink-0"></i>
                <span>{{ errorMessage }}</span>
              </div>

              <div
                v-if="!razorpayConfigured"
                class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-200 text-xs flex items-start gap-2.5"
              >
                <i class="bi bi-info-circle-fill text-amber-400 mt-0.5 shrink-0"></i>
                <span>Online payment checkout is currently in setup mode on this environment.</span>
              </div>

              <!-- Step 1: Amount Section (Presets + Custom Amount) -->
              <div class="space-y-3">
                <div class="flex items-center justify-between">
                  <label class="text-xs font-semibold uppercase tracking-wider text-zinc-300">
                    1. Choose Amount <span class="text-rose-400">*</span>
                  </label>
                  <button
                    type="button"
                    @click="activateCustomMode"
                    :class="[
                      'text-[11px] font-semibold px-2.5 py-1 rounded-lg border transition-colors cursor-pointer',
                      isCustomAmount
                        ? 'bg-accent/15 border-accent text-accent'
                        : 'bg-elevated border-line text-zinc-300 hover:text-white'
                    ]"
                  >
                    + Custom Amount
                  </button>
                </div>

                <!-- Pre-filled Quick Amount Presets -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                  <button
                    v-for="preset in presets"
                    :key="preset.amount"
                    type="button"
                    @click="selectPreset(preset.amount)"
                    :class="[
                      'p-3 rounded-xl border text-left transition-all cursor-pointer',
                      !isCustomAmount && selectedAmount === preset.amount
                        ? 'bg-accent/15 border-accent text-white ring-1 ring-accent/50'
                        : 'bg-canvas border-line text-zinc-300 hover:border-zinc-600'
                    ]"
                  >
                    <div class="text-sm font-bold font-mono text-zinc-100">
                      {{ formatInr(preset.amount) }}
                    </div>
                    <div class="text-[10px] font-medium text-zinc-400 truncate mt-0.5">
                      {{ preset.label }}
                    </div>
                  </button>
                </div>

                <p
                  v-if="!isCustomAmount && activePreset"
                  class="text-[11px] text-zinc-400 bg-canvas border border-line rounded-lg px-3 py-2 flex items-center gap-2"
                >
                  <i class="bi bi-sparkles text-accent"></i>
                  <span>{{ activePreset.tagline }}</span>
                </p>

                <!-- Custom Amount Input -->
                <div class="space-y-1.5 pt-1">
                  <label for="custom_amount" class="block text-xs font-medium text-zinc-400">
                    Or enter custom amount (₹{{ minAmount }} – ₹{{ formatNumber(maxAmount) }})
                  </label>
                  <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-mono font-bold text-zinc-400">
                      ₹
                    </span>
                    <input
                      id="custom_amount"
                      v-model="customAmountInput"
                      type="number"
                      :min="minAmount"
                      :max="maxAmount"
                      step="1"
                      placeholder="Enter custom amount (1 - 1000)"
                      @focus="isCustomAmount = true"
                      @input="onCustomAmountInput"
                      class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl pl-8 pr-4 py-2.5 text-sm font-mono text-zinc-100 placeholder:text-zinc-600"
                    />
                  </div>
                  <p v-if="fieldErrors.amount" class="text-[11px] text-rose-400">
                    {{ fieldErrors.amount[0] }}
                  </p>
                </div>
              </div>

              <!-- Step 2: Standard Donor Information -->
              <div class="space-y-3.5 pt-2 border-t border-line">
                <span class="block text-xs font-semibold uppercase tracking-wider text-zinc-300">
                  2. Supporter Details
                </span>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label for="donor_name" class="block text-xs font-medium text-zinc-300 mb-1">
                      Full Name / Gamer Tag <span class="text-rose-400">*</span>
                    </label>
                    <input
                      id="donor_name"
                      v-model="form.donor_name"
                      type="text"
                      required
                      maxlength="120"
                      placeholder="e.g. Aarav / SoulMortal"
                      class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-zinc-100 placeholder:text-zinc-600"
                    />
                    <p v-if="fieldErrors.donor_name" class="text-[11px] text-rose-400 mt-1">
                      {{ fieldErrors.donor_name[0] }}
                    </p>
                  </div>

                  <div>
                    <label for="donor_phone" class="block text-xs font-medium text-zinc-300 mb-1">
                      Phone Number <span class="text-zinc-500">(Optional)</span>
                    </label>
                    <input
                      id="donor_phone"
                      v-model="form.donor_phone"
                      type="tel"
                      maxlength="20"
                      placeholder="+91 98765 43210"
                      class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-zinc-100 placeholder:text-zinc-600"
                    />
                    <p v-if="fieldErrors.donor_phone" class="text-[11px] text-rose-400 mt-1">
                      {{ fieldErrors.donor_phone[0] }}
                    </p>
                  </div>
                </div>

                <div>
                  <label for="donor_email" class="block text-xs font-medium text-zinc-300 mb-1">
                    Email Address <span class="text-rose-400">*</span>
                    <span class="text-[11px] text-zinc-500 font-normal">(for payment receipt)</span>
                  </label>
                  <input
                    id="donor_email"
                    v-model="form.donor_email"
                    type="email"
                    required
                    maxlength="160"
                    placeholder="you@example.com"
                    class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-zinc-100 placeholder:text-zinc-600"
                  />
                  <p v-if="fieldErrors.donor_email" class="text-[11px] text-rose-400 mt-1">
                    {{ fieldErrors.donor_email[0] }}
                  </p>
                </div>

                <div>
                  <label for="donor_message" class="block text-xs font-medium text-zinc-300 mb-1">
                    Support Message or Squad Shoutout <span class="text-zinc-500">(Optional)</span>
                  </label>
                  <textarea
                    id="donor_message"
                    v-model="form.message"
                    rows="2"
                    maxlength="500"
                    placeholder="Share a note for the TournaX team or shout out your squad..."
                    class="w-full bg-canvas border border-line focus:border-accent focus:outline-none rounded-xl px-3.5 py-2 text-xs sm:text-sm text-zinc-100 placeholder:text-zinc-600 resize-none"
                  ></textarea>
                  <p v-if="fieldErrors.message" class="text-[11px] text-rose-400 mt-1">
                    {{ fieldErrors.message[0] }}
                  </p>
                </div>

                <!-- Standard Privacy & Contribution Disclosures -->
                <div class="space-y-2.5 pt-1">
                  <label class="flex items-start gap-2.5 text-xs text-zinc-300 cursor-pointer select-none">
                    <input
                      v-model="form.is_anonymous"
                      type="checkbox"
                      class="mt-0.5 rounded border-line bg-canvas text-accent focus:ring-accent"
                    />
                    <span>Show my name as <strong>Anonymous Supporter</strong> on the public Supporters Wall.</span>
                  </label>

                  <label class="flex items-start gap-2.5 text-[11px] text-zinc-400 cursor-pointer select-none leading-relaxed">
                    <input
                      v-model="form.accepted_terms"
                      type="checkbox"
                      required
                      class="mt-0.5 rounded border-line bg-canvas text-accent focus:ring-accent"
                    />
                    <span>
                      I confirm this is a voluntary community contribution in INR to support TournaX platform operations. Contributions are non-refundable, do not qualify for 80G tax-exemption, and do not grant competitive or tournament seeding advantages. <span class="text-rose-400">*</span>
                    </span>
                  </label>
                  <p v-if="fieldErrors.accepted_terms" class="text-[11px] text-rose-400">
                    {{ fieldErrors.accepted_terms[0] }}
                  </p>
                </div>
              </div>

              <!-- Submit Action -->
              <div class="space-y-2.5 pt-1">
                <button
                  type="submit"
                  :disabled="processing || !canSubmit"
                  class="w-full py-3.5 px-5 rounded-xl bg-accent hover:bg-accent-hover disabled:opacity-50 disabled:cursor-not-allowed text-white font-semibold text-sm transition-colors flex items-center justify-center gap-2 cursor-pointer"
                >
                  <span
                    v-if="processing"
                    class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"
                  ></span>
                  <i v-else class="bi bi-heart-fill text-rose-200"></i>
                  <span>
                    {{ processing ? processingLabel : `Donate ${effectiveAmountDisplay}` }}
                  </span>
                </button>

                <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1.5 text-[11px] text-zinc-500">
                  <span class="inline-flex items-center gap-1">
                    <i class="bi bi-shield-lock-fill text-emerald-400"></i>
                    256-bit SSL Encrypted
                  </span>
                  <span class="inline-flex items-center gap-1">
                    <i class="bi bi-upi text-zinc-400"></i>
                    UPI · Cards · NetBanking
                  </span>
                </div>
              </div>
            </form>
          </div>
        </div>
      </section>

      <!-- Recent Verified Supporters Wall -->
      <section class="border-t border-line py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-6">
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
              <span class="text-[11px] font-semibold uppercase tracking-wider text-accent">
                Community Backing
              </span>
              <h2 class="text-xl sm:text-2xl font-bold text-zinc-100 mt-1">
                Recent Verified Supporters
              </h2>
            </div>
            <p class="text-xs text-zinc-400">
              Every verified contribution appears here automatically unless marked anonymous.
            </p>
          </div>

          <div
            v-if="supporters.length > 0"
            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4"
          >
            <div
              v-for="supporter in supporters"
              :key="supporter.id"
              class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3"
            >
              <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                  <div class="w-9 h-9 rounded-xl bg-accent/15 border border-accent/30 text-accent flex items-center justify-center shrink-0">
                    <i :class="['bi', supporter.is_anonymous ? 'bi-incognito' : 'bi-heart-fill']"></i>
                  </div>
                  <div class="min-w-0">
                    <div class="text-sm font-semibold text-zinc-100 truncate">
                      {{ supporter.donor_name }}
                    </div>
                    <div class="text-[11px] text-zinc-500">
                      {{ supporter.paid_at_human || 'Verified contribution' }}
                    </div>
                  </div>
                </div>
                <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-emerald-500/10 border border-emerald-500/25 text-emerald-400 shrink-0">
                  {{ formatInr(supporter.amount) }}
                </span>
              </div>

              <p v-if="supporter.message" class="text-xs text-zinc-400 italic leading-relaxed">
                &ldquo;{{ supporter.message }}&rdquo;
              </p>
            </div>
          </div>

          <div
            v-else
            class="bg-surface border border-line rounded-2xl p-8 text-center space-y-2"
          >
            <i class="bi bi-stars text-2xl text-accent"></i>
            <h3 class="text-sm font-semibold text-zinc-100">Be the First Founding Supporter</h3>
            <p class="text-xs text-zinc-400 max-w-md mx-auto">
              Use the contribution form above to back TournaX and leave a shoutout for your squad.
            </p>
          </div>
        </div>
      </section>
    </div>
  </PublicLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
  presets: {
    type: Array,
    default: () => [],
  },
  minAmount: {
    type: Number,
    default: 1,
  },
  maxAmount: {
    type: Number,
    default: 1000,
  },
  currency: {
    type: String,
    default: 'INR',
  },
  razorpayConfigured: {
    type: Boolean,
    default: false,
  },
  summary: {
    type: Object,
    default: () => ({ supporters_count: 0, total_raised: 0 }),
  },
  recentSupporters: {
    type: Array,
    default: () => [],
  },
});

const defaultPresetAmount = computed(() => {
  if (props.presets.length >= 2) return Number(props.presets[1].amount);
  if (props.presets.length >= 1) return Number(props.presets[0].amount);
  return 299;
});

const selectedAmount = ref(defaultPresetAmount.value);
const isCustomAmount = ref(false);
const customAmountInput = ref('');

const form = reactive({
  donor_name: '',
  donor_email: '',
  donor_phone: '',
  message: '',
  is_anonymous: false,
  accepted_terms: false,
});

const processing = ref(false);
const processingLabel = ref('Initializing payment...');
const errorMessage = ref('');
const fieldErrors = ref({});
const receipt = ref(null);
const stats = ref({ ...props.summary });
const supporters = ref([...props.recentSupporters]);

const pillars = [
  {
    icon: 'bi-server',
    title: 'Fast Lobby & Brackets',
    desc: 'Keeps real-time custom room updates, standings, and registration smooth under LAN traffic.',
  },
  {
    icon: 'bi-cpu',
    title: 'OCR & Proof Review',
    desc: 'Covers scoreboard OCR processing and encrypted player match proof storage.',
  },
  {
    icon: 'bi-trophy',
    title: 'Free Organizer Tiers',
    desc: 'Helps college clubs and grassroots creators run fair BGMI & Free Fire scrims at zero cost.',
  },
];

const activePreset = computed(() =>
  props.presets.find((p) => Number(p.amount) === Number(selectedAmount.value)) || null
);

const effectiveAmount = computed(() => {
  if (isCustomAmount.value) {
    const parsed = parseInt(String(customAmountInput.value || '').trim(), 10);
    return Number.isFinite(parsed) ? parsed : 0;
  }
  return Number(selectedAmount.value || 0);
});

const effectiveAmountDisplay = computed(() =>
  effectiveAmount.value > 0 ? formatInr(effectiveAmount.value) : `₹${props.minAmount}+`
);

const canSubmit = computed(() =>
  effectiveAmount.value >= props.minAmount
  && effectiveAmount.value <= props.maxAmount
  && form.donor_name.trim().length >= 2
  && form.donor_email.trim().length >= 3
  && form.accepted_terms === true
);

function selectPreset(amount) {
  isCustomAmount.value = false;
  customAmountInput.value = '';
  selectedAmount.value = Number(amount);
  fieldErrors.value = {};
}

function activateCustomMode() {
  isCustomAmount.value = true;
  if (!customAmountInput.value) {
    customAmountInput.value = String(selectedAmount.value || props.minAmount);
  }
}

function onCustomAmountInput() {
  isCustomAmount.value = true;
  if (fieldErrors.value.amount) {
    delete fieldErrors.value.amount;
  }
}

function formatNumber(val) {
  return Number(val || 0).toLocaleString('en-IN');
}

function formatInr(val) {
  return `₹${formatNumber(val)}`;
}

async function startDonationCheckout() {
  errorMessage.value = '';
  fieldErrors.value = {};

  const amount = effectiveAmount.value;
  if (!amount || amount < props.minAmount || amount > props.maxAmount) {
    errorMessage.value = `Please enter an amount between ₹${props.minAmount} and ₹${formatNumber(props.maxAmount)}.`;
    return;
  }

  if (typeof window.Razorpay === 'undefined') {
    errorMessage.value = 'Payment Checkout SDK could not load. Please disable aggressive ad blockers and refresh.';
    return;
  }

  processing.value = true;
  processingLabel.value = 'Creating payment order...';

  try {
    const initRes = await axios.post('/donate/initiate', {
      donor_name: form.donor_name,
      donor_email: form.donor_email,
      donor_phone: form.donor_phone || null,
      amount,
      message: form.message || null,
      is_anonymous: form.is_anonymous,
      accepted_terms: form.accepted_terms,
    });

    const checkout = initRes.data?.data;
    if (!checkout || !checkout.order_id || !checkout.key) {
      throw new Error(initRes.data?.message || 'Invalid payment order response from server.');
    }

    processingLabel.value = 'Waiting for payment completion...';

    const options = {
      key: checkout.key,
      amount: checkout.amount,
      currency: checkout.currency,
      name: checkout.name || 'TournaX',
      description: checkout.description || 'Support TournaX Community Esports',
      order_id: checkout.order_id,
      prefill: checkout.prefill || {},
      theme: {
        color: '#3B6FD8',
      },
      handler: async (response) => {
        await verifyDonationPayment(response);
      },
      modal: {
        ondismiss: () => {
          processing.value = false;
        },
      },
    };

    const rzp = new window.Razorpay(options);
    rzp.on('payment.failed', (response) => {
      processing.value = false;
      errorMessage.value =
        response?.error?.description || 'Payment failed or was cancelled. You were not charged.';
    });
    rzp.open();
  } catch (err) {
    processing.value = false;
    const status = err?.response?.status;
    if (status === 422 && err?.response?.data?.errors) {
      fieldErrors.value = err.response.data.errors;
      errorMessage.value = err.response.data.message || 'Please check the highlighted fields.';
    } else {
      errorMessage.value =
        err?.response?.data?.message || err?.message || 'Unable to initialize donation checkout.';
    }
  }
}

async function verifyDonationPayment(razorpayResponse) {
  processing.value = true;
  processingLabel.value = 'Verifying payment signature...';

  try {
    const verifyRes = await axios.post('/donate/verify', {
      razorpay_order_id: razorpayResponse.razorpay_order_id,
      razorpay_payment_id: razorpayResponse.razorpay_payment_id,
      razorpay_signature: razorpayResponse.razorpay_signature,
    });

    const payload = verifyRes.data?.data;
    if (payload?.donation) {
      receipt.value = payload.donation;
    }
    if (payload?.summary) {
      stats.value = payload.summary;
    }
    if (Array.isArray(payload?.recentSupporters)) {
      supporters.value = payload.recentSupporters;
    }
  } catch (err) {
    errorMessage.value =
      err?.response?.data?.message || 'Payment verification failed. Contact support with your Payment ID.';
  } finally {
    processing.value = false;
  }
}

function resetAfterSuccess() {
  receipt.value = null;
  errorMessage.value = '';
  fieldErrors.value = {};
  form.message = '';
}
</script>

