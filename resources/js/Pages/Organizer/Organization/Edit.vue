<template>
  <Head title="Organisation Info - TournaX" />

  <OrganizerLayout>
    <template #title>Organisation Info</template>

    <div class="w-full max-w-5xl mx-auto min-w-0 space-y-5 sm:space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <div class="min-w-0">
          <h2 class="text-lg sm:text-xl font-bold text-zinc-100">Organisation Information</h2>
          <p class="text-xs sm:text-sm text-zinc-400 mt-1 leading-relaxed">
            Add your official organisation name, logo, contact email, description, and up to 4 links for players and partners.
          </p>
        </div>

        <Link
          href="/organizer/dashboard"
          class="inline-flex items-center justify-center sm:justify-start gap-2 w-full sm:w-auto px-3.5 py-2.5 sm:py-2 bg-surface hover:bg-elevated border border-line text-zinc-300 text-xs font-medium rounded-xl transition-colors flex-shrink-0"
        >
          <i class="bi bi-arrow-left"></i>
          <span>Back to Dashboard</span>
        </Link>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">
        <form
          @submit.prevent="submit"
          class="lg:col-span-2 min-w-0 bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-5 sm:space-y-6"
        >
          <!-- Logo Upload -->
          <div class="min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
              <label for="organization_logo" class="block text-xs font-medium text-zinc-300">
                Organisation Logo
              </label>
              <span class="text-[11px] text-zinc-500 flex-shrink-0">
                PNG, JPG, WebP · Max {{ maxLogoKb }} KB
              </span>
            </div>

            <div class="p-3.5 sm:p-4 rounded-xl bg-canvas border border-line flex flex-col sm:flex-row sm:items-center gap-4">
              <div class="w-16 h-16 rounded-xl bg-elevated border border-line flex items-center justify-center overflow-hidden flex-shrink-0 self-start sm:self-center">
                <img
                  v-if="effectiveLogoUrl"
                  :src="effectiveLogoUrl"
                  alt="Organisation logo preview"
                  class="w-full h-full object-cover"
                />
                <span v-else class="text-base font-bold text-zinc-400 uppercase">
                  {{ previewInitials }}
                </span>
              </div>

              <div class="flex-1 min-w-0 space-y-2.5">
                <div class="flex flex-wrap items-center gap-2">
                  <label
                    for="organization_logo"
                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-elevated hover:bg-elevated/80 border border-line text-zinc-200 text-xs font-medium rounded-xl transition-colors cursor-pointer"
                  >
                    <i class="bi bi-upload"></i>
                    <span>{{ effectiveLogoUrl ? 'Change Logo' : 'Upload Logo' }}</span>
                  </label>

                  <button
                    v-if="effectiveLogoUrl"
                    type="button"
                    @click="clearLogo"
                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-surface hover:bg-elevated border border-line text-zinc-400 hover:text-red-400 text-xs font-medium rounded-xl transition-colors cursor-pointer"
                  >
                    <i class="bi bi-trash"></i>
                    <span>Remove</span>
                  </button>
                </div>

                <input
                  id="organization_logo"
                  ref="logoInputRef"
                  type="file"
                  accept="image/png,image/jpeg,image/webp"
                  class="sr-only"
                  @change="handleLogoChange"
                />

                <p class="text-[11px] text-zinc-500 leading-relaxed truncate">
                  {{ selectedFileInfo || `Square image recommended. Maximum file size ${maxLogoKb} KB.` }}
                </p>
              </div>
            </div>

            <p v-if="logoClientError" class="text-xs text-red-400 mt-1.5 break-words">
              {{ logoClientError }}
            </p>
            <p v-else-if="form.errors.logo" class="text-xs text-red-400 mt-1.5 break-words">
              {{ form.errors.logo }}
            </p>
          </div>

          <!-- Organisation Name & Contact Email -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                <label for="organization_name" class="block text-xs font-medium text-zinc-300">
                  Organisation Name <span class="text-red-400">*</span>
                </label>
                <span class="text-[11px] text-zinc-500 tabular-nums flex-shrink-0">
                  {{ organizationNameLength }} / 150
                </span>
              </div>

              <input
                id="organization_name"
                v-model="form.organization_name"
                type="text"
                maxlength="150"
                required
                placeholder="e.g. TournaX Esports Federation"
                class="w-full min-w-0 px-3.5 py-2.5 bg-canvas border border-line rounded-xl text-base sm:text-sm text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-accent transition-colors"
              />

              <p v-if="form.errors.organization_name" class="text-xs text-red-400 mt-1.5 break-words">
                {{ form.errors.organization_name }}
              </p>
            </div>

            <div class="min-w-0">
              <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                <label for="contact_email" class="block text-xs font-medium text-zinc-300">
                  Contact Email
                </label>
                <span class="text-[11px] text-zinc-500 flex-shrink-0">
                  Public support / inquiries
                </span>
              </div>

              <input
                id="contact_email"
                v-model="form.contact_email"
                type="email"
                :maxlength="maxContactEmailLength"
                placeholder="e.g. contact@tournax.gg"
                class="w-full min-w-0 px-3.5 py-2.5 bg-canvas border border-line rounded-xl text-base sm:text-sm text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-accent transition-colors"
              />

              <p v-if="form.errors.contact_email" class="text-xs text-red-400 mt-1.5 break-words">
                {{ form.errors.contact_email }}
              </p>
            </div>
          </div>

          <!-- Organisation Description -->
          <div class="min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
              <label class="block text-xs font-medium text-zinc-300">
                Organisation Description
              </label>
              <span
                :class="[
                  'text-[11px] font-medium tabular-nums flex-shrink-0',
                  isOverLimit
                    ? 'text-red-400'
                    : isNearLimit
                      ? 'text-amber-400'
                      : 'text-zinc-400',
                ]"
              >
                {{ formattedLength }} / {{ formattedMaxLength }} chars
              </span>
            </div>

            <RichTextEditor
              ref="descriptionEditorRef"
              v-model="form.organization_description"
              :has-error="Boolean(form.errors.organization_description) || isOverLimit"
              placeholder="Write about your esports organisation, past events, mission, tournament rules overview, partners, and community highlights (up to 10,000 characters)..."
              @update:text-length="editorTextLength = $event"
            />

            <div class="mt-2 space-y-2">
              <div class="w-full h-1.5 bg-elevated rounded-full overflow-hidden">
                <div
                  class="h-full transition-all duration-200 rounded-full"
                  :class="isOverLimit ? 'bg-red-500' : isNearLimit ? 'bg-amber-400' : 'bg-accent'"
                  :style="{ width: `${progressPercent}%` }"
                ></div>
              </div>

              <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                <span class="text-zinc-500">
                  {{ remainingCharacters >= 0
                    ? `${remainingCharacters.toLocaleString()} characters remaining`
                    : `${Math.abs(remainingCharacters).toLocaleString()} characters over limit` }}
                </span>

                <button
                  v-if="descriptionLength > 0"
                  type="button"
                  @click="clearDescription"
                  class="text-zinc-400 hover:text-zinc-200 transition-colors cursor-pointer"
                >
                  Clear description
                </button>
              </div>
            </div>

            <p v-if="form.errors.organization_description" class="text-xs text-red-400 mt-1.5 break-words">
              {{ form.errors.organization_description }}
            </p>
          </div>

          <!-- Organisation Links -->
          <div class="pt-4 border-t border-line space-y-4 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
              <div class="min-w-0">
                <h3 class="text-xs font-semibold text-zinc-200 uppercase tracking-wider">
                  Organisation Links
                </h3>
                <p class="text-xs text-zinc-500 mt-0.5 leading-relaxed">
                  Add up to {{ maxLinks }} links (title max {{ maxLinkTitleLength }} chars, URL max {{ maxLinkUrlLength }} chars).
                </p>
              </div>

              <button
                type="button"
                @click="addLink"
                :disabled="form.links.length >= maxLinks"
                class="inline-flex items-center justify-center gap-1.5 w-full sm:w-auto px-3.5 py-2 sm:py-1.5 bg-elevated hover:bg-elevated/80 disabled:opacity-40 disabled:cursor-not-allowed border border-line text-zinc-200 text-xs font-medium rounded-xl transition-colors cursor-pointer flex-shrink-0"
              >
                <i class="bi bi-plus-lg"></i>
                <span>Add Link ({{ form.links.length }}/{{ maxLinks }})</span>
              </button>
            </div>

            <p v-if="form.errors.links" class="text-xs text-red-400 break-words">
              {{ form.errors.links }}
            </p>

            <div
              v-if="form.links.length === 0"
              class="p-4 rounded-xl bg-canvas border border-dashed border-line text-center text-xs text-zinc-500 leading-relaxed"
            >
              No links added yet. Tap <span class="text-zinc-300 font-medium">Add Link</span> to attach your Discord, YouTube, Instagram, or website.
            </div>

            <div v-else class="space-y-3">
              <div
                v-for="(link, index) in form.links"
                :key="index"
                class="p-3.5 sm:p-4 rounded-xl bg-canvas border border-line space-y-3 min-w-0"
              >
                <div class="flex items-center justify-between gap-2">
                  <span class="text-[11px] font-semibold text-zinc-400">
                    Link #{{ index + 1 }}
                  </span>

                  <button
                    type="button"
                    @click="removeLink(index)"
                    class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] text-zinc-400 hover:text-red-400 hover:bg-surface transition-colors cursor-pointer"
                    title="Remove link"
                  >
                    <i class="bi bi-trash"></i>
                    <span>Remove</span>
                  </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                  <div class="sm:col-span-5 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-1">
                      <label :for="`link-title-${index}`" class="text-[11px] font-medium text-zinc-300">
                        Title <span class="text-red-400">*</span>
                      </label>
                      <span
                        :class="[
                          'text-[10px] tabular-nums flex-shrink-0',
                          (link.title || '').length > maxLinkTitleLength ? 'text-red-400' : 'text-zinc-500',
                        ]"
                      >
                        {{ (link.title || '').length }} / {{ maxLinkTitleLength }}
                      </span>
                    </div>

                    <input
                      :id="`link-title-${index}`"
                      v-model="link.title"
                      type="text"
                      :maxlength="maxLinkTitleLength"
                      required
                      placeholder="e.g. Discord"
                      class="w-full min-w-0 px-3 py-2.5 sm:py-2 bg-surface border border-line rounded-xl text-base sm:text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-accent transition-colors"
                    />

                    <p v-if="form.errors[`links.${index}.title`]" class="text-[11px] text-red-400 mt-1 break-words">
                      {{ form.errors[`links.${index}.title`] }}
                    </p>
                  </div>

                  <div class="sm:col-span-7 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-1">
                      <label :for="`link-url-${index}`" class="text-[11px] font-medium text-zinc-300">
                        URL <span class="text-red-400">*</span>
                      </label>
                      <span
                        :class="[
                          'text-[10px] tabular-nums flex-shrink-0',
                          (link.url || '').length > maxLinkUrlLength ? 'text-red-400' : 'text-zinc-500',
                        ]"
                      >
                        {{ (link.url || '').length }} / {{ maxLinkUrlLength }}
                      </span>
                    </div>

                    <input
                      :id="`link-url-${index}`"
                      v-model="link.url"
                      type="url"
                      :maxlength="maxLinkUrlLength"
                      required
                      placeholder="https://discord.gg/your-server"
                      class="w-full min-w-0 px-3 py-2.5 sm:py-2 bg-surface border border-line rounded-xl text-base sm:text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none focus:border-accent transition-colors"
                    />

                    <p v-if="form.errors[`links.${index}.url`]" class="text-[11px] text-red-400 mt-1 break-words">
                      {{ form.errors[`links.${index}.url`] }}
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="pt-4 border-t border-line flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-xs text-zinc-500 leading-relaxed">
              Saved details are automatically available in your organizer profile and tournament feeds.
            </p>

            <button
              type="submit"
              :disabled="form.processing || isOverLimit || hasInvalidLinkLength || Boolean(logoClientError)"
              class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-2.5 bg-accent hover:bg-accent-hover disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-medium rounded-xl transition-colors cursor-pointer flex-shrink-0"
            >
              <i v-if="form.processing" class="bi bi-arrow-repeat animate-spin"></i>
              <i v-else class="bi bi-check2-circle"></i>
              <span>{{ form.processing ? 'Saving...' : 'Save Organisation Info' }}</span>
            </button>
          </div>
        </form>

        <!-- Live Preview -->
        <aside class="min-w-0 bg-surface border border-line rounded-2xl p-4 sm:p-6 space-y-4 h-fit">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
              Live Preview
            </span>
            <div class="flex items-center gap-1.5">
              <button
                v-if="descriptionLength > 0"
                type="button"
                @click="showPreviewModal = true"
                class="inline-flex items-center gap-1 text-[11px] px-2 py-0.5 rounded-lg bg-elevated hover:bg-canvas border border-line text-zinc-300 transition-colors cursor-pointer"
                title="Open full reader preview"
              >
                <i class="bi bi-arrows-angle-expand text-[10px]"></i>
                <span>Reader View</span>
              </button>
              <span class="text-[11px] px-2 py-0.5 rounded-lg bg-elevated border border-line text-zinc-400 flex-shrink-0">
                Public Bio
              </span>
            </div>
          </div>

          <div class="flex items-center gap-3 pt-1 min-w-0">
            <div class="w-11 h-11 rounded-xl bg-accent/15 border border-blue-500/20 flex items-center justify-center text-blue-400 font-bold text-sm uppercase flex-shrink-0 overflow-hidden">
              <img
                v-if="effectiveLogoUrl"
                :src="effectiveLogoUrl"
                alt="Organisation logo"
                class="w-full h-full object-cover"
              />
              <span v-else>{{ previewInitials }}</span>
            </div>
            <div class="min-w-0 flex-1">
              <h3 class="text-sm font-semibold text-zinc-100 truncate">
                {{ form.organization_name?.trim() || 'Your Organisation Name' }}
              </h3>
              <p class="text-xs text-zinc-500 truncate">Verified Event Organizer</p>
            </div>
          </div>

          <div
            v-if="form.contact_email?.trim()"
            class="flex items-center gap-2 px-3 py-2 rounded-xl bg-canvas border border-line text-xs text-zinc-300 min-w-0"
          >
            <i class="bi bi-envelope text-zinc-400 flex-shrink-0"></i>
            <span class="truncate">{{ form.contact_email.trim() }}</span>
          </div>

          <div class="p-3.5 rounded-xl bg-canvas border border-line min-h-[120px] sm:min-h-[140px] max-h-72 sm:max-h-96 overflow-y-auto overflow-x-hidden">
            <RichTextContent
              :content="form.organization_description"
              compact
              empty-text="Your organisation description will appear here for tournaments and organizer showcases."
            />
          </div>

          <div v-if="previewLinks.length > 0" class="space-y-2 pt-1 min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
              Links
            </p>
            <div class="flex flex-wrap gap-2">
              <a
                v-for="(link, index) in previewLinks"
                :key="index"
                :href="link.url"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-canvas hover:bg-elevated border border-line text-xs font-medium text-zinc-200 transition-colors max-w-full min-w-0"
              >
                <span class="truncate">{{ link.title }}</span>
                <i class="bi bi-box-arrow-up-right text-[10px] text-zinc-400 flex-shrink-0"></i>
              </a>
            </div>
          </div>
        </aside>
      </div>
    </div>

    <!-- Full Reader Preview Modal -->
    <div
      v-if="showPreviewModal"
      @click.self="showPreviewModal = false"
      class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4"
    >
      <div class="w-full max-w-3xl max-h-[85vh] bg-surface border border-line rounded-2xl flex flex-col overflow-hidden shadow-2xl">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between gap-3">
          <div class="min-w-0">
            <h3 class="text-sm font-bold text-zinc-100 truncate">
              {{ form.organization_name?.trim() || 'Your Organisation Name' }}
            </h3>
            <p class="text-[11px] text-zinc-400">Public Organisation Bio Preview</p>
          </div>
          <button
            type="button"
            @click="showPreviewModal = false"
            class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-elevated hover:bg-canvas border border-line text-zinc-400 hover:text-zinc-100 transition-colors cursor-pointer"
          >
            <i class="bi bi-x-lg text-xs"></i>
          </button>
        </div>

        <div class="p-5 sm:p-6 overflow-y-auto bg-canvas/50">
          <RichTextContent :content="form.organization_description" show-toc />
        </div>
      </div>
    </div>
  </OrganizerLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import OrganizerLayout from '../../../Layouts/OrganizerLayout.vue';
