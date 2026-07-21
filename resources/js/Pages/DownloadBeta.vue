<template>
  <PublicLayout>
    <div class="relative overflow-hidden bg-slate-950 text-slate-100 min-h-screen py-16 lg:py-24">
      
      <!-- Premium Glowing Background Effects -->
      <div class="absolute top-[-10%] left-[-10%] w-[50%] h-[50%] bg-cyan-600/10 rounded-full blur-[120px] pointer-events-none animate-pulse-glow"></div>
      <div class="absolute top-[30%] right-[-10%] w-[55%] h-[55%] bg-orange-600/10 rounded-full blur-[140px] pointer-events-none animate-pulse-glow-delayed"></div>

      <div class="max-w-6xl mx-auto px-6 relative z-10">
        
        <!-- Hero Callout -->
        <div class="text-center max-w-2xl mx-auto mb-16 space-y-4">
          <div class="inline-flex items-center gap-2 px-3 py-1 bg-gradient-to-r from-orange-500/10 to-orange-500/5 border border-orange-500/30 text-orange-400 text-[10px] font-black uppercase tracking-widest rounded-full shadow-lg shadow-orange-500/5">
            <i class="bi bi-android2 text-xs"></i> TournaX Mobile App
          </div>
          <h1 class="text-4xl sm:text-6xl font-black text-white leading-none tracking-tight">
            Download <span class="text-transparent bg-clip-text bg-gradient-to-r from-orange-500 to-amber-400 drop-shadow-[0_2px_20px_rgba(249,115,22,0.3)]">Android Beta</span>
          </h1>
          <p class="text-slate-400 text-sm sm:text-base leading-relaxed">
            Experience TournaX on the go. Get real-time match lobbies, live bracket standings, squad chat notifications, and instant organizer check-ins straight to your mobile phone.
          </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
          
          <!-- Left: Details & Direct Download Card -->
          <div class="lg:col-span-7 bg-gradient-to-b from-slate-900 to-slate-950/60 border border-slate-900 rounded-2xl p-8 relative overflow-hidden shadow-xl">
            <div class="absolute inset-0 bg-radial from-cyan-500/5 via-transparent to-transparent pointer-events-none"></div>
            
            <h2 class="text-xl font-bold text-white mb-6 flex items-center gap-2">
              <i class="bi bi-box-arrow-down text-cyan-400"></i> Get the Application
            </h2>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-6 mb-8 border-b border-slate-900 pb-8 text-center sm:text-left">
              <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Version</p>
                <p class="text-sm font-black text-white mt-1">1.0.0-beta</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">File Size</p>
                <p class="text-sm font-black text-white mt-1">83 MB</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Requirement</p>
                <p class="text-sm font-black text-white mt-1">Android 8.0+</p>
              </div>
              <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Release Date</p>
                <p class="text-sm font-black text-white mt-1">July 2026</p>
              </div>
            </div>

            <div class="space-y-6">
              <div class="flex flex-col sm:flex-row gap-4">
                <a 
                  href="https://drive.usercontent.google.com/download?id=17tYVbtiLA7mERtA7Z86ASd9dYUvNsn8O&export=download&authuser=0" 
                  target="_blank" 
                  class="flex-grow sm:flex-grow-0 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-[0.98] text-white font-black text-xs uppercase tracking-wider px-8 py-4 rounded-xl transition-all flex items-center justify-center gap-2 cursor-pointer shadow-lg shadow-orange-500/20 hover:shadow-orange-500/30 border border-orange-400/20"
                >
                  <i class="bi bi-cloud-arrow-down-fill text-base"></i> Download APK File
                </a>
                <a 
                  href="#" 
                  class="border border-slate-800 hover:border-slate-700 text-slate-400 hover:text-white font-bold text-xs uppercase tracking-wider px-8 py-4 rounded-xl transition-all flex items-center justify-center gap-2 cursor-pointer bg-slate-900/40 backdrop-blur-sm"
                >
                  <i class="bi bi-qr-code-scan text-base"></i> View QR Code
                </a>
              </div>

              <div class="bg-cyan-950/20 border border-cyan-500/20 rounded-xl p-4 flex gap-3 text-xs text-cyan-400">
                <i class="bi bi-info-circle-fill text-lg flex-shrink-0"></i>
                <p class="leading-relaxed">
                  <strong>Notice:</strong> This is a pre-release beta version. Standard crash reporting is active. If you encounter any match score discrepancy or squad profile rendering bugs, please report them to support.
                </p>
              </div>
            </div>
          </div>

          <!-- Right: Installation Guide -->
          <div class="lg:col-span-5 bg-gradient-to-b from-slate-900 to-slate-950/60 border border-slate-900 rounded-2xl p-8 relative overflow-hidden shadow-xl">
            <h2 class="text-xl font-bold text-white mb-6 flex items-center gap-2">
              <i class="bi bi-book text-orange-500"></i> How to Install
            </h2>

            <div class="space-y-6">
              <div v-for="(guide, index) in installSteps" :key="index" class="flex gap-4 items-start">
                <div class="w-7 h-7 rounded-lg bg-orange-500/10 border border-orange-500/30 flex items-center justify-center text-xs font-black text-orange-500 flex-shrink-0">
                  {{ index + 1 }}
                </div>
                <div>
                  <h3 class="text-xs font-bold text-white uppercase tracking-wider mb-1">{{ guide.title }}</h3>
                  <p class="text-xs text-slate-400 leading-relaxed">{{ guide.desc }}</p>
                </div>
              </div>
            </div>
          </div>

        </div>

        <!-- App Features Highlights -->
        <section class="mt-20 pt-16 border-t border-slate-900">
          <div class="text-center max-w-xl mx-auto mb-16 space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-orange-500">Optimized Experience</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">Built for Competitive Performance</h2>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div v-for="feat in appFeatures" :key="feat.title" class="bg-slate-900/20 border border-slate-900 rounded-2xl p-6 hover:border-slate-800 transition-all">
              <div class="w-10 h-10 rounded-lg bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-orange-400 text-lg mb-4">
                <i :class="feat.icon"></i>
              </div>
              <h3 class="text-sm font-bold text-white mb-2 tracking-tight">{{ feat.title }}</h3>
              <p class="text-xs text-slate-400 leading-relaxed">{{ feat.desc }}</p>
            </div>
          </div>
        </section>

      </div>
    </div>
  </PublicLayout>
