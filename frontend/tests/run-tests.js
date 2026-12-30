import assert from 'node:assert/strict';
import {
  BIBLE_BOOKS,
  DEFAULT_CHAPTER,
  DEFAULT_VERSION,
  getChapterCount,
  getChapterOptions,
  isValidBook,
  isValidChapter,
  isValidVerseNumber,
} from '../src/utils/constants.js';
import { loadBookmarks, parseBookmarks, saveBookmarks } from '../src/utils/bookmarkStorage.js';
import { createAsyncResource } from '../src/utils/createAsyncResource.js';
import {
  getSampleBibleContent,
  getSampleHistoricalData,
  getSampleTeachingsData,
} from '../src/services/sampleData.js';
import { normalizeApiPayload } from '../src/services/apiContract.js';
import { normalizeAnswerEnvelope, sourceTypeLabel } from '../src/services/knowledgeAlphaContract.js';
import { normalizeKnowledgeDocument, referenceDisplay } from '../src/utils/knowledgeReferenceDisplay.js';
import { resolveApiBaseUrl } from '../src/utils/apiBaseUrl.js';

const tests = [];

function test(name, fn) {
  tests.push({ name, fn });
}

test('book metadata exposes the full canon and chapter counts', () => {
  assert.equal(BIBLE_BOOKS[0], 'Genesis');
  assert.equal(BIBLE_BOOKS.at(-1), 'Revelation');
  assert.equal(getChapterCount('Psalms'), 150);
  assert.equal(getChapterCount('Jude'), 1);
  assert.equal(DEFAULT_CHAPTER, 3);
  assert.equal(DEFAULT_VERSION, 'drb');
});

test('chapter options are generated from the selected book metadata', () => {
  assert.deepEqual(getChapterOptions('Philemon'), [1]);
  assert.deepEqual(getChapterOptions('John').slice(0, 3), [1, 2, 3]);
  assert.equal(getChapterOptions('John').at(-1), 21);
});

test('API base URL supports explicit config and server rendered requests', () => {
  assert.equal(
    resolveApiBaseUrl({ configuredBaseUrl: 'https://api.example.test/v1', requestUrl: new URL('http://frontend.test:3000') }),
    'https://api.example.test/v1'
  );
  assert.equal(
    resolveApiBaseUrl({ requestUrl: new URL('http://localhost:3000/bible') }),
    'http://localhost'
  );
  assert.equal(
    resolveApiBaseUrl({ browserLocation: new URL('https://study.example.test:3000/') }),
    'https://study.example.test'
  );
});

test('book and chapter validation rejects invalid selections', () => {
  assert.equal(isValidBook('John'), true);
  assert.equal(isValidBook('Fake Book'), false);
  assert.equal(isValidChapter('John', 21), true);
  assert.equal(isValidChapter('John', 22), false);
});

test('verse validation rejects invalid verse numbers', () => {
  assert.equal(isValidVerseNumber(1), true);
  assert.equal(isValidVerseNumber('16'), true);
  assert.equal(isValidVerseNumber(0), false);
  assert.equal(isValidVerseNumber('not-a-verse'), false);
  assert.equal(isValidVerseNumber(1.5), false);
});

test('bookmark parsing tolerates bad or unexpected storage values', () => {
  assert.deepEqual(parseBookmarks('not-json'), []);
  assert.deepEqual(parseBookmarks('{"book":"John"}'), []);
  assert.deepEqual(parseBookmarks('[{"book":"John","chapter":"3","verse":"16"}]'), [
    { book: 'John', chapter: 3, verse: 16 },
  ]);
});

test('bookmark storage uses the provided storage safely', () => {
  const storage = {
    value: null,
    getItem() {
      return this.value;
    },
    setItem(_key, nextValue) {
      this.value = nextValue;
    },
  };

  assert.deepEqual(loadBookmarks(storage), []);

  saveBookmarks([{ book: 'Luke', chapter: 2, verse: 10 }], storage);

  assert.deepEqual(loadBookmarks(storage), [{ book: 'Luke', chapter: 2, verse: 10 }]);
});

