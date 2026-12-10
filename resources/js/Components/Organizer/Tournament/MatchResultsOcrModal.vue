<template>
  <div v-if="match" class="fixed inset-0 z-50 flex items-center justify-center bg-canvas/80 backdrop-blur-sm p-4">
    <div class="w-full max-w-2xl bg-surface border border-line rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
      <!-- Header -->
      <div class="p-4 sm:p-5 border-b border-line flex items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-sky-500/15 border border-sky-500/30 text-sky-300 flex items-center justify-center">
            <i class="bi bi-camera-fill text-base"></i>
          </div>
          <div>
            <h3 class="text-sm sm:text-base font-bold text-white">
              Scan Scoreboard Screenshots (OCR) — Match #{{ match.match_number }}
            </h3>
            <p class="text-[11px] text-zinc-400">
              {{ match.name || `Match ${match.match_number}` }} • <span class="text-zinc-200 font-semibold">{{ groupName }}</span>
            </p>
          </div>
        </div>

        <button
          type="button"
          @click="closeModal"
          class="p-2 rounded-lg text-zinc-400 hover:text-zinc-100 hover:bg-elevated cursor-pointer"
          aria-label="Close OCR modal"
        >
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <!-- Body -->
      <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4 text-xs">
        <div
          v-if="slottedCount === 0"
          class="p-3 rounded-xl bg-amber-950/30 border border-amber-500/35 text-amber-200 text-[11px]"
        >
          No squads have been assigned slots in this match yet. Assign squads in <strong>Lineup &amp; Slots</strong> before scanning screenshots.
        </div>

        <div class="p-3 rounded-xl bg-canvas border border-line text-[11px] text-zinc-300 flex items-start gap-2.5">
          <i class="bi bi-info-circle-fill text-sky-400 shrink-0 mt-0.5"></i>
          <div class="space-y-1">
            <div class="font-semibold text-zinc-100">How screenshot OCR pre-fill works</div>
            <p class="text-zinc-400 leading-relaxed">
              Upload 1–6 scoreboard screenshots, pick either <strong>Offline Tesseract OCR</strong> or <strong>AI Vision (Google Gemini)</strong>, and apply the matched squads &amp; kills directly to your match scoreboard for final review.
            </p>
          </div>
        </div>

        <!-- OCR Engine Selector -->
        <div class="space-y-1.5">
          <label class="block font-bold text-zinc-200">OCR Engine</label>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <button
              type="button"
              @click="selectedDriver = 'tesseract'"
              :class="[
                'p-2.5 rounded-xl border text-left transition cursor-pointer flex items-start gap-2.5',
                selectedDriver === 'tesseract'
                  ? 'bg-sky-500/15 border-sky-400 text-white'
                  : 'bg-canvas border-line text-zinc-400 hover:border-zinc-500',
              ]"
            >
              <i class="bi bi-cpu text-base text-sky-400 shrink-0 mt-0.5"></i>
              <div class="min-w-0">
                <div class="text-xs font-bold text-zinc-100">Offline OCR (Tesseract)</div>
                <div class="text-[10px] text-zinc-400 mt-0.5">Free local server engine. No API key needed.</div>
              </div>
            </button>

            <button
              type="button"
              @click="selectedDriver = 'gemini'"
              :class="[
                'p-2.5 rounded-xl border text-left transition cursor-pointer flex items-start gap-2.5',
                selectedDriver === 'gemini'
                  ? 'bg-purple-500/15 border-purple-400 text-white'
                  : 'bg-canvas border-line text-zinc-400 hover:border-zinc-500',
              ]"
            >
              <i class="bi bi-stars text-base text-purple-400 shrink-0 mt-0.5"></i>
              <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-1.5">
                  <div class="text-xs font-bold text-zinc-100">AI Vision (Google Gemini)</div>
                  <span
                    v-if="hasGeminiKey"
                    class="text-[9px] font-semibold px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 shrink-0"
                  >
                    Personal Key
                  </span>
                  <span
                    v-else
                    class="text-[9px] font-semibold px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-300 border border-amber-500/30 shrink-0"
                  >
                    No Key
                  </span>
                </div>
                <div class="text-[10px] text-zinc-400 mt-0.5">Best accuracy for stylized IGNs &amp; any game UI.</div>
              </div>
            </button>
          </div>

          <!-- Personal Gemini API Key Shortcut -->
          <div
            v-if="selectedDriver === 'gemini'"
            class="mt-2.5 rounded-xl border p-3 transition"
            :class="hasGeminiKey ? 'bg-emerald-500/5 border-emerald-500/25' : 'bg-amber-500/5 border-amber-500/30'"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2 min-w-0">
                <i
                  class="bi text-sm shrink-0"
                  :class="hasGeminiKey ? 'bi-key-fill text-emerald-400' : 'bi-exclamation-triangle-fill text-amber-400'"
                ></i>
                <div class="text-[11px] leading-snug">
                  <template v-if="hasGeminiKey">
                    <span class="font-semibold text-emerald-300">Personal Gemini key active</span>
                    <span v-if="maskedGeminiKey" class="ml-1.5 font-mono text-[10px] text-zinc-400">({{ maskedGeminiKey }})</span>
                  </template>
                  <template v-else>
                    <span class="font-semibold text-amber-200">No personal Gemini API key saved.</span>
                    <span class="text-zinc-400 ml-1">Add your own free key to scan using your personal quota.</span>
                  </template>
                </div>
              </div>

              <div class="flex items-center gap-1.5 shrink-0">
                <button
                  type="button"
                  @click="showKeyGuide = !showKeyGuide"
                  title="How to get a Gemini API key"
                  class="w-6 h-6 rounded-lg border border-line bg-canvas text-zinc-300 hover:text-white hover:border-zinc-500 inline-flex items-center justify-center text-[11px] transition cursor-pointer"
                >
                  <i class="bi bi-info-circle"></i>
                </button>
                <button
                  type="button"
                  @click="toggleKeySetup"
                  class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition cursor-pointer inline-flex items-center gap-1"
                  :class="hasGeminiKey
                    ? 'border border-line bg-canvas text-zinc-300 hover:text-white hover:border-zinc-500'
                    : 'bg-amber-500 hover:bg-amber-400 text-zinc-950'"
                >
                  <i class="bi" :class="showKeySetup ? 'bi-x-lg' : 'bi-key'"></i>
                  {{ showKeySetup ? 'Close' : (hasGeminiKey ? 'Change Key' : 'Set API Key') }}
                </button>
              </div>
            </div>

            <!-- Step-by-step instructions -->
            <div v-if="showKeyGuide" class="mt-2.5 p-2.5 rounded-lg bg-canvas border border-line text-[11px] text-zinc-300 space-y-1">
              <div class="font-semibold text-zinc-100 flex items-center gap-1.5">
                <i class="bi bi-lightbulb text-amber-400"></i>
                How to get your free Gemini API key:
              </div>
              <ol class="list-decimal list-inside space-y-0.5 text-zinc-400">
                <li>
                  Open
                  <a
                    href="https://aistudio.google.com/apikey"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-purple-400 hover:text-purple-300 underline"
                  >Google AI Studio (aistudio.google.com/apikey)</a>.
                </li>
                <li>Sign in with your Google account and click <strong class="text-zinc-200">Create API key</strong>.</li>
                <li>Copy the generated key (starts with <code class="text-zinc-200">AIza...</code>).</li>
                <li>Paste it below and save — your key is stored encrypted and stays private to your account.</li>
              </ol>
            </div>

            <!-- Inline API key input -->
            <div v-if="showKeySetup" class="mt-2.5 pt-2.5 border-t border-line/60 space-y-2">
              <div class="flex flex-col sm:flex-row gap-2">
                <div class="relative flex-1">
                  <input
                    v-model="geminiKeyInput"
                    :type="showKeyPlain ? 'text' : 'password'"
                    autocomplete="off"
                    placeholder="Paste your Gemini API key (AIza...)"
                    class="w-full pl-3 pr-9 py-1.5 rounded-lg bg-canvas border border-line text-xs text-white placeholder-zinc-500 focus:outline-none focus:border-purple-400 font-mono"
                    @keyup.enter="saveGeminiKey"
                  />
                  <button
                    type="button"
                    @click="showKeyPlain = !showKeyPlain"
                    :title="showKeyPlain ? 'Hide key' : 'Show key'"
                    class="absolute right-2 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-zinc-200 text-xs cursor-pointer"
                  >
                    <i class="bi" :class="showKeyPlain ? 'bi-eye-slash' : 'bi-eye'"></i>
                  </button>
                </div>
                <button
                  type="button"
                  @click="saveGeminiKey"
                  :disabled="isSavingKey || !geminiKeyInput.trim()"
                  class="px-3 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-500 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center gap-1.5 shrink-0"
                >
                  <i v-if="isSavingKey" class="bi bi-arrow-repeat animate-spin"></i>
                  <i v-else class="bi bi-check2-circle"></i>
                  {{ isSavingKey ? 'Saving...' : 'Save Key' }}
                </button>
              </div>
              <p v-if="keyError" class="text-[11px] text-rose-400 flex items-center gap-1">
                <i class="bi bi-exclamation-circle"></i>
                {{ keyError }}
              </p>
            </div>

            <p v-if="keySuccess" class="mt-2 text-[11px] text-emerald-400 flex items-center gap-1">
              <i class="bi bi-check-circle-fill"></i>
              {{ keySuccess }}
            </p>
          </div>
        </div>

        <!-- Settings & Dropzone -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-start">
          <div class="space-y-1.5">
            <label for="ocr-starting-rank" class="block font-bold text-zinc-200">
              Starting Rank
            </label>
            <input
              id="ocr-starting-rank"
              v-model.number="startingRank"
              type="number"
              min="1"
              max="100"
              class="w-full h-10 bg-canvas border border-line rounded-xl px-3 font-mono font-bold text-zinc-100 focus:outline-none focus:border-accent"
            />
            <p class="text-[10px] text-zinc-500">
              Use <span class="font-mono text-zinc-300">1</span> if your first screenshot begins at #1.
            </p>
          </div>

          <div class="sm:col-span-2 space-y-1.5">
            <label class="block font-bold text-zinc-200">
              Scoreboard Screenshots (JPG, PNG, WEBP • max 6) <span class="text-red-400">*</span>
            </label>
            <div
              @dragover.prevent="isDragging = true"
              @dragleave.prevent="isDragging = false"
              @drop.prevent="handleDrop"
              @click="fileInput?.click()"
              :class="[
                'rounded-xl border-2 border-dashed p-4 text-center cursor-pointer transition',
                isDragging
                  ? 'border-sky-400 bg-sky-500/10'
                  : 'border-line bg-canvas hover:border-zinc-500',
              ]"
            >
              <input
                ref="fileInput"
                type="file"
                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                multiple
                class="hidden"
                @change="handleInputChange"
              />
              <i class="bi bi-images text-2xl text-sky-400"></i>
              <p class="text-xs font-semibold text-zinc-200 mt-1">
                Drop match screenshots here or click to browse
              </p>
              <p class="text-[10px] text-zinc-500 mt-0.5">
                {{ files.length }} / 6 selected (max 6 MB each)
              </p>
            </div>
          </div>
        </div>

        <!-- Thumbnail Strip -->
        <div v-if="files.length > 0" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
          <div
            v-for="(item, idx) in files"
            :key="item.id"
            class="relative group rounded-xl overflow-hidden border border-line bg-canvas"
          >
            <img :src="item.url" :alt="item.name" class="w-full h-24 object-cover opacity-90" />
            <div class="p-1.5 flex items-center justify-between gap-1 text-[10px] bg-surface/90 border-t border-line">
              <span class="truncate text-zinc-200 font-medium">#{{ idx + 1 }} {{ item.name }}</span>
              <span class="text-zinc-500 shrink-0">{{ item.sizeLabel }}</span>
            </div>
            <button
              type="button"
              @click.stop="removeFile(idx)"
              class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-canvas/85 text-zinc-200 hover:bg-red-500 hover:text-white flex items-center justify-center cursor-pointer border border-line"
              title="Remove screenshot"
            >
              <i class="bi bi-x text-sm"></i>
            </button>
          </div>
        </div>

        <!-- Error Message -->
        <div
          v-if="errorMessage"
          class="p-3 rounded-xl bg-red-950/30 border border-red-500/35 text-red-300 text-[11px] whitespace-pre-line"
        >
          {{ errorMessage }}
        </div>

        <!-- Extracted Preview -->
        <div v-if="scanResult" class="space-y-3 pt-1">
          <div v-if="scanResult.stats?.engine" class="flex items-center justify-between text-[11px] text-zinc-400">
            <span>
              Engine used:
              <span
                :class="[
                  'inline-flex items-center gap-1 px-2 py-0.5 rounded font-semibold ml-1',
                  scanResult.stats.engine === 'gemini'
                    ? 'bg-purple-500/15 text-purple-300 border border-purple-500/30'
                    : 'bg-sky-500/15 text-sky-300 border border-sky-500/30',
                ]"
              >
                <i :class="scanResult.stats.engine === 'gemini' ? 'bi bi-stars' : 'bi bi-cpu'"></i>
                {{ scanResult.stats.engine === 'gemini' ? 'Google Gemini AI Vision' : 'Tesseract Offline OCR' }}
              </span>
              <span
                v-if="scanResult.stats.engine === 'gemini' && scanResult.stats.key_source"
                :class="[
                  'inline-flex items-center gap-1 px-2 py-0.5 rounded font-semibold ml-1',
                  scanResult.stats.key_source === 'personal'
                    ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30'
                    : 'bg-surface text-zinc-400 border border-line',
                ]"
              >
                <i :class="scanResult.stats.key_source === 'personal' ? 'bi bi-person-check-fill' : 'bi bi-hdd'"></i>
                {{ scanResult.stats.key_source === 'personal' ? 'Your Profile Key' : 'Platform Key' }}
              </span>
            </span>
          </div>
          <!-- Stats -->
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            <div class="p-2.5 rounded-xl bg-canvas border border-line">
              <div class="text-[10px] text-zinc-400">Images Scanned</div>
              <div class="text-sm font-bold text-white font-mono">{{ scanResult.stats?.images_scanned ?? 0 }}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-canvas border border-emerald-500/30">
              <div class="text-[10px] text-emerald-300">Squads Matched</div>
              <div class="text-sm font-bold text-emerald-200 font-mono">{{ scanResult.stats?.teams_matched ?? 0 }}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-canvas border border-sky-500/30">
              <div class="text-[10px] text-sky-300">Players Matched</div>
              <div class="text-sm font-bold text-sky-200 font-mono">{{ scanResult.stats?.players_matched ?? 0 }}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-canvas border border-amber-500/30">
              <div class="text-[10px] text-amber-300">Unmatched Lines</div>
              <div class="text-sm font-bold text-amber-200 font-mono">{{ scanResult.stats?.unmatched_count ?? 0 }}</div>
            </div>
          </div>

          <!-- Warnings -->
          <div
            v-if="scanResult.warnings?.length"
            class="p-3 rounded-xl bg-amber-950/25 border border-amber-500/35 text-amber-200 text-[11px] space-y-1"
          >
            <div v-for="(warning, idx) in scanResult.warnings" :key="idx" class="flex items-start gap-1.5">
              <i class="bi bi-exclamation-triangle-fill text-amber-400 shrink-0 mt-0.5"></i>
              <span>{{ warning }}</span>
            </div>
          </div>

          <!-- Duplicate Rank Warning -->
          <div
            v-if="duplicateRanks.size > 0"
            class="p-2.5 rounded-xl bg-amber-950/35 border border-amber-500/40 text-amber-200 text-[11px] flex items-center gap-2"
          >
            <i class="bi bi-exclamation-diamond-fill text-amber-400 shrink-0"></i>
            <span>Duplicate rank(s) detected ({{ Array.from(duplicateRanks).join(', ') }}). Adjust team ranks below before applying.</span>
          </div>

          <!-- Matched Squads Preview -->
          <div v-if="scanResult.matched_teams?.length" class="space-y-2">
            <div class="font-bold text-zinc-200">Matched Squads Draft</div>
            <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
              <div
                v-for="team in scanResult.matched_teams"
                :key="team.team_id"
                class="p-2.5 rounded-xl bg-canvas border border-line space-y-1.5"
              >
                <div class="flex items-center justify-between gap-2">
                  <div class="flex items-center gap-2 min-w-0">
                    <label class="inline-flex items-center gap-1 shrink-0" title="Edit squad rank">
                      <span class="text-[10px] text-zinc-500 font-mono">#</span>
                      <input
                        v-model.number="team.rank"
                        type="number"
                        min="1"
                        max="100"
                        :class="[
                          'w-12 h-7 rounded px-1.5 font-mono font-bold text-xs text-center border focus:outline-none',
                          duplicateRanks.has(Number(team.rank))
                            ? 'bg-amber-950/40 border-amber-500/60 text-amber-200'
                            : 'bg-accent/15 border-accent/30 text-accent',
                        ]"
                      />
                    </label>
                    <span class="font-bold text-white truncate">{{ team.team_name }}</span>
                    <span v-if="team.short_name" class="text-[10px] font-mono text-zinc-500">{{ team.short_name }}</span>
                  </div>
                  <span class="font-mono font-bold text-emerald-300 shrink-0">{{ team.kills }} kills</span>
                </div>
                <div class="flex flex-wrap gap-1.5">
                  <span
                    v-for="player in team.players"
                    :key="player.player_id"
                    :class="[
                      'inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10px]',
                      player.ambiguous || player.confidence < 75
                        ? 'bg-amber-950/30 border-amber-500/40 text-amber-200'
                        : 'bg-surface border-line text-zinc-200',
                    ]"
                    :title="`OCR: ${player.matched_from} (${player.confidence}% match)`"
                  >
                    <span>{{ player.name }}</span>
                    <input
                      :value="player.kills"
                      type="number"
                      min="0"
                      max="99"
                      @input="updatePlayerKills(team, player, $event.target.value)"
                      class="w-9 bg-canvas border border-line rounded px-1 py-0.5 text-center font-mono text-sky-300 font-bold focus:outline-none focus:border-accent"
                    />
                    <span class="text-zinc-500">{{ player.confidence }}%</span>
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Unmatched OCR Lines -->
          <div v-if="scanResult.unmatched_lines?.length" class="space-y-1.5">
            <div class="font-bold text-amber-300 text-[11px]">Unmatched OCR Lines — Assign to Player or Dismiss</div>
            <div class="max-h-44 overflow-y-auto rounded-xl bg-canvas border border-line divide-y divide-line">
              <div
                v-for="(line, idx) in scanResult.unmatched_lines"
                :key="idx"
                class="px-3 py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px]"
              >
                <div class="min-w-0 truncate text-zinc-300">
                  <span class="text-zinc-500 font-mono mr-1.5">[Img {{ line.image_index + 1 }} • {{ line.column }}]</span>
                  <span class="font-medium">{{ line.ign_guess || line.raw_text }}</span>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                  <input
                    v-model.number="line.finishes"
                    type="number"
                    min="0"
                    max="99"
                    placeholder="0"
                    class="w-12 h-7 bg-surface border border-line rounded px-1.5 text-center font-mono text-zinc-200"
                    title="Kills for this line"
                  />
                  <select
                    v-if="unassignedPlayers.length > 0"
                    @change="assignUnmatchedLine(idx, $event.target.value); $event.target.value = ''"
                    class="h-7 max-w-[190px] bg-surface border border-line rounded px-2 text-[11px] text-zinc-200 focus:outline-none focus:border-accent"
                  >
                    <option value="">Assign player...</option>
                    <option
                      v-for="p in unassignedPlayers"
                      :key="p.player_id"
                      :value="p.player_id"
                    >
                      {{ p.team_name }} — {{ p.player_name }}
                    </option>
                  </select>
                  <button
                    type="button"
                    @click="dismissUnmatchedLine(idx)"
                    class="p-1 text-zinc-500 hover:text-zinc-200 cursor-pointer"
                    title="Dismiss line"
                  >
                    <i class="bi bi-x-lg"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div class="p-4 sm:p-5 border-t border-line flex flex-wrap items-center justify-between gap-2 shrink-0 bg-surface">
        <button
          type="button"
          @click="resetAll"
          :disabled="isScanning || (files.length === 0 && !scanResult)"
          class="px-3 py-2 rounded-lg bg-elevated hover:bg-line text-zinc-300 text-xs font-semibold cursor-pointer disabled:opacity-40"
        >
          Clear
        </button>

        <div class="flex items-center gap-2">
          <button
            type="button"
            @click="closeModal"
            class="px-3.5 py-2 rounded-lg bg-elevated hover:bg-line text-zinc-300 text-xs font-semibold cursor-pointer"
          >
            Cancel
          </button>

          <button
            type="button"
            @click="scanScreenshots"
            :disabled="isScanning || files.length === 0 || slottedCount === 0"
            class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold cursor-pointer disabled:opacity-50 flex items-center gap-1.5"
          >
            <i v-if="isScanning" class="bi bi-arrow-repeat animate-spin"></i>
            <i v-else class="bi bi-cpu"></i>
            <span>{{ isScanning ? 'Scanning...' : (scanResult ? 'Rescan Screenshots' : 'Scan Screenshots') }}</span>
          </button>

          <button
            v-if="scanResult?.matched_teams?.length"
            type="button"
            @click="applyToScoreboard"
            class="px-4 py-2 rounded-lg bg-accent hover:bg-accent-hover text-white text-xs font-bold cursor-pointer flex items-center gap-1.5"
          >
            <i class="bi bi-check2-circle"></i>
            <span>Apply to Scoreboard</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';

