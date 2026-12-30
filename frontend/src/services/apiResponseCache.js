const DATABASE_NAME = 'bible-study-api-cache-v1';
const DATABASE_VERSION = 1;
const STORE_NAME = 'responses';
const MAX_ENTRIES = 400;
const MAX_MEMORY_ENTRIES = 100;
const MAX_STALE_AGE_MS = 30 * 24 * 60 * 60 * 1000;

const DAY = 24 * 60 * 60 * 1000;
const HOUR = 60 * 60 * 1000;

const cachePolicies = [
  { matches: (path) => path === '/bible', freshFor: 7 * DAY },
  { matches: (path) => ['/history', '/teachings', '/study'].includes(path), freshFor: DAY },
  { matches: (path) => path.startsWith('/v1/knowledge/reference/'), freshFor: DAY },
];

const memoryCache = new Map();
const refreshes = new Map();
let databasePromise;

export function getApiCachePolicy(path) {
  return cachePolicies.find((policy) => policy.matches(path)) || { freshFor: HOUR };
}

export function isApiCacheRecordUsable(record) {
  return Boolean(record && Number.isFinite(record.cachedAt) && Date.now() - record.cachedAt <= MAX_STALE_AGE_MS);
}

export function readMemoryCache(key) {
  const record = memoryCache.get(key);
  if (!record) return null;

  memoryCache.delete(key);
  memoryCache.set(key, record);
  return record;
}

export function writeMemoryCache(key, data, cachedAt = Date.now()) {
  memoryCache.delete(key);
  memoryCache.set(key, { data, cachedAt });

  while (memoryCache.size > MAX_MEMORY_ENTRIES) {
    memoryCache.delete(memoryCache.keys().next().value);
  }
}

export function deleteMemoryCache(key) {
  memoryCache.delete(key);
}

export function refreshApiCacheInBackground(key, refresh) {
  if (refreshes.has(key)) return refreshes.get(key);

  const pending = Promise.resolve()
    .then(refresh)
    .catch(() => undefined)
    .finally(() => refreshes.delete(key));

  refreshes.set(key, pending);
  return pending;
}

function openDatabase() {
  if (typeof indexedDB === 'undefined') return Promise.resolve(null);
  if (databasePromise) return databasePromise;

  databasePromise = new Promise((resolve, reject) => {
    const request = indexedDB.open(DATABASE_NAME, DATABASE_VERSION);

    request.onupgradeneeded = () => {
      const database = request.result;
      if (!database.objectStoreNames.contains(STORE_NAME)) {
        database.createObjectStore(STORE_NAME, { keyPath: 'key' });
      }
    };

    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error || new Error('Could not open the API cache.'));
    request.onblocked = () => reject(new Error('The API cache is blocked by another browser tab.'));
  }).catch((error) => {
    databasePromise = null;
    throw error;
  });

  return databasePromise;
}

export async function readPersistentCache(key) {
  const database = await openDatabase();
  if (!database) return null;

  return new Promise((resolve, reject) => {
    const transaction = database.transaction(STORE_NAME, 'readonly');
    const request = transaction.objectStore(STORE_NAME).get(key);
    request.onsuccess = () => resolve(request.result || null);
    request.onerror = () => reject(request.error || new Error('Could not read the API cache.'));
  });
}

export async function writePersistentCache(key, data, cachedAt = Date.now()) {
  const database = await openDatabase();
  if (!database) return;

  return new Promise((resolve, reject) => {
    const transaction = database.transaction(STORE_NAME, 'readwrite');
    const store = transaction.objectStore(STORE_NAME);
    store.put({ key, data, cachedAt });

    const recordsRequest = store.getAll();
    recordsRequest.onsuccess = () => {
      const records = recordsRequest.result || [];
      if (records.length <= MAX_ENTRIES) return;

      records
        .sort((left, right) => left.cachedAt - right.cachedAt)
        .slice(0, records.length - MAX_ENTRIES)
        .forEach((record) => store.delete(record.key));
    };

    transaction.oncomplete = () => resolve();
    transaction.onerror = () => reject(transaction.error || new Error('Could not write the API cache.'));
    transaction.onabort = () => reject(transaction.error || new Error('The API cache write was aborted.'));
  });
}

export async function deletePersistentCache(key) {
  const database = await openDatabase();
  if (!database) return;

  return new Promise((resolve, reject) => {
    const transaction = database.transaction(STORE_NAME, 'readwrite');
    transaction.objectStore(STORE_NAME).delete(key);
    transaction.oncomplete = () => resolve();
    transaction.onerror = () => reject(transaction.error || new Error('Could not update the API cache.'));
    transaction.onabort = () => reject(transaction.error || new Error('The API cache update was aborted.'));
  });
}
