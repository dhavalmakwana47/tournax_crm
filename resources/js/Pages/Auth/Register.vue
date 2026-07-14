<template>
  <div class="min-height-screen flex items-center justify-center bg-slate-950 px-4 py-12 relative overflow-hidden">
    <!-- Background glows -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-orange-600/10 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-indigo-600/10 rounded-full blur-3xl"></div>

    <div class="w-full max-w-md bg-slate-900 border border-slate-800/80 rounded-2xl p-8 shadow-2xl backdrop-blur-sm z-10">
      
      <!-- Brand Logo -->
      <div class="text-center mb-6">
        <Link href="/" class="text-3xl font-black tracking-wider text-white">
          Tourna<span class="text-orange-500">X</span>
        </Link>
        <p class="text-sm text-slate-400 mt-2 font-medium">Create Portal Account</p>
      </div>

      <!-- Registration Form -->
      <form @submit.prevent="submit" class="space-y-4">
        
        <!-- Role Selection -->
        <div>
          <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Join TournaX as a</label>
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
              <span class="text-xs font-bold">Player</span>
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
              <span class="text-xs font-bold">Organizer</span>
            </button>
          </div>
          <div v-if="form.errors.role" class="text-xs text-red-500 mt-1">{{ form.errors.role }}</div>
        </div>

        <div>
          <label for="name" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Full Name</label>
          <input 
            type="text" 
            id="name" 
            v-model="form.name" 
            required 
            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-slate-600 focus:ring-1 focus:ring-slate-600 transition-colors"
            placeholder="John Doe"
          />
          <div v-if="form.errors.name" class="text-xs text-red-500 mt-1">{{ form.errors.name }}</div>
        </div>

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
          <div v-if="form.errors.email" class="text-xs text-red-500 mt-1">{{ form.errors.email }}</div>
        </div>

        <div>
          <label for="password" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Password</label>
          <input 
            type="password" 
            id="password" 
            v-model="form.password" 
            required 
            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-slate-600 focus:ring-1 focus:ring-slate-600 transition-colors"
            placeholder="Min. 8 characters"
          />
          <div v-if="form.errors.password" class="text-xs text-red-500 mt-1">{{ form.errors.password }}</div>
        </div>

        <div>
          <label for="password_confirmation" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Confirm Password</label>
          <input 
            type="password" 
            id="password_confirmation" 
            v-model="form.password_confirmation" 
            required 
            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-slate-600 focus:ring-1 focus:ring-slate-600 transition-colors"
            placeholder="Repeat password"
          />
        </div>

        <button 
          type="submit" 
          :disabled="form.processing"
          :class="[
            'w-full py-3.5 rounded-xl font-semibold text-sm transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer shadow-lg mt-2',
            form.role === 'organizer'
              ? 'bg-orange-500 text-white hover:bg-orange-600 active:scale-[0.99] shadow-orange-500/10'
              : 'bg-cyan-500 text-white hover:bg-cyan-600 active:scale-[0.99] shadow-cyan-500/10',
            form.processing ? 'opacity-50 cursor-not-allowed' : ''
          ]"
        >
          <span v-if="form.processing">Creating Account...</span>
          <span v-else>Register & Launch Portal</span>
          <i class="bi bi-arrow-right text-xs"></i>
        </button>
      </form>

      <div class="relative flex py-4 items-center">
        <div class="flex-grow border-t border-slate-800"></div>
        <span class="flex-shrink mx-4 text-[10px] text-slate-500 uppercase tracking-wider font-semibold">Already Registered?</span>
        <div class="flex-grow border-t border-slate-800"></div>
      </div>

      <div class="text-center">
        <Link 
          :href="route('portal.login', { role: form.role })" 
          class="text-xs font-semibold text-slate-400 hover:text-white transition-colors"
        >
          Sign in to your account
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
  role: 'player',
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
});

onMounted(() => {
  if (props.preselectedRole === 'organizer' || props.preselectedRole === 'player') {
    form.role = props.preselectedRole;
  }
});

const submit = () => {
  form.post('/portal/register', {
    onFinish: () => form.reset('password', 'password_confirmation'),
  });
};

// Mock route helper so Vue compilation doesn't fail if Ziggy is not installed
const route = (name, params = {}) => {
  if (name === 'portal.login') {
    return `/portal/login?role=${params.role || 'player'}`;
  }
  return '/portal/login';
};
</script>

<style scoped>
.min-height-screen {
  min-height: 100vh;
}
</style>