const page = usePage();

const props = defineProps({
  match: { type: Object, default: null },
  group: { type: Object, default: null },
  slottedCount: { type: Number, default: 0 },
  rosterRows: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'apply-ocr']);

const MAX_FILES = 6;
const MAX_SIZE_BYTES = 6 * 1024 * 1024;
const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const fileInput = ref(null);
const files = ref([]);
const startingRank = ref(1);
const selectedDriver = ref('tesseract');
const isDragging = ref(false);
const isScanning = ref(false);
const errorMessage = ref('');
const scanResult = ref(null);

const localKeyOverride = ref(null);
const showKeySetup = ref(false);
const showKeyGuide = ref(false);
const geminiKeyInput = ref('');
const showKeyPlain = ref(false);
const isSavingKey = ref(false);
const keyError = ref('');
const keySuccess = ref('');

const hasGeminiKey = computed(() => {
  if (localKeyOverride.value !== null) {
    return localKeyOverride.value.hasKey;
  }
  return Boolean(page.props.auth?.user?.has_gemini_api_key);
});

const maskedGeminiKey = computed(() => {
  if (localKeyOverride.value !== null) {
    return localKeyOverride.value.maskedKey;
  }
  return page.props.auth?.user?.gemini_api_key_masked || null;
});

function toggleKeySetup() {
  showKeySetup.value = !showKeySetup.value;
  keyError.value = '';
  keySuccess.value = '';
}

