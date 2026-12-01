<template>
  <Head :title="pageTitle" />

  <PublicLayout>
    <div class="bg-canvas text-zinc-100 min-h-full">
      <!-- Editorial Hero -->
      <section class="border-b border-line bg-surface/40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
          <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="space-y-3 max-w-2xl">
              <div class="inline-flex items-center gap-2 px-3 py-1 bg-elevated border border-line text-zinc-300 text-[11px] font-semibold uppercase tracking-wider rounded-full">
                <i class="bi bi-newspaper text-accent"></i>
                <span v-if="activeCategory">Category: {{ activeCategory.name }}</span>
                <span v-else-if="activeTag">Tag: #{{ activeTag.name }}</span>
                <span v-else>TournaX Esports Editorial</span>
              </div>

              <h1 class="text-3xl sm:text-4xl font-bold text-zinc-100 tracking-tight">
                <template v-if="activeCategory">
                  {{ activeCategory.name }} <span class="text-accent">News &amp; Guides</span>
                </template>
                <template v-else-if="activeTag">
                  Articles tagged <span class="text-accent">#{{ activeTag.name }}</span>
                </template>
                <template v-else>
                  Esports News, Patch Notes &amp; <span class="text-accent">Scrim Guides</span>
                </template>
              </h1>

              <p class="text-zinc-400 text-sm sm:text-base leading-relaxed">
                {{
                  activeCategory?.description
                    || 'Meta updates, tournament standings breakdowns, landing spot guides, and step-by-step organizer playbooks.'
                }}
              </p>

              <div v-if="activeCategory || activeTag" class="pt-1">
                <Link
                  href="/blog"
                  class="inline-flex items-center gap-1.5 text-xs font-semibold text-accent hover:underline"
                >
                  <i class="bi bi-arrow-left"></i>
                  <span>Back to all articles</span>
                </Link>
              </div>
            </div>

            <!-- B2B Organizer Quick Banner -->
            <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 lg:max-w-sm space-y-2.5">
              <div class="text-[10px] font-bold uppercase tracking-wider text-amber-300">
                For Tournament Hosts
              </div>
              <p class="text-xs text-zinc-300 leading-relaxed">
                Launch custom room brackets, open squad registration links, and live OBS overlays in minutes.
              </p>
              <Link
                href="/portal/register?role=organizer"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-semibold transition-colors"
              >
                <span>Start Hosting Free</span>
                <i class="bi bi-arrow-right"></i>
              </Link>
            </div>
          </div>
        </div>
      </section>

      <!-- Main Body -->
      <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-8">
        <!-- Featured Stories Strip -->
        <div v-if="featuredList.length > 0" class="grid grid-cols-1 lg:grid-cols-2 gap-5">
          <Link
            v-for="item in featuredList"
            :key="`feat-${item.id}`"
            :href="`/blog/${item.slug}`"
            class="group bg-surface border border-line hover:border-accent/50 rounded-2xl overflow-hidden flex flex-col sm:flex-row transition-colors"
          >
            <div class="sm:w-52 h-44 sm:h-auto bg-elevated flex-shrink-0 overflow-hidden relative">
              <img
                v-if="item.cover_image_url"
                :src="item.cover_image_url"
                :alt="item.title"
                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
              />
              <div v-else class="w-full h-full flex items-center justify-center text-zinc-600 text-3xl">
                <i class="bi bi-controller"></i>
              </div>
              <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-md bg-accent text-white text-[10px] font-bold uppercase tracking-wider">
                Featured
              </span>
            </div>

            <div class="p-5 flex flex-col justify-between gap-3 min-w-0 flex-1">
              <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                  <span class="px-2 py-0.5 rounded bg-elevated border border-line text-zinc-300 font-semibold">
                    {{ item.post_type_label }}
                  </span>
                  <span v-if="item.category" class="text-accent font-semibold">
                    {{ item.category.name }}
                  </span>
                  <span v-if="item.game" class="text-zinc-400">
                    &middot; {{ item.game.name }}
                  </span>
                </div>

                <h2 class="text-base sm:text-lg font-bold text-zinc-100 group-hover:text-accent transition-colors line-clamp-2">
                  {{ item.title }}
                </h2>
                <p class="text-xs text-zinc-400 line-clamp-2 leading-relaxed">
                  {{ item.excerpt }}
                </p>
              </div>

              <div class="flex items-center justify-between text-[11px] text-zinc-500 pt-2 border-t border-line">
                <span>{{ formatDate(item.published_at) }} &middot; {{ item.read_time_minutes }} min read</span>
                <span class="inline-flex items-center gap-1 text-zinc-300">
                  <i class="bi bi-eye"></i>
                  {{ formatViews(item.views_count) }}
                </span>
              </div>
            </div>
          </Link>
        </div>

        <!-- Filter Bar -->
        <div class="bg-surface border border-line rounded-2xl p-4 space-y-4">
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <!-- Post Type Filter Pills -->
            <div class="flex flex-wrap items-center gap-1.5">
              <button
                type="button"
                @click="selectType('')"
                :class="[
                  'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                  !localType
                    ? 'bg-accent/15 border-accent text-zinc-100'
                    : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                ]"
              >
                All Formats
              </button>
              <button
                v-for="t in postTypes"
                :key="t.value"
                type="button"
                @click="selectType(t.value)"
                :class="[
                  'px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer',
                  localType === t.value
                    ? 'bg-accent/15 border-accent text-zinc-100'
                    : 'bg-canvas border-line text-zinc-400 hover:text-zinc-200',
                ]"
              >
                {{ t.label }}
              </button>
            </div>

            <!-- Search Input -->
            <form @submit.prevent="applySearch" class="flex items-center gap-2 w-full lg:w-80">
              <div class="relative flex-1">
                <i class="bi bi-search text-zinc-500 text-xs absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input
                  v-model="localSearch"
                  type="text"
                  placeholder="Search guides, meta, games..."
                  class="w-full pl-8 pr-3 py-2 rounded-xl bg-canvas border border-line text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-accent"
                />
              </div>
              <button
                type="submit"
                class="px-3.5 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs font-semibold cursor-pointer"
              >
                Search
              </button>
            </form>
          </div>

          <!-- Crawlable SEO Category Links -->
          <div v-if="categoryList.length > 0" class="flex flex-wrap items-center gap-2 pt-3 border-t border-line">
            <span class="text-[11px] font-semibold text-zinc-500 uppercase tracking-wider mr-1">Topics:</span>
            <Link
              v-for="cat in categoryList"
              :key="cat.id"
              :href="`/blog/category/${cat.slug}`"
              :class="[
                'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium border transition-colors',
                activeCategory?.slug === cat.slug
                  ? 'bg-elevated border-accent text-zinc-100'
                  : 'bg-canvas border-line text-zinc-300 hover:border-zinc-600',
              ]"
            >
              <span>{{ cat.name }}</span>
              <span class="text-[10px] text-zinc-500 tabular-nums">{{ cat.published_posts_count ?? 0 }}</span>
            </Link>
          </div>
        </div>

        <!-- Articles + Sidebar Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
          <div class="lg:col-span-9 space-y-6">
            <div v-if="postList.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
              <Link
                v-for="post in postList"
                :key="post.id"
                :href="`/blog/${post.slug}`"
                class="group bg-surface border border-line hover:border-accent/50 rounded-2xl overflow-hidden flex flex-col justify-between transition-colors"
              >
                <div>
                  <div class="h-44 bg-elevated overflow-hidden relative">
                    <img
                      v-if="post.cover_image_url"
                      :src="post.cover_image_url"
                      :alt="post.title"
                      class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                    />
                    <div v-else class="w-full h-full flex items-center justify-center text-zinc-600 text-3xl">
                      <i class="bi bi-newspaper"></i>
                    </div>
                    <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-md bg-canvas/85 border border-line text-[10px] font-bold uppercase tracking-wider text-zinc-200 backdrop-blur-sm">
                      {{ post.post_type_label }}
                    </span>
                  </div>

                  <div class="p-4 sm:p-5 space-y-2">
                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                      <span v-if="post.category" class="font-semibold text-accent">
                        {{ post.category.name }}
                      </span>
                      <span v-if="post.game" class="px-2 py-0.5 rounded bg-canvas border border-line text-zinc-300">
                        {{ post.game.name }}
                      </span>
                    </div>

                    <h2 class="text-sm sm:text-base font-bold text-zinc-100 group-hover:text-accent transition-colors line-clamp-2">
                      {{ post.title }}
                    </h2>

                    <p class="text-xs text-zinc-400 line-clamp-3 leading-relaxed">
                      {{ post.excerpt }}
                    </p>
                  </div>
                </div>

                <div class="px-4 sm:px-5 py-3 border-t border-line flex items-center justify-between text-[11px] text-zinc-500">
                  <span>{{ formatDate(post.published_at) }}</span>
                  <div class="flex items-center gap-3">
                    <span>{{ post.read_time_minutes }}m read</span>
                    <span class="inline-flex items-center gap-1 text-zinc-300">
                      <i class="bi bi-eye"></i>
                      {{ formatViews(post.views_count) }}
                    </span>
                  </div>
                </div>
              </Link>
            </div>

            <!-- Empty State -->
            <div v-else class="bg-surface border border-line rounded-2xl p-10 text-center space-y-3">
              <i class="bi bi-journal-x text-3xl text-zinc-600 block"></i>
              <h3 class="text-base font-bold text-zinc-100">No articles found</h3>
              <p class="text-xs text-zinc-400">
                Try clearing your search or checking another esports topic.
              </p>
              <Link
                href="/blog"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-accent text-white text-xs font-semibold"
              >
                View All Articles
              </Link>
            </div>

            <!-- Pagination -->
            <nav
              v-if="paginationLinks.length > 3"
              aria-label="Blog Pagination"
              class="flex flex-wrap items-center justify-center gap-1.5 pt-2"
            >
              <template v-for="(link, idx) in paginationLinks" :key="idx">
                <Link
                  v-if="link.url"
                  :href="link.url"
                  preserve-scroll
                  :class="[
                    'px-3 py-2 rounded-xl text-xs font-semibold border transition-colors',
                    link.active
                      ? 'bg-accent border-accent text-white'
                      : 'bg-surface border-line text-zinc-300 hover:bg-elevated',
                  ]"
                  v-html="link.label"
                />
                <span
                  v-else
                  class="px-3 py-2 rounded-xl text-xs font-semibold border border-line bg-surface/40 text-zinc-600"
                  v-html="link.label"
                />
              </template>
            </nav>
          </div>

          <!-- Editorial Sidebar -->
          <aside class="lg:col-span-3 space-y-5">
            <!-- Tags Cloud -->
            <div v-if="tagList.length > 0" class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3">
              <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-300">
                Trending Tags
              </h3>
              <div class="flex flex-wrap gap-1.5">
                <Link
                  v-for="t in tagList"
                  :key="t.id"
                  :href="`/blog/tag/${t.slug}`"
                  :class="[
                    'inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-medium border transition-colors',
                    activeTag?.slug === t.slug
                      ? 'bg-accent/15 border-accent text-zinc-100'
                      : 'bg-canvas border-line text-zinc-300 hover:border-zinc-600',
                  ]"
                >
                  <span>#{{ t.name }}</span>
                </Link>
              </div>
            </div>

            <!-- Join Tournaments Widget -->
            <div class="bg-surface border border-line rounded-2xl p-4 sm:p-5 space-y-3">
              <h3 class="text-xs font-bold uppercase tracking-wider text-emerald-400">
                Ready to Compete?
              </h3>
              <p class="text-xs text-zinc-400 leading-relaxed">
                Explore open registration lobbies and live championship leaderboards on TournaX.
              </p>
              <Link
                href="/tournaments"
                class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-elevated hover:bg-line/70 border border-line text-zinc-100 text-xs font-semibold transition-colors"
              >
                <i class="bi bi-trophy"></i>
                <span>Browse Tournaments</span>
              </Link>
            </div>
          </aside>
        </div>
      </section>
    </div>
  </PublicLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';

