<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import EsportsSticker from '@/Components/Public/EsportsSticker.vue';

const searchQuery = ref('');
const activeFaqId = ref(null);
const selectedCategory = ref('All');

const toggleFaq = (id) => {
    activeFaqId.value = activeFaqId.value === id ? null : id;
};

const faqData = [
    {
        category: 'Getting Started',
        items: [
            {
                id: 'gs-1',
                q: 'What is TournaX?',
                a: 'TournaX is a tournament management and esports networking platform built for mobile and PC players, organizers, and squad managers. Create tournaments, manage lobbies, track live point standings, and organize teams in one place.',
            },
            {
                id: 'gs-2',
                q: 'Is TournaX free to use?',
                a: 'Yes. Players can register, create squads, join open tournaments, and track stats completely free. Organizers also get access to a generous Free Starter tier, with optional Pro and Suite subscriptions for larger scrims and commercial brackets.',
            },
            {
                id: 'gs-3',
                q: 'Which games are supported on TournaX?',
                a: 'TournaX supports popular esports titles including BGMI (Battlegrounds Mobile India), Free Fire MAX, COD Mobile, Valorant, CS2, and other Battle Royale or 5v5 competitive titles.',
            },
            {
                id: 'gs-4',
                q: 'How do I download the mobile app?',
                a: 'You can grab the latest Android Beta release on our Download Beta page. Simply download the build from Google Play and sign in with your TournaX account.',
            },
        ],
    },
    {
        category: 'Teams & Players',
        items: [
            {
                id: 'tp-1',
                q: 'How do I create or join a squad?',
                a: 'From the Team Dashboard in the TournaX app, tap Create Team to register your roster tag, logo, and captain. You can generate invite links or search for teammates via their in-game IGN or player ID.',
            },
            {
                id: 'tp-2',
                q: 'How many players can be on a team roster?',
                a: 'A standard squad includes 4 core players plus up to 2 substitutes (total 6 members). Rosters can be tailored per tournament rules before lock-in deadlines.',
            },
            {
                id: 'tp-3',
                q: 'Can I update my In-Game Name (IGN) or UID after registering?',
                a: 'Yes, you can update your profile IGN and Character ID in Profile Settings. Note that once a tournament locks rosters, mid-tournament ID changes require organizer approval.',
            },
        ],
    },
    {
        category: 'Tournaments',
        items: [
            {
                id: 'tn-1',
                q: 'How do organizers configure custom point systems?',
                a: 'In the Organizer Panel, navigate to Point Systems or any lobby group to configure placement points (1st through 16th+), per-kill points, and tie-breaker criteria. Standings recalculate automatically when scores are submitted.',
            },
            {
                id: 'tn-2',
                q: 'How do players receive Room IDs and Passwords?',
                a: 'Once an organizer sets Room ID & Password inside the scheduled match card, players assigned to that lobby group receive push notifications and see the credentials unlocked 15 minutes prior to match start.',
            },
            {
                id: 'tn-3',
                q: 'What happens in case of a tie in Battle Royale standings?',
                a: 'TournaX automatically applies standard esports tie-breakers: Total Winner Chicken Dinners (WWCD), followed by Total Placement Points, Total Kill Points, and finally placement in the latest match.',
            },
            {
                id: 'tn-4',
                q: 'How are match scores verified and submitted?',
                a: 'Organizers and appointed moderators can enter or verify match rankings and team eliminations directly from the match scoreboard panel or review player-uploaded end-screen proof screenshots.',
            },
        ],
    },
    {
        category: 'Account & Billing',
        items: [
            {
                id: 'ab-1',
                q: 'What does an Organizer Subscription unlock?',
                a: 'Pro Organizer (up to 10 active events & 512 teams/event) and Esports Suite (unlimited active events & up to 10,000 teams/event) unlock multi-stage brackets, 1-click Auto-Generate groups & matches, Auto-Distribute squad seeding, custom point systems, and real-time Live Scorer + OBS broadcast overlays. Players always join and compete 100% free.',
            },
            {
                id: 'ab-2',
                q: 'Can I cancel or downgrade my organizer plan anytime?',
                a: 'Yes. Subscriptions can be paused or downgraded directly from Billing Settings. Your upgraded organizer tools remain active until the end of the current billing cycle.',
            },
            {
                id: 'ab-3',
                q: 'How do I delete my TournaX account?',
                a: 'You can request permanent account deletion inside Account Settings in the app or by emailing our support desk at tournaxsupport@gmail.com.',
            },
        ],
    },
    {
        category: 'Technical Support',
        items: [
            {
                id: 'ts-1',
                q: 'I did not receive push notifications for my match lobby.',
                a: 'Verify that notification permissions are enabled for the TournaX app in your device settings and ensure battery optimization does not restrict background notifications.',
            },
            {
                id: 'ts-2',
                q: 'How do I report a bug, unfair player, or glitch?',
                a: 'Use the Contact Us page or email tournaxsupport@gmail.com with screenshots, match ID, and a brief summary so our technical and moderation team can investigate promptly.',
            },
        ],
    },
];