</template>

<script setup>
import PublicLayout from '../Layouts/PublicLayout.vue';

const installSteps = [
  {
    title: 'Download APK',
    desc: 'Tap the download button above on your Android device to download the tournax-beta.apk file.'
  },
  {
    title: 'Enable Unknown Sources',
    desc: 'Go to Settings > Apps & Notifications > Special Access > Install Unknown Apps, and toggle permission for your web browser (e.g. Chrome).'
  },
  {
    title: 'Open Installer',
    desc: 'Go to your notification drawer or download manager, open the downloaded APK file, and tap "Install".'
  },
  {
    title: 'Login & Dominate',
    desc: 'Once installed, launch the TournaX app from your app drawer, sign in with your account credentials, and jump into your lobby.'
  }
];

const appFeatures = [
  {
    icon: 'bi-bell-fill',
    title: 'Instant Push Alerts',
    desc: 'Receive real-time match invite alerts, bracket progression updates, and check-in warnings directly on your phone notification screen.'
  },
  {
    icon: 'bi-controller',
    title: 'Mobile Roster Builder',
    desc: 'Manage player seats, swap active roster positions, view competitor stats, and sign up for brackets with a single touch.'
  },
  {
    icon: 'bi-lightning-charge-fill',
    title: 'Hardware Optimized',
    desc: 'Engineered to load large grid brackets and point tables with minimal bandwidth, preventing lag while in match lobbies.'
  }
];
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
