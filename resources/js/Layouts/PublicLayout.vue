<template>
  <div class="min-h-screen bg-slate-950 text-slate-200 font-sans flex flex-col justify-between relative">
    
    <!-- Navbar -->
    <nav class="w-full bg-slate-950/80 backdrop-blur-md border-b border-slate-900 sticky top-0 z-50">
      <div class="max-w-7xl mx-auto px-6 h-16 flex items-center justify-between">
        <Link href="/" class="text-xl font-black tracking-wider text-white">
          Tourna<span class="text-orange-500">X</span>
        </Link>

        <!-- Desktop Navbar Links -->
        <div class="hidden md:flex items-center gap-6">
          <div class="flex items-center gap-2">
            <Link 
              href="/pricing" 
              :class="[
                'text-xs font-bold uppercase tracking-wider px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 border',
                isActive('/pricing') 
                  ? 'text-orange-500 bg-orange-500/10 border-orange-500/25 shadow-sm shadow-orange-500/5' 
                  : 'text-slate-400 border-transparent hover:text-slate-200 hover:bg-slate-900/40'
              ]"
            >
              <i class="bi bi-tag text-sm"></i> Pricing
            </Link>
            <Link 
              href="/faq" 
              :class="[
                'text-xs font-bold uppercase tracking-wider px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 border',
                isActive('/faq') 
                  ? 'text-orange-500 bg-orange-500/10 border-orange-500/25 shadow-sm shadow-orange-500/5' 
                  : 'text-slate-400 border-transparent hover:text-slate-200 hover:bg-slate-900/40'
              ]"
            >
              <i class="bi bi-question-circle text-sm"></i> FAQ
            </Link>
            <Link 
              href="/privacy-policy" 
              :class="[
                'text-xs font-bold uppercase tracking-wider px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 border',
                isActive('/privacy-policy') 
                  ? 'text-orange-500 bg-orange-500/10 border-orange-500/25 shadow-sm shadow-orange-500/5' 
                  : 'text-slate-400 border-transparent hover:text-slate-200 hover:bg-slate-900/40'
              ]"
            >
              <i class="bi bi-shield-check text-sm"></i> Privacy
            </Link>
            <Link 
              href="/download-beta" 
              :class="[
                'text-xs font-bold uppercase tracking-wider px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 border',
                isActive('/download-beta') 
                  ? 'text-orange-500 bg-orange-500/10 border-orange-500/25 shadow-sm shadow-orange-500/5' 
                  : 'text-slate-400 border-transparent hover:text-slate-200 hover:bg-slate-900/40'
              ]"
            >
              <i class="bi bi-android2 text-sm"></i> Beta
            </Link>
            <Link 
              href="/contact" 
              :class="[
                'text-xs font-bold uppercase tracking-wider px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 border',
                isActive('/contact') 
                  ? 'text-orange-500 bg-orange-500/10 border-orange-500/25 shadow-sm shadow-orange-500/5' 
                  : 'text-slate-400 border-transparent hover:text-slate-200 hover:bg-slate-900/40'
              ]"
            >
              <i class="bi bi-envelope text-sm"></i> Contact
            </Link>
          </div>

          <span class="w-[1px] h-4 bg-slate-850"></span>

          <!-- Authenticated / Guest Actions -->
          <div v-if="user" class="flex items-center gap-2">
            <Link :href="dashboardUrl" class="bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-[0.97] text-white font-black text-xs uppercase tracking-wider px-5 py-2.5 rounded-xl transition-all cursor-pointer border border-orange-400/10 shadow-md shadow-orange-500/5">
              Dashboard
            </Link>
          </div>
          <div v-else class="flex items-center gap-2">
            <Link href="/portal/login" class="text-slate-300 hover:text-white border border-slate-800 hover:border-slate-700 bg-slate-900/30 text-xs font-bold uppercase tracking-wider px-4 py-2.5 rounded-xl transition-colors">
              Login
            </Link>
            <Link href="/portal/register" class="bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-[0.97] text-white font-black text-xs uppercase tracking-wider px-5 py-2.5 rounded-xl transition-all cursor-pointer border border-orange-400/10 shadow-md shadow-orange-500/5">
              Register
            </Link>
          </div>
        </div>

        <!-- Mobile Menu Toggle Button -->
        <button 
          @click="toggleMobileMenu" 
          class="md:hidden flex items-center justify-center w-10 h-10 rounded-xl border border-slate-800 hover:border-slate-700 text-slate-400 hover:text-white transition-all bg-slate-900/30 focus:outline-none"
          aria-label="Toggle Menu"
        >
          <i :class="['bi text-xl', isMobileMenuOpen ? 'bi-x-lg' : 'bi-list']"></i>
        </button>
      </div>

      <!-- Mobile Menu Dropdown -->
      <transition
        enter-active-class="transition ease-out duration-200"
        enter-from-class="opacity-0 -translate-y-2"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition ease-in duration-150"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 -translate-y-2"
      >
        <div v-if="isMobileMenuOpen" class="md:hidden border-t border-slate-900 bg-slate-950/95 backdrop-blur-lg px-6 py-5 flex flex-col gap-4">
          <!-- Mobile Links -->
          <div class="flex flex-col gap-2">
            <Link 
              href="/pricing" 
              @click="isMobileMenuOpen = false"
              :class="[
                'text-xs font-bold uppercase tracking-wider px-4 py-3 rounded-xl transition-all flex items-center gap-3 border',
                isActive('/pricing') 
                  ? 'text-orange-500 bg-orange-500/10 border-orange-500/25 shadow-sm shadow-orange-500/5' 
                  : 'text-slate-400 border-transparent hover:text-slate-200 hover:bg-slate-900/40'
              ]"
            >
              <i class="bi bi-tag text-base"></i> Pricing
            </Link>
            <Link 
              href="/faq" 
              @click="isMobileMenuOpen = false"
              :class="[
                'text-xs font-bold uppercase tracking-wider px-4 py-3 rounded-xl transition-all flex items-center gap-3 border',
                isActive('/faq') 
                  ? 'text-orange-500 bg-orange-500/10 border-orange-500/25 shadow-sm shadow-orange-500/5' 
                  : 'text-slate-400 border-transparent hover:text-slate-200 hover:bg-slate-900/40'
              ]"
            >
              <i class="bi bi-question-circle text-base"></i> FAQ
            </Link>
            <Link 
              href="/privacy-policy" 
              @click="isMobileMenuOpen = false"
              :class="[
                'text-xs font-bold uppercase tracking-wider px-4 py-3 rounded-xl transition-all flex items-center gap-3 border',
                isActive('/privacy-policy') 
                  ? 'text-orange-500 bg-orange-500/10 border-orange-500/25 shadow-sm shadow-orange-500/5' 
                  : 'text-slate-400 border-transparent hover:text-slate-200 hover:bg-slate-900/40'
              ]"
            >
              <i class="bi bi-shield-check text-base"></i> Privacy
            </Link>
            <Link 
              href="/download-beta" 
              @click="isMobileMenuOpen = false"
              :class="[
                'text-xs font-bold uppercase tracking-wider px-4 py-3 rounded-xl transition-all flex items-center gap-3 border',
                isActive('/download-beta') 
                  ? 'text-orange-500 bg-orange-500/10 border-orange-500/25 shadow-sm shadow-orange-500/5' 
                  : 'text-slate-400 border-transparent hover:text-slate-200 hover:bg-slate-900/40'
              ]"
            >
              <i class="bi bi-android2 text-base"></i> Beta
            </Link>
            <Link 
              href="/contact" 
              @click="isMobileMenuOpen = false"
              :class="[
                'text-xs font-bold uppercase tracking-wider px-4 py-3 rounded-xl transition-all flex items-center gap-3 border',
                isActive('/contact') 
                  ? 'text-orange-500 bg-orange-500/10 border-orange-500/25 shadow-sm shadow-orange-500/5' 
                  : 'text-slate-400 border-transparent hover:text-slate-200 hover:bg-slate-900/40'
              ]"
            >
              <i class="bi bi-envelope text-base"></i> Contact
            </Link>
          </div>

          <hr class="border-slate-900" />

          <!-- Mobile Actions -->
          <div v-if="user" class="flex flex-col gap-2">
            <Link 
              :href="dashboardUrl" 
              @click="isMobileMenuOpen = false"
              class="w-full text-center bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-[0.97] text-white font-black text-xs uppercase tracking-wider py-3.5 rounded-xl transition-all cursor-pointer border border-orange-400/10 shadow-md shadow-orange-500/5"
            >
              Dashboard
            </Link>
          </div>
          <div v-else class="flex flex-col gap-2">
            <Link 
              href="/portal/login" 
              @click="isMobileMenuOpen = false"
              class="w-full text-center text-slate-300 hover:text-white border border-slate-800 hover:border-slate-700 bg-slate-900/30 text-xs font-bold uppercase tracking-wider py-3.5 rounded-xl transition-colors"
            >
              Login
            </Link>
            <Link 
              href="/portal/register" 
              @click="isMobileMenuOpen = false"
              class="w-full text-center bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-[0.97] text-white font-black text-xs uppercase tracking-wider py-3.5 rounded-xl transition-all cursor-pointer border border-orange-400/10 shadow-md shadow-orange-500/5"
            >
              Register
            </Link>
          </div>
        </div>
      </transition>
    </nav>

    <!-- Main Content Slot -->
    <main class="flex-grow z-10">
      <slot />
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 border-t border-slate-800/80 py-8 mt-auto z-10">
      <div class="max-w-7xl mx-auto px-6 flex flex-col md:flex-row justify-between items-center gap-4 text-xs">
        <div class="flex items-center gap-4">
          <Link href="/" class="text-sm font-bold text-white">
            Tourna<span class="text-orange-500">X</span>
          </Link>
          <span class="text-slate-600">|</span>
          <p class="text-slate-500">© {{ new Date().getFullYear() }} TournaX. All rights reserved.</p>
        </div>
        <div class="flex flex-wrap gap-6 text-slate-400 justify-center">
          <Link href="/#features" class="hover:text-white transition-colors">Features</Link>
          <Link href="/#how-it-works" class="hover:text-white transition-colors">How It Works</Link>
          <Link href="/pricing" class="hover:text-white transition-colors">Pricing</Link>
          <Link href="/faq" class="hover:text-white transition-colors">FAQ</Link>
          <Link href="/privacy-policy" class="hover:text-white transition-colors">Privacy Policy</Link>
          <Link href="/download-beta" class="hover:text-white transition-colors">Beta App</Link>
          <Link href="/contact" class="hover:text-white transition-colors">Contact & Support</Link>
        </div>
        <div class="flex gap-4 text-slate-400 text-sm">
          <a href="https://linkedin.com" target="_blank" class="hover:text-orange-500 transition-all hover:-translate-y-0.5" title="LinkedIn"><i class="bi bi-linkedin"></i></a>
          <a href="https://www.instagram.com/tournax_official" target="_blank" class="hover:text-orange-500 transition-all hover:-translate-y-0.5" title="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="https://youtube.com" target="_blank" class="hover:text-orange-500 transition-all hover:-translate-y-0.5" title="YouTube"><i class="bi bi-youtube"></i></a>
          <a href="https://facebook.com" target="_blank" class="hover:text-orange-500 transition-all hover:-translate-y-0.5" title="Facebook"><i class="bi bi-facebook"></i></a>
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

const toggleMobileMenu = () => {
  isMobileMenuOpen.value = !isMobileMenuOpen.value;
};

const user = computed(() => page.props.auth?.user);

const isActive = (path) => {
  return page.url === path;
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