const categoryNames = ['All', ...faqData.map((cat) => cat.category)];

const filteredCategories = computed(() => {
    const q = searchQuery.value.toLowerCase().trim();
    const base = selectedCategory.value === 'All'
        ? faqData
        : faqData.filter((cat) => cat.category === selectedCategory.value);

    if (!q) return base;

    return base
        .map((cat) => ({
            ...cat,
            items: cat.items.filter(
                (item) => item.q.toLowerCase().includes(q) || item.a.toLowerCase().includes(q)
            ),
        }))
        .filter((cat) => cat.items.length > 0);
});
</script>

<template>
    <Head title="FAQ - TournaX Esports Platform" />

    <PublicLayout>
        <div class="border-b border-line bg-surface/40">
            <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center rounded-md border border-line bg-elevated px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-accent">
                            Knowledge Base
                        </span>
                        <h1 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">
                            Frequently Asked Questions
                        </h1>
                        <p class="mt-2 text-base text-zinc-400">
                            Quick answers on squads, point systems, match lobbies, billing, and the Android Beta app.
                        </p>
                    </div>
                    <EsportsSticker variant="crosshair" size-class="hidden sm:block w-16 h-16 shrink-0" />
                </div>

                <!-- Search Input -->
                <div class="relative mt-6">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Search topics like Room ID, point system, squad, beta..."
                        class="w-full rounded-lg border border-line bg-elevated py-2.5 pl-10 pr-4 text-sm text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
                    />
                </div>

                <!-- Category Filter Pills -->
                <div class="mt-4 flex flex-wrap gap-2">
                    <button
                        v-for="catName in categoryNames"
                        :key="catName"
                        type="button"
                        @click="selectedCategory = catName"
                        :class="[
                            'rounded-md border px-3 py-1.5 text-xs font-medium transition-colors',
                            selectedCategory === catName
                                ? 'border-accent bg-accent/15 text-white'
                                : 'border-line bg-surface text-zinc-400 hover:bg-elevated hover:text-zinc-200',
                        ]"
                    >
                        {{ catName }}
                    </button>
                </div>
            </div>
        </div>

        <section class="mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
            <div v-if="filteredCategories.length === 0" class="rounded-xl border border-line bg-surface p-10 text-center">
                <p class="text-base font-medium text-zinc-300">No matching answers found</p>
                <p class="mt-1 text-sm text-zinc-500">Try a broader keyword or switch the category filter above.</p>
                <button
                    type="button"
                    @click="searchQuery = ''; selectedCategory = 'All'"
                    class="mt-4 rounded-lg border border-line bg-elevated px-4 py-2 text-xs font-semibold text-zinc-200 hover:bg-surface"
                >
                    Reset filters
                </button>
            </div>

            <div v-else class="space-y-8">
                <div v-for="category in filteredCategories" :key="category.category">
                    <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-zinc-400">
                        {{ category.category }}
                    </h2>

                    <div class="divide-y divide-line overflow-hidden rounded-xl border border-line bg-surface">
                        <div v-for="item in category.items" :key="item.id">
                            <button
                                type="button"
                                @click="toggleFaq(item.id)"
                                :aria-expanded="activeFaqId === item.id"
                                class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left transition-colors hover:bg-elevated/60"
                            >
                                <span class="text-sm font-medium text-white sm:text-base">{{ item.q }}</span>
                                <svg
                                    :class="[
                                        'h-4 w-4 shrink-0 text-zinc-400 transition-transform duration-150',
                                        activeFaqId === item.id ? 'rotate-180 text-accent' : '',
                                    ]"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div
                                v-show="activeFaqId === item.id"
                                class="border-t border-line bg-elevated/35 px-5 py-4 text-sm leading-relaxed text-zinc-300"
                            >
                                {{ item.a }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Help Card -->
            <div class="mt-12 flex flex-col items-start justify-between gap-4 rounded-xl border border-line bg-surface p-6 sm:flex-row sm:items-center">
                <div>
                    <h3 class="text-base font-semibold text-white">Still need assistance?</h3>
                    <p class="mt-1 text-sm text-zinc-400">
                        Reach our support team directly by email or submit an inquiry form.
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a
                        href="mailto:tournaxsupport@gmail.com"
                        class="rounded-lg border border-line bg-elevated px-4 py-2 text-sm font-medium text-zinc-200 transition-colors hover:text-white"
                    >
                        Email Support
                    </a>
                    <Link
                        href="/contact"
                        class="rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-accent-hover"
                    >
                        Contact Us
                    </Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
