<template>
  <PublicLayout>
    <div class="relative overflow-hidden bg-slate-950 text-slate-100 min-h-screen py-20 lg:py-32">
      <!-- Glow effects -->
      <div class="absolute top-[-10%] left-[-20%] w-[50%] h-[50%] bg-orange-600/10 rounded-full blur-[120px] pointer-events-none animate-pulse-glow"></div>
      <div class="absolute bottom-[-10%] right-[-20%] w-[50%] h-[50%] bg-cyan-600/10 rounded-full blur-[120px] pointer-events-none animate-pulse-glow-delayed"></div>

      <div class="max-w-7xl mx-auto px-6 relative z-10">
        
        <!-- Header -->
        <div class="text-center mb-16 space-y-3">
          <span class="text-xs font-black uppercase tracking-widest text-orange-500">Subscription Portal</span>
          <h1 class="text-4xl sm:text-5xl font-black text-white tracking-tight">Flexible plans for every organizer</h1>
          <p class="text-sm text-slate-400 max-w-md mx-auto leading-relaxed">
            Choose the bracket capacity and hosting tools that fit your tournament scale. Cancel or upgrade at any time.
          </p>
        </div>

        <!-- Pricing Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch max-w-6xl mx-auto perspective-3d">
          
          <div 
            v-for="plan in finalPlans" 
            :key="plan.id"
            :class="[
              'bg-gradient-to-b border rounded-3xl p-8 flex flex-col justify-between transition-all duration-300 relative card-3d',
              plan.is_popular 
                ? 'from-slate-900 to-slate-950 border-orange-500/40 shadow-[0_0_50px_rgba(249,115,22,0.1)]' 
                : 'from-slate-900/60 to-slate-950/40 border-slate-900 hover:border-slate-800'
            ]"
          >
            <!-- Popular Badge -->
            <div 
              v-if="plan.is_popular" 
              class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-gradient-to-r from-orange-500 to-amber-500 text-slate-950 font-black text-[9px] uppercase tracking-widest px-4 py-1 rounded-full border border-orange-400/20 shadow-md"
            >
              Most Popular
            </div>

            <!-- Plan info -->
            <div>
              <h3 class="text-lg font-black text-white tracking-tight mb-2">{{ plan.name }}</h3>
              <p class="text-xs text-slate-400 leading-relaxed mb-6">{{ plan.description || 'Flexible platform features.' }}</p>
              
              <!-- Pricing -->
              <div class="flex items-baseline gap-1 mb-6">
                <span class="text-3xl font-black text-white">{{ formatPrice(plan.price, plan.currency) }}</span>
                <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">/ {{ plan.billing_cycle }}</span>
              </div>

              <div class="h-[1px] w-full bg-slate-900 mb-6"></div>

              <!-- Main quotas / stats -->
              <div class="space-y-2 mb-6">
                <div class="flex justify-between items-center text-xs">
                  <span class="text-slate-500 font-semibold uppercase tracking-wider">Max Teams:</span>
                  <span class="text-white font-bold">{{ plan.max_teams }}</span>
                </div>
                <div class="flex justify-between items-center text-xs">
                  <span class="text-slate-500 font-semibold uppercase tracking-wider">Max Tournaments:</span>
                  <span class="text-white font-bold">{{ plan.max_tournaments === 999 ? 'Unlimited' : plan.max_tournaments }}</span>
                </div>
              </div>

              <div class="h-[1px] w-full bg-slate-900 mb-6"></div>

              <!-- Features checklist -->
              <div class="space-y-3.5 mb-8">
                <div 
                  v-for="feat in plan.features" 
                  :key="feat.name" 
                  class="flex items-start gap-2.5 text-xs text-slate-300"
                >
                  <span class="text-orange-500 flex-shrink-0 mt-0.5">
                    <i class="bi bi-patch-check-fill"></i>
                  </span>
                  <span>
                    {{ feat.name }}
                    <span v-if="feat.pivot && feat.pivot.value" class="text-slate-550 font-medium ml-1">
                      ({{ feat.pivot.value }})
                    </span>
                  </span>
                </div>
              </div>
            </div>

            <!-- Action CTA -->
            <button 
              type="button"
              :class="[
                'w-full py-3.5 rounded-xl font-black text-xs uppercase tracking-wider transition-all duration-200 cursor-pointer text-center border',
                plan.is_popular 
                  ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-slate-950 border-orange-400/20 hover:from-orange-600 hover:to-amber-600 shadow-lg shadow-orange-500/10 active:scale-[0.98]' 
                  : 'bg-slate-900 text-slate-200 border-slate-800 hover:border-slate-700 hover:bg-slate-850 active:scale-[0.98]'
              ]"
            >
              Subscribe Now
            </button>
          </div>

        </div>

        <!-- Enterprise Callout -->
        <div class="max-w-xl mx-auto mt-20 bg-slate-900/40 border border-slate-900 rounded-2xl p-6 flex flex-col sm:flex-row items-center justify-between gap-6">
          <div>
            <h4 class="font-bold text-white text-sm mb-1">Looking for a custom solution?</h4>
            <p class="text-xs text-slate-400 leading-relaxed">We support white-label hosting, custom domains, and API feeds for professional leagues.</p>
          </div>
          <a href="mailto:tournaxsupport@gmail.com" class="border border-slate-800 hover:border-slate-700 hover:text-white bg-slate-900/50 text-slate-300 font-bold text-xs uppercase tracking-wider px-5 py-3 rounded-xl transition-all cursor-pointer whitespace-nowrap">
            Contact Sales
          </a>
        </div>

      </div>
    </div>
  </PublicLayout>
