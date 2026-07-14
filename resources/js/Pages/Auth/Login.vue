<template>
  <div class="min-height-screen flex items-center justify-center bg-slate-950 px-4 py-12 relative overflow-hidden">
    <!-- Decorative background glows -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-orange-600/10 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-indigo-600/10 rounded-full blur-3xl"></div>

    <div class="w-full max-w-md bg-slate-900 border border-slate-800/80 rounded-2xl p-8 shadow-2xl backdrop-blur-sm z-10">
      
      <!-- Brand Logo -->
      <div class="text-center mb-8">
        <Link href="/" class="text-3xl font-black tracking-wider text-white">
          Tourna<span class="text-orange-500">X</span>
        </Link>
        <p class="text-sm text-slate-400 mt-2 font-medium">Portal Login</p>
      </div>

      <!-- General Errors -->
      <div v-if="form.errors.email" class="mb-4 p-3 bg-red-950/50 border border-red-500/30 text-red-400 text-xs rounded-lg text-center font-medium">
        {{ form.errors.email }}
      </div>

      <!-- Role Selection Toggle -->
      <div class="mb-6">
        <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Portal Access Role</label>
        <div class="grid grid-cols-2 gap-3">
          <button 
            type="button" 
            @click="form.role = 'player'"
            :class="[
              'flex flex-col items-center justify-center p-3 rounded-xl border text-center transition-all duration-200 cursor-pointer',
              form.role === 'player' 
                ? 'border-cyan-500 bg-cyan-950/20 text-cyan-400' 
                : 'border-slate-800 bg-slate-900/50 text-slate-400 hover:border-slate-700 hover:text-slate-200'
            ]"
          >
            <i class="bi bi-controller text-xl mb-1"></i>
            <span class="text-xs font-bold">Player Portal</span>
          </button>

          <button 
            type="button" 
            @click="form.role = 'organizer'"
            :class="[
              'flex flex-col items-center justify-center p-3 rounded-xl border text-center transition-all duration-200 cursor-pointer',
              form.role === 'organizer' 
                ? 'border-orange-500 bg-orange-950/20 text-orange-400' 
                : 'border-slate-800 bg-slate-900/50 text-slate-400 hover:border-slate-700 hover:text-slate-200'
            ]"
          >
            <i class="bi bi-trophy text-xl mb-1"></i>
            <span class="text-xs font-bold">Organizer Portal</span>
          </button>
        </div>
      </div>

      <!-- Form -->
      <form @submit.prevent="submit" class="space-y-5">
        <div>
          <label for="email" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Email Address</label>
          <input 
            type="email" 
            id="email" 
            v-model="form.email" 
            required 
            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-slate-600 focus:ring-1 focus:ring-slate-600 transition-colors"
            placeholder="you@example.com"
          />
        </div>

        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label for="password" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider">Password</label>
          </div>
          <input 
            type="password" 
            id="password" 
            v-model="form.password" 
            required 
            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-slate-600 focus:ring-1 focus:ring-slate-600 transition-colors"
            placeholder="••••••••"
          />
        </div>

        <!-- Remember Me -->
        <div class="flex items-center">
          <input 
            type="checkbox" 
            id="remember" 
            v-model="form.remember" 
            class="h-4 w-4 bg-slate-950 border-slate-800 rounded text-orange-500 focus:ring-0 focus:ring-offset-0 cursor-pointer"
          />
          <label for="remember" class="ml-2 text-xs font-medium text-slate-400 select-none cursor-pointer">Remember me</label>
        </div>

        <button 
          type="submit" 
          :disabled="form.processing"
          :class="[
            'w-full py-3.5 rounded-xl font-semibold text-sm transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer shadow-lg',
            form.role === 'organizer'
              ? 'bg-orange-500 text-white hover:bg-orange-600 active:scale-[0.99] shadow-orange-500/10'
              : 'bg-cyan-500 text-white hover:bg-cyan-600 active:scale-[0.99] shadow-cyan-500/10',
            form.processing ? 'opacity-50 cursor-not-allowed' : ''
          ]"
        >
          <span v-if="form.processing">Signing in...</span>
          <span v-else>Sign In to Portal</span>
          <i class="bi bi-arrow-right text-xs"></i>
        </button>
      </form>

      <div class="relative flex py-4 items-center">
        <div class="flex-grow border-t border-slate-800"></div>
        <span class="flex-shrink mx-4 text-[10px] text-slate-500 uppercase tracking-wider font-semibold">New to TournaX?</span>
        <div class="flex-grow border-t border-slate-800"></div>
      </div>

      <div class="text-center">
        <Link 
          :href="route('portal.register', { role: form.role })" 
          class="text-xs font-semibold text-slate-400 hover:text-white transition-colors"
        >
          Create a free account as <span :class="form.role === 'organizer' ? 'text-orange-400' : 'text-cyan-400'">{{ form.role }}</span>
        </Link>
      </div>

    </div>
  </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
  preselectedRole: {
    type: String,
    default: 'player'
  }
});

const form = useForm({
  email: '',
  password: '',
  role: 'player',
  remember: false,
});

onMounted(() => {
  if (props.preselectedRole === 'organizer' || props.preselectedRole === 'player') {
    form.role = props.preselectedRole;
  }
});

const submit = () => {
  form.post('/portal/login', {
    onFinish: () => form.reset('password'),
  });
};

// Mock route helper so Vue compilation doesn't fail if Ziggy is not installed
const route = (name, params = {}) => {
  if (name === 'portal.register') {
    return `/portal/register?role=${params.role || 'player'}`;
  }
  return '/portal/register';
};
</script>

<style scoped>
.min-height-screen {
  min-height: 100vh;
}
</style>
