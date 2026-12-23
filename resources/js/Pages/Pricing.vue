<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import axios from 'axios';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import EsportsSticker from '@/Components/Public/EsportsSticker.vue';
import { useDashboardDestination } from '@/Composables/useDashboardDestination';

const props = defineProps({
    plans: { type: Array, default: () => [] },
    currentPlanSlug: { type: String, default: null },
});

const { user, dashboardUrl } = useDashboardDestination();
const isOrganizer = computed(() => user.value?.roles?.includes('Organizer'));

// ── Razorpay checkout state ──────────────────────────────────────────────────
const loadingPlanId  = ref(null);
const errorMsg       = ref(null);
const paymentTypeMap = ref({});

const getPaymentType = (plan) => paymentTypeMap.value[plan.id] ?? 'subscription';
const setPaymentType = (plan, type) => { paymentTypeMap.value[plan.id] = type; };

const openRazorpay = async (plan) => {
    errorMsg.value      = null;
    loadingPlanId.value = plan.id;
    const paymentType   = getPaymentType(plan);

    try {
        const { data } = await axios.post('/organizer/subscription/initiate', {
            plan_id:      plan.id,
            payment_type: paymentType,
        });

        const order     = data.data;
        const isOneTime = order.payment_type === 'one_time';

        const options = {
            key:         order.key_id,
            name:        'TournaX',
            description: order.plan_name,
            ...(isOneTime
                ? { amount: order.amount, currency: order.currency, order_id: order.order_id }
                : { subscription_id: order.subscription_id }
            ),
            handler: async (response) => {
                try {
                    await axios.post('/organizer/subscription/verify', {
                        plan_id:             plan.id,
                        payment_type:        paymentType,
                        razorpay_payment_id: response.razorpay_payment_id,
                        razorpay_signature:  response.razorpay_signature,
                        ...(isOneTime
                            ? { razorpay_order_id: response.razorpay_order_id }
                            : { razorpay_subscription_id: response.razorpay_subscription_id }
                        ),
                    });
                    window.location.href = dashboardUrl.value + '?subscribed=1';
                } catch {
                    errorMsg.value = 'Payment received but verification failed. Please contact support.';
                }
            },
            prefill: {
                name:  user.value?.name  || '',
                email: user.value?.email || '',
            },
            theme: { color: '#f97316' },
            modal: { ondismiss: () => { loadingPlanId.value = null; } },
        };

        const rzp = new window.Razorpay(options);
        rzp.on('payment.failed', (resp) => {
            errorMsg.value = resp.error?.description || 'Payment failed. Please try again.';
            loadingPlanId.value = null;
        });
        rzp.open();
    } catch (err) {
        errorMsg.value = err.response?.data?.message || 'Could not initiate payment. Please try again.';
        loadingPlanId.value = null;
    }
};

// ── Plan CTA resolution ──────────────────────────────────────────────────────
const resolveCta = (plan) => {
    const isFree = Number(plan.price) === 0;

    // Not logged in
    if (!user.value) {
        return { label: isFree ? 'Start Hosting Free' : `Get ${plan.name}`, action: 'link', href: '/portal/register?role=organizer' };
    }

    // Logged in — current plan
    if (props.currentPlanSlug === plan.slug) {
        return { label: 'Current Plan', action: 'dashboard', href: dashboardUrl.value };
    }

    // Logged in — not organizer (player/admin viewing pricing)
    if (!isOrganizer.value) {
        return { label: 'Open Dashboard', action: 'link', href: dashboardUrl.value };
    }

    // Organizer — free plan (already has it)
    if (isFree) {
        return { label: 'Open Dashboard', action: 'link', href: dashboardUrl.value };
    }

    // Organizer — paid plan to purchase
    return { label: `Upgrade to ${plan.name}`, action: 'purchase', planId: plan.id };
};