import RichTextEditor from '../../../Components/Common/RichTextEditor.vue';
import RichTextContent from '../../../Components/Common/RichTextContent.vue';
import { extractPlainText } from '../../../Utils/richText';

const props = defineProps({
  organization: {
    type: Object,
    default: () => ({
      organization_name: '',
      contact_email: '',
      organization_description: '',
      logo_url: null,
      links: [],
    }),
  },
  maxDescriptionLength: {
    type: Number,
    default: 10000,
  },
  maxContactEmailLength: {
    type: Number,
    default: 255,
  },
  maxLogoKb: {
    type: Number,
    default: 100,
  },
  maxLinks: {
    type: Number,
    default: 4,
  },
  maxLinkTitleLength: {
    type: Number,
    default: 20,
  },
  maxLinkUrlLength: {
    type: Number,
    default: 200,
  },
});

const initialLinks = Array.isArray(props.organization?.links)
  ? props.organization.links.map((link) => ({
      title: link?.title || '',
      url: link?.url || '',
    }))
  : [];

const form = useForm({
  _method: 'PUT',
  organization_name: props.organization?.organization_name || '',
  contact_email: props.organization?.contact_email || '',
  organization_description: props.organization?.organization_description || '',
  logo: null,
  remove_logo: false,
  links: initialLinks,
});

