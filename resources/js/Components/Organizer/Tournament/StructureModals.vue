<template>
  <!-- STAGE MODAL -->
  <div v-if="modalType === 'stage'" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/60 backdrop-blur-sm">
    <div class="tx-panel rounded-2xl w-full max-w-md max-h-[92vh] overflow-y-auto p-4 sm:p-6 space-y-5 shadow-lg">
      <div class="flex items-center justify-between border-b tx-divider pb-4">
        <h3 class="text-sm font-extrabold tx-ink flex items-center gap-2">
          <i class="bi bi-diagram-3 tx-muted"></i>
          {{ mode === 'create' ? 'Add Tournament Stage' : 'Edit Stage' }}
        </h3>
        <button type="button" @click="emit('close')" class="tx-muted hover:tx-ink"><i class="bi bi-x-lg"></i></button>
      </div>

      <form @submit.prevent="submitStage" class="space-y-4 text-xs">
        <div class="space-y-1.5">
          <label class="block font-bold tx-muted">Stage Name <span class="text-red-400">*</span></label>
          <input v-model="stageForm.name" type="text" required class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold" />
          <p v-if="stageForm.errors.name" class="text-red-400 text-[11px]">{{ stageForm.errors.name }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">Stage Type</label>
            <select v-model="stageForm.stage_type" class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink focus:outline-none focus:border-gold">
              <option v-for="t in stageTypeOptions" :key="t.value" :value="t.value">{{ t.label }}</option>
            </select>
          </div>
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">Order</label>
            <input v-model.number="stageForm.order" type="number" min="1" required class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink focus:outline-none focus:border-gold" />
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="block font-bold tx-muted">Status</label>
          <select v-model="stageForm.status" class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold">
            <option v-for="s in stageStatusOptions" :key="s.value" :value="s.value">{{ s.label }}</option>
          </select>
        </div>

        <div class="space-y-1.5">
          <label class="block font-bold tx-muted">Description</label>
          <textarea
            v-model="stageForm.description"
            rows="2"
            maxlength="1000"
            placeholder="Optional format details, advancement rules, or notes"
            class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold resize-y"
          ></textarea>
          <p v-if="stageForm.errors.description" class="text-red-400 text-[11px]">{{ stageForm.errors.description }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">Start Date &amp; Time</label>
            <input v-model="stageForm.start_at" type="datetime-local" style="color-scheme: dark;" @click="openPicker($event)" class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink cursor-pointer focus:outline-none focus:border-gold" />
            <p v-if="stageForm.errors.start_at" class="text-red-400 text-[11px]">{{ stageForm.errors.start_at }}</p>
          </div>
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">End Date &amp; Time</label>
            <input v-model="stageForm.end_at" type="datetime-local" style="color-scheme: dark;" @click="openPicker($event)" class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink cursor-pointer focus:outline-none focus:border-gold" />
            <p v-if="stageForm.errors.end_at" class="text-red-400 text-[11px]">{{ stageForm.errors.end_at }}</p>
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t tx-divider">
          <button type="button" @click="emit('close')" class="px-4 py-2 rounded-xl tx-elevated tx-muted font-bold cursor-pointer">Cancel</button>
          <button type="submit" :disabled="stageForm.processing" class="px-4 py-2 rounded-xl tx-gold-btn-flat font-bold cursor-pointer">
            {{ mode === 'create' ? 'Create Stage' : 'Save Changes' }}
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ROUND MODAL -->
  <div v-else-if="modalType === 'round'" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/60 backdrop-blur-sm">
    <div class="tx-panel rounded-2xl w-full max-w-md max-h-[92vh] overflow-y-auto p-4 sm:p-6 space-y-5 shadow-lg">
      <div class="flex items-center justify-between border-b tx-divider pb-4">
        <div>
          <h3 class="text-sm font-extrabold tx-ink flex items-center gap-2">
            <i class="bi bi-layers tx-ink"></i>
            {{ mode === 'create' ? 'Add Round' : 'Edit Round' }}
          </h3>
          <p class="text-[11px] tx-muted">Stage: <strong class="tx-ink">{{ context?.stage?.name }}</strong></p>
        </div>
        <button type="button" @click="emit('close')" class="tx-muted hover:tx-ink"><i class="bi bi-x-lg"></i></button>
      </div>

      <form @submit.prevent="submitRound" class="space-y-4 text-xs">
        <div class="space-y-1.5">
          <label class="block font-bold tx-muted">Round Name <span class="text-red-400">*</span></label>
          <input v-model="roundForm.name" type="text" required class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold" />
          <p v-if="roundForm.errors.name" class="text-red-400 text-[11px]">{{ roundForm.errors.name }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">Round #</label>
            <input v-model.number="roundForm.round_number" type="number" min="1" required class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink focus:outline-none focus:border-gold" />
          </div>
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">Lobby Groups Count</label>
            <input v-model.number="roundForm.number_of_groups" type="number" min="1" max="26" required class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink focus:outline-none focus:border-gold" />
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="block font-bold tx-muted">Status</label>
          <select v-model="roundForm.status" class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold">
            <option v-for="s in roundStatusOptions" :key="s.value" :value="s.value">{{ s.label }}</option>
          </select>
        </div>

        <div class="space-y-1.5">
          <label class="block font-bold tx-muted">Description</label>
          <textarea
            v-model="roundForm.description"
            rows="2"
            maxlength="1000"
            placeholder="Optional round format or schedule note"
            class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold resize-y"
          ></textarea>
          <p v-if="roundForm.errors.description" class="text-red-400 text-[11px]">{{ roundForm.errors.description }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">Start Date &amp; Time</label>
            <input v-model="roundForm.start_at" type="datetime-local" style="color-scheme: dark;" @click="openPicker($event)" class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink cursor-pointer focus:outline-none focus:border-gold" />
            <p v-if="roundForm.errors.start_at" class="text-red-400 text-[11px]">{{ roundForm.errors.start_at }}</p>
          </div>
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">End Date &amp; Time</label>
            <input v-model="roundForm.end_at" type="datetime-local" style="color-scheme: dark;" @click="openPicker($event)" class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink cursor-pointer focus:outline-none focus:border-gold" />
            <p v-if="roundForm.errors.end_at" class="text-red-400 text-[11px]">{{ roundForm.errors.end_at }}</p>
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t tx-divider">
          <button type="button" @click="emit('close')" class="px-4 py-2 rounded-xl tx-elevated tx-muted font-bold cursor-pointer">Cancel</button>
          <button type="submit" :disabled="roundForm.processing" class="px-4 py-2 rounded-xl tx-gold-btn-flat font-bold cursor-pointer">
            {{ mode === 'create' ? 'Create Round' : 'Save Changes' }}
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- GROUP MODAL -->
  <div v-else-if="modalType === 'group'" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/60 backdrop-blur-sm">
    <div class="tx-panel rounded-2xl w-full max-w-md max-h-[92vh] overflow-y-auto p-4 sm:p-6 space-y-5 shadow-lg">
      <div class="flex items-center justify-between border-b tx-divider pb-4">
        <div>
          <h3 class="text-sm font-extrabold tx-ink flex items-center gap-2">
            <i class="bi bi-collection tx-ink"></i>
            {{ mode === 'create' ? 'Add Lobby Group' : 'Edit Lobby Group' }}
          </h3>
          <p class="text-[11px] tx-muted">Round: <strong class="tx-ink">{{ context?.round?.name }}</strong></p>
        </div>
        <button type="button" @click="emit('close')" class="tx-muted hover:tx-ink"><i class="bi bi-x-lg"></i></button>
      </div>

      <form @submit.prevent="submitGroup" class="space-y-4 text-xs">
        <div class="space-y-1.5">
          <label class="block font-bold tx-muted">Group Name <span class="text-red-400">*</span></label>
          <input v-model="groupForm.name" type="text" required maxlength="20" class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold" />
          <p v-if="groupForm.errors.name" class="text-red-400 text-[11px]">{{ groupForm.errors.name }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">Display Order</label>
            <input v-model.number="groupForm.display_order" type="number" min="1" required class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink focus:outline-none focus:border-gold" />
          </div>
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">Status</label>
            <select v-model="groupForm.status" class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink focus:outline-none focus:border-gold">
              <option v-for="s in groupStatusOptions" :key="s.value" :value="s.value">{{ s.label }}</option>
            </select>
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="block font-bold tx-muted">Description</label>
          <textarea
            v-model="groupForm.description"
            rows="2"
            maxlength="1000"
            placeholder="Optional lobby note or check-in instructions"
            class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold resize-y"
          ></textarea>
          <p v-if="groupForm.errors.description" class="text-red-400 text-[11px]">{{ groupForm.errors.description }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">Start Date &amp; Time</label>
            <input v-model="groupForm.start_at" type="datetime-local" style="color-scheme: dark;" @click="openPicker($event)" class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink cursor-pointer focus:outline-none focus:border-gold" />
            <p v-if="groupForm.errors.start_at" class="text-red-400 text-[11px]">{{ groupForm.errors.start_at }}</p>
          </div>
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">End Date &amp; Time</label>
            <input v-model="groupForm.end_at" type="datetime-local" style="color-scheme: dark;" @click="openPicker($event)" class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink cursor-pointer focus:outline-none focus:border-gold" />
            <p v-if="groupForm.errors.end_at" class="text-red-400 text-[11px]">{{ groupForm.errors.end_at }}</p>
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t tx-divider">
          <button type="button" @click="emit('close')" class="px-4 py-2 rounded-xl tx-elevated tx-muted font-bold cursor-pointer">Cancel</button>
          <button type="submit" :disabled="groupForm.processing" class="px-4 py-2 rounded-xl tx-gold-btn-flat font-bold cursor-pointer">
            {{ mode === 'create' ? 'Create Group' : 'Save Changes' }}
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MATCH MODAL -->
  <div v-else-if="modalType === 'match'" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/60 backdrop-blur-sm">
    <div class="tx-panel rounded-2xl w-full max-w-lg max-h-[92vh] overflow-y-auto p-4 sm:p-6 space-y-5 shadow-lg">
      <div class="flex items-center justify-between border-b tx-divider pb-4">
        <div>
          <h3 class="text-sm font-extrabold tx-ink flex items-center gap-2">
            <i class="bi bi-controller tx-ink"></i>
            {{ mode === 'create' ? 'Schedule Match' : 'Edit Match' }}
          </h3>
          <p class="text-[11px] tx-muted">
            <template v-if="matchMode === 'round_robin'">
              One match — slot squads from the selected lobby groups
              <span v-if="mode === 'edit' && (matchForm.group_ids || []).length">
                · {{ matchForm.group_ids.length }} group(s)
              </span>
            </template>
            <template v-else>
              Lobby: <strong class="tx-ink">{{ selectedGroupOption?.label || context?.group?.name }}</strong>
            </template>
          </p>
        </div>
        <button type="button" @click="emit('close')" class="tx-muted hover:tx-ink"><i class="bi bi-x-lg"></i></button>
      </div>

      <form @submit.prevent="submitMatch" class="space-y-4 text-xs">
        <div class="grid grid-cols-2 gap-2">
          <button
            type="button"
            class="px-3 py-2.5 rounded-xl border text-left cursor-pointer transition-colors"
            :class="matchMode === 'simple'
              ? 'bg-gold/15 border-gold tx-ink'
              : 'tx-well tx-divider tx-muted hover:tx-ink'"
            @click="setMatchMode('simple')"
          >
            <p class="font-bold text-[11px]">Simple Match</p>
            <p class="text-[10px] mt-0.5 opacity-80">One match in a single lobby group</p>
          </button>
          <button
            type="button"
            class="px-3 py-2.5 rounded-xl border text-left cursor-pointer transition-colors"
            :class="matchMode === 'round_robin'
              ? 'bg-gold/15 border-gold tx-ink'
              : 'tx-well tx-divider tx-muted hover:tx-ink'"
            @click="setMatchMode('round_robin')"
          >
            <p class="font-bold text-[11px]">Round Robin</p>
            <p class="text-[10px] mt-0.5 opacity-80">One match from selected groups</p>
          </button>
        </div>

        <!-- SIMPLE MATCH FIELDS (create + edit) -->
        <template v-if="matchMode === 'simple'">
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">
              Lobby Group <span v-if="mode === 'create'" class="text-red-400">*</span>
            </label>
            <select
              v-if="mode === 'create'"
              v-model.number="matchForm.group_id"
              required
              class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold"
            >
              <option v-for="opt in allGroupOptions" :key="opt.id" :value="opt.id">
                {{ opt.label }}
              </option>
            </select>
            <div
              v-else
              class="w-full tx-well border tx-divider rounded-xl px-3.5 py-2.5 tx-muted cursor-not-allowed"
            >
              {{ selectedGroupOption?.label || context?.group?.name }}
            </div>
            <p v-if="matchForm.errors.group_id" class="text-red-400 text-[11px]">{{ matchForm.errors.group_id }}</p>
          </div>

          <div class="grid grid-cols-3 gap-3">
            <div class="space-y-1.5 col-span-1">
              <label class="block font-bold tx-muted">Match # <span class="text-red-400">*</span></label>
              <input v-model.number="matchForm.match_number" type="number" min="1" max="99" required class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink focus:outline-none focus:border-gold" />
              <p v-if="matchForm.errors.match_number" class="text-red-400 text-[11px]">{{ matchForm.errors.match_number }}</p>
            </div>
            <div class="space-y-1.5 col-span-2">
              <label class="block font-bold tx-muted">Match Name</label>
              <input v-model="matchForm.name" type="text" placeholder="e.g. Match 1" class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold" />
            </div>
          </div>
        </template>

        <!-- ROUND ROBIN: EDIT (multi-select groups on existing match) -->
        <template v-else-if="mode === 'edit'">
          <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-2">
              <label class="block font-bold tx-muted">Groups <span class="text-red-400">*</span></label>
              <button
                type="button"
                class="text-[10px] font-bold text-gold-light hover:underline cursor-pointer"
                :disabled="editGroupOptions.length === 0"
                @click="selectAllEditGroups"
              >
                Select all
              </button>
            </div>
            <div
              v-if="editGroupOptions.length === 0"
              class="rounded-xl border border-dashed tx-divider tx-well px-3 py-3 text-[11px] tx-subtle"
            >
              No lobby groups found in this round.
            </div>
            <div v-else class="max-h-40 overflow-y-auto rounded-xl border tx-divider tx-well p-2 space-y-1">
              <label
                v-for="opt in editGroupOptions"
                :key="opt.id"
                class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:tx-elevated/60 cursor-pointer"
              >
                <input
                  type="checkbox"
                  class="rounded tx-panel tx-divider text-gold-light"
                  :checked="isEditGroupSelected(opt.id)"
                  @change="toggleEditGroup(opt.id, $event.target.checked)"
                />
                <span class="tx-ink font-semibold">{{ opt.name }}</span>
                <span class="text-[10px] tx-subtle ml-auto">{{ opt.teamCount }} team{{ opt.teamCount === 1 ? '' : 's' }}</span>
              </label>
            </div>
            <p v-if="matchForm.errors.group_ids" class="text-red-400 text-[11px]">{{ matchForm.errors.group_ids }}</p>
            <p class="text-[10px] tx-subtle">
              Selected groups are used for slotting and results.
            </p>
          </div>

          <div class="grid grid-cols-3 gap-3">
            <div class="space-y-1.5 col-span-1">
              <label class="block font-bold tx-muted">Match # <span class="text-red-400">*</span></label>
              <input v-model.number="matchForm.match_number" type="number" min="1" max="99" required class="w-full tx-well rounded-xl px-3 py-2.5 tx-ink focus:outline-none focus:border-gold" />
              <p v-if="matchForm.errors.match_number" class="text-red-400 text-[11px]">{{ matchForm.errors.match_number }}</p>
            </div>
            <div class="space-y-1.5 col-span-2">
              <label class="block font-bold tx-muted">Match Name</label>
              <input v-model="matchForm.name" type="text" placeholder="e.g. Match 1" class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold" />
            </div>
          </div>
        </template>

        <!-- ROUND ROBIN: CREATE -->
        <template v-else>
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">Round <span class="text-red-400">*</span></label>
            <select
              v-model.number="rrForm.round_id"
              required
              class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink focus:outline-none focus:border-gold"
            >
              <option disabled value="">Select round</option>
              <option v-for="opt in allRoundOptions" :key="opt.id" :value="opt.id">
                {{ opt.label }}
              </option>
            </select>
            <p v-if="rrForm.errors.round_id" class="text-red-400 text-[11px]">{{ rrForm.errors.round_id }}</p>
          </div>

          <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-2">
              <label class="block font-bold tx-muted">Groups <span class="text-red-400">*</span></label>
              <button
                type="button"
                class="text-[10px] font-bold text-gold-light hover:underline cursor-pointer"
                :disabled="rrGroupOptions.length === 0"
                @click="selectAllRrGroups"
              >
                Select all
              </button>
            </div>
            <div
              v-if="rrGroupOptions.length === 0"
              class="rounded-xl border border-dashed tx-divider tx-well px-3 py-3 text-[11px] tx-subtle"
            >
              Choose a round that has lobby groups.
            </div>
            <div v-else class="max-h-40 overflow-y-auto rounded-xl border tx-divider tx-well p-2 space-y-1">
              <label
                v-for="opt in rrGroupOptions"
                :key="opt.id"
                class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:tx-elevated/60 cursor-pointer"
              >
                <input
                  v-model="rrForm.group_ids"
                  type="checkbox"
                  :value="opt.id"
                  class="rounded tx-panel tx-divider text-gold-light"
                />
                <span class="tx-ink font-semibold">{{ opt.name }}</span>
                <span class="text-[10px] tx-subtle ml-auto">{{ opt.teamCount }} team{{ opt.teamCount === 1 ? '' : 's' }}</span>
              </label>
            </div>
            <p v-if="rrForm.errors.group_ids" class="text-red-400 text-[11px]">{{ rrForm.errors.group_ids }}</p>
          </div>

          <div class="rounded-xl border tx-divider tx-well px-3 py-2.5 text-[11px] tx-muted space-y-1">
            <p>
              Creates
              <strong class="tx-ink">1 match</strong>
              with
              <strong class="tx-ink">{{ rrPreview.teamCount }}</strong>
              unique squad(s) auto-slotted.
            </p>
            <p v-if="rrPreview.teamCount < 1" class="text-amber-500">
              Seed at least one team across the selected groups.
            </p>
            <p v-else>
              Use lineup to adjust slots and submit results for this match.
            </p>
          </div>
        </template>

        <div class="space-y-1.5">
          <label class="block font-bold tx-muted">Map / Arena</label>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 mb-1.5">
            <button
              v-for="mapName in popularMaps"
              :key="mapName"
              type="button"
              @click="activeMapModel = mapName"
              :class="[
                'py-1 px-1.5 text-[10px] font-bold rounded-lg border cursor-pointer',
                activeMapModel === mapName ? 'tx-gold-btn-flat border border-gold/60' : 'tx-well tx-divider tx-muted hover:tx-ink'
              ]"
            >
              {{ mapName }}
            </button>
          </div>
          <input v-model="activeMapModel" type="text" placeholder="Custom map name" class="w-full tx-well rounded-xl px-3.5 py-2 tx-ink text-[11px]" />
        </div>

        <div class="space-y-1.5">
          <label class="block font-bold tx-muted">Scheduled Date & Time</label>
          <input v-model="activeScheduledAtModel" type="datetime-local" style="color-scheme: dark;" @click="openPicker($event)" class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink cursor-pointer" />
        </div>

        <template v-if="mode === 'edit' || matchMode === 'simple'">
          <div class="space-y-1.5">
            <label class="block font-bold tx-muted">Match Status</label>
            <select v-model="matchForm.status" class="w-full tx-well rounded-xl px-3.5 py-2.5 tx-ink">
              <option v-for="st in matchStatusOptions" :key="st.value" :value="st.value">{{ st.label }}</option>
            </select>
          </div>

          <div class="p-3.5 rounded-xl tx-well space-y-3">
            <div class="flex items-center justify-between gap-2">
              <span class="font-bold tx-ink flex items-center gap-1.5">
                <i class="bi bi-key-fill text-amber-400"></i>
                Lobby Room Credentials
              </span>
              <span class="text-[10px] tx-subtle">Shown only to slotted/checked-in squads when published</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="space-y-1">
                <label class="block text-[11px] font-semibold tx-muted">Custom Room ID</label>
                <input
                  v-model="matchForm.room_id"
                  type="text"
                  maxlength="64"
                  placeholder="e.g. 4829104"
                  class="w-full tx-panel rounded-xl px-3 py-2 font-mono tx-ink placeholder-zinc-600 focus:outline-none focus:border-gold"
                />
              </div>

              <div class="space-y-1">
                <label class="block text-[11px] font-semibold tx-muted">Room Password</label>
                <input
                  v-model="matchForm.room_password"
                  type="text"
                  maxlength="64"
                  placeholder="e.g. TX99"
                  class="w-full tx-panel rounded-xl px-3 py-2 font-mono tx-ink placeholder-zinc-600 focus:outline-none focus:border-gold"
                />
              </div>
            </div>

            <label class="inline-flex items-center gap-2 text-[11px] tx-muted cursor-pointer">
              <input v-model="matchForm.publish_room" type="checkbox" class="rounded tx-panel tx-divider text-gold-light" />
              <span>Publish room ID &amp; password to eligible slotted squads</span>
            </label>
          </div>
        </template>

        <div class="flex justify-end gap-2 pt-3 border-t tx-divider">
          <button type="button" @click="emit('close')" class="px-4 py-2 rounded-xl tx-elevated tx-muted font-bold cursor-pointer">Cancel</button>
          <button
            type="submit"
            :disabled="matchSubmitDisabled"
            class="px-4 py-2 rounded-xl tx-gold-btn-flat font-bold cursor-pointer disabled:opacity-50"
          >
            <template v-if="mode === 'create' && matchMode === 'round_robin'">
              {{ rrForm.processing ? 'Creating…' : `Create Match (${rrPreview.teamCount || 0} squads)` }}
            </template>
            <template v-else>
              {{ matchForm.processing ? 'Saving…' : (mode === 'create' ? 'Schedule Match' : 'Save Changes') }}
            </template>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import {
  defaultMatchStatuses,
  defaultStageTypes,
  defaultStatuses,
  getGroups,
  getMatches,
  getRounds,
  openPicker,
  popularMaps,
  toDatetimeLocal,
} from './tournamentHelpers';

const props = defineProps({
  modalType: { type: String, default: null }, // 'stage' | 'round' | 'group' | 'match' | null
  mode: { type: String, default: 'create' },
  context: { type: Object, default: () => ({}) },
  tournamentId: { type: Number, required: true },
  stages: { type: Array, default: () => [] },
  metadata: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['close']);

const stageTypeOptions = computed(() => props.metadata?.stage_types?.length ? props.metadata.stage_types : defaultStageTypes);
const stageStatusOptions = computed(() => props.metadata?.stage_statuses?.length ? props.metadata.stage_statuses : defaultStatuses);
const roundStatusOptions = computed(() => props.metadata?.round_statuses?.length ? props.metadata.round_statuses : defaultStatuses);
const groupStatusOptions = computed(() => props.metadata?.group_statuses?.length ? props.metadata.group_statuses : defaultStatuses);
const matchStatusOptions = computed(() => props.metadata?.match_statuses?.length ? props.metadata.match_statuses : defaultMatchStatuses);

const matchMode = ref('simple'); // 'simple' | 'round_robin'

const stageForm = useForm({ tournament_id: null, stage_id: null, name: '', description: '', stage_type: 'qualifier', order: 1, status: 'pending', start_at: '', end_at: '' });
const roundForm = useForm({ stage_id: null, round_id: null, name: '', description: '', round_number: 1, number_of_groups: 1, status: 'pending', start_at: '', end_at: '' });
const groupForm = useForm({ round_id: null, group_id: null, name: '', description: '', display_order: 1, status: 'pending', start_at: '', end_at: '' });
const matchForm = useForm({
  group_id: null,
  group_ids: [],
  match_id: null,
  match_number: 1,
  name: '',
  map: 'Erangel',
  scheduled_at: '',
  status: 'scheduled',
  room_id: '',
  room_password: '',
  publish_room: false,
});
const rrForm = useForm({
  round_id: '',
  group_ids: [],
  host_group_id: null,
  map: 'Erangel',
  scheduled_at: '',
});

const allGroupOptions = computed(() => {
  const options = [];
  for (const s of props.stages || []) {
    for (const r of getRounds(s)) {
      for (const g of getGroups(r)) {
        options.push({
          id: Number(g.id),
          label: `${s.name} → ${r.name} → ${g.name}`,
          group: g,
        });
      }
    }
  }
  return options;
});

const allRoundOptions = computed(() => {
  const options = [];
  for (const s of props.stages || []) {
    for (const r of getRounds(s)) {
      options.push({
        id: Number(r.id),
        label: `${s.name} → ${r.name}`,
        round: r,
      });
    }
  }
  return options;
});

const rrGroupOptions = computed(() => {
  const roundId = Number(rrForm.round_id);
  if (!roundId) return [];
  const roundOpt = allRoundOptions.value.find((opt) => opt.id === roundId);
  if (!roundOpt) return [];
  return getGroups(roundOpt.round).map((g) => ({
    id: Number(g.id),
    name: g.name,
    teamCount: Array.isArray(g.teams) ? g.teams.length : Number(g.teams_count || 0),
    teamIds: Array.isArray(g.teams) ? g.teams.map((t) => Number(t.id)) : [],
  }));
});

const editGroupOptions = computed(() => {
  const hostId = Number(matchForm.group_id);
  if (!hostId) return [];
  const hostOpt = allGroupOptions.value.find((opt) => opt.id === hostId);
  const roundId = Number(hostOpt?.group?.round_id || contextRoundId.value || 0);
  if (!roundId) return [];
  const roundOpt = allRoundOptions.value.find((opt) => opt.id === roundId);
  if (!roundOpt) return [];
  return getGroups(roundOpt.round).map((g) => ({
    id: Number(g.id),
    name: g.name,
    teamCount: Array.isArray(g.teams) ? g.teams.length : Number(g.teams_count || 0),
  }));
});

const contextRoundId = computed(() => {
  const ctx = props.context || {};
  return Number(ctx?.round?.id || ctx?.group?.round_id || 0) || null;
});

const rrPreview = computed(() => {
  const selected = new Set(
    (rrForm.group_ids || []).map((id) => Number(id)),
  );
  const teamIds = new Set();
  rrGroupOptions.value.forEach((opt) => {
    if (!selected.has(opt.id)) return;
    (opt.teamIds || []).forEach((id) => teamIds.add(id));
  });
  return { teamCount: teamIds.size, matchCount: teamIds.size >= 1 ? 1 : 0 };
});

const selectedGroupOption = computed(() =>
  allGroupOptions.value.find((opt) => opt.id === Number(matchForm.group_id)) || null,
);

const activeMapModel = computed({
  get: () => (matchMode.value === 'round_robin' && props.mode === 'create' ? rrForm.map : matchForm.map),
  set: (value) => {
    if (matchMode.value === 'round_robin' && props.mode === 'create') rrForm.map = value;
    else matchForm.map = value;
  },
});

const activeScheduledAtModel = computed({
  get: () => (matchMode.value === 'round_robin' && props.mode === 'create' ? rrForm.scheduled_at : matchForm.scheduled_at),
  set: (value) => {
    if (matchMode.value === 'round_robin' && props.mode === 'create') rrForm.scheduled_at = value;
    else matchForm.scheduled_at = value;
  },
});

const matchSubmitDisabled = computed(() => {
  if (props.mode === 'create' && matchMode.value === 'round_robin') {
    return rrForm.processing || !rrForm.round_id || (rrForm.group_ids || []).length === 0 || rrPreview.value.matchCount < 1;
  }
  if (props.mode === 'edit' && matchMode.value === 'round_robin') {
    return matchForm.processing || (matchForm.group_ids || []).length === 0;
  }
  return matchForm.processing;
});

function setMatchMode(nextMode) {
  matchMode.value = nextMode;
  if (props.mode !== 'edit') return;

  const hostId = Number(matchForm.group_id || 0);
  if (nextMode === 'simple') {
    matchForm.group_ids = hostId > 0 ? [hostId] : [];
    return;
  }

  const current = (matchForm.group_ids || []).map((id) => Number(id)).filter((id) => id > 0);
  if (current.length === 0 && hostId > 0) {
    matchForm.group_ids = [hostId];
  }
}

function selectAllRrGroups() {
  rrForm.group_ids = rrGroupOptions.value.map((opt) => opt.id);
}

function selectAllEditGroups() {
  matchForm.group_ids = editGroupOptions.value.map((opt) => Number(opt.id));
}

function isEditGroupSelected(groupId) {
  const id = Number(groupId);
  return (matchForm.group_ids || []).some((value) => Number(value) === id);
}

function toggleEditGroup(groupId, checked) {
  const id = Number(groupId);
  const current = (matchForm.group_ids || []).map((value) => Number(value)).filter((value) => value > 0);
  if (checked) {
    if (!current.includes(id)) current.push(id);
  } else {
    matchForm.group_ids = current.filter((value) => value !== id);
    return;
  }
  matchForm.group_ids = current;
}

function resolveMatchGroupIds(match, hostGroupId) {
  const fromMatch = Array.isArray(match?.group_ids)
    ? match.group_ids.map((id) => Number(id)).filter((id) => id > 0)
    : [];
  if (fromMatch.length > 0) {
    return [...new Set(fromMatch)];
  }
  const host = Number(hostGroupId || match?.group_id || 0);
  return host > 0 ? [host] : [];
}

const nextMatchNumberForGroup = (group) => {
  const matches = getMatches(group);
  return matches.length ? Math.max(...matches.map((m) => Number(m.match_number) || 0)) + 1 : 1;
};

watch(
  () => matchForm.group_id,
  (newGroupId, oldGroupId) => {
    if (props.modalType !== 'match' || props.mode !== 'create' || !newGroupId || newGroupId === oldGroupId) {
      return;
    }
    matchForm.group_ids = [Number(newGroupId)];
    const targetOption = allGroupOptions.value.find((opt) => opt.id === Number(newGroupId));
    if (!targetOption) return;
    const nextNum = nextMatchNumberForGroup(targetOption.group);
    matchForm.match_number = nextNum;
    if (!matchForm.name || /^Match \d+$/.test(matchForm.name.trim())) {
      matchForm.name = `Match ${nextNum}`;
    }
  },
);

watch(
  () => [props.modalType, props.mode, props.context],
  ([type, mode, ctx]) => {
    if (!type) return;

    if (type === 'stage') {
      stageForm.clearErrors();
      if (mode === 'edit' && ctx?.stage) {
        Object.assign(stageForm, {
          tournament_id: props.tournamentId,
          stage_id: ctx.stage.id,
          name: ctx.stage.name,
          description: ctx.stage.description || '',
          stage_type: ctx.stage.stage_type,
          order: ctx.stage.order,
          status: ctx.stage.status,
          start_at: toDatetimeLocal(ctx.stage.start_at),
          end_at: toDatetimeLocal(ctx.stage.end_at),
        });
      } else {
        const nextOrder = props.stages.length ? Math.max(...props.stages.map((s) => Number(s.order) || 0)) + 1 : 1;
        Object.assign(stageForm, {
          tournament_id: props.tournamentId,
          stage_id: null,
          name: `Stage ${nextOrder}`,
          description: '',
          stage_type: 'qualifier',
          order: nextOrder,
          status: 'pending',
          start_at: '',
          end_at: '',
        });
      }
    } else if (type === 'round') {
      roundForm.clearErrors();
      const stage = ctx?.stage;
      if (mode === 'edit' && ctx?.round) {
        Object.assign(roundForm, {
          stage_id: stage?.id,
          round_id: ctx.round.id,
          name: ctx.round.name,
          description: ctx.round.description || '',
          round_number: ctx.round.round_number,
          number_of_groups: ctx.round.number_of_groups,
          status: ctx.round.status,
          start_at: toDatetimeLocal(ctx.round.start_at),
          end_at: toDatetimeLocal(ctx.round.end_at),
        });
      } else {
        const rounds = getRounds(stage);
        const nextNum = rounds.length ? Math.max(...rounds.map((r) => Number(r.round_number) || 0)) + 1 : 1;
        Object.assign(roundForm, {
          stage_id: stage?.id,
          round_id: null,
          name: `Round ${nextNum}`,
          description: '',
          round_number: nextNum,
          number_of_groups: 2,
          status: 'pending',
          start_at: '',
          end_at: '',
        });
      }
    } else if (type === 'group') {
      groupForm.clearErrors();
      const round = ctx?.round;
      if (mode === 'edit' && ctx?.group) {
        Object.assign(groupForm, {
          round_id: round?.id,
          group_id: ctx.group.id,
          name: ctx.group.name,
          description: ctx.group.description || '',
          display_order: ctx.group.display_order,
          status: ctx.group.status,
          start_at: toDatetimeLocal(ctx.group.start_at),
          end_at: toDatetimeLocal(ctx.group.end_at),
        });
      } else {
        const groups = getGroups(round);
        const nextOrder = groups.length ? Math.max(...groups.map((g) => Number(g.display_order) || 0)) + 1 : 1;
        const letter = String.fromCharCode(64 + nextOrder);
        Object.assign(groupForm, {
          round_id: round?.id,
          group_id: null,
          name: `Group ${nextOrder <= 26 ? letter : nextOrder}`,
          description: '',
          display_order: nextOrder,
          status: 'pending',
          start_at: '',
          end_at: '',
        });
      }
    } else if (type === 'match') {
      matchForm.clearErrors();
      rrForm.clearErrors();
      matchMode.value = 'simple';
      const fallbackGroup = allGroupOptions.value[0]?.group || null;
      const group = ctx?.group || fallbackGroup;
      if (mode === 'edit' && ctx?.match) {
        const hostId = group?.id ? Number(group.id) : Number(ctx.match.group_id || 0);
        const linkedIds = resolveMatchGroupIds(ctx.match, hostId);
        const matchType = String(ctx.match.match_type || 'simple') === 'round_robin'
          ? 'round_robin'
          : 'simple';
        matchMode.value = matchType;
        Object.assign(matchForm, {
          group_id: hostId || null,
          group_ids: linkedIds,
          match_id: ctx.match.id,
          match_number: ctx.match.match_number,
          name: ctx.match.name || '',
          map: ctx.match.map || 'Erangel',
          scheduled_at: toDatetimeLocal(ctx.match.scheduled_at),
          status: ctx.match.status,
          room_id: ctx.match.room_id || '',
          room_password: ctx.match.room_password || '',
          publish_room: Boolean(ctx.match.room_published_at),
        });
      } else {
        const nextNum = nextMatchNumberForGroup(group);
        const hostId = group?.id ? Number(group.id) : null;
        Object.assign(matchForm, {
          group_id: hostId,
          group_ids: hostId ? [hostId] : [],
          match_id: null,
          match_number: nextNum,
          name: `Match ${nextNum}`,
          map: 'Erangel',
          scheduled_at: '',
          status: 'scheduled',
          room_id: '',
          room_password: '',
          publish_room: false,
        });

        const preferredRoundId = ctx?.round?.id
          || ctx?.group?.round_id
          || allRoundOptions.value[0]?.id
          || '';
        Object.assign(rrForm, {
          round_id: preferredRoundId ? Number(preferredRoundId) : '',
          group_ids: group?.id ? [Number(group.id)] : [],
          host_group_id: group?.id ? Number(group.id) : null,
          map: 'Erangel',
          scheduled_at: '',
        });
      }
    }
  },
  { immediate: true }
);

watch(
  () => rrForm.round_id,
  (roundId, oldRoundId) => {
    if (!roundId || roundId === oldRoundId) return;
    const validIds = new Set(rrGroupOptions.value.map((opt) => opt.id));
    rrForm.group_ids = (rrForm.group_ids || []).filter((id) => validIds.has(Number(id)));
    if (rrForm.group_ids.length === 0 && rrGroupOptions.value.length > 0) {
      rrForm.group_ids = [rrGroupOptions.value[0].id];
    }
    rrForm.host_group_id = rrForm.group_ids[0] || null;
  },
);

const normalizeOptionalFields = (data) => ({
  ...data,
  description: data.description?.trim() ? data.description.trim() : null,
  start_at: data.start_at || null,
  end_at: data.end_at || null,
});

const submitStage = () => {
  const opts = { preserveState: true, preserveScroll: true, onSuccess: () => emit('close') };
  const req = stageForm.transform(normalizeOptionalFields);
  if (props.mode === 'create') req.post('/organizer/stages', opts);
  else req.put('/organizer/stages', opts);
};

const submitRound = () => {
  const opts = { preserveState: true, preserveScroll: true, onSuccess: () => emit('close') };
  const req = roundForm.transform(normalizeOptionalFields);
  if (props.mode === 'create') req.post('/organizer/rounds', opts);
  else req.put('/organizer/rounds', opts);
};

const submitGroup = () => {
  const opts = { preserveState: true, preserveScroll: true, onSuccess: () => emit('close') };
  const req = groupForm.transform(normalizeOptionalFields);
  if (props.mode === 'create') req.post('/organizer/groups', opts);
  else req.put('/organizer/groups', opts);
};

const submitMatch = () => {
  const opts = {
    preserveState: true,
    preserveScroll: true,
    onSuccess: () => emit('close'),
  };

  if (props.mode === 'create' && matchMode.value === 'round_robin') {
    rrForm
      .transform((data) => ({
        round_id: Number(data.round_id),
        group_ids: (data.group_ids || []).map((id) => Number(id)),
        host_group_id: (data.group_ids || [])[0] ? Number(data.group_ids[0]) : null,
        map: data.map || null,
        scheduled_at: data.scheduled_at || null,
      }))
      .post('/organizer/matches/round-robin', opts);
    return;
  }

  if (props.mode === 'edit') {
    const hostId = Number(matchForm.group_id || 0);
    const nextType = matchMode.value === 'round_robin' ? 'round_robin' : 'simple';
    let groupIds = [...new Set(
      (matchForm.group_ids || []).map((id) => Number(id)).filter((id) => id > 0),
    )];

    if (nextType === 'simple') {
      groupIds = hostId > 0 ? [hostId] : groupIds.slice(0, 1);
    }

    if (groupIds.length === 0) {
      matchForm.setError('group_ids', 'Select at least one lobby group.');
      return;
    }

    matchForm
      .transform((data) => ({
        match_id: Number(data.match_id),
        match_number: Number(data.match_number),
        name: data.name || null,
        map: data.map || null,
        room_id: data.room_id || null,
        room_password: data.room_password || null,
        publish_room: Boolean(data.publish_room),
        scheduled_at: data.scheduled_at || null,
        status: data.status,
        match_type: nextType,
        group_ids: groupIds,
      }))
      .put('/organizer/matches', opts);
    return;
  }

  matchForm
    .transform((data) => ({
      ...data,
      name: data.name || null,
      map: data.map || null,
      room_id: data.room_id || null,
      room_password: data.room_password || null,
      publish_room: Boolean(data.publish_room),
      scheduled_at: data.scheduled_at || null,
      group_ids: undefined,
    }))
    .post('/organizer/matches', opts);
};
</script>

