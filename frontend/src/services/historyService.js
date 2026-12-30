import { apiGet } from './api';
import { getSampleHistoricalData, getSupplementalHistoricalData } from './sampleData';

export async function fetchHistoricalData(book, chapter, verse, language, version, ragSupplementEnabled = false) {
  try {
    const response = await apiGet('/history', {
      book,
      chapter,
      verse,
      language,
      version,
      rag_supplement: ragSupplementEnabled ? 1 : 0,
    });
    const references = response.history?.references ?? response.references ?? [];
    if (canUseSampleFallback(book, chapter, version)
      && !response.items?.length
      && !references.length) {
      return getSampleHistoricalData(book, chapter, verse);
    }

    const supplemental = getSupplementalHistoricalData(book, chapter, verse);
    if (supplemental.items.length) {
      const items = Array.isArray(response.items) ? response.items : [];
      const itemSources = Array.isArray(response.itemSources)
        ? response.itemSources
        : references.map((reference) => [reference]);
      const additions = supplemental.items.reduce((result, item, index) => {
        if (!items.some((existing) => String(existing).trim() === item.trim())) {
          result.items.push(item);
          result.itemSources.push(supplemental.itemSources[index]);
        }
        return result;
      }, { items: [], itemSources: [] });

      return {
        ...response,
        items: [...items, ...additions.items],
        itemSources: [...itemSources, ...additions.itemSources],
      };
    }

    return response;
  } catch (error) {
    if (canUseSampleFallback(book, chapter, version)) {
      return getSampleHistoricalData(book, chapter, verse);
    }

    throw error;
  }
}

function canUseSampleFallback(book, chapter, version) {
  return book === 'John'
    && [1, 3, 5, 9, 18, 21].includes(Number(chapter))
    && (!version || ['cpdv', 'drb'].includes(version));
}
