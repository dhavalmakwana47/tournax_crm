<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import EsportsSticker from '@/Components/Public/EsportsSticker.vue';

const installSteps = [
    {
        step: '1',
        title: 'Open Google Play',
        desc: 'Use the button below to open the TournaX Beta listing on Google Play.',
    },
    {
        step: '2',
        title: 'Join Beta Testing',
        desc: 'Tap Join Beta on the store page if prompted, then tap Install.',
    },
    {
        step: '3',
        title: 'Sign In or Create Squad',
        desc: 'Use your TournaX organizer or player credentials to sync your teams.',
    },
    {
        step: '4',
        title: 'Receive Match Alerts',
        desc: 'Allow notifications to get Room IDs, Passwords, and lobby schedules on time.',
    },
];

const appFeatures = [
    {
        title: 'Lobby Room Credentials',
        desc: 'View assigned slot numbers, room IDs, and passwords as soon as organizers publish them.',
    },
    {
        title: 'Live Leaderboards',
        desc: 'Check group standings, kill counts, and stage qualification cutoffs directly from mobile.',
    },
    {
        title: 'Squad Roster Check-In',
        desc: 'Register your 4-man lineup plus substitutes and check match status in seconds.',
    },
];
</script>

<template>
    <Head title="Download Mobile Beta - TournaX Esports" />

    <PublicLayout>
        <div class="border-b border-line bg-surface/40">
            <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-16 lg:px-8">
                <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12">
                    <div class="lg:col-span-7">
                        <span class="inline-flex items-center gap-2 rounded-md border border-line bg-elevated px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-accent">
                            Android Beta Release
                        </span>
                        <h1 class="mt-4 text-3xl font-bold tracking-tight text-white sm:text-5xl">
                            TournaX Mobile App
                        </h1>
                        <p class="mt-4 max-w-xl text-base leading-relaxed text-zinc-400 sm:text-lg">
                            Built for competitive players and captains. Manage your squad check-ins, receive instant lobby room credentials, and track live standings on Android.
                        </p>

                        <div class="mt-7 flex flex-wrap items-center gap-3">
                            <a
                                href="https://play.google.com/store/apps/details?id=com.tournax.app&pcampaignid=web_share"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2.5 rounded-lg bg-accent px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-accent-hover"
                            >
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M3.609 1.814L13.792 12 3.61 22.186a.996.996 0 01-.61-.92V2.734a1 1 0 01.609-.92zm10.89 10.893l2.302 2.302-10.937 6.333 8.635-8.635zm3.199-3.198l2.807 1.626a1 1 0 010 1.73l-2.808 1.626L15.206 12l2.492-2.491zM5.864 2.658L16.802 8.99l-2.303 2.303-8.635-8.635z" />
                                </svg>
                                Get Beta on Google Play
                            </a>
                            <Link
                                href="/faq"
                                class="inline-flex items-center rounded-lg border border-line bg-elevated px-4 py-3 text-sm font-medium text-zinc-200 transition-colors hover:text-white"
                            >
                                Read App FAQ
                            </Link>
                        </div>

                        <!-- Release Specs -->
                        <dl class="mt-8 grid max-w-lg grid-cols-3 gap-4 border-t border-line pt-6">
                            <div>
                                <dt class="text-xs text-zinc-500">Version</dt>
                                <dd class="mt-1 text-sm font-semibold text-white">1.0.0-beta</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-zinc-500">Requirement</dt>
                                <dd class="mt-1 text-sm font-semibold text-white">Android 8.0+</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-zinc-500">Release Date</dt>
                                <dd class="mt-1 text-sm font-semibold text-white">July 2026</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Static Clean Mobile Match Preview Card -->
                    <div class="lg:col-span-5">
                        <div class="rounded-xl border border-line bg-surface p-5 sm:p-6">
                            <div class="flex items-center justify-between gap-3 border-b border-line pb-4">
                                <div class="flex items-center gap-3">
                                    <EsportsSticker variant="helmet" size-class="w-11 h-11 shrink-0" />
                                    <div>
                                        <p class="text-xs font-medium uppercase tracking-wider text-zinc-500">Player Lobby View</p>
                                        <p class="mt-0.5 text-sm font-semibold text-white">BGMI Scrims &middot; Match 3</p>
                                    </div>
                                </div>
                                <span class="rounded-md bg-emerald-500/15 px-2.5 py-1 text-xs font-semibold text-emerald-400">
                                    Room Ready
                                </span>
                            </div>

                            <div class="mt-4 space-y-3">
                                <div class="rounded-lg border border-line bg-elevated p-3.5">
                                    <div class="flex items-center justify-between text-xs text-zinc-400">
                                        <span>Assigned Slot</span>
                                        <span class="font-semibold text-white">GODL &middot; Slot #04 &middot; Erangel</span>
                                    </div>
                                    <div class="mt-3 grid grid-cols-2 gap-3 border-t border-line pt-3">
                                        <div>
                                            <p class="text-[11px] uppercase tracking-wider text-zinc-500">Room ID</p>
                                            <p class="mt-0.5 font-mono text-sm font-semibold text-white">4829104</p>
                                        </div>
                                        <div>
                                            <p class="text-[11px] uppercase tracking-wider text-zinc-500">Password</p>
                                            <p class="mt-0.5 font-mono text-sm font-semibold text-white">TX2026</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between rounded-lg border border-line bg-canvas px-3.5 py-2.5 text-xs">
                                    <span class="text-zinc-400">Checked-in Roster</span>
                                    <span class="font-medium text-zinc-200">4 / 4 Starters Ready</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Core Mobile Capabilities -->
        <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
            <h2 class="text-xl font-bold text-white sm:text-2xl">Built for fast tournament check-ins</h2>
            <p class="mt-1 text-sm text-zinc-400">Everything players need before drop time, without heavy clutter.</p>

            <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                <div
                    v-for="feat in appFeatures"
                    :key="feat.title"
                    class="rounded-xl border border-line bg-surface p-5"
                >
                    <h3 class="text-base font-semibold text-white">{{ feat.title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ feat.desc }}</p>
                </div>
            </div>
        </section>

        <!-- Installation Steps -->
        <section class="border-t border-line bg-surface/30">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
                <h2 class="text-xl font-bold text-white sm:text-2xl">How to join the Beta</h2>
                <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="item in installSteps"
                        :key="item.step"
                        class="rounded-xl border border-line bg-surface p-5"
                    >
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-md bg-elevated text-xs font-bold text-accent">
                            {{ item.step }}
                        </span>
                        <h3 class="mt-3 text-sm font-semibold text-white">{{ item.title }}</h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-zinc-400">{{ item.desc }}</p>
                    </div>
                </div>

                <div class="mt-8 rounded-xl border border-line bg-surface p-5 sm:flex sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-white">Found a bug in the Android Beta?</p>
                        <p class="mt-1 text-xs text-zinc-400">Send us device details or feedback directly through our support page.</p>
                    </div>
                    <Link
                        href="/contact"
                        class="mt-3 inline-flex rounded-lg border border-line bg-elevated px-4 py-2 text-xs font-semibold text-zinc-200 transition-colors hover:text-white sm:mt-0"
                    >
                        Report Beta Issue
                    </Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