async function saveGeminiKey() {
  const trimmed = geminiKeyInput.value.trim();
  if (!trimmed || isSavingKey.value) return;

  isSavingKey.value = true;
  keyError.value = '';
  keySuccess.value = '';

  try {
    const response = await axios.put('/organizer/profile/gemini-key', {
      gemini_api_key: trimmed,
    });

    localKeyOverride.value = {
      hasKey: Boolean(response.data?.has_gemini_api_key),
      maskedKey: response.data?.gemini_api_key_masked || null,
    };

    geminiKeyInput.value = '';
    showKeySetup.value = false;
    showKeyPlain.value = false;
    keySuccess.value = response.data?.message || 'Personal Gemini API key saved successfully.';

    router.reload({ only: ['auth'] });
  } catch (err) {
    const validationErrors = err.response?.data?.errors;
    if (validationErrors?.gemini_api_key?.[0]) {
      keyError.value = validationErrors.gemini_api_key[0];
    } else {
      keyError.value = err.response?.data?.message || 'Failed to save Gemini API key.';
    }
  } finally {
    isSavingKey.value = false;
  }
}

const groupName = computed(() => props.group?.name || 'Lobby');

const duplicateRanks = computed(() => {
  const counts = new Map();
  const dupes = new Set();
  for (const team of scanResult.value?.matched_teams || []) {
    const r = Number(team.rank);
    if (!r) continue;
    counts.set(r, (counts.get(r) || 0) + 1);
    if (counts.get(r) > 1) dupes.add(r);
  }
  return dupes;
});

