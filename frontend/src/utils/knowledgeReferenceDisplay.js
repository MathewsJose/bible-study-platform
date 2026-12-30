import { sourceTypeLabel } from '../services/knowledgeAlphaContract.js';

export function normalizeKnowledgeDocument(payload) {
  let candidate = payload;

  for (let depth = 0; depth < 5 && candidate && typeof candidate === 'object'; depth += 1) {
    if (candidate.document && typeof candidate.document === 'object') {
      return candidate.document;
    }

    if (Array.isArray(candidate.results)) {
      return candidate.results[0] || null;
    }

    if (candidate.data && typeof candidate.data === 'object') {
      candidate = candidate.data;
      continue;
    }

    return candidate;
  }

  return null;
}

export function referenceDisplay(document, requestedReference = '') {
  const sourceType = typeof document?.source_type === 'string' ? document.source_type.trim() : '';
  const sourceName = typeof document?.source_name === 'string' ? document.source_name.trim() : '';
  const reference = typeof document?.reference === 'string' && document.reference.trim()
    ? document.reference.trim()
    : (typeof requestedReference === 'string' ? requestedReference.trim() : '');
  const content = typeof document?.content === 'string' ? document.content : '';
  const metadata = document?.metadata && typeof document.metadata === 'object' ? document.metadata : {};
  const candidateSourceUrl = typeof metadata.source_url === 'string' ? metadata.source_url.trim() : '';
  const sourceUrl = /^https:\/\//i.test(candidateSourceUrl) ? candidateSourceUrl : '';
  const sourceArticleTitle = typeof metadata.source_article_title === 'string'
    ? metadata.source_article_title.trim()
    : '';
  const labels = [];

  if (sourceType) {
    const typeLabel = sourceTypeLabel(sourceType);
    if (typeLabel !== 'Source') {
      labels.push(typeLabel);
    }
  }

  if (sourceName && !labels.includes(sourceName)) {
    labels.push(sourceName);
  }

  return {
    reference: reference || 'Reference unavailable',
    sourceLabel: labels.length > 0 ? labels.join(' · ') : 'Source unavailable',
    sourceAvailable: labels.length > 0,
    content,
    textAvailable: content.trim().length > 0,
    sourceUrl,
    sourceArticleTitle,
  };
}
