import { computed } from 'vue';
import { defineStore } from 'pinia';
import { fetchHistoricalData } from '../services/historyService';
import { createAsyncResource } from '../utils/createAsyncResource';

export const useHistoryStore = defineStore('history', () => {
  const resource = createAsyncResource(fetchHistoricalData, (data) => {
    const references = Array.isArray(data.history?.references)
      ? data.history.references
      : (Array.isArray(data.references) ? data.references : []);

    return {
      items: Array.isArray(data.items) ? data.items : [],
      references,
      itemSources: Array.isArray(data.itemSources) ? data.itemSources : references.map((reference) => [reference]),
    };
  });

  async function loadHistoricalData(book, chapter, verse, language, version, ragSupplementEnabled) {
    return resource.load(book, chapter, verse, language, version, ragSupplementEnabled);
  }

  async function retry() {
    return resource.retry();
  }

  function hydrateHistoricalData(data, book, chapter, verse) {
    return resource.hydrate(data, book, chapter, verse);
  }

  return {
    items: computed(() => resource.data.value?.items ?? []),
    references: computed(() => resource.data.value?.references ?? []),
    itemSources: computed(() => resource.data.value?.itemSources ?? []),
    loading: resource.loading,
    refreshing: resource.refreshing,
    error: resource.error,
    hasLoaded: resource.hasLoaded,
    loadHistoricalData,
    hydrateHistoricalData,
    retry,
  };
});
