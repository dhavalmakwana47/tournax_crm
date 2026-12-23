<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import axios from 'axios';
import OrganizerLayout from '@/Layouts/OrganizerLayout.vue';

const props = defineProps({
    summary:      { type: Object, required: true },
    plans:        { type: Array,  default: () => [] },
    transactions: { type: Array,  default: () => [] },
});

// ── Tabs ──────────────────────────────────────────────────────────────────────
const activeTab = ref('overview');

// ── Razorpay ──────────────────────────────────────────────────────────────────
const loadingPlanId  = ref(null);
const errorMsg       = ref(null);
const successMsg     = ref(null);
// per-plan payment type toggle: planId -> 'one_time' | 'subscription'
const paymentTypeMap = ref({});

const getPaymentType = (plan) => paymentTypeMap.value[plan.id] ?? 'subscription';
const setPaymentType = (plan, type) => { paymentTypeMap.value[plan.id] = type; };

const openRazorpay = async (plan) => {
    errorMsg.value      = null;
    successMsg.value    = null;
    loadingPlanId.value = plan.id;
    const paymentType   = getPaymentType(plan);

    try {
        const { data } = await axios.post('/organizer/subscription/initiate', {
            plan_id:      plan.id,
            payment_type: paymentType,
        });
        const order = data.data;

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
                        plan_id:                   plan.id,
                        payment_type:              paymentType,
                        razorpay_payment_id:        response.razorpay_payment_id,
                        razorpay_signature:         response.razorpay_signature,
                        ...(isOneTime
                            ? { razorpay_order_id: response.razorpay_order_id }
                            : { razorpay_subscription_id: response.razorpay_subscription_id }
                        ),
                    });
                    successMsg.value = `🎉 You're now on the ${plan.name} plan! Refreshing…`;
                    setTimeout(() => window.location.reload(), 1800);
                } catch {
                    errorMsg.value = 'Payment received but verification failed. Please contact support.';
                }
            },
            prefill: {},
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

// ── Cancel subscription ───────────────────────────────────────────────────────
const showCancelConfirm = ref(false);
const cancelling        = ref(false);

const confirmCancel = () => {
    if (!canCancel.value) return;
    showCancelConfirm.value = true;
};
const dismissCancel = () => { showCancelConfirm.value = false; };

const submitCancel = () => {
    cancelling.value = true;
    router.post('/organizer/subscription/cancel', {}, {
        onFinish: () => { cancelling.value = false; showCancelConfirm.value = false; },
    });
};

// ── Helpers ───────────────────────────────────────────────────────────────────
const canCancel = computed(() =>
    Boolean(props.summary?.is_paid && props.summary?.payment_type === 'subscription')
);
const isCurrent = (plan) => plan.slug === props.summary.plan_slug;
const isUpgrade = (plan) => {
    const order = ['free-starter', 'pro-organizer', 'esports-suite'];
    return order.indexOf(plan.slug) > order.indexOf(props.summary.plan_slug);
};

// Normalize plan prices to numbers for safe comparisons and formatPrice
const planPrice              = (plan) => Number(plan.price ?? 0);
const planActualPrice        = (plan) => plan.actual_price ? Number(plan.actual_price) : null;
const planOneTimePrice       = (plan) => plan.one_time_price ? Number(plan.one_time_price) : null;
const planOneTimeActualPrice = (plan) => plan.one_time_actual_price ? Number(plan.one_time_actual_price) : null;
const planDisplayPrice       = (plan) =>
    getPaymentType(plan) === 'one_time' && planOneTimePrice(plan)
        ? planOneTimePrice(plan)
        : planPrice(plan);
const planDisplayActualPrice = (plan) => {
    const isOneTime = Boolean(getPaymentType(plan) === 'one_time' && planOneTimePrice(plan));
    const actual = isOneTime ? planOneTimeActualPrice(plan) : planActualPrice(plan);
    const selling = planDisplayPrice(plan);
    return actual !== null && actual > selling ? actual : null;
};
const planDiscountPercent = (plan) => {
    const actual = planDisplayActualPrice(plan);
    const selling = planDisplayPrice(plan);
    if (!actual || actual <= selling) return 0;
    return Math.round(((actual - selling) / actual) * 100);
};