const descriptionEditorRef = ref(null);
const editorTextLength = ref(extractPlainText(form.organization_description).length);
const showPreviewModal = ref(false);
const logoInputRef = ref(null);
const localLogoPreviewUrl = ref(null);
const selectedFileInfo = ref('');
const logoClientError = ref('');

const revokePreviewUrl = () => {
  if (localLogoPreviewUrl.value) {
    URL.revokeObjectURL(localLogoPreviewUrl.value);
    localLogoPreviewUrl.value = null;
  }
};

onBeforeUnmount(revokePreviewUrl);

const effectiveLogoUrl = computed(() => {
  if (form.remove_logo) return null;
  if (localLogoPreviewUrl.value) return localLogoPreviewUrl.value;
  return props.organization?.logo_url || null;
});

const handleLogoChange = (event) => {
  const file = event.target.files?.[0] || null;
  logoClientError.value = '';

  if (!file) {
    return;
  }

  const maxBytes = props.maxLogoKb * 1024;
  if (file.size > maxBytes) {
    const actualKb = Math.ceil(file.size / 1024);
    logoClientError.value = `Logo file size (${actualKb} KB) exceeds the ${props.maxLogoKb} KB limit.`;
    form.logo = null;
    selectedFileInfo.value = '';
    revokePreviewUrl();
    if (logoInputRef.value) {
      logoInputRef.value.value = '';
    }
    return;
  }

  revokePreviewUrl();
  localLogoPreviewUrl.value = URL.createObjectURL(file);
  selectedFileInfo.value = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
  form.logo = file;
  form.remove_logo = false;
};