test('createAsyncResource keeps the latest async result when requests overlap', async () => {
  let resolveFirst;
  let resolveSecond;

  const resource = createAsyncResource(
    (label) =>
      new Promise((resolve) => {
        if (label === 'first') {
          resolveFirst = () => resolve({ items: ['first'] });
          return;
        }

        resolveSecond = () => resolve({ items: ['second'] });
      }),
    (result) => result.items
  );

  const firstRequest = resource.load('first');
  const secondRequest = resource.load('second');

  resolveSecond();
  await secondRequest;

  resolveFirst();
  await firstRequest;

  assert.deepEqual(resource.data.value, ['second']);
  assert.equal(resource.loading.value, false);
  assert.equal(resource.refreshing.value, false);
});

test('createAsyncResource can retry the latest request arguments', async () => {
  const calls = [];
  const resource = createAsyncResource(
    async (...args) => {
      calls.push(args);
      return { items: args };
    },
    (result) => result.items
  );

  await resource.load('John', 1);
  await resource.retry();

  assert.deepEqual(calls, [
    ['John', 1],
    ['John', 1],
  ]);
});

test('createAsyncResource clears stale data when a changed request fails', async () => {
  const resource = createAsyncResource(
    async (version) => {
      if (version === 'missing') {
        throw new Error('Version not available');
      }

      return { items: [version] };
    },
    (result) => result.items
  );

  await resource.load('cpdv');
  await resource.load('missing');

  assert.deepEqual(resource.data.value, []);
  assert.equal(resource.error.value, 'Version not available');
});

test('createAsyncResource keeps current data when the same request refresh fails', async () => {
  let shouldFail = false;
  const resource = createAsyncResource(
    async (version) => {
      if (shouldFail) {
        throw new Error('Temporary failure');
      }

      return { items: [version] };
    },
    (result) => result.items
  );

  await resource.load('cpdv');
  shouldFail = true;
  await resource.load('cpdv');

  assert.deepEqual(resource.data.value, ['cpdv']);
  assert.equal(resource.error.value, 'Temporary failure');
});

test('createAsyncResource can hydrate data from an external response', () => {
  const resource = createAsyncResource(
    async () => ({ items: [] }),
    (result) => result.items
  );

  resource.hydrate({ items: ['combined'] }, 'John', 3, 16);

  assert.deepEqual(resource.data.value, ['combined']);
  assert.deepEqual(resource.lastArgs.value, ['John', 3, 16]);
  assert.equal(resource.hasLoaded.value, true);
  assert.equal(resource.error.value, null);
  assert.equal(resource.loading.value, false);
  assert.equal(resource.refreshing.value, false);
});

test('sample content does not contain common mojibake artifacts', () => {
  const payload = {
    bible: getSampleBibleContent('John', 1),
    history: getSampleHistoricalData('John', 1, 14),
    teachings: getSampleTeachingsData('John', 1, 14),
  };
  const serialized = JSON.stringify(payload);

  assert.equal(serialized.includes('\u00c3'), false);
  assert.equal(serialized.includes('\u00e2'), false);
  assert.equal(serialized.includes('\ufffd'), false);
});

test('sample Bible content changes by selected version', () => {
  const cpdv = getSampleBibleContent('John', 3, 'cpdv');
  const drb = getSampleBibleContent('John', 3, 'drb');
  const nrsvce = getSampleBibleContent('John', 3, 'nrsvce');

  assert.equal(cpdv.translation, 'CPDV');
  assert.equal(drb.translation, 'DRB');
  assert.notEqual(cpdv.verses[0].text, drb.verses[0].text);
  assert.equal(nrsvce.verses.length, 0);
});

test('api payload normalization unwraps the Laravel envelope in one place', () => {
  assert.deepEqual(normalizeApiPayload({
    success: true,
    data: { verses: [{ verse: 1, text: 'In the beginning' }] },
  }), {
    verses: [{ verse: 1, text: 'In the beginning' }],
  });

  assert.deepEqual(normalizeApiPayload({
    items: ['Historical note'],
  }), {
    items: ['Historical note'],
  });
});

