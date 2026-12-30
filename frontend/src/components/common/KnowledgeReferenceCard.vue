<template>
  <article class="rounded-xl border border-[var(--stroke)] bg-white p-4 dark:bg-slate-950">
    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[var(--accent)]">
      {{ display.sourceLabel }}
    </p>
    <h4 class="mt-2 font-semibold text-slate-900 dark:text-slate-100">
      {{ display.reference }}
    </h4>
    <p v-if="document?.title && document.title !== display.reference" class="mt-1 text-sm text-slate-500 dark:text-slate-400">
      {{ document.title }}
    </p>

    <p v-if="loading && !display.textAvailable" class="mt-3 text-sm text-slate-500 dark:text-slate-400" aria-live="polite">
      Loading source text…
    </p>
    <p v-if="display.textAvailable" class="mt-3 whitespace-pre-wrap text-sm leading-7 text-slate-700 dark:text-slate-200">
      {{ display.content }}
    </p>
    <a
      v-if="display.sourceUrl"
      :href="display.sourceUrl"
      target="_blank"
      rel="noopener noreferrer"
      class="mt-3 inline-flex text-sm font-medium text-blue-700 underline underline-offset-2 hover:text-blue-900 dark:text-blue-300 dark:hover:text-blue-200"
    >
      View source: {{ display.sourceArticleTitle || display.sourceLabel }}
    </a>
    <p v-if="loading && display.textAvailable" class="mt-2 text-xs text-slate-500 dark:text-slate-400" aria-live="polite">
      Checking source details…
    </p>
    <p v-if="!loading && !display.textAvailable" class="mt-3 text-sm font-medium text-slate-500 dark:text-slate-400" role="status">
      Source text unavailable.
    </p>

    <button
      v-if="selectable && referenceValue"
      type="button"
      class="soft-ring mt-3 rounded-lg border border-[var(--stroke)] px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-900"
      @click="$emit('open', referenceValue)"
    >
      Open source
    </button>
  </article>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { resolveKnowledgeReference } from '../../services/knowledgeAlphaService.js';
import { normalizeKnowledgeDocument, referenceDisplay } from '../../utils/knowledgeReferenceDisplay.js';

const props = defineProps({
  reference: {
    type: String,
    default: '',
  },
  source: {
    type: Object,
    default: null,
  },
  selectable: {
    type: Boolean,
    default: false,
  },
});

defineEmits(['open']);

const document = ref(null);
const loading = ref(false);
const requestSequence = ref(0);
const referenceValue = computed(() => props.reference || props.source?.reference || '');
const display = computed(() => referenceDisplay(document.value, referenceValue.value));

watch(
  () => [referenceValue.value, props.source],
  async ([reference, suppliedSource]) => {
    const requestId = ++requestSequence.value;
    document.value = suppliedSource || null;

    if (!reference) {
      loading.value = false;
      return;
    }

    const suppliedDisplay = referenceDisplay(suppliedSource, reference);
    if (suppliedDisplay.textAvailable && suppliedDisplay.sourceAvailable) {
      loading.value = false;
      return;
    }

    loading.value = true;

    try {
      const response = await resolveKnowledgeReference(reference);
      if (requestSequence.value === requestId) {
        const resolvedDocument = normalizeKnowledgeDocument(response);
        document.value = resolvedDocument
          ? {
              ...suppliedSource,
              ...resolvedDocument,
              content: typeof resolvedDocument.content === 'string' && resolvedDocument.content.trim()
                ? resolvedDocument.content
                : suppliedSource?.content,
            }
          : suppliedSource || null;
      }
    } catch {
      if (requestSequence.value === requestId) {
        document.value = null;
      }
    } finally {
      if (requestSequence.value === requestId) {
        loading.value = false;
      }
    }
  },
  { immediate: true }
);
</script>
