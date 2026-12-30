<template>
  <header
    class="panel-surface sticky top-4 z-40 mx-auto flex w-full shrink-0 flex-col gap-3 px-4 py-3 lg:flex-row lg:items-center lg:justify-between"
    :class="wide ? 'max-w-none' : 'max-w-[1500px]'"
  >
    <h1 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-100">
      Holy Bible Study Platform
    </h1>

    <div class="flex flex-wrap items-end gap-2">
      <NuxtLink
        to="/ask"
        class="soft-ring inline-flex h-10 items-center rounded-xl border border-[var(--stroke)] bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:bg-slate-950 dark:text-slate-200 dark:hover:bg-slate-900"
      >
        Ask AI
      </NuxtLink>

      <div class="flex items-end gap-1.5" role="group" aria-label="Reader preferences">
        <button
          type="button"
          class="soft-ring inline-flex h-10 min-w-10 items-center justify-center gap-1.5 rounded-xl border border-[var(--stroke)] px-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 hover:text-rose-900 dark:bg-slate-950 dark:text-slate-200 dark:hover:bg-slate-900"
          :class="uiStore.ragSupplementEnabled ? 'border-rose-300 bg-rose-50 text-rose-900 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200' : 'bg-white'"
          role="switch"
          :aria-checked="uiStore.ragSupplementEnabled"
          aria-label="Supplement curated John notes with AI retrieval"
          title="AI notes: supplement curated John notes with retrieved sources"
          @click="uiStore.setRagSupplementEnabled(!uiStore.ragSupplementEnabled)"
        >
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="h-4 w-4">
            <path d="m12 2 1.65 6.35L20 10l-6.35 1.65L12 18l-1.65-6.35L4 10l6.35-1.65L12 2Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
            <path d="m19 15 .75 2.25L22 18l-2.25.75L19 21l-.75-2.25L16 18l2.25-.75L19 15Z" fill="currentColor" />
          </svg>
          <span>AI</span>
        </button>
        <button
          type="button"
          class="soft-ring inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[var(--stroke)] bg-white text-slate-600 transition hover:bg-slate-50 dark:bg-slate-950 dark:text-slate-200 dark:hover:bg-slate-900"
          role="switch"
          :aria-checked="uiStore.isDark"
          :aria-label="uiStore.isDark ? 'Turn dark mode off' : 'Turn dark mode on'"
          :title="uiStore.isDark ? 'Turn dark mode off' : 'Turn dark mode on'"
          @click="uiStore.setDarkMode(!uiStore.isDark)"
        >
          <svg v-if="!uiStore.isDark" aria-hidden="true" viewBox="0 0 24 24" fill="none" class="h-5 w-5">
            <path d="M20.2 15.1A8.3 8.3 0 0 1 8.9 3.8 8.5 8.5 0 1 0 20.2 15.1Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
          <svg v-else aria-hidden="true" viewBox="0 0 24 24" fill="none" class="h-5 w-5">
            <circle cx="12" cy="12" r="3.5" stroke="currentColor" stroke-width="1.7" />
            <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
          </svg>
        </button>
        <div class="flex h-10 items-center rounded-xl border border-[var(--stroke)] bg-white px-1 dark:bg-slate-950" role="group" aria-label="Reader text size">
          <button
            type="button"
            class="soft-ring grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-35 dark:text-slate-200 dark:hover:bg-slate-800"
            aria-label="Decrease reader text size"
            title="Decrease text size"
            :disabled="!uiStore.canDecreaseReaderText"
            @click="uiStore.adjustReaderTextSize(-1)"
          >
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="h-5 w-5"><path d="m5 18 5-12h2l5 12m-10-4h10m3-2h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </button>
          <button
            type="button"
            class="soft-ring grid h-8 w-8 place-items-center rounded-lg text-slate-600 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-35 dark:text-slate-200 dark:hover:bg-slate-800"
            aria-label="Increase reader text size"
            title="Increase text size"
            :disabled="!uiStore.canIncreaseReaderText"
            @click="uiStore.adjustReaderTextSize(1)"
          >
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="h-5 w-5"><path d="m5 18 5-12h2l5 12m-10-4h10m3-2h4m-2-2v4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
          </button>
        </div>
      </div>

      <label class="min-w-[220px]">
        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">Book</span>
        <ReaderSelect
          v-model="selectedBookModel"
          aria-label="Book, grouped by testament"
          :groups="testaments"
        />
      </label>

      <label class="min-w-[140px]">
        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">Chapter</span>
        <ReaderSelect
          v-model="selectedChapterModel"
          aria-label="Chapter"
          :options="chapterOptions"
        />
      </label>

      <label class="min-w-[170px]">
        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">Version</span>
        <ReaderSelect
          v-model="selectedVersionModel"
          aria-label="Version"
          :options="versionOptions"
        />
      </label>
    </div>
  </header>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import { storeToRefs } from 'pinia';
import { useSelectionStore } from '../../stores/selectionStore';
import { useUiStore } from '../../stores/uiStore';
import { BIBLE_TESTAMENTS, BIBLE_VERSION_OPTIONS } from '../../utils/constants';
import ReaderSelect from '../common/ReaderSelect.vue';

defineProps({ wide: { type: Boolean, default: false } });

const selectionStore = useSelectionStore();
const uiStore = useUiStore();
const { chapterOptions } = storeToRefs(selectionStore);
const testaments = BIBLE_TESTAMENTS;
const versionOptions = BIBLE_VERSION_OPTIONS;

onMounted(() => uiStore.loadReaderPreferences());

const selectedBookModel = computed({
  get: () => selectionStore.selectedBook,
  set: (value) => {
    selectionStore.setBook(value);
  },
});

const selectedChapterModel = computed({
  get: () => selectionStore.selectedChapter,
  set: (value) => {
    selectionStore.setChapter(value);
  },
});

const selectedVersionModel = computed({
  get: () => selectionStore.selectedVersion,
  set: (value) => {
    selectionStore.setVersion(value);
  },
});
</script>
