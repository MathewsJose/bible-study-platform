import { computed, watch } from 'vue';
import { storeToRefs } from 'pinia';
import { useBibleStore } from '../stores/bibleStore';
import { useHistoryStore } from '../stores/historyStore';
import { useTeachingsStore } from '../stores/teachingsStore';
import { useSelectionStore } from '../stores/selectionStore';

let stopSelectionWatch = null;

export function useReaderData() {
  const selectionStore = useSelectionStore();
  const bibleStore = useBibleStore();
  const historyStore = useHistoryStore();
  const teachingsStore = useTeachingsStore();

  const { selectedBook, selectedChapter, selectedVerse, selectedLanguage, selectedVersion } = storeToRefs(selectionStore);

  const selectionSnapshot = computed(() => ({
    book: selectedBook.value,
    chapter: selectedChapter.value,
    verse: selectedVerse.value,
    language: selectedLanguage.value,
    version: selectedVersion.value,
  }));

  async function syncSelection(currentSelection, previousSelection = null) {
    await syncSelectionFromSeparateEndpoints(currentSelection, previousSelection);
  }

  async function syncSelectionFromSeparateEndpoints(currentSelection, previousSelection = null) {
    const isPassageChange =
      !previousSelection ||
      currentSelection.book !== previousSelection.book ||
      currentSelection.chapter !== previousSelection.chapter ||
      currentSelection.language !== previousSelection.language ||
      currentSelection.version !== previousSelection.version;

    const requests = [
      historyStore.loadHistoricalData(
        currentSelection.book,
        currentSelection.chapter,
        currentSelection.verse,
        currentSelection.language,
        currentSelection.version
      ),
      teachingsStore.loadTeachingsData(
        currentSelection.book,
        currentSelection.chapter,
        currentSelection.verse,
        currentSelection.language,
        currentSelection.version
      ),
    ];

    if (isPassageChange) {
      requests.unshift(bibleStore.loadBibleContent(
        currentSelection.book,
        currentSelection.chapter,
        currentSelection.language,
        currentSelection.version
      ));
    }

    await Promise.all(requests);
  }

  async function ensureInitialData() {
    const currentSelection = selectionSnapshot.value;

    await syncSelection(currentSelection);
  }

  if (import.meta.client && stopSelectionWatch === null) {
    stopSelectionWatch = watch(
      [selectedBook, selectedChapter, selectedVerse, selectedLanguage, selectedVersion],
      async (currentValues, previousValues) => {
        const currentSelection = {
          book: currentValues[0],
          chapter: currentValues[1],
          verse: currentValues[2],
          language: currentValues[3],
          version: currentValues[4],
        };

        const previousSelection = previousValues
          ? {
              book: previousValues[0],
              chapter: previousValues[1],
              verse: previousValues[2],
              language: previousValues[3],
              version: previousValues[4],
            }
          : null;

        await syncSelection(currentSelection, previousSelection);
      }
    );
  }

  return {
    selectionSnapshot,
    bibleStore,
    historyStore,
    teachingsStore,
    ensureInitialData,
  };
}
