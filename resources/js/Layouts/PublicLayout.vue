<template>
  <div class="min-h-screen bg-canvas text-zinc-200 font-sans flex flex-col justify-between overflow-x-hidden">
    <!-- Navbar -->
    <nav class="w-full bg-surface/95 border-b border-line sticky top-0 z-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <Link href="/" class="text-xl font-bold tracking-tight text-zinc-100 flex-shrink-0">
          Tourna<span class="text-accent">X</span>
        </Link>

        <!-- Desktop Navbar Links -->
        <div class="hidden md:flex items-center gap-5">
          <div class="flex items-center gap-1">
            <Link
              v-for="item in navLinks"
              :key="item.href"
              :href="item.href"
              :class="[
                'text-xs font-semibold px-3 py-2 rounded-xl transition-colors flex items-center gap-1.5 border',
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
            <Link
              :href="dashboardUrl"
              class="bg-accent hover:bg-accent-hover text-white font-semibold text-xs px-4 py-2 rounded-xl transition-colors"
            >
              Dashboard
            </Link>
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

        <!-- Mobile Menu Toggle -->
        <button
          type="button"
          @click="isMobileMenuOpen = !isMobileMenuOpen"
          class="md:hidden flex items-center justify-center w-10 h-10 rounded-xl border border-line text-zinc-300 hover:text-white bg-elevated cursor-pointer"
          aria-label="Toggle Menu"
        >
          <i :class="['bi text-xl', isMobileMenuOpen ? 'bi-x-lg' : 'bi-list']"></i>
        </button>
      </div>

      <!-- Mobile Menu Dropdown -->
      <div
        v-if="isMobileMenuOpen"
        class="md:hidden border-t border-line bg-surface px-4 py-4 flex flex-col gap-3"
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
          <Link
            :href="dashboardUrl"
            @click="isMobileMenuOpen = false"
            class="w-full text-center bg-accent hover:bg-accent-hover text-white font-semibold text-xs py-3 rounded-xl transition-colors"
          >
            Dashboard
          </Link>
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

    <!-- Main Content Slot -->
    <main class="flex-grow">
      <slot />
    </main>

    <!-- Footer -->
    <footer class="bg-surface border-t border-line py-8 mt-auto">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col md:flex-row justify-between items-center gap-4 text-xs">
        <div class="flex items-center gap-3">
          <Link href="/" class="text-sm font-bold text-zinc-100">
            Tourna<span class="text-accent">X</span>
          </Link>
          <span class="text-zinc-600">|</span>
          <p class="text-zinc-500">© {{ new Date().getFullYear() }} TournaX. All rights reserved.</p>
        </div>

        <div class="flex flex-wrap gap-5 text-zinc-400 justify-center">
          <Link href="/tournaments" class="hover:text-zinc-100 transition-colors">Tournaments</Link>
          <Link href="/#features" class="hover:text-zinc-100 transition-colors">Features</Link>
          <Link href="/#how-it-works" class="hover:text-zinc-100 transition-colors">How It Works</Link>
          <Link href="/pricing" class="hover:text-zinc-100 transition-colors">Pricing</Link>
          <Link href="/faq" class="hover:text-zinc-100 transition-colors">FAQ</Link>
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
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const isMobileMenuOpen = ref(false);

const navLinks = [
  { href: '/tournaments', label: 'Tournaments', icon: 'bi-trophy' },
  { href: '/pricing', label: 'Pricing', icon: 'bi-tag' },
  { href: '/faq', label: 'FAQ', icon: 'bi-question-circle' },
  { href: '/privacy-policy', label: 'Privacy', icon: 'bi-shield-check' },
  { href: '/download-beta', label: 'Beta App', icon: 'bi-android2' },
  { href: '/contact', label: 'Contact', icon: 'bi-envelope' },
];

const user = computed(() => page.props.auth?.user);

const isActive = (path) => {
  if (path === '/') {
    return page.url === '/';
  }
  return page.url === path || page.url.startsWith(`${path}?`) || page.url.startsWith(`${path}/`);
};

const dashboardUrl = computed(() => {
  if (!user.value || !user.value.roles) return '/';

  if (user.value.roles.includes('Organizer')) {
    return '/organizer/dashboard';
  }
  if (user.value.roles.includes('Player')) {
    return '/player/dashboard';
  }
  if (user.value.roles.includes('Super Admin') || user.value.roles.includes('Admin')) {
    return '/dashboard';
  }
  return '/';
});
</script>
