<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import EsportsSticker from '@/Components/Public/EsportsSticker.vue';
import { applyValidationErrors, isValidEmail } from '@/Utils/formValidation';

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const form = useForm({
    name: '',
    email: '',
    subject: '',
    message: '',
});

const submit = () => {
    const valid = applyValidationErrors(form, {
        name: form.name.trim() ? null : 'Please enter your name.',
        email: isValidEmail(form.email) ? null : 'Please enter a valid email address.',
        subject: form.subject.trim() ? null : 'Please enter a subject.',
        message: form.message.trim().length >= 5 ? null : 'Please enter a message (at least 5 characters).',
    });
    if (!valid) return;

    form.post('/contact', {
        onSuccess: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <Head title="Contact Us - TournaX Esports Platform" />

    <PublicLayout>
        <div class="border-b border-line bg-surface/40">
            <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
                <div class="flex items-start justify-between gap-6">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-2 rounded-md border border-line bg-elevated px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-accent">
                            Support & Inquiries
                        </span>
                        <h1 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-4xl">
                            Contact TournaX
                        </h1>
                        <p class="mt-3 text-base leading-relaxed text-zinc-400">
                            Questions about tournament setup, organizer tiers, team registration, or API access? Reach out directly and our support desk will reply within 24 hours.
                        </p>
                    </div>
                    <EsportsSticker variant="headset" size-class="hidden sm:block w-16 h-16 shrink-0" />
                </div>
            </div>
        </div>

        <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
                <!-- Left Column: Direct Channels -->
                <div class="space-y-4 lg:col-span-5">
                    <div class="rounded-xl border border-line bg-surface p-5 sm:p-6">
                        <div class="flex items-start gap-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-line bg-elevated text-accent">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-base font-semibold text-white">Direct Support Email</h2>
                                <p class="mt-1 text-sm text-zinc-400">For billing, tournament ops, and technical issues.</p>
                                <a
                                    href="mailto:tournaxsupport@gmail.com"
                                    class="mt-2 inline-block break-all text-sm font-medium text-accent transition-colors hover:text-white"
                                >
                                    tournaxsupport@gmail.com
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-line bg-surface p-5 sm:p-6">
                        <div class="flex items-start gap-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-line bg-elevated text-accent">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M20.317 4.3698a19.7913 19.7913 0 00-4.8851-1.5152.0741.0741 0 00-.0785.0371c-.211.3753-.4447.8648-.6083 1.2495-1.8447-.2762-3.68-.2762-5.4868 0-.1636-.3933-.4058-.8742-.6177-1.2495a.077.077 0 00-.0785-.037 19.7363 19.7363 0 00-4.8852 1.515.0699.0699 0 00-.0321.0277C.5334 9.0458-.319 13.5799.0992 18.0578a.0824.0824 0 00.0312.0561c2.0528 1.5076 4.0413 2.4228 5.9929 3.0294a.0777.0777 0 00.0842-.0276c.4616-.6304.8731-1.2952 1.226-1.9942a.076.076 0 00-.0416-.1057c-.6528-.2476-1.2743-.5495-1.8722-.8923a.077.077 0 01-.0076-.1277c.1258-.0943.2517-.1923.3718-.2914a.0743.0743 0 01.0776-.0105c3.9278 1.7933 8.18 1.7933 12.0614 0a.0739.0739 0 01.0785.0095c.1202.099.246.1981.3728.2924a.077.077 0 01-.0066.1276 12.2986 12.2986 0 01-1.873.8914.0766.0766 0 00-.0407.1067c.3604.698.7719 1.3628 1.225 1.9932a.076.076 0 00.0842.0286c1.961-.6067 3.9495-1.5219 6.0023-3.0294a.077.077 0 00.0313-.0552c.5004-5.177-.8382-9.6739-3.5485-13.6604a.061.061 0 00-.0312-.0286zM8.02 15.3312c-1.1825 0-2.1569-1.0857-2.1569-2.419 0-1.3332.9555-2.4189 2.157-2.4189 1.2108 0 2.1757 1.0952 2.1568 2.419 0 1.3332-.9555 2.4189-2.1569 2.4189zm7.9748 0c-1.1825 0-2.1569-1.0857-2.1569-2.419 0-1.3332.9554-2.4189 2.1569-2.4189 1.2108 0 2.1757 1.0952 2.1568 2.419 0 1.3332-.946 2.4189-2.1568 2.4189Z" />
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-semibold text-white">Esports Community</h2>
                                <p class="mt-1 text-sm text-zinc-400">Connect with fellow players and tournament admins.</p>
                                <a href="#" class="mt-2 inline-block text-sm font-medium text-accent transition-colors hover:text-white">
                                    Join Official Discord
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-line bg-surface p-5 sm:p-6">
                        <div class="flex items-start gap-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-line bg-elevated text-zinc-300">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-semibold text-white">Headquarters</h2>
                                <p class="mt-1 text-sm text-zinc-400">TournaX Operations, Tech Park Sector 12, Delhi, India</p>
                                <p class="mt-2 text-xs text-zinc-500">Typical response time: under 24 hours</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-line bg-elevated/60 p-5">
                        <p class="text-sm font-medium text-zinc-200">Looking for quick answers?</p>
                        <p class="mt-1 text-sm text-zinc-400">
                            Check our FAQ for common questions on lobbies, point systems, and beta downloads.
                        </p>
                        <Link href="/faq" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-accent hover:text-white">
                            Browse FAQ
                            <span aria-hidden="true">&rarr;</span>
                        </Link>
                    </div>
                </div>

                <!-- Right Column: Contact Form -->
                <div class="lg:col-span-7">
                    <div class="rounded-xl border border-line bg-surface p-6 sm:p-8">
                        <h2 class="text-xl font-semibold text-white">Send a message</h2>
                        <p class="mt-1 text-sm text-zinc-400">Fill out the details below and we will route it to the right team.</p>

                        <div v-if="flashSuccess" class="mt-5 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                            {{ flashSuccess }}
                        </div>

                        <div v-if="flashError" class="mt-5 rounded-lg border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
                            {{ flashError }}
                        </div>

                        <form @submit.prevent="submit" novalidate class="mt-6 space-y-5">
                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="contact-name" class="block text-sm font-medium text-zinc-300">Your Name</label>
                                    <input
                                        id="contact-name"
                                        v-model="form.name"
                                        type="text"
                                        required
                                        placeholder="Alex Mercer"
                                        class="mt-1.5 w-full rounded-lg border border-line bg-elevated px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
                                    />
                                    <p v-if="form.errors.name" class="mt-1 text-xs text-rose-400">{{ form.errors.name }}</p>
                                </div>

                                <div>
                                    <label for="contact-email" class="block text-sm font-medium text-zinc-300">Email Address</label>
                                    <input
                                        id="contact-email"
                                        v-model="form.email"
                                        type="email"
                                        required
                                        placeholder="alex@esports.com"
                                        class="mt-1.5 w-full rounded-lg border border-line bg-elevated px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
                                    />
                                    <p v-if="form.errors.email" class="mt-1 text-xs text-rose-400">{{ form.errors.email }}</p>
                                </div>
                            </div>

                            <div>
                                <label for="contact-subject" class="block text-sm font-medium text-zinc-300">Subject</label>
                                <input
                                    id="contact-subject"
                                    v-model="form.subject"
                                    type="text"
                                    required
                                    placeholder="Organizer onboarding, tournament sponsorship, or bug report"
                                    class="mt-1.5 w-full rounded-lg border border-line bg-elevated px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
                                />
                                <p v-if="form.errors.subject" class="mt-1 text-xs text-rose-400">{{ form.errors.subject }}</p>
                            </div>

                            <div>
                                <label for="contact-message" class="block text-sm font-medium text-zinc-300">Message</label>
                                <textarea
                                    id="contact-message"
                                    v-model="form.message"
                                    rows="5"
                                    required
                                    placeholder="Tell us how we can help..."
                                    class="mt-1.5 w-full resize-none rounded-lg border border-line bg-elevated px-3.5 py-2.5 text-sm text-white placeholder-zinc-500 focus:border-accent focus:outline-none"
                                ></textarea>
                                <p v-if="form.errors.message" class="mt-1 text-xs text-rose-400">{{ form.errors.message }}</p>
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-accent px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <span v-if="!form.processing">Send Message</span>
                                <span v-else>Sending...</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