const props = defineProps({
  posts: { type: Object, default: () => ({ data: [] }) },
  featuredPosts: { type: Object, default: () => ({ data: [] }) },
  categories: { type: Object, default: () => ({ data: [] }) },
  tags: { type: Object, default: () => ({ data: [] }) },
  activeCategory: { type: Object, default: null },
  activeTag: { type: Object, default: null },
  postTypes: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({ search: '', category: '', tag: '', type: '' }) },
});

const localSearch = ref(props.filters?.search || '');
const localType = ref(props.filters?.type || '');

watch(
  () => props.filters,
  (next) => {
    localSearch.value = next?.search || '';
    localType.value = next?.type || '';
  },
);

const postList = computed(() => props.posts?.data || []);
const featuredList = computed(() => props.featuredPosts?.data || []);
const categoryList = computed(() => props.categories?.data || []);
const tagList = computed(() => props.tags?.data || []);
const paginationLinks = computed(() => props.posts?.meta?.links || props.posts?.links || []);

const pageTitle = computed(() => {
  if (props.activeCategory?.name) return `${props.activeCategory.name} — TournaX Blog`;
  if (props.activeTag?.name) return `#${props.activeTag.name} — TournaX Blog`;
  return 'Esports News, Patch Notes & Scrim Guides — TournaX';
});

const navigateWithFilters = () => {
  let target = '/blog';
  if (props.activeCategory?.slug) target = `/blog/category/${props.activeCategory.slug}`;
  else if (props.activeTag?.slug) target = `/blog/tag/${props.activeTag.slug}`;

  const query = {};
  if (localSearch.value.trim()) query.search = localSearch.value.trim();
  if (localType.value) query.type = localType.value;

  router.get(target, query, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

const selectType = (type) => {
  localType.value = type;
  navigateWithFilters();
};

const applySearch = () => {
  navigateWithFilters();
};

const formatDate = (iso) => {
  if (!iso) return 'Draft';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '';
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
};

const formatViews = (count) => {
  const n = Number(count || 0);
  if (n >= 1000) return `${(n / 1000).toFixed(1)}k`;
  return String(n);
};
</script>

