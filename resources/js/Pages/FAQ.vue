<template>
  <PublicLayout>
    <div class="max-w-4xl mx-auto px-6 py-16 lg:py-24 relative bg-slate-950 text-slate-100">
      
      <!-- Background glowing widgets -->
      <div class="absolute top-[-10%] left-[-20%] w-[50%] h-[50%] bg-orange-600/5 rounded-full blur-[120px] pointer-events-none animate-pulse-glow"></div>
      <div class="absolute bottom-[-10%] right-[-20%] w-[50%] h-[50%] bg-cyan-600/5 rounded-full blur-[120px] pointer-events-none animate-pulse-glow-delayed"></div>

      <div class="relative z-10">
        <!-- Header -->
        <div class="text-center mb-16 space-y-3">
          <span class="text-xs font-black uppercase tracking-widest text-orange-500">FAQ Deck</span>
          <h1 class="text-3xl sm:text-5xl font-black text-white tracking-tight">Frequently Asked Questions</h1>
          <p class="text-xs sm:text-sm text-slate-400 max-w-md mx-auto leading-relaxed">
            Have questions about brackets, team creation, permissions, or billing? Find answers instantly.
          </p>
        </div>

        <!-- Interactive Search Bar with Pulse Glow -->
        <div class="relative mb-16 bg-slate-900 border border-slate-800 rounded-2xl p-1 flex items-center transition-all duration-300 shadow-xl focus-within:border-orange-500/40 focus-within:shadow-[0_0_30px_rgba(249,115,22,0.12)]">
          <span class="pl-4 text-slate-500 text-lg flex items-center justify-center">
            <i class="bi bi-search"></i>
          </span>
          <input 
            type="text" 
            v-model="searchQuery" 
            placeholder="Search for questions, rules, or categories..." 
            class="w-full bg-transparent border-0 text-slate-100 text-sm py-4 px-4 focus:ring-0 focus:outline-none placeholder-slate-650"
          />
          <button 
            v-if="searchQuery" 
            @click="searchQuery = ''"
            class="pr-4 text-slate-500 hover:text-slate-200 transition-colors text-xs font-bold uppercase tracking-wider cursor-pointer"
          >
            Clear
          </button>
        </div>

        <!-- FAQ Categories -->
        <div class="space-y-16">
          <div 
            v-for="category in filteredCategories" 
            :key="category.name" 
            class="space-y-6"
          >
            <!-- Category Banner -->
            <div class="flex items-center gap-3">
              <span class="w-8 h-[2px] bg-orange-500"></span>
              <h3 class="text-xs font-black uppercase tracking-widest text-orange-500">{{ category.name }}</h3>
            </div>

            <!-- Accordion Items -->
            <div class="space-y-4">
              <div 
                v-for="item in category.items" 
                :key="item.id" 
                :class="[
                  'bg-gradient-to-b border rounded-2xl overflow-hidden transition-all duration-300 card-faq',
                  activeFaqId === item.id 
                    ? 'from-slate-900 to-slate-950 border-orange-500/30 shadow-[0_0_30px_rgba(249,115,22,0.06)]' 
                    : 'from-slate-900/60 to-slate-900/30 border-slate-900 hover:border-slate-800/80 hover:translate-x-1'
                ]"
              >
                <!-- Question Header -->
                <button 
                  @click="toggleFaq(item.id)" 
                  type="button" 
                  class="w-full text-left px-6 py-5 font-extrabold text-sm sm:text-base flex items-center justify-between gap-4 cursor-pointer focus:outline-none"
                  :class="activeFaqId === item.id ? 'text-orange-400' : 'text-slate-200'"
                >
                  <span>{{ item.question }}</span>
                  <div 
                    class="w-7 h-7 rounded-lg flex items-center justify-center transition-all duration-200 border"
                    :class="activeFaqId === item.id ? 'bg-orange-500/10 border-orange-500/20 text-orange-400' : 'bg-slate-950/40 border-slate-850 text-slate-500'"
                  >
                    <i 
                      class="bi bi-chevron-down text-xs transition-transform duration-350" 
                      :class="{ 'rotate-180': activeFaqId === item.id }"
                    ></i>
                  </div>
                </button>

                <!-- Answer Content with transition -->
                <transition name="slide">
                  <div 
                    v-if="activeFaqId === item.id" 
                    class="px-6 pb-6 pt-1 text-xs sm:text-sm text-slate-400 leading-relaxed border-t border-slate-950 bg-slate-950/20"
                  >
                    <div v-html="item.answer" class="space-y-2"></div>
                  </div>
                </transition>
              </div>
            </div>
          </div>

          <!-- Empty Search State -->
          <div v-if="filteredCategories.length === 0" class="text-center py-16 bg-slate-900/10 border border-dashed border-slate-850 rounded-3xl">
            <div class="w-12 h-12 rounded-2xl bg-slate-900 border border-slate-850 flex items-center justify-center text-slate-500 text-xl mx-auto mb-4 animate-bounce">
              <i class="bi bi-patch-question"></i>
            </div>
            <h4 class="font-extrabold text-white mb-1">No matches found</h4>
            <p class="text-xs text-slate-500 max-w-xs mx-auto">We couldn't find matches for "{{ searchQuery }}". Try check the spelling or search another gaming category.</p>
          </div>
        </div>

        <!-- Help Card -->
        <div class="bg-gradient-to-r from-orange-500/10 to-transparent border border-orange-500/20 rounded-2xl p-8 text-center mt-20 relative overflow-hidden">
          <div class="absolute -right-16 -bottom-16 w-32 h-32 bg-orange-500/5 rounded-full blur-2xl"></div>
          <h3 class="font-black text-white text-lg mb-1">Need Direct Assistance?</h3>
          <p class="text-xs text-slate-400 mb-5 max-w-sm mx-auto">If you are facing custom payment bugs or lockouts, contact our tournament directors directly.</p>
          <a href="mailto:tournaxsupport@gmail.com" class="bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-[0.98] text-white font-black text-xs uppercase tracking-wider px-5 py-3 rounded-xl transition-all inline-flex items-center gap-1.5 cursor-pointer shadow-lg shadow-orange-500/10 border border-orange-400/20">
            <i class="bi bi-envelope"></i> Open Ticket
          </a>
        </div>

      </div>
    </div>
  </PublicLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import PublicLayout from '../Layouts/PublicLayout.vue';

