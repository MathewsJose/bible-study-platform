<template>
  <header
    class="panel-surface sticky top-4 z-40 mx-auto flex w-full shrink-0 flex-col gap-3 px-4 py-3 lg:flex-row lg:items-center lg:justify-between"
    :class="wide ? 'max-w-none' : 'max-w-[1500px]'"
  >
    <h1 class="text-lg font-semibold tracking-tight text-slate-900">
      Holy Bible Study Platform
    </h1>

    <div class="flex flex-wrap items-end gap-2">
      <NuxtLink
        to="/ask"
        class="soft-ring inline-flex h-10 items-center rounded-xl border border-[var(--stroke)] bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:bg-slate-950 dark:text-slate-200 dark:hover:bg-slate-900"
      >
        Ask AI
      </NuxtLink>

      <label class="min-w-[220px]">
        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.22em] text-slate-500">Book</span>
        <ReaderSelect
          v-model="selectedBookModel"
          aria-label="Book, grouped by testament"
          :groups="testaments"
        />
      </label>

      <label class="min-w-[140px]">
        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.22em] text-slate-500">Chapter</span>
        <ReaderSelect
          v-model="selectedChapterModel"
          aria-label="Chapter"
          :options="chapterOptions"
        />
      </label>

      <label class="min-w-[170px]">
        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.22em] text-slate-500">Version</span>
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
import { computed } from 'vue';
import { storeToRefs } from 'pinia';
import { useSelectionStore } from '../../stores/selectionStore';
import { BIBLE_TESTAMENTS, BIBLE_VERSION_OPTIONS } from '../../utils/constants';
import ReaderSelect from '../common/ReaderSelect.vue';

defineProps({ wide: { type: Boolean, default: false } });

const selectionStore = useSelectionStore();
const { chapterOptions } = storeToRefs(selectionStore);
const testaments = BIBLE_TESTAMENTS;
const versionOptions = BIBLE_VERSION_OPTIONS;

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