test('alpha answer normalization unwraps core api knowledge answer payloads', () => {
  const normalized = normalizeAnswerEnvelope({
    request_id: 'request-1',
    data: {
      answer: 'The Word became flesh [1].',
      supporting_documents: [{ reference: 'CCC 456', source_type: 'catechism' }],
      citations: [{ reference: 'CCC 456' }],
      provider: 'null',
      model: 'null-answer-model',
    },
  });

  assert.equal(normalized.requestId, 'request-1');
  assert.equal(normalized.answer, 'The Word became flesh [1].');
  assert.equal(normalized.sources[0].reference, 'CCC 456');
  assert.equal(normalized.citations.length, 1);
  assert.equal(normalized.provider, 'null');
});

test('alpha source labels keep source authority visible', () => {
  assert.equal(sourceTypeLabel('bible_verse'), 'Bible');
  assert.equal(sourceTypeLabel('catechism'), 'Catechism');
  assert.equal(sourceTypeLabel('church_father'), 'Church Father');
  assert.equal(sourceTypeLabel('unknown'), 'Source');
});

test('knowledge source display unwraps the Core API reference envelope', () => {
  const document = normalizeKnowledgeDocument({
    request_id: 'request-1',
    data: {
      document: {
        reference: 'CCC 456',
        source_type: 'catechism',
        source_name: 'Catechism of the Catholic Church',
        content: 'The Word became flesh for us and for our salvation.',
      },
    },
  });

  assert.equal(document.reference, 'CCC 456');
  assert.equal(document.content, 'The Word became flesh for us and for our salvation.');
});

test('knowledge source display pairs the source identity with its exact text', () => {
  const display = referenceDisplay({
    reference: 'John 1:14',
    source_type: 'bible_verse',
    source_name: 'Douay-Rheims Bible',
    content: 'And the Word was made flesh.',
  });

  assert.equal(display.reference, 'John 1:14');
  assert.equal(display.sourceLabel, 'Bible · Douay-Rheims Bible');
  assert.equal(display.textAvailable, true);
  assert.equal(display.content, 'And the Word was made flesh.');
});

test('knowledge source display exposes only secure attributed article links', () => {
  const display = referenceDisplay({
    reference: 'John 2:1-11 [geographical]',
    source_type: 'article',
    source_name: 'Wikipedia',
    content: 'Cana is in Galilee. Source text from Wikipedia: “Several villages are possible candidates.”',
    metadata: {
      source_article_title: 'Wedding at Cana',
      source_url: 'https://en.wikipedia.org/wiki/Wedding_at_Cana',
    },
  });
  const unsafe = referenceDisplay({
    source_type: 'article',
    source_name: 'Wikipedia',
    metadata: { source_url: 'javascript:alert(1)' },
  });

  assert.equal(display.sourceUrl, 'https://en.wikipedia.org/wiki/Wedding_at_Cana');
  assert.equal(display.sourceArticleTitle, 'Wedding at Cana');
  assert.equal(unsafe.sourceUrl, '');
});

test('knowledge source display marks missing source text or identity unavailable', () => {
  const display = referenceDisplay({
    reference: 'CCC 9999',
    source_type: 'catechism',
    source_name: 'Catechism of the Catholic Church',
    content: '   ',
  }, 'CCC 9999');
  const missing = referenceDisplay(null, 'Unknown reference');

  assert.equal(display.sourceAvailable, true);
  assert.equal(display.textAvailable, false);
  assert.equal(missing.reference, 'Unknown reference');
  assert.equal(missing.sourceLabel, 'Source unavailable');
  assert.equal(missing.textAvailable, false);
});

let failures = 0;

for (const { name, fn } of tests) {
  try {
    await fn();
    console.log(`PASS ${name}`);
  } catch (error) {
    failures += 1;
    console.error(`FAIL ${name}`);
    console.error(error);
  }
}

if (failures > 0) {
  process.exitCode = 1;
} else {
  console.log(`All ${tests.length} tests passed.`);
}
