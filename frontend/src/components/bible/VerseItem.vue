<template>
  <button
    type="button"
    class="soft-ring block w-full rounded-xl px-2 py-1.5 text-left transition"
    :class="selected ? 'verse-focus bg-blue-50 dark:bg-slate-700/70' : 'hover:bg-slate-50 dark:hover:bg-slate-800/80'"
    @click="$emit('select', verse.verse)"
  >
    <span
      class="scripture-font leading-[2.05] text-slate-800 dark:text-slate-100"
      :style="{ fontSize: `${1.08 * uiStore.readerTextScale}rem` }"
    >
      <span
        class="mr-2 inline-flex min-w-7 align-top text-sm font-semibold not-italic"
        :class="selected ? 'text-[var(--accent)]' : 'text-slate-400 dark:text-slate-500'"
        :style="{ fontSize: `${0.875 * uiStore.readerTextScale}rem` }"
      >
        {{ verse.verse }}
      </span>
      <span>{{ verse.text }}</span>
    </span>
  </button>
</template>

<script setup>
import { useUiStore } from '../../stores/uiStore';

defineProps({
  verse: {
    type: Object,
    required: true,
  },
  selected: {
    type: Boolean,
    default: false,
  },
});

defineEmits(['select']);

const uiStore = useUiStore();
</script>