const normalizeFeature = (f) => {
    if (typeof f === 'string') return { label: f, value: null, enabled: true };
    const raw   = f?.pivot?.value ?? f?.value ?? null;
    const val   = raw !== null ? String(raw).trim() : '';
    const lower = val.toLowerCase();
    const enabled = !['no', 'false', '0', 'disabled', 'none'].includes(lower);
    const hideVal = ['yes', 'no', 'true', 'false', '1', '0', ''].includes(lower);
    return { label: f?.name || 'Feature', value: hideVal ? null : val, description: f?.description || null, enabled };
};

const formatPrice = (price, currency = 'INR') => {
    const num = Number(price);
    if (num === 0) return '₹0';
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: currency === 'USD' ? 'INR' : currency,
        minimumFractionDigits: 0,
    }).format(num);
};

const formatDate = (d) => {
    if (!d) return '—';
    return new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
};

const daysRemaining = computed(() => {
    if (!props.summary?.end_date) return null;
    const end = new Date(props.summary.end_date);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    end.setHours(0, 0, 0, 0);
    return Math.ceil((end.getTime() - today.getTime()) / (1000 * 60 * 60 * 24));
});

const paymentModeLabel = computed(() => {
    if (props.summary?.payment_type === 'subscription') return 'Auto-Renew Subscription';
    if (props.summary?.payment_type === 'one_time') return 'One-Time Payment (30 days)';
    return 'Free Starter';
});

const showOverviewPaymentDetails = ref(false);
const visibleTxIds = ref({});

const hasOverviewPaymentIds = computed(() =>
    Boolean(props.summary?.razorpay_payment_id || props.summary?.razorpay_subscription_id || props.summary?.razorpay_order_id)
);

const isTxVisible = (id) => Boolean(visibleTxIds.value[id]);
const toggleTxVisibility = (id) => {
    visibleTxIds.value = {
        ...visibleTxIds.value,
        [id]: !visibleTxIds.value[id],
    };
};

const maskValue = (val) => {
    if (!val) return '—';
    const str = String(val);
    if (str.length <= 6) return '••••••';
    return `${str.slice(0, 4)}••••••${str.slice(-4)}`;
};

const usagePercent = computed(() => {
    if (!props.summary.max_tournaments) return 0;
    return Math.min(100, Math.round((props.summary.active_tournaments_count / props.summary.max_tournaments) * 100));
});

const scrimUsagePercent = computed(() => {
    if (!props.summary.max_active_scrim_series) return 0;
    return Math.min(100, Math.round(((props.summary.active_scrim_series_count ?? 0) / props.summary.max_active_scrim_series) * 100));
});

const featureRows = computed(() => [
    { label: 'Max Stages / Tournament',      value: props.summary.max_stages_per_tournament ?? 'Unlimited' },
    { label: 'Max Rounds / Tournament',      value: props.summary.max_rounds_per_tournament ?? 'Unlimited' },
    { label: 'Max Active Scrim Series',      value: props.summary.max_active_scrim_series ?? 'Unlimited' },
    { label: 'Scrim Slot Scheduling Window', value: props.summary.max_scrim_slot_days_ahead ? `Up to ${props.summary.max_scrim_slot_days_ahead} days ahead` : 'Unlimited' },
    { label: 'Auto-Generate Groups & Matches', value: props.summary.allow_auto_generate },
    { label: 'Bulk Seeding & Auto-Distribute', value: props.summary.allow_bulk_seeding },
    { label: 'Custom Point Systems',           value: props.summary.allow_custom_point_system },
    { label: 'Live Scorer & OBS Overlay',      value: props.summary.allow_live_scorer },
    { label: 'White-Label OBS Overlay',        value: props.summary.allow_white_label_obs },
    { label: 'Teams / Tournament',             value: props.summary.max_teams ? props.summary.max_teams.toLocaleString() : 'Unlimited' },
]);

const statusStyle = (status) => ({
    active:    'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
    pending:   'bg-amber-500/15 text-amber-300 border-amber-500/30',
    cancelled: 'bg-zinc-500/15 text-zinc-400 border-zinc-500/30',
    expired:   'bg-red-500/15 text-red-300 border-red-500/30',
}[status] ?? 'bg-zinc-500/15 text-zinc-400 border-zinc-500/30');