const searchQuery = ref('');
const activeFaqId = ref(null);

const toggleFaq = (id) => {
  activeFaqId.value = activeFaqId.value === id ? null : id;
};

const faqData = [
  {
    name: 'Getting Started',
    items: [
      { id: 1, question: 'What is TournaX?', answer: 'TournaX is a comprehensive tournament management platform designed for competitive gaming. Whether you\'re a player looking to join tournaments or an organizer wanting to host events, TournaX provides all the tools you need to create teams, manage brackets, track scores, and climb leaderboards.' },
      { id: 2, question: 'How do I create an account?', answer: 'Click the "Register" button on the home page. You can sign up as either a Player or an Organizer. Fill in your details, verify your email, and you\'re ready to go. The registration process takes less than 2 minutes.' },
      { id: 3, question: 'What\'s the difference between Player and Organizer accounts?', answer: '<strong>Players</strong> can join teams, register for tournaments, track their stats, and compete in matches. <strong>Organizers</strong> can create and manage tournaments, set up brackets, handle registrations, and oversee entire events. You can switch roles or have both capabilities based on your subscription plan.' }
    ]
  },
  {
    name: 'Teams & Players',
    items: [
      { id: 4, question: 'How do I create or join a team?', answer: 'After logging in, go to your dashboard and navigate to the Teams section. You can create a new team by setting a name, logo, and description. To join an existing team, search for the team name or accept an invitation from a team captain. Teams can have multiple players with different roles.' },
      { id: 5, question: 'Is there a limit on team size?', answer: 'Team size limits depend on the game and tournament format. Most games support 5v5 teams, but some support different configurations. Tournament organizers set specific team size requirements when creating events. Check the tournament details for exact requirements.' },
      { id: 6, question: 'Can I be on multiple teams?', answer: 'Yes, you can be a member of multiple teams across different games or tournaments. However, for a specific tournament, you can only represent one team to prevent conflicts of interest.' }
    ]
  },
  {
    name: 'Tournaments',
    items: [
      { id: 7, question: 'What tournament formats are supported?', answer: 'TournaX supports multiple tournament formats including Single Elimination, Double Elimination, Round Robin, and Swiss system. Organizers can choose the format that best fits their event. Each format has automatic bracket generation and progression logic.' },
      { id: 8, question: 'How do I register for a tournament?', answer: 'Browse available tournaments from your dashboard or the tournaments page. Click on a tournament to view details, then click "Register" if registration is open. You can register individually or as a team, depending on the tournament requirements. Some tournaments may have entry fees or qualification requirements.' },
      { id: 9, question: 'What happens if I can\'t attend a scheduled match?', answer: 'Contact your team captain and the tournament organizer as soon as possible. Many tournaments have substitute player policies or rescheduling options. Repeated no-shows may result in penalties or disqualification from the tournament. Always communicate proactively with organizers.' },
      { id: 10, question: 'How are winners determined and prizes distributed?', answer: 'Winners are determined based on the tournament format and bracket progression. Final standings are updated on the leaderboard. Prize distribution is handled by the tournament organizer according to the prize structure announced before the event. TournaX provides tools to track and verify results for transparency.' }
    ]
  },
  {
    name: 'Account & Billing',
    items: [
      { id: 11, question: 'Is TournaX free to use?', answer: 'TournaX offers a free tier with basic features for players and organizers. Premium subscription plans are available for advanced features like unlimited tournaments, custom branding, priority support, and analytics tools. Tournament entry fees are set by individual organizers and are separate from platform subscriptions.' },
      { id: 12, question: 'How do I cancel my subscription?', answer: 'You can cancel your subscription at any time from your account settings. Your premium features will remain active until the end of your current billing period. No refunds are provided for partial months, but you won\'t be charged again after cancellation.' },
      { id: 13, question: 'How do I delete my account?', answer: 'Account deletion can be requested from your account settings. This will permanently remove your profile, team memberships, and tournament history. Please note that some data may be retained for legal and record-keeping purposes as outlined in our Privacy Policy. Active tournament participation may need to be completed before deletion.' }
    ]
  },
  {
    name: 'Technical Support',
    items: [
      { id: 14, question: 'What games are supported on TournaX?', answer: 'TournaX supports a wide range of competitive games including popular titles like Valorant, CS2, League of Legends, Dota 2, Fortnite, Apex Legends, and more. Organizers can also add custom games to the platform. Check our Games section for the full list of supported titles.' },
      { id: 15, question: 'How do I report a bug or technical issue?', answer: 'If you encounter a bug or technical issue, please contact our support team at tournaxsupport@gmail.com with a detailed description of the problem, steps to reproduce it, and any screenshots. Our team will investigate and resolve the issue as quickly as possible.' },
      { id: 16, question: 'Is my data secure on TournaX?', answer: 'Yes, we take data security seriously. All data is encrypted in transit and at rest. We use industry-standard security measures, regular security audits, and comply with data protection regulations. For detailed information, please review our Privacy Policy.' }
    ]
  }
];

const filteredCategories = computed(() => {
  const query = searchQuery.value.toLowerCase().trim();
  if (!query) return faqData;

  return faqData
    .map(category => {
      const matchedItems = category.items.filter(item => 
        item.question.toLowerCase().includes(query) || 
        item.answer.toLowerCase().includes(query)
      );
      return { ...category, items: matchedItems };
    })
    .filter(category => category.items.length > 0);
});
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

.card-faq {
  transition: transform 0.3s cubic-bezier(0.2, 0.8, 0.2, 1), border-color 0.3s, box-shadow 0.3s;
}

/* Slide Transition for Accordion */
.slide-enter-active,
.slide-leave-active {
  transition: all 0.35s ease;
  max-height: 250px;
}

.slide-enter-from,
.slide-leave-to {
  max-height: 0;
  opacity: 0;
  overflow: hidden;
}
</style>
