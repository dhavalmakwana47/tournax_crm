<template>
  <PublicLayout>
    <div class="relative overflow-hidden bg-slate-950 text-slate-100 min-h-screen py-16 lg:py-24">
      
      <!-- Glowing Background Highlights -->
      <div class="absolute top-[-10%] left-[-10%] w-[50%] h-[50%] bg-orange-600/10 rounded-full blur-[120px] pointer-events-none animate-pulse-glow"></div>
      <div class="absolute bottom-[10%] right-[-10%] w-[50%] h-[50%] bg-cyan-600/10 rounded-full blur-[140px] pointer-events-none animate-pulse-glow-delayed"></div>

      <div class="max-w-6xl mx-auto px-6 relative z-10">
        
        <!-- Header Section -->
        <div class="text-center max-w-xl mx-auto mb-16 space-y-3">
          <span class="text-xs font-black uppercase tracking-widest text-orange-500">Support Desk</span>
          <h1 class="text-4xl sm:text-5xl font-black text-white tracking-tight">Contact & Support</h1>
          <p class="text-slate-400 text-xs sm:text-sm leading-relaxed">
            Have a question about tournament formats, subscription billing, or api keys? Send us a ticket and our support champions will resolve it.
          </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-stretch">
          
          <!-- Left Column: Form Section -->
          <div class="lg:col-span-7 bg-gradient-to-b from-slate-900 to-slate-950/60 border border-slate-900 rounded-2xl p-8 shadow-xl flex flex-col justify-between">
            <div>
              <h2 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                <i class="bi bi-chat-left-text text-orange-500"></i> Submit a Ticket
              </h2>

              <!-- Success Alert -->
              <transition
                enter-active-class="transition ease-out duration-300"
                enter-from-class="opacity-0 -translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
              >
                <div v-if="flashSuccess" class="mb-6 p-4 bg-emerald-950/30 border border-emerald-500/20 text-emerald-400 text-xs rounded-xl flex items-start gap-3">
                  <i class="bi bi-check-circle-fill text-base mt-0.5 flex-shrink-0"></i>
                  <div>
                    <span class="font-bold">Success!</span>
                    <p class="mt-0.5 opacity-90">{{ flashSuccess }}</p>
                  </div>
                </div>
              </transition>

              <!-- Error Alert -->
              <transition
                enter-active-class="transition ease-out duration-300"
                enter-from-class="opacity-0 -translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
              >
                <div v-if="flashError" class="mb-6 p-4 bg-red-950/30 border border-red-500/20 text-red-400 text-xs rounded-xl flex items-start gap-3">
                  <i class="bi bi-exclamation-triangle-fill text-base mt-0.5 flex-shrink-0"></i>
                  <div>
                    <span class="font-bold">Submission Failed</span>
                    <p class="mt-0.5 opacity-90">{{ flashError }}</p>
                  </div>
                </div>
              </transition>

              <!-- Support Form -->
              <form @submit.prevent="submit" class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                  <div>
                    <label for="name" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Your Name</label>
                    <input 
                      type="text" 
                      id="name" 
                      v-model="form.name"
                      placeholder="e.g. John Doe"
                      :class="[
                        'w-full bg-slate-950 border text-xs px-4 py-3 rounded-xl focus:outline-none transition-all',
                        form.errors.name ? 'border-red-500/50 focus:border-red-500' : 'border-slate-850 focus:border-orange-500 focus:shadow-sm focus:shadow-orange-500/5'
                      ]"
                    />
                    <span v-if="form.errors.name" class="text-[10px] text-red-400 font-semibold mt-1.5 block">
                      {{ form.errors.name }}
                    </span>
                  </div>
                  <div>
                    <label for="email" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Email Address</label>
                    <input 
                      type="email" 
                      id="email" 
                      v-model="form.email"
                      placeholder="e.g. john@example.com"
                      :class="[
                        'w-full bg-slate-950 border text-xs px-4 py-3 rounded-xl focus:outline-none transition-all',
                        form.errors.email ? 'border-red-500/50 focus:border-red-500' : 'border-slate-850 focus:border-orange-500 focus:shadow-sm focus:shadow-orange-500/5'
                      ]"
                    />
                    <span v-if="form.errors.email" class="text-[10px] text-red-400 font-semibold mt-1.5 block">
                      {{ form.errors.email }}
                    </span>
                  </div>
                </div>

                <div>
                  <label for="subject" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Subject</label>
                  <input 
                    type="text" 
                    id="subject" 
                    v-model="form.subject"
                    placeholder="e.g. Question about tournament brackets"
                    :class="[
                      'w-full bg-slate-950 border text-xs px-4 py-3 rounded-xl focus:outline-none transition-all',
                      form.errors.subject ? 'border-red-500/50 focus:border-red-500' : 'border-slate-850 focus:border-orange-500 focus:shadow-sm focus:shadow-orange-500/5'
                    ]"
                  />
                  <span v-if="form.errors.subject" class="text-[10px] text-red-400 font-semibold mt-1.5 block">
                    {{ form.errors.subject }}
                  </span>
                </div>

                <div>
                  <label for="message" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Message</label>
                  <textarea 
                    id="message" 
                    rows="6"
                    v-model="form.message"
                    placeholder="Describe your question or issue in detail..."
                    :class="[
                      'w-full bg-slate-950 border text-xs px-4 py-3 rounded-xl focus:outline-none transition-all resize-none',
                      form.errors.message ? 'border-red-500/50 focus:border-red-500' : 'border-slate-850 focus:border-orange-500 focus:shadow-sm focus:shadow-orange-500/5'
                    ]"
                  ></textarea>
                  <span v-if="form.errors.message" class="text-[10px] text-red-400 font-semibold mt-1.5 block">
                    {{ form.errors.message }}
                  </span>
                </div>

                <div class="pt-2">
                  <button 
                    type="submit" 
                    :disabled="form.processing"
                    class="w-full bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-[0.98] text-white font-black text-xs uppercase tracking-wider px-6 py-4 rounded-xl transition-all flex items-center justify-center gap-2 cursor-pointer shadow-lg shadow-orange-500/20 disabled:opacity-50 disabled:pointer-events-none"
                  >
                    <span v-if="form.processing" class="flex items-center gap-2">
                      <svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                      </svg>
                      Sending Ticket...
                    </span>
                    <span v-else class="flex items-center gap-2">
                      <i class="bi bi-send-fill"></i> Send Support Ticket
                    </span>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Right Column: Contact Details / Direct Support Info -->
          <div class="lg:col-span-5 flex flex-col gap-6">
            
            <!-- Cards listing -->
            <div class="bg-gradient-to-b from-slate-900 to-slate-950/60 border border-slate-900 rounded-2xl p-6 shadow-xl flex items-start gap-4">
              <div class="w-10 h-10 rounded-xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-orange-400 text-lg flex-shrink-0">
                <i class="bi bi-envelope-at-fill"></i>
              </div>
              <div>
                <h3 class="text-xs font-black text-white uppercase tracking-wider mb-1">Direct Support Email</h3>
                <p class="text-xs text-slate-400 leading-relaxed mb-2">Shoot us an email directly if you prefer traditional mail support.</p>
                <a href="mailto:tournaxsupport@gmail.com" class="text-xs font-bold text-orange-400 hover:text-orange-300 transition-colors">
                  tournaxsupport@gmail.com
                </a>
              </div>
            </div>

            <div class="bg-gradient-to-b from-slate-900 to-slate-950/60 border border-slate-900 rounded-2xl p-6 shadow-xl flex items-start gap-4">
              <div class="w-10 h-10 rounded-xl bg-cyan-500/10 border border-cyan-500/20 flex items-center justify-center text-cyan-400 text-lg flex-shrink-0">
                <i class="bi bi-discord"></i>
              </div>
              <div>
                <h3 class="text-xs font-black text-white uppercase tracking-wider mb-1">Join Community Discord</h3>
                <p class="text-xs text-slate-400 leading-relaxed mb-2">Get quick solutions, lobby updates, and chat with admins inside the Discord arena.</p>
                <a href="#" class="text-xs font-bold text-cyan-400 hover:text-cyan-300 transition-colors flex items-center gap-1">
                  Connect to Server <i class="bi bi-box-arrow-up-right"></i>
                </a>
              </div>
            </div>

            <div class="bg-gradient-to-b from-slate-900 to-slate-950/60 border border-slate-900 rounded-2xl p-6 shadow-xl flex items-start gap-4">
              <div class="w-10 h-10 rounded-xl bg-purple-500/10 border border-purple-500/20 flex items-center justify-center text-purple-400 text-lg flex-shrink-0">
                <i class="bi bi-clock-history"></i>
              </div>
              <div>
                <h3 class="text-xs font-black text-white uppercase tracking-wider mb-1">Response Guarantee</h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                  We check incoming queues continuously. Standard response time is less than <strong>24 hours</strong>. Registered Organizer requests are prioritized.
                </p>
              </div>
            </div>

            <div class="bg-gradient-to-b from-slate-900 to-slate-950/60 border border-slate-900 rounded-2xl p-6 shadow-xl flex items-start gap-4">
              <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 text-lg flex-shrink-0">
                <i class="bi bi-geo-alt-fill"></i>
              </div>
              <div>
                <h3 class="text-xs font-black text-white uppercase tracking-wider mb-1">Global Headquarters</h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                  TournaX Labs Ltd.<br />
                  Digital Esports Arena, Suite 800<br />
                  Delhi, India
                </p>
              </div>
            </div>

          </div>

        </div>

      </div>
    </div>
  </PublicLayout>
</template>

<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '../Layouts/PublicLayout.vue';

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
  form.post('/contact', {
    onSuccess: () => {
      form.reset();
    }
  });
};
</script>

<style scoped>
@keyframes pulse-glow {
  0%, 100% { opacity: 0.15; transform: scale(1); }
  50% { opacity: 0.3; transform: scale(1.04); }
}

@keyframes pulse-glow-delayed {
  0%, 100% { opacity: 0.12; transform: scale(1.02); }
  50% { opacity: 0.25; transform: scale(0.98); }
}

.animate-pulse-glow {
  animation: pulse-glow 7s ease-in-out infinite;
}

.animate-pulse-glow-delayed {
  animation: pulse-glow-delayed 9s ease-in-out infinite;
}
</style>
