import { tryUseNuxtApp, useRequestURL } from '#imports';
import { $fetch } from 'ofetch';
import { normalizeApiPayload } from './apiContract';
import { resolveApiBaseUrl } from '../utils/apiBaseUrl';
import {
  deleteMemoryCache,
  deletePersistentCache,
  getApiCachePolicy,
  isApiCacheRecordUsable,
  readMemoryCache,
  readPersistentCache,
  refreshApiCacheInBackground,
  writeMemoryCache,
  writePersistentCache,
} from './apiResponseCache';

export function getApiBaseUrl() {
  const nuxtApp = tryUseNuxtApp();
  const configuredBaseUrl = process.env.NUXT_PUBLIC_API_BASE_URL || process.env.VITE_API_BASE_URL;
  const runtimeBaseUrl = nuxtApp?.$config?.public?.apiBaseUrl || '';
  const configured = runtimeBaseUrl || configuredBaseUrl;

  if (import.meta.client) {
    return resolveApiBaseUrl({
      configuredBaseUrl: window.__NUXT__?.config?.public?.apiBaseUrl || configured,
      browserLocation: window.location,
    });
  }

  if (configured) {
    return configured;
  }

  // SSR cannot use a relative URL with ofetch. Match the browser fallback by
  // targeting the API on the request hostname, without Nuxt's frontend port.
  return nuxtApp
    ? resolveApiBaseUrl({ requestUrl: useRequestURL() })
    : '';
}

function errorMessage(error) {
  return (
    error?.data?.message ||
    error?.statusMessage ||
    error?.message ||
    'Unexpected API error'
  );
}

function serializeParams(params = {}) {
  const entries = [];

  for (const [key, value] of Object.entries(params || {})) {
    if (value === undefined || value === null) continue;

    const values = Array.isArray(value) ? value : [value];
    for (const item of values) {
      entries.push([key, typeof item === 'object' ? JSON.stringify(item) : String(item)]);
    }
  }

  entries.sort(([leftKey, leftValue], [rightKey, rightValue]) =>
    leftKey.localeCompare(rightKey) || leftValue.localeCompare(rightValue),
  );

  return new URLSearchParams(entries).toString();
}

function createApiCacheKey(baseURL, path, params) {
  const query = serializeParams(params);
  const origin = baseURL || (import.meta.client ? window.location.origin : '');
  const cacheRevision = path === '/teachings'
    ? '::teachings-v3'
    : (path === '/history' ? '::history-v3' : '');
  return `${origin.replace(/\/$/, '')}${path}${query ? `?${query}` : ''}${cacheRevision}`;
}

async function requestApiGet(path, params, baseURL) {
  const response = await $fetch(path, {
    baseURL: baseURL || undefined,
    params,
    timeout: 10000,
  });

  return normalizeApiPayload(response);
}

async function revalidateApiCache(key, path, params, baseURL) {
  const data = await requestApiGet(path, params, baseURL);
  const cachedAt = Date.now();
  writeMemoryCache(key, data, cachedAt);
  await writePersistentCache(key, data, cachedAt).catch(() => undefined);
  return data;
}

export async function apiGet(path, params, options = {}) {
  const baseURL = getApiBaseUrl();

  try {
    if (!import.meta.client || options.cache === false) {
      return await requestApiGet(path, params, baseURL);
    }

    const key = createApiCacheKey(baseURL, path, params);
    const policy = getApiCachePolicy(path);
    let cached = readMemoryCache(key);

    if (!cached) {
      try {
        cached = await readPersistentCache(key);
        if (cached) writeMemoryCache(key, cached.data, cached.cachedAt);
      } catch {
        // Storage can be disabled or full; the API request still works without it.
      }
    }

    if (isApiCacheRecordUsable(cached)) {
      if (Date.now() - cached.cachedAt > policy.freshFor) {
        void refreshApiCacheInBackground(
          key,
          () => revalidateApiCache(key, path, params, baseURL),
        );
      }

      return cached.data;
    }

    if (cached) {
      deleteMemoryCache(key);
      void deletePersistentCache(key).catch(() => undefined);
    }

    const data = await requestApiGet(path, params, baseURL);
    const cachedAt = Date.now();
    writeMemoryCache(key, data, cachedAt);
    void writePersistentCache(key, data, cachedAt).catch(() => undefined);

    return data;
  } catch (error) {
    throw new Error(errorMessage(error));
  }
}

export async function apiPost(path, payload, options = {}) {
  try {
    const response = await $fetch(path, {
      baseURL: getApiBaseUrl() || undefined,
      method: 'POST',
      body: payload,
      headers: options.headers,
      timeout: options.timeout ?? 20000,
    });

    return normalizeApiPayload(response);
  } catch (error) {
    throw new Error(errorMessage(error));
  }
}
