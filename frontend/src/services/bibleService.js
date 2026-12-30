import { getVersionLanguage } from '../utils/constants';

const localBibleBooks = import.meta.glob('../data/bible/*/*.json', {
  import: 'default',
});

const localTranslations = {
  drb: {
    label: 'Douay-Rheims',
    sourceName: 'Douay-Rheims (1899 edition)',
  },
  cpdv: {
    label: 'CPDV',
    sourceName: 'Catholic Public Domain Version',
  },
};

export async function fetchBibleContent(book, chapter, language, version) {
  const translation = localTranslations[version];
  if (!translation) {
    return {
      translation: version === 'nrsvce' ? 'NRSV-CE' : String(version || '').toUpperCase(),
      sampleMode: false,
      copyrightNotice: version === 'nrsvce'
        ? 'NRSV-CE text is not bundled with this frontend. Choose Douay-Rheims or CPDV for local Bible text.'
        : 'This Bible version is not available in the frontend bundle.',
      verses: [],
    };
  }

  const bookSlug = String(book)
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '');
  const modulePath = `../data/bible/${version}/${bookSlug}.json`;
  const loadBook = localBibleBooks[modulePath];

  if (!loadBook) {
    throw new Error(`No local ${translation.label} text is available for ${book}.`);
  }

  const localBook = await loadBook();
  const verses = localBook.chapters?.[Number(chapter)];

  return {
    translation: translation.label,
    version,
    language: language || getVersionLanguage(version),
    sampleMode: false,
    sourceName: translation.sourceName,
    sourceType: 'bible',
    verses: Array.isArray(verses) ? verses : [],
  };
}
