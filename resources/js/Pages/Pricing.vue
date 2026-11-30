<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import EsportsSticker from '@/Components/Public/EsportsSticker.vue';

const props = defineProps({
    plans: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);

const dashboardUrl = computed(() => {
    const roles = user.value?.roles || [];
    if (roles.includes('Organizer')) return '/organizer/dashboard';
    if (roles.includes('Player')) return '/player/dashboard';
    if (roles.includes('Super Admin') || roles.includes('Admin')) return '/dashboard';
    return '/';
});

const defaultPlans = [
    {
        id: 'free',
        name: 'Free Starter',
        slug: 'free',
        price: 0,
        currency: 'USD',
        billing_cycle: 'forever',
        description: 'Ideal for community hosts and daily scrims starting out.',
        features: [
            'Up to 3 active tournaments per month',
            'Basic stage and lobby bracket generation',
            'Standard BGMI and Valorant point calculators',
            'Automated player notifications',
            '24/7 Discord community support',
        ],
        popular: false,
        cta: 'Start Hosting Free',
        ctaRoute: '/portal/register?role=organizer',
    },
    {
        id: 'pro',
        name: 'Pro Organizer',
        slug: 'pro',
        price: 19,
        currency: 'USD',
        billing_cycle: 'monthly',
        description: 'Built for growing esports orgs running multi-lobby tournaments.',
        features: [
            'Unlimited concurrent tournaments and scrims',
            'Custom point systems and tie-breaker logic',
            'Automated lobby slot assignments',
            'Verified Organizer badge on profile',
            'Public sponsor banner placements',
            'Priority live support desk',
        ],
        popular: true,
        cta: 'Upgrade to Pro',
        ctaRoute: '/portal/register?role=organizer',
    },
    {
        id: 'enterprise',
        name: 'Esports Suite',
        slug: 'enterprise',
        price: 49,
        currency: 'USD',
        billing_cycle: 'monthly',
        description: 'Complete white-label controls for large event networks.',
        features: [
            'Everything in Pro Organizer',
            'Multi-moderator staff accounts',
            'Real-time score overlay API endpoints',
            'Dedicated match coordinator tools',
            'Custom ruleset PDF and dispute resolution desk',
            'Early access to beta platform capabilities',
        ],
        popular: false,
        cta: 'Contact Sales',
        ctaRoute: 'mailto:tournaxsupport@gmail.com',
        isExternal: true,
    },
];

const normalizeFeature = (feature) => {
    if (typeof feature === 'string') {
        return {
            label: feature,
            value: null,
            description: null,
            enabled: true,
        };
    }

    const rawValue = feature?.pivot?.value ?? feature?.value ?? null;
    const normalizedVal = rawValue !== null ? String(rawValue).trim() : '';
    const lowerVal = normalizedVal.toLowerCase();
    const enabled = !['no', 'false', '0', 'disabled', 'none'].includes(lowerVal);
    const hideExplicitValue = ['yes', 'no', 'true', 'false', '1', '0', ''].includes(lowerVal);

    return {
        label: feature?.name || feature?.title || 'Feature',
        value: hideExplicitValue ? null : normalizedVal,
        description: feature?.description || null,
        enabled,
    };
};

const finalPlans = computed(() => {
    const sourcePlans = props.plans && props.plans.length > 0 ? props.plans : defaultPlans;

    return sourcePlans.map((p) => {
        const isPopular = typeof p.popular === 'boolean'
            ? p.popular
            : (p.slug === 'pro' || p.slug === 'basic');

        return {
            ...p,
            popular: isPopular,
            normalizedFeatures: (p.features || []).map(normalizeFeature),
            cta: user.value
                ? 'Open Dashboard'
                : (p.cta || (Number(p.price) === 0 ? 'Start Hosting Free' : `Select ${p.name}`)),
            ctaRoute: user.value
                ? dashboardUrl.value
                : (p.ctaRoute || '/portal/register?role=organizer'),
            isExternal: user.value ? false : Boolean(p.isExternal),
        };
    });
});

const formatPrice = (price, currency = 'USD') => {
    const num = Number(price);
    if (num === 0) return '$0';
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        minimumFractionDigits: 0,
    }).format(num);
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
            </div>
        </div>

        <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div
                    v-for="plan in finalPlans"
                    :key="plan.id"
                    :class="[
                        'flex flex-col rounded-xl border p-6 sm:p-7',
                        plan.popular
                            ? 'border-accent bg-surface'
                            : 'border-line bg-surface',
                    ]"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold text-white">{{ plan.name }}</h2>
                        <span
                            v-if="plan.popular"
                            class="rounded-md bg-accent/15 px-2.5 py-0.5 text-xs font-semibold text-accent"
                        >
                            Popular
                        </span>
                    </div>

                    <p class="mt-2 min-h-[2.5rem] text-sm text-zinc-400">
                        {{ plan.description }}
                    </p>

                    <div class="mt-5 flex items-baseline gap-1.5 border-b border-line pb-5">
                        <span class="text-3xl font-bold tracking-tight text-white sm:text-4xl">
                            {{ formatPrice(plan.price, plan.currency) }}
                        </span>
                        <span class="text-sm text-zinc-400">
                            / {{ plan.billing_cycle === 'forever' ? 'free' : plan.billing_cycle || 'month' }}
                        </span>
                    </div>

                    <ul class="mt-6 flex-1 space-y-3 text-sm">
                        <li
                            v-for="(feat, idx) in plan.normalizedFeatures"
                            :key="idx"
                            class="flex items-start gap-2.5"
                        >
                            <svg
                                v-if="feat.enabled"
                                class="mt-0.5 h-4 w-4 shrink-0 text-accent"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <svg
                                v-else
                                class="mt-0.5 h-4 w-4 shrink-0 text-zinc-600"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                                    <span :class="feat.enabled ? 'font-medium text-zinc-200' : 'text-zinc-500 line-through'">
                                        {{ feat.label }}
                                    </span>
                                    <span
                                        v-if="feat.value"
                                        :class="[
                                            'text-xs font-medium',
                                            feat.enabled ? 'text-accent' : 'text-zinc-500',
                                        ]"
                                    >
                                        {{ feat.value }}
                                    </span>
                                </div>
                                <p v-if="feat.description" class="mt-0.5 text-xs leading-relaxed text-zinc-500">
                                    {{ feat.description }}
                                </p>
                            </div>
                        </li>
                    </ul>

                    <div class="mt-8">
                        <a
                            v-if="plan.isExternal"
                            :href="plan.ctaRoute"
                            class="block w-full rounded-lg border border-line bg-elevated px-4 py-2.5 text-center text-sm font-semibold text-white transition-colors hover:bg-surface"
                        >
                            {{ plan.cta }}
                        </a>
                        <Link
                            v-else
                            :href="plan.ctaRoute"
                            :class="[
                                'block w-full rounded-lg px-4 py-2.5 text-center text-sm font-semibold transition-colors',
                                plan.popular
                                    ? 'bg-accent text-white hover:bg-accent-hover'
                                    : 'border border-line bg-elevated text-zinc-200 hover:text-white',
                            ]"
                        >
                            {{ plan.cta }}
                        </Link>
                    </div>
                </div>
            </div>

            <div class="mt-10 rounded-xl border border-line bg-surface p-6 text-center sm:flex sm:items-center sm:justify-between sm:text-left">
                <div>
                    <h3 class="text-base font-semibold text-white">Hosting a custom LAN or campus league?</h3>
                    <p class="mt-1 text-sm text-zinc-400">Talk to us about multi-admin setups, sponsor overlays, and event billing.</p>
                </div>
                <Link
                    href="/contact"
                    class="mt-4 inline-flex rounded-lg border border-line bg-elevated px-4 py-2 text-sm font-medium text-zinc-200 transition-colors hover:text-white sm:mt-0"
                >
                    Contact Sales
                </Link>
            </div>
        </section>
    </PublicLayout>
</template>
