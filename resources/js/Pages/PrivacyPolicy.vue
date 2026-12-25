<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import EsportsSticker from '@/Components/Public/EsportsSticker.vue';

const sections = [
    { id: 'collection', title: '1. Information We Collect' },
    { id: 'usage', title: '2. How We Use Information' },
    { id: 'sharing', title: '3. Sharing and Disclosure' },
    { id: 'security', title: '4. Data Security' },
    { id: 'retention', title: '5. Data Retention' },
    { id: 'rights', title: '6. Your Rights & Choices' },
    { id: 'children', title: "7. Children's Privacy" },
    { id: 'changes', title: '8. Changes to This Policy' },
    { id: 'contact', title: '9. Contact Us' },
];
</script>

<template>
    <Head title="Privacy Policy - TournaX Esports" />

    <PublicLayout>
        <div class="border-b border-line bg-surface/40">
            <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
                <div class="flex items-start justify-between gap-6">
                    <div>
                        <span class="inline-flex items-center rounded-md border border-line bg-elevated px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-gold-light">
                            Legal & Privacy
                        </span>
                        <h1 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">
                            Privacy Policy
                        </h1>
                        <p class="mt-2 text-sm text-zinc-400">
                            Last updated: July 14, 2026 &middot; TournaX Esports Platform
                        </p>
                    </div>
                    <EsportsSticker variant="shield" size-class="hidden sm:block w-16 h-16 shrink-0" />
                </div>
            </div>
        </div>

        <section class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
                <!-- Quick Jump Index -->
                <aside class="lg:col-span-4">
                    <div class="rounded-xl border border-line bg-surface p-5 lg:sticky lg:top-20">
                        <p class="text-xs font-semibold uppercase tracking-wider text-zinc-400">On this page</p>
                        <nav class="mt-3 space-y-1.5">
                            <a
                                v-for="item in sections"
                                :key="item.id"
                                :href="`#${item.id}`"
                                class="block rounded-md px-2.5 py-1.5 text-sm text-zinc-400 transition-colors hover:bg-elevated hover:text-white"
                            >
                                {{ item.title }}
                            </a>
                        </nav>
                    </div>
                </aside>

                <!-- Policy Sections -->
                <div class="space-y-6 lg:col-span-8">
                    <div class="rounded-xl border border-line bg-surface p-6 text-sm leading-relaxed text-zinc-300">
                        Welcome to <strong class="text-white">TournaX</strong> ("we," "our," or "us"). We are committed to protecting your personal information and your right to privacy. This Privacy Policy describes how we collect, use, and share information when you use our mobile application, web platform, and related services (collectively, the "Services").
                    </div>

                    <article id="collection" class="scroll-mt-20 rounded-xl border border-line bg-surface p-6">
                        <h2 class="text-lg font-semibold text-white">1. Information We Collect</h2>
                        <div class="mt-3 space-y-4 text-sm leading-relaxed text-zinc-300">
                            <div>
                                <h3 class="font-semibold text-zinc-100">Information You Provide Directly</h3>
                                <ul class="mt-2 list-disc space-y-1.5 pl-5 text-zinc-400">
                                    <li><strong class="text-zinc-200">Account Information:</strong> Name, username, email address, phone number, password, and role (Player or Tournament Organizer).</li>
                                    <li><strong class="text-zinc-200">Gamer &amp; Team Profiles:</strong> In-game usernames (IGN), character IDs, avatar images, banner images, team logos, and team memberships.</li>
                                    <li><strong class="text-zinc-200">Tournament Data:</strong> Tournament registrations, lobby credentials, match screenshots, score proofs, and communication logs.</li>
                                    <li><strong class="text-zinc-200">Support &amp; Contact:</strong> Information provided when contacting our customer support or filling out forms.</li>
                                </ul>
                            </div>
                            <div>
                                <h3 class="font-semibold text-zinc-100">Information Collected Automatically</h3>
                                <ul class="mt-2 list-disc space-y-1.5 pl-5 text-zinc-400">
                                    <li><strong class="text-zinc-200">Device Information:</strong> Hardware model, operating system, unique device identifiers, and mobile network information.</li>
                                    <li><strong class="text-zinc-200">Log &amp; Usage Data:</strong> IP address, browser type, pages viewed, and timestamps of activity.</li>
                                    <li><strong class="text-zinc-200">Push Notifications:</strong> Device tokens (e.g., FCM) used to deliver tournament match alerts, lobby updates, and notifications.</li>
                                </ul>
                            </div>
                        </div>
                    </article>

                    <article id="usage" class="scroll-mt-20 rounded-xl border border-line bg-surface p-6">
                        <h2 class="text-lg font-semibold text-white">2. How We Use Information</h2>
                        <ul class="mt-3 list-disc space-y-1.5 pl-5 text-sm leading-relaxed text-zinc-400">
                            <li>To create, manage, and secure your player or organizer account.</li>
                            <li>To administer tournaments, assign lobbies, generate room credentials, and track leaderboards.</li>
                            <li>To send automated notifications about upcoming matches, slot verification, and score results.</li>
                            <li>To communicate updates, security alerts, and respond to support requests.</li>
                            <li>To monitor platform integrity, detect fraud, and enforce fair-play policies.</li>
                        </ul>
                    </article>

                    <article id="sharing" class="scroll-mt-20 rounded-xl border border-line bg-surface p-6">
                        <h2 class="text-lg font-semibold text-white">3. Sharing and Disclosure</h2>
                        <p class="mt-3 text-sm leading-relaxed text-zinc-400">
                            We do not sell your personal information. We only share data as follows:
                        </p>
                        <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm leading-relaxed text-zinc-400">
                            <li><strong class="text-zinc-200">Tournament Organizers:</strong> Your in-game ID, username, team name, and contact reference may be shared with organizers of tournaments you register for.</li>
                            <li><strong class="text-zinc-200">Public Profiles &amp; Standings:</strong> Leaderboards, match scores, and team rankings are visible to participants and visitors.</li>
                            <li><strong class="text-zinc-200">Service Providers:</strong> Cloud hosting, push notification relays, and analytics providers bound by strict confidentiality.</li>
                            <li><strong class="text-zinc-200">Legal Compliance:</strong> If required by law, court order, or government regulations.</li>
                        </ul>
                    </article>

                    <article id="security" class="scroll-mt-20 rounded-xl border border-line bg-surface p-6">
                        <h2 class="text-lg font-semibold text-white">4. Data Security</h2>
                        <p class="mt-3 text-sm leading-relaxed text-zinc-400">
                            We implement technical and organizational safeguards including SSL/TLS encryption, hashed passwords, token authentication, and restricted administrative access. While no system guarantees 100% security, we continually evaluate and update our defenses.
                        </p>
                    </article>

                    <article id="retention" class="scroll-mt-20 rounded-xl border border-line bg-surface p-6">
                        <h2 class="text-lg font-semibold text-white">5. Data Retention</h2>
                        <p class="mt-3 text-sm leading-relaxed text-zinc-400">
                            We retain personal data as long as your account remains active or as necessary to fulfill legitimate business operations, maintain historical leaderboard fairness, and comply with legal obligations.
                        </p>
                    </article>

                    <article id="rights" class="scroll-mt-20 rounded-xl border border-line bg-surface p-6">
                        <h2 class="text-lg font-semibold text-white">6. Your Rights &amp; Choices</h2>
                        <p class="mt-3 text-sm leading-relaxed text-zinc-400">
                            Depending on your location, you may request access to, correction of, or deletion of your personal data. You can update profile settings directly in the app or contact us to initiate an account deletion request.
                        </p>
                    </article>

                    <article id="children" class="scroll-mt-20 rounded-xl border border-line bg-surface p-6">
                        <h2 class="text-lg font-semibold text-white">7. Children's Privacy</h2>
                        <p class="mt-3 text-sm leading-relaxed text-zinc-400">
                            TournaX does not knowingly collect personal information from children under 13 (or the minimum legal age in your jurisdiction). If we become aware of unauthorized child data collection, we will delete it promptly.
                        </p>
                    </article>

                    <article id="changes" class="scroll-mt-20 rounded-xl border border-line bg-surface p-6">
                        <h2 class="text-lg font-semibold text-white">8. Changes to This Policy</h2>
                        <p class="mt-3 text-sm leading-relaxed text-zinc-400">
                            We may update this Privacy Policy periodically. The updated version will be indicated by an updated "Last updated" date at the top of this page.
                        </p>
                    </article>

                    <article id="contact" class="scroll-mt-20 rounded-xl border border-line bg-surface p-6">
                        <h2 class="text-lg font-semibold text-white">9. Contact Us</h2>
                        <p class="mt-3 text-sm leading-relaxed text-zinc-400">
                            If you have questions or concerns regarding this policy, please contact us:
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-4 text-sm">
                            <a href="mailto:tournaxsupport@gmail.com" class="font-medium text-gold-light hover:text-white">
                                tournaxsupport@gmail.com
                            </a>
                            <span class="text-zinc-600">&middot;</span>
                            <Link href="/contact" class="font-medium text-zinc-300 hover:text-white">
                                Contact Form &rarr;
                            </Link>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