// ── Helpers ──────────────────────────────────────────────────────────────────
const defaultPlans = [
    {
        id: 'free', name: 'Free Starter', slug: 'free-starter', price: 0, currency: 'INR',
        billing_cycle: 'forever', max_tournaments: 2, max_teams: 32, popular: false,
        description: 'Run up to 2 active scrims or single-lobby tournaments with up to 32 teams, 1 stage, 2 rounds, and manual result entry.',
        features: ['Up to 2 active tournaments','Up to 32 teams per tournament','1 stage & 2 rounds','1 active scrim series','2-day scrim slot scheduling','Manual result entry'],
    },
    {
        id: 'pro', name: 'Pro Organizer', slug: 'pro-organizer', price: 19, currency: 'INR',
        billing_cycle: 'monthly', max_tournaments: 10, max_teams: 512, popular: true,
        description: 'Host up to 10 concurrent tournaments with 4 stages, 8 rounds, Auto-Generate, Auto-Distribute, custom scoring, and Live Scorer + OBS overlay.',
        features: ['Up to 10 concurrent tournaments','Up to 512 teams','4 stages & 8 rounds','5 active scrim series','14-day scrim slot scheduling','Auto-Generate & Auto-Distribute','Custom point systems','Live Scorer & OBS Overlay'],
    },
    {
        id: 'enterprise', name: 'Esports Suite', slug: 'esports-suite', price: 49, currency: 'INR',
        billing_cycle: 'monthly', max_tournaments: null, max_teams: 10000, popular: false,
        description: 'Full scale for major qualifiers — unlimited events, 10,000 teams, white-label OBS overlays.',
        features: ['Unlimited tournaments','Up to 10,000 teams','Unlimited stages & rounds','Unlimited scrim series','Unlimited scrim slot scheduling','Everything in Pro','White-label OBS Overlay'],
    },
];

const normalizeFeature = (feature) => {
    if (typeof feature === 'string') return { label: feature, value: null, enabled: true };
    const rawValue = feature?.pivot?.value ?? feature?.value ?? null;
    const val = rawValue !== null ? String(rawValue).trim() : '';
    const lower = val.toLowerCase();
    const enabled = !['no', 'false', '0', 'disabled', 'none'].includes(lower);
    const hideVal = ['yes', 'no', 'true', 'false', '1', '0', ''].includes(lower);
    return { label: feature?.name || 'Feature', value: hideVal ? null : val, description: feature?.description || null, enabled };
};

const finalPlans = computed(() => {
    const source = props.plans?.length > 0 ? props.plans : defaultPlans;
    return source.map((p) => ({
        ...p,
        one_time_price:        p.one_time_price ? Number(p.one_time_price) : null,
        one_time_actual_price: p.one_time_actual_price ? Number(p.one_time_actual_price) : null,
        actual_price:          p.actual_price ? Number(p.actual_price) : null,
        price:                 Number(p.price ?? 0),
        popular:               typeof p.popular === 'boolean' ? p.popular : p.slug === 'pro-organizer',
        normalizedFeatures:    (p.features || []).map(normalizeFeature),
        cta:                   resolveCta(p),
    }));
});

const activeDisplayPrice = (plan) =>
    plan.one_time_price && getPaymentType(plan) === 'one_time'
        ? plan.one_time_price
        : plan.price;

const activeActualPrice = (plan) => {
    const isOneTime = Boolean(plan.one_time_price && getPaymentType(plan) === 'one_time');
    const actual = isOneTime ? plan.one_time_actual_price : plan.actual_price;
    const selling = activeDisplayPrice(plan);
    return actual !== null && actual > selling ? actual : null;
};

const discountPercent = (plan) => {
    const actual = activeActualPrice(plan);
    const selling = activeDisplayPrice(plan);
    if (!actual || actual <= selling) return 0;
    return Math.round(((actual - selling) / actual) * 100);
};

const formatPrice = (price, currency = 'INR') => {
    const num = Number(price);
    if (num === 0) return '₹0';
    return new Intl.NumberFormat('en-IN', { style: 'currency', currency: currency === 'USD' ? 'INR' : currency, minimumFractionDigits: 0 }).format(num);
};

