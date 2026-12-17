<template>
  <Head :title="post.meta_title || post.title" />

  <PublicLayout>
    <article class="bg-canvas text-zinc-100 min-h-full py-8 sm:py-12">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 space-y-8">
        <!-- Breadcrumb -->
        <nav class="flex flex-wrap items-center gap-2 text-xs text-zinc-400">
          <Link href="/" class="hover:text-zinc-100 transition-colors">Home</Link>
          <i class="bi bi-chevron-right text-[10px]"></i>
          <Link href="/blog" class="hover:text-zinc-100 transition-colors">News &amp; Guides</Link>
          <template v-if="post.category">
            <i class="bi bi-chevron-right text-[10px]"></i>
            <Link :href="`/blog/category/${post.category.slug}`" class="hover:text-zinc-100 transition-colors">
              {{ post.category.name }}
            </Link>
          </template>
        </nav>

        <!-- Article Header -->
        <header class="space-y-4">
          <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="px-2.5 py-1 rounded-lg bg-accent/15 border border-blue-500/25 text-blue-300 font-bold uppercase tracking-wider text-[10px]">
              {{ post.post_type_label }}
            </span>
            <Link
              v-if="post.category"
              :href="`/blog/category/${post.category.slug}`"
              class="px-2.5 py-1 rounded-lg bg-surface border border-line text-zinc-200 font-semibold hover:border-zinc-600"
            >
              {{ post.category.name }}
            </Link>
            <span
              v-if="post.game"
              class="px-2.5 py-1 rounded-lg bg-surface border border-line text-zinc-300 font-medium"
            >
              <i class="bi bi-controller mr-1 text-accent"></i>{{ post.game.name }}
            </span>
          </div>

          <h1 class="text-2xl sm:text-4xl font-extrabold text-zinc-100 tracking-tight leading-tight">
            {{ post.title }}
          </h1>

          <p v-if="post.excerpt" class="text-sm sm:text-base text-zinc-400 leading-relaxed">
            {{ post.excerpt }}
          </p>

          <div class="flex flex-wrap items-center gap-4 pt-2 text-xs text-zinc-400 border-t border-line">
            <span v-if="post.author?.name">
              <i class="bi bi-person-circle mr-1.5 text-zinc-300"></i>{{ post.author.name }}
            </span>
            <span>
              <i class="bi bi-calendar3 mr-1.5"></i>{{ formatDate(post.published_at) }}
            </span>
            <span>
              <i class="bi bi-clock mr-1.5"></i>{{ post.read_time_minutes }} min read
            </span>
            <span class="inline-flex items-center gap-1.5 text-zinc-300 font-medium">
              <i class="bi bi-eye"></i>{{ Number(post.views_count || 0).toLocaleString() }} views
            </span>
          </div>
        </header>

        <!-- Cover Image -->
        <div v-if="post.cover_image_url" class="rounded-2xl overflow-hidden border border-line bg-surface">
          <img
            :src="post.cover_image_url"
            :alt="post.title"
            class="w-full max-h-[460px] object-cover"
          />
        </div>

        <!-- Article Rich HTML Content -->
        <div class="bg-surface border border-line rounded-2xl p-5 sm:p-8">
          <div class="tx-article-prose" v-html="post.content"></div>

          <!-- Tags -->
          <div v-if="post.tags?.length" class="flex flex-wrap items-center gap-2 pt-6 mt-8 border-t border-line">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 mr-1">Tags:</span>
            <Link
              v-for="tag in post.tags"
              :key="tag.id"
              :href="`/blog/tag/${tag.slug}`"
              class="px-2.5 py-1 rounded-lg bg-canvas border border-line text-xs text-zinc-300 hover:border-accent hover:text-zinc-100 transition-colors"
            >
              #{{ tag.name }}
            </Link>
          </div>
        </div>

        <!-- Embedded Conversion CTA Widget -->
        <section
          v-if="ctaWidget && ctaWidget.type !== 'none'"
          class="bg-surface border border-accent/40 rounded-2xl p-5 sm:p-7 space-y-5"
        >
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5 max-w-xl">
              <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-accent/15 text-blue-300 border border-blue-500/25">
                <i class="bi bi-lightning-charge-fill"></i>
                {{ ctaWidget.badge }}
              </span>
              <h2 class="text-lg sm:text-xl font-bold text-zinc-100">
                {{ ctaWidget.title }}
              </h2>
              <p class="text-xs sm:text-sm text-zinc-400">
                {{ ctaWidget.description }}
              </p>
            </div>

            <Link
              :href="ctaWidget.buttonUrl"
              class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-bold transition-colors flex-shrink-0"
            >
              <span>{{ ctaWidget.buttonLabel }}</span>
              <i class="bi bi-arrow-right"></i>
            </Link>
          </div>

          <!-- Live Matching Upcoming Tournaments -->
          <div
            v-if="ctaWidget.tournaments?.length"
            class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-4 border-t border-line"
          >
            <div
              v-for="t in ctaWidget.tournaments"
              :key="t.id"
              class="bg-canvas border border-line rounded-xl p-3.5 flex flex-col justify-between gap-3"
            >
              <div>
                <div class="flex items-center justify-between gap-2 text-[10px] text-zinc-400 mb-1">
                  <span class="font-semibold text-zinc-300">{{ t.game?.name || 'Esports' }}</span>
                  <span class="uppercase font-mono">{{ t.mode }}</span>
                </div>
                <Link
                  :href="`/tournaments/${t.slug}`"
                  class="text-xs font-bold text-zinc-100 hover:text-accent line-clamp-2"
                >
                  {{ t.name }}
                </Link>
              </div>

              <div class="flex items-center justify-between gap-2 pt-2 border-t border-line text-[11px]">
                <span class="text-zinc-400 tabular-nums">
                  {{ t.registered_teams_count ?? 0 }}/{{ t.max_teams || '∞' }} teams
                </span>
                <Link
                  :href="tournamentCtaHref(t)"
                  class="font-semibold text-accent hover:underline"
                >
                  {{ tournamentCtaLabel(t) }}
                </Link>
              </div>
            </div>
          </div>
        </section>

        <!-- Related Articles -->
        <section v-if="relatedPosts?.length" class="space-y-4 pt-2">
          <div class="flex items-center justify-between">
            <h2 class="text-base sm:text-lg font-bold text-zinc-100">Related Articles</h2>
            <Link href="/blog" class="text-xs font-semibold text-accent hover:underline">
              All Articles →
            </Link>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <Link
              v-for="rel in relatedPosts"
              :key="rel.id"
              :href="`/blog/${rel.slug}`"
              class="group bg-surface border border-line hover:border-zinc-600 rounded-2xl p-4 space-y-2 transition-colors"
            >
              <div class="flex items-center justify-between text-[10px] text-zinc-400">
                <span class="font-semibold text-accent">{{ rel.category?.name || rel.post_type_label }}</span>
                <span><i class="bi bi-eye mr-1"></i>{{ rel.views_count }}</span>
              </div>
              <h3 class="text-sm font-bold text-zinc-100 group-hover:text-accent transition-colors line-clamp-2">
                {{ rel.title }}
              </h3>
              <p class="text-xs text-zinc-400 line-clamp-2">{{ rel.excerpt }}</p>
            </Link>
          </div>
        </section>
      </div>
    </article>
  </PublicLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';

