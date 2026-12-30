import { computed } from 'vue';
import { defineStore } from 'pinia';
import { fetchTeachingsData } from '../services/teachingsService';
import { createAsyncResource } from '../utils/createAsyncResource';

export const useTeachingsStore = defineStore('teachings', () => {
  const resource = createAsyncResource(fetchTeachingsData, (data) => {
    const references = Array.isArray(data.teachings?.references)
      ? data.teachings.references
      : (Array.isArray(data.references) ? data.references : []);

    return {
      items: Array.isArray(data.items) ? data.items : [],
      references,
      itemSources: Array.isArray(data.itemSources) ? data.itemSources : references.map((reference) => [reference]),
    };
  });

  async function loadTeachingsData(book, chapter, verse, language, version, ragSupplementEnabled) {
    return resource.load(book, chapter, verse, language, version, ragSupplementEnabled);
  }

  async function retry() {
    return resource.retry();
  }

  function hydrateTeachingsData(data, book, chapter, verse) {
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
    loadTeachingsData,
    hydrateTeachingsData,
    retry,
  };
});
