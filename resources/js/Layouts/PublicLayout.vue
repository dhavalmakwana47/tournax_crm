<template>
  <div class="min-h-screen bg-canvas text-zinc-200 font-sans flex flex-col justify-between overflow-x-hidden">
    <!-- Navbar -->
    <nav class="w-full bg-surface/95 border-b border-line sticky top-0 z-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <Link href="/" class="font-display text-xl font-bold tracking-tight text-zinc-100 flex-shrink-0">
          Tourna<span class="text-accent">X</span>
        </Link>

        <!-- Desktop Navbar Links -->
        <div class="hidden xl:flex items-center gap-4">
          <div class="flex items-center gap-1">
            <Link
              v-for="item in navLinks"
              :key="item.href"
              :href="item.href"
              :class="[
                'text-xs font-semibold px-2.5 py-2 rounded-xl transition-colors flex items-center gap-1.5 border whitespace-nowrap',
                isActive(item.href)
                  ? 'text-zinc-100 bg-elevated border-line'
                  : 'text-zinc-400 border-transparent hover:text-zinc-100 hover:bg-elevated/60'
              ]"
            >
              <i :class="['bi', item.icon]"></i>
              <span>{{ item.label }}</span>
            </Link>
          </div>

          <span class="w-[1px] h-5 bg-line"></span>

          <div v-if="user" class="flex items-center gap-2">
            <component
              :is="isBladeDashboard ? 'a' : Link"
              :href="dashboardUrl"
              class="bg-accent hover:bg-accent-hover text-white font-semibold text-xs px-4 py-2 rounded-xl transition-colors"
            >
              Dashboard
            </component>
          </div>
          <div v-else class="flex items-center gap-2">
            <Link
              href="/portal/login"
              class="text-zinc-300 hover:text-zinc-100 border border-line bg-elevated hover:bg-line/70 text-xs font-semibold px-4 py-2 rounded-xl transition-colors"
            >
              Login
            </Link>
            <Link
              href="/portal/register"
              class="bg-accent hover:bg-accent-hover text-white font-semibold text-xs px-4 py-2 rounded-xl transition-colors"
            >
              Register
            </Link>
          </div>
        </div>

        <!-- Mobile & Tablet Menu Toggle -->
        <button
          type="button"
          @click="isMobileMenuOpen = !isMobileMenuOpen"
          class="xl:hidden flex items-center justify-center w-10 h-10 rounded-xl border border-line text-zinc-300 hover:text-white bg-elevated cursor-pointer"
          aria-label="Toggle Menu"
        >
          <i :class="['bi text-xl', isMobileMenuOpen ? 'bi-x-lg' : 'bi-list']"></i>
        </button>
      </div>

      <!-- Mobile & Tablet Menu Dropdown -->
      <div
        v-if="isMobileMenuOpen"
        class="xl:hidden border-t border-line bg-surface px-4 py-4 flex flex-col gap-3"
      >
        <div class="flex flex-col gap-1">
          <Link
            v-for="item in navLinks"
            :key="`mob-${item.href}`"
            :href="item.href"
            @click="isMobileMenuOpen = false"
            :class="[
              'text-xs font-semibold px-3.5 py-2.5 rounded-xl transition-colors flex items-center gap-2.5 border',
              isActive(item.href)
                ? 'text-zinc-100 bg-elevated border-line'
                : 'text-zinc-400 border-transparent hover:text-zinc-100 hover:bg-elevated/60'
            ]"
          >
            <i :class="['bi text-sm', item.icon]"></i>
            <span>{{ item.label }}</span>
          </Link>
        </div>

        <hr class="border-line" />

        <div v-if="user" class="flex flex-col gap-2">
          <component
            :is="isBladeDashboard ? 'a' : Link"
            :href="dashboardUrl"
            @click="isMobileMenuOpen = false"
            class="w-full text-center bg-accent hover:bg-accent-hover text-white font-semibold text-xs py-3 rounded-xl transition-colors"
          >
            Dashboard
          </component>
        </div>
        <div v-else class="grid grid-cols-2 gap-2">
          <Link
            href="/portal/login"
            @click="isMobileMenuOpen = false"
            class="text-center text-zinc-200 border border-line bg-elevated text-xs font-semibold py-2.5 rounded-xl"
          >
            Login
          </Link>
          <Link
            href="/portal/register"
            @click="isMobileMenuOpen = false"
            class="text-center bg-accent hover:bg-accent-hover text-white font-semibold text-xs py-2.5 rounded-xl"
          >
            Register
          </Link>
        </div>
      </div>
    </nav>

    <!-- Global Floating Toaster -->
    <div
      v-if="toastMessage"
      class="fixed top-20 right-4 left-4 sm:left-auto sm:max-w-md z-50"
      role="status"
      aria-live="polite"
    >
      <div
        :class="[
          'p-3.5 rounded-2xl border shadow-2xl backdrop-blur-md flex items-start justify-between gap-3 text-xs',
          toastType === 'error'
            ? 'bg-surface/95 border-red-500/40 text-red-200'
            : 'bg-surface/95 border-emerald-500/40 text-emerald-200',
        ]"
      >
        <div class="flex items-start gap-2.5 min-w-0">
          <i
            :class="[
              'bi text-base flex-shrink-0',
              toastType === 'error' ? 'bi-exclamation-octagon-fill text-red-400' : 'bi-check-circle-fill text-emerald-400',
            ]"
          ></i>
          <span class="leading-relaxed break-words">{{ toastMessage }}</span>
        </div>
        <button
          type="button"
          @click="dismissToast"
          class="text-zinc-400 hover:text-zinc-100 cursor-pointer flex-shrink-0 p-0.5"
          aria-label="Close notification"
        >
          <i class="bi bi-x-lg text-xs"></i>
        </button>
      </div>
    </div>

    <!-- Main Content Slot -->
    <main class="flex-grow">
      <slot />
    </main>

    <!-- Footer -->
    <footer class="bg-surface border-t border-line py-8 mt-auto">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col md:flex-row justify-between items-center gap-4 text-xs">
        <div class="flex items-center gap-3">
          <Link href="/" class="font-display text-sm font-bold text-zinc-100">
            Tourna<span class="text-accent">X</span>
          </Link>
          <span class="text-zinc-600">|</span>
          <p class="text-zinc-500">© {{ new Date().getFullYear() }} TournaX. All rights reserved.</p>
        </div>

        <div class="flex flex-wrap gap-5 text-zinc-400 justify-center">
          <Link href="/tournaments" class="hover:text-zinc-100 transition-colors">Tournaments</Link>
          <Link href="/features" class="hover:text-zinc-100 transition-colors">Features</Link>
          <Link href="/blog" class="hover:text-zinc-100 transition-colors">News &amp; Guides</Link>
          <Link href="/#how-it-works" class="hover:text-zinc-100 transition-colors">How It Works</Link>
          <Link href="/pricing" class="hover:text-zinc-100 transition-colors">Pricing</Link>
          <Link href="/faq" class="hover:text-zinc-100 transition-colors">FAQ</Link>
          <Link href="/donate" class="hover:text-zinc-100 transition-colors">Donate Us</Link>
          <Link href="/privacy-policy" class="hover:text-zinc-100 transition-colors">Privacy Policy</Link>
          <Link href="/download-beta" class="hover:text-zinc-100 transition-colors">Beta App</Link>
          <Link href="/contact" class="hover:text-zinc-100 transition-colors">Contact & Support</Link>
        </div>

        <div class="flex gap-4 text-zinc-400 text-sm">
          <a href="https://linkedin.com" target="_blank" rel="noopener" class="hover:text-zinc-100 transition-colors" title="LinkedIn"><i class="bi bi-linkedin"></i></a>
          <a href="https://www.instagram.com/tournax_official" target="_blank" rel="noopener" class="hover:text-zinc-100 transition-colors" title="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="https://youtube.com" target="_blank" rel="noopener" class="hover:text-zinc-100 transition-colors" title="YouTube"><i class="bi bi-youtube"></i></a>
          <a href="https://facebook.com" target="_blank" rel="noopener" class="hover:text-zinc-100 transition-colors" title="Facebook"><i class="bi bi-facebook"></i></a>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useDashboardDestination } from '@/Composables/useDashboardDestination';