defineProps({
  post: { type: Object, required: true },
  relatedPosts: { type: Array, default: () => [] },
  ctaWidget: { type: Object, default: null },
});

const page = usePage();
const authUser = computed(() => page.props.auth?.user || null);
const isPlayerUser = computed(() => Boolean(authUser.value?.roles?.includes('Player')));

const tournamentCtaHref = (t) => {
  if (t.registration?.is_open && t.registration?.public_register_url) {
    if (isPlayerUser.value) return t.registration.public_register_url;
    if (!authUser.value) return `/portal/login?role=player&redirect=${encodeURIComponent(t.registration.public_register_url)}`;
  }
  return `/tournaments/${t.slug}`;
};

const tournamentCtaLabel = (t) => {
  if (t.registration?.is_open && t.registration?.public_register_url) {
    if (isPlayerUser.value) return 'Join Now →';
    if (!authUser.value) return 'Sign in to Join →';
  }
  return 'View Event →';
};

const formatDate = (iso) => {
  if (!iso) return 'Recently Published';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '';
  return d.toLocaleDateString(undefined, { month: 'long', day: 'numeric', year: 'numeric' });
};
</script>

<style scoped>
.tx-article-prose :deep(h1) {
  font-size: 1.6rem;
  font-weight: 800;
  color: #f4f4f5;
  margin: 1.4rem 0 0.65rem;
}
.tx-article-prose :deep(h2) {
  font-size: 1.3rem;
  font-weight: 700;
  color: #f4f4f5;
  margin: 1.25rem 0 0.55rem;
}
.tx-article-prose :deep(h3) {
  font-size: 1.08rem;
  font-weight: 700;
  color: #e4e4e7;
  margin: 1rem 0 0.45rem;
}
.tx-article-prose :deep(p) {
  color: #d4d4d8;
  font-size: 0.96rem;
  line-height: 1.75;
  margin-bottom: 0.95rem;
}
.tx-article-prose :deep(ul),
.tx-article-prose :deep(ol) {
  color: #d4d4d8;
  padding-left: 1.4rem;
  margin-bottom: 1rem;
}
.tx-article-prose :deep(ul) { list-style-type: disc; }
.tx-article-prose :deep(ol) { list-style-type: decimal; }
.tx-article-prose :deep(li) { margin-bottom: 0.35rem; line-height: 1.65; }
.tx-article-prose :deep(blockquote) {
  border-left: 3px solid #3b82f6;
  padding: 0.65rem 1rem;
  margin: 1rem 0;
  background: rgba(255, 255, 255, 0.03);
  color: #a1a1aa;
  border-radius: 0.5rem;
}
.tx-article-prose :deep(a) {
  color: #60a5fa;
  text-decoration: underline;
}
.tx-article-prose :deep(pre) {
  background: #09090b;
  border: 1px solid #27272a;
  padding: 0.9rem;
  border-radius: 0.75rem;
  overflow-x: auto;
  font-size: 0.85rem;
  margin-bottom: 1rem;
}
.tx-article-prose :deep(code) {
  background: rgba(255, 255, 255, 0.07);
  padding: 0.15rem 0.35rem;
  border-radius: 0.3rem;
  font-size: 0.86em;
}
.tx-article-prose :deep(hr) {
  border-color: #27272a;
  margin: 1.5rem 0;
}
</style>

