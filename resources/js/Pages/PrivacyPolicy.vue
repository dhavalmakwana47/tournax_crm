<template>
  <PublicLayout>
    <div class="max-w-4xl mx-auto px-6 py-16 lg:py-24 relative">
      <div class="absolute top-0 left-1/2 -translate-x-1/2 w-full h-[300px] bg-radial from-orange-500/5 via-transparent to-transparent z-0 pointer-events-none"></div>

      <div class="relative z-10">
        <h1 class="text-3xl sm:text-5xl font-black text-white tracking-tight mb-2">Privacy Policy</h1>
        <p class="text-xs text-slate-500 font-semibold uppercase tracking-wider mb-10">Last updated: July 14, 2026</p>

        <div class="prose prose-invert max-w-none text-slate-400 space-y-8 text-sm sm:text-base leading-relaxed">
          <p>
            At <span class="text-orange-500 font-semibold">TournaX</span>, we take your privacy seriously. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our tournament management platform. Please read this policy carefully.
          </p>

          <hr class="border-slate-900" />

          <!-- Section 1 -->
          <div>
            <h2 class="text-lg font-bold text-white mb-3">1. Information We Collect</h2>
            <p class="mb-3">We collect several types of information to provide and improve our services:</p>
            <ul class="list-disc pl-6 space-y-2 mb-4">
              <li><strong>Personal Information:</strong> Name, email address, username, profile bios, and secure third-party billing details.</li>
              <li><strong>Tournament & Game Data:</strong> Team memberships, gamer profiles, live match statistics, and standings history.</li>
              <li><strong>Technical Logs:</strong> Device type, browser configurations, cookies, and IP address mappings for fraud prevention.</li>
            </ul>
          </div>

          <!-- Section 2 -->
          <div>
            <h2 class="text-lg font-bold text-white mb-3">2. How We Use Your Information</h2>
            <p class="mb-3">We utilize the data we collect for various core operational needs:</p>
            <ul class="list-disc pl-6 space-y-2 mb-4">
              <li><strong>Core Services:</strong> Setting up user profiles, managing team bracket entries, and displaying leaderboard tables.</li>
              <li><strong>Communication:</strong> Emailing match alerts, team invites, platform updates, and security checkups.</li>
              <li><strong>Optimization:</strong> Running analytics on usage behavior, resolving latency, and auditing game fairness.</li>
            </ul>
          </div>

          <!-- Section 3 -->
          <div>
            <h2 class="text-lg font-bold text-white mb-3">3. Information Sharing and Disclosure</h2>
            <p class="mb-3">We share information only under strictly managed circumstances:</p>
            <ul class="list-disc pl-6 space-y-2 mb-4">
              <li><strong>Community:</strong> Public profiles, join history, scores, and rankings are viewable by platform visitors.</li>
              <li><strong>Providers:</strong> We integration securely with infrastructure, mail senders, and PCI-compliant processors.</li>
              <li><strong>Legal:</strong> To comply with valid court directives, platform rules enforcement, or in structural corporate mergers.</li>
            </ul>
          </div>

          <!-- Section 4 -->
          <div>
            <h2 class="text-lg font-bold text-white mb-3">4. Data Security</h2>
            <p class="mb-3">
              We employ encryption protocols (SSL/TLS) for data transfer, restrict internal database access on strict authorization levels, and perform regular scans. However, no transmission method is 100% immune to potential risks.
            </p>
          </div>

          <!-- Section 5 -->
          <div>
            <h2 class="text-lg font-bold text-white mb-3">5. Data Retention</h2>
            <p>
              Your general registration records persist as long as your account remains active. Tournaments statistics and historically significant bracket standins are stored indefinitely to maintain general records. Upon account deletion, identifiers are stripped within standard timelines.
            </p>
          </div>

          <!-- Section 6 -->
          <div>
            <h2 class="text-lg font-bold text-white mb-3">6. Your Rights and Choices</h2>
            <p class="mb-3">Depending on your jurisdiction, you maintain standard data liberties:</p>
            <ul class="list-disc pl-6 space-y-2">
              <li>Access, correct, or request deletion of your account records.</li>
              <li>Opt-out of optional notifications.</li>
              <li>Receive your profile history in a structured transferable format.</li>
            </ul>
            <p class="mt-3">To exercise these, submit a support request to <a href="mailto:tournaxsupport@gmail.com" class="text-orange-500 hover:underline">tournaxsupport@gmail.com</a>.</p>
          </div>

          <!-- Section 7 -->
          <div>
            <h2 class="text-lg font-bold text-white mb-3">7. Children's Privacy</h2>
            <p>
              TournaX does not solicit accounts from children under 13. If you suspect an underage user has registered, contact support to initiate immediate account termination.
            </p>
          </div>

          <!-- Section 8 -->
          <div>
            <h2 class="text-lg font-bold text-white mb-3">8. Changes to This Policy</h2>
            <p>
              We periodically modify this statement. Registered users are notified of updates via dashboard notifications or email updates. Continued portal use represents confirmation of changes.
            </p>
          </div>

          <!-- Section 9 -->
          <div>
            <h2 class="text-lg font-bold text-white mb-3">9. Contact Support</h2>
            <p class="mb-2">For clarification or data concerns, contact us at:</p>
            <ul class="list-none space-y-1">
              <li><i class="bi bi-envelope mr-2 text-orange-500"></i> tournaxsupport@gmail.com</li>
              <li><i class="bi bi-globe mr-2 text-orange-500"></i> https://tournax.com</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </PublicLayout>
</template>

<script setup>
import PublicLayout from '../Layouts/PublicLayout.vue';
</script>