</template>

<script setup>
import { computed } from 'vue';
import PublicLayout from '../Layouts/PublicLayout.vue';

const props = defineProps({
  plans: {
    type: Array,
    default: () => []
  }
});

const finalPlans = computed(() => {
  if (props.plans && props.plans.length > 0) {
    // Dynamically map backend database structures
    return props.plans.map(plan => {
      // Mark as popular if it's the "Pro" or "Premium" tier
      const isPopular = plan.name.toLowerCase().includes('pro') || plan.name.toLowerCase().includes('basic');
      return {
        ...plan,
        is_popular: isPopular
      };
    });
  }

  // Pre-configured fallbacks if nothing exists in the backend DB yet
  return [
    {
      id: 'free',
      name: 'Free Starter',
      description: 'Perfect for small local matches and casual community brackets.',
      price: '0.00',
      currency: 'USD',
      billing_cycle: 'month',
      max_teams: 8,
      max_tournaments: 2,
      features: [
        { name: 'Up to 8 Teams per Tournament' },
        { name: 'Single & Double Elimination Brackets' },
        { name: 'Public Standings & Leaderboards' },
        { name: 'Ad-supported Portal' }
      ]
    },
    {
      id: 'basic',
      name: 'Pro Organizer',
      description: 'Ideal for regular community event managers.',
      price: '19.00',
      currency: 'USD',
      billing_cycle: 'month',
      is_popular: true,
      max_teams: 64,
      max_tournaments: 10,
      features: [
        { name: 'Up to 64 Teams per Tournament' },
        { name: 'All Bracket Formats (Swiss, Round Robin)' },
        { name: 'Standard Email & Ticket Support' },
        { name: 'Ad-free Portal Interface' },
        { name: 'Custom Group Configurations' }
      ]
    },
    {
      id: 'pro',
      name: 'Esports Suite',
      description: 'For professional networks and esports organizers.',
      price: '49.00',
      currency: 'USD',
      billing_cycle: 'month',
      max_teams: 512,
      max_tournaments: 999,
      features: [
        { name: 'Up to 512 Teams / Unlimited Events' },
        { name: 'Priority Support Response (Under 4h)' },
        { name: 'API Feeds & Result Data' },
        { name: 'White-label Custom Branding' },
        { name: 'Team Verification Badging' }
      ]
    }
  ];
});

const formatPrice = (price, currency = 'USD') => {
  const number = parseFloat(price);
  if (isNaN(number)) return '$0';
  
  const symbol = currency === 'USD' ? '$' : currency + ' ';
  return number === 0 ? 'Free' : `${symbol}${number.toFixed(0)}`;
};
</script>

<style scoped>
@keyframes pulse-glow {
  0%, 100% { opacity: 0.15; transform: scale(1); }
  50% { opacity: 0.25; transform: scale(1.03); }
}

@keyframes pulse-glow-delayed {
  0%, 100% { opacity: 0.1; transform: scale(1.02); }
  50% { opacity: 0.2; transform: scale(0.97); }
}

.animate-pulse-glow {
  animation: pulse-glow 7s ease-in-out infinite;
}

.animate-pulse-glow-delayed {
  animation: pulse-glow-delayed 9s ease-in-out infinite;
}

.perspective-3d {
  perspective: 1200px;
}

.card-3d {
  transition: transform 0.5s cubic-bezier(0.18, 0.89, 0.32, 1.28), border-color 0.3s, box-shadow 0.3s;
  transform-style: preserve-3d;
}

.card-3d:hover {
  transform: translateY(-8px) rotateX(4deg) rotateY(-4deg);
  box-shadow: 
    0 35px 60px -15px rgba(0, 0, 0, 0.9), 
    0 0 50px -10px rgba(249, 115, 22, 0.15);
}
</style>
