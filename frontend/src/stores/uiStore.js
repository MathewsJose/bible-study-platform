import { computed, ref, watch } from 'vue';
import { defineStore } from 'pinia';

const THEME_KEY = 'ui-theme';
const RAG_SUPPLEMENT_KEY = 'reader-rag-supplement';
const READER_TEXT_SIZE_KEY = 'reader-text-size';
const READER_TEXT_SIZE_LEVELS = [0.85, 1, 1.15, 1.3];

function resolveInitialTheme() {
  const savedTheme = globalThis.localStorage?.getItem(THEME_KEY);
  if (savedTheme === 'light' || savedTheme === 'dark') {
    return savedTheme;
  }

  return globalThis.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

export const useUiStore = defineStore('ui', () => {
  const theme = ref(resolveInitialTheme());
  const searchOpen = ref(false);
  const searchQuery = ref('');
  const searchFilter = ref('all');
  const activeVerse = ref(null);
  const ragSupplementEnabled = ref(false);
  const readerTextScale = ref(1);
  const toasts = ref([]);

  const isDark = computed(() => theme.value === 'dark');

  function applyTheme(nextTheme) {
    theme.value = nextTheme;
    if (typeof document !== 'undefined') {
      document.documentElement.classList.toggle('dark', nextTheme === 'dark');
      document.body.classList.toggle('dark', nextTheme === 'dark');
    }
  }

  function toggleTheme() {
    applyTheme(theme.value === 'dark' ? 'light' : 'dark');
  }

  function setDarkMode(enabled) {
    applyTheme(enabled ? 'dark' : 'light');
  }

  function openSearch() {
    searchOpen.value = true;
  }

  function closeSearch() {
    searchOpen.value = false;
  }

  function setSearchFilter(filter) {
    searchFilter.value = filter;
  }

  function loadReaderPreferences() {
    ragSupplementEnabled.value = globalThis.localStorage?.getItem(RAG_SUPPLEMENT_KEY) === 'true';
    const savedScale = Number(globalThis.localStorage?.getItem(READER_TEXT_SIZE_KEY));
    if (READER_TEXT_SIZE_LEVELS.includes(savedScale)) {
      readerTextScale.value = savedScale;
    }
  }

  function setRagSupplementEnabled(enabled) {
    ragSupplementEnabled.value = Boolean(enabled);
  }

  function adjustReaderTextSize(direction) {
    const currentIndex = READER_TEXT_SIZE_LEVELS.indexOf(readerTextScale.value);
    const nextIndex = Math.max(0, Math.min(READER_TEXT_SIZE_LEVELS.length - 1, currentIndex + direction));
    readerTextScale.value = READER_TEXT_SIZE_LEVELS[nextIndex];
  }

  function openVerseDrawer(payload) {
    activeVerse.value = payload;
  }

  function closeVerseDrawer() {
    activeVerse.value = null;
  }

  function pushToast(toast) {
    const id =
      globalThis.crypto?.randomUUID?.() ??
      `toast-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
    toasts.value.push({ id, type: 'info', duration: 2800, ...toast });

    const duration = toast.duration ?? 2800;
    globalThis.setTimeout(() => {
      dismissToast(id);
    }, duration);
  }

  function dismissToast(id) {
    toasts.value = toasts.value.filter((toast) => toast.id !== id);
  }

  watch(theme, (nextTheme) => {
    globalThis.localStorage?.setItem(THEME_KEY, nextTheme);
    applyTheme(nextTheme);
  }, { immediate: true });

  watch(ragSupplementEnabled, (enabled) => {
    globalThis.localStorage?.setItem(RAG_SUPPLEMENT_KEY, enabled ? 'true' : 'false');
  });

  watch(readerTextScale, (scale) => {
    globalThis.localStorage?.setItem(READER_TEXT_SIZE_KEY, String(scale));
  });

  return {
    theme,
    isDark,
    searchOpen,
    searchQuery,
    searchFilter,
    activeVerse,
    ragSupplementEnabled,
    readerTextScale,
    canDecreaseReaderText: computed(() => readerTextScale.value > READER_TEXT_SIZE_LEVELS[0]),
    canIncreaseReaderText: computed(() => readerTextScale.value < READER_TEXT_SIZE_LEVELS.at(-1)),
    readerTextSizeLabel: computed(() => ({
      0.85: 'Small',
      1: 'Normal',
      1.15: 'Large',
      1.3: 'Extra large',
    })[readerTextScale.value] || 'Normal'),
    toasts,
    toggleTheme,
    setDarkMode,
    openSearch,
    closeSearch,
    setSearchFilter,
    loadReaderPreferences,
    setRagSupplementEnabled,
    adjustReaderTextSize,
    openVerseDrawer,
    closeVerseDrawer,
    pushToast,
    dismissToast,
  };
});
