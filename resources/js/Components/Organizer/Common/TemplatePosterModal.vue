<template>
  <Teleport to="body">
    <div
      v-if="show"
      class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/80 backdrop-blur-sm"
      role="dialog"
      aria-modal="true"
      :aria-label="categoryType === 'slot_list' ? 'Slot List Poster Generator' : 'Leaderboard Poster Generator'"
      @click.self="emit('close')"
    >
      <div class="tx-panel sm:border tx-divider rounded-none sm:rounded-2xl w-full sm:max-w-6xl h-[100dvh] sm:h-auto sm:max-h-[92vh] flex flex-col overflow-hidden shadow-2xl">
        <!-- Header -->
        <div class="px-3.5 sm:px-6 py-2.5 sm:py-3.5 pt-[max(0.625rem,env(safe-area-inset-top))] border-b tx-divider flex items-center justify-between gap-2 shrink-0">
          <div class="min-w-0">
            <h3 class="text-sm sm:text-base font-display font-bold tx-ink flex items-center gap-2 truncate">
              <i class="bi bi-image text-gold-light shrink-0"></i>
              <span class="truncate">{{ categoryType === 'slot_list' ? 'Slot List Poster' : 'Leaderboard Poster' }}</span>
            </h3>
            <p class="hidden sm:block text-[11px] tx-muted truncate">
              Render live {{ categoryType === 'slot_list' ? 'lineup slots' : 'standings' }} onto your saved templates and download a full-resolution PNG.
            </p>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <span v-if="selectedTemplate" class="hidden sm:inline-flex px-2 py-1 rounded-lg tx-well text-[10px] font-mono tx-subtle">
              {{ selectedTemplate.width }}×{{ selectedTemplate.height }}
            </span>
            <button
              type="button"
              @click="emit('close')"
              class="w-9 h-9 rounded-xl tx-well sm:bg-transparent flex items-center justify-center tx-muted hover:tx-ink hover:tx-elevated cursor-pointer shrink-0"
              aria-label="Close poster generator"
            >
              <i class="bi bi-x-lg text-sm"></i>
            </button>
          </div>
        </div>

        <!-- Body: Preview on top (mobile) / right (desktop) -->
        <div class="flex-1 flex flex-col lg:grid lg:grid-cols-12 min-h-0 overflow-hidden">
          <!-- Preview Column -->
          <div class="order-1 lg:order-2 lg:col-span-7 xl:col-span-8 bg-[#090910] border-b lg:border-b-0 tx-divider flex flex-col items-center justify-center px-3 py-2.5 sm:p-5 lg:p-6 shrink-0 lg:shrink lg:min-h-0 h-[36dvh] sm:h-[40dvh] lg:h-auto relative">
            <div v-if="rendering" class="absolute top-2.5 right-2.5 px-2.5 py-1 rounded-full bg-black/75 border border-white/15 text-[10px] text-white/90 flex items-center gap-1.5 z-10">
              <span class="w-2.5 h-2.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <span>Updating…</span>
            </div>

            <div v-if="loading" class="text-center tx-muted space-y-2 text-xs">
              <span class="inline-block w-6 h-6 border-2 border-gold/30 border-t-gold rounded-full animate-spin"></span>
              <p>Loading templates…</p>
            </div>

            <div
              v-else-if="selectedTemplate"
              class="w-full flex-1 min-h-0 flex items-center justify-center"
            >
              <canvas
                ref="canvasRef"
                class="rounded-lg sm:rounded-xl shadow-2xl border border-white/10 bg-[#0c0c14]"
                style="width: auto; height: auto; max-width: 100%; max-height: 100%; display: block;"
              ></canvas>
            </div>

            <div v-else class="text-xs tx-muted text-center px-4">
              Select a template to preview your poster.
            </div>

            <!-- Compact quick page switcher directly beneath preview when paginated -->
            <div
              v-if="selectedTemplate && totalPages > 1"
              class="w-full flex items-center justify-center gap-1.5 pt-2 overflow-x-auto no-scrollbar shrink-0"
            >
              <button
                type="button"
                @click="currentPage = Math.max(1, currentPage - 1)"
                :disabled="currentPage <= 1"
                class="px-2 py-1 rounded-lg bg-white/10 text-white disabled:opacity-30 text-[11px] font-bold cursor-pointer shrink-0"
                aria-label="Previous page"
              >
                <i class="bi bi-chevron-left"></i>
              </button>
              <button
                v-for="p in totalPages"
                :key="`quick-pg-${p}`"
                type="button"
                @click="currentPage = p"
                :class="[
                  'px-2.5 py-1 rounded-lg text-[11px] font-bold border cursor-pointer transition-colors whitespace-nowrap shrink-0',
                  currentPage === p
                    ? 'tx-gold-btn-flat border-gold/60'
                    : 'bg-white/5 border-white/15 text-white/75 hover:text-white'
                ]"
              >
                P{{ p }}
              </button>
              <button
                type="button"
                @click="currentPage = Math.min(totalPages, currentPage + 1)"
                :disabled="currentPage >= totalPages"
                class="px-2 py-1 rounded-lg bg-white/10 text-white disabled:opacity-30 text-[11px] font-bold cursor-pointer shrink-0"
                aria-label="Next page"
              >
                <i class="bi bi-chevron-right"></i>
              </button>
              <span class="hidden sm:inline text-[10px] font-mono text-white/60 pl-1 shrink-0">{{ pageRangeLabel }}</span>
            </div>
          </div>

          <!-- Controls Column -->
          <div class="order-2 lg:order-1 lg:col-span-5 xl:col-span-4 lg:border-r tx-divider flex-1 min-h-0 flex flex-col overflow-hidden">
            <!-- Mobile Segmented Control Tabs (hidden on desktop) -->
            <div v-if="!loading && !loadError && templates.length > 0" class="lg:hidden px-3 py-2 border-b tx-divider tx-well shrink-0">
              <div class="grid grid-cols-3 gap-1">
                <button
                  v-for="tab in mobileTabs"
                  :key="tab.id"
                  type="button"
                  @click="mobileTab = tab.id"
                  :class="[
                    'py-2 px-2 rounded-lg text-[11px] font-bold flex items-center justify-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap',
                    mobileTab === tab.id
                      ? 'tx-gold-btn-flat shadow-sm'
                      : 'tx-muted hover:tx-ink'
                  ]"
                >
                  <i :class="['bi', tab.icon]"></i>
                  <span>{{ tab.label }}</span>
                </button>
              </div>
            </div>

            <!-- Scrollable Controls Body -->
            <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-3.5 sm:p-5 space-y-4 text-xs">
              <div v-if="loading" class="py-8 text-center tx-muted space-y-2 lg:block hidden">
                <span class="inline-block w-5 h-5 border-2 border-gold/30 border-t-gold rounded-full animate-spin"></span>
                <p>Loading templates…</p>
              </div>

              <div v-else-if="loadError" class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 space-y-2.5">
                <p class="font-semibold">{{ loadError }}</p>
                <button
                  type="button"
                  @click="fetchTemplates(true)"
                  class="px-4 py-2 rounded-xl tx-elevated border tx-divider tx-ink text-xs font-semibold cursor-pointer"
                >
                  Retry
                </button>
              </div>

              <div v-else-if="templates.length === 0" class="p-5 rounded-xl tx-well text-center tx-muted">
                No active {{ categoryType === 'slot_list' ? 'slot list' : 'leaderboard' }} templates found.
              </div>

              <template v-else>
                <!-- Template Picker -->
                <div :class="['space-y-2', mobileTab !== 'template' ? 'hidden lg:block' : 'block']">
                  <div class="flex items-center justify-between">
                    <label class="block text-[10px] font-bold uppercase tracking-wider tx-muted">
                      Template ({{ templates.length }})
                    </label>
                    <span class="text-[10px] font-mono tx-subtle">{{ pageRows.length }} / {{ totalRows }} squads</span>
                  </div>
                  <div class="space-y-2 lg:max-h-44 lg:overflow-y-auto lg:pr-1">
                    <button
                      v-for="tpl in templates"
                      :key="tpl.id"
                      type="button"
                      @click="selectTemplate(tpl)"
                      :class="[
                        'w-full text-left p-2.5 rounded-xl border transition-all cursor-pointer flex items-center gap-2.5',
                        selectedTemplate?.id === tpl.id
                          ? 'bg-gold/12 border-gold/60'
                          : 'tx-well tx-divider hover:border-zinc-600'
                      ]"
                    >
                      <div
                        class="w-11 h-11 rounded-lg border tx-divider overflow-hidden shrink-0 flex items-center justify-center"
                        :style="{ backgroundColor: templateBaseColor(tpl) }"
                      >
                        <img
                          v-if="getTemplateDefaultBackgroundUrl(tpl)"
                          :src="getTemplateDefaultBackgroundUrl(tpl)"
                          :alt="tpl.name"
                          class="w-full h-full object-cover"
                          loading="lazy"
                          decoding="async"
                        />
                        <i v-else class="bi bi-layers text-white/60 text-sm"></i>
                      </div>
                      <div class="min-w-0 flex-1">
                        <div class="text-xs font-bold tx-ink leading-snug line-clamp-2">{{ tpl.name }}</div>
                        <div class="text-[10px] tx-subtle font-mono mt-0.5">
                          {{ tpl.width }}×{{ tpl.height }} · {{ detectRowCapacity(tpl.json_data, categoryType) }} rows
                          <template v-if="!getTemplateDefaultBackgroundUrl(tpl)"> · Solid BG</template>
                        </div>
                      </div>
                      <i
                        v-if="selectedTemplate?.id === tpl.id"
                        class="bi bi-check-circle-fill text-gold-light text-base shrink-0"
                      ></i>
                      <i
                        v-else
                        class="bi bi-circle tx-subtle text-sm shrink-0"
                      ></i>
                    </button>
                  </div>
                </div>

                <!-- Header Text Overrides -->
                <div :class="['space-y-3 lg:pt-3 lg:border-t tx-divider', mobileTab !== 'text' ? 'hidden lg:block' : 'block']">
                  <div class="text-[10px] font-bold uppercase tracking-wider tx-muted">Poster Text</div>
                  <div class="space-y-1">
                    <label class="block text-[11px] font-medium tx-subtle">Organizer Name</label>
                    <input
                      v-model="organizerName"
                      type="text"
                      maxlength="60"
                      placeholder="Organizer name"
                      class="w-full tx-well rounded-xl px-3.5 py-2.5 text-sm sm:text-xs tx-ink focus:outline-none focus:border-gold"
                    />
                  </div>
                  <div class="space-y-1">
                    <label class="block text-[11px] font-medium tx-subtle">Event / Series Name</label>
                    <input
                      v-model="tournamentName"
                      type="text"
                      maxlength="80"
                      placeholder="Event name"
                      class="w-full tx-well rounded-xl px-3.5 py-2.5 text-sm sm:text-xs tx-ink focus:outline-none focus:border-gold"
                    />
                  </div>
                  <div class="space-y-1">
                    <label class="block text-[11px] font-medium tx-subtle">Group / Scope Tag</label>
                    <input
                      v-model="groupName"
                      type="text"
                      maxlength="60"
                      placeholder="e.g. Overall Standings / Group A"
                      class="w-full tx-well rounded-xl px-3.5 py-2.5 text-sm sm:text-xs tx-ink focus:outline-none focus:border-gold"
                    />
                  </div>
                </div>

                <!-- Background Picker -->
                <div
                  v-if="backgrounds.length > 0"
                  :class="['space-y-2.5 lg:pt-3 lg:border-t tx-divider', mobileTab !== 'bg' ? 'hidden lg:block' : 'block']"
                >
                  <div class="flex items-center justify-between">
                    <label class="text-[10px] font-bold uppercase tracking-wider tx-muted">Background</label>
                    <button
                      v-if="backgroundOverride"
                      type="button"
                      @click="backgroundOverride = ''"
                      class="text-[11px] font-semibold text-gold-light hover:underline cursor-pointer"
                    >
                      Reset default
                    </button>
                  </div>
                  <select
                    v-model="backgroundOverride"
                    class="w-full tx-well rounded-xl px-3.5 py-2.5 text-sm sm:text-xs tx-ink focus:outline-none focus:border-gold"
                  >
                    <option value="">Template Default</option>
                    <option v-for="bg in backgrounds" :key="bg.url" :value="bg.url">
                      {{ bg.name }}
                    </option>
                  </select>
                  <div class="grid grid-cols-4 sm:grid-cols-6 lg:grid-cols-5 gap-2 pt-0.5 lg:max-h-32 lg:overflow-y-auto lg:pr-1">
                    <button
                      type="button"
                      @click="backgroundOverride = ''"
                      :class="[
                        'h-12 lg:h-10 rounded-xl lg:rounded-lg border text-[9px] font-bold flex items-center justify-center overflow-hidden relative cursor-pointer tx-well',
                        !backgroundOverride ? 'border-gold ring-2 ring-gold/60 tx-ink' : 'tx-divider tx-subtle'
                      ]"
                      :title="selectedDefaultBgUrl ? 'Template Default Image' : 'Template Default Solid Color'"
                    >
                      <img
                        v-if="selectedDefaultBgUrl"
                        :src="selectedDefaultBgUrl"
                        alt="Template Default"
                        class="w-full h-full object-cover"
                        decoding="async"
                      />
                      <span
                        :class="[
                          selectedDefaultBgUrl
                            ? 'absolute inset-x-0 bottom-0 bg-black/70 text-[8px] text-white text-center leading-tight py-0.5'
                            : 'text-[9px]'
                        ]"
                      >
                        {{ selectedDefaultBgUrl ? 'DEFAULT' : 'SOLID' }}
                      </span>
                    </button>
                    <button
                      v-for="bg in backgrounds"
                      :key="`thumb-${bg.url}`"
                      type="button"
                      @click="backgroundOverride = bg.url"
                      :class="[
                        'h-12 lg:h-10 rounded-xl lg:rounded-lg border overflow-hidden cursor-pointer',
                        backgroundOverride === bg.url ? 'border-gold ring-2 ring-gold/60' : 'tx-divider opacity-85 hover:opacity-100'
                      ]"
                      :title="bg.name"
                    >
                      <img :src="bg.url" :alt="bg.name" class="w-full h-full object-cover" loading="lazy" decoding="async" />
                    </button>
                  </div>
                </div>

                <!-- Desktop Info Footer inside sidebar -->
                <div class="hidden lg:flex p-3 rounded-xl tx-well items-center justify-between text-[11px]">
                  <span class="tx-muted">Showing {{ pageRows.length }} / {{ totalRows }} squad(s)</span>
                  <span class="font-mono tx-subtle">PNG {{ selectedTemplate?.width }}×{{ selectedTemplate?.height }}</span>
                </div>
              </template>
            </div>
          </div>
        </div>

        <!-- Sticky Footer -->
        <div class="px-3.5 sm:px-6 py-2.5 sm:py-3.5 pb-[max(0.75rem,env(safe-area-inset-bottom))] border-t tx-divider tx-panel flex flex-col sm:flex-row sm:items-center justify-between gap-2 shrink-0">
          <p v-if="exportError" class="text-[11px] text-rose-400 font-semibold text-center sm:text-left">{{ exportError }}</p>
          <span v-else class="hidden sm:inline text-[11px] tx-muted">
            Full-resolution export ({{ selectedTemplate?.width || 1080 }}×{{ selectedTemplate?.height || 1080 }} PNG)
            <template v-if="totalPages > 1"> · Page {{ currentPage }} of {{ totalPages }} ({{ pageRangeLabel }})</template>
          </span>

          <div class="grid grid-cols-3 sm:flex items-center gap-2 w-full sm:w-auto">
            <button
              type="button"
              @click="emit('close')"
              class="col-span-1 py-2.5 sm:py-2 px-3 sm:px-4 rounded-xl tx-elevated border tx-divider tx-muted hover:tx-ink text-xs font-semibold cursor-pointer"
            >
              Close
            </button>
            <button
              type="button"
              @click="handleDownload"
              :disabled="!selectedTemplate || loading || rendering || downloading"
              class="col-span-2 py-2.5 sm:py-2 px-4 sm:px-5 rounded-xl tx-gold-btn-flat disabled:opacity-50 text-xs font-bold cursor-pointer flex items-center justify-center gap-1.5"
            >
              <span v-if="downloading" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              <i v-else class="bi bi-download"></i>
              <span>{{ downloading ? 'Exporting…' : (totalPages > 1 ? `Download Page ${currentPage}` : 'Download PNG') }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import axios from 'axios';
import { usePage } from '@inertiajs/vue3';
import {
  argbToCssColor,
  detectRowCapacity,
  downloadCanvasAsPng,
  extractTemplateDefaults,
  getTemplateDefaultBackgroundUrl,
  renderTemplateToCanvas,
} from '@/Utils/templateCanvasRenderer';

// Module-level cache keyed by category so reopening the modal feels instant.
const templateCache = new Map();

const props = defineProps({
  show: { type: Boolean, default: false },
  endpoint: { type: String, default: '/organizer/templates' },
  categoryType: {
    type: String,
    default: 'leaderboard',
    validator: (v) => ['leaderboard', 'slot_list'].includes(v),
  },
  rows: { type: Array, default: () => [] },
  defaultOrganizerName: { type: String, default: '' },
  defaultTournamentName: { type: String, default: '' },
  defaultGroupName: { type: String, default: '' },
  filenamePrefix: { type: String, default: 'tournax-poster' },
});

const emit = defineEmits(['close']);
const page = usePage();

const mobileTab = ref('template');
const mobileTabs = computed(() => {
  const list = [
    { id: 'template', label: 'Template', icon: 'bi-layout-wtf' },
    { id: 'text', label: 'Text', icon: 'bi-fonts' },
  ];
  if (backgrounds.value.length > 0) {
    list.push({ id: 'bg', label: 'Background', icon: 'bi-image' });
  }
  return list;
});

const loading = ref(false);
const rendering = ref(false);
const downloading = ref(false);
const loadError = ref('');
const exportError = ref('');

const templates = ref([]);
const backgrounds = ref([]);
const selectedTemplate = ref(null);
const canvasRef = ref(null);

const selectedDefaultBgUrl = computed(() => getTemplateDefaultBackgroundUrl(selectedTemplate.value));

function templateBaseColor(tpl) {
  return argbToCssColor(tpl?.json_data?.canvasSpec?.backgroundColorHex, '#14141f');
}

const organizerName = ref('');
const tournamentName = ref('');
const groupName = ref('');
const backgroundOverride = ref('');
const currentPage = ref(1);

const totalRows = computed(() => (Array.isArray(props.rows) ? props.rows.length : 0));

const rowCapacity = computed(() => {
  if (!selectedTemplate.value) return 0;
  return detectRowCapacity(selectedTemplate.value.json_data, props.categoryType);
});

const totalPages = computed(() => {
  if (!rowCapacity.value || totalRows.value === 0) return 1;
  return Math.max(1, Math.ceil(totalRows.value / rowCapacity.value));
});

const pageStartIndex = computed(() => (currentPage.value - 1) * (rowCapacity.value || totalRows.value || 1));

const pageRows = computed(() => {
  if (!rowCapacity.value) return props.rows || [];
  return (props.rows || []).slice(pageStartIndex.value, pageStartIndex.value + rowCapacity.value);
});

const pageRangeLabel = computed(() => {
  if (totalRows.value === 0) return '0–0';
  const start = pageStartIndex.value + 1;
  const end = Math.min(totalRows.value, pageStartIndex.value + pageRows.value.length);
  return `#${start}–#${end}`;
});

function setBodyScrollLock(locked) {
  if (typeof document === 'undefined') return;
  document.body.style.overflow = locked ? 'hidden' : '';
}

function onKeyDown(event) {
  if (event.key === 'Escape' && props.show) {
    emit('close');
  }
}

function resolveInitialHeaders(tpl) {
  const tplDefaults = extractTemplateDefaults(tpl?.json_data);
  const authOrg = page.props?.auth?.user?.organization_name || '';
  organizerName.value = (props.defaultOrganizerName || authOrg || tplDefaults.organizerName || 'TOURNAX').toUpperCase();
  tournamentName.value = (props.defaultTournamentName || tplDefaults.tournamentName || 'EVENT NAME').toUpperCase();
  groupName.value = (props.defaultGroupName || tplDefaults.groupName || '').toUpperCase();
}

function selectTemplate(tpl) {
  selectedTemplate.value = tpl;
  currentPage.value = 1;
  backgroundOverride.value = '';
  exportError.value = '';
  scheduleRender();
}

async function fetchTemplates(force = false) {
  const key = `${props.endpoint}:${props.categoryType}`;
  loadError.value = '';

  if (!force && templateCache.has(key)) {
    const cached = templateCache.get(key);
    templates.value = cached.templates;
    backgrounds.value = cached.backgrounds;
    if (!selectedTemplate.value && cached.templates.length > 0) {
      selectedTemplate.value = cached.templates[0];
      resolveInitialHeaders(selectedTemplate.value);
    }
    await nextTick();
    scheduleRender();
    return;
  }

  loading.value = true;
  try {
    const res = await axios.get(props.endpoint, {
      params: { category_type: props.categoryType },
    });
    const list = Array.isArray(res.data?.data) ? res.data.data : [];
    const bgs = Array.isArray(res.data?.backgrounds) ? res.data.backgrounds : [];
    templateCache.set(key, { templates: list, backgrounds: bgs });
    templates.value = list;
    backgrounds.value = bgs;
    selectedTemplate.value = list[0] || null;
    if (selectedTemplate.value) {
      resolveInitialHeaders(selectedTemplate.value);
    }
  } catch (err) {
    loadError.value = err?.response?.data?.message || 'Could not load templates. Please try again.';
  } finally {
    loading.value = false;
    await nextTick();
    scheduleRender();
  }
}

let renderTimer = null;
let activeRenderSeq = 0;

function scheduleRender() {
  if (!props.show || !selectedTemplate.value) return;
  if (renderTimer) clearTimeout(renderTimer);
  renderTimer = setTimeout(() => {
    void doRender();
  }, 40);
}

async function doRender() {
  if (!canvasRef.value || !selectedTemplate.value) return;
  const seq = ++activeRenderSeq;
  rendering.value = true;
  exportError.value = '';
  try {
    const result = await renderTemplateToCanvas(
      canvasRef.value,
      selectedTemplate.value,
      {
        organizerName: organizerName.value,
        tournamentName: tournamentName.value,
        groupName: groupName.value,
        rows: pageRows.value,
      },
      {
        categoryType: props.categoryType,
        organizerName: organizerName.value,
        tournamentName: tournamentName.value,
        groupName: groupName.value,
        backgroundOverride: backgroundOverride.value || null,
        rowOffset: pageStartIndex.value,
        blankEmptyRows: true,
        shouldCancel: () => seq !== activeRenderSeq,
      },
    );
    if (seq !== activeRenderSeq || result?.skipped) return;
    if (result?.missingAssets?.length > 0) {
      exportError.value = 'Default background image could not be loaded — you can pick another background.';
    }
  } catch {
    if (seq === activeRenderSeq) {
      exportError.value = 'Failed to render preview canvas.';
    }
  } finally {
    if (seq === activeRenderSeq) {
      rendering.value = false;
    }
  }
}

function buildDownloadFilename() {
  const safePrefix = String(props.filenamePrefix || 'tournax-poster')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');
  const pageSuffix = totalPages.value > 1 ? `-page-${currentPage.value}` : '';
  return `${safePrefix || 'tournax-poster'}${pageSuffix}.png`;
}

async function handleDownload() {
  if (!canvasRef.value || !selectedTemplate.value) return;
  downloading.value = true;
  exportError.value = '';
  try {
    await doRender();
    await downloadCanvasAsPng(canvasRef.value, buildDownloadFilename());
  } catch (err) {
    exportError.value = err?.message || 'Unable to export PNG image.';
  } finally {
    downloading.value = false;
  }
}

watch(
  () => props.show,
  async (isOpen) => {
    setBodyScrollLock(isOpen);
    if (isOpen) {
      window.addEventListener('keydown', onKeyDown);
      mobileTab.value = 'template';
      currentPage.value = 1;
      exportError.value = '';
      if (selectedTemplate.value) {
        resolveInitialHeaders(selectedTemplate.value);
      }
      await fetchTemplates(false);
    } else {
      window.removeEventListener('keydown', onKeyDown);
    }
  },
);

watch(
  [organizerName, tournamentName, groupName, backgroundOverride, currentPage, () => props.rows],
  () => {
    if (props.show) {
      scheduleRender();
    }
  },
  { deep: true },
);

watch(totalPages, (pages) => {
  if (currentPage.value > pages) {
    currentPage.value = pages;
  }
});

onBeforeUnmount(() => {
  if (renderTimer) clearTimeout(renderTimer);
  setBodyScrollLock(false);
  if (typeof window !== 'undefined') {
    window.removeEventListener('keydown', onKeyDown);
  }
});
</script>