const page = usePage();
const isMobileMenuOpen = ref(false);
const toastDismissed = ref(false);
let toastTimer = null;

const toastType = computed(() => {
  if (toastDismissed.value) return null;
  if (page.props.flash?.error) return 'error';
  if (page.props.flash?.success) return 'success';
  return null;
});

const toastMessage = computed(() => {
  if (toastDismissed.value) return null;
  return page.props.flash?.error || page.props.flash?.success || null;
});

const resetToastTimer = () => {
  if (toastTimer) {
    clearTimeout(toastTimer);
    toastTimer = null;
  }
  if (page.props.flash?.success || page.props.flash?.error) {
    toastDismissed.value = false;
    toastTimer = setTimeout(() => {
      toastDismissed.value = true;
    }, 6500);
  }
};

watch(() => [page.props.flash?.success, page.props.flash?.error], resetToastTimer, { immediate: true });

onBeforeUnmount(() => {
  if (toastTimer) {
    clearTimeout(toastTimer);
  }
});

const dismissToast = () => {
  toastDismissed.value = true;
};

const navLinks = [
  { href: '/tournaments', label: 'Tournaments', icon: 'bi-trophy' },
  { href: '/features', label: 'Features', icon: 'bi-stars' },
  { href: '/blog', label: 'News & Guides', icon: 'bi-newspaper' },
  { href: '/pricing', label: 'Pricing', icon: 'bi-tag' },
  { href: '/faq', label: 'FAQ', icon: 'bi-question-circle' },
  { href: '/donate', label: 'Donate Us', icon: 'bi-heart' },
  { href: '/privacy-policy', label: 'Privacy', icon: 'bi-shield-check' },
  { href: '/download-beta', label: 'Beta App', icon: 'bi-android2' },
  { href: '/contact', label: 'Contact', icon: 'bi-envelope' },
];

const { user, dashboardUrl, isBladeDashboard } = useDashboardDestination();

const isActive = (path) => {
  if (path === '/') {
    return page.url === '/';
  }
  return page.url === path || page.url.startsWith(`${path}?`) || page.url.startsWith(`${path}/`);
};
</script>