const paidTransactions = computed(() =>
    props.transactions.filter(t => t.payment_provider === 'razorpay')
);
</script>

<template>
    <Head title="My Plan — TournaX" />

    <OrganizerLayout>
        <template #title>My Plan</template>

        <div class="max-w-5xl mx-auto space-y-6">

            <!-- Alerts -->
            <div v-if="successMsg" class="flex items-center gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                <i class="bi bi-check-circle-fill flex-shrink-0"></i>
                <span>{{ successMsg }}</span>
            </div>
            <div v-if="errorMsg" class="flex items-center gap-3 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                <span>{{ errorMsg }}</span>
                <button type="button" class="ml-auto text-red-400 hover:text-red-200" @click="errorMsg = null">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <!-- Cancel Confirm Modal -->
            <div v-if="showCancelConfirm" class="fixed inset-0 z-50 flex items-center justify-center px-4">
                <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="dismissCancel"></div>
                <div class="relative z-10 w-full max-w-md rounded-2xl border border-red-500/30 bg-surface p-6 shadow-xl space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-red-500/15 border border-red-500/30 flex items-center justify-center text-red-400 flex-shrink-0">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-white">Cancel Subscription?</h3>
                            <p class="text-xs text-zinc-400 mt-0.5">You will be moved back to the Free plan immediately.</p>
                        </div>
                    </div>
                    <ul class="text-xs text-zinc-400 space-y-1.5 pl-2">
                        <li class="flex items-start gap-2"><i class="bi bi-dot text-zinc-500 mt-0.5"></i> Active tournaments will remain but new ones will be limited to the Free plan quota.</li>
                        <li class="flex items-start gap-2"><i class="bi bi-dot text-zinc-500 mt-0.5"></i> Pro features (Auto-Generate, Live Scorer, etc.) will be disabled.</li>
                        <li class="flex items-start gap-2"><i class="bi bi-dot text-zinc-500 mt-0.5"></i> This action cannot be undone — you can re-subscribe anytime.</li>
                    </ul>
                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button type="button" @click="dismissCancel" class="px-4 py-2 rounded-xl border border-line bg-elevated text-xs font-semibold text-zinc-300 hover:text-white transition-colors">
                            Keep Plan
                        </button>
                        <button type="button" :disabled="cancelling" @click="submitCancel" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-500 text-xs font-semibold text-white transition-colors disabled:opacity-60">
                            {{ cancelling ? 'Cancelling…' : 'Yes, Cancel Subscription' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tab Bar -->
            <div class="flex items-center gap-1 border-b border-line">
                <button
                    v-for="tab in [{ key: 'overview', label: 'Overview', icon: 'bi-gem' }, { key: 'transactions', label: 'Transactions', icon: 'bi-receipt' }, { key: 'plans', label: 'Upgrade', icon: 'bi-arrow-up-circle' }]"
                    :key="tab.key"
                    type="button"
                    @click="activeTab = tab.key"
                    :class="[
                        'flex items-center gap-2 px-4 py-2.5 text-xs font-semibold border-b-2 -mb-px transition-colors',
                        activeTab === tab.key
                            ? 'border-accent text-accent'
                            : 'border-transparent text-zinc-400 hover:text-zinc-200',
                    ]"
                >
                    <i :class="['bi', tab.icon]"></i>
                    {{ tab.label }}
                    <span v-if="tab.key === 'transactions' && paidTransactions.length > 0" class="px-1.5 py-0.5 rounded-md bg-elevated border border-line text-[10px] text-zinc-300">
                        {{ paidTransactions.length }}
                    </span>
                </button>
            </div>

            <!-- ── OVERVIEW TAB ── -->
            <div v-if="activeTab === 'overview'" class="space-y-5">

                <!-- Current Plan Card -->
                <div class="rounded-2xl border border-line bg-surface p-6 sm:p-7">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/40 bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-bold text-emerald-300">
                                    <i class="bi bi-check-circle-fill"></i> Active Plan
                                </span>
                                <span v-if="summary.is_paid" class="inline-flex items-center gap-1 rounded-full border border-accent/30 bg-accent/10 px-2.5 py-0.5 text-[11px] font-bold text-accent">
                                    <i class="bi bi-star-fill"></i> Paid
                                </span>
                                <span v-if="summary.payment_type === 'subscription'" class="inline-flex items-center gap-1 rounded-full border border-blue-500/30 bg-blue-500/10 px-2.5 py-0.5 text-[11px] font-bold text-blue-300">
                                    <i class="bi bi-arrow-repeat"></i> Auto-renews
                                </span>
                                <span v-else-if="summary.payment_type === 'one_time'" class="inline-flex items-center gap-1 rounded-full border border-zinc-500/30 bg-zinc-500/10 px-2.5 py-0.5 text-[11px] font-bold text-zinc-300">
                                    <i class="bi bi-1-circle"></i> One-time
                                </span>
                            </div>
                            <h2 class="text-2xl font-bold text-white">{{ summary.plan_name }}</h2>
                            <p class="mt-1 text-sm text-zinc-400">
                                <template v-if="summary.payment_type === 'subscription'">
                                    Monthly subscription — auto-renews every 30 days.
                                </template>
                                <template v-else-if="summary.payment_type === 'one_time'">
                                    One-time purchase — expires {{ summary.end_date ? formatDate(summary.end_date) : 'N/A' }}.
                                </template>
                                <template v-else>
                                    Free plan — no credit card required.
                                </template>
                            </p>
                        </div>

                        <div class="flex items-center gap-2 flex-shrink-0">
                            <!-- Cancel button — only for recurring paid subscriptions -->
                            <button
                                v-if="canCancel"
                                type="button"
                                @click="confirmCancel"
                                class="inline-flex items-center gap-2 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-2.5 text-sm font-semibold text-red-300 hover:bg-red-500/20 transition-colors"
                            >
                                <i class="bi bi-x-circle"></i>
                                Cancel Plan
                            </button>
                            <a
                                v-if="summary.plan_slug !== 'esports-suite'"
                                href="#"
                                @click.prevent="activeTab = 'plans'"
                                class="inline-flex items-center gap-2 rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover transition-colors"
                            >
                                <i class="bi bi-arrow-up-circle"></i>
                                Upgrade
                            </a>
                        </div>
                    </div>

                    <!-- Current Plan Billing & Validity Details -->
                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="rounded-xl border border-line bg-canvas px-4 py-3 space-y-1">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Plan Price</p>
                            <p class="text-sm font-bold text-white">
                                {{ summary.is_paid ? formatPrice(summary.amount, summary.currency) : 'Free' }}
                                <span class="text-xs font-normal text-zinc-400">
                                    {{ summary.is_paid ? (summary.payment_type === 'one_time' ? '/ 30 days' : `/ ${summary.billing_cycle}`) : '· forever' }}
                                </span>
                            </p>
                        </div>

                        <div class="rounded-xl border border-line bg-canvas px-4 py-3 space-y-1">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Start Date</p>
                            <p class="text-sm font-bold text-zinc-100">{{ formatDate(summary.start_date) }}</p>
                        </div>

                        <div class="rounded-xl border border-line bg-canvas px-4 py-3 space-y-1">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">
                                {{ summary.payment_type === 'subscription' ? 'Next Renewal / End' : 'End Date' }}
                            </p>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-bold text-zinc-100">
                                    {{ summary.end_date ? formatDate(summary.end_date) : (summary.is_paid ? 'Active' : 'No expiry') }}
                                </p>
                                <span
                                    v-if="daysRemaining !== null && daysRemaining >= 0"
                                    class="rounded-md border border-emerald-500/30 bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-300"
                                >
                                    {{ daysRemaining === 0 ? 'Expires today' : `${daysRemaining}d left` }}
                                </span>
                            </div>
                        </div>

                        <div class="rounded-xl border border-line bg-canvas px-4 py-3 space-y-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Payment Details</p>
                                <button
                                    v-if="hasOverviewPaymentIds"
                                    type="button"
                                    @click="showOverviewPaymentDetails = !showOverviewPaymentDetails"
                                    class="text-zinc-400 hover:text-white transition-colors cursor-pointer"
                                    :title="showOverviewPaymentDetails ? 'Hide payment details' : 'Show payment details'"
                                    :aria-label="showOverviewPaymentDetails ? 'Hide payment details' : 'Show payment details'"
                                >
                                    <i :class="showOverviewPaymentDetails ? 'bi bi-eye-slash text-xs' : 'bi bi-eye text-xs'"></i>
                                </button>
                            </div>
                            <p class="text-xs font-bold text-zinc-100 truncate">{{ paymentModeLabel }}</p>
                            <template v-if="hasOverviewPaymentIds">
                                <p
                                    v-if="summary.razorpay_payment_id"
                                    class="text-[10px] font-mono text-zinc-400 truncate"
                                    :title="showOverviewPaymentDetails ? summary.razorpay_payment_id : 'Click eye icon to reveal'"
                                >
                                    Pay: {{ showOverviewPaymentDetails ? summary.razorpay_payment_id : maskValue(summary.razorpay_payment_id) }}
                                </p>
                                <p
                                    v-if="showOverviewPaymentDetails && summary.razorpay_order_id"
                                    class="text-[10px] font-mono text-zinc-400 truncate"
                                    :title="summary.razorpay_order_id"
                                >
                                    Order: {{ summary.razorpay_order_id }}
                                </p>
                                <p
                                    v-if="summary.razorpay_subscription_id && (showOverviewPaymentDetails || !summary.razorpay_payment_id)"
                                    class="text-[10px] font-mono text-zinc-400 truncate"
                                    :title="showOverviewPaymentDetails ? summary.razorpay_subscription_id : 'Click eye icon to reveal'"
                                >
                                    Sub: {{ showOverviewPaymentDetails ? summary.razorpay_subscription_id : maskValue(summary.razorpay_subscription_id) }}
                                </p>
                            </template>
                            <p v-else class="text-[10px] text-zinc-500 capitalize">
                                Provider: {{ summary.payment_provider || 'free' }}
                            </p>
                        </div>
                    </div>

                    <!-- Usage bars -->
                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-zinc-300">Active Tournaments</span>
                                <span class="tabular-nums text-zinc-400">
                                    {{ summary.active_tournaments_count }} / {{ summary.max_tournaments ?? '∞' }}
                                </span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-canvas border border-line overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="usagePercent >= 90 ? 'bg-red-500' : usagePercent >= 70 ? 'bg-amber-500' : 'bg-accent'"
                                    :style="{ width: `${usagePercent}%` }"
                                ></div>
                            </div>
                            <p v-if="summary.max_tournaments && summary.active_tournaments_count >= summary.max_tournaments" class="text-[11px] text-amber-300">
                                <i class="bi bi-exclamation-triangle-fill mr-1"></i>
                                Tournament limit reached. Complete an event or upgrade to create more.
                            </p>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-zinc-300">Active Scrim Series</span>
                                <span class="tabular-nums text-zinc-400">
                                    {{ summary.active_scrim_series_count ?? 0 }} / {{ summary.max_active_scrim_series ?? '∞' }}
                                </span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-canvas border border-line overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="scrimUsagePercent >= 90 ? 'bg-red-500' : scrimUsagePercent >= 70 ? 'bg-amber-500' : 'bg-accent'"
                                    :style="{ width: `${scrimUsagePercent}%` }"
                                ></div>
                            </div>
                            <p v-if="summary.max_active_scrim_series && (summary.active_scrim_series_count ?? 0) >= summary.max_active_scrim_series" class="text-[11px] text-amber-300">
                                <i class="bi bi-exclamation-triangle-fill mr-1"></i>
                                Scrim series limit reached. Close a series or upgrade to add more.
                            </p>
                        </div>
                    </div>

                    <!-- Feature grid -->
                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div
                            v-for="row in featureRows"
                            :key="row.label"
                            class="flex items-center justify-between gap-3 rounded-xl border border-line bg-canvas px-4 py-3"
                        >
                            <span class="text-xs text-zinc-400">{{ row.label }}</span>
                            <span v-if="typeof row.value === 'boolean'" :class="row.value ? 'text-emerald-400' : 'text-zinc-600'">
                                <i :class="row.value ? 'bi bi-check-circle-fill' : 'bi bi-x-circle-fill'"></i>
                            </span>
                            <span v-else class="text-xs font-semibold text-zinc-200">{{ row.value }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── TRANSACTIONS TAB ── -->
            <div v-if="activeTab === 'transactions'" class="space-y-4">

                <div v-if="transactions.length === 0" class="rounded-2xl border border-line bg-surface p-6 text-center space-y-2">
                    <i class="bi bi-receipt text-2xl text-zinc-600 block"></i>
                    <p class="text-sm text-zinc-400">No transactions yet.</p>
                </div>

                <div v-else class="rounded-2xl border border-line bg-surface overflow-hidden">
                    <!-- Header -->
                    <div class="hidden lg:grid grid-cols-12 gap-3 px-5 py-3 border-b border-line bg-canvas text-[11px] font-semibold uppercase tracking-wider text-zinc-500">
                        <div class="col-span-3">Plan & Type</div>
                        <div class="col-span-2">Amount</div>
                        <div class="col-span-2">Status</div>
                        <div class="col-span-2">Start → End</div>
                        <div class="col-span-3">Transaction IDs</div>
                    </div>

                    <div class="divide-y divide-line">
                        <div
                            v-for="tx in transactions"
                            :key="tx.id"
                            class="grid grid-cols-1 lg:grid-cols-12 gap-3 px-5 py-4 hover:bg-canvas/50 transition-colors"
                        >
                            <!-- Plan & Type -->
                            <div class="lg:col-span-3 flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-elevated border border-line flex items-center justify-center flex-shrink-0">
                                    <i class="bi bi-gem text-xs text-accent"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-zinc-200 truncate">{{ tx.plan_name }}</p>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                        <span class="text-[10px] text-zinc-500 capitalize">{{ tx.billing_cycle === 'forever' ? 'Free' : tx.billing_cycle }}</span>
                                        <span class="text-[10px] px-1.5 py-0.2 rounded border border-line bg-canvas text-zinc-400 capitalize">
                                            {{ tx.payment_type === 'one_time' ? 'One-time' : tx.payment_type === 'subscription' ? 'Auto-renew' : 'Free' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Amount -->
                            <div class="lg:col-span-2 flex lg:items-center justify-between lg:justify-start">
                                <span class="text-[11px] text-zinc-500 lg:hidden">Amount</span>
                                <span class="text-xs font-semibold text-zinc-200">
                                    {{ tx.payment_provider === 'free' ? 'Free' : formatPrice(tx.price, tx.currency) }}
                                </span>
                            </div>

                            <!-- Status -->
                            <div class="lg:col-span-2 flex lg:items-center justify-between lg:justify-start">
                                <span class="text-[11px] text-zinc-500 lg:hidden">Status</span>
                                <span :class="['inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10px] font-bold capitalize', statusStyle(tx.status)]">
                                    <span class="w-1.5 h-1.5 rounded-full"
                                        :class="{
                                            'bg-emerald-400': tx.status === 'active',
                                            'bg-amber-400':   tx.status === 'pending',
                                            'bg-zinc-400':    tx.status === 'cancelled',
                                            'bg-red-400':     tx.status === 'expired',
                                        }"
                                    ></span>
                                    {{ tx.status }}
                                </span>
                            </div>

                            <!-- Validity Period (Start -> End) -->
                            <div class="lg:col-span-2 flex flex-col justify-center">
                                <span class="text-xs font-medium text-zinc-200 tabular-nums">
                                    {{ formatDate(tx.start_date) }} → {{ tx.end_date ? formatDate(tx.end_date) : (tx.payment_provider === 'free' ? 'Forever' : '—') }}
                                </span>
                                <span class="text-[10px] text-zinc-500 mt-0.5">
                                    Created: {{ formatDate(tx.created_at) }}
                                </span>
                            </div>

                            <!-- Transaction IDs -->
                            <div class="lg:col-span-3 flex items-center justify-between gap-2 min-w-0">
                                <div class="min-w-0 space-y-0.5 flex-1">
                                    <p
                                        v-if="tx.razorpay_payment_id"
                                        class="text-[10px] font-mono text-zinc-300 truncate"
                                        :title="isTxVisible(tx.id) ? tx.razorpay_payment_id : 'Click eye icon to reveal'"
                                    >
                                        Pay: {{ isTxVisible(tx.id) ? tx.razorpay_payment_id : maskValue(tx.razorpay_payment_id) }}
                                    </p>
                                    <p
                                        v-if="tx.razorpay_order_id"
                                        class="text-[10px] font-mono text-zinc-400 truncate"
                                        :title="isTxVisible(tx.id) ? tx.razorpay_order_id : 'Click eye icon to reveal'"
                                    >
                                        Order: {{ isTxVisible(tx.id) ? tx.razorpay_order_id : maskValue(tx.razorpay_order_id) }}
                                    </p>
                                    <p
                                        v-if="tx.razorpay_subscription_id"
                                        class="text-[10px] font-mono text-zinc-500 truncate"
                                        :title="isTxVisible(tx.id) ? tx.razorpay_subscription_id : 'Click eye icon to reveal'"
                                    >
                                        Sub: {{ isTxVisible(tx.id) ? tx.razorpay_subscription_id : maskValue(tx.razorpay_subscription_id) }}
                                    </p>
                                    <span v-if="!tx.razorpay_payment_id && !tx.razorpay_order_id && !tx.razorpay_subscription_id" class="text-[10px] text-zinc-500 capitalize">
                                        {{ tx.payment_provider || 'free' }}
                                    </span>
                                </div>
                                <button
                                    v-if="tx.razorpay_payment_id || tx.razorpay_order_id || tx.razorpay_subscription_id"
                                    type="button"
                                    @click="toggleTxVisibility(tx.id)"
                                    class="p-1.5 rounded-lg border border-line bg-canvas text-zinc-400 hover:text-white hover:border-zinc-600 transition-colors flex-shrink-0 cursor-pointer"
                                    :title="isTxVisible(tx.id) ? 'Hide transaction IDs' : 'Show transaction IDs'"
                                    :aria-label="isTxVisible(tx.id) ? 'Hide transaction IDs' : 'Show transaction IDs'"
                                >
                                    <i :class="isTxVisible(tx.id) ? 'bi bi-eye-slash text-xs' : 'bi bi-eye text-xs'"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Summary stats -->
                <div v-if="paidTransactions.length > 0" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-xl border border-line bg-surface px-4 py-3 text-center">
                        <p class="text-[10px] uppercase tracking-wider text-zinc-500 mb-1">Total Paid</p>
                        <p class="text-sm font-bold text-white">
                            {{ formatPrice(paidTransactions.filter(t => Boolean(t.razorpay_payment_id) && t.status !== 'pending').reduce((s, t) => s + Number(t.price), 0), 'INR') }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-line bg-surface px-4 py-3 text-center">
                        <p class="text-[10px] uppercase tracking-wider text-zinc-500 mb-1">Transactions</p>
                        <p class="text-sm font-bold text-white">{{ paidTransactions.length }}</p>
                    </div>
                    <div class="rounded-xl border border-line bg-surface px-4 py-3 text-center">
                        <p class="text-[10px] uppercase tracking-wider text-zinc-500 mb-1">Provider</p>
                        <p class="text-sm font-bold text-white capitalize">Razorpay</p>
                    </div>
                </div>
            </div>

            <!-- ── UPGRADE / PLANS TAB ── -->
            <div v-if="activeTab === 'plans'" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div
                        v-for="plan in plans"
                        :key="plan.id"
                        :class="[
                            'relative flex flex-col rounded-2xl border p-5 transition-all',
                            isCurrent(plan)
                                ? 'border-emerald-500/50 bg-emerald-500/5 ring-1 ring-emerald-500/30'
                                : 'border-line bg-surface hover:border-zinc-600',
                        ]"
                    >
                        <div v-if="isCurrent(plan)" class="absolute -top-3 left-4">
                            <span class="inline-flex items-center gap-1 rounded-full border border-emerald-500/40 bg-surface px-2.5 py-0.5 text-[10px] font-bold text-emerald-300">
                                <i class="bi bi-check-circle-fill"></i> Current
                            </span>
                        </div>

                        <div class="flex items-start justify-between gap-2 mb-3">
                            <h4 class="text-sm font-bold text-white">{{ plan.name }}</h4>
                            <span v-if="plan.slug === 'pro-organizer' && !isCurrent(plan)" class="rounded-md bg-accent/15 px-2 py-0.5 text-[10px] font-bold text-accent">Popular</span>
                        </div>

                        <div class="flex flex-wrap items-baseline gap-2 mb-4">
                            <span class="text-xl font-bold text-white">{{ formatPrice(planDisplayPrice(plan), plan.currency) }}</span>
                            <span
                                v-if="planDisplayActualPrice(plan)"
                                class="text-xs font-medium text-zinc-500 line-through"
                            >
                                {{ formatPrice(planDisplayActualPrice(plan), plan.currency) }}
                            </span>
                            <span class="text-xs text-zinc-500">{{ plan.billing_cycle === 'forever' ? '/ free' : getPaymentType(plan) === 'one_time' ? '/ 30 days' : '/ mo' }}</span>
                            <span
                                v-if="planDiscountPercent(plan) > 0"
                                class="rounded-md border border-emerald-500/30 bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-bold text-emerald-300"
                            >
                                {{ planDiscountPercent(plan) }}% OFF
                            </span>
                        </div>

                        <!-- Payment type toggle -->
                        <div v-if="planPrice(plan) > 0 && planOneTimePrice(plan)" class="flex items-center gap-1 mb-4 rounded-xl border border-line bg-canvas p-1">
                            <button
                                type="button"
                                @click="setPaymentType(plan, 'subscription')"
                                :class="[
                                    'flex-1 rounded-lg px-2 py-2 text-[11px] font-semibold transition-all',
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
                                    'flex-1 rounded-lg px-2 py-2 text-[11px] font-semibold transition-all',
                                    getPaymentType(plan) === 'one_time'
                                        ? 'bg-zinc-200 text-zinc-900 shadow-sm'
                                        : 'text-zinc-400 hover:text-zinc-200',
                                ]"
                            >
                                <i class="bi bi-1-circle mr-1"></i>One-time
                            </button>
                        </div>
                        <p v-if="planPrice(plan) > 0 && planOneTimePrice(plan)" class="text-[10px] text-zinc-500 mb-3 -mt-2">
                            <template v-if="getPaymentType(plan) === 'subscription'">
                                <i class="bi bi-arrow-repeat mr-1 text-accent"></i>Auto-renews every 30 days. Cancel anytime.
                            </template>
                            <template v-else>
                                <i class="bi bi-calendar-check mr-1 text-zinc-400"></i>Access for 30 days. No auto-renewal.
                            </template>
                        </p>

                        <ul class="flex-1 space-y-2 mb-5">
                            <li v-for="(feat, idx) in (plan.features || []).map(normalizeFeature)" :key="idx" class="flex items-start gap-2 text-xs">
                                <i :class="['bi mt-0.5 flex-shrink-0', feat.enabled ? 'bi-check-lg text-accent' : 'bi-x-lg text-zinc-600']"></i>
                                <span :class="feat.enabled ? 'text-zinc-300' : 'text-zinc-600 line-through'">{{ feat.label }}</span>
                                <span v-if="feat.value" class="ml-auto text-[10px] font-semibold text-accent flex-shrink-0">{{ feat.value }}</span>
                            </li>
                        </ul>

                        <div>
                            <div v-if="isCurrent(plan)" class="w-full rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-2.5 text-center text-xs font-semibold text-emerald-300">
                                <i class="bi bi-check-circle-fill mr-1.5"></i> Your Current Plan
                            </div>
                            <div v-else-if="!isUpgrade(plan)"
                                class="w-full rounded-xl border border-line bg-canvas px-4 py-2.5 text-center text-xs font-semibold text-zinc-500 cursor-not-allowed">
                                Lower Tier
                            </div>
                            <button v-else type="button" :disabled="loadingPlanId !== null" @click="openRazorpay(plan)"
                                :class="[
                                    'w-full rounded-xl px-4 py-2.5 text-xs font-semibold transition-colors disabled:opacity-60 disabled:cursor-not-allowed',
                                    plan.slug === 'pro-organizer' ? 'bg-accent text-white hover:bg-accent-hover' : 'border border-line bg-elevated text-zinc-200 hover:text-white',
                                ]"
                            >
                                <span v-if="loadingPlanId === plan.id" class="inline-flex items-center gap-2 justify-center">
                                    <svg class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                                    </svg>
                                    Opening…
                                </span>
                                <span v-else>
                                    {{ getPaymentType(plan) === 'one_time'
                                        ? `Buy for ${formatPrice(planOneTimePrice(plan) ?? planPrice(plan), plan.currency)}`
                                        : `Subscribe — ${formatPrice(planPrice(plan), plan.currency)}/mo`
                                    }}
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </OrganizerLayout>
</template>
