export function resolveApiBaseUrl({ configuredBaseUrl = '', browserLocation = null, requestUrl = null } = {}) {
  const configured = typeof configuredBaseUrl === 'string' ? configuredBaseUrl.trim() : '';
  if (configured) {
    return configured;
  }

  const source = browserLocation || requestUrl;
  if (!source?.protocol || !source?.hostname) {
    return '';
  }

  return `${source.protocol}//${source.hostname}`;
}
