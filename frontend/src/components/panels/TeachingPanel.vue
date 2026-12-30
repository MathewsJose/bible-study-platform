<template>
  <aside
    id="church-teachings-panel"
    class="panel-surface overflow-hidden"
    :class="fullscreen ? 'mx-auto flex h-[calc(100dvh-2rem)] w-full max-w-none flex-col' : 'xl:flex xl:h-full xl:min-h-0 xl:flex-col'"
  >
    <div class="border-b border-[var(--stroke)] px-4 py-4 xl:flex-none">
      <div class="flex items-start justify-between gap-4">
        <div>
          <p class="text-xs font-semibold uppercase tracking-[0.26em] text-[var(--accent)]">Church Teachings</p>
          <h2 class="mt-1.5 text-lg font-semibold text-slate-900 dark:text-slate-100">Interpretation & Doctrine</h2>
        </div>
        <div class="flex shrink-0 items-center gap-2">
          <span
            v-if="teachingsStore.refreshing"
            class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-slate-600 dark:bg-slate-800 dark:text-slate-300"
          >
            Updating
          </span>
          <button
            type="button"
            class="soft-ring grid h-8 w-8 place-items-center rounded-lg text-slate-500 transition hover:bg-rose-50 hover:text-rose-900 dark:hover:bg-rose-950/40 dark:hover:text-rose-200"
            :aria-label="fullscreen ? 'Exit Church Teachings full screen' : 'Open Church Teachings full screen'"
            aria-controls="church-teachings-panel"
            :aria-pressed="fullscreen"
            :title="fullscreen ? 'Exit full screen' : 'Open full screen'"
            @click="$emit('toggle-fullscreen')"
          >
            <svg v-if="!fullscreen" aria-hidden="true" viewBox="0 0 20 20" fill="none" class="h-5 w-5">
              <path d="M7 3H4a1 1 0 0 0-1 1v3m10-4h3a1 1 0 0 1 1 1v3M3 13v3a1 1 0 0 0 1 1h3m10-4v3a1 1 0 0 1-1 1h-3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <svg v-else aria-hidden="true" viewBox="0 0 20 20" fill="none" class="h-5 w-5">
              <path d="M7 3v3a1 1 0 0 1-1 1H3m14 0h-3a1 1 0 0 1-1-1V3M3 13h3a1 1 0 0 1 1 1v3m10-4h-3a1 1 0 0 0-1 1v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </button>
          <button
            type="button"
            class="soft-ring grid h-8 w-8 place-items-center rounded-lg text-slate-500 transition hover:bg-rose-50 hover:text-rose-900 dark:hover:bg-rose-950/40 dark:hover:text-rose-200"
            aria-label="Collapse Church Teachings"
            aria-controls="church-teachings-panel"
            aria-expanded="true"
            title="Collapse Church Teachings"
            @click="$emit('collapse')"
          >
            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="h-5 w-5">
              <path d="m8 4 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </button>
        </div>
      </div>
      <p class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">
        Theological interpretation and doctrinal commentary for the selected passage.
      </p>
    </div>

    <div class="reader-panel-scrollbar" :class="fullscreen ? 'min-h-0 flex-1 overflow-y-auto px-4 py-4' : 'overflow-y-auto px-4 py-4 xl:min-h-0 xl:flex-1'">
      <Transition name="content-swap" mode="out-in">
        <div :key="contentKey">
          <AppLoader v-if="teachingsStore.loading" message="Collecting commentary..." />
          <div v-else-if="teachingsStore.error && !teachingsStore.items.length" class="space-y-3">
            <AppError :message="teachingsStore.error" />
            <button
              type="button"
              class="soft-ring rounded-lg bg-rose-900 px-3 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-white"
              @click="teachingsStore.retry"
            >
              Retry
            </button>
          </div>
          <EmptyState
            v-else-if="!hasVerseSelected && !teachingsStore.references.length && !teachingsStore.items.length"
            message="Select a verse to populate this teaching panel."
          />
          <p v-else-if="!teachingsStore.references.length && !teachingsStore.items.length" class="rounded-xl border border-dashed border-[var(--stroke)] px-3.5 py-3 text-sm leading-6 text-slate-500 dark:text-slate-400" role="status">
            No source-backed teaching records match this passage.
          </p>
          <div v-else class="space-y-2.5">
            <div
              v-if="teachingsStore.error"
              class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-sm leading-6 text-rose-950 dark:border-rose-900/70 dark:bg-rose-950/30 dark:text-rose-100"
            >
              <div class="flex flex-col gap-2">
                <span>Could not refresh teachings: {{ teachingsStore.error }}</span>
                <button
                  type="button"
                  class="soft-ring w-fit rounded-lg bg-rose-900 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.16em] text-white"
                  @click="teachingsStore.retry"
                >
                  Retry
                </button>
              </div>
            </div>
            <article
              v-for="(item, index) in teachingsStore.items"
              :key="`teaching-note-${index}`"
              class="rounded-xl border border-[var(--stroke)] bg-white p-3.5 dark:bg-slate-800/80"
            >
              <span
                class="mb-2 inline-flex h-7 w-7 items-center justify-center rounded-lg bg-[var(--accent-soft)] text-[var(--accent)]"
                role="img"
                aria-label="Church teaching note"
                title="Church teaching note"
              >
                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" class="h-4 w-4">
                  <path d="M10 5.25C8.55 4.12 6.35 3.75 3 4.25v11c3.35-.5 5.55-.13 7 1 1.45-1.13 3.65-1.5 7-1v-11c-3.35-.5-5.55-.13-7 1Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                  <path d="M10 5.5v10.5M13 8h3m-1.5-1.5v3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </span>
              <p
                class="whitespace-pre-wrap leading-6 text-slate-700 dark:text-slate-200"
                :style="{ fontSize: `${0.875 * uiStore.readerTextScale}rem` }"
              >
                {{ item }}
              </p>
              <SourceReferences v-if="teachingsStore.itemSources[index]?.length" class="mt-3" :references="teachingsStore.itemSources[index]" />
            </article>
          </div>
        </div>
      </Transition>
    </div>
  </aside>
</template>

<script setup>
import { computed } from 'vue';
import { storeToRefs } from 'pinia';
import { useTeachingsStore } from '../../stores/teachingsStore';
import { useSelectionStore } from '../../stores/selectionStore';
import { useUiStore } from '../../stores/uiStore';
import AppLoader from '../common/AppLoader.vue';
import AppError from '../common/AppError.vue';
import EmptyState from '../common/EmptyState.vue';
import SourceReferences from '../common/SourceReferences.vue';

const teachingsStore = useTeachingsStore();
const uiStore = useUiStore();
defineProps({ fullscreen: { type: Boolean, default: false } });
defineEmits(['collapse', 'toggle-fullscreen']);
const selectionStore = useSelectionStore();
const { selectedBook, selectedChapter, selectedVerse, hasVerseSelected } = storeToRefs(selectionStore);
const contentKey = computed(() =>
  `${selectedBook.value}:${selectedChapter.value}:${selectedVerse.value ?? 'chapter'}:${teachingsStore.items.length}:${teachingsStore.references.length}:${teachingsStore.loading}`
);
</script>