const billingLabel = (cycle) => {
    if (!cycle || cycle === 'forever') return 'free forever';
    if (cycle === 'monthly') return '/ month';
    return `/ ${cycle}`;
};
</script>

<template>
    <Head title="Pricing Plans - TournaX Esports" />

    <PublicLayout>
        <div class="border-b border-line bg-surface/40">
            <div class="mx-auto max-w-6xl px-4 py-10 text-center sm:px-6 sm:py-14 lg:px-8">
                <div class="flex justify-center mb-3">
                    <EsportsSticker variant="bracket" size-class="w-12 h-12" />
                </div>
                <span class="inline-flex items-center rounded-md border border-line bg-elevated px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-accent">
                    Organizer Plans
                </span>
                <h1 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">
                    Simple, predictable pricing
                </h1>
                <p class="mx-auto mt-3 max-w-2xl text-base text-zinc-400">
                    Start running daily scrims for free and scale your organizer workspace as your tournament series grows.
                </p>
                <p class="mx-auto mt-2 inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-1 text-xs font-medium text-emerald-300">
                    Players always join tournaments, claim squads, and track live matches 100% free — no plan required.
                </p>
            </div>
        </div>

        <!-- Error banner -->
        <div v-if="errorMsg" class="mx-auto max-w-6xl px-4 pt-6 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                <span>{{ errorMsg }}</span>
                <button type="button" class="ml-auto text-red-400 hover:text-red-200" @click="errorMsg = null">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 pt-3 lg:grid-cols-3 lg:items-stretch">
                <div
                    v-for="plan in finalPlans"
                    :key="plan.id"
                    :class="[
                        'relative flex min-w-0 flex-col rounded-2xl border p-6 transition-colors sm:p-7',
                        plan.popular ? 'border-accent bg-surface shadow-lg shadow-accent/5' : 'border-line bg-surface',
                        currentPlanSlug === plan.slug ? 'ring-2 ring-emerald-500/50' : '',
                    ]"
                >
                    <!-- Current plan badge -->
                    <div v-if="currentPlanSlug === plan.slug" class="absolute -top-3.5 left-1/2 z-10 -translate-x-1/2 whitespace-nowrap">
                        <span class="inline-flex items-center gap-1 rounded-full border border-emerald-500/40 bg-[#0d221c] px-3 py-0.5 text-[11px] font-bold text-emerald-300 shadow-sm">
                            <i class="bi bi-check-circle-fill"></i> Your Plan
                        </span>
                    </div>

                    <!-- Plan header -->
                    <div class="flex min-h-[1.75rem] items-center justify-between gap-2">
                        <h2 class="truncate text-lg font-semibold text-white">{{ plan.name }}</h2>
                        <span v-if="plan.popular && currentPlanSlug !== plan.slug" class="shrink-0 rounded-md bg-accent/15 px-2.5 py-0.5 text-xs font-semibold text-accent">
                            Popular
                        </span>
                    </div>

                    <p class="mt-2 text-sm leading-relaxed text-zinc-400 lg:min-h-[5.5rem]">{{ plan.description }}</p>

                    <!-- Price row (aligned on same baseline across all cards) -->
                    <div class="mt-4 border-b border-line pb-4 lg:min-h-[3.75rem]">
                        <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                            <span class="text-3xl font-bold tracking-tight text-white sm:text-4xl">
                                {{ formatPrice(activeDisplayPrice(plan), plan.currency) }}
                            </span>
                            <span
                                v-if="activeActualPrice(plan)"
                                class="text-base font-medium text-zinc-500 line-through"
                            >
                                {{ formatPrice(activeActualPrice(plan), plan.currency) }}
                            </span>
                            <span class="text-sm text-zinc-400">
                                <template v-if="plan.one_time_price && getPaymentType(plan) === 'one_time'">
                                    / 30 days
                                </template>
                                <template v-else>
                                    {{ billingLabel(plan.billing_cycle) }}
                                </template>
                            </span>
                            <span
                                v-if="discountPercent(plan) > 0"
                                class="rounded-md border border-emerald-500/30 bg-emerald-500/10 px-2 py-0.5 text-[11px] font-bold text-emerald-300"
                            >
                                {{ discountPercent(plan) }}% OFF
                            </span>
                        </div>
                    </div>

                    <!-- Consistent billing-mode slot so quota boxes and features align horizontally -->
                    <div class="mt-4 lg:min-h-[4.25rem]">
                        <template v-if="plan.price > 0 && plan.one_time_price">
                            <div class="flex items-center gap-1 rounded-xl border border-line bg-canvas p-1">
                                <button
                                    type="button"
                                    @click="setPaymentType(plan, 'subscription')"
                                    :class="[
                                        'flex-1 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all',
                                        getPaymentType(plan) === 'subscription'
                                            ? 'bg-accent text-white shadow-sm'
                                            : 'text-zinc-400 hover:text-zinc-200',
                                    ]"
                                >
                                    <i class="bi bi-arrow-repeat mr-1"></i>Monthly
                                </button>
                                <button
                                    type="button"
                                    @click="setPaymentType(plan, 'one_time')"
                                    :class="[
                                        'flex-1 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all',
                                        getPaymentType(plan) === 'one_time'
                                            ? 'bg-zinc-200 text-zinc-900 shadow-sm'
                                            : 'text-zinc-400 hover:text-zinc-200',
                                    ]"
                                >
                                    <i class="bi bi-1-circle mr-1"></i>One-time
                                </button>
                            </div>
                            <p class="mt-1.5 text-[11px] text-zinc-500">
                                <template v-if="getPaymentType(plan) === 'subscription'">
                                    <i class="bi bi-arrow-repeat mr-1 text-accent"></i>Auto-renews every 30 days. Cancel anytime.
                                </template>
                                <template v-else>
                                    <i class="bi bi-calendar-check mr-1"></i>One-time access for 30 days. No auto-renewal.
                                </template>
                            </p>
                        </template>
                        <template v-else-if="plan.price === 0">
                            <div class="flex items-center justify-center gap-2 rounded-xl border border-line/70 bg-canvas/60 px-3 py-2 text-xs font-medium text-zinc-400">
                                <i class="bi bi-infinity text-emerald-400"></i>
                                <span>Lifetime Free Organizer Tier</span>
                            </div>
                            <p class="mt-1.5 text-[11px] text-zinc-500">
                                <i class="bi bi-shield-check mr-1 text-emerald-400"></i>No credit card required. Always free.
                            </p>
                        </template>
                        <template v-else>
                            <div class="flex items-center justify-center gap-2 rounded-xl border border-line/70 bg-canvas/60 px-3 py-2 text-xs font-medium text-zinc-400">
                                <i class="bi bi-arrow-repeat text-accent"></i>
                                <span>Standard {{ plan.billing_cycle }} billing</span>
                            </div>
                            <p class="mt-1.5 text-[11px] text-zinc-500">
                                Cancel anytime from your organizer dashboard.
                            </p>
                        </template>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-2 text-xs">
                        <div class="rounded-lg border border-line bg-canvas px-3 py-2">
                            <span class="block text-[10px] uppercase tracking-wider text-zinc-500">Active Events</span>
                            <span class="font-semibold text-zinc-200">
                                {{ plan.max_tournaments ? `${plan.max_tournaments} concurrent` : 'Unlimited' }}
                            </span>
                        </div>
                        <div class="rounded-lg border border-line bg-canvas px-3 py-2">
                            <span class="block text-[10px] uppercase tracking-wider text-zinc-500">Teams / Event</span>
                            <span class="font-semibold text-zinc-200">
                                {{ plan.max_teams ? `Up to ${Number(plan.max_teams).toLocaleString()}` : 'Unlimited' }}
                            </span>
                        </div>
                    </div>

                    <ul class="mt-5 flex-1 space-y-2.5 border-t border-line pt-5 text-sm">
                        <li v-for="(feat, idx) in plan.normalizedFeatures" :key="idx" class="flex items-center gap-2.5">
                            <svg v-if="feat.enabled" class="h-4 w-4 shrink-0 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <svg v-else class="h-4 w-4 shrink-0 text-zinc-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <div class="flex min-w-0 flex-1 items-center justify-between gap-2">
                                <span
                                    :class="[
                                        'inline-flex items-center gap-1.5 truncate',
                                        feat.enabled ? 'font-medium text-zinc-200' : 'text-zinc-500',
                                    ]"
                                    :title="feat.description || feat.label"
                                >
                                    <span class="truncate">{{ feat.label }}</span>
                                    <i
                                        v-if="feat.description"
                                        class="bi bi-info-circle shrink-0 text-[11px] text-zinc-600 transition-colors hover:text-zinc-300"
                                        :title="feat.description"
                                    ></i>
                                </span>
                                <span v-if="feat.value" :class="['shrink-0 text-xs font-semibold', feat.enabled ? 'text-accent' : 'text-zinc-500']">
                                    {{ feat.value }}
                                </span>
                            </div>
                        </li>
                    </ul>

                    <div class="mt-8">
                        <!-- External link (Contact Sales) -->
                        <a
                            v-if="plan.cta.action === 'external'"
                            :href="plan.cta.href"
                            class="block w-full rounded-lg border border-line bg-elevated px-4 py-2.5 text-center text-sm font-semibold text-white transition-colors hover:bg-surface"
                        >
                            {{ plan.cta.label }}
                        </a>

                        <!-- Link / dashboard (use native anchor for Blade /dashboard so Inertia does not open a modal) -->
                        <component
                            :is="plan.cta.href === '/dashboard' ? 'a' : Link"
                            v-else-if="plan.cta.action === 'link' || plan.cta.action === 'dashboard'"
                            :href="plan.cta.href"
                            :class="[
                                'block w-full rounded-lg px-4 py-2.5 text-center text-sm font-semibold transition-colors',
                                plan.cta.action === 'dashboard'
                                    ? 'border border-emerald-500/40 bg-emerald-500/10 text-emerald-300 hover:bg-emerald-500/20'
                                    : plan.popular
                                        ? 'bg-accent text-white hover:bg-accent-hover'
                                        : 'border border-line bg-elevated text-zinc-200 hover:text-white',
                            ]"
                        >
                            {{ plan.cta.label }}
                        </component>

                        <!-- Razorpay purchase button -->
                        <button
                            v-else-if="plan.cta.action === 'purchase'"
                            type="button"
                            :disabled="loadingPlanId !== null"
                            @click="openRazorpay(plan)"
                            :class="[
                                'block w-full rounded-lg px-4 py-2.5 text-center text-sm font-semibold transition-colors disabled:opacity-60 disabled:cursor-not-allowed',
                                plan.popular
                                    ? 'bg-accent text-white hover:bg-accent-hover'
                                    : 'border border-line bg-elevated text-zinc-200 hover:text-white',
                            ]"
                        >
                            <span v-if="loadingPlanId === plan.id" class="inline-flex items-center gap-2">
                                <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                                </svg>
                                Opening checkout…
                            </span>
                            <span v-else>
                                {{ getPaymentType(plan) === 'one_time' ? `Buy for ${formatPrice(plan.one_time_price ?? plan.price, plan.currency)}` : plan.cta.label }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="mt-10 rounded-xl border border-line bg-surface p-6 text-center sm:flex sm:items-center sm:justify-between sm:text-left">
                <div>
                    <h3 class="text-base font-semibold text-white">Hosting a custom LAN or campus league?</h3>
                    <p class="mt-1 text-sm text-zinc-400">Talk to us about multi-admin setups, sponsor overlays, and event billing.</p>
                </div>
                <Link href="/contact" class="mt-4 inline-flex rounded-lg border border-line bg-elevated px-4 py-2 text-sm font-medium text-zinc-200 transition-colors hover:text-white sm:mt-0">
                    Contact Sales
                </Link>
            </div>
        </section>
    </PublicLayout>
</template>