const clearLogo = () => {
  revokePreviewUrl();
  selectedFileInfo.value = '';
  logoClientError.value = '';
  form.logo = null;
  form.remove_logo = true;
  if (logoInputRef.value) {
    logoInputRef.value.value = '';
  }
};

const organizationNameLength = computed(() => (form.organization_name || '').length);
const descriptionLength = computed(() => editorTextLength.value);
const remainingCharacters = computed(() => props.maxDescriptionLength - descriptionLength.value);
const isOverLimit = computed(() => remainingCharacters.value < 0);
const isNearLimit = computed(() => remainingCharacters.value <= 500 && remainingCharacters.value >= 0);

const hasInvalidLinkLength = computed(() =>
  form.links.some(
    (link) =>
      (link.title || '').length > props.maxLinkTitleLength ||
      (link.url || '').length > props.maxLinkUrlLength,
  ),
);

const previewLinks = computed(() =>
  form.links.filter((link) => (link.title || '').trim() !== '' && (link.url || '').trim() !== ''),
);

const progressPercent = computed(() => {
  if (!props.maxDescriptionLength) return 0;
  return Math.min(100, Math.round((descriptionLength.value / props.maxDescriptionLength) * 100));
});

const formattedLength = computed(() => descriptionLength.value.toLocaleString());
const formattedMaxLength = computed(() => props.maxDescriptionLength.toLocaleString());

const previewInitials = computed(() => {
  const name = (form.organization_name || '').trim();
  if (!name) return 'OR';
  const words = name.split(/\s+/);
  if (words.length > 1) {
    return (words[0][0] + words[1][0]).toUpperCase();
  }
  return name.slice(0, 2).toUpperCase();
});

const clearDescription = () => {
  descriptionEditorRef.value?.clear();
  form.organization_description = '';
  editorTextLength.value = 0;
};

const addLink = () => {
  if (form.links.length >= props.maxLinks) return;
  form.links.push({ title: '', url: '' });
};

const removeLink = (index) => {
  form.links.splice(index, 1);
};

const submit = () => {
  if (logoClientError.value) return;

  form.post('/organizer/organization', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      revokePreviewUrl();
      selectedFileInfo.value = '';
      form.logo = null;
      form.remove_logo = false;
      if (logoInputRef.value) {
        logoInputRef.value.value = '';
      }
    },
  });
};
</script>