const unassignedPlayers = computed(() => {
  const assigned = new Set();
  for (const team of scanResult.value?.matched_teams || []) {
    for (const p of team.players || []) {
      assigned.add(Number(p.player_id));
    }
  }
  const out = [];
  for (const row of props.rosterRows || []) {
    for (const p of row.players || []) {
      if (!assigned.has(Number(p.player_id))) {
        out.push({
          player_id: Number(p.player_id),
          player_name: p.name,
          team_id: Number(row.team_id),
          team_name: row.name,
          short_name: row.short_name || '',
        });
      }
    }
  }
  return out;
});

function formatSize(bytes) {
  if (bytes < 1024 * 1024) {
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
  }
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function addFiles(fileList) {
  errorMessage.value = '';
  const incoming = Array.from(fileList || []);

  for (const file of incoming) {
    if (files.value.length >= MAX_FILES) {
      errorMessage.value = `Maximum ${MAX_FILES} screenshots can be uploaded per scan.`;
      break;
    }

    if (!ALLOWED_TYPES.includes(file.type) && !/\.(jpe?g|png|webp)$/i.test(file.name)) {
      errorMessage.value = `${file.name}: Only JPG, PNG, or WEBP images are supported.`;
      continue;
    }

    if (file.size > MAX_SIZE_BYTES) {
      errorMessage.value = `${file.name}: Exceeds 6 MB size limit.`;
      continue;
    }

    files.value.push({
      id: `${file.name}-${file.size}-${Date.now()}-${Math.random()}`,
      file,
      url: URL.createObjectURL(file),
      name: file.name,
      sizeLabel: formatSize(file.size),
    });
  }
}

function handleInputChange(event) {
  addFiles(event.target.files);
  event.target.value = '';
}

function handleDrop(event) {
  isDragging.value = false;
  addFiles(event.dataTransfer?.files);
}

function removeFile(index) {
  const [removed] = files.value.splice(index, 1);
  if (removed?.url) {
    URL.revokeObjectURL(removed.url);
  }
}

function clearFiles() {
  for (const item of files.value) {
    if (item.url) {
      URL.revokeObjectURL(item.url);
    }
  }
  files.value = [];
}

function resetAll() {
  clearFiles();
  scanResult.value = null;
  errorMessage.value = '';
  startingRank.value = 1;
}

function closeModal() {
  resetAll();
  emit('close');
}

async function scanScreenshots() {
  if (!props.match || files.value.length === 0 || isScanning.value) {
    return;
  }

  isScanning.value = true;
  errorMessage.value = '';

  try {
    const formData = new FormData();
    formData.append('match_id', String(props.match.id));
    formData.append('starting_rank', String(Math.max(1, Number(startingRank.value) || 1)));
    formData.append('driver', selectedDriver.value);
    for (const item of files.value) {
      formData.append('images[]', item.file);
    }

    const response = await axios.post('/organizer/matches/results/ocr-parse', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    scanResult.value = response.data?.data ?? response.data;
  } catch (err) {
    const data = err?.response?.data;
    if (data?.errors) {
      errorMessage.value = Object.values(data.errors).flat().join('\n');
    } else {
      errorMessage.value = data?.message || 'Failed to scan screenshots. Please check image quality and try again.';
    }
  } finally {
    isScanning.value = false;
  }
}

function updatePlayerKills(team, player, rawVal) {
  player.kills = Math.max(0, Number(rawVal) || 0);
  team.kills = (team.players || []).reduce((sum, p) => sum + (Number(p.kills) || 0), 0);
}

function assignUnmatchedLine(lineIndex, rawPlayerId) {
  const playerId = Number(rawPlayerId);
  if (!playerId || !scanResult.value) return;

  const line = scanResult.value.unmatched_lines?.[lineIndex];
  const target = unassignedPlayers.value.find((p) => p.player_id === playerId);
  if (!line || !target) return;

  const kills = Math.max(0, Number(line.finishes) || 0);
  let team = (scanResult.value.matched_teams || []).find((t) => Number(t.team_id) === target.team_id);

  if (!team) {
    const usedRanks = (scanResult.value.matched_teams || []).map((t) => Number(t.rank) || 0);
    const nextRank = usedRanks.length > 0 ? Math.max(...usedRanks) + 1 : Math.max(1, Number(startingRank.value) || 1);
    team = {
      team_id: target.team_id,
      team_name: target.team_name,
      short_name: target.short_name,
      rank: Number(line.detected_rank) > 0 ? Number(line.detected_rank) : nextRank,
      kills: 0,
      players: [],
    };
    scanResult.value.matched_teams.push(team);
  }

  team.players.push({
    player_id: target.player_id,
    name: target.player_name,
    kills,
    matched_from: line.ign_guess || line.raw_text,
    confidence: 100,
    ambiguous: false,
  });
  team.kills = team.players.reduce((sum, p) => sum + (Number(p.kills) || 0), 0);

  scanResult.value.unmatched_lines.splice(lineIndex, 1);
  syncStats();
}

function dismissUnmatchedLine(lineIndex) {
  if (!scanResult.value?.unmatched_lines) return;
  scanResult.value.unmatched_lines.splice(lineIndex, 1);
  syncStats();
}

function syncStats() {
  if (!scanResult.value?.stats) return;
  const teams = scanResult.value.matched_teams || [];
  scanResult.value.stats.teams_matched = teams.length;
  scanResult.value.stats.players_matched = teams.reduce((sum, t) => sum + (t.players?.length || 0), 0);
  scanResult.value.stats.unmatched_count = (scanResult.value.unmatched_lines || []).length;
}

function applyToScoreboard() {
  if (!scanResult.value) {
    return;
  }
  const payload = scanResult.value;
  resetAll();
  emit('apply-ocr', payload);
}

onBeforeUnmount(() => {
  clearFiles();
});
</script>

